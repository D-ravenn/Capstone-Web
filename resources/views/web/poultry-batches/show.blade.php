@extends('layouts.admin')

@section('title', $batch->batch_code.' — Riamel')

@section('content')
@php
    $a = $analytics;
    $fmt = fn ($n) => '₱'.number_format((float) $n, 2);
    $weightLabel = $a['avg_weight_kg']
        ? number_format($a['avg_weight_kg'], 2).' kg'
        : 'No weight recorded yet';
    $harvestDateLabel = $batch->harvest_date?->format('M j, Y') ?? 'No harvest recorded yet';
    $expectedHarvestLabel = $batch->expected_harvest_date?->format('M j, Y') ?? 'Not scheduled';
    $flockmen = collect(
        $batch->poultryHouse?->relationLoaded('flockmen')
            ? $batch->poultryHouse->flockmen
            : $batch->flockmen
    );
    $totalKgLabel = $batch->total_harvest_kg
        ? number_format($batch->total_harvest_kg, 1).' kg'
        : 'No harvest weight recorded';
    $harvestRecovery = $a['harvest_recovery_count'] ?? $batch->harvestRecoveryCount();
    $canViewFinance = auth()->user()->canViewConfidentialFinance();
@endphp

<div class="page-shell batch-detail">
    <div class="page-header" style="justify-content:flex-end;border:none;padding-bottom:0;margin-bottom:0;">
        <div class="page-toolbar">
            <a href="{{ route('web.poultry-batches.index') }}" class="btn btn-outline">Back</a>
            @if ($batch->isGrowing())
                <a href="{{ route('web.poultry-batches.daily-log', $batch) }}" class="btn btn-outline">Daily logbook</a>
                <a href="{{ route('web.poultry-batches.weights.create', $batch) }}" class="btn btn-outline">
                    <x-icon.plus />
                    Record weight
                </a>
                <a href="{{ route('web.poultry-batches.edit', $batch) }}" class="btn btn-primary">Edit</a>
                @if (auth()->user()->isManager())
                    <a href="{{ route('web.poultry-batches.harvest-form', $batch) }}" class="btn btn-warning">Harvest</a>
                @endif
            @endif
        </div>
    </div>

    <div class="vitarich-banner">
        <strong>Integrator: {{ $a['integrator_label'] ?? 'Vitarich' }}</strong> · Current contract batch under Vitarich production standards.
        Chicks supplied by <strong>{{ $a['supplier_company'] }}</strong>.
        @if ($batch->isHarvested())
            Harvest sold to <strong>{{ $a['harvest_buyer'] }}</strong>@if($batch->harvest_date) on <strong>{{ $batch->harvest_date->format('M j, Y') }}</strong>@else — <span class="text-empty">harvest date not recorded</span>@endif.
        @else
            Birds are sold back to Vitarich at harvest. Record settlement in Finance when payment is confirmed.
        @endif
        Manure sales are recorded separately from Vitarich contract revenue.
    </div>

    {{-- Section 1: Batch overview --}}
    <section class="page-section" aria-labelledby="batch-overview-heading">
        <div class="batch-overview">
            <div class="batch-overview__main">
                <h1 id="batch-overview-heading">{{ $batch->batch_code }}</h1>
                <div class="batch-overview__meta">
                    <span class="badge {{ $a['health_status']['class'] }}">{{ $a['health_status']['label'] }}</span>
                    <span><strong>Breed:</strong> {{ $batch->breed ?: 'Not specified' }}</span>
                    <span><strong>House:</strong> {{ $batch->poultryHouse?->name ?? 'Unassigned' }}</span>
                </div>
                <dl class="batch-overview__facts">
                    <div class="batch-overview__fact">
                        <dt>Arrival date</dt>
                        <dd>{{ $batch->arrival_date?->format('M j, Y') ?? 'Not recorded' }}</dd>
                    </div>
                    <div class="batch-overview__fact">
                        <dt>Expected harvest</dt>
                        <dd>{{ $expectedHarvestLabel }}</dd>
                    </div>
                    <div class="batch-overview__fact">
                        <dt>Batch age</dt>
                        <dd>{{ $batch->ageInDays() }} days</dd>
                    </div>
                    <div class="batch-overview__fact">
                        <dt>Flockmen</dt>
                        <dd>
                            @if ($flockmen->isEmpty())
                                No flockmen assigned to this house
                            @else
                                <ul class="house-ops__list">
                                    @foreach ($flockmen as $flockman)
                                        <li>{{ $flockman->name }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </dd>
                    </div>
                </dl>
            </div>
        </div>
    </section>

    {{-- Section 2: Production summary --}}
    <section class="page-section" aria-labelledby="production-heading">
        <h2 class="page-section__heading" id="production-heading">Production summary</h2>
        <div class="batch-metric-grid">
            <div class="batch-metric-card">
                <span class="batch-metric-card__icon batch-metric-card__icon--green" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </span>
                <div class="batch-metric-card__body">
                    <p class="batch-metric-card__label">Initial population</p>
                    <p class="batch-metric-card__value">{{ number_format($batch->bird_count) }}</p>
                </div>
            </div>
            <div class="batch-metric-card">
                <span class="batch-metric-card__icon batch-metric-card__icon--blue" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
                </span>
                <div class="batch-metric-card__body">
                    <p class="batch-metric-card__label">Current population</p>
                    <p class="batch-metric-card__value">{{ number_format($batch->current_population) }}</p>
                </div>
            </div>
            <div class="batch-metric-card">
                <span class="batch-metric-card__icon batch-metric-card__icon--red" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/></svg>
                </span>
                <div class="batch-metric-card__body">
                    <p class="batch-metric-card__label">Mortality count</p>
                    <p class="batch-metric-card__value">{{ number_format($a['mortality_count']) }}</p>
                    <p class="batch-metric-card__sub">{{ $a['mortality_rate'] }}% mortality rate</p>
                </div>
            </div>
            <div class="batch-metric-card">
                <span class="batch-metric-card__icon batch-metric-card__icon--purple" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                </span>
                <div class="batch-metric-card__body">
                    <p class="batch-metric-card__label">Birds harvested</p>
                    <p class="batch-metric-card__value">{{ number_format($a['birds_sold']) }}</p>
                </div>
            </div>
            <div class="batch-metric-card">
                <span class="batch-metric-card__icon batch-metric-card__icon--orange" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20V10"/><path d="M18 20V4"/><path d="M6 20v-4"/></svg>
                </span>
                <div class="batch-metric-card__body">
                    <p class="batch-metric-card__label">Average weight</p>
                    <p class="batch-metric-card__value" style="font-size:1.05rem;">{{ $weightLabel }}</p>
                </div>
            </div>
            <div class="batch-metric-card">
                <span class="batch-metric-card__icon batch-metric-card__icon--green" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                </span>
                <div class="batch-metric-card__body">
                    <p class="batch-metric-card__label">Status</p>
                    <p class="batch-metric-card__value" style="font-size:1rem;">{{ ucfirst($batch->status->value) }}</p>
                </div>
            </div>
        </div>
    </section>

    @php $ws = $a['weight_stats'] ?? []; $hp = $a['harvest_prediction'] ?? null; $perf = $a['performance_indicators'] ?? []; @endphp
    <section class="page-section" aria-labelledby="weight-summary-heading">
        <h2 class="page-section__heading" id="weight-summary-heading">Weight summary</h2>
        <div class="batch-metric-grid">
            <div class="batch-metric-card">
                <div class="batch-metric-card__body">
                    <p class="batch-metric-card__label">Current average weight</p>
                    <p class="batch-metric-card__value" style="font-size:1rem;">{{ $ws['current_avg_kg'] ? number_format($ws['current_avg_kg'], 3).' kg' : 'No weight recorded' }}</p>
                </div>
            </div>
            <div class="batch-metric-card">
                <div class="batch-metric-card__body">
                    <p class="batch-metric-card__label">Previous average weight</p>
                    <p class="batch-metric-card__value" style="font-size:1rem;">{{ $ws['previous_avg_kg'] ? number_format($ws['previous_avg_kg'], 3).' kg' : '—' }}</p>
                </div>
            </div>
            <div class="batch-metric-card">
                <div class="batch-metric-card__body">
                    <p class="batch-metric-card__label">Weight gain</p>
                    <p class="batch-metric-card__value" style="font-size:1rem;">{{ isset($ws['weight_gain_kg']) ? number_format($ws['weight_gain_kg'], 3).' kg' : '—' }}</p>
                </div>
            </div>
            <div class="batch-metric-card">
                <div class="batch-metric-card__body">
                    <p class="batch-metric-card__label">Total estimated kilograms</p>
                    <p class="batch-metric-card__value" style="font-size:1rem;">{{ $ws['total_estimated_kg'] ? number_format($ws['total_estimated_kg'], 1).' kg' : '—' }}</p>
                </div>
            </div>
            <div class="batch-metric-card">
                <div class="batch-metric-card__body">
                    <p class="batch-metric-card__label">Estimated harvest weight</p>
                    <p class="batch-metric-card__value" style="font-size:1rem;">{{ $ws['estimated_harvest_kg'] ? number_format($ws['estimated_harvest_kg'], 1).' kg' : '—' }}</p>
                </div>
            </div>
            @if ($hp && ($hp['harvest_recovery_count'] ?? null))
            <div class="batch-metric-card">
                <div class="batch-metric-card__body">
                    <p class="batch-metric-card__label">Harvest recovery</p>
                    <p class="batch-metric-card__value" style="font-size:1rem;">{{ number_format($hp['harvest_recovery_count']) }} birds</p>
                </div>
            </div>
            @endif
        </div>
        <p style="margin:0.75rem 0 0;">
            <a href="{{ route('web.weight-analytics.index', ['batch_id' => $batch->id]) }}" class="btn btn-outline btn-sm">View weight analytics</a>
        </p>
    </section>

    @if (!empty($perf['best_weight_batch']))
    <section class="page-section" aria-labelledby="performance-heading">
        <h2 class="page-section__heading" id="performance-heading">Farm performance indicators</h2>
        <p class="muted" style="margin:0 0 0.75rem;font-size:0.875rem;">Comparative rankings across recent batches (last 3 months).</p>
        <div class="batch-metric-grid">
            <div class="batch-metric-card">
                <div class="batch-metric-card__body">
                    <p class="batch-metric-card__label">Best average weight</p>
                    <p class="batch-metric-card__value" style="font-size:1rem;">{{ $perf['best_weight_batch']['batch_code'] ?? '—' }}</p>
                    <p class="batch-metric-card__sub">{{ isset($perf['best_weight_batch']['avg_weight_kg']) ? number_format($perf['best_weight_batch']['avg_weight_kg'], 2).' kg' : '' }}</p>
                </div>
            </div>
            <div class="batch-metric-card">
                <div class="batch-metric-card__body">
                    <p class="batch-metric-card__label">Highest feed consumption</p>
                    <p class="batch-metric-card__value" style="font-size:1rem;">{{ $perf['highest_feed_batch']['batch_code'] ?? '—' }}</p>
                </div>
            </div>
            <div class="batch-metric-card">
                <div class="batch-metric-card__body">
                    <p class="batch-metric-card__label">Highest mortality</p>
                    <p class="batch-metric-card__value" style="font-size:1rem;">{{ $perf['highest_mortality_batch']['batch_code'] ?? '—' }}</p>
                </div>
            </div>
        </div>
    </section>
    @endif

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:1.25rem;">
        {{-- Section 3: Consumption --}}
        <section class="page-section batch-panel" aria-labelledby="consumption-heading">
            <div class="batch-panel__header">
                <h2 id="consumption-heading">Consumption summary</h2>
            </div>
            <div class="batch-consumption-grid">
                <div class="batch-consumption-item">
                    <div class="batch-consumption-item__row">
                        <span class="batch-consumption-item__label">Feed this month</span>
                        <span class="batch-consumption-item__value">
                            @if ($a['feed_month'] > 0)
                                {{ number_format($a['feed_month'], 1) }} units
                            @else
                                <span class="text-empty">No feed data for this month</span>
                            @endif
                        </span>
                    </div>
                    @if ($a['feed_total'] > 0)
                        <div class="batch-progress" title="{{ $a['feed_month_pct'] }}% of total feed used this month">
                            <div class="batch-progress__bar" style="width:{{ $a['feed_month_pct'] }}%"></div>
                        </div>
                    @endif
                </div>
                <div class="batch-consumption-item">
                    <div class="batch-consumption-item__row">
                        <span class="batch-consumption-item__label">Total feed consumed</span>
                        <span class="batch-consumption-item__value">
                            @if ($a['feed_total'] > 0)
                                {{ number_format($a['feed_total'], 1) }} units
                            @else
                                <span class="text-empty">No feed records available</span>
                            @endif
                        </span>
                    </div>
                </div>
                <div class="batch-consumption-item">
                    <div class="batch-consumption-item__row">
                        <span class="batch-consumption-item__label">Medicine this month</span>
                        <span class="batch-consumption-item__value">
                            @if ($a['medicine_month'] > 0)
                                {{ $a['medicine_month'] }} record{{ $a['medicine_month'] === 1 ? '' : 's' }}
                            @else
                                <span class="text-empty">No medicine records this month</span>
                            @endif
                        </span>
                    </div>
                    @if ($a['medicine_total'] > 0)
                        <div class="batch-progress" title="{{ $a['medicine_month_pct'] }}% of medicine records this month">
                            <div class="batch-progress__bar batch-progress__bar--medicine" style="width:{{ $a['medicine_month_pct'] }}%"></div>
                        </div>
                    @endif
                </div>
                <div class="batch-consumption-item">
                    <div class="batch-consumption-item__row">
                        <span class="batch-consumption-item__label">Total medicine used</span>
                        <span class="batch-consumption-item__value">
                            @if ($a['medicine_total'] > 0)
                                {{ $a['medicine_total'] }} record{{ $a['medicine_total'] === 1 ? '' : 's' }}
                            @else
                                <span class="text-empty">No medicine records available</span>
                            @endif
                        </span>
                    </div>
                </div>
            </div>
        </section>

        {{-- Section 4: Financial (manager only) --}}
        @if ($canViewFinance)
        <section class="page-section batch-panel" aria-labelledby="financial-heading">
            <div class="batch-panel__header">
                <h2 id="financial-heading">Financial summary</h2>
                <span class="muted" style="font-size:0.78rem;">Monitoring only — not accounting</span>
            </div>
            <div class="batch-financial-grid">
                <div class="batch-financial-card batch-financial-card--revenue">
                    <p class="batch-financial-card__label">Vitarich revenue</p>
                    <p class="batch-financial-card__amount">{{ $fmt($a['vitarich_revenue']) }}</p>
                    <p class="batch-financial-card__hint">Harvest sales to integrator</p>
                </div>
                <div class="batch-financial-card batch-financial-card--revenue">
                    <p class="batch-financial-card__label">Manure revenue</p>
                    <p class="batch-financial-card__amount">{{ $fmt($a['manure_revenue']) }}</p>
                    <p class="batch-financial-card__hint">Separate from Vitarich contract</p>
                </div>
                <div class="batch-financial-card batch-financial-card--expense">
                    <p class="batch-financial-card__label">Estimated expenses</p>
                    <p class="batch-financial-card__amount">{{ $fmt($a['total_expenses']) }}</p>
                    <p class="batch-financial-card__hint">Feed and medicine costs</p>
                </div>
                <div class="batch-financial-card batch-financial-card--profit">
                    <p class="batch-financial-card__label">Estimated profit</p>
                    <p class="batch-financial-card__amount">{{ $fmt($a['estimated_profit']) }}</p>
                    <p class="batch-financial-card__hint">Revenue minus estimated expenses</p>
                </div>
            </div>
        </section>
        @endif

    {{-- Section 5: Harvest summary --}}
    @if ($batch->isHarvested())
    <section class="page-section batch-panel" aria-labelledby="harvest-heading">
        <div class="batch-panel__header">
            <h2 id="harvest-heading">Harvest summary</h2>
        </div>
        <dl class="batch-harvest-card">
            <div class="batch-harvest-item">
                <dt>Buyer</dt>
                <dd>{{ $batch->harvest_buyer ?? 'Vitarich' }}</dd>
            </div>
            <div class="batch-harvest-item">
                <dt>Harvest date</dt>
                <dd @class(['is-empty' => ! $batch->harvest_date])>{{ $harvestDateLabel }}</dd>
            </div>
            <div class="batch-harvest-item">
                <dt>Birds harvested</dt>
                <dd @class(['is-empty' => ! ($batch->birds_harvested ?? 0)])>
                    @if (($batch->birds_harvested ?? 0) > 0)
                        {{ number_format($batch->birds_harvested) }}
                    @else
                        No harvest count recorded
                    @endif
                </dd>
            </div>
            <div class="batch-harvest-item">
                <dt>Average weight</dt>
                <dd @class(['is-empty' => ! ($batch->avg_harvest_weight_kg ?? 0)])>
                    @if ($batch->avg_harvest_weight_kg)
                        {{ number_format($batch->avg_harvest_weight_kg, 3) }} kg
                    @else
                        No average weight recorded
                    @endif
                </dd>
            </div>
            <div class="batch-harvest-item">
                <dt>Total kilograms</dt>
                <dd @class(['is-empty' => ! $batch->total_harvest_kg])>{{ $totalKgLabel }}</dd>
            </div>
            <div class="batch-harvest-item">
                <dt>Harvest recovery</dt>
                <dd @class(['is-empty' => ! $harvestRecovery])>
                    @if ($harvestRecovery)
                        {{ number_format($harvestRecovery) }} birds <span class="muted">(harvested × 0.95)</span>
                    @else
                        Not available
                    @endif
                </dd>
            </div>
            @if ($canViewFinance)
            <div class="batch-harvest-item">
                <dt>Vitarich settlement recorded</dt>
                <dd @class(['is-empty' => ! ($a['vitarich_revenue'] ?? 0)])>
                    @if (($a['vitarich_revenue'] ?? 0) > 0)
                        {{ $fmt($a['vitarich_revenue']) }}
                    @else
                        No settlement recorded in Finance yet
                    @endif
                </dd>
            </div>
            @endif
        </dl>
    </section>
    @endif

    @if (count($a['weight_trend']) > 0)
    <section class="page-section batch-panel" aria-labelledby="weight-heading">
        <div class="batch-panel__header">
            <h2 id="weight-heading">Weight progression</h2>
        </div>
        <div class="chart-wrap" style="height:220px;margin-bottom:1rem;"><canvas id="batch-weight-chart"></canvas></div>
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>Date</th><th>Avg weight (kg)</th><th>Category</th></tr></thead>
                <tbody>
                    @foreach (array_reverse($a['weight_trend']) as $point)
                        <tr>
                            <td>{{ $point['label'] }}</td>
                            <td>{{ number_format($point['avg_weight_kg'], 3) }}</td>
                            <td>{{ $point['category'] ?? 'Uncategorized' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" defer></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const trend = @json($a['weight_trend']);
        const ctx = document.getElementById('batch-weight-chart');
        if (!ctx || !trend.length || typeof Chart === 'undefined') return;
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: trend.map(r => r.label),
                datasets: [{ label: 'Avg weight (kg)', data: trend.map(r => r.avg_weight_kg), borderColor: '#2e7d32', backgroundColor: 'rgba(46,125,50,0.08)', tension: 0.3, fill: true }]
            },
            options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: false } } }
        });
    });
    </script>
    @endpush
    @endif
</div>
@endsection
