@extends('firewall::app.layout', ['active' => 'overview'])

@php
    $change = $stats['change'];
    $rules = $stats['rules'];
    $top = $stats['top_reason'];
@endphp

@section('title', __('firewall::dashboard.overview.title'))
@section('heading', __('firewall::dashboard.overview.title'))

@section('content')
    <div class="fw-page-head">
        <div>
            <h1>{{ __('firewall::dashboard.overview.title') }}</h1>
            <p>{{ __('firewall::dashboard.overview.subtitle') }}</p>
        </div>
    </div>

    <div class="fw-grid fw-grid-stats">
        <x-firewall::stat-card :label="__('firewall::dashboard.overview.blocks_today')" :value="number_format($stats['today'])" :href="route('firewall.logs', ['date' => now()->toDateString()])">
            @if ($change === null)
                <span class="fw-muted">{{ __('firewall::dashboard.overview.vs_yesterday') }}: –</span>
            @else
                <x-firewall::badge :tone="$change > 0 ? 'warning' : 'success'" :icon="$change > 0 ? 'alert' : 'check'">
                    <span class="fw-sr-only">{{ __($change > 0 ? 'firewall::dashboard.overview.up' : 'firewall::dashboard.overview.down', ['percent' => abs($change)]) }}</span>
                    <span aria-hidden="true">{{ $change > 0 ? '+' : '' }}{{ $change }}%</span>
                </x-firewall::badge>
                <span class="fw-muted" aria-hidden="true">{{ __('firewall::dashboard.overview.vs_yesterday') }}</span>
            @endif
        </x-firewall::stat-card>

        <x-firewall::stat-card :label="__('firewall::dashboard.overview.blocks_week')" :value="number_format($stats['week'])" :href="route('firewall.logs')">
            {{ __('firewall::dashboard.overview.blocks_week_hint') }}
        </x-firewall::stat-card>

        <x-firewall::stat-card :label="__('firewall::dashboard.overview.active_rules')" :value="$rules ? number_format($rules['active']) : '–'" :href="\Illuminate\Support\Facades\Route::has('firewall.rules.index') ? route('firewall.rules.index') : null">
            @if ($rules === null)
                {{ __('firewall::dashboard.overview.rules_unavailable') }}
            @elseif ($rules['expiring'] > 0)
                <x-firewall::badge tone="warning" icon="alert">{{ __('firewall::dashboard.overview.expiring', ['count' => $rules['expiring']]) }}</x-firewall::badge>
            @else
                {{ __('firewall::dashboard.overview.no_expiring') }}
            @endif
        </x-firewall::stat-card>

        <x-firewall::stat-card :label="__('firewall::dashboard.overview.top_reason')" :value="$top ? $top['label'] : __('firewall::dashboard.overview.none')">
            @if ($top){{ __('firewall::dashboard.overview.top_reason_hint', ['count' => number_format($top['total'])]) }}@endif
        </x-firewall::stat-card>
    </div>

    @if ($stats['total'] === 0 && $stats['today'] === 0)
        <section class="fw-card">
            <x-firewall::empty-state :title="__('firewall::dashboard.overview.empty_title')" icon="shield">
                {{ __('firewall::dashboard.overview.empty_text') }}
                <x-slot:actions>
                    <div class="fw-stack">
                        <span class="fw-muted">{{ __('firewall::dashboard.overview.empty_hint') }}</span>
                        <x-firewall::code>Route::middleware('firewall')->group(function () {
    // your routes
});</x-firewall::code>
                    </div>
                </x-slot:actions>
            </x-firewall::empty-state>
        </section>
        @if ($checks)
            <div class="fw-split">
                @if ($checks)
                    <section class="fw-card fw-side" aria-labelledby="fw-checks">
                        <div class="fw-card-head">
                            <div>
                                <h2 id="fw-checks">{{ __('firewall::dashboard.overview.checks_title') }}</h2>
                                <p class="fw-muted fw-small">{{ trans_choice('firewall::dashboard.overview.checks_attention', count($checks), ['count' => count($checks)]) }}</p>
                            </div>
                            <x-firewall::button :href="route('firewall.system')" size="sm" icon="arrow-right">{{ __('firewall::dashboard.overview.checks_details') }}</x-firewall::button>
                        </div>
                        <ul class="fw-checks">
                            @foreach ($checks as $check)
                                @include('firewall::partials.setup-check', ['check' => $check])
                            @endforeach
                        </ul>
                    </section>
                @endif
                </div>
        @endif
    @else
        <div class="fw-split">
        <section class="fw-card fw-main" aria-labelledby="fw-hourly">
            <div class="fw-card-head"><h2 id="fw-hourly">{{ __('firewall::dashboard.overview.hourly_title') }}</h2></div>
            <div class="fw-card-body">
                <x-firewall::bar-chart :title="__('firewall::dashboard.overview.hourly_label')" :series="$stats['hourly']"/>
            </div>
        </section>

        <section class="fw-card fw-side" aria-labelledby="fw-reasons">
                <div class="fw-card-head">
                    <h2 id="fw-reasons">{{ __('firewall::dashboard.overview.reasons_title') }}</h2>
                    <x-firewall::badge>{{ __('firewall::dashboard.overview.reasons_total', ['count' => number_format($stats['today'])]) }}</x-firewall::badge>
                </div>
                <div class="fw-bars-wrap">
                    @if ($stats['reasons'])
                        <x-firewall::bars :total="$stats['today']" :items="collect($stats['reasons'])->map(fn ($r) => ['label' => $r['label'], 'value' => $r['value'], 'href' => route('firewall.logs', [$r['filter'] => $r['key']])])->all()"/>
                    @else
                        <p class="fw-muted">{{ __('firewall::dashboard.overview.none') }}</p>
                    @endif
                </div>
            </section>
        </div>

        <div class="fw-split">
            <section class="fw-card fw-main" aria-labelledby="fw-recent">
                <div class="fw-card-head">
                    <h2 id="fw-recent">{{ __('firewall::dashboard.overview.recent_title') }}</h2>
                    <x-firewall::button :href="route('firewall.logs')" size="sm" icon="arrow-right">{{ __('firewall::dashboard.overview.view_all') }}</x-firewall::button>
                </div>
                <x-firewall::table :caption="__('firewall::dashboard.overview.recent_caption')" :cards="true">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('firewall::dashboard.overview.col_time') }}</th>
                            <th scope="col">{{ __('firewall::dashboard.overview.col_ip') }}</th>
                            <th scope="col">{{ __('firewall::dashboard.overview.col_reason') }}</th>
                            <th scope="col" class="fw-col-end">{{ __('firewall::dashboard.overview.col_actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($stats['recent'] as $row)
                            @php($at = \Illuminate\Support\Carbon::parse($row['at']))
                            <tr>
                                <td data-label="{{ __('firewall::dashboard.overview.col_time') }}">
                                    <time datetime="{{ $at->toIso8601String() }}" title="{{ $at->toDateTimeString() }}">{{ $at->diffForHumans(short: true) }}</time>
                                </td>
                                <td data-label="{{ __('firewall::dashboard.overview.col_ip') }}">
                                    <span class="fw-mono">{{ $row['ip'] }}</span>
                                    <span class="fw-muted fw-small">{{ $row['method'] }} {{ \Illuminate\Support\Str::limit($row['path'], 40) }}</span>
                                </td>
                                <td data-label="{{ __('firewall::dashboard.overview.col_reason') }}"><x-firewall::badge>{{ $row['reason'] }}</x-firewall::badge></td>
                                <td class="fw-col-end">
                                    @if ($row['ip'] === $ownIp)
                                        <x-firewall::badge tone="info">{{ __('firewall::dashboard.overview.your_ip') }}</x-firewall::badge>
                                    @else
                                        <form method="POST" action="{{ route('firewall.rules.store') }}">
                                            @csrf
                                            <input type="hidden" name="rule_type" value="blacklist">
                                            <input type="hidden" name="ip_or_range" value="{{ $row['ip'] }}">
                                            <input type="hidden" name="description" value="{{ __('firewall::dashboard.overview.block_description') }}">
                                            <button type="submit" class="fw-btn fw-btn-sm" aria-label="{{ __('firewall::dashboard.overview.block_ip_label', ['ip' => $row['ip']]) }}">
                                                <x-firewall::icon name="ban"/>{{ __('firewall::dashboard.overview.block_ip') }}
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-firewall::table>
            </section>
            @if ($checks)
                <section class="fw-card fw-side" aria-labelledby="fw-checks">
                    <div class="fw-card-head">
                        <div>
                            <h2 id="fw-checks">{{ __('firewall::dashboard.overview.checks_title') }}</h2>
                            <p class="fw-muted fw-small">{{ trans_choice('firewall::dashboard.overview.checks_attention', count($checks), ['count' => count($checks)]) }}</p>
                        </div>
                        <x-firewall::button :href="route('firewall.system')" size="sm" icon="arrow-right">{{ __('firewall::dashboard.overview.checks_details') }}</x-firewall::button>
                    </div>
                    <ul class="fw-checks">
                        @foreach ($checks as $check)
                            @include('firewall::partials.setup-check', ['check' => $check])
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    @endif
@endsection
