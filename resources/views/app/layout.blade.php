@php
    use PratikDabhi\Firewall\Support\Dashboard;

    $nonce = Dashboard::nonce();
    $enabled = (bool) config('firewall.enabled', true);
    $flash = collect([
        session('success') ? ['tone' => 'success', 'text' => session('success')] : null,
        ($errors ?? null) && $errors->any() ? ['tone' => 'danger', 'text' => $errors->first()] : null,
    ])->filter();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="fw-html">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="color-scheme" content="light dark">
    <title>@yield('title', __('firewall::dashboard.app_name')) · {{ __('firewall::dashboard.app_name') }}</title>
    <link rel="stylesheet" href="{{ Dashboard::asset('firewall.css') }}" @if ($nonce) nonce="{{ $nonce }}" @endif>
    {{-- Loaded in the head on purpose: it sets the theme before the first paint. --}}
    <script src="{{ Dashboard::asset('firewall.js') }}" @if ($nonce) nonce="{{ $nonce }}" @endif></script>
</head>
<body class="fw-app">
@include('firewall::partials.icons')

<a class="fw-skip" href="#fw-main">{{ __('firewall::dashboard.skip_to_content') }}</a>

<div class="fw-shell">
    <aside class="fw-sidebar" id="fw-sidebar">
        <a class="fw-brand" href="{{ route('firewall.dashboard') }}">
            <span class="fw-brand-mark"><x-firewall::icon name="shield"/></span>
            <span>{{ __('firewall::dashboard.app_name') }}</span>
        </a>

        <nav aria-label="{{ __('firewall::dashboard.main_navigation') }}">
            <ul class="fw-nav">
                @foreach (Dashboard::navigation() as $item)
                    <li>
                        @if ($item['available'])
                            <a class="fw-nav-link" href="{{ $item['url'] }}" data-fw-nav="{{ $item['key'] }}" @if (($active ?? null) === $item['key']) aria-current="page" @endif>
                                <x-firewall::icon :name="$item['icon']"/>{{ $item['label'] }}
                            </a>
                        @else
                            <span class="fw-nav-link" aria-disabled="true">
                                <x-firewall::icon :name="$item['icon']"/>{{ $item['label'] }}
                                <span class="fw-nav-soon fw-muted">{{ __('firewall::dashboard.soon') }}</span>
                            </span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </nav>

        <div class="fw-sidebar-foot">
            <button type="button" class="fw-shortcuts-btn fw-js-only" data-fw-open="fw-help">
                <x-firewall::icon name="keyboard"/><span>{{ __('firewall::dashboard.shortcuts.open') }}</span><kbd>?</kbd>
            </button>
            <p>{{ __('firewall::dashboard.version', ['version' => Dashboard::version()]) }}</p>
        </div>
    </aside>

    <header class="fw-topbar">
        <button type="button" class="fw-icon-btn fw-menu-button" data-fw-menu aria-controls="fw-sidebar" aria-expanded="false" aria-label="{{ __('firewall::dashboard.open_menu') }}" title="{{ __('firewall::dashboard.open_menu') }}">
            <x-firewall::icon name="menu"/>
        </button>

        <div class="fw-topbar-title">
            <p class="fw-crumb">{{ __('firewall::dashboard.app_name') }} <span aria-hidden="true">/</span> <strong>@yield('heading', __('firewall::dashboard.app_name'))</strong></p>
        </div>

        <div class="fw-topbar-actions">
            <x-firewall::badge :tone="$enabled ? 'success' : 'danger'" :icon="$enabled ? 'check' : 'ban'">
                {{ $enabled ? __('firewall::dashboard.status.active') : __('firewall::dashboard.status.inactive') }}
            </x-firewall::badge>
            <x-firewall::badge>{{ app()->environment() }}</x-firewall::badge>
            <button type="button" class="fw-icon-btn" data-fw-theme-toggle aria-pressed="false" aria-label="{{ __('firewall::dashboard.toggle_theme') }}" title="{{ __('firewall::dashboard.toggle_theme') }}">
                <x-firewall::icon name="moon" class="fw-icon fw-theme-light-icon"/>
                <x-firewall::icon name="sun" class="fw-icon fw-theme-dark-icon"/>
            </button>
        </div>
    </header>

    <main class="fw-main" id="fw-main" tabindex="-1">
        <div class="fw-content">
            @yield('content')
        </div>
    </main>

    <div class="fw-scrim" aria-hidden="true"></div>
</div>

<div class="fw-toasts" role="status" aria-live="polite">
    @foreach ($flash as $message)
        <x-firewall::toast :tone="$message['tone']" :autohide="$message['tone'] === 'success'">{{ $message['text'] }}</x-firewall::toast>
    @endforeach
</div>

<x-firewall::dialog id="fw-help" :title="__('firewall::dashboard.shortcuts.title')">
    <dl class="fw-dl fw-shortcuts">
        @foreach (['go_overview' => 'g o', 'go_logs' => 'g l', 'go_rules' => 'g r', 'go_system' => 'g s', 'search' => '/', 'help' => '?'] as $label => $keys)
            <dt>@foreach (explode(' ', $keys) as $key)<kbd>{{ $key }}</kbd> @endforeach</dt>
            <dd>{{ __('firewall::dashboard.shortcuts.'.$label) }}</dd>
        @endforeach
    </dl>
    <x-slot:footer>
        <x-firewall::button data-fw-close>{{ __('firewall::dashboard.close') }}</x-firewall::button>
    </x-slot:footer>
</x-firewall::dialog>

@stack('fw-dialogs')
</body>
</html>
