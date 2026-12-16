<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Middleware\ResolveProjectFromKey;
use App\Http\Requests\StoreEventBatchRequest;
use App\Jobs\ProcessEventBatchJob;
use App\Models\Project;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\CarbonImmutable;
use Symfony\Component\HttpFoundation\Response;

final class EventIngestController extends Controller
{
    public function __invoke(StoreEventBatchRequest $request): JsonResponse
    {
        /** @var Project $project */
        $project = $request->attributes->get(ResolveProjectFromKey::PROJECT_ATTRIBUTE);

        /** @var list<array<string, mixed>> $events */
        $events = $request->validated('events');

        ProcessEventBatchJob::dispatch(
            $project,
            $events,
            (string) $request->ip(),
            $request->userAgent(),
            CarbonImmutable::now(),
        );

        return ApiResponse::success(
            ['accepted' => count($events)],
            'Olaylar alındı.',
            Response::HTTP_ACCEPTED,
        );
    }
}
