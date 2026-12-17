@props(['tone' => 'neutral', 'icon' => null])
<span {{ $attributes->merge(['class' => 'fw-badge'.($tone !== 'neutral' ? ' fw-badge-'.$tone : '')]) }}>@if ($icon)<x-firewall::icon :name="$icon"/>@endif{{ $slot }}</span>
