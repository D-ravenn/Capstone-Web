@php $chart = $summary['batch_population_chart'] ?? []; @endphp
@if (!empty($chart['labels']))
    <div class="chart-wrap"><canvas id="batch-population-chart"></canvas></div>
    <ul class="batch-population-legend">
        @foreach ($chart['labels'] as $index => $label)
            <li>
                <strong>{{ $label }}</strong>
                <span>{{ number_format($chart['populations'][$index] ?? 0) }} birds · {{ $chart['houses'][$index] ?? '—' }}</span>
            </li>
        @endforeach
    </ul>
@else
    <x-empty-state title="No active batches" message="Start a batch to monitor population status." />
@endif
