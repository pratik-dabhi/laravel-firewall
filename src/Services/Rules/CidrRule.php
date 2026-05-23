<?php

namespace PratikDabhi\Firewall\Services\Rules;

use PratikDabhi\Firewall\Models\FirewallRule;

class CidrRule implements RuleInterface
{
    public function isBlocked(string $ip, array $config): bool
    {
        $cidrList = $config['cidr'] ?? [];

        if (class_exists(FirewallRule::class)) {
            try {
                $dbCidr = FirewallRule::getActiveRules()->get('cidr', collect())->pluck('ip_or_range')->toArray();
                $cidrList = array_merge($cidrList, $dbCidr);
            } catch (\Exception $e) {
                // Ignore DB errors if migrations haven't run
            }
        }

        foreach ($cidrList as $range) {
            if ($this->ipInRange($ip, $range)) {
                return true;
            }
        }

        return false;
    }

    public function reason(): string
    {
        return 'cidr_block';
    }

    private function ipInRange(string $ip, string $cidr): bool
    {
        if (!str_contains($cidr, '/')) {
            return $ip === $cidr;
        }

        [$subnet, $mask] = explode('/', $cidr);
        $ipLong     = ip2long($ip);
        $subnetLong = ip2long($subnet);
        $maskLong   = ~((1 << (32 - (int) $mask)) - 1);

        return ($ipLong & $maskLong) === ($subnetLong & $maskLong);
    }
}
