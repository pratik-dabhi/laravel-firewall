<?php

namespace PratikDabhi\Firewall\Services\Rules;

use PratikDabhi\Firewall\Support\RuleStore;

class CidrRule implements ProvidesLogContext, RuleInterface
{
    protected ?int $matchedRuleId = null;

    public function isBlocked(string $ip, array $config): bool
    {
        $match = RuleStore::match($ip, $config['cidr'] ?? [], 'cidr');
        $this->matchedRuleId = $match['rule_id'];

        return $match['entry'] !== null;
    }

    public function reason(): string
    {
        return 'cidr_block';
    }

    public function logContext(): array
    {
        return ['rule_id' => $this->matchedRuleId];
    }
}
