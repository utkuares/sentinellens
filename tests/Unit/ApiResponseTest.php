<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\ApiResponse;
use PHPUnit\Framework\TestCase;

final class ApiResponseTest extends TestCase
{
    public function test_success_returns_standard_envelope_with_200(): void
    {
        $response = ApiResponse::success(['id' => 1], 'Tamam');

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame([
            'success' => true,
            'data' => ['id' => 1],
            'message' => 'Tamam',
            'errors' => [],
        ], $response->getData(true));
    }

    public function test_created_returns_201(): void
    {
        $response = ApiResponse::created(['id' => 5]);

        $this->assertSame(201, $response->getStatusCode());
        $this->assertTrue($response->getData(true)['success']);
    }

    public function test_error_returns_failure_envelope_with_given_status(): void
    {
        $response = ApiResponse::error('Geçersiz veri', ['email' => ['E-posta zorunludur.']], 422);

        $this->assertSame(422, $response->getStatusCode());
        $this->assertSame([
            'success' => false,
            'data' => null,
            'message' => 'Geçersiz veri',
            'errors' => ['email' => ['E-posta zorunludur.']],
        ], $response->getData(true));
    }
}
