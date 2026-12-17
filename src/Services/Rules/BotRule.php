<?php

namespace PratikDabhi\Firewall\Services\Rules;

class BotRule implements RuleInterface
{
    public const DEFAULT_BOTS = ['sqlmap', 'nikto', 'nmap', 'zmap', 'masscan', 'project discovery', 'nuclei'];

    public function isBlocked(string $ip, array $config): bool
    {
        $userAgent = strtolower(request()->userAgent() ?? '');

        // A user agent is trivially forged, so the allow-list is a convenience, not proof of identity.
        foreach ($config['bots_allow'] ?? [] as $allowed) {
            if ($allowed !== '' && str_contains($userAgent, strtolower($allowed))) {
                return false;
            }
        }

        foreach ($config['bots'] ?? self::DEFAULT_BOTS as $bot) {
            if (str_contains($userAgent, strtolower($bot))) {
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
