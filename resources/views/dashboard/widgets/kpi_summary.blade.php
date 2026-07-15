@php
    $insights = $summary['mortality_insights'] ?? [];
    $ps = $summary['production_summary'] ?? [];
@endphp
<div class="kpi-grid kpi-grid--ops">
    <div class="kpi-card kpi-card--featured">
        <div class="kpi-body">
            <p class="kpi-label">Active batches</p>
            <p class="kpi-value">{{ $ps['active_batch_count'] ?? 0 }}</p>
            <span class="kpi-pill">Current operations</span>
        </div>
        <span class="kpi-card__arrow" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 17L17 7M9 7h8v8"/></svg>
        </span>
    </div>
    <div class="kpi-card">
        <div class="kpi-body">
            <p class="kpi-label">Total birds</p>
            <p class="kpi-value">{{ number_format($ps['total_birds'] ?? 0) }}</p>
            <p class="kpi-sub">Birds currently alive</p>
        </div>
        <span class="kpi-card__arrow" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 17L17 7M9 7h8v8"/></svg>
        </span>
    </div>
    <div class="kpi-card kpi-card--mortality">
        <div class="kpi-body">
            <p class="kpi-label">Mortality rate</p>
            <p class="kpi-value">
                {{ number_format($insights['mortality_rate'] ?? 0, 1) }}%
                <span class="kpi-trend kpi-trend--{{ $insights['trend_direction'] ?? 'neutral' }}">{{ $insights['trend_arrow'] ?? '→' }}</span>
            </p>
            <p class="kpi-sub">Weekly deaths: {{ $insights['weekly_deaths'] ?? 0 }} · {{ $insights['trend_label'] ?? 'Stable' }}</p>
        </div>
        <span class="kpi-card__arrow" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 17L17 7M9 7h8v8"/></svg>
        </span>
    </div>
    <div class="kpi-card">
        <div class="kpi-body">
            <p class="kpi-label">Low-stock items</p>
            <p class="kpi-value">{{ $ps['low_stock_count'] ?? 0 }}</p>
            <p class="kpi-sub">Mortality today: {{ $summary['mortality_today'] ?? 0 }}</p>
        </div>
        <span class="kpi-card__arrow" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 17L17 7M9 7h8v8"/></svg>
        </span>
    </div>
</div>
