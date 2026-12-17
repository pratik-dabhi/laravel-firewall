@props(['copy' => true])
@php($text = trim((string) $slot))
<div {{ $attributes->merge(['class' => 'fw-code']) }}>
    <pre><code>{{ $text }}</code></pre>
    @if ($copy)<x-firewall::copy-button :text="$text"/>@endif
</div>
