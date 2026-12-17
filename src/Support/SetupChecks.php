<?php

namespace PratikDabhi\Firewall\Support;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Is the firewall set up so that it can actually protect the application?
 * Every check is computed from existing state; nothing new is stored except
 * the middleware heartbeat.
 */
class SetupChecks
{
    public const HEARTBEAT_KEY = 'firewall_last_seen';

    public const CACHE_KEY = 'firewall_setup_checks_v1';

    public const LARGE_LOG_TABLE = 1_000_000;

    /**
     * @param  Closure():mixed  $logs  Returns a fresh query builder for the log table.
     */
    public function __construct(private Closure $logs, private ?Request $request = null) {}

    /**
     * The middleware calls this on every request; it writes at most once a day.
     */
    public static function heartbeat(): void
    {
        try {
            if (! Cache::has(self::HEARTBEAT_KEY)) {
                Cache::put(self::HEARTBEAT_KEY, time(), 86400);
            }
        } catch (Throwable) {
            // A broken cache must never break a request.
        }
    }

    /**
     * @return list<array{key:string,state:string,params:array<string,mixed>}>
     */
    public function all(): array
    {
        $cached = Cache::remember(self::CACHE_KEY, 60, fn () => [
            $this->migrations(), $this->gate(), $this->middleware(), $this->retention(), $this->geoip(), $this->cache(), $this->queue(),
        ]);

        // Depends on the current request, so it is never cached.
        array_splice($cached, 2, 0, [$this->proxies()]);

        return $cached;
    }

    /**
     * Warnings first, then notes, then what is fine.
     *
     * @return list<array{key:string,state:string,params:array<string,mixed>}>
     */
    public function sorted(): array
    {
        $order = ['warning' => 0, 'info' => 1, 'ok' => 2];
        $all = $this->all();

        usort($all, fn ($a, $b) => $order[$a['state']] <=> $order[$b['state']]);

        return $all;
    }

    public static function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    private function check(string $key, string $state, array $params = []): array
    {
        return ['key' => $key, 'state' => $state, 'params' => $params];
    }

    private function migrations(): array
    {
        $missing = [];

        try {
            $logs = config('firewall.logging.table', 'firewall_logs');

            if (! Schema::hasTable($logs)) {
                $missing[] = $logs;
            } else {
                foreach (['reason', 'rule', 'country_code', 'rule_id'] as $column) {
                    if (! Schema::hasColumn($logs, $column)) {
                        $missing[] = "{$logs}.{$column}";
                    }
                }
            }

            if (! Schema::hasTable('firewall_rules')) {
                $missing[] = 'firewall_rules';
            } elseif (! Schema::hasColumn('firewall_rules', 'expires_at')) {
                $missing[] = 'firewall_rules.expires_at';
            }
        } catch (Throwable) {
            return $this->check('migrations', 'warning', ['missing' => '?']);
        }

        return $missing === [] ? $this->check('migrations', 'ok') : $this->check('migrations', 'warning', ['missing' => implode(', ', $missing)]);
    }

    private function gate(): array
    {
        if (app()->environment('local')) {
            return $this->check('gate', 'info', ['env' => app()->environment(), 'reason' => 'local']);
        }

        if (! Gate::has('viewFirewall')) {
            return $this->check('gate', 'info', ['env' => app()->environment(), 'reason' => 'closed']);
        }

        try {
            $guest = Gate::forUser(null)->allows('viewFirewall');
        } catch (Throwable) {
            $guest = false;
        }

        return $guest ? $this->check('gate', 'warning') : $this->check('gate', 'ok');
    }

    private function proxies(): array
    {
        $request = $this->request ?? request();

        if ($request->headers->has('X-Forwarded-For') && $request->ip() === $request->server->get('REMOTE_ADDR')) {
            return $this->check('proxies', 'warning', ['ip' => $request->ip()]);
        }

        try {
            $ips = ($this->logs)()->orderByDesc('id')->limit(200)->pluck('ip_address');

            if ($ips->count() >= 50) {
                $top = $ips->countBy()->sortDesc()->first();

                if ($top / $ips->count() > 0.9) {
                    return $this->check('proxies', 'info', ['ip' => $ips->countBy()->sortDesc()->keys()->first(), 'percent' => (int) round($top / $ips->count() * 100)]);
                }
            }
        } catch (Throwable) {
            // The log table may not exist yet; the migrations check says so.
        }

        return $this->check('proxies', 'ok');
    }

    private function middleware(): array
    {
        try {
            return Cache::has(self::HEARTBEAT_KEY) ? $this->check('middleware', 'ok') : $this->check('middleware', 'warning');
        } catch (Throwable) {
            return $this->check('middleware', 'info');
        }
    }

    private function retention(): array
    {
        $days = (int) config('firewall.logging.retention_days', 0);

        try {
            $oldest = ($this->logs)()->min('created_at');
            $total = (int) ($this->logs)()->count();
        } catch (Throwable) {
            return $this->check('retention', 'info', ['days' => $days]);
        }

        if ($total >= self::LARGE_LOG_TABLE) {
            return $this->check('retention', 'warning', ['rows' => number_format($total), 'reason' => 'large']);
        }

        if ($days <= 0) {
            return $this->check('retention', 'info', ['days' => $days, 'reason' => 'off']);
        }

        if ($oldest && now()->parse($oldest)->lessThan(now()->subDays($days + 1))) {
            return $this->check('retention', 'warning', ['days' => $days, 'reason' => 'stale']);
        }

        return $this->check('retention', 'ok', ['days' => $days]);
    }

    private function geoip(): array
    {
        $countries = (array) config('firewall.block_countries', []);

        if ($countries === []) {
            return $this->check('geoip', 'ok', ['reason' => 'unused']);
        }

        $driver = config('firewall.geoip.driver', 'ip-api');
        $keyless = $driver === 'ip-api' && ! config('firewall.geoip.ip_api.key');

        return $keyless ? $this->check('geoip', 'warning') : $this->check('geoip', 'ok', ['reason' => 'used']);
    }

    private function cache(): array
    {
        if (! config('firewall.rate_limit.enabled', false)) {
            return $this->check('cache', 'ok');
        }

        $store = config('cache.default');
        $driver = config("cache.stores.{$store}.driver", $store);

        return app()->environment('production') && in_array($driver, ['array', 'file'], true)
            ? $this->check('cache', 'warning', ['driver' => $driver])
            : $this->check('cache', 'ok');
    }

    private function queue(): array
    {
        if (! config('firewall.logging.queue.enabled', false)) {
            return $this->check('queue', 'ok', ['reason' => 'off']);
        }

        $connection = config('firewall.logging.queue.connection') ?: config('queue.default');

        return config("queue.connections.{$connection}.driver", $connection) === 'sync'
            ? $this->check('queue', 'warning')
            : $this->check('queue', 'ok', ['reason' => 'on']);
    }
}
