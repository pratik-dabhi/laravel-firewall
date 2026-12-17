@props(['tone' => 'info', 'autohide' => false])
@php($icon = ['success' => 'check', 'danger' => 'alert', 'warning' => 'alert', 'info' => 'info'][$tone] ?? 'info')
<div {{ $attributes->merge(['class' => 'fw-toast fw-toast-'.$tone]) }} @if ($autohide) data-fw-autohide @endif>
    <x-firewall::icon :name="$icon"/>
    <div class="fw-toast-body">{{ $slot }}</div>
    <x-firewall::icon-button icon="x" :label="__('firewall::dashboard.close')" data-fw-dismiss/>
</div>
