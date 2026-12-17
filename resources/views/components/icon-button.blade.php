@props(['icon', 'label', 'href' => null, 'type' => 'button'])
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => 'fw-icon-btn', 'aria-label' => $label, 'title' => $label]) }}><x-firewall::icon :name="$icon"/></a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => 'fw-icon-btn', 'aria-label' => $label, 'title' => $label]) }}><x-firewall::icon :name="$icon"/></button>
@endif
