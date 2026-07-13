@extends('layouts.admin')

@section('title', 'Dashboard — Riamel Poultry Farm')

@section('content')
@php
    $widgetMeta = [
        'kpi_summary' => [
            'title' => 'Operations overview',
            'description' => 'Active batches, birds alive, mortality rate, and stock alerts.',
            'icon' => 'kpi',
            'span' => 'full',
        ],
        'todays_farm_summary' => [
            'title' => "Today's Summary",
            'description' => "Today's farm activity at a glance.",
            'icon' => 'chart',
            'span' => 'half',
        ],
        'todays_tasks' => [
            'title' => "Today's tasks",
            'description' => 'Action items that need attention before end of day.',
            'icon' => 'bell',
            'span' => 'half',
        ],
        'farm_health' => [
            'title' => 'Farm health indicators',
            'description' => 'AI-assisted mortality risk and advisory summary.',
            'icon' => 'mortality',
            'span' => 'half',
        ],
        'mortality_trend' => [
            'title' => 'Mortality trend (7 days)',
            'description' => 'Recent daily mortality counts.',
            'icon' => 'mortality',
            'span' => 'half',
            'chart' => true,
        ],
        'feed_trend' => [
            'title' => 'Feed consumption (7 days)',
            'description' => 'Recent feed usage across batches.',
            'icon' => 'feed',
            'span' => 'half',
            'chart' => true,
        ],
        'batch_population' => [
            'title' => 'Batch population status',
            'description' => 'Bird counts across active batches.',
            'icon' => 'batch',
            'span' => 'half',
            'chart' => true,
        ],
        'inventory_alerts' => [
            'title' => 'Low-stock inventory',
            'description' => 'Items that need replenishment.',
            'icon' => 'inventory',
            'span' => 'half',
        ],
        'recent_observations' => [
            'title' => 'Recent observations',
            'description' => 'Latest feed, medicine, mortality, and environmental records.',
            'icon' => 'environment',
            'span' => 'half',
        ],
        'notifications' => [
            'title' => 'Alerts by priority',
            'description' => 'Critical, warning, and informational notifications.',
            'icon' => 'bell',
            'span' => 'half',
        ],
        'recent_activity' => [
            'title' => 'Recent activity',
            'description' => 'Operational timeline for auditability.',
            'icon' => 'report',
            'span' => 'half',
        ],
        'financial_insights' => [
            'title' => 'Farm finances',
            'description' => 'Revenue, expenses, and profit (see Reports for details).',
            'icon' => 'finance',
            'span' => 'full',
        ],
        'weight_analytics' => [
            'title' => 'Weight monitoring',
            'description' => 'Average batch weight and growth trends.',
            'icon' => 'analytics',
            'span' => 'half',
            'chart' => true,
        ],
        'analytics_charts' => [
            'title' => 'Advanced analytics',
            'description' => 'Extended production charts (available in Reports).',
            'icon' => 'analytics',
            'span' => 'full',
            'chart' => true,
        ],
        'house_status_board' => [
            'title' => 'Poultry house status',
            'description' => 'Occupancy and batch distribution.',
            'icon' => 'house',
            'span' => 'full',
        ],
    ];

    $layoutSections = [];
    $columnBuffer = ['left' => [], 'right' => []];
    $placeLeft = true;

    foreach ($dashboardLayout as $widget) {
        $span = $widgetMeta[$widget['id']]['span'] ?? 'half';

        if ($span === 'full') {
            if ($columnBuffer['left'] !== [] || $columnBuffer['right'] !== []) {
                $layoutSections[] = ['type' => 'columns', 'left' => $columnBuffer['left'], 'right' => $columnBuffer['right']];
                $columnBuffer = ['left' => [], 'right' => []];
                $placeLeft = true;
            }

            $layoutSections[] = ['type' => 'full', 'widgets' => [$widget]];
            continue;
        }

        if ($placeLeft) {
            $columnBuffer['left'][] = $widget;
        } else {
            $columnBuffer['right'][] = $widget;
        }
        $placeLeft = ! $placeLeft;
    }

    if ($columnBuffer['left'] !== [] || $columnBuffer['right'] !== []) {
        $layoutSections[] = ['type' => 'columns', 'left' => $columnBuffer['left'], 'right' => $columnBuffer['right']];
    }
@endphp

<div class="page-shell dashboard-page">
    <div class="page-header">
        <div>
            <h1>Dashboard</h1>
        </div>
        <div class="page-toolbar dashboard-page-toolbar">
            @if ($user->isManager())
                <div class="dashboard-quick-actions" aria-label="Quick actions">
                    <span class="dashboard-quick-actions__label">Quick actions</span>
                    <div class="dashboard-quick-actions__buttons">
                        <a href="{{ route('web.poultry-batches.create') }}" class="btn btn-primary btn-sm">New batch</a>
                        <a href="{{ route('web.feed-records.create') }}" class="btn btn-outline btn-sm">Record feed</a>
                        <a href="{{ route('web.medicine-records.create') }}" class="btn btn-outline btn-sm">Record medicine</a>
                        <a href="{{ route('web.mortality.create') }}" class="btn btn-outline btn-sm">Record mortality</a>
                    </div>
                </div>
            @endif
            <button type="button" class="btn btn-outline btn-sm" id="dashboard-reset-layout">Restore default layout</button>
        </div>
    </div>

    <div id="dashboard-widgets" class="dashboard-widgets"
         data-save-url="{{ route('dashboard.layout.save') }}"
         data-reset-url="{{ route('dashboard.layout.reset') }}">
        @foreach ($layoutSections as $section)
            @if ($section['type'] === 'full')
                @foreach ($section['widgets'] as $widget)
                    @include('dashboard.partials.widget-item', ['widget' => $widget, 'widgetMeta' => $widgetMeta])
                @endforeach
            @else
                <div class="dashboard-widgets__columns">
                    <div class="dashboard-widgets__column" data-dashboard-column="left">
                        @foreach ($section['left'] as $widget)
                            @include('dashboard.partials.widget-item', ['widget' => $widget, 'widgetMeta' => $widgetMeta])
                        @endforeach
                    </div>
                    <div class="dashboard-widgets__column" data-dashboard-column="right">
                        @foreach ($section['right'] as $widget)
                            @include('dashboard.partials.widget-item', ['widget' => $widget, 'widgetMeta' => $widgetMeta])
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach
    </div>
</div>
@endsection

@push('scripts')
<script>
    window.RiamelDashboard = {
        mortalityTrend: @json($summary['mortality_trend'] ?? []),
        feedTrend: @json($summary['feed_trend'] ?? []),
        batchPopulation: @json($summary['batch_population_chart'] ?? []),
        houseStatus: @json($summary['house_status_chart'] ?? []),
        monthly: @json($summary['monthly_analytics'] ?? []),
        financial: @json($summary['financial_trends'] ?? []),
        weightTrend: @json($summary['weight_analytics']['weekly_trend'] ?? []),
    };
</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js" defer></script>
<script src="{{ asset('js/dashboard-charts-v4.js') }}" defer></script>
<script src="{{ asset('js/dashboard-widgets-v4.js') }}" defer></script>
@endpush
