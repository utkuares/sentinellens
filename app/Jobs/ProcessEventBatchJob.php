<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Project;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\CarbonImmutable;

final class ProcessEventBatchJob implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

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

    public function handle(): void
    {
        // Olayların kaydedilmesi (IP hash, persons upsert, events insert)
        // bir sonraki adımda eklenecek.
    }
}
