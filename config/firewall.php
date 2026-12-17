<?php

use PratikDabhi\Firewall\Models\FirewallLog;
use PratikDabhi\Firewall\Services\Rules\BlacklistRule;
use PratikDabhi\Firewall\Services\Rules\BotRule;
use PratikDabhi\Firewall\Services\Rules\CidrRule;
use PratikDabhi\Firewall\Services\Rules\CountryRule;
use PratikDabhi\Firewall\Services\Rules\RateLimitRule;

return [

    /*
    |--------------------------------------------------------------------------
    | Global Firewall Toggle
    |--------------------------------------------------------------------------
    |
    | You can turn the firewall on / off from here without removing middleware.
    |
    */

    'enabled' => env('FIREWALL_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Firewall Rules
    |--------------------------------------------------------------------------
    |
    | The classes responsible for evaluating requests. You can add, remove,
    | or reorder rules here to customize your firewall protection.
    |
    */

    'rules' => [
        BotRule::class,
        BlacklistRule::class,
        CidrRule::class,
        CountryRule::class,
        RateLimitRule::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Static Rules: IP Blacklist / Whitelist / CIDR
    |--------------------------------------------------------------------------
    */

    // Always blocked IPs (strings, exact match)
    'blacklist' => [
        // '1.2.3.4',
    ],

    // Always allowed IPs (checked before every rule)
    'whitelist' => [
        '127.0.0.1',
    ],

    // CIDR ranges to block
    'cidr' => [
        // '192.168.1.0/24',
    ],

    /*
    |--------------------------------------------------------------------------
    | Country Blocking (requires GeoIP)
    |--------------------------------------------------------------------------
    |
    | You can block specific ISO-3166-1 alpha-2 country codes (e.g. "US", "IN").
    | The GeoIPService is intentionally simple and can be replaced / extended.
    |
    */

    'block_countries' => [
        // 'CN', 'RU',
    ],

    /*
    |--------------------------------------------------------------------------
    | GeoIP
    |--------------------------------------------------------------------------
    |
    | driver: "ip-api" (needs IP_API_KEY for HTTPS; the free endpoint is plain
    | HTTP and for development only), "maxmind" (offline, needs the
    | geoip2/geoip2 package and a country .mmdb file) or "null".
    |
    | fail_open: when the country is unknown, let the request through.
    | Private and reserved addresses are never looked up.
    |
    | To use your own lookup, bind PratikDabhi\Firewall\Services\GeoIPServiceInterface.
    |
    */

    'geoip' => [
        'driver' => env('FIREWALL_GEOIP_DRIVER', 'ip-api'),
        'fail_open' => true,
        'cache_days' => 30,
        'negative_cache_minutes' => 30,

        'ip_api' => [
            'endpoint' => null, // null picks HTTPS pro endpoint with a key, free HTTP endpoint without
            'key' => env('IP_API_KEY'),
            'timeout' => 2,
        ],

        'maxmind' => [
            'database' => storage_path('app/geoip/GeoLite2-Country.mmdb'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Bot Blocking
    |--------------------------------------------------------------------------
    |
    | "bots": user agent fragments to block (case insensitive).
    | "bots_allow": fragments that skip bot blocking. A user agent can be
    | forged, so this is not proof that a crawler is genuine.
    |
    */

    'bots' => ['sqlmap', 'nikto', 'nmap', 'zmap', 'masscan', 'project discovery', 'nuclei'],

    'bots_allow' => [
        // 'googlebot',
    ],

    /*
    |--------------------------------------------------------------------------
    | Rate Limiting
    |--------------------------------------------------------------------------
    |
    | Simple IP based rate limit using the cache store. This is not meant to
    | replace Laravel's full rate limiter, but to provide firewall level
    | protection for abusive traffic.
    |
    | key_prefix: change it if several apps share one cache store.
    |
    */

    'rate_limit' => [
        'enabled' => true,
        'max_attempts' => 100,
        'decay_seconds' => 60,
        'key_prefix' => 'fw_rate_',
    ],

    /*
    |--------------------------------------------------------------------------
    | Logging
    |--------------------------------------------------------------------------
    |
    | Enable logging to the database. Logs are written only for blocked /
    | rate-limited requests to keep the table small.
    |
    */

    'logging' => [
        'enabled' => true,
        'table' => 'firewall_logs',
        'model' => FirewallLog::class,

        // Days to keep logs when "php artisan firewall:prune" runs. null keeps them forever.
        'retention_days' => env('FIREWALL_LOG_RETENTION_DAYS', 30),

        // Write at most one row per IP and reason in this window, so a flood of
        // blocked requests does not become a flood of inserts. Every block still
        // fires AttackDetected and is counted on the dashboard.
        'throttle' => [
            'enabled' => true,
            'seconds' => 60,
        ],

        // Write rows from a queued job instead of at the end of the request.
        'queue' => [
            'enabled' => false,
            'connection' => null,
            'name' => null,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Dashboard
    |--------------------------------------------------------------------------
    |
    | The built-in dashboard and logs viewer, served at /firewall.
    |
    | Access is controlled by the "viewFirewall" gate. Until you define that
    | gate, the dashboard is only reachable in the local environment.
    |
    */

    'dashboard' => [
        'enabled' => env('FIREWALL_DASHBOARD', true),
        'middleware' => ['web'],

        // 'modern' is the redesigned dashboard (3.2). 'classic' is the original one,
        // kept for the rest of 3.x and removed in 4.0.
        'design' => env('FIREWALL_DASHBOARD_DESIGN', 'modern'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Response
    |--------------------------------------------------------------------------
    |
    | Configure how the middleware responds when a request is blocked.
    | type:
    |   - "auto"  => JSON if the request expectsJson(), otherwise HTML
    |   - "json"  => always JSON
    |
    */

    'response' => [
        'status' => 403,
        'message' => 'Access denied by firewall.',
        'type' => 'auto',
    ],

];
