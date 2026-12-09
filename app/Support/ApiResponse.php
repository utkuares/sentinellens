<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tüm API cevaplarını standart zarf içinde döndürür:
 * { "success": bool, "data": mixed, "message": string, "errors": array }
 */
final class ApiResponse
{
    public static function success(mixed $data = null, string $message = '', int $status = Response::HTTP_OK): JsonResponse
    {
        return self::make(true, $data, $message, [], $status);
    }

    public static function created(mixed $data = null, string $message = ''): JsonResponse
    {
        return self::success($data, $message, Response::HTTP_CREATED);
    }

    /**
     * @param  array<string, mixed>  $errors
     */
    public static function error(string $message, array $errors = [], int $status = Response::HTTP_BAD_REQUEST): JsonResponse
    {
        return self::make(false, null, $message, $errors, $status);
    }

    /**
     * @param  array<string, mixed>  $errors
     */
    private static function make(bool $success, mixed $data, string $message, array $errors, int $status): JsonResponse
    {
        return new JsonResponse([
            'success' => $success,
            'data' => $data,
            'message' => $message,
            'errors' => $errors,
        ], $status);
    }
}
