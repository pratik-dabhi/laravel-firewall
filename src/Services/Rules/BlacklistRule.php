<?php

namespace PratikDabhi\Firewall\Services\Rules;

use PratikDabhi\Firewall\Models\FirewallRule;
use PratikDabhi\Firewall\Support\IpRange;

class BlacklistRule implements RuleInterface
{
    public function isBlocked(string $ip, array $config): bool
    {
        $blacklist = $config['blacklist'] ?? [];

        if (class_exists(FirewallRule::class)) {
            try {
                $dbBlacklist = FirewallRule::getActiveRules()->get('blacklist', collect())->pluck('ip_or_range')->toArray();
                $blacklist = array_merge($blacklist, $dbBlacklist);
            } catch (\Exception $e) {
                // Ignore DB errors if migrations haven't run
            }
        }

        return IpRange::matches($ip, $blacklist);
    }

    public function reason(): string
    {
        return 'blacklist';
    }
}
