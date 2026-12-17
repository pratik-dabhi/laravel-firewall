<?php

namespace PratikDabhi\Firewall\Services;

use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;
use PratikDabhi\Firewall\Services\GeoIP\GeoIPDriver;
use PratikDabhi\Firewall\Services\GeoIP\IpApiDriver;
use PratikDabhi\Firewall\Services\GeoIP\MaxMindDriver;
use PratikDabhi\Firewall\Services\GeoIP\NullDriver;
use PratikDabhi\Firewall\Support\IpRange;

/**
 * Resolves the configured driver and adds the safety net around it:
 * non-public addresses are never looked up, results are cached, and a
 * failed lookup is cached briefly so the provider is not hit on every request.
 */
class GeoIPManager implements GeoIPServiceInterface
{
    protected ?GeoIPDriver $driver = null;

    public function getCountryCode(string $ip): ?string
    {
        if (! IpRange::isPublic($ip)) {
            return null;
        }

        $key = 'geoip_country_'.$ip;
        $cached = Cache::get($key);

        if ($cached !== null) {
            return $cached === '' ? null : $cached;
        }

        $country = $this->driver()->lookup($ip);

        if ($country) {
            Cache::put($key, strtoupper($country), now()->addDays((int) $this->setting('cache_days', 30)));

            return strtoupper($country);
        }

        $minutes = (int) $this->setting('negative_cache_minutes', 30);

        if ($minutes > 0) {
            Cache::put($key, '', now()->addMinutes($minutes));
        }

        return null;
    }

    public function driver(): GeoIPDriver
    {
        return $this->driver ??= $this->makeDriver((string) $this->setting('driver', 'ip-api'));
    }

    public function driverName(): string
    {
        return (string) $this->setting('driver', 'ip-api');
    }

    public function useDriver(GeoIPDriver $driver): static
    {
        $this->driver = $driver;

        return $this;
    }

    protected function makeDriver(string $name): GeoIPDriver
    {
        return match ($name) {
            'ip-api' => new IpApiDriver($this->setting('ip_api', [])),
            'maxmind' => new MaxMindDriver($this->setting('maxmind', [])),
            'null' => new NullDriver,
            default => throw new InvalidArgumentException("Unknown firewall GeoIP driver [{$name}]."),
        };
    }

    protected function setting(string $key, mixed $default = null): mixed
    {
        return config("firewall.geoip.{$key}", $default);
    }
}
