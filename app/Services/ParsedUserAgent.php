<?php

declare(strict_types=1);

namespace App\Services;

final readonly class ParsedUserAgent
{
    public function __construct(
        public ?string $browser,
        public ?string $os,
        public ?string $deviceType,
    ) {}
}
