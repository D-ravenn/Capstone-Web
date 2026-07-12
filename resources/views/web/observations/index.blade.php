@extends('layouts.admin')

@section('title', 'Environmental Monitoring — Riamel')

@section('content')
<div class="page-shell">
    <x-page.header
        title="Environmental monitoring"
        subtitle="Historical field observations logged by flockmen for temperature, humidity, and house conditions."
    >
        <x-slot:actions>
            <a href="{{ route('web.observations.create') }}" class="btn btn-primary">Add observation</a>
        </x-slot:actions>
    </x-page.header>

    <p class="vitarich-banner monitoring-note" role="note">
        These are <strong>recorded field observations</strong>, not live sensor readings. Each row shows when the observation was logged in the system.
    </p>

    <div class="card">
        <form method="GET" class="filters">
            <div class="field">
                <label for="obs-batch">Batch</label>
                <select id="obs-batch" name="batch_id" class="form-control">
                    <option value="">All batches</option>
                    @foreach ($batches as $batch)
                        <option value="{{ $batch->id }}" @selected((string)($filters['batch_id'] ?? '') === (string)$batch->id)>{{ $batch->batch_code }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="obs-from">From</label>
                <input type="date" id="obs-from" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="form-control">
            </div>
            <div class="field">
                <label for="obs-to">To</label>
                <input type="date" id="obs-to" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="form-control">
            </div>
            <button type="submit" class="btn btn-primary">Apply filters</button>
        </form>

        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr>
                        <th>Observation date</th>
                        <th>Recorded at</th>
                        <th>Batch</th>
                        <th>Temp (°C)</th>
                        <th>Humidity (%)</th>
                        <th>Conditions</th>
                        <th>Observation</th>
                        <th>By</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($observations as $obs)
                        <tr>
                            <td>{{ $obs->record_date?->format('M j, Y') }}</td>
                            <td title="System log time">{{ $obs->created_at?->format('M j, g:i A') }}</td>
                            <td>{{ $obs->batch?->batch_code }}</td>
                            <td>{{ $obs->temperature !== null ? number_format($obs->temperature, 1) : '—' }}</td>
                            <td>{{ $obs->humidity !== null ? number_format($obs->humidity, 1) : '—' }}</td>
                            <td>{{ $obs->environmental_conditions ?: '—' }}</td>
                            <td class="cell-truncate">{{ $obs->observation ?: '—' }}</td>
                            <td>{{ $obs->recorder?->name }}</td>
                        </tr>
                    @empty
                        <x-table.empty
                            :colspan="8"
                            title="No environmental observations found"
                            message="Field observations will appear here once flockmen log house conditions."
                        >
                            <x-slot:action>
                                <a href="{{ route('web.observations.create') }}" class="btn btn-primary btn-sm">Add observation</a>
                            </x-slot:action>
                        </x-table.empty>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($observations->hasPages())
            <div class="pagination-wrap">{{ $observations->links() }}</div>
        @endif
    </div>
</div>
@endsection
