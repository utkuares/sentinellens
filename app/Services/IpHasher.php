<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Container\Attributes\Config;
use RuntimeException;

final class IpHasher
{
    private const ALGORITHM = 'sha256';

    private const SEPARATOR = '|';

    public function __construct(
        #[Config('sentinellens.privacy.ip_hash_key')]
        private readonly ?string $key,
    ) {}

    public function hash(int $projectId, string $ipAddress): string
    {
        if ($this->key === null || $this->key === '') {
            throw new RuntimeException('IP_HASH_KEY tanımlı değil, .env dosyasına ekleyin.');
        }

        return hash_hmac(self::ALGORITHM, $projectId.self::SEPARATOR.$ipAddress, $this->key);
    }
}
