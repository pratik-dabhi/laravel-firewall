@props(['name', 'type' => 'text'])
@php($errors = $errors ?? new \Illuminate\Support\ViewErrorBag)
@php($invalid = $errors->has($name))
<input type="{{ $type }}" id="{{ $name }}" name="{{ $name }}" @if ($invalid) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif {{ $attributes->merge(['class' => 'fw-input']) }}>
