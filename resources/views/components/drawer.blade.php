@props(['id', 'title'])
<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-title" {{ $attributes->merge(['class' => 'fw-dialog fw-drawer']) }}>
    <div class="fw-dialog-head">
        <h2 id="{{ $id }}-title">{{ $title }}</h2>
        <x-firewall::icon-button icon="x" :label="__('firewall::dashboard.close')" data-fw-close/>
    </div>
    <div class="fw-dialog-body">{{ $slot }}</div>
    @isset($footer)<div class="fw-dialog-foot">{{ $footer }}</div>@endisset
</dialog>
