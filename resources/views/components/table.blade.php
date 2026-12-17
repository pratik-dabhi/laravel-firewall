@props(['caption', 'cards' => false])
<div class="fw-table-wrap">
    <table {{ $attributes->merge(['class' => 'fw-table'.($cards ? ' fw-table-cards' : '')]) }}>
        <caption class="fw-sr-only">{{ $caption }}</caption>
        {{ $slot }}
    </table>
</div>
