@php($r = fn (string $key, array $replace = []) => __('firewall::dashboard.rules.'.$key, $replace))
<div class="fw-stack" data-fw-import>
    <x-firewall::field :label="$r('import_entries')" name="entries" :hint="$r('import_hint', ['max' => \PratikDabhi\Firewall\Http\Controllers\DashboardController::IMPORT_LIMIT])">
        <textarea id="entries" name="entries" class="fw-textarea" rows="7" required spellcheck="false" placeholder="203.0.113.7&#10;192.0.2.0/24,cidr,Office range" aria-describedby="entries-hint" data-fw-import-text>{{ old('entries') }}</textarea>
    </x-firewall::field>
    <p class="fw-muted fw-js-only" data-fw-import-preview aria-live="polite" data-empty="{{ $r('import_preview_empty') }}" data-template="{{ $r('import_preview') }}">{{ $r('import_preview_empty') }}</p>
    <x-firewall::field :label="$r('import_default_type')" name="import_type">
        <select id="import_type" name="rule_type" class="fw-select">
            @foreach ($r('type_options') as $value => $label)
                <option value="{{ $value }}" @selected(old('rule_type', 'blacklist') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </x-firewall::field>
</div>
