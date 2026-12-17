@extends('firewall::app.layout', ['active' => 'logs'])

@php
    use Illuminate\Support\Carbon;

    $t = fn (string $key, array $replace = []) => __('firewall::dashboard.logs.'.$key, $replace);
    $val = fn (string $key): string => is_string(request($key)) ? request($key) : '';
    $filters = ['search', 'action', 'reason', 'country', 'from', 'to', 'date'];
    $active = collect($filters)->filter(fn ($key) => $val($key) !== '' && $val($key) !== 'all');
    $chips = $active->map(fn ($key) => [
        'label' => $t('chip_'.$key, ['value' => $val($key)]),
        'remove' => route('firewall.logs', collect(request()->query())->except([$key, 'page'])->all()),
    ])->values()->all();
    $actions = $t('actions');
@endphp

@section('title', $t('title'))
@section('heading', $t('title'))

@section('content')
    <div class="fw-page-head">
        <div>
            <h1>{{ $t('title') }}</h1>
            <p>{{ $t('subtitle') }}</p>
        </div>
    </div>

    <section class="fw-card" aria-label="{{ $t('title') }}">
        @php
            $moreCount = collect(['country', 'from', 'to', 'date'])->filter(fn ($key) => $val($key) !== '')->count();
        @endphp
        <x-firewall::filter-bar :action="route('firewall.logs')" :chips="$chips" class="fw-filter-compact">
            <x-firewall::field :label="$t('search')" name="search" class="fw-grow">
                <x-firewall::input name="search" type="search" :value="$val('search')" :placeholder="$t('search_placeholder')" autocomplete="off"/>
            </x-firewall::field>
            <x-firewall::field :label="$t('action')" name="action">
                <x-firewall::select name="action">
                    <option value="all">{{ $t('all_actions') }}</option>
                    @foreach ($actions as $value => $label)
                        <option value="{{ $value }}" @selected($val('action') === $value)>{{ $label }}</option>
                    @endforeach
                </x-firewall::select>
            </x-firewall::field>
            @if ($hasDetails)
                <x-firewall::field :label="$t('reason')" name="reason">
                    <x-firewall::select name="reason">
                        <option value="">{{ $t('all_reasons') }}</option>
                        @foreach ($reasons as $reason)
                            <option value="{{ $reason }}" @selected($val('reason') === $reason)>{{ $reason }}</option>
                        @endforeach
                    </x-firewall::select>
                </x-firewall::field>
            @endif
            <div class="fw-row">
                <x-firewall::button type="submit" variant="primary" icon="search">{{ $t('filter') }}</x-firewall::button>
                @if ($chips)<x-firewall::button :href="route('firewall.logs')">{{ $t('reset') }}</x-firewall::button>@endif
            </div>
            <details class="fw-more" @if ($moreCount) open @endif>
                <summary class="fw-btn fw-btn-sm">
                    <x-firewall::icon name="filter"/>{{ $t('more_filters') }}
                    @if ($moreCount)<x-firewall::badge tone="info">{{ $moreCount }}</x-firewall::badge>@endif
                </summary>
                <div class="fw-more-grid">
                    @if ($hasDetails)
                        <x-firewall::field :label="$t('country')" name="country">
                            <x-firewall::input name="country" maxlength="2" :value="$val('country')" :placeholder="$t('country_placeholder')"/>
                        </x-firewall::field>
                    @endif
                    <x-firewall::field :label="$t('from')" name="from"><x-firewall::input name="from" type="date" :value="$val('from')"/></x-firewall::field>
                    <x-firewall::field :label="$t('to')" name="to"><x-firewall::input name="to" type="date" :value="$val('to')"/></x-firewall::field>
                    <x-firewall::field :label="$t('per_page')" name="per_page">
                        <x-firewall::select name="per_page">
                            @foreach ($pageSizes as $size)
                                <option value="{{ $size }}" @selected($perPage === $size)>{{ $size }}</option>
                            @endforeach
                        </x-firewall::select>
                    </x-firewall::field>
                </div>
            </details>
        </x-firewall::filter-bar>

        @if ($logs->count() === 0)
            @if ($chips)
                <x-firewall::empty-state :title="$t('no_match_title')" icon="search">{{ $t('no_match_text') }}</x-firewall::empty-state>
            @else
                <x-firewall::empty-state :title="$t('empty_title')" icon="inbox">{{ $t('empty_text') }}</x-firewall::empty-state>
            @endif
        @else
            <x-firewall::table :caption="$t('caption')" :cards="true">
                <thead>
                    <tr>
                        <th scope="col">{{ $t('col_time') }}</th>
                        <th scope="col">{{ $t('col_ip') }}</th>
                        <th scope="col">{{ $t('col_reason') }}</th>
                        @if ($hasDetails)<th scope="col">{{ $t('col_country') }}</th>@endif
                        <th scope="col">{{ $t('col_request') }}</th>
                        <th scope="col" class="fw-col-end">{{ $t('col_actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($logs as $log)
                        @php
                            $at = Carbon::parse($log->created_at);
                            $ip = $log->ip_address;
                            $cover = $coverage[$ip] ?? null;
                            $reason = ($hasDetails ? ($log->reason ?? null) : null) ?: $log->action;
                        @endphp
                        <tr>
                            <td data-label="{{ $t('col_time') }}" class="fw-nowrap">
                                <time datetime="{{ $at->toIso8601String() }}" title="{{ $at->toDateTimeString() }}">{{ $at->diffForHumans(short: true) }}</time>
                            </td>
                            <td data-label="{{ $t('col_ip') }}" class="fw-mono">{{ $ip }}</td>
                            <td data-label="{{ $t('col_reason') }}">
                                <x-firewall::badge :tone="$log->action === 'ratelimit' ? 'warning' : 'neutral'">{{ $reason }}</x-firewall::badge>
                            </td>
                            @if ($hasDetails)
                                <td data-label="{{ $t('col_country') }}">{{ $log->country_code ?? '–' }}</td>
                            @endif
                            <td data-label="{{ $t('col_request') }}">
                                <details class="fw-details">
                                    <summary><span class="fw-mono">{{ $log->method }} {{ \Illuminate\Support\Str::limit($log->path, 48) }}</span></summary>
                                    <dl class="fw-dl">
                                        <dt>{{ $t('full_path') }}</dt><dd class="fw-mono">{{ $log->path }}</dd>
                                        <dt>{{ $t('user_agent') }}</dt><dd>{{ $log->user_agent ?: $t('no_user_agent') }}</dd>
                                        @if ($hasDetails && ($log->rule || $log->rule_id))
                                            <dt>{{ $t('matched_rule') }}</dt>
                                            <dd>
                                                {{ $log->rule }}
                                                @if ($log->rule_id)
                                                    @if (isset($ruleRows[$log->rule_id]))
                                                        <span class="fw-mono">#{{ $log->rule_id }} {{ $ruleRows[$log->rule_id] }}</span>
                                                    @else
                                                        <span class="fw-muted">#{{ $log->rule_id }} · {{ $t('rule_gone') }}</span>
                                                    @endif
                                                @endif
                                            </dd>
                                        @endif
                                    </dl>
                                </details>
                            </td>
                            <td class="fw-col-end">
                                <div class="fw-row fw-row-end">
                                    @if ($ip === $ownIp)
                                        <x-firewall::badge tone="info">{{ $t('your_ip') }}</x-firewall::badge>
                                    @elseif ($cover)
                                        <x-firewall::badge :tone="$cover['state'] === 'blocked' ? 'danger' : 'success'" :icon="$cover['state'] === 'blocked' ? 'ban' : 'check'">
                                            {{ $t($cover['state'] === 'blocked' ? 'blocked_badge' : 'allowed_badge', ['entry' => $cover['entry']]) }}
                                        </x-firewall::badge>
                                    @else
                                        @foreach (['blacklist' => ['block', 'ban'], 'whitelist' => ['allow', 'check']] as $type => [$key, $icon])
                                            <form method="POST" action="{{ route('firewall.rules.store') }}">
                                                @csrf
                                                <input type="hidden" name="rule_type" value="{{ $type }}">
                                                <input type="hidden" name="ip_or_range" value="{{ $ip }}">
                                                <input type="hidden" name="description" value="{{ $t($key.'_description') }}">
                                                <x-firewall::button type="submit" size="sm" :icon="$icon" :aria-label="$t($key.'_label', ['ip' => $ip])">{{ $t($key) }}</x-firewall::button>
                                            </form>
                                        @endforeach
                                    @endif
                                    <x-firewall::copy-button :text="$ip" :label="$t('copy_ip', ['ip' => $ip])"/>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-firewall::table>
            <x-firewall::pagination :paginator="$logs"/>
        @endif
    </section>
@endsection
