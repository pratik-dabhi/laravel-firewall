@props(['items', 'label'])
<nav aria-label="{{ $label }}">
    <ul class="fw-tabs">
        @foreach ($items as $item)
            <li>
                <a class="fw-tab" href="{{ $item['href'] }}" @if (! empty($item['active'])) aria-current="page" @endif>
                    {{ $item['label'] }}
                    @isset($item['count'])<x-firewall::badge>{{ number_format($item['count']) }}</x-firewall::badge>@endisset
                </a>
            </li>
        @endforeach
    </ul>
</nav>
