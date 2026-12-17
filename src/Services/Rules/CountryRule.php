<?php

namespace PratikDabhi\Firewall\Services\Rules;

use PratikDabhi\Firewall\Services\GeoIPServiceInterface;
use PratikDabhi\Firewall\Support\IpRange;

class CountryRule implements ProvidesLogContext, RuleInterface
{
    protected ?string $country = null;

    public function __construct(protected GeoIPServiceInterface $geo) {}

    public function isBlocked(string $ip, array $config): bool
    {
        $this->country = null;

        $blocked = $config['block_countries'] ?? [];
        if (empty($blocked)) {
            return false;
        }

        $country = $this->geo->getCountryCode($ip);
        $this->country = $country ? strtoupper($country) : null;

        if ($this->country === null) {
            // Unknown country: blocked only when fail_open is off and the address is routable.
            $failOpen = $config['geoip']['fail_open'] ?? true;

            return ! $failOpen && IpRange::isPublic($ip);
        }

        return in_array($this->country, array_map('strtoupper', $blocked), true);
    }

    public function reason(): string
    {
        return 'country_block';
    }

    public function logContext(): array
    {
        return ['country_code' => $this->country];
    }
}
