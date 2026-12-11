<?php

namespace PratikDabhi\Firewall\Services\Rules;

use PratikDabhi\Firewall\Models\FirewallRule;
use PratikDabhi\Firewall\Support\IpRange;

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

        return IpRange::matches($ip, $cidrList);
    }

    public function reason(): string
    {
        return 'cidr_block';
    }
}
