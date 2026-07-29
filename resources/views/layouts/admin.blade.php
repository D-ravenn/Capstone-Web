<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Riamel Poultry Farm')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/riamel-admin-v2.css') }}">
    <link rel="stylesheet" href="{{ asset('css/riamel-safety-v3.css') }}">
    <link rel="stylesheet" href="{{ asset('css/riamel-desktop-v4.css') }}">
    <link rel="stylesheet" href="{{ asset('css/riamel-desktop-v5.css') }}">
    <link rel="stylesheet" href="{{ asset('css/riamel-pro-v6.css') }}">
    <link rel="stylesheet" href="{{ asset('css/riamel-modern-v7.css') }}">
    <link rel="stylesheet" href="{{ asset('css/riamel-typography-v1.css') }}">
    @stack('styles')
</head>
<body>
@php
    $navGroups = [
        [
            'label' => null,
            'items' => [
                ['route' => 'dashboard', 'label' => 'Dashboard', 'match' => 'dashboard', 'icon' => 'dashboard'],
            ],
        ],
        [
            'label' => 'Farm Operations',
            'items' => [
                ['route' => 'web.poultry-houses.index', 'label' => 'Poultry Houses', 'match' => 'web.poultry-houses.*', 'icon' => 'house'],
                ['route' => 'web.poultry-batches.index', 'label' => 'Batches', 'match' => 'web.poultry-batches.*', 'icon' => 'batch', 'badge' => 'batches'],
                ['route' => 'web.inventory.index', 'label' => 'Inventory', 'match' => 'web.inventory.*', 'icon' => 'inventory', 'badge' => 'inventory'],
                ['route' => 'web.feed-records.index', 'label' => 'Feed Records', 'match' => 'web.feed-records.*', 'icon' => 'feed', 'badge' => 'feed'],
                ['route' => 'web.medicine-records.index', 'label' => 'Medicine Records', 'match' => 'web.medicine-records.*', 'icon' => 'inventory', 'badge' => 'medicine'],
                ['route' => 'web.mortality.index', 'label' => 'Mortality Records', 'match' => 'web.mortality.index|web.mortality.create|web.mortality.show', 'icon' => 'mortality', 'badge' => 'mortality'],
            ],
        ],
        [
            'label' => 'Monitoring',
            'items' => [
                ['route' => 'web.observations.index', 'label' => 'Environmental Monitoring', 'match' => 'web.observations.*', 'icon' => 'environment', 'badge' => 'observations'],
                ['route' => 'web.disease-detection.index', 'label' => 'Health Screening', 'match' => 'web.disease-detection.*', 'icon' => 'health', 'badge' => 'disease'],
            ],
        ],
        [
            'label' => 'Biosecurity',
            'items' => [
                ['route' => 'web.visitors.index', 'label' => 'Visitors (QR)', 'match' => 'web.visitors.*', 'icon' => 'visitor', 'badge' => 'visitors'],
            ],
        ],
        [
            'label' => 'Management',
            'items' => [
                ['route' => 'web.reports.index', 'label' => 'Reports', 'match' => 'web.reports.*', 'icon' => 'report'],
                ['route' => 'web.mortality.analysis-hub', 'label' => 'AI Advisory', 'match' => 'web.mortality.analysis-hub', 'icon' => 'analytics'],
                ['route' => 'web.notifications.index', 'label' => 'Notifications', 'match' => 'web.notifications.*', 'icon' => 'bell', 'badge' => 'notifications'],
                ['route' => 'web.finance.index', 'label' => 'Revenue & Finance', 'match' => 'web.finance.*', 'icon' => 'finance'],
                ['route' => 'web.weight-analytics.index', 'label' => 'Weight Analytics', 'match' => 'web.weight-analytics.*', 'icon' => 'analytics'],
                ['route' => 'web.weight-pricing.index', 'label' => 'Weight Pricing', 'match' => 'web.weight-pricing.*', 'icon' => 'finance'],
            ],
        ],
        [
            'label' => 'Administration',
            'items' => [
                ['route' => 'web.users.index', 'label' => 'Users', 'match' => 'web.users.*', 'icon' => 'users', 'badge' => 'users'],
                ['route' => 'web.settings.edit', 'label' => 'Settings', 'match' => 'web.settings.*', 'icon' => 'settings'],
                ['route' => 'web.rules-thresholds.edit', 'label' => 'Rules & Thresholds', 'match' => 'web.rules-thresholds.*', 'icon' => 'bell'],
            ],
        ],
    ];

    $userInitials = collect(explode(' ', auth()->user()->name))->map(fn ($p) => strtoupper(substr($p, 0, 1)))->take(2)->join('');
    $navBadges = $navBadges ?? [];
    $badgeFormatter = app(\App\Services\SidebarBadgeService::class);
@endphp

