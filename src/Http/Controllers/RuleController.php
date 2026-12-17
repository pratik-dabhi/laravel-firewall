<?php

namespace PratikDabhi\Firewall\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use PratikDabhi\Firewall\Models\FirewallRule;
use PratikDabhi\Firewall\Support\Dashboard;

/**
 * The Rules page of the modern dashboard. Adding, editing, importing, toggling
 * and deleting single rules stay in DashboardController, so their routes and
 * behaviour do not change.
 */
class RuleController extends DashboardController
{
    public const BULK_LIMIT = 500;

    public const STATUSES = ['active', 'disabled', 'expired'];

    public function rules(Request $request): View
    {
        abort_unless(Dashboard::isModern(), 404);

        $type = $request->input('type');
        $type = is_string($type) && in_array($type, self::RULE_TYPES, true) ? $type : null;

        $status = $request->input('status');
        $status = is_string($status) && in_array($status, self::STATUSES, true) ? $status : null;

        $search = $request->input('search');
        $search = is_string($search) ? trim($search) : '';

        $query = FirewallRule::query()->orderByDesc('id');

        if ($type) {
            $query->where('rule_type', $type);
        }

        if ($search !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
            $query->where(fn ($q) => $q->where('ip_or_range', 'like', $like)->orWhere('description', 'like', $like));
        }

        match ($status) {
            'active' => $query->where('is_active', true)->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now())),
            'disabled' => $query->where('is_active', false),
            'expired' => $query->whereNotNull('expires_at')->where('expires_at', '<=', now()),
            default => null,
        };

        $rules = $query->paginate(self::RULES_PER_PAGE)->appends($request->query());

        $counts = FirewallRule::query()->selectRaw('rule_type, COUNT(*) as total')->groupBy('rule_type')->pluck('total', 'rule_type')->all();

        return view('firewall::app.rules', [
            'rules' => $rules,
            'hits' => $this->ruleHits($rules->pluck('id')->all()),
            'counts' => $counts,
            'type' => $type,
            'status' => $status,
            'search' => $search,
            'ownIp' => $request->ip(),
            'types' => self::RULE_TYPES,
        ]);
    }

    /**
     * Enable, disable or delete several rules at once.
     */
    public function bulk(Request $request)
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['enable', 'disable', 'delete'])],
            'ids' => ['required', 'array', 'min:1', 'max:'.self::BULK_LIMIT],
            'ids.*' => ['integer', 'min:1'],
        ], [
            'ids.required' => __('firewall::dashboard.rules.bulk_none'),
            'ids.min' => __('firewall::dashboard.rules.bulk_none'),
            'ids.max' => __('firewall::dashboard.rules.bulk_limit', ['max' => self::BULK_LIMIT]),
        ]);

        $query = FirewallRule::whereIn('id', array_unique($data['ids']));

        $count = FirewallRule::withoutEvents(function () use ($query, $data) {
            return match ($data['action']) {
                'delete' => $query->delete(),
                'enable' => $query->update(['is_active' => true]),
                default => $query->update(['is_active' => false]),
            };
        });

        FirewallRule::clearCache();

        return back()->with('success', trans_choice('firewall::dashboard.rules.bulk_done_'.$data['action'], $count, ['count' => $count]));
    }
}
