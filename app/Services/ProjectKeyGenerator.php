<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Str;

final class ProjectKeyGenerator
{
    private const PUBLIC_KEY_PREFIX = 'pk_';

    private const SECRET_KEY_PREFIX = 'sk_';

    private const PUBLIC_KEY_RANDOM_LENGTH = 32;

    private const SECRET_KEY_RANDOM_LENGTH = 48;

    public function generate(): GeneratedProjectKeys
    {
        $plainSecretKey = self::SECRET_KEY_PREFIX.Str::random(self::SECRET_KEY_RANDOM_LENGTH);

        return new GeneratedProjectKeys(
            publicKey: self::PUBLIC_KEY_PREFIX.Str::random(self::PUBLIC_KEY_RANDOM_LENGTH),
            plainSecretKey: $plainSecretKey,
            secretKeyHash: $this->hashSecretKey($plainSecretKey),
        );
    }

    public function hashSecretKey(string $plainSecretKey): string
    {
        return hash('sha256', $plainSecretKey);
    }
}
