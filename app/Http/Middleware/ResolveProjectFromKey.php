<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Project;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ResolveProjectFromKey
{
    public const PROJECT_ATTRIBUTE = 'project';

    private const KEY_HEADER = 'X-Project-Key';

    private const KEY_FIELD = 'key';

    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header(self::KEY_HEADER) ?? $request->input(self::KEY_FIELD);

        if (! is_string($key) || $key === '') {
            return $this->unauthorized();
        }

        $project = Project::query()->where('public_key', $key)->first();

        if ($project === null) {
            return $this->unauthorized();
        }

        $request->attributes->set(self::PROJECT_ATTRIBUTE, $project);

        return $next($request);
    }

    private function unauthorized(): Response
    {
        return ApiResponse::error('Geçersiz proje anahtarı.', [], Response::HTTP_UNAUTHORIZED);
    }
}
