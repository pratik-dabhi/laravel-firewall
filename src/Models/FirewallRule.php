<?php

namespace PratikDabhi\Firewall\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * @property int $id
 * @property string $rule_type
 * @property string $ip_or_range
 * @property string|null $description
 * @property bool $is_active
 * @property Carbon|null $expires_at
 */
class FirewallRule extends Model
{
    protected const CACHE_KEY = 'firewall_rules_cache_v2';

    protected $fillable = [
        'rule_type',
        'ip_or_range',
        'description',
        'is_active',
        'expires_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'expires_at' => 'datetime',
    ];

    protected static function booted()
    {
        static::saved(function ($rule) {
            static::clearCache();
        });

        static::deleted(function ($rule) {
            static::clearCache();
        });
    }

    public static function clearCache()
    {
        Cache::forget(static::CACHE_KEY);
    }

    /**
     * Active rules grouped by type. Expired rules are dropped after loading,
     * so the cached rows never go stale at the moment a rule expires.
     */
    public static function getActiveRules()
    {
        // Only plain arrays are cached: Laravel 13 can refuse to unserialize objects.
        $rows = Cache::rememberForever(static::CACHE_KEY, function () {
            return static::where('is_active', true)->get()->map->getAttributes()->all();
        });

        return static::hydrate($rows)
            ->reject(fn (self $rule) => $rule->isExpired())
            ->groupBy('rule_type');
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }
}
