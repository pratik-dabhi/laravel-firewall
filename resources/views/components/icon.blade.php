@props(['name', 'label' => null])
@if ($label)
    <svg {{ $attributes->merge(['class' => 'fw-icon', 'role' => 'img', 'aria-label' => $label]) }}><use href="#fw-i-{{ $name }}"/></svg>
@else
    <svg {{ $attributes->merge(['class' => 'fw-icon', 'aria-hidden' => 'true', 'focusable' => 'false']) }}><use href="#fw-i-{{ $name }}"/></svg>
@endif
