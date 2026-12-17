@props(['action', 'chips' => []])
<form method="GET" action="{{ $action }}" role="search" {{ $attributes->merge(['class' => 'fw-filter']) }}>
    {{ $slot }}
</form>
@if ($chips)
    <ul class="fw-chips" aria-label="{{ __('firewall::dashboard.chips') }}">
        @foreach ($chips as $chip)
            <li class="fw-chip">
                <span>{{ $chip['label'] }}</span>
                <a href="{{ $chip['remove'] }}" aria-label="{{ __('firewall::dashboard.remove_filter', ['filter' => $chip['label']]) }}"><x-firewall::icon name="x"/></a>
            </li>
        @endforeach
    </ul>
@endif
