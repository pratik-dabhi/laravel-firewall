@props(['series', 'title', 'height' => 200])
@php
    // $series: list of ['label' => string, 'value' => int]
    $count = max(count($series), 1);
    $max = max(1, (int) collect($series)->max('value'));
    $width = 720;
    $side = 20;
    $pad = 24;
    $inner = $height - $pad - 8;
    $slot_w = ($width - 2 * $side) / $count;
    $bar_w = max(2, $slot_w * 0.62);
@endphp
<figure {{ $attributes->merge(['class' => 'fw-stack']) }}>
    <svg class="fw-chart" viewBox="0 0 {{ $width }} {{ $height }}" role="img" aria-label="{{ $title }}">
        <title>{{ $title }}</title>
        <line class="fw-chart-axis" x1="0" y1="{{ $height - $pad }}" x2="{{ $width }}" y2="{{ $height - $pad }}"/>
        @foreach ($series as $i => $point)
            @php
                $h = $point['value'] > 0 ? max(2, ($point['value'] / $max) * $inner) : 0;
                $x = $side + $i * $slot_w + ($slot_w - $bar_w) / 2;
            @endphp
            <rect class="fw-chart-bar" x="{{ round($x, 2) }}" y="{{ round($height - $pad - $h, 2) }}" width="{{ round($bar_w, 2) }}" height="{{ round($h, 2) }}" rx="2" tabindex="0"><title>{{ $point['label'] }}: {{ number_format($point['value']) }}</title></rect>
            @if ($i % max(1, (int) ceil($count / 8)) === 0)
                <text class="fw-chart-label" x="{{ round($x + $bar_w / 2, 2) }}" y="{{ $height - 6 }}" text-anchor="middle">{{ $point['label'] }}</text>
            @endif
        @endforeach
    </svg>
    <details>
        <summary class="fw-muted">{{ __('firewall::dashboard.chart.view_data') }}</summary>
        <x-firewall::table :caption="$title">
            <thead><tr><th scope="col">{{ $title }}</th><th scope="col" class="fw-col-end">{{ __('firewall::dashboard.chart.value') }}</th></tr></thead>
            <tbody>
                @foreach ($series as $point)
                    <tr><th scope="row">{{ $point['label'] }}</th><td class="fw-col-end">{{ number_format($point['value']) }}</td></tr>
                @endforeach
            </tbody>
        </x-firewall::table>
    </details>
</figure>
