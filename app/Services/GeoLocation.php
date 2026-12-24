<?php

namespace App\Services;

final readonly class GeoLocation
{
    public function __construct(
        public ?string $countryCode,
        public ?string $city,
    ) {}
}
