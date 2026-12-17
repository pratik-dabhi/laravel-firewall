<?php

namespace PratikDabhi\Firewall\Support;

use Closure;
use Composer\InstalledVersions;
use Throwable;

/**
 * Small helpers shared by the dashboard views: which design is active,
 * asset URLs, the navigation and the CSP nonce.
 */
class Dashboard
{
    public const ASSETS = [
        'firewall.css' => 'text/css; charset=utf-8',
        'firewall.js' => 'application/javascript; charset=utf-8',
    ];

    protected static ?Closure $nonce = null;

    /** @var array<string, string> */
    protected static array $versions = [];

    public static function design(): string
    {
        return config('firewall.dashboard.design', 'modern') === 'modern' ? 'modern' : 'classic';
    }

    public static function isModern(): bool
    {
        return static::design() === 'modern';
    }

    /**
     * Set a callback that returns the CSP nonce for the current request.
     * A closure can not live in a cached config file, so it is registered in code,
     * for example from a service provider: Dashboard::nonceUsing(fn () => Vite::cspNonce());
     */
    public static function nonceUsing(?Closure $callback): void
    {
        static::$nonce = $callback;
    }

    public static function nonce(): ?string
    {
        return static::$nonce ? (static::$nonce)() : null;
    }

    /**
     * URL for a dashboard asset. A published copy in public/vendor/firewall wins.
     */
    public static function asset(string $file): string
    {
        abort_unless(isset(static::ASSETS[$file]), 404);

        $version = static::assetVersion($file);

        if (is_file(public_path("vendor/firewall/{$file}"))) {
            return asset("vendor/firewall/{$file}").'?v='.$version;
        }

        return route('firewall.assets', ['file' => $file, 'v' => $version]);
    }

    public static function assetPath(string $file): string
    {
        return dirname(__DIR__, 2).'/resources/dist/'.$file;
    }

    public static function assetVersion(string $file): string
    {
        return static::$versions[$file] ??= substr((string) md5_file(static::assetPath($file)), 0, 10);
    }

    public static function version(): string
    {
        try {
            $version = ltrim((string) InstalledVersions::getPrettyVersion('pratik-dabhi/laravel-firewall'), 'v');

            // Branch builds report names such as dev-feature/x; show a plain label instead.
            return $version === '' || str_starts_with($version, 'dev-') ? 'dev' : $version;
        } catch (Throwable $e) {
            return 'dev';
        }
    }

    /**
     * Sidebar items. Pages that do not exist yet are shown as unavailable.
     *
     * @return array<int, array{key: string, label: string, icon: string, route: string, url: ?string, available: bool}>
     */
    public static function navigation(): array
    {
        $items = [
            ['key' => 'overview', 'icon' => 'gauge', 'route' => 'firewall.dashboard'],
            ['key' => 'logs', 'icon' => 'list', 'route' => 'firewall.logs'],
            ['key' => 'rules', 'icon' => 'sliders', 'route' => 'firewall.rules.index'],
            ['key' => 'system', 'icon' => 'cog', 'route' => 'firewall.system'],
        ];

        return array_map(function (array $item) {
            $available = app('router')->has($item['route']);

            return $item + [
                'label' => __("firewall::dashboard.nav.{$item['key']}"),
                'available' => $available,
                'url' => $available ? route($item['route']) : null,
            ];
        }, $items);
    }

    public static function flushCache(): void
    {
        static::$versions = [];
    }
}
