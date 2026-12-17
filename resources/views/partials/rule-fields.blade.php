@php
    $r = fn (string $key, array $replace = []) => __('firewall::dashboard.rules.'.$key, $replace);
    $rule = $rule ?? null;
    $prefix = $prefix ?? '';
    $part = $part ?? 'all';
    $grid = $grid ?? false;
    $expires = old('expires_at', $rule?->expires_at?->format('Y-m-d\TH:i'));
@endphp
<div class="{{ $grid ? 'fw-form-grid' : 'fw-stack' }}">
    @if ($part !== 'schedule')
    <x-firewall::field :label="$r('form_type')" name="rule_type">
        <x-firewall::select name="rule_type" required>
            @foreach ($r('type_options') as $value => $label)
                <option value="{{ $value }}" @selected(old('rule_type', $rule?->rule_type ?? 'blacklist') === $value)>{{ $label }}</option>
            @endforeach
        </x-firewall::select>
    </x-firewall::field>

    <x-firewall::field :label="$r('form_ip')" name="ip_or_range" :hint="$r('form_ip_hint')">
        <x-firewall::input name="ip_or_range" :value="old('ip_or_range', $rule?->ip_or_range)" required autocomplete="off" spellcheck="false" aria-describedby="ip_or_range-hint"/>
    </x-firewall::field>

    <x-firewall::field :label="$r('form_description')" name="description" :class="$grid ? 'fw-span-2' : ''">
        <x-firewall::input name="description" :value="old('description', $rule?->description)" maxlength="255"/>
    </x-firewall::field>

    @endif

    @if ($part !== 'rule')
    <x-firewall::field :label="$r('form_expires')" name="expires_at" :hint="$r('form_expires_hint')">
        <x-firewall::input name="expires_at" type="datetime-local" :value="$expires" aria-describedby="expires_at-hint"/>
    </x-firewall::field>

    <div class="fw-field fw-js-only">
        <label class="fw-label" for="expires_preset">{{ $r('preset') }}</label>
        <select id="expires_preset" class="fw-select" data-fw-expiry-preset="expires_at">
            @foreach ($r('presets') as $value => $label)
                <option value="{{ $value }}">{{ $label }}</option>
            @endforeach
        </select>
    </div>

    @endif

    @if ($part !== 'schedule' && $errors->has('self_block'))
        <div class="fw-notice fw-notice-danger fw-span-2" role="alert">
            <p>{{ $errors->first('self_block') }}</p>
            <label class="fw-checkline">
                <input type="checkbox" name="confirm_self" value="1">
                <span>{{ $r('self_block_confirm') }}</span>
            </label>
        </div>
    @endif
</div>
