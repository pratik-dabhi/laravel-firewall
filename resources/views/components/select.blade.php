@props(['name'])
@php($errors = $errors ?? new \Illuminate\Support\ViewErrorBag)
@php($invalid = $errors->has($name))
<select id="{{ $name }}" name="{{ $name }}" @if ($invalid) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif {{ $attributes->merge(['class' => 'fw-select']) }}>{{ $slot }}</select>
