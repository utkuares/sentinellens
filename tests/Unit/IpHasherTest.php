<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\IpHasher;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class IpHasherTest extends TestCase
{
    private const KEY = 'test-anahtari';

    private const IP = '203.0.113.7';

    public function test_hash_is_64_character_hex_and_not_the_raw_ip(): void
    {
        $hash = (new IpHasher(self::KEY))->hash(1, self::IP);

        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $hash);
        $this->assertStringNotContainsString(self::IP, $hash);
    }

    public function test_same_project_and_ip_give_same_hash(): void
    {
        $hasher = new IpHasher(self::KEY);

        $this->assertSame($hasher->hash(1, self::IP), $hasher->hash(1, self::IP));
    }

    public function test_different_projects_give_different_hashes(): void
    {
        $hasher = new IpHasher(self::KEY);

        $this->assertNotSame($hasher->hash(1, self::IP), $hasher->hash(2, self::IP));
    }

    public function test_different_keys_give_different_hashes(): void
    {
        $this->assertNotSame(
            (new IpHasher(self::KEY))->hash(1, self::IP),
            (new IpHasher('baska-anahtar'))->hash(1, self::IP),
        );
    }

    public function test_separator_prevents_project_and_ip_collision(): void
    {
        $hasher = new IpHasher(self::KEY);

        $this->assertNotSame($hasher->hash(1, '21.2.3.4'), $hasher->hash(12, '1.2.3.4'));
    }

    public function test_missing_key_throws_exception(): void
    {
        $this->expectException(RuntimeException::class);

        (new IpHasher(null))->hash(1, self::IP);
    }
}