<div class="app-shell">
    <div class="sidebar-overlay" id="sidebar-overlay" aria-hidden="true"></div>

    <aside class="sidebar" id="sidebar" aria-label="Main navigation">
        <div class="sidebar-brand">
            <div class="sidebar-logo" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="M12 3L4 9v12h16V9l-8-6zm0 2.2L18 10v9H6v-9l6-4.8z"/></svg>
            </div>
            <div class="sidebar-brand-text">
                <strong>Riamel Poultry Farm</strong>
                <small>Management System</small>
            </div>
        </div>

        <nav class="sidebar-nav">
            @foreach ($navGroups as $group)
                <div class="nav-group">
                    @if ($group['label'])
                        <span class="nav-group-label">{{ $group['label'] }}</span>
                    @endif
                    @foreach ($group['items'] as $item)
                        @php
                            $patterns = explode('|', $item['match']);
                            $isActive = collect($patterns)->contains(fn ($p) => request()->routeIs($p));
                            $badgeKey = $item['badge'] ?? null;
                            $badgeCount = $badgeKey ? (int) ($navBadges[$badgeKey] ?? 0) : 0;
                        @endphp
                        <a href="{{ route($item['route'], $item['query'] ?? []) }}"
                           class="nav-link {{ $isActive ? 'active' : '' }} {{ $badgeCount > 0 ? 'has-badge' : '' }}"
                           data-nav-label="{{ $item['label'] }}"
                           @if($group['label']) data-nav-group="{{ $group['label'] }}" @endif
                           @if($badgeCount > 0) aria-label="{{ $item['label'] }}, {{ $badgeCount }} pending" @endif>
                            <span class="nav-icon">@include('partials.nav-icon', ['icon' => $item['icon']])</span>
                            <span class="nav-label">{{ $item['label'] }}</span>
                            @if ($badgeCount > 0)
                                <span class="nav-badge" aria-hidden="true">{{ $badgeFormatter->formatCount($badgeCount) }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endforeach
        </nav>
    </aside>

    <script>
        /* Apply saved sidebar state before first paint to avoid the expand-then-collapse flash on navigation */
        (function () {
            try {
                if (localStorage.getItem('riamel_sidebar_collapsed') === '1' && !window.matchMedia('(max-width: 768px)').matches) {
                    document.getElementById('sidebar').classList.add('is-collapsed');
                }
            } catch (e) {}
        })();
    </script>

    <button type="button"
            class="sidebar-rail-toggle"
            id="sidebar-collapse"
            aria-label="Collapse sidebar"
            title="Collapse sidebar">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" aria-hidden="true">
            <path d="M15 18l-6-6 6-6"/>
        </svg>
    </button>

    <div class="main">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="menu-toggle" id="menu-toggle" aria-label="Open menu">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
            </div>
            <div class="topbar-search">
                @include('partials.global-search-form', [
                    'inputId' => 'topbar-global-search',
                    'formClass' => 'global-search-form--topbar',
                    'value' => request()->routeIs('web.search.*') ? request('q') : '',
                ])
            </div>
            <div class="topbar-user">
                <div class="user-avatar" aria-hidden="true">{{ $userInitials }}</div>
                <span class="user-meta">
                    <strong>{{ auth()->user()->name }}</strong>
                    <span class="user-role-badge">{{ auth()->user()->role->label() }}</span>
                </span>
                <form method="POST" action="{{ route('logout') }}"
                      data-confirm-title="Logout?"
                      data-confirm-message="Are you sure you want to end your session?"
                      data-confirm-ok="Logout"
                      data-confirm-danger>
                    @csrf
                    <button type="submit" class="btn btn-logout btn-sm">Logout</button>
                </form>
            </div>
        </header>

        <main class="content">
            @if (session('success'))
                <div class="alert alert-success" role="status">{{ session('success') }}</div>
            @endif

            @if (session('error'))
                <div class="alert alert-error" role="alert">{{ session('error') }}</div>
            @endif

            @if ($errors->any())
                <div class="alert alert-error" role="alert">
                    <strong>Please fix the following:</strong>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @unless (request()->routeIs('dashboard'))
                <x-breadcrumbs :items="$breadcrumbs ?? []" />
            @endunless

            @yield('content')
        </main>
    </div>
</div>

@include('partials.confirm-dialog')

<div id="session-expiry-banner" class="session-banner" hidden role="alert">
    <span>Your session will expire soon due to inactivity.</span>
    <button type="button" class="btn btn-primary btn-sm" data-session-stay>Stay signed in</button>
</div>

<script>
    window.RiamelSession = {
        warningSeconds: {{ (int) config('riamel.session_warning_seconds', 1500) }},
        inactivitySeconds: {{ (int) config('riamel.session_inactivity_seconds', 1800) }},
        keepAliveUrl: @json(route('session.keep-alive')),
        logoutUrl: @json(route('logout')),
    };
</script>
<script src="{{ asset('js/riamel-admin-v2.js') }}" defer></script>
<script src="{{ asset('js/riamel-safety-v3.js') }}" defer></script>
<script src="{{ asset('js/riamel-pro-v6.js') }}" defer></script>
<script src="{{ asset('js/riamel-select-v1.js') }}" defer></script>
<script src="{{ asset('js/riamel-global-search.js') }}" defer></script>
@stack('scripts')
</body>
</html>
