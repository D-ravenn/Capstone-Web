@php
    $financial = $summary['financial_summary'] ?? null;
    $insights = $summary['batch_insights'] ?? [];
    $fmtMoney = fn ($n) => '₱'.number_format((float) $n, 2);
@endphp
@if ($financial)
<p class="vitarich-banner">Chicks supplied by <strong>Vitarich</strong> · Harvested birds sold back to Vitarich · Manure sales tracked separately.</p>
<div class="kpi-grid" style="margin-bottom:1rem;">
    <div class="kpi-card"><div class="kpi-body"><p class="kpi-label">Total revenue</p><p class="kpi-value">{{ $fmtMoney($financial['total_revenue'] ?? 0) }}</p></div></div>
    <div class="kpi-card"><div class="kpi-body"><p class="kpi-label">Vitarich revenue</p><p class="kpi-value">{{ $fmtMoney($financial['vitarich_sales'] ?? 0) }}</p></div></div>
    <div class="kpi-card"><div class="kpi-body"><p class="kpi-label">Manure sales</p><p class="kpi-value">{{ $fmtMoney($financial['manure_sales'] ?? 0) }}</p></div></div>
    <div class="kpi-card"><div class="kpi-body"><p class="kpi-label">Total expenses</p><p class="kpi-value">{{ $fmtMoney($financial['total_expenses'] ?? 0) }}</p></div></div>
    <div class="kpi-card"><div class="kpi-body"><p class="kpi-label">Net profit</p><p class="kpi-value">{{ $fmtMoney($financial['net_profit'] ?? 0) }}</p></div></div>
</div>
<div class="analytics-row" style="margin-bottom:1rem;">
    <div class="chart-wrap" style="height:200px;"><canvas id="dashboard-finance-chart"></canvas></div>
    <div class="chart-wrap" style="height:200px;"><canvas id="dashboard-profit-chart"></canvas></div>
</div>
@if (!empty($insights['top_revenue']))
    <p class="muted" style="margin:0;font-size:0.875rem;">
        Top revenue batch: <strong>{{ $insights['top_revenue']['batch_code'] ?? 'None yet' }}</strong> ({{ $fmtMoney($insights['top_revenue']['revenue'] ?? 0) }})
        · Highest feed use: <strong>{{ $insights['top_feed']['batch_code'] ?? 'None yet' }}</strong>
        · Best avg weight: <strong>{{ $insights['top_weight']['batch_code'] ?? 'None yet' }}</strong>
        @if (!empty($insights['top_weight']['avg_weight_kg']))
            ({{ number_format($insights['top_weight']['avg_weight_kg'], 2) }} kg)
        @endif
        @if (!empty($insights['lowest_mortality']))
        · Lowest mortality: <strong>{{ $insights['lowest_mortality']['batch_code'] ?? '—' }}</strong>
        @endif
    </p>
@endif
<p style="margin:0.75rem 0 0;"><a href="{{ route('web.finance.index') }}" class="btn btn-outline btn-sm">Revenue &amp; Finance</a></p>
@else
<p class="muted">Financial insights are available to manager and secretary accounts.</p>
@endif
