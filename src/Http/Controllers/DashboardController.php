<?php

namespace PratikDabhi\Firewall\Http\Controllers;

use Carbon\Carbon;
use Closure;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use PratikDabhi\Firewall\Models\FirewallRule;
use PratikDabhi\Firewall\Services\FirewallManager;
use PratikDabhi\Firewall\Support\IpRange;
use Throwable;

class DashboardController extends Controller
{
    public const RULE_TYPES = ['blacklist', 'whitelist', 'cidr'];

    public const IMPORT_LIMIT = 500;

    public const RULES_PER_PAGE = 25;

    /**
     * Get the base query builder for firewall logs.
     */
    protected function getLogQuery()
    {
        $modelClass = config('firewall.logging.model');
        if ($modelClass && class_exists($modelClass)) {
            return $modelClass::query();
        }

        $table = config('firewall.logging.table', 'firewall_logs');

        return DB::table($table);
    }

    protected function logsHaveDetails(): bool
    {
        try {
            return Schema::hasColumn(config('firewall.logging.table', 'firewall_logs'), 'reason');
        } catch (Throwable $e) {
            return false;
        }
    }

    /**
     * Display the firewall dashboard.
     */
    public function index(): View
    {
        $today = now()->startOfDay();

        [$todayBlocks, $totalLogs, $threats] = $this->getDashboardStats($today);

        $rules = null;
        $hits = [];

        try {
            $rules = FirewallRule::latest('id')->paginate(self::RULES_PER_PAGE, ['*'], 'rules_page');
            $hits = $this->ruleHits($rules->pluck('id')->all());
        } catch (Throwable $e) {
            // The rules table is missing until migrations have run.
        }

        return view('firewall::dashboard', [
            'todayBlocks' => $todayBlocks,
            'totalLogs' => $totalLogs,
            'threats' => $threats,
            'status' => $this->getFirewallStatus(),
            'rules' => $rules,
            'hits' => $hits,
        ]);
    }

    /**
     * How many logged blocks each database rule caused.
     *
     * @return array<int, int>
     */
    protected function ruleHits(array $ids): array
    {
        if ($ids === [] || ! $this->logsHaveDetails()) {
            return [];
        }

        return $this->getLogQuery()
            ->select('rule_id')
            ->selectRaw('COUNT(*) as total')
            ->whereIn('rule_id', $ids)
            ->groupBy('rule_id')
            ->pluck('total', 'rule_id')
            ->all();
    }

    /**
     * Display firewall logs with filtering options.
     */
    public function logs(Request $request): View
    {
        $query = $this->getLogQuery()->orderByDesc('created_at');

        $this->applyFilters($query, $request);

        $logs = $query->paginate(50)->appends($request->query());

        return view('firewall::logs', [
            'logs' => $logs,
            'totalEntries' => $this->getLogQuery()->count(),
            'hasDetails' => $this->logsHaveDetails(),
            'latestEvent' => $this->getLogQuery()
                ->select(['id', 'ip_address', 'action', 'created_at'])
                ->latest('created_at')
                ->first(),
        ]);
    }

    /**
     * Get dashboard statistics.
     *
     * @param  Carbon  $today
     */
    protected function getDashboardStats($today): array
    {
        // Blocks the log throttle did not write as rows still count.
        $suppressed = (int) Cache::get(FirewallManager::suppressedCounterKey(), 0);

        $todayBlocks = $this->getLogQuery()->where('created_at', '>=', $today)->count() + $suppressed;

        $totalLogs = $this->getLogQuery()->count();

        $threats = $this->getLogQuery()
            ->select('action')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('action')
            ->orderBy('total', 'desc')
            ->pluck('total', 'action')
            ->toArray();

        return [$todayBlocks, $totalLogs, $threats];
    }

    /**
     * Get firewall status from configuration.
     */
    protected function getFirewallStatus(): bool
    {
        return (bool) config('firewall.enabled', true);
    }

    /**
     * Apply filters to the logs query.
     *
     * @param  Builder  $query
     */
    protected function applyFilters($query, Request $request): void
    {
        if ($search = $request->input('search')) {
            $query->where('ip_address', 'LIKE', "%{$search}%");
        }

        if ($action = $request->input('action')) {
            if ($action !== 'all') {
                $query->where('action', $action);
            }
        }

        if (($reason = $request->input('reason')) && $this->logsHaveDetails()) {
            $query->where('reason', $reason);
        }

        if ($date = $request->input('date')) {
            $query->whereDate('created_at', $date);
        }
    }

