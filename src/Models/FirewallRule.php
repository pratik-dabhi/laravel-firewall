<?php

namespace PratikDabhi\Firewall\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class FirewallRule extends Model
{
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
        Cache::forget('firewall_rules_cache');
    }

    public static function getActiveRules()
    {
        return Cache::rememberForever('firewall_rules_cache', function () {
            return static::where('is_active', true)->get()->groupBy('rule_type');
        });
    }
}
