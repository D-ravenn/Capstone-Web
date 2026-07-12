@php
    $wa = $summary['weight_analytics'] ?? [];
    $fastest = $wa['fastest_growing'] ?? null;
    $heaviest = $wa['heaviest_batch'] ?? null;
@endphp
<p class="vitarich-banner" style="margin-bottom:1rem;">
    Weight-based harvest revenue from Vitarich depends on production performance. Manure sales are tracked separately.
</p>
<div class="kpi-grid" style="margin-bottom:1rem;">
    <div class="kpi-card">
        <div class="kpi-body">
            <p class="kpi-label">Average batch weight</p>
            <p class="kpi-value">{{ number_format($wa['avg_batch_weight'] ?? 0, 2) }} kg</p>
        </div>
    </div>
    <div class="kpi-card">
        <div class="kpi-body">
            <p class="kpi-label">Estimated harvest weight</p>
            <p class="kpi-value">{{ number_format($wa['estimated_harvest_kg'] ?? 0, 0) }} kg</p>
        </div>
    </div>
    <div class="kpi-card">
        <div class="kpi-body">
            <p class="kpi-label">Fastest growing batch</p>
            <p class="kpi-value" style="font-size:1rem;">
                @if ($fastest)
                    {{ $fastest['batch_code'] }}
                    <span class="muted" style="font-size:0.8rem;display:block;">+{{ number_format($fastest['weight_gain_kg'] ?? 0, 3) }} kg gain</span>
                @else
                    <span class="text-empty">No weight data yet</span>
                @endif
            </p>
        </div>
    </div>
    <div class="kpi-card">
        <div class="kpi-body">
            <p class="kpi-label">Heaviest batch</p>
            <p class="kpi-value" style="font-size:1rem;">
                @if ($heaviest)
                    {{ $heaviest['batch_code'] }}
                    <span class="muted" style="font-size:0.8rem;display:block;">{{ number_format($heaviest['avg_weight_kg'] ?? 0, 2) }} kg avg</span>
                @else
                    <span class="text-empty">No weight data yet</span>
                @endif
            </p>
        </div>
    </div>
</div>
<div class="chart-wrap" style="height:180px;margin-bottom:0.75rem;">
    <canvas id="dashboard-weight-trend-chart" aria-label="Weekly weight trend"></canvas>
</div>
<p style="margin:0;">
    <a href="{{ route('web.weight-analytics.index') }}" class="btn btn-outline btn-sm">Open weight analytics</a>
</p>
