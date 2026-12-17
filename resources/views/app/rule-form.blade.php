@extends('firewall::app.layout', ['active' => 'rules'])

@php
    $r = fn (string $key, array $replace = []) => __('firewall::dashboard.rules.'.$key, $replace);
    $expired = $rule->isExpired();
    $state = ! $rule->is_active ? 'disabled' : ($expired ? 'expired' : 'active');
    $tone = ['active' => 'success', 'disabled' => 'neutral', 'expired' => 'warning'][$state];
    $icon = ['active' => 'check', 'disabled' => 'ban', 'expired' => 'alert'][$state];
@endphp

@section('title', $r('edit_title', ['id' => $rule->id]))
@section('heading', $r('title'))

@section('content')
    <p class="fw-backlink"><a href="{{ route('firewall.rules.index') }}"><x-firewall::icon name="arrow-left"/>{{ $r('back') }}</a></p>

    <div class="fw-page-head">
        <div>
            <h1>{{ $r('edit_title', ['id' => $rule->id]) }}</h1>
            <p><span class="fw-mono">{{ $rule->ip_or_range }}</span> · {{ $r('types.'.$rule->rule_type) }} · <span class="fw-mono">{{ $r('your_ip', ['ip' => $ownIp]) }}</span></p>
        </div>
        <x-firewall::badge :tone="$tone" :icon="$icon">{{ $r('statuses.'.$state) }}</x-firewall::badge>
    </div>

    <section class="fw-card" aria-label="{{ $r('edit_title', ['id' => $rule->id]) }}">
        <dl class="fw-summary">
            <div><dt>{{ $r('created') }}</dt><dd>{{ $rule->created_at?->toDateTimeString() ?? '–' }}</dd></div>
            <div><dt>{{ $r('col_expires') }}</dt><dd>{{ $rule->expires_at ? $rule->expires_at->toDateTimeString() : $r('never') }}</dd></div>
            <div><dt>{{ $r('col_hits') }}</dt><dd>{{ number_format($hits ?? 0) }}</dd></div>
        </dl>

        <form method="POST" action="{{ route('firewall.rules.update', $rule->id) }}" id="fw-edit-form">
            @csrf
            @method('PUT')
            <div class="fw-form-section">
                <div><h2>{{ $r('section_rule') }}</h2><p>{{ $r('section_rule_text') }}</p></div>
                @include('firewall::partials.rule-fields', ['rule' => $rule, 'part' => 'rule', 'grid' => true])
            </div>
            <div class="fw-form-section">
                <div><h2>{{ $r('section_schedule') }}</h2><p>{{ $r('section_schedule_text') }}</p></div>
                @include('firewall::partials.rule-fields', ['rule' => $rule, 'part' => 'schedule', 'grid' => true])
            </div>
        </form>

        <form method="POST" action="{{ route('firewall.rules.destroy', $rule->id) }}" id="fw-delete-form">
            @csrf
            @method('DELETE')
        </form>

        <div class="fw-form-actions">
            <x-firewall::button type="submit" variant="danger" icon="trash" form="fw-delete-form" data-fw-confirm="{{ $r('confirm_delete_one', ['ip' => $rule->ip_or_range]) }}">{{ $r('delete_rule') }}</x-firewall::button>
            <div class="fw-row">
                <x-firewall::button :href="route('firewall.rules.index')">{{ $r('cancel') }}</x-firewall::button>
                <x-firewall::button type="submit" variant="primary" form="fw-edit-form">{{ $r('save_changes') }}</x-firewall::button>
            </div>
        </div>
    </section>
@endsection

@push('fw-dialogs')
    <dialog id="fw-confirm" class="fw-dialog" aria-labelledby="fw-confirm-title">
        <div class="fw-dialog-head"><h2 id="fw-confirm-title">{{ $r('confirm_title') }}</h2></div>
        <div class="fw-dialog-body"><p data-fw-confirm-text></p></div>
        <div class="fw-dialog-foot">
            <button type="button" class="fw-btn" data-fw-close>{{ $r('confirm_cancel') }}</button>
            <button type="button" class="fw-btn fw-btn-danger" data-fw-confirm-yes>{{ $r('delete') }}</button>
        </div>
    </dialog>
@endpush
