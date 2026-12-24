<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Person;
use App\Models\Project;
use App\Services\IpHasher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

final class ProcessEventBatchTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = '/api/v1/events';

    private const CLIENT_IP = '203.0.113.7';

    /** TC-006 */
    public function test_processed_events_store_ip_hash_and_never_raw_ip(): void
    {
        $project = Project::factory()->create();

        $this->sendBatch($project, [
            $this->event('anon_1', '2026-12-17T10:00:00Z'),
            $this->event('anon_1', '2026-12-17T10:05:00Z'),
        ])->assertAccepted();

        $expectedHash = app(IpHasher::class)->hash($project->id, self::CLIENT_IP);

        $this->assertDatabaseCount('events', 2);
        $this->assertSame(2, Event::query()->where('ip_hash', $expectedHash)->count());
        $this->assertDatabaseMissing('events', ['ip_hash' => self::CLIENT_IP]);
    }

    public function test_batch_creates_one_person_per_distinct_id(): void
    {
        $project = Project::factory()->create();

        $this->sendBatch($project, [
            $this->event('anon_1', '2026-12-17T10:00:00Z'),
            $this->event('anon_1', '2026-12-17T10:05:00Z'),
            $this->event('anon_2', '2026-12-17T10:02:00Z'),
        ])->assertAccepted();

        $person = Person::query()->where('distinct_id', 'anon_1')->sole();

        $this->assertDatabaseCount('persons', 2);
        $this->assertSame('2026-12-17 10:00:00', $person->first_seen_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-17 10:05:00', $person->last_seen_at->format('Y-m-d H:i:s'));
        $this->assertSame(2, $person->events()->count());
    }

    public function test_existing_person_keeps_first_seen_at_and_updates_last_seen_at(): void
    {
        $project = Project::factory()->create();
        $person = Person::factory()->for($project)->create([
            'distinct_id' => 'anon_1',
            'first_seen_at' => '2026-12-01 08:00:00',
            'last_seen_at' => '2026-12-01 08:00:00',
        ]);

        $this->sendBatch($project, [
            $this->event('anon_1', '2026-12-17T10:00:00Z'),
        ])->assertAccepted();

        $person->refresh();

        $this->assertDatabaseCount('persons', 1);
        $this->assertSame('2026-12-01 08:00:00', $person->first_seen_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-17 10:00:00', $person->last_seen_at->format('Y-m-d H:i:s'));
    }

    /**
     * @param  list<array<string, mixed>>  $events
     */
    private function sendBatch(Project $project, array $events): TestResponse
    {
        return $this->withServerVariables(['REMOTE_ADDR' => self::CLIENT_IP])
            ->postJson(self::ENDPOINT, ['events' => $events], ['X-Project-Key' => $project->public_key]);
    }

    /** @return array<string, mixed> */
    private function event(string $distinctId, string $occurredAt): array
    {
        return [
            'name' => 'pageview',
            'distinct_id' => $distinctId,
            'session_id' => 'sess_abc',
            'occurred_at' => $occurredAt,
        ];
    }

    public function test_events_store_browser_os_and_device_type_from_user_agent(): void
    {
        $project = Project::factory()->create();

        $this->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Mobile/15E148 Safari/604.1');

        $this->sendBatch($project, [
            $this->event('anon_1', '2026-12-17T10:00:00Z'),
        ])->assertAccepted();

        $this->assertDatabaseHas('events', [
            'browser' => 'Safari',
            'os' => 'iOS',
            'device_type' => 'mobile',
        ]);
    }
}
