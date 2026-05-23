<?php

namespace PratikDabhi\Firewall\Services\Rules;

use PratikDabhi\Firewall\Models\FirewallRule;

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

        return in_array($ip, $blacklist, true);
    }

    public function reason(): string
    {
        return 'blacklist';
    }
}
