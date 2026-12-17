<?php

namespace PratikDabhi\Firewall\Services\Rules;

use PratikDabhi\Firewall\Support\RuleStore;

class BlacklistRule implements ProvidesLogContext, RuleInterface
{
    protected ?int $matchedRuleId = null;

    public function isBlocked(string $ip, array $config): bool
    {
        $match = RuleStore::match($ip, $config['blacklist'] ?? [], 'blacklist');
        $this->matchedRuleId = $match['rule_id'];

        return $match['entry'] !== null;
    }

    public function reason(): string
    {
        return 'blacklist';
    }

    public function logContext(): array
    {
        return ['rule_id' => $this->matchedRuleId];
    }
}
