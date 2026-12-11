<?php

namespace PratikDabhi\Firewall\Support;

use Symfony\Component\HttpFoundation\IpUtils;

/**
 * IPv4 / IPv6 addresses and CIDR ranges.
 */
class IpRange
{
    /**
     * Is the value a single IP address or a well formed CIDR range?
     */
    public static function isValid(string $value): bool
    {
        [$address, $prefix] = array_pad(explode('/', $value, 2), 2, null);

        if (filter_var($address, FILTER_VALIDATE_IP) === false) {
            return false;
        }

        if ($prefix === null) {
            return true;
        }

        $maxPrefix = str_contains($address, ':') ? 128 : 32;

        return ctype_digit($prefix) && (int) $prefix <= $maxPrefix;
    }

    /**
     * Does the IP equal, or fall inside, any of the entries? Malformed entries never match.
     */
    public static function matches(string $ip, array $entries): bool
    {
        $valid = array_filter($entries, fn ($entry) => is_string($entry) && static::isValid($entry));

        return $valid !== [] && IpUtils::checkIp($ip, array_values($valid));
    }
}
