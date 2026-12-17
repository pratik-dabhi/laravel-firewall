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
        return static::firstMatch($ip, $entries) !== null;
    }

    /**
     * The first entry the IP equals or falls inside, or null. Malformed entries never match.
     */
    public static function firstMatch(string $ip, array $entries): ?string
    {
        foreach ($entries as $entry) {
            if (is_string($entry) && static::isValid($entry) && IpUtils::checkIp($ip, $entry)) {
                return $entry;
            }
        }

        return null;
    }

    /**
     * Is this a publicly routable address (not private, reserved, loopback or link-local)?
     */
    public static function isPublic(string $ip): bool
    {
        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) !== false;
    }
}
