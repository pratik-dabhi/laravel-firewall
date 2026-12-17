@extends('firewall::app.layout', ['active' => 'system'])

@php
    $s = fn (string $key, array $replace = []) => __('firewall::dashboard.system.'.$key, $replace);
    $format = function ($row) use ($s) {
        $value = $row['value'];
        if ($row['secret']) {
            return ['badge', filled($value) ? 'success' : 'neutral', filled($value) ? $s('set') : $s('not_set')];
        }
        if (is_bool($value)) {
            return ['badge', $value ? 'success' : 'neutral', $value ? $s('on') : $s('off')];
        }
        if (is_array($value)) {
            $items = array_map(fn ($v) => is_string($v) ? class_basename($v) : (string) $v, array_values($value));
            return ['list', $items];
        }
        return ['text', ($value === null || $value === '') ? '–' : (string) $value];
    };
@endphp

@section('title', $s('title'))
@section('heading', $s('title'))

@section('content')
    @php
        $tally = collect($checks)->countBy('state');
    @endphp
    <div class="fw-page-head">
        <div>
            <h1>{{ $s('title') }}</h1>
            <p>{{ $s('subtitle') }}</p>
        </div>
        <x-firewall::button :href="route('firewall.system')" icon="refresh">{{ $s('rerun') }}</x-firewall::button>
    </div>

    <div class="fw-sumstrip">
        <div class="fw-sum fw-sum-warning"><strong>{{ $tally['warning'] ?? 0 }}</strong><span>{{ $s('sum_attention') }}</span></div>
        <div class="fw-sum fw-sum-info"><strong>{{ $tally['info'] ?? 0 }}</strong><span>{{ $s('sum_notes') }}</span></div>
        <div class="fw-sum fw-sum-ok"><strong>{{ $tally['ok'] ?? 0 }}</strong><span>{{ $s('sum_passing') }}</span></div>
        <div class="fw-sum"><strong>v{{ $counts['version'] }}</strong><span>{{ $s('count_version') }}</span></div>
    </div>

    <section class="fw-card" aria-labelledby="fw-sys-checks">
        <div class="fw-card-head"><h2 id="fw-sys-checks">{{ __('firewall::dashboard.checks.title') }}</h2></div>
        <ul class="fw-checks">
            @foreach ($checks as $check)
                @include('firewall::partials.setup-check', ['check' => $check])
            @endforeach
        </ul>
    </section>

    <section class="fw-card" aria-labelledby="fw-sys-counts">
        <div class="fw-card-head"><h2 id="fw-sys-counts">{{ $s('counts') }}</h2></div>
        <div class="fw-card-body fw-grid fw-grid-stats">
            <x-firewall::stat-card :label="$s('count_version')" :value="'v'.$counts['version']"/>
            <x-firewall::stat-card :label="$s('count_rules')" :value="$counts['rules'] === null ? $s('unavailable') : number_format($counts['rules'])" :href="route('firewall.rules.index')"/>
            <x-firewall::stat-card :label="$s('count_logs')" :value="$counts['logs'] === null ? $s('unavailable') : number_format($counts['logs'])" :href="route('firewall.logs')">
                @if ($counts['oldest'])
                    {{ $s('count_oldest') }}: <time datetime="{{ $counts['oldest']->toIso8601String() }}" title="{{ $counts['oldest']->toDateTimeString() }}">{{ $counts['oldest']->diffForHumans() }}</time>
                @endif
            </x-firewall::stat-card>
            <x-firewall::stat-card :label="$s('count_cache')" :value="$counts['cache']"/>
            <x-firewall::stat-card :label="$s('count_queue')" :value="$counts['queue']"/>
        </div>
    </section>

    <div>
        <h2 class="fw-section-title">{{ $s('config') }}</h2>
        <p class="fw-muted fw-small">{{ $s('config_text') }}</p>
    </div>

    <div class="fw-config-grid">
        @foreach ($groups as $group)
            <section class="fw-card" aria-labelledby="fw-sys-{{ $group['key'] }}">
                <div class="fw-card-head"><h2 id="fw-sys-{{ $group['key'] }}">{{ $s('groups.'.$group['key']) }}</h2></div>
                <dl class="fw-config">
                    @foreach ($group['rows'] as $row)
                        @php($f = $format($row))
                        <div class="fw-config-row">
                            <dt>
                                <code>{{ $row['key'] }}</code>
                                <span class="fw-muted">{{ $row['env'] ?: $s('config_file') }}</span>
                            </dt>
                            <dd>
                                @if ($f[0] === 'badge')
                                    <x-firewall::badge :tone="$f[1]">{{ $f[2] }}</x-firewall::badge>
                                @elseif ($f[0] === 'list')
                                    @if ($f[1] === [])
                                        –
                                    @else
                                        <span class="fw-mono">{{ implode(', ', array_slice($f[1], 0, 6)) }}</span>
                                        @if (count($f[1]) > 6)<span class="fw-muted">{{ $s('more', ['count' => count($f[1]) - 6]) }}</span>@endif
                                    @endif
                                @else
                                    <span class="fw-mono">{{ $f[1] }}</span>
                                @endif
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        @endforeach
    </div>
@endsection
