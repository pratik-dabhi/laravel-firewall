@props(['label', 'value', 'href' => null])
@php($tag = $href ? 'a' : 'div')
<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => 'fw-stat']) }}>
    <span class="fw-stat-label">{{ $label }}</span>
    <span class="fw-stat-value">{{ $value }}</span>
    <span class="fw-stat-foot">{{ $slot }}</span>
</{{ $tag }}>
