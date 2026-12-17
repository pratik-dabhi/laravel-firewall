<?php

namespace PratikDabhi\Firewall\Services\GeoIP;

use GeoIp2\Database\Reader;
use RuntimeException;
use Throwable;

/**
 * Offline lookups from a MaxMind GeoLite2 / GeoIP2 country database.
 * Requires the optional geoip2/geoip2 package.
 */
class MaxMindDriver implements GeoIPDriver
{
    protected $reader = null;

    public function __construct(protected array $config = []) {}

    public function lookup(string $ip): ?string
    {
        try {
            return $this->reader()->country($ip)->country->isoCode ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }

    /**
     * Throws when the package or database file is missing. Used by firewall:geoip-status.
     */
    public function assertReady(): void
    {
        $this->reader();
    }

    protected function reader()
    {
        if ($this->reader) {
            return $this->reader;
        }

        if (! class_exists(Reader::class)) {
            throw new RuntimeException('The maxmind driver needs the geoip2/geoip2 package: composer require geoip2/geoip2');
        }

        $database = $this->config['database'] ?? storage_path('app/geoip/GeoLite2-Country.mmdb');

        if (! is_file($database)) {
            throw new RuntimeException("GeoIP database not found at {$database}");
        }

        return $this->reader = new Reader($database);
    }
}
