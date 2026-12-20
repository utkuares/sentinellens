<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Symfony\Component\HttpFoundation\Response;

final class EnsurePayloadWithinLimit
{
    private const BYTES_PER_KB = 1024;

    public function handle(Request $request, Closure $next): Response
    {
        $maxBytes = Config::integer('sentinellens.ingest.max_payload_kb') * self::BYTES_PER_KB;

        if (strlen($request->getContent()) > $maxBytes) {
            return ApiResponse::error('İstek gövdesi çok büyük.', [], Response::HTTP_REQUEST_ENTITY_TOO_LARGE);
        }

        return $next($request);
    }
}
