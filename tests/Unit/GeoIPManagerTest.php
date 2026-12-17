<?php

namespace PratikDabhi\Firewall\Tests\Unit;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use PratikDabhi\Firewall\Services\GeoIP\GeoIPDriver;
use PratikDabhi\Firewall\Services\GeoIPManager;
use PratikDabhi\Firewall\Services\GeoIPServiceInterface;
use PratikDabhi\Firewall\Tests\TestCase;

class GeoIPManagerTest extends TestCase
{
    private function counting(?string $country): object
    {
        return new class($country) implements GeoIPDriver
        {
            public int $calls = 0;

            public function __construct(private ?string $country) {}

            public function lookup(string $ip): ?string
            {
                $this->calls++;

                return $this->country;
            }
        };
    }

    public function test_interface_resolves_to_the_manager()
    {
        $this->assertInstanceOf(GeoIPManager::class, app(GeoIPServiceInterface::class));
    }

    public function test_non_public_addresses_are_never_looked_up()
    {
        $driver = $this->counting('US');
        $geo = (new GeoIPManager)->useDriver($driver);

        foreach (['127.0.0.1', '10.0.0.1', '172.16.0.1', '192.168.0.1', '::1', 'fe80::1'] as $ip) {
            $this->assertNull($geo->getCountryCode($ip));
        }

        $this->assertSame(0, $driver->calls);
    }

    public function test_results_are_cached()
    {
        $driver = $this->counting('de');
        $geo = (new GeoIPManager)->useDriver($driver);

        $this->assertSame('DE', $geo->getCountryCode('8.8.8.8'));
        $this->assertSame('DE', $geo->getCountryCode('8.8.8.8'));
        $this->assertSame(1, $driver->calls);
    }

    public function test_failed_lookups_are_cached_for_a_short_time()
    {
        $driver = $this->counting(null);
        $geo = (new GeoIPManager)->useDriver($driver);

        $this->assertNull($geo->getCountryCode('8.8.4.4'));
        $this->assertNull($geo->getCountryCode('8.8.4.4'));
        $this->assertSame(1, $driver->calls);

        $this->travel(31)->minutes();

        $this->assertNull($geo->getCountryCode('8.8.4.4'));
        $this->assertSame(2, $driver->calls);
    }

    public function test_negative_cache_can_be_turned_off()
    {
        config(['firewall.geoip.negative_cache_minutes' => 0]);
        $driver = $this->counting(null);
        $geo = (new GeoIPManager)->useDriver($driver);

        $geo->getCountryCode('8.8.4.4');
        $geo->getCountryCode('8.8.4.4');

        $this->assertSame(2, $driver->calls);
    }

    public function test_ip_api_driver_without_a_key_uses_the_free_endpoint()
    {
        Http::fake(['http://ip-api.com/*' => Http::response(['countryCode' => 'FR'])]);
        config(['firewall.geoip.driver' => 'ip-api', 'firewall.geoip.ip_api.key' => null]);

        $this->assertSame('FR', (new GeoIPManager)->getCountryCode('8.8.8.8'));
    }

    public function test_ip_api_driver_with_a_key_uses_https()
    {
        Http::fake(['https://pro.ip-api.com/*' => Http::response(['countryCode' => 'JP'])]);
        config(['firewall.geoip.driver' => 'ip-api', 'firewall.geoip.ip_api.key' => 'secret']);

        $this->assertSame('JP', (new GeoIPManager)->getCountryCode('8.8.8.8'));
        Http::assertSent(fn ($request) => str_starts_with($request->url(), 'https://pro.ip-api.com/json/8.8.8.8')
            && str_contains($request->url(), 'key=secret'));
    }

    public function test_provider_errors_and_exceptions_give_no_country()
    {
        config(['firewall.geoip.driver' => 'ip-api']);

        Http::fake(['*' => Http::response('nope', 500)]);
        $this->assertNull((new GeoIPManager)->getCountryCode('8.8.8.8'));

        Cache::flush();
        Http::fake(fn () => throw new ConnectionException('down'));
        $this->assertNull((new GeoIPManager)->getCountryCode('8.8.8.8'));
    }

    public function test_null_driver_and_unknown_driver()
    {
        config(['firewall.geoip.driver' => 'null']);
        $this->assertNull((new GeoIPManager)->getCountryCode('8.8.8.8'));

        config(['firewall.geoip.driver' => 'nope']);
        $this->expectException(\InvalidArgumentException::class);
        (new GeoIPManager)->getCountryCode('8.8.4.4');
    }

    public function test_maxmind_driver_reports_a_missing_package_or_database()
    {
        config(['firewall.geoip.driver' => 'maxmind', 'firewall.geoip.maxmind.database' => '/nope.mmdb']);

        $this->assertNull((new GeoIPManager)->getCountryCode('8.8.8.8'));
        $this->artisan('firewall:geoip-status')->assertFailed();
    }
}
