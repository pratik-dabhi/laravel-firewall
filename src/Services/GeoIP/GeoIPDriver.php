<?php

namespace PratikDabhi\Firewall\Services\GeoIP;

interface GeoIPDriver
{
    /**
     * ISO 3166-1 alpha-2 code for a public IP, or null when unknown or on failure.
     */
    public function lookup(string $ip): ?string;
}
