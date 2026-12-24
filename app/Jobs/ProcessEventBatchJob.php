<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Event;
use App\Models\Person;
use App\Models\Project;
use App\Services\IpHasher;
use App\Services\ParsedUserAgent;
use App\Services\UserAgentParser;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

final class ProcessEventBatchJob implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    private const DATETIME_FORMAT = 'Y-m-d H:i:s';

    /**
     * @param  list<array<string, mixed>>  $events
     */
    public function __construct(
        public readonly Project $project,
        public readonly array $events,
        public readonly string $ipAddress,
        public readonly ?string $userAgent,
        public readonly CarbonImmutable $receivedAt,
    ) {}

    public function handle(IpHasher $ipHasher, UserAgentParser $userAgentParser): void
    {
        $ipHash = $ipHasher->hash($this->project->id, $this->ipAddress);
        $userAgent = $userAgentParser->parse($this->userAgent);

        DB::transaction(function () use ($ipHash, $userAgent): void {
            $personIds = $this->upsertPersons();

            Event::query()->insert(array_map(
                fn (array $event): array => $this->toEventRow($event, $personIds[$event['distinct_id']], $ipHash, $userAgent),
                $this->events,
            ));
        });
    }

    /**
     * Batch'teki her distinct_id için persons kaydını oluşturur ya da last_seen_at'ini günceller.
     *
     * @return array<string, int> distinct_id => person id
     */
    private function upsertPersons(): array
    {
        $rows = [];

        foreach ($this->events as $event) {
            $distinctId = $event['distinct_id'];
            $occurredAt = $this->toDatabaseTime($event['occurred_at']);

            $rows[$distinctId] = [
                'project_id' => $this->project->id,
                'distinct_id' => $distinctId,
                'first_seen_at' => min($rows[$distinctId]['first_seen_at'] ?? $occurredAt, $occurredAt),
                'last_seen_at' => max($rows[$distinctId]['last_seen_at'] ?? $occurredAt, $occurredAt),
            ];
        }

        Person::query()->upsert(
            array_values($rows),
            uniqueBy: ['project_id', 'distinct_id'],
            update: ['last_seen_at'],
        );

        return Person::query()
            ->where('project_id', $this->project->id)
            ->whereIn('distinct_id', array_keys($rows))
            ->pluck('id', 'distinct_id')
            ->all();
    }

    /**
     * @param  array<string, mixed>  $event
     * @return array<string, mixed>
     */
    private function toEventRow(array $event, int $personId, string $ipHash, ParsedUserAgent $userAgent): array
    {
        return [
            'project_id' => $this->project->id,
            'person_id' => $personId,
            'session_id' => $event['session_id'],
            'name' => $event['name'],
            'path' => $event['path'] ?? null,
            'referrer_host' => $this->referrerHost($event['referrer'] ?? null),
            'properties' => isset($event['properties']) ? json_encode($event['properties']) : null,
            'ip_hash' => $ipHash,
            'browser' => $userAgent->browser,
            'os' => $userAgent->os,
            'device_type' => $userAgent->deviceType,
            'occurred_at' => $this->toDatabaseTime($event['occurred_at']),
            'received_at' => $this->receivedAt->utc()->format(self::DATETIME_FORMAT),
        ];
    }

    private function referrerHost(?string $referrer): ?string
    {
        if ($referrer === null) {
            return null;
        }

        $host = parse_url($referrer, PHP_URL_HOST);

        return is_string($host) ? $host : null;
    }

    private function toDatabaseTime(string $value): string
    {
        return CarbonImmutable::parse($value)->utc()->format(self::DATETIME_FORMAT);
    }
}
