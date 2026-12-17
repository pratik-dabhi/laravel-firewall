@props(['title', 'icon' => 'inbox'])
<div {{ $attributes->merge(['class' => 'fw-empty']) }}>
    <span class="fw-empty-icon"><x-firewall::icon :name="$icon"/></span>
    <h3>{{ $title }}</h3>
    @if (! $slot->isEmpty())<p>{{ $slot }}</p>@endif
    @isset($actions)<div class="fw-row">{{ $actions }}</div>@endisset
</div>
