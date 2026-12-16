<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\ProjectKeyGenerator;
use PHPUnit\Framework\TestCase;

final class ProjectKeyGeneratorTest extends TestCase
{
    private ProjectKeyGenerator $generator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->generator = new ProjectKeyGenerator;
    }

    public function test_public_key_has_prefix_and_expected_length(): void
    {
        $keys = $this->generator->generate();

        $this->assertStringStartsWith('pk_', $keys->publicKey);
        $this->assertSame(35, strlen($keys->publicKey));
    }

    public function test_secret_key_hash_matches_plain_secret_key(): void
    {
        $keys = $this->generator->generate();

        $this->assertStringStartsWith('sk_', $keys->plainSecretKey);
        $this->assertSame(hash('sha256', $keys->plainSecretKey), $keys->secretKeyHash);
        $this->assertNotSame($keys->plainSecretKey, $keys->secretKeyHash);
    }

    public function test_each_call_generates_different_keys(): void
    {
        $first = $this->generator->generate();
        $second = $this->generator->generate();

        $this->assertNotSame($first->publicKey, $second->publicKey);
        $this->assertNotSame($first->plainSecretKey, $second->plainSecretKey);
    }
}
