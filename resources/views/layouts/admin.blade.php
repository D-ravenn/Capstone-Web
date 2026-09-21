<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Riamel Poultry Farm')</title>
    <link rel="icon" type="image/jpeg" href="{{ $farmLogoUrl ?? asset('images/riamel-logo.jpg') }}">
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
    <link rel="stylesheet" href="{{ asset('css/riamel-density-v8.css') }}">
    <link rel="stylesheet" href="{{ asset('css/riamel-ui-polish-v9.css') }}">
    @stack('styles')
</head>
<body>
@php
    $navBadges = $navBadges ?? [];
    $badgeFormatter = app(\App\Services\SidebarBadgeService::class);

    $badgeCountFor = function (?string $key) use ($navBadges): int {
        return $key ? (int) ($navBadges[$key] ?? 0) : 0;
    };

    $badgeTooltipFor = function (?string $key, int $count) use ($badgeFormatter): string {
        if (! $key || $count <= 0) {
            return '';
        }

        return $badgeFormatter->tooltipFor($key, $count);
    };

    $childActive = function (array $child): bool {
        return collect(explode('|', $child['match']))->contains(fn ($p) => request()->routeIs($p));
    };

    $itemActive = function (array $item) use ($childActive): bool {
        if (! empty($item['children'])) {
            return collect($item['children'])->contains(fn ($c) => $childActive($c));
        }

        return collect(explode('|', $item['match']))->contains(fn ($p) => request()->routeIs($p));
    };

    $itemBadge = function (array $item) use ($badgeCountFor): int {
        if (! empty($item['children'])) {
            return collect($item['children'])->sum(fn ($c) => $badgeCountFor($c['badge'] ?? null));
        }

        return $badgeCountFor($item['badge'] ?? null);
    };

    $groupHasActive = function (array $group) use ($itemActive): bool {
        return collect($group['items'])->contains(fn ($item) => $itemActive($item));
    };

    $navGroups = [
        [
            'key' => 'home',
            'label' => null,
            'items' => [
                ['route' => 'dashboard', 'label' => 'Dashboard', 'match' => 'dashboard', 'icon' => 'dashboard'],
            ],
        ],
        [
            'key' => 'operations',
            'label' => 'Operations',
            'items' => [
                [
                    'id' => 'houses-batches',
                    'label' => 'Houses & Batches',
                    'icon' => 'house',
                    'children' => [
                        ['route' => 'web.poultry-houses.index', 'label' => 'Poultry Houses', 'match' => 'web.poultry-houses.*', 'icon' => 'house'],
                        ['route' => 'web.poultry-batches.index', 'label' => 'Batches', 'match' => 'web.poultry-batches.*', 'icon' => 'batch', 'badge' => 'batches'],
                    ],
                ],
                [
                    'id' => 'daily-records',
                    'label' => 'Daily Records',
                    'icon' => 'feed',
                    'children' => [
                        ['route' => 'web.feed-records.index', 'label' => 'Feed Records', 'match' => 'web.feed-records.*', 'icon' => 'feed', 'badge' => 'feed'],
                        ['route' => 'web.medicine-records.index', 'label' => 'Medicine Records', 'match' => 'web.medicine-records.*', 'icon' => 'medicine', 'badge' => 'medicine'],
                        ['route' => 'web.mortality.index', 'label' => 'Mortality Records', 'match' => 'web.mortality.index|web.mortality.create|web.mortality.show', 'icon' => 'mortality', 'badge' => 'mortality'],
                    ],
                ],
                ['route' => 'web.inventory.index', 'label' => 'Inventory', 'match' => 'web.inventory.*', 'icon' => 'inventory', 'badge' => 'inventory'],
            ],
        ],
        [
            'key' => 'monitoring',
            'label' => 'Monitoring',
            'items' => [
                [
                    'id' => 'monitoring-hub',
                    'label' => 'Farm Monitoring',
                    'icon' => 'environment',
                    'children' => [
                        ['route' => 'web.observations.index', 'label' => 'Environmental', 'match' => 'web.observations.*', 'icon' => 'environment', 'badge' => 'observations'],
                        ['route' => 'web.disease-detection.index', 'label' => 'Health Screening', 'match' => 'web.disease-detection.*', 'icon' => 'health', 'badge' => 'disease'],
                    ],
                ],
            ],
        ],
        [
            'key' => 'biosecurity',
            'label' => 'Biosecurity',
            'items' => [
                ['route' => 'web.visitors.index', 'label' => 'Visitors (QR)', 'match' => 'web.visitors.*', 'icon' => 'visitor', 'badge' => 'visitors', 'badge_tone' => 'info'],
            ],
        ],
        [
            'key' => 'insights',
            'label' => 'Insights',
            'items' => [
                [
                    'id' => 'insights-hub',
                    'label' => 'Insights',
                    'icon' => 'analytics',
                    'children' => [
                        ['route' => 'web.reports.index', 'label' => 'Reports', 'match' => 'web.reports.*', 'icon' => 'report'],
                        ['route' => 'web.mortality.analysis-hub', 'label' => 'AI Advisory', 'match' => 'web.mortality.analysis-hub', 'icon' => 'analytics'],
                        ['route' => 'web.weight-analytics.index', 'label' => 'Weight Analytics', 'match' => 'web.weight-analytics.*', 'icon' => 'analytics'],
                    ],
                ],
                [
                    'id' => 'finance-hub',
                    'label' => 'Finance',
                    'icon' => 'finance',
                    'children' => auth()->user()->canViewConfidentialFinance()
                        ? [
                            ['route' => 'web.finance.index', 'label' => 'Revenue & Finance', 'match' => 'web.finance.index', 'icon' => 'finance'],
                            ['route' => 'web.finance.create-revenue', 'label' => 'Record revenue', 'match' => 'web.finance.create-revenue|web.finance.store-revenue', 'icon' => 'finance'],
                            ['route' => 'web.finance.create-expense', 'label' => 'Record expense', 'match' => 'web.finance.create-expense|web.finance.store-expense', 'icon' => 'finance'],
                            ['route' => 'web.weight-pricing.index', 'label' => 'Weight categories', 'match' => 'web.weight-pricing.*', 'icon' => 'finance'],
                        ]
                        : [
                            ['route' => 'web.finance.create-revenue', 'label' => 'Record revenue', 'match' => 'web.finance.create-revenue|web.finance.store-revenue', 'icon' => 'finance'],
                            ['route' => 'web.finance.create-expense', 'label' => 'Record expense', 'match' => 'web.finance.create-expense|web.finance.store-expense', 'icon' => 'finance'],
                        ],
                ],
                ['route' => 'web.notifications.index', 'label' => 'Notifications', 'match' => 'web.notifications.*', 'icon' => 'bell', 'badge' => 'notifications'],
            ],
        ],
        [
            'key' => 'admin',
            'label' => 'Admin',
            'items' => [
                [
                    'id' => 'admin-hub',
                    'label' => 'Administration',
                    'icon' => 'settings',
                    'children' => [
                        ['route' => 'web.users.index', 'label' => 'Users', 'match' => 'web.users.*', 'icon' => 'users', 'badge' => 'users'],
                        ['route' => 'web.settings.edit', 'label' => 'Settings', 'match' => 'web.settings.*', 'icon' => 'settings'],
                        ['route' => 'web.rules-thresholds.edit', 'label' => 'Rules & Thresholds', 'match' => 'web.rules-thresholds.*', 'icon' => 'bell'],
                    ],
                ],
            ],
        ],
    ];

    $userInitials = collect(explode(' ', auth()->user()->name))->map(fn ($p) => strtoupper(substr($p, 0, 1)))->take(2)->join('');
