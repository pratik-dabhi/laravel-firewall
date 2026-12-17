<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit firewall rule</title>
    <style>
        body { margin: 0; padding: 20px; font-family: Arial, sans-serif; background: #f5f5f7; color: #1e293b; }
        .card { max-width: 560px; margin: 40px auto; background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 24px; }
        label { display: block; font-size: 13px; color: #64748b; margin: 14px 0 6px; }
        input, select { width: 100%; box-sizing: border-box; padding: 10px; border-radius: 8px; border: 1px solid #e5e7eb; }
        .error { background: #ef4444; color: #fff; padding: 10px; border-radius: 8px; margin-bottom: 12px; }
        .actions { margin-top: 20px; display: flex; gap: 12px; align-items: center; }
        button { background: #1e293b; color: #fff; padding: 10px 20px; border: none; border-radius: 8px; cursor: pointer; }
    </style>
</head>
<body>
<div class="card">
    <h2 style="margin-top: 0;">Edit rule #{{ $rule->id }}</h2>

    @if($errors->any())
        <div class="error">{{ $errors->first() }}</div>
    @endif

    <form action="{{ route('firewall.rules.update', $rule->id) }}" method="POST">
        @csrf
        @method('PUT')

        <label for="rule_type">Type</label>
        <select id="rule_type" name="rule_type" required>
            @foreach(['blacklist' => 'Blacklist IP', 'whitelist' => 'Whitelist IP', 'cidr' => 'Block CIDR'] as $value => $label)
                <option value="{{ $value }}" @selected(old('rule_type', $rule->rule_type) === $value)>{{ $label }}</option>
            @endforeach
        </select>

        <label for="ip_or_range">IP or range</label>
        <input id="ip_or_range" type="text" name="ip_or_range" value="{{ old('ip_or_range', $rule->ip_or_range) }}" required>

        <label for="description">Description</label>
        <input id="description" type="text" name="description" value="{{ old('description', $rule->description) }}">

        <label for="expires_at">Expires (leave empty for never)</label>
        <input id="expires_at" type="datetime-local" name="expires_at" value="{{ old('expires_at', $rule->expires_at?->format('Y-m-d\TH:i')) }}">

        <div class="actions">
            <button type="submit">Save</button>
            <a href="{{ route('firewall.dashboard') }}">Cancel</a>
        </div>
    </form>
</div>
</body>
</html>
