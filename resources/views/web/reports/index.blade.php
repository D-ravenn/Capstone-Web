@extends('layouts.admin')

@section('title', 'Reports — Riamel')

@section('content')
<div class="page-header">
    <div>
        <h1>Reports</h1>
        <p class="page-subtitle">Production, weight, Vitarich harvest revenue, manure sales, and operational expense reports.</p>
    </div>
</div>

<p class="vitarich-banner">
    Reports reflect Riamel farm operations under the Vitarich integrator model. Manure revenue is reported separately from Vitarich harvest transactions.
</p>

<div class="card">
    <form method="GET" action="{{ route('web.reports.index') }}" class="filters">
        <div class="field field--wide">
            <label>Report type</label>
            <select name="type" required>
                <option value="">Select type</option>
                @foreach ($types as $type)
                    <option value="{{ $type['key'] }}" @selected($selectedType === $type['key'])>{{ $type['label'] }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label>From</label>
            <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}">
        </div>
        <div class="field">
            <label>To</label>
            <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}">
        </div>
        <div class="field">
            <label>Batch</label>
            <select name="batch_id">
                <option value="">All batches</option>
                @foreach ($batches as $batch)
                    <option value="{{ $batch->id }}" @selected((string)($filters['batch_id'] ?? '') === (string)$batch->id)>{{ $batch->batch_code }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Generate</button>
    </form>
</div>

@if ($report)
    <div class="card">
        <div class="page-header" style="margin-bottom:1rem;">
            <div>
                <h2 style="margin:0;">{{ $report['title'] ?? 'Report' }}</h2>
                <p class="muted" style="margin:0.25rem 0 0;">Generated {{ $report['generated_at'] ?? now()->toDateTimeString() }}</p>
            </div>
            <a href="{{ route('web.reports.pdf', ['type' => $selectedType] + request()->only(['date_from', 'date_to', 'batch_id'])) }}" class="btn btn-primary">Download PDF</a>
            <a href="{{ route('web.reports.csv', ['type' => $selectedType] + request()->only(['date_from', 'date_to', 'batch_id'])) }}" class="btn btn-outline">Download Excel (CSV)</a>
            <button type="button" class="btn btn-outline" onclick="window.print()">Print</button>
        </div>

        @if (!empty($report['summary']) && is_array($report['summary']))
            <div class="stats" style="margin-bottom:1rem;">
                @foreach ($report['summary'] as $key => $value)
                    <div class="stat-card">
                        <p class="label">{{ str_replace('_', ' ', ucfirst($key)) }}</p>
                        <p class="value" style="font-size:1.2rem;">
                            @if (is_bool($value))
                                {{ $value ? 'Yes' : 'No' }}
                            @elseif (is_array($value))
                                {{ json_encode($value) }}
                            @else
                                {{ $value }}
                            @endif
                        </p>
                    </div>
                @endforeach
            </div>
        @endif

        @php
            $rows = collect($report['rows'] ?? [])->map(fn ($row) => (array) $row)->values();
        @endphp

        @if ($rows->isNotEmpty())
            <div style="overflow-x: auto;">
            <table class="data">
                <thead>
                    <tr>
                        @foreach (array_keys($rows->first()) as $col)
                            <th>{{ str_replace('_', ' ', ucfirst($col)) }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            @foreach ($row as $cell)
                                <td>
                                    @if (is_bool($cell))
                                        {{ $cell ? 'Yes' : 'No' }}
                                    @elseif (is_array($cell))
                                        {{ json_encode($cell) }}
                                    @else
                                        {{ $cell }}
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
            </div>
        @else
            <p class="empty">No records found for this report.</p>
        @endif
    </div>
@endif
@endsection
