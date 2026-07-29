@extends('layouts.admin')

@section('title', 'Dashboard — Riamel Poultry Farm')

@section('content')
@php
    $ps = $summary['production_summary'] ?? [];
    $trends = $summary['kpi_trends'] ?? [];
    $farmName = \App\Models\FarmSetting::getValue('farm_name', config('riamel.farm_name', 'Riamel Poultry Farm'));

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
        'colors' => ['#16a34a', '#eab308', '#dc2626'],
        'total' => 0,
    ];
@endphp

<div class="page-shell dashboard-page dashboard-overview">
    <div class="overview-header">
        <div class="overview-header__copy">
            <h1>Dashboard Overview</h1>
            <p class="overview-header__meta">{{ now()->format('F j, Y') }} · {{ $farmName }}</p>
        </div>
    </div>

    <div class="overview-kpi-grid">
        <a href="{{ route('web.poultry-batches.index') }}" class="overview-kpi">
            <p class="overview-kpi__label">Active batches</p>
            <p class="overview-kpi__value">{{ $ps['active_batch_count'] ?? 0 }}</p>
            <p class="overview-kpi__sub">Growing flocks on site</p>
        </a>
        <a href="{{ route('web.poultry-batches.index') }}" class="overview-kpi">
            <p class="overview-kpi__label">Birds alive</p>
            <p class="overview-kpi__value">{{ number_format($ps['total_birds'] ?? 0) }}</p>
            <p class="overview-kpi__sub">Current population</p>
        </a>
        <a href="{{ route('web.mortality.index') }}" class="overview-kpi overview-kpi--alert">
            <p class="overview-kpi__label">Today’s mortality</p>
            <p class="overview-kpi__value">{{ number_format($ps['mortality_today'] ?? 0) }}</p>
            <p class="overview-kpi__sub overview-kpi__sub--{{ $trends['mortality']['direction'] ?? 'neutral' }}">
                {{ $trends['mortality']['label'] ?? 'No change vs yesterday' }}
            </p>
        </a>
        <a href="{{ route('web.feed-records.index') }}" class="overview-kpi">
            <p class="overview-kpi__label">Today’s feed</p>
            <p class="overview-kpi__value">{{ number_format($ps['feed_today'] ?? 0, 1) }}</p>
            <p class="overview-kpi__sub">{{ $trends['feed']['label'] ?? 'kg consumed today' }}</p>
        </a>
        <a href="{{ route('web.inventory.index', ['low_stock' => 1]) }}" class="overview-kpi @if(($ps['low_stock_count'] ?? 0) > 0) overview-kpi--warn @endif">
            <p class="overview-kpi__label">Low-stock items</p>
            <p class="overview-kpi__value">{{ $ps['low_stock_count'] ?? 0 }}</p>
            <p class="overview-kpi__sub">
                @if (($ps['low_stock_count'] ?? 0) > 0)
                    Needs replenishment
                @else
                    Stock levels OK
                @endif
            </p>
        </a>
        <a href="{{ route('web.visitors.index') }}" class="overview-kpi">
            <p class="overview-kpi__label">Visitors today</p>
            <p class="overview-kpi__value">{{ $ps['visitors_today'] ?? 0 }}</p>
            <p class="overview-kpi__sub">{{ $trends['visitors']['label'] ?? 'Registered today' }}</p>
        </a>
    </div>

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
                @else
                    <p class="muted overview-empty">No active houses with batches.</p>
                @endif
            </div>
        </div>
    </div>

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
                                    <span class="badge badge-{{ $priority === 'critical' ? 'danger' : ($priority === 'warning' ? 'warning' : 'muted') }}">
                                        {{ ucfirst($priority) }}
                                    </span>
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
