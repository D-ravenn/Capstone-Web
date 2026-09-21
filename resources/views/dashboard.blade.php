@extends('layouts.admin')

@section('title', 'Dashboard — Riamel Poultry Farm')

@section('content')
@php
    $ps = $summary['production_summary'] ?? [];
    $trends = $summary['kpi_trends'] ?? [];
    $farmName = \App\Models\FarmSetting::getValue('farm_name', config('riamel.farm_name', 'Riamel Poultry Farm'));
    $flockRows = collect($summary['current_flock_status'] ?? []);
    $recentActivity = collect($summary['recent_activity'] ?? []);

    $priorityRank = ['critical' => 0, 'warning' => 1, 'informational' => 2];

    $attentionRows = collect($summary['todays_tasks'] ?? [])
        ->map(fn ($task) => [
            'priority' => $task['priority'] ?? 'informational',
            'item' => $task['label'] ?? 'Task',
            'context' => $task['type'] ?? '—',
            'when' => 'Today',
            'url' => $task['url'] ?? null,
        ]);

    $alertRows = collect($summary['alerts'] ?? [])
        ->filter(fn ($alert) => in_array($alert['priority'] ?? '', ['critical', 'warning'], true))
        ->map(fn ($alert) => [
            'priority' => $alert['priority'] ?? 'warning',
            'item' => $alert['message'] ?? 'Alert',
            'context' => str_replace('_', ' ', $alert['type'] ?? 'alert'),
            'when' => 'Today',
            'url' => match ($alert['type'] ?? null) {
                'low_stock' => route('web.inventory.index', ['low_stock' => 1]),
                'approval' => route('web.users.index'),
                'batch_reminder' => route('web.poultry-batches.index'),
                'mortality', 'mortality_alert', 'mortality_spike', 'ai_advisory' => route('web.mortality.index'),
                'disease', 'disease_screening_alert' => route('web.disease-detection.index'),
                'feed', 'missing_feed' => route('web.feed-records.index'),
                'medicine', 'missing_medicine' => route('web.medicine-records.index'),
                'observation', 'missing_environmental', 'environmental_alert' => route('web.observations.index'),
                'visitor', 'visitor_check_in', 'visitor_overstay', 'visitor_sanitation' => route('web.visitors.index'),
                'harvest', 'harvest_age', 'batch' => route('web.poultry-batches.index'),
                default => route('web.notifications.index'),
            },
        ]);

    $attentionRows = $attentionRows
        ->concat($alertRows)
        ->unique(fn ($row) => strtolower($row['item']))
        ->sortBy(fn ($row) => $priorityRank[$row['priority']] ?? 9)
        ->take(8)
        ->values();

    $houseHealthChart = $summary['house_health_chart'] ?? [
        'labels' => ['Healthy', 'Warning', 'Critical'],
        'counts' => [0, 0, 0],
        'percentages' => [0, 0, 0],
        'colors' => ['#006837', '#ffee31', '#dc2626'],
        'total' => 0,
    ];

    $mortalitySeverity = $ps['mortality_severity'] ?? 'normal';
    $stockSeverity = $ps['stock_severity'] ?? 'normal';
    $mortalityTone = match ($mortalitySeverity) {
        'critical' => 'critical',
        'warning' => 'warn',
        default => 'ok',
    };
    $stockTone = match ($stockSeverity) {
        'critical' => 'critical',
        'warning' => 'warn',
        default => 'ok',
    };
@endphp

