@extends('firewall::app.layout', ['active' => 'rules'])

@php
    use Illuminate\Support\Carbon;

    $r = fn (string $key, array $replace = []) => __('firewall::dashboard.rules.'.$key, $replace);
    $showAdd = request()->boolean('new') || $errors->hasAny(['rule_type', 'ip_or_range', 'description', 'expires_at', 'self_block']);
    $showImport = request()->boolean('import') || $errors->has('entries');
    $inline = $showAdd || $showImport;
    $query = fn (array $extra) => route('firewall.rules.index', array_filter(array_merge(request()->only(['search', 'status']), $extra), fn ($v) => $v !== null && $v !== ''));
    $tabs = [['label' => $r('tab_all'), 'href' => $query(['type' => null]), 'active' => ! $type, 'count' => array_sum($counts)]];
    foreach ($types as $name) {
        $tabs[] = ['label' => $r('types.'.$name), 'href' => $query(['type' => $name]), 'active' => $type === $name, 'count' => $counts[$name] ?? 0];
    }
    $filtered = $type || $status || $search !== '';
@endphp

@section('title', $r('title'))
@section('heading', $r('title'))

@section('content')
    <div class="fw-page-head">
        <div>
            <h1>{{ $r('title') }}</h1>
            <p>{{ $r('subtitle') }} <span class="fw-mono">{{ $r('your_ip', ['ip' => $ownIp]) }}</span></p>
        </div>
        <div class="fw-row">
            <x-firewall::button :href="route('firewall.rules.index', ['import' => 1])" data-fw-open="fw-import" icon="arrow-right">{{ $r('import') }}</x-firewall::button>
            <x-firewall::button :href="route('firewall.rules.index', ['new' => 1])" data-fw-open="fw-add" variant="primary" icon="plus">{{ $r('add') }}</x-firewall::button>
        </div>
    </div>

    @if ($showAdd)
        <section class="fw-card" aria-labelledby="fw-add-title">
            <div class="fw-card-head"><h2 id="fw-add-title">{{ $r('add') }}</h2></div>
            <form method="POST" action="{{ route('firewall.rules.store') }}">
                @csrf
                <div class="fw-form-section">
                    <div><h2>{{ $r('section_rule') }}</h2><p>{{ $r('section_rule_text') }}</p></div>
                    @include('firewall::partials.rule-fields', ['rule' => null, 'part' => 'rule', 'grid' => true])
                </div>
                <div class="fw-form-section">
                    <div><h2>{{ $r('section_schedule') }}</h2><p>{{ $r('section_schedule_text') }}</p></div>
                    @include('firewall::partials.rule-fields', ['rule' => null, 'part' => 'schedule', 'grid' => true])
                </div>
                <div class="fw-form-actions">
                    <span></span>
                    <div class="fw-row">
                        <x-firewall::button :href="route('firewall.rules.index')">{{ $r('cancel') }}</x-firewall::button>
                        <x-firewall::button type="submit" variant="primary">{{ $r('save') }}</x-firewall::button>
                    </div>
                </div>
            </form>
        </section>
    @endif

    @if ($showImport)
        <section class="fw-card fw-card-narrow" aria-labelledby="fw-import-title">
            <div class="fw-card-head"><h2 id="fw-import-title">{{ $r('import_title') }}</h2></div>
            <form method="POST" action="{{ route('firewall.rules.import') }}" class="fw-card-body fw-stack">
                @csrf
                @include('firewall::partials.rule-import-fields')
                <div class="fw-row">
                    <x-firewall::button type="submit" variant="primary">{{ $r('import_submit') }}</x-firewall::button>
                    <x-firewall::button :href="route('firewall.rules.index')">{{ $r('cancel') }}</x-firewall::button>
                </div>
            </form>
        </section>
    @endif

    <section class="fw-card" aria-label="{{ $r('title') }}">
        <div class="fw-toolbar">
        <x-firewall::tabs :label="$r('tabs_label')" :items="$tabs"/>

        <x-firewall::filter-bar :action="route('firewall.rules.index')" class="fw-filter-compact">
            @if ($type)<input type="hidden" name="type" value="{{ $type }}">@endif
            <x-firewall::field :label="$r('search')" name="search" class="fw-grow">
                <x-firewall::input name="search" type="search" :value="$search" :placeholder="$r('search_placeholder')" autocomplete="off"/>
            </x-firewall::field>
            <x-firewall::field :label="$r('status')" name="status">
                <x-firewall::select name="status">
                    <option value="">{{ $r('all_statuses') }}</option>
                    @foreach ($r('statuses') as $value => $label)
                        <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                    @endforeach
                </x-firewall::select>
            </x-firewall::field>
            <div class="fw-row">
                <x-firewall::button type="submit" icon="search">{{ $r('filter') }}</x-firewall::button>
                @if ($filtered)<x-firewall::button :href="route('firewall.rules.index')">{{ $r('reset') }}</x-firewall::button>@endif
            </div>
        </x-firewall::filter-bar>
        </div>

        @if ($rules->count() === 0)
            @if ($filtered)
                <x-firewall::empty-state :title="$r('no_match_title')" icon="search">{{ $r('no_match_text') }}</x-firewall::empty-state>
            @else
                <x-firewall::empty-state :title="$r('empty_title')" icon="sliders">{{ $r('empty_text') }}</x-firewall::empty-state>
            @endif
        @else
            <form method="POST" action="{{ route('firewall.rules.bulk') }}" id="fw-bulk" data-fw-bulk>
                @csrf
                <div class="fw-bulkbar" role="group" aria-label="{{ $r('bulk_label') }}">
                    <span class="fw-bulkbar-count" aria-live="polite"><strong data-fw-bulk-count>0</strong> {{ $r('selected') }}</span>
                    <button type="submit" name="action" value="enable" class="fw-btn fw-btn-sm">{{ $r('enable') }}</button>
                    <button type="submit" name="action" value="disable" class="fw-btn fw-btn-sm">{{ $r('disable') }}</button>
                    <button type="submit" name="action" value="delete" class="fw-btn fw-btn-sm fw-btn-danger" data-fw-confirm="{{ $r('confirm_delete') }}">{{ $r('delete') }}</button>
                </div>
            </form>

            <x-firewall::table :caption="$r('caption')" :cards="true">
                <thead>
                    <tr>
                        <th scope="col" class="fw-col-check"><input type="checkbox" data-fw-select-all aria-label="{{ $r('select_all') }}"></th>
                        <th scope="col">{{ $r('col_type') }}</th>
                        <th scope="col">{{ $r('col_ip') }}</th>
                        <th scope="col">{{ $r('col_description') }}</th>
                        <th scope="col">{{ $r('col_status') }}</th>
                        <th scope="col">{{ $r('col_expires') }}</th>
                        <th scope="col" class="fw-col-end">{{ $r('col_hits') }}</th>
                        <th scope="col" class="fw-col-end">{{ $r('col_actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rules as $rule)
                        @php
                            $expired = $rule->isExpired();
                            $state = ! $rule->is_active ? 'disabled' : ($expired ? 'expired' : 'active');
                            $tone = ['active' => 'success', 'disabled' => 'neutral', 'expired' => 'warning'][$state];
                            $icon = ['active' => 'check', 'disabled' => 'ban', 'expired' => 'alert'][$state];
                        @endphp
                        <tr>
                            <td class="fw-col-check"><input type="checkbox" form="fw-bulk" name="ids[]" value="{{ $rule->id }}" data-fw-select aria-label="{{ $r('select_rule', ['ip' => $rule->ip_or_range]) }}"></td>
                            <td data-label="{{ $r('col_type') }}"><x-firewall::badge :tone="['blacklist' => 'danger', 'whitelist' => 'success', 'cidr' => 'info'][$rule->rule_type] ?? 'neutral'">{{ $r('types.'.$rule->rule_type) }}</x-firewall::badge></td>
                            <td data-label="{{ $r('col_ip') }}" class="fw-mono">{{ $rule->ip_or_range }}</td>
                            <td data-label="{{ $r('col_description') }}">{{ $rule->description ?: '–' }}</td>
                            <td data-label="{{ $r('col_status') }}"><x-firewall::badge :tone="$tone" :icon="$icon">{{ $r('statuses.'.$state) }}</x-firewall::badge></td>
                            <td data-label="{{ $r('col_expires') }}" class="fw-nowrap">
                                @if ($rule->expires_at)
                                    <time datetime="{{ $rule->expires_at->toIso8601String() }}" title="{{ $rule->expires_at->toDateTimeString() }}">{{ $rule->expires_at->diffForHumans() }}</time>
                                @else
                                    <span class="fw-muted">{{ $r('never') }}</span>
                                @endif
                            </td>
                            <td data-label="{{ $r('col_hits') }}" class="fw-col-end">{{ number_format($hits[$rule->id] ?? 0) }}</td>
                            <td class="fw-col-end">
                                <div class="fw-row fw-row-end">
                                    <form method="POST" action="{{ route('firewall.rules.toggle', $rule->id) }}">
                                        @csrf
                                        @method('PATCH')
                                        <x-firewall::icon-button type="submit" :icon="$rule->is_active ? 'ban' : 'check'" :label="$r($rule->is_active ? 'disable_label' : 'enable_label', ['ip' => $rule->ip_or_range])"/>
                                    </form>
                                    <x-firewall::icon-button icon="edit" :href="route('firewall.rules.edit', $rule->id)" :label="$r('edit_label', ['ip' => $rule->ip_or_range])"/>
                                    <form method="POST" action="{{ route('firewall.rules.destroy', $rule->id) }}">
                                        @csrf
                                        @method('DELETE')
                                        <x-firewall::icon-button type="submit" icon="trash" :label="$r('delete_label', ['ip' => $rule->ip_or_range])" data-fw-confirm="{{ $r('confirm_delete_one', ['ip' => $rule->ip_or_range]) }}"/>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-firewall::table>
            <x-firewall::pagination :paginator="$rules"/>
        @endif
    </section>
@endsection

@push('fw-dialogs')
    @unless ($showAdd)
        <x-firewall::drawer id="fw-add" :title="$r('add')">
            <form method="POST" action="{{ route('firewall.rules.store') }}" id="fw-add-form" class="fw-stack">
                @csrf
                @include('firewall::partials.rule-fields', ['rule' => null])
            </form>
            <x-slot:footer>
                <x-firewall::button data-fw-close>{{ $r('cancel') }}</x-firewall::button>
                <x-firewall::button type="submit" variant="primary" form="fw-add-form">{{ $r('save') }}</x-firewall::button>
            </x-slot:footer>
        </x-firewall::drawer>
    @endunless

    @unless ($showImport)
        <x-firewall::drawer id="fw-import" :title="$r('import_title')">
            <form method="POST" action="{{ route('firewall.rules.import') }}" id="fw-import-form" class="fw-stack">
                @csrf
                @include('firewall::partials.rule-import-fields')
            </form>
            <x-slot:footer>
                <x-firewall::button data-fw-close>{{ $r('cancel') }}</x-firewall::button>
                <x-firewall::button type="submit" variant="primary" form="fw-import-form">{{ $r('import_submit') }}</x-firewall::button>
            </x-slot:footer>
        </x-firewall::drawer>
    @endunless

    <dialog id="fw-confirm" class="fw-dialog" aria-labelledby="fw-confirm-title">
        <div class="fw-dialog-head"><h2 id="fw-confirm-title">{{ $r('confirm_title') }}</h2></div>
        <div class="fw-dialog-body"><p data-fw-confirm-text></p></div>
        <div class="fw-dialog-foot">
            <button type="button" class="fw-btn" data-fw-close>{{ $r('confirm_cancel') }}</button>
            <button type="button" class="fw-btn fw-btn-danger" data-fw-confirm-yes>{{ $r('delete') }}</button>
        </div>
    </dialog>
@endpush
