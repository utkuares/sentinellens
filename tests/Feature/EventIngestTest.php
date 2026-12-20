<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\ProcessEventBatchJob;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Queue;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

final class EventIngestTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = '/api/v1/events';

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    /** TC-001 */
    public function test_valid_key_queues_batch_and_returns_202(): void
    {
        $project = Project::factory()->create();

        $this->postJson(self::ENDPOINT, $this->validPayload(), ['X-Project-Key' => $project->public_key])
            ->assertStatus(Response::HTTP_ACCEPTED)
            ->assertJson([
                'success' => true,
                'data' => ['accepted' => 2],
            ]);

        Queue::assertPushed(
            ProcessEventBatchJob::class,
            fn (ProcessEventBatchJob $job): bool => $job->project->is($project) && count($job->events) === 2,
        );
    }

    /** TC-002 */
    public function test_invalid_key_returns_401_and_nothing_is_queued(): void
    {
        Project::factory()->create();

        $this->postJson(self::ENDPOINT, $this->validPayload(), ['X-Project-Key' => 'pk_yanlis_anahtar'])
            ->assertStatus(Response::HTTP_UNAUTHORIZED)
            ->assertJson(['success' => false]);

        Queue::assertNothingPushed();
        $this->assertDatabaseCount('events', 0);
    }

    /** TC-002 */
    public function test_missing_key_returns_401_and_nothing_is_queued(): void
    {
        $this->postJson(self::ENDPOINT, $this->validPayload())
            ->assertStatus(Response::HTTP_UNAUTHORIZED);

        Queue::assertNothingPushed();
        $this->assertDatabaseCount('events', 0);
    }

    /** @return array{events: list<array<string, mixed>>} */
    private function validPayload(): array
    {
        return [
            'events' => [
                [
                    'name' => 'pageview',
                    'distinct_id' => 'anon_123',
                    'session_id' => 'sess_abc',
                    'path' => '/fiyatlar',
                    'occurred_at' => '2026-12-17T10:00:00Z',
                ],
                [
                    'name' => 'signup',
                    'distinct_id' => 'anon_123',
                    'session_id' => 'sess_abc',
                    'properties' => ['plan' => 'pro'],
                    'occurred_at' => '2026-12-17T10:01:00Z',
                ],
            ],
        ];
    }

    /** TC-005 */
    public function test_more_than_max_events_returns_422_and_nothing_is_queued(): void
    {
        $project = Project::factory()->create();
        $tooMany = Config::integer('sentinellens.ingest.max_events_per_batch') + 1;
        $events = array_fill(0, $tooMany, $this->validPayload()['events'][0]);

        $this->postJson(self::ENDPOINT, ['events' => $events], ['X-Project-Key' => $project->public_key])
            ->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY);

        Queue::assertNothingPushed();
    }

    /** TC-005 */
    public function test_payload_above_size_limit_returns_413_and_nothing_is_queued(): void
    {
        $project = Project::factory()->create();
        $maxBytes = Config::integer('sentinellens.ingest.max_payload_kb') * 1024;
        $event = $this->validPayload()['events'][0];
        $event['properties'] = ['padding' => str_repeat('a', $maxBytes)];

        $this->postJson(self::ENDPOINT, ['events' => [$event]], ['X-Project-Key' => $project->public_key])
            ->assertStatus(Response::HTTP_REQUEST_ENTITY_TOO_LARGE);

        Queue::assertNothingPushed();
    }
}