@endphp

<div class="app-shell">
    <div class="sidebar-overlay" id="sidebar-overlay" aria-hidden="true"></div>

    <aside class="sidebar" id="sidebar" aria-label="Main navigation">
        <div class="sidebar-brand">
            <div class="sidebar-logo" aria-hidden="true">
                <img src="{{ $farmLogoUrl ?? asset('images/riamel-logo.jpg') }}" alt="{{ $farmDisplayName ?? 'Riamel Poultry Farm' }}">
            </div>
            <div class="sidebar-brand-text">
                <strong>{{ $farmDisplayName ?? 'Riamel Poultry Farm' }}</strong>
                <small>Management System</small>
            </div>
        </div>

        <nav class="sidebar-nav">
            @foreach ($navGroups as $group)
                @php
                    $groupActive = $groupHasActive($group);
                    $groupKey = $group['key'] ?? \Illuminate\Support\Str::slug((string) ($group['label'] ?? 'home'));
                @endphp
                <div class="nav-group {{ $groupActive ? 'is-active-group' : '' }}"
                     data-nav-group-key="{{ $groupKey }}">
                    @if ($group['label'])
                        <span class="nav-group-label">{{ $group['label'] }}</span>
                    @endif

                    <div class="nav-group-body">
                        @foreach ($group['items'] as $item)
                            @if (! empty($item['children']))
                                @php
                                    $hubOpen = $itemActive($item);
                                    $hubBadge = $itemBadge($item);
                                    $hubTips = collect($item['children'] ?? [])
                                        ->map(function ($child) use ($badgeCountFor, $badgeTooltipFor) {
                                            $count = $badgeCountFor($child['badge'] ?? null);

                                            return $count > 0 ? $badgeTooltipFor($child['badge'] ?? null, $count) : null;
                                        })
                                        ->filter()
                                        ->values();
                                    $hubTooltip = $hubBadge > 0
                                        ? ($hubTips->isNotEmpty()
                                            ? $item['label'].': '.$hubTips->implode('; ')
                                            : $item['label'].': '.$hubBadge.' items need attention')
                                        : $item['label'];
                                @endphp
                                <div class="nav-hub {{ $hubOpen ? 'is-open is-active-hub' : '' }}"
                                     data-nav-hub="{{ $item['id'] }}"
                                     data-default-open="{{ $hubOpen ? '1' : '0' }}">
                                    <button type="button"
                                            class="nav-hub-toggle {{ $hubOpen ? 'is-active' : '' }} {{ $hubBadge > 0 ? 'has-badge' : '' }}"
                                            aria-expanded="{{ $hubOpen ? 'true' : 'false' }}"
                                            data-nav-hub-toggle
                                            title="{{ $hubTooltip }}"
                                            @if($hubBadge > 0) aria-label="{{ $hubTooltip }}" @endif>
                                        <span class="nav-icon">@include('partials.nav-icon', ['icon' => $item['icon']])</span>
                                        <span class="nav-label">{{ $item['label'] }}</span>
                                        @if ($hubBadge > 0)
                                            <span class="nav-badge nav-badge--parent nav-badge--attention"
                                                  title="{{ $hubTooltip }}"
                                                  aria-hidden="true">{{ $badgeFormatter->formatCount($hubBadge) }}</span>
                                        @endif
                                        <svg class="nav-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" aria-hidden="true">
                                            <path d="M6 9l6 6 6-6"/>
                                        </svg>
                                    </button>
                                    <div class="nav-hub-children" data-nav-hub-body>
                                        @foreach ($item['children'] as $child)
                                            @php
                                                $isActive = $childActive($child);
                                                $badgeKey = $child['badge'] ?? null;
                                                $badgeCount = $badgeCountFor($badgeKey);
                                                $badgeTone = $child['badge_tone'] ?? 'attention';
                                                $badgeTip = $badgeTooltipFor($badgeKey, $badgeCount);
                                                $childTitle = $badgeTip !== '' ? $badgeTip : $child['label'];
                                                $collapsedLabel = $badgeTip !== ''
                                                    ? $child['label'].' — '.$badgeTip
                                                    : $child['label'];
                                            @endphp
                                            <a href="{{ route($child['route'], $child['query'] ?? []) }}"
                                               class="nav-link nav-link--child {{ $isActive ? 'active' : '' }} {{ $badgeCount > 0 ? 'has-badge' : '' }}"
                                               data-nav-label="{{ $collapsedLabel }}"
                                               data-nav-group="{{ $group['label'] }}"
                                               title="{{ $childTitle }}"
                                               @if($badgeCount > 0) aria-label="{{ $child['label'] }}, {{ $badgeTip }}" @endif>
                                                <span class="nav-icon">@include('partials.nav-icon', ['icon' => $child['icon']])</span>
                                                <span class="nav-label">{{ $child['label'] }}</span>
                                                @if ($badgeCount > 0)
                                                    <span class="nav-badge nav-badge--child nav-badge--{{ $badgeTone }}"
                                                          title="{{ $badgeTip }}"
                                                          aria-hidden="true">{{ $badgeFormatter->formatCount($badgeCount) }}</span>
                                                @endif
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @else
                                @php
                                    $isActive = $itemActive($item);
                                    $badgeKey = $item['badge'] ?? null;
                                    $badgeCount = $badgeCountFor($badgeKey);
                                    $badgeTone = $item['badge_tone'] ?? 'attention';
                                    $badgeTip = $badgeTooltipFor($badgeKey, $badgeCount);
                                    $itemTitle = $badgeTip !== '' ? $badgeTip : $item['label'];
                                    $collapsedLabel = $badgeTip !== ''
                                        ? $item['label'].' — '.$badgeTip
                                        : $item['label'];
                                @endphp
                                <a href="{{ route($item['route'], $item['query'] ?? []) }}"
                                   class="nav-link {{ $isActive ? 'active' : '' }} {{ $badgeCount > 0 ? 'has-badge' : '' }}"
                                   data-nav-label="{{ $collapsedLabel }}"
                                   @if($group['label']) data-nav-group="{{ $group['label'] }}" @endif
                                   title="{{ $itemTitle }}"
                                   @if($badgeCount > 0) aria-label="{{ $item['label'] }}, {{ $badgeTip }}" @endif>
                                    <span class="nav-icon">@include('partials.nav-icon', ['icon' => $item['icon']])</span>
                                    <span class="nav-label">{{ $item['label'] }}</span>
                                    @if ($badgeCount > 0)
                                        <span class="nav-badge nav-badge--{{ $badgeTone }}"
                                              title="{{ $badgeTip }}"
                                              aria-hidden="true">{{ $badgeFormatter->formatCount($badgeCount) }}</span>
                                    @endif
                                </a>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endforeach
        </nav>
    </aside>

    <script>
        /* Apply sidebar width state before first paint (saved preference, or auto-collapse below 1440px) */
        (function () {
            try {
                if (window.matchMedia('(max-width: 768px)').matches) return;
                var autoCollapse = window.matchMedia('(max-width: 1439px)').matches;
                var savedCollapse = localStorage.getItem('riamel_sidebar_collapsed') === '1';
                if (autoCollapse || savedCollapse) {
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