    /**
     * Validation for the "IP or range" value, shared by add, edit and import.
     */
    protected function ipRules(?int $ignoreId = null): array
    {
        return [
            'bail',
            'required',
            'string',
            'max:255',
            function (string $attribute, mixed $value, Closure $fail) {
                if (! IpRange::isValid($value)) {
                    $fail('Enter a valid IPv4 or IPv6 address, or a CIDR range such as 10.0.0.0/8.');
                }
            },
            Rule::unique(FirewallRule::class, 'ip_or_range')->ignore($ignoreId),
        ];
    }

    protected function ipMessages(): array
    {
        return ['ip_or_range.unique' => 'A rule for this IP or range already exists.'];
    }

    /**
     * Store a new firewall rule.
     */
    public function storeRule(Request $request)
    {
        $data = $request->validate([
            'rule_type' => ['required', Rule::in(self::RULE_TYPES)],
            'ip_or_range' => $this->ipRules(),
            'description' => 'nullable|string|max:255',
            'expires_at' => 'nullable|date|after:now',
        ], $this->ipMessages());

        FirewallRule::create([
            'rule_type' => $data['rule_type'],
            'ip_or_range' => $data['ip_or_range'],
            'description' => $data['description'] ?? null,
            'expires_at' => $data['expires_at'] ?? null,
        ]);

        return back()->with('success', 'Rule added successfully.');
    }

    /**
     * Add many rules at once. One entry per line: "ip", or "ip,type,description".
     */
    public function importRules(Request $request)
    {
        $data = $request->validate([
            'entries' => 'required|string|max:100000',
            'rule_type' => ['required', Rule::in(self::RULE_TYPES)],
        ]);

        // Keys stay the original line numbers so errors point at the right line.
        $lines = array_filter(
            array_map('trim', preg_split('/\R/', $data['entries'])),
            fn ($line) => $line !== ''
        );

        if (count($lines) > self::IMPORT_LIMIT) {
            return back()->withErrors(['entries' => 'Import at most '.self::IMPORT_LIMIT.' lines at a time.']);
        }

        $existing = FirewallRule::pluck('ip_or_range')->flip()->all();
        $added = 0;
        $duplicates = 0;
        $invalid = [];

        foreach ($lines as $number => $line) {
            [$value, $type, $description] = array_map('trim', array_pad(str_getcsv($line), 3, ''));

            if (! IpRange::isValid($value)) {
                $invalid[] = $number + 1;

                continue;
            }

            if (isset($existing[$value])) {
                $duplicates++;

                continue;
            }

            FirewallRule::withoutEvents(fn () => FirewallRule::create([
                'rule_type' => in_array($type, self::RULE_TYPES, true) ? $type : $data['rule_type'],
                'ip_or_range' => $value,
                'description' => $description !== '' ? substr($description, 0, 255) : null,
            ]));

            $existing[$value] = true;
            $added++;
        }

        FirewallRule::clearCache();

        $message = "Imported {$added} rule(s), skipped {$duplicates} duplicate(s)";
        $message .= $invalid ? ', '.count($invalid).' invalid line(s): '.implode(', ', array_slice($invalid, 0, 20)).'.' : '.';

        return back()->with('success', $message);
    }

    public function editRule(int|string $id): View
    {
        return view('firewall::rule-edit', ['rule' => FirewallRule::findOrFail($id)]);
    }

    public function updateRule(Request $request, int|string $id)
    {
        $rule = FirewallRule::findOrFail($id);

        $data = $request->validate([
            'rule_type' => ['required', Rule::in(self::RULE_TYPES)],
            'ip_or_range' => $this->ipRules($rule->id),
            'description' => 'nullable|string|max:255',
            'expires_at' => 'nullable|date',
        ], $this->ipMessages());

        $rule->update([
            'rule_type' => $data['rule_type'],
            'ip_or_range' => $data['ip_or_range'],
            'description' => $data['description'] ?? null,
            'expires_at' => $data['expires_at'] ?? null,
        ]);

        return redirect()->route('firewall.dashboard')->with('success', 'Rule updated successfully.');
    }

    /**
     * Switch a rule on or off without deleting it.
     */
    public function toggleRule(int|string $id)
    {
        $rule = FirewallRule::findOrFail($id);
        $rule->update(['is_active' => ! $rule->is_active]);

        return back()->with('success', $rule->is_active ? 'Rule enabled.' : 'Rule disabled.');
    }

    /**
     * Delete a firewall rule.
     */
    public function destroyRule(int|string $id)
    {
        FirewallRule::where('id', $id)->get()->each->delete();

        return back()->with('success', 'Rule deleted successfully.');
    }
}
