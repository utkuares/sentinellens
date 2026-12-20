<?php

declare(strict_types=1);

namespace App\Services;

final readonly class GeneratedProjectKeys
{
    public function __construct(
        public string $publicKey,
        public string $plainSecretKey,
        public string $secretKeyHash,
    ) {}
}
