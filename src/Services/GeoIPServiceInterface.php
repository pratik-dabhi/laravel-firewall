<?php

namespace PratikDabhi\Firewall\Services;

interface GeoIPServiceInterface
{
    /**
     * Get the ISO-3166-1 alpha-2 country code for a given IP address.
     */
    public function getCountryCode(string $ip): ?string;
}
