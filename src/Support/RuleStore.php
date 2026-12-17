<?php

namespace PratikDabhi\Firewall\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use PratikDabhi\Firewall\Models\FirewallRule;
use Throwable;

/**
 * Reads database rules for the rule classes. A missing table never breaks
 * a request, but it is reported once so a forgotten migration is visible.
 */
class RuleStore
{
    protected static bool $warned = false;

    /**
     * Active, unexpired database rules of one type.
     *
     * @return Collection<int, FirewallRule>
     */
    public static function active(string $type): Collection
    {
        try {
            return FirewallRule::getActiveRules()->get($type, collect());
        } catch (Throwable $e) {
            static::warn($e);

            return collect();
        }
    }

    /**
     * Merge static config entries with database rules and find which one matches.
     *
     * @return array{entry: string|null, rule_id: int|null}
     */
    public static function match(string $ip, array $configEntries, string $type): array
    {
        $rules = static::active($type);
        $entries = array_merge($configEntries, $rules->pluck('ip_or_range')->all());
        $entry = IpRange::firstMatch($ip, $entries);

        if ($entry === null) {
            return ['entry' => null, 'rule_id' => null];
        }

        $ruleId = in_array($entry, $configEntries, true)
            ? null
            : $rules->firstWhere('ip_or_range', $entry)?->id;

        return ['entry' => $entry, 'rule_id' => $ruleId];
    }

    public static function resetWarning(): void
    {
        static::$warned = false;
    }

    protected static function warn(Throwable $e): void
    {
        if (static::$warned) {
            return;
        }

        static::$warned = true;

        try {
            Log::warning('Firewall could not read database rules. Did you run the migrations? '.$e->getMessage());
        } catch (Throwable) {
            // No logger available (for example outside a booted application).
        }
    }
}
