@props(['state' => 'ok', 'title', 'href' => null])
@php($icon = ['ok' => 'check', 'warning' => 'alert', 'info' => 'info'][$state] ?? 'info')
<li {{ $attributes->merge(['class' => 'fw-check fw-check-'.$state]) }}>
    <span class="fw-check-icon"><x-firewall::icon :name="$icon"/></span>
    <div>
        <div class="fw-check-title"><span class="fw-sr-only">{{ __('firewall::dashboard.checks.state.'.$state) }}: </span>{{ $title }}@if ($href) <a href="{{ $href }}">{{ __('firewall::dashboard.learn_more') }}</a>@endif</div>
        @if (! $slot->isEmpty())<div class="fw-check-text">{{ $slot }}</div>@endif
    </div>
</li>
