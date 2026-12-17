<?php

namespace PratikDabhi\Firewall\Services\GeoIP;

class NullDriver implements GeoIPDriver
{
    public function lookup(string $ip): ?string
    {
        return null;
    }
}
