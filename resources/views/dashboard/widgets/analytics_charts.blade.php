@php $houseChart = $summary['house_status_chart'] ?? []; @endphp
<div class="analytics-row" style="margin:0;">
    <div>
        <div class="chart-toolbar" style="margin-bottom:0.75rem;">
            <h3 style="margin:0;font-size:1rem;" id="monthly-chart-title">Monthly feed consumption</h3>
            <div class="chart-metric-tabs">
                <button type="button" class="chart-metric-tab active" data-metric-tab="feed">Feed</button>
                <button type="button" class="chart-metric-tab" data-metric-tab="mortality">Mortality</button>
                <button type="button" class="chart-metric-tab" data-metric-tab="visitors">Visitors</button>
                <button type="button" class="chart-metric-tab" data-metric-tab="medicine">Medicine</button>
                <button type="button" class="chart-metric-tab" data-metric-tab="avg_weight">Weight</button>
            </div>
        </div>
        <div class="chart-wrap" style="height:240px;"><canvas id="monthly-analytics-chart"></canvas></div>
    </div>
    <div>
        <h3 style="margin:0 0 0.5rem;font-size:1rem;">Poultry house status</h3>
        <div class="doughnut-wrap"><canvas id="house-status-chart"></canvas></div>
        <div class="chart-legend">
            @foreach (($houseChart['labels'] ?? []) as $i => $label)
                <div class="chart-legend-item">
                    <span>{{ $label }}</span>
                    <strong>{{ $houseChart['counts'][$i] ?? 0 }}</strong>
                </div>
            @endforeach
        </div>
    </div>
</div>