<div class="page-shell dashboard-page dashboard-overview">
    <div class="overview-header">
        <div class="overview-header__copy">
            <h1>Dashboard Overview</h1>
            <p class="overview-header__meta">{{ now()->format('M j, Y') }} · {{ $farmName }}</p>
        </div>
    </div>

    {{-- Section 1: KPI cards — existing metrics only, Modelyard-style chrome --}}
    @php
        $feedMixed = (bool) ($ps['feed_today_mixed'] ?? false);
        $feedUnit = $ps['feed_today_unit'] ?? null;
        $feedValue = $feedMixed
            ? ($ps['feed_today_display'] ?? '0')
            : number_format((float) ($ps['feed_today'] ?? 0), 1);
        $mortalityTrendDir = $trends['mortality']['direction'] ?? 'neutral';
        $feedTrendDir = $trends['feed']['direction'] ?? 'neutral';
        $visitorTrendDir = $trends['visitors']['direction'] ?? 'neutral';
    @endphp
    <div class="overview-kpi-grid">
        <a href="{{ route('web.poultry-batches.index') }}" class="overview-kpi" aria-label="Active batches, {{ $ps['active_batch_count'] ?? 0 }}">
            <div class="overview-kpi__head">
                <span class="overview-kpi__icon" aria-hidden="true">@include('partials.nav-icon', ['icon' => 'batch'])</span>
                <p class="overview-kpi__label">Active batches</p>
            </div>
            <p class="overview-kpi__value">{{ $ps['active_batch_count'] ?? 0 }}</p>
            <p class="overview-kpi__sub">Growing flocks on site</p>
        </a>
        <a href="{{ route('web.poultry-batches.index') }}" class="overview-kpi" aria-label="Birds alive, {{ number_format($ps['total_birds'] ?? 0) }}">
            <div class="overview-kpi__head">
                <span class="overview-kpi__icon" aria-hidden="true">@include('partials.nav-icon', ['icon' => 'house'])</span>
                <p class="overview-kpi__label">Birds alive</p>
            </div>
            <p class="overview-kpi__value">{{ number_format($ps['total_birds'] ?? 0) }}</p>
            <p class="overview-kpi__sub">Current population</p>
        </a>
        <a href="{{ route('web.mortality.index') }}"
           class="overview-kpi overview-kpi--{{ $mortalityTone }}"
           aria-label="Today’s mortality, {{ number_format($ps['mortality_today'] ?? 0) }}, {{ $mortalitySeverity }}">
            <div class="overview-kpi__head">
                <span class="overview-kpi__icon" aria-hidden="true">@include('partials.nav-icon', ['icon' => 'mortality'])</span>
                <p class="overview-kpi__label">Today’s mortality</p>
            </div>
            <p class="overview-kpi__value">{{ number_format($ps['mortality_today'] ?? 0) }}</p>
            <p class="overview-kpi__sub overview-kpi__sub--{{ $mortalityTrendDir }}">
                <span class="overview-kpi__trend" aria-hidden="true"></span>
                @if ($mortalitySeverity === 'critical')
                    Above alert threshold ({{ $ps['mortality_threshold'] ?? '—' }})
                @elseif ($mortalitySeverity === 'warning')
                    {{ $trends['mortality']['label'] ?? 'Mortality recorded today' }}
                @else
                    {{ $trends['mortality']['label'] ?? 'No mortality today' }}
                @endif
            </p>
        </a>
        <a href="{{ route('web.feed-records.index') }}" class="overview-kpi" aria-label="Today’s feed, {{ $ps['feed_today_display'] ?? '0.0' }}">
            <div class="overview-kpi__head">
                <span class="overview-kpi__icon" aria-hidden="true">@include('partials.nav-icon', ['icon' => 'feed'])</span>
                <p class="overview-kpi__label">Today’s feed</p>
            </div>
            <p class="overview-kpi__value">
                {{ $feedValue }}
                @if (! $feedMixed && $feedUnit)
                    <span class="overview-kpi__unit">{{ $feedUnit }}</span>
                @endif
            </p>
            <p class="overview-kpi__sub overview-kpi__sub--{{ $feedTrendDir }}">
                <span class="overview-kpi__trend" aria-hidden="true"></span>
                {{ $ps['feed_today_sub'] ?? ($trends['feed']['label'] ?? 'Consumed today') }}
            </p>
        </a>
        <a href="{{ route('web.inventory.index', ['low_stock' => 1]) }}"
           class="overview-kpi overview-kpi--{{ $stockTone }}"
           aria-label="Low-stock items, {{ $ps['low_stock_count'] ?? 0 }}, {{ $stockSeverity }}">
            <div class="overview-kpi__head">
                <span class="overview-kpi__icon" aria-hidden="true">@include('partials.nav-icon', ['icon' => 'inventory'])</span>
                <p class="overview-kpi__label">Low-stock items</p>
            </div>
            <p class="overview-kpi__value">{{ $ps['low_stock_count'] ?? 0 }}</p>
            <p class="overview-kpi__sub">
                @if (($ps['critical_stock_count'] ?? 0) > 0)
                    {{ $ps['critical_stock_count'] }} critical — needs replenishment
                @elseif (($ps['low_stock_count'] ?? 0) > 0)
                    Needs replenishment
                @else
                    Stock levels OK
                @endif
            </p>
        </a>
        <a href="{{ route('web.visitors.index') }}" class="overview-kpi" aria-label="Visitors today, {{ $ps['visitors_today'] ?? 0 }}">
            <div class="overview-kpi__head">
                <span class="overview-kpi__icon" aria-hidden="true">@include('partials.nav-icon', ['icon' => 'visitor'])</span>
                <p class="overview-kpi__label">Visitors today</p>
            </div>
            <p class="overview-kpi__value">{{ $ps['visitors_today'] ?? 0 }}</p>
            <p class="overview-kpi__sub overview-kpi__sub--{{ $visitorTrendDir }}">
                <span class="overview-kpi__trend" aria-hidden="true"></span>
                {{ $trends['visitors']['label'] ?? 'Registered today' }}
            </p>
        </a>
    </div>

    {{-- Section 2: Needs attention --}}
    <div class="card overview-table-card">
        <div class="overview-card-head">
            <div>
                <h2>Needs attention</h2>
                <p class="muted">Critical and warning items for today</p>
            </div>
            <a href="{{ route('web.notifications.index') }}" class="overview-link">View all</a>
        </div>

        @if ($attentionRows->isEmpty())
            <p class="muted overview-empty" style="padding:0.25rem 0 0.5rem;">Nothing urgent right now. Farm operations look clear for today.</p>
        @else
            <div class="table-wrap">
                <table class="data overview-attention-table">
                    <thead>
                        <tr>
                            <th>Priority</th>
                            <th>Item</th>
                            <th>Context</th>
                            <th>When</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($attentionRows as $row)
                            <tr>
                                <td>
                                    @php $priority = $row['priority']; @endphp
                                    @if ($priority === 'critical')
                                        <span class="status-dot status-dot--critical">Critical</span>
                                    @elseif ($priority === 'warning')
                                        <span class="status-dot status-dot--warning">Warning</span>
                                    @else
                                        <span class="status-dot status-dot--info">Informational</span>
                                    @endif
                                </td>
                                <td>{{ $row['item'] }}</td>
                                <td>{{ ucfirst($row['context']) }}</td>
                                <td>{{ $row['when'] }}</td>
                                <td class="table-actions">
                                    @if (! empty($row['url']))
                                        <a href="{{ $row['url'] }}" class="btn btn-outline btn-sm">Open</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Section 3: Current flock status --}}
    <div class="card overview-table-card overview-flock-card">
        <div class="overview-card-head">
            <div>
                <h2>Current flock status</h2>
                <p class="muted">Active growing batches</p>
            </div>
            <a href="{{ route('web.poultry-batches.index') }}" class="overview-link">View all batches</a>
        </div>

        @if ($flockRows->isEmpty())
            <p class="muted overview-empty" style="padding:0.25rem 0 0.5rem;">No active growing batches right now.</p>
        @else
            <div class="table-wrap">
                <table class="data overview-flock-table">
                    <thead>
                        <tr>
                            <th>House</th>
                            <th>Batch</th>
                            <th>Age</th>
                            <th>Population</th>
                            <th>Avg weight</th>
                            <th>Status</th>
                            <th aria-label="Actions"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($flockRows as $row)
                            <tr>
                                <td>{{ $row['house'] }}</td>
                                <td>
                                    <a href="{{ $row['url'] }}" class="overview-inline-link">{{ $row['batch_code'] }}</a>
                                </td>
                                <td>{{ $row['age_days'] }} days</td>
                                <td>{{ number_format($row['population']) }}</td>
                                <td>{{ $row['avg_weight_label'] }}</td>
                                <td>
                                    <span class="status-dot status-dot--success">{{ $row['status'] }}</span>
                                </td>
                                <td class="table-actions">
                                    <a href="{{ $row['url'] }}" class="btn btn-outline btn-sm" aria-label="View batch {{ $row['batch_code'] }}">View</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Section 4: Monthly income & expenses --}}
    @if (! empty($summary['financial_trends']))
        <div class="card overview-finance-card">
            <div class="overview-card-head">
                <div>
                    <h2>Monthly income &amp; expenses</h2>
                    <p class="muted">Last 5 months</p>
                </div>
                <a href="{{ route('web.finance.index') }}" class="overview-link">View all</a>
            </div>
            <div class="overview-finance-chart">
                <canvas id="dashboard-finance-chart" aria-label="Monthly income and expenses chart"></canvas>
            </div>
        </div>
    @endif

    {{-- Section 5: Recent activity --}}
    <div class="card overview-table-card overview-activity-card">
        <div class="overview-card-head">
            <div>
                <h2>Recent activity</h2>
                <p class="muted">Latest farm operations</p>
            </div>
        </div>

        @if ($recentActivity->isEmpty())
            <p class="muted overview-empty" style="padding:0.25rem 0 0.5rem;">No recent farm activity to show.</p>
        @else
            <ul class="overview-activity-list">
                @foreach ($recentActivity as $activity)
                    @php
                        $occurred = ! empty($activity['occurred_at'])
                            ? \Illuminate\Support\Carbon::parse($activity['occurred_at'])
                            : null;
                    @endphp
                    <li class="overview-activity-item">
                        <time class="overview-activity-time" datetime="{{ $activity['occurred_at'] ?? '' }}">
                            {{ $occurred?->format('g:i A') ?? '—' }}
                        </time>
                        <div class="overview-activity-body">
                            @if (! empty($activity['url']))
                                <a href="{{ $activity['url'] }}" class="overview-activity-link">{{ $activity['description'] }}</a>
                            @else
                                <span>{{ $activity['description'] }}</span>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    {{-- Supporting charts --}}
    <div class="overview-charts">
        <div class="card overview-chart-card overview-chart-card--wide">
            <div class="overview-card-head">
                <div>
                    <h2>Mortality trend</h2>
                    <p class="muted">Last 7 days</p>
                </div>
                <a href="{{ route('web.mortality.index') }}" class="overview-link">View all</a>
            </div>
            <div class="overview-chart-body">
                @if (! empty($summary['mortality_trend']))
                    <canvas id="mortality-trend-chart" aria-label="Mortality trend chart"></canvas>
                @else
                    <p class="muted overview-empty">No mortality data for the last 7 days.</p>
                @endif
            </div>
        </div>

        <div class="card overview-chart-card">
            <div class="overview-card-head">
                <div>
                    <h2>House status</h2>
                    <p class="muted">Active houses by health</p>
                </div>
                <a href="{{ route('web.poultry-houses.index') }}" class="overview-link">View all</a>
            </div>
            <div class="overview-chart-body overview-chart-body--pie">
                @if (($houseHealthChart['total'] ?? 0) > 0)
                    <div class="overview-pie-chart">
                        <canvas id="house-status-chart" aria-label="House status pie chart"></canvas>
                    </div>
                    <ul class="overview-pie-legend">
                        @foreach ($houseHealthChart['labels'] as $i => $label)
                            <li>
                                <span class="overview-pie-swatch" style="background:{{ $houseHealthChart['colors'][$i] }}"></span>
                                {{ $label }}
                                <strong>{{ $houseHealthChart['counts'][$i] }} · {{ number_format($houseHealthChart['percentages'][$i], 1) }}%</strong>
                            </li>
                        @endforeach
                    </ul>
                    @if (! empty($houseHealthChart['details']))
                        <ul class="overview-house-reasons">
                            @foreach ($houseHealthChart['details'] as $detail)
                                <li>
                                    <span class="badge badge-{{ ($detail['status'] ?? '') === 'critical' ? 'danger' : 'warning' }}">
                                        {{ $detail['status_label'] ?? ucfirst($detail['status'] ?? 'warning') }}
                                    </span>
                                    <a href="{{ $detail['url'] }}" class="overview-house-reason-link">{{ $detail['summary'] }}</a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                @else
                    <p class="muted overview-empty">No active houses with batches.</p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    window.RiamelDashboard = {
        mortalityTrend: @json($summary['mortality_trend'] ?? []),
        houseStatus: @json($houseHealthChart),
        financial: @json($summary['financial_trends'] ?? []),
    };
</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" defer></script>
<script src="{{ asset('js/dashboard-charts-v4.js') }}" defer></script>
@endpush
