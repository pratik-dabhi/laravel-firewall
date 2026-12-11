<?php

namespace PratikDabhi\Firewall\Services\Rules;

use Illuminate\Support\Facades\RateLimiter;

class RateLimitRule implements RuleInterface, ProvidesRetryAfter
{
    public function isBlocked(string $ip, array $config): bool
    {
        if (!($config['rate_limit']['enabled'] ?? true)) {
            return false;
        }

        $limit = $config['rate_limit']['max_attempts'] ?? 0;

        if ($limit <= 0) {
            return false;
        }

        $decay = $config['rate_limit']['decay_seconds'] ?? 60;
        $key = $this->key($ip);

        if (RateLimiter::tooManyAttempts($key, $limit)) {
            return true;
        }

        RateLimiter::hit($key, $decay);

        return false;
    }

    public function reason(): string
    {
        return 'rate_limit';
    }

    public function retryAfter(string $ip): int
    {
        return RateLimiter::availableIn($this->key($ip));
    }

    private function key(string $ip): string
    {
        return 'fw_rate_' . $ip;
    }
}
