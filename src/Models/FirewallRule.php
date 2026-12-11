<?php

namespace PratikDabhi\Firewall\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class FirewallRule extends Model
{
    protected const CACHE_KEY = 'firewall_rules_cache_v2';

    protected $fillable = [
        'rule_type',
        'ip_or_range',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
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

    public static function getActiveRules()
    {
        // Only plain arrays are cached: Laravel 13 can refuse to unserialize objects.
        $rows = Cache::rememberForever(static::CACHE_KEY, function () {
            return static::where('is_active', true)->get()->map->getAttributes()->all();
        });

        return static::hydrate($rows)->groupBy('rule_type');
    }
}
