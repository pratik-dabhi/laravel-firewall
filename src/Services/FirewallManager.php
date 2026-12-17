<?php

namespace PratikDabhi\Firewall\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use PratikDabhi\Firewall\Events\AttackDetected;
use PratikDabhi\Firewall\Services\Rules\ProvidesLogContext;
use PratikDabhi\Firewall\Services\Rules\ProvidesRetryAfter;
use PratikDabhi\Firewall\Services\Rules\RuleInterface;
use PratikDabhi\Firewall\Support\IpRange;
use PratikDabhi\Firewall\Support\RuleStore;

class FirewallManager
{
    protected array $config;

    /** @var RuleInterface[] */
    protected array $rules = [];

    protected array $logQueue = [];

    public function __construct(array $config, array $rules = [])
    {
        $this->config = $config;
        $this->rules = $rules;
    }

    /**
     * Add a rule at runtime.
     */
    public function addRule(RuleInterface $rule): void
    {
        $this->rules[] = $rule;
    }

    /**
     * Get queued logs for deferred insertion.
     */
    public function getLogQueue(): array
    {
        return $this->logQueue;
    }

    /**
     * Clear the log queue.
     */
    public function clearLogQueue(): void
    {
        $this->logQueue = [];
    }

    /**
     * Evaluate the current request against firewall rules.
     *
     * @return array{
     *     allowed: bool,
     *     action: string,
     *     reason: string|null,
     *     rule: string|null,
     *     retry_after?: int,
     *     context?: array
     * }
     */
    public function evaluate(Request $request): array
    {
        if (! ($this->config['enabled'] ?? true)) {
            return $this->allow();
        }

        $ip = $request->ip() ?? 'unknown';

        $whitelist = array_merge(
            $this->config['whitelist'] ?? [],
            RuleStore::active('whitelist')->pluck('ip_or_range')->all()
        );

        if (IpRange::matches($ip, $whitelist)) {
            return $this->allow();
        }

        foreach ($this->rules as $rule) {
            if ($rule->isBlocked($ip, $this->config)) {
                $reason = $rule->reason();
                $action = $this->mapReasonToAction($reason);

                $result = [
                    'allowed' => false,
                    'action' => $action,
                    'reason' => $reason,
                    'rule' => (new \ReflectionClass($rule))->getShortName(),
                ];

                if ($rule instanceof ProvidesRetryAfter) {
                    $result['retry_after'] = $rule->retryAfter($ip);
                }

                if ($rule instanceof ProvidesLogContext) {
                    $result['context'] = $rule->logContext();
                }

                $this->logIfNeeded($request, $result);

                return $result;
            }
        }

        return $this->allow();
    }

    protected function allow(): array
    {
        return [
            'allowed' => true,
            'action' => 'allow',
            'reason' => null,
            'rule' => null,
        ];
    }

    /**
     * Map a rule "reason" to a firewall action column value.
     */
    protected function mapReasonToAction(string $reason): string
    {
        if ($reason === 'rate_limit') {
            return 'ratelimit';
        }

        return 'block';
    }

    /**
     * Accessor for firewall configuration
     */
    public function getConfig(?string $key = null, $default = null)
    {
        if ($key === null) {
            return $this->config;
        }

        return $this->config[$key] ?? $default;
    }

    /**
     * Cache key counting blocks that were not written as rows today.
     */
    public static function suppressedCounterKey(): string
    {
        return 'fw_blocked_suppressed:'.now()->format('Ymd');
    }

    /**
     * Queue a blocked or rate-limited request log.
     */
    protected function logIfNeeded(Request $request, array $result): void
    {
        if (! ($this->config['logging']['enabled'] ?? false)) {
            return;
        }

        if ($result['allowed']) {
            return;
        }

        $path = $request->path();
        if (strlen($path) > 2048) {
            $path = substr($path, 0, 2048);
        }

        event(new AttackDetected($request->ip(), $result['action'], $result['reason'] ?? null, $result['rule'] ?? null, $path));

        if (! $this->shouldWriteRow((string) $request->ip(), $result['reason'] ?? 'unknown')) {
            return;
        }

        $now = now()->toDateTimeString();

        $this->logQueue[] = [
            'ip_address' => $request->ip(),
            'user_agent' => (string) ($request->userAgent() ?? ''),
            'method' => $request->getMethod(),
            'path' => $path,
            'action' => $result['action'],
            'reason' => $result['reason'] ?? null,
            'rule' => $result['rule'] ?? null,
            'country_code' => $result['context']['country_code'] ?? null,
            'rule_id' => $result['context']['rule_id'] ?? null,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    /**
     * One row per IP and reason per throttle window. Suppressed blocks are
     * still counted so the dashboard total stays honest.
     */
    protected function shouldWriteRow(string $ip, string $reason): bool
    {
        if (! ($this->config['logging']['throttle']['enabled'] ?? true)) {
            return true;
        }

        $seconds = (int) ($this->config['logging']['throttle']['seconds'] ?? 60);

        if ($seconds <= 0) {
            return true;
        }

        try {
            if (Cache::add("fw_logthrottle:{$ip}:{$reason}", 1, $seconds)) {
                return true;
            }

            $counter = static::suppressedCounterKey();
            Cache::add($counter, 0, now()->addDays(2));
            Cache::increment($counter);
        } catch (\Throwable $e) {
            return true;
        }

        return false;
    }
}
