<?php

namespace PratikDabhi\Firewall\Services\Rules;

class BotRule implements RuleInterface
{
    public function isBlocked(string $ip, array $config): bool
    {
        $bots = $config['bots'] ?? ['sqlmap', 'nikto', 'nmap', 'zmap', 'masscan', 'project discovery', 'nuclei']; 
        $userAgent = strtolower(request()->userAgent() ?? '');

        foreach ($bots as $bot) {
            if (str_contains($userAgent, $bot)) {
                return true;
            }
        }

        return false;
    }

    public function reason(): string
    {
        return 'bot_detected';
    }
}
