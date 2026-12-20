<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

final class FortifyRateLimiterTest extends TestCase
{
    private const IP = '10.0.0.1';

    public function test_two_factor_falls_back_to_ip_when_login_id_is_missing(): void
    {
        $limits = $this->limitsFor('two-factor', $this->makeRequest());

        $this->assertSame(self::IP, $limits[0]->key);
    }

    public function test_two_factor_uses_login_id_when_present(): void
    {
        $request = $this->makeRequest();
        $request->session()->put('login.id', 42);

        $limits = $this->limitsFor('two-factor', $request);

        $this->assertSame(42, $limits[0]->key);
    }

    public function test_passkeys_does_not_crash_when_credential_id_is_an_array(): void
    {
        $request = $this->makeRequest(['credential' => ['id' => ['test']]]);

        $limits = $this->limitsFor('passkeys', $request);

        $this->assertSame($request->session()->getId().'|'.self::IP, $limits[0]->key);
    }

    public function test_passkeys_uses_credential_id_when_it_is_a_string(): void
    {
        $limits = $this->limitsFor('passkeys', $this->makeRequest(['credential' => ['id' => 'abc123']]));

        $this->assertSame('abc123|'.self::IP, $limits[0]->key);
    }

    public function test_passkeys_also_limits_by_ip_regardless_of_credential_id(): void
    {
        $first = $this->limitsFor('passkeys', $this->makeRequest(['credential' => ['id' => 'a']]));
        $second = $this->limitsFor('passkeys', $this->makeRequest(['credential' => ['id' => 'b']]));

        $this->assertSame(self::IP, $first[1]->key);
        $this->assertSame($first[1]->key, $second[1]->key);
        $this->assertSame(30, $first[1]->maxAttempts);
    }

    /** @param array<string, mixed> $input */
    private function makeRequest(array $input = []): Request
    {
        $request = Request::create('/test', 'POST', $input, server: ['REMOTE_ADDR' => self::IP]);
        $request->setLaravelSession($this->app['session']->driver());

        return $request;
    }

    /** @return list<Limit> */
    private function limitsFor(string $name, Request $request): array
    {
        return Arr::wrap(RateLimiter::limiter($name)($request));
    }
}
