@php
    $reason = $check['params']['reason'] ?? null;
    $base = 'firewall::dashboard.checks.'.$check['key'].'.';
    $key = $base.$check['state'].($reason ? '_'.$reason : '');
    $text = trans()->has($key) ? __($key, $check['params']) : __($base.$check['state'], $check['params']);
@endphp
<x-firewall::health-check :state="$check['state']" :title="__($base.'title')">{{ $text }}</x-firewall::health-check>
