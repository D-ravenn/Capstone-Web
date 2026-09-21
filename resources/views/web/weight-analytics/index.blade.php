@extends('layouts.admin')

@section('title', 'Weight Analytics — Riamel')

@section('content')
@php
    $d = $data;
    $fmt = fn ($n) => '₱'.number_format((float) $n, 2);
    $prediction = $d['harvest_prediction'] ?? null;
    $comparison = $d['comparison'] ?? [];
@endphp

<div class="page-shell">
    <div class="page-header">
        <div>
            <h1>Weight analytics</h1>
            <p class="page-subtitle">Monitor growth, compare batches, and estimate harvest outcomes under the Vitarich integrator model.</p>
        </div>
    </div>

    <p class="vitarich-banner">
        Chicks supplied by <strong>Vitarich</strong>. Harvest revenue is weight-based when birds are sold back to Vitarich.
        Chicken manure revenue is tracked separately from integrator transactions.
    </p>

    <form method="GET" class="dashboard-filters" style="margin-bottom:1.25rem;">
        <div class="field">
            <label for="house_id">Poultry house</label>
            <select id="house_id" name="house_id">
                <option value="">All houses</option>
                @foreach ($houses as $house)
                    <option value="{{ $house->id }}" @selected((string)($filters['house_id'] ?? '') === (string)$house->id)>{{ $house->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="batch_id">Primary batch</label>
            <select id="batch_id" name="batch_id">
                <option value="">All active batches</option>
                @foreach ($batches as $batch)
                    <option value="{{ $batch->id }}" @selected((string)($filters['batch_id'] ?? '') === (string)$batch->id)>{{ $batch->batch_code }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="compare_batch_id">Compare with batch</label>
            <select id="compare_batch_id" name="compare_batch_id">
                <option value="">None</option>
                @foreach ($batches as $batch)
                    <option value="{{ $batch->id }}" @selected((string)($filters['compare_batch_id'] ?? '') === (string)$batch->id)>{{ $batch->batch_code }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Apply</button>
    </form>

    @if (!empty($comparison['primary']) || !empty($comparison['secondary']))
    <section class="page-section" aria-labelledby="comparison-heading">
        <h2 class="page-section__heading" id="comparison-heading">Growth comparison</h2>
        <div class="batch-metric-grid">
            @foreach (['primary' => 'Primary batch', 'secondary' => 'Comparison batch'] as $key => $label)
                @php $row = $comparison[$key] ?? null; @endphp
                @if ($row)
                <div class="batch-metric-card">
                    <div class="batch-metric-card__body">
                        <p class="batch-metric-card__label">{{ $label }}: {{ $row['batch_code'] }}</p>
                        <p class="batch-metric-card__value" style="font-size:1rem;">{{ number_format($row['current_avg_kg'] ?? 0, 3) }} kg</p>
                        <p class="batch-metric-card__sub">
                            Gain: {{ isset($row['weight_gain_kg']) ? number_format($row['weight_gain_kg'], 3).' kg' : '—' }}
                            · Est. harvest: {{ number_format($row['estimated_harvest_kg'] ?? 0, 0) }} kg
                        </p>
                    </div>
                </div>
                @endif
            @endforeach
        </div>
    </section>
    @endif

    @if ($prediction)
    <section class="page-section batch-panel" aria-labelledby="prediction-heading">
        <div class="batch-panel__header">
            <h2 id="prediction-heading">Harvest prediction</h2>
            <span class="badge badge-warning">Estimate only</span>
        </div>
        <dl class="batch-harvest-card">
            <div class="batch-harvest-item">
                <dt>Expected harvest date</dt>
                <dd>{{ $prediction['expected_harvest_date'] ?? '—' }}</dd>
            </div>
            <div class="batch-harvest-item">
                <dt>Expected kilograms</dt>
                <dd>{{ $prediction['expected_kilograms'] ? number_format($prediction['expected_kilograms'], 1).' kg' : '—' }}</dd>
            </div>
            <div class="batch-harvest-item batch-harvest-item--highlight">
                <dt>Potential Vitarich revenue</dt>
                <dd>{{ ($prediction['potential_revenue'] ?? null) ? $fmt($prediction['potential_revenue']) : '—' }}</dd>
            </div>
        </dl>
        <p class="muted" style="margin:0.75rem 0 0;font-size:0.85rem;">{{ $prediction['note'] ?? '' }}</p>
    </section>
    @endif

    <div class="analytics-row" style="margin-top:1.25rem;">
        <div class="card chart-card">
            <h2 style="margin:0 0 1rem;font-size:1.1rem;">Daily growth (14 days)</h2>
            <div class="chart-wrap"><canvas id="weight-daily-chart"></canvas></div>
        </div>
        <div class="card chart-card">
            <h2 style="margin:0 0 1rem;font-size:1.1rem;">Weekly growth</h2>
            <div class="chart-wrap"><canvas id="weight-weekly-chart"></canvas></div>
        </div>
        <div class="card chart-card">
            <h2 style="margin:0 0 1rem;font-size:1.1rem;">Monthly weight trend</h2>
            <div class="chart-wrap"><canvas id="weight-monthly-chart"></canvas></div>
        </div>
    </div>

    @if (count($d['batch_cards'] ?? []) > 0)
    <section class="page-section" style="margin-top:1.25rem;" aria-labelledby="batch-cards-heading">
        <h2 class="page-section__heading" id="batch-cards-heading">Active batch weight summary</h2>
        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr>
                        <th>Batch</th>
                        <th>House</th>
                        <th>Current avg (kg)</th>
                        <th>Previous avg (kg)</th>
                        <th>Weight gain</th>
                        <th>Sample size</th>
                        <th>Est. harvest (kg)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($d['batch_cards'] as $card)
                        <tr>
                            <td><a href="{{ route('web.poultry-batches.show', $card['batch_id'] ?? 0) }}" class="link-muted">{{ $card['batch_code'] ?? '—' }}</a></td>
                            <td>{{ $card['house'] ?? '—' }}</td>
                            <td>{{ $card['current_avg_kg'] ? number_format($card['current_avg_kg'], 3) : '—' }}</td>
                            <td>{{ $card['previous_avg_kg'] ? number_format($card['previous_avg_kg'], 3) : '—' }}</td>
                            <td>{{ isset($card['weight_gain_kg']) ? number_format($card['weight_gain_kg'], 3).' kg' : '—' }}</td>
                            <td>{{ $card['sample_size'] ?? '—' }}</td>
                            <td>{{ $card['estimated_harvest_kg'] ? number_format($card['estimated_harvest_kg'], 1) : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
    @endif
</div>
@endsection

@push('scripts')
<script>
    window.RiamelWeightAnalytics = {
        daily: @json($d['daily_trend'] ?? []),
        weekly: @json($d['weekly_trend'] ?? []),
        monthly: @json($d['monthly_trend'] ?? []),
    };
</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" defer></script>
<script src="{{ asset('js/weight-analytics.js') }}" defer></script>
@endpush