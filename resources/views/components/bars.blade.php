@props(['items', 'total' => null])
@php
    $max = max(1, (int) collect($items)->max('value'));
    $sum = max(1, (int) ($total ?? collect($items)->sum('value')));
@endphp
<ul class="fw-bars">
    @foreach ($items as $item)
        <li class="fw-bar-row">
            <span class="fw-bar-label">@if (! empty($item['href']))<a href="{{ $item['href'] }}">{{ $item['label'] }}</a>@else{{ $item['label'] }}@endif</span>
            <span class="fw-bar-value"><strong>{{ number_format($item['value']) }}</strong> · {{ round($item['value'] / $sum * 100) }}%</span>
            <svg class="fw-bar-svg" viewBox="0 0 100 10" preserveAspectRatio="none" role="presentation" aria-hidden="true">
                <rect class="fw-bar-track" width="100" height="10" rx="5"/>
                <rect class="fw-bar-fill" width="{{ round(($item['value'] / $max) * 100, 2) }}" height="10" rx="5"/>
            </svg>
        </li>
    @endforeach
</ul>
