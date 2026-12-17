<?php

namespace PratikDabhi\Firewall\Console;

use Illuminate\Console\Command;
use PratikDabhi\Firewall\Services\GeoIP\MaxMindDriver;
use PratikDabhi\Firewall\Services\GeoIPManager;
use PratikDabhi\Firewall\Services\GeoIPServiceInterface;
use Throwable;

class GeoIPStatusCommand extends Command
{
    protected $signature = 'firewall:geoip-status {--ip=8.8.8.8 : Public address to test}';

    protected $description = 'Check the GeoIP configuration with one test lookup';

    public function handle(GeoIPServiceInterface $geo): int
    {
        if (! $geo instanceof GeoIPManager) {
            $this->info('Custom GeoIP service in use: '.$geo::class);
            $this->line('Lookup: '.($geo->getCountryCode((string) $this->option('ip')) ?? 'unknown'));

            return self::SUCCESS;
        }

        $this->line('Driver: '.$geo->driverName());
        $this->line('Cache: '.config('firewall.geoip.cache_days', 30).' days, failures '.config('firewall.geoip.negative_cache_minutes', 30).' minutes');
        $this->line('Fail open: '.(config('firewall.geoip.fail_open', true) ? 'yes' : 'no'));

        try {
            if ($geo->driver() instanceof MaxMindDriver) {
                $geo->driver()->assertReady();
            }
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $country = $geo->getCountryCode((string) $this->option('ip'));

        if ($country === null) {
            $this->error('Lookup of '.$this->option('ip').' returned no country.');

            return self::FAILURE;
        }

        $this->info('Lookup of '.$this->option('ip').": {$country}");

        return self::SUCCESS;
    }
}
