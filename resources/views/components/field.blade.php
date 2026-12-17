@props(['label', 'name', 'hint' => null, 'error' => null])
@php
    $errors = $errors ?? new \Illuminate\Support\ViewErrorBag;
    $error = $error ?? $errors->first($name);
    $hintId = $name.'-hint';
    $errorId = $name.'-error';
@endphp
<div {{ $attributes->merge(['class' => 'fw-field']) }}>
    <label class="fw-label" for="{{ $name }}">{{ $label }}</label>
    {{ $slot }}
    @if ($hint)<p class="fw-hint" id="{{ $hintId }}">{{ $hint }}</p>@endif
    @if ($error)<p class="fw-error" id="{{ $errorId }}" role="alert">{{ $error }}</p>@endif
</div>
