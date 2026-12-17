<?php

namespace PratikDabhi\Firewall\Support;

use Carbon\CarbonImmutable;
use Closure;
use DateTimeInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use PratikDabhi\Firewall\Models\FirewallRule;
use PratikDabhi\Firewall\Services\FirewallManager;
use Throwable;

/**
 * Everything the Overview page shows, from a handful of bounded queries
 * (six at most) that are cached for a short time.
 */
class DashboardStats
{
    public const CACHE_KEY = 'firewall_overview_v1';

    public const CACHE_SECONDS = 30;

    public const RECENT = 10;

    /**
     * @param  Closure():mixed  $logs  Returns a fresh query builder for the log table.
     */
    public function __construct(private Closure $logs) {}

    /**
     * @return array{
     *     today:int, yesterday:int, change:?int, week:int, total:int,
     *     rules:?array{active:int, expiring:int}, top_reason:?array{label:string,total:int},
     *     hourly:list<array{label:string,value:int}>,
     *     reasons:list<array{label:string,value:int,filter:string,key:string}>,
     *     recent:list<array<string,mixed>>
     * }
     */
    public function get(): array
    {
        $data = Cache::remember(self::CACHE_KEY, self::CACHE_SECONDS, fn () => $this->compute());

        // Blocks the log throttle did not write as rows still count towards today.
        $suppressed = (int) Cache::get(FirewallManager::suppressedCounterKey(), 0);
        $data['today'] += $suppressed;
        $data['change'] = $this->change($data['today'], $data['yesterday']);

        return $data;
    }

    public static function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    private function query(): mixed
    {
        return ($this->logs)();
    }

    private function compute(): array
    {
        $now = CarbonImmutable::now();
        $startOfDay = $now->startOfDay();
        $details = $this->hasDetails();

        $today = $this->query()->where('created_at', '>=', $startOfDay)->count();
        $yesterday = $this->query()->where('created_at', '>=', $startOfDay->subDay())->where('created_at', '<', $startOfDay)->count();
        $week = $this->query()->where('created_at', '>=', $startOfDay->subDays(6))->count();
        $total = $this->query()->count();

        $reasons = $this->reasons($startOfDay, $details);

        return [
            'today' => $today,
            'yesterday' => $yesterday,
            'change' => null,
            'week' => $week,
            'total' => $total,
            'rules' => $this->rules(),
            'top_reason' => isset($reasons[0]) ? ['label' => $reasons[0]['label'], 'total' => $reasons[0]['value']] : null,
            'hourly' => $this->hourly($now),
            'reasons' => $reasons,
            'recent' => $this->recent($details),
        ];
    }

    private function change(int $today, int $yesterday): ?int
    {
        if ($yesterday === 0) {
            return null;
        }

        return (int) round((($today - $yesterday) / $yesterday) * 100);
    }

    private function hasDetails(): bool
    {
        try {
            return Schema::hasColumn(config('firewall.logging.table', 'firewall_logs'), 'reason');
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * @return array{active:int, expiring:int}|null
     */
    private function rules(): ?array
    {
        try {
            $active = FirewallRule::getActiveRules()->flatten(1);

            $expiring = $active->filter(fn ($rule) => $rule->expires_at !== null && $rule->expires_at->lessThan(now()->addDay()))->count();

            return ['active' => $active->count(), 'expiring' => $expiring];
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Blocks per hour for the last 24 hours, oldest first. Grouped in PHP so
     * the same code runs on SQLite, MySQL and PostgreSQL.
     *
     * @return list<array{label:string,value:int}>
     */
    private function hourly(CarbonImmutable $now): array
    {
        $first = $now->startOfHour()->subHours(23);

        $buckets = [];
        for ($i = 0; $i < 24; $i++) {
            $buckets[$first->addHours($i)->format('Y-m-d H')] = 0;
        }

        $times = $this->query()->where('created_at', '>=', $first)->pluck('created_at');

        foreach ($times as $time) {
            $key = $time instanceof DateTimeInterface ? $time->format('Y-m-d H') : substr((string) $time, 0, 13);

            if (isset($buckets[$key])) {
                $buckets[$key]++;
            }
        }

        $series = [];
        foreach ($buckets as $key => $value) {
            $series[] = ['label' => substr($key, 11).':00', 'value' => $value];
        }

        return $series;
    }

    /**
     * Today's blocks grouped by reason, falling back to the action for rows
     * written before the reason column existed.
     *
     * @return list<array{label:string,value:int,filter:string,key:string}>
     */
    private function reasons(CarbonImmutable $startOfDay, bool $details): array
    {
        $query = $this->query()->where('created_at', '>=', $startOfDay);

        $rows = $details
            ? $query->select('reason', 'action')->selectRaw('COUNT(*) as total')->groupBy('reason', 'action')->get()
            : $query->select('action')->selectRaw('COUNT(*) as total')->groupBy('action')->get();

        $merged = [];
        foreach ($rows as $row) {
            $reason = $details ? ($row->reason ?? null) : null;
            $key = $reason ?: $row->action;
            $merged[$key] ??= ['label' => $key, 'value' => 0, 'filter' => $reason ? 'reason' : 'action', 'key' => $key];
            $merged[$key]['value'] += (int) $row->total;
        }

        $merged = array_values($merged);
        usort($merged, fn ($a, $b) => [$b['value'], $a['label']] <=> [$a['value'], $b['label']]);

        return array_slice($merged, 0, 6);
    }

    /**
     * @return list<array<string,mixed>>
     */
    private function recent(bool $details): array
    {
        $columns = ['id', 'ip_address', 'method', 'path', 'action', 'created_at'];

        if ($details) {
            $columns[] = 'reason';
        }

        return $this->query()->orderByDesc('created_at')->orderByDesc('id')->limit(self::RECENT)->get($columns)
            ->map(function ($row) use ($details) {
                $at = $row->created_at instanceof DateTimeInterface ? CarbonImmutable::instance($row->created_at) : CarbonImmutable::parse($row->created_at);

                return [
                    'ip' => $row->ip_address,
                    'method' => $row->method,
                    'path' => $row->path,
                    'reason' => ($details ? ($row->reason ?? null) : null) ?: $row->action,
                    'at' => $at->toIso8601String(),
                ];
            })->all();
    }
}
