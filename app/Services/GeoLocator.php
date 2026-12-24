<?php

namespace App\Services;

use GeoIp2\Database\Reader;
use GeoIp2\Exception\AddressNotFoundException;
use Illuminate\Container\Attributes\Config;
use InvalidArgumentException;

final class GeoLocator
{
    private ?Reader $reader = null;

    public function __construct(
        #[Config('sentinellens.geoip.database_path')] private readonly string $databasePath,
    ) {}

    public function locate(?string $ipAddress): GeoLocation
    {
        if ($ipAddress === null || $ipAddress === '' || ! is_file($this->databasePath)) {
            return new GeoLocation(null, null);
        }

        try {
            $record = $this->reader()->city($ipAddress);
        } catch (AddressNotFoundException|InvalidArgumentException) {
            return new GeoLocation(null, null);
        }

        return new GeoLocation($record->country->isoCode, $record->city->name);
    }

    private function reader(): Reader
    {
        return $this->reader ??= new Reader($this->databasePath);
    }
}
