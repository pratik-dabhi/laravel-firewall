@props(['variant' => 'secondary', 'size' => null, 'href' => null, 'type' => 'button', 'icon' => null])
@php
    $classes = 'fw-btn'
        .($variant === 'primary' ? ' fw-btn-primary' : '')
        .($variant === 'danger' ? ' fw-btn-danger' : '')
        .($variant === 'ghost' ? ' fw-btn-ghost' : '')
        .($size === 'sm' ? ' fw-btn-sm' : '');
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>@if ($icon)<x-firewall::icon :name="$icon"/>@endif{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>@if ($icon)<x-firewall::icon :name="$icon"/>@endif{{ $slot }}</button>
@endif
