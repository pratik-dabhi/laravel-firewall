<?php

namespace PratikDabhi\Firewall\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PratikDabhi\Firewall\Services\Rules\ProvidesRetryAfter;
use PratikDabhi\Firewall\Services\Rules\RuleInterface;
use PratikDabhi\Firewall\Support\IpRange;
use PratikDabhi\Firewall\Models\FirewallRule;
use PratikDabhi\Firewall\Events\AttackDetected;

class FirewallManager
{
    protected array $config;
    /** @var RuleInterface[] */
    protected array $rules = [];
    protected array $logQueue = [];

    public function __construct(array $config, array $rules = [])
    {
        $this->config = $config;
        $this->rules  = $rules;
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
     *     retry_after?: int
     * }
     */
    public function evaluate(Request $request): array
    {
        if (!($this->config['enabled'] ?? true)) {
            return [
                'allowed' => true,
                'action'  => 'allow',
                'reason'  => null,
                'rule'    => null,
            ];
        }

        $ip = $request->ip() ?? 'unknown';
        $whitelist = $this->config['whitelist'] ?? [];
        
        if (class_exists(FirewallRule::class)) {
            try {
                $dbWhitelist = FirewallRule::getActiveRules()->get('whitelist', collect())->pluck('ip_or_range')->toArray();
                $whitelist = array_merge($whitelist, $dbWhitelist);
            } catch (\Exception $e) {
                // Ignore DB errors if migrations haven't run
            }
        }

        if (IpRange::matches($ip, $whitelist)) {
            return [
                'allowed' => true,
                'action'  => 'allow',
                'reason'  => null,
                'rule'    => null,
            ];
        }
        
        foreach ($this->rules as $rule) {
            if ($rule->isBlocked($ip, $this->config)) {
                $reason = $rule->reason();
                $action = $this->mapReasonToAction($reason);

                $result = [
                    'allowed' => false,
                    'action'  => $action,
                    'reason'  => $reason,
                    'rule'    => (new \ReflectionClass($rule))->getShortName(),
                ];

                if ($rule instanceof ProvidesRetryAfter) {
                    $result['retry_after'] = $rule->retryAfter($ip);
                }

                $this->logIfNeeded($request, $result);

                return $result;
            }
        }
        
        return [
            'allowed' => true,
            'action'  => 'allow',
            'reason'  => null,
            'rule'    => null,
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
    public function getConfig(string $key = null, $default = null)
    {
        if ($key === null) {
            return $this->config;
        }
        return $this->config[$key] ?? $default;
    }

    /**
     * Queue a blocked or rate-limited request log.
     */
    protected function logIfNeeded(Request $request, array $result): void
    {
        if (!($this->config['logging']['enabled'] ?? false)) {
            return;
        }

        if ($result['allowed']) {
            return;
        }

        $table = $this->config['logging']['table'] ?? 'firewall_logs';

        $path = $request->path();
        if (strlen($path) > 2048) {
            $path = substr($path, 0, 2048);
        }
        
        event(new AttackDetected($request->ip(), $result['action'], $result['reason'] ?? null, $result['rule'] ?? null, $path));

        $this->logQueue[] = [
            'ip_address'      => $request->ip(),
            'user_agent'      => (string) ($request->userAgent() ?? ''),
            'method'          => $request->getMethod(),
            'path'            => $path,
            'action'          => $result['action'],
            'created_at'      => now(),
            'updated_at'      => now(),
        ];
    }
}
