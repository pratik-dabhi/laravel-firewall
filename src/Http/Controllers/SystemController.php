<?php

namespace PratikDabhi\Firewall\Http\Controllers;

use Illuminate\View\View;
use PratikDabhi\Firewall\Models\FirewallRule;
use PratikDabhi\Firewall\Support\Dashboard;
use PratikDabhi\Firewall\Support\SetupChecks;
use Throwable;

/**
 * Read-only view of the configuration the firewall runs with.
 */
class SystemController extends DashboardController
{
    public function system(): View
    {
        abort_unless(Dashboard::isModern(), 404);

        return view('firewall::app.system', [
            'counts' => $this->counts(),
            'groups' => $this->groups(),
            'checks' => (new SetupChecks(fn () => $this->getLogQuery(), request()))->sorted(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function counts(): array
    {
        $counts = ['version' => Dashboard::version()];

        try {
            $counts['rules'] = FirewallRule::count();
        } catch (Throwable) {
            $counts['rules'] = null;
        }

        try {
            $counts['logs'] = $this->getLogQuery()->count();
            $oldest = $this->getLogQuery()->min('created_at');
            $counts['oldest'] = $oldest ? now()->parse($oldest) : null;
        } catch (Throwable) {
            $counts['logs'] = null;
            $counts['oldest'] = null;
        }

        $counts['cache'] = config('cache.default');
        $counts['queue'] = config('queue.default');

        return $counts;
    }

    /**
     * Settings grouped by feature. "secret" rows only say whether a value is set.
     *
     * @return list<array{key:string, rows:list<array{key:string, value:mixed, env:?string, secret:bool}>}>
     */
    protected function groups(): array
    {
        $row = fn (string $key, ?string $env = null, bool $secret = false, mixed $default = null) => [
            'key' => 'firewall.'.$key,
            'value' => config('firewall.'.$key, $default),
            'env' => $env,
            'secret' => $secret,
        ];

        return [
            ['key' => 'general', 'rows' => [
                $row('enabled', 'FIREWALL_ENABLED'),
                ['key' => 'app.env', 'value' => app()->environment(), 'env' => 'APP_ENV', 'secret' => false],
                $row('rules'),
            ]],
            ['key' => 'rules', 'rows' => [
                $row('blacklist'), $row('whitelist'), $row('cidr'), $row('block_countries'), $row('bots'), $row('bots_allow'),
            ]],
            ['key' => 'rate_limit', 'rows' => [
                $row('rate_limit.enabled'), $row('rate_limit.max_attempts'), $row('rate_limit.decay_seconds'), $row('rate_limit.key_prefix'),
            ]],
            ['key' => 'geoip', 'rows' => [
                $row('geoip.driver', 'FIREWALL_GEOIP_DRIVER'), $row('geoip.fail_open'), $row('geoip.cache_days'), $row('geoip.negative_cache_minutes'),
                $row('geoip.ip_api.key', 'IP_API_KEY', true),
                ['key' => 'firewall.geoip.maxmind.database', 'value' => is_file((string) config('firewall.geoip.maxmind.database')), 'env' => null, 'secret' => false],
            ]],
            ['key' => 'logging', 'rows' => [
                $row('logging.enabled'), $row('logging.table'), $row('logging.retention_days', 'FIREWALL_LOG_RETENTION_DAYS'),
                $row('logging.throttle.enabled'), $row('logging.throttle.seconds'), $row('logging.queue.enabled'),
                $row('logging.queue.connection'), $row('logging.queue.name'),
            ]],
            ['key' => 'response', 'rows' => [
                $row('response.status'), $row('response.type'),
            ]],
            ['key' => 'dashboard', 'rows' => [
                $row('dashboard.enabled', 'FIREWALL_DASHBOARD'), $row('dashboard.design', 'FIREWALL_DASHBOARD_DESIGN'),
            ]],
        ];
    }
}
