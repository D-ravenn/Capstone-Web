@extends('layouts.admin')

@section('title', 'Mortality — Riamel')

@section('content')
<div class="page-shell">
    <x-page.header
        title="Mortality records"
        subtitle="Document mortality incidents with optional supporting photographs for transparency and accountability."
    >
        <x-slot:actions>
            <a href="{{ route('web.mortality.analysis-hub') }}" class="btn btn-outline">AI Analytics</a>
            <a href="{{ route('web.mortality.create') }}" class="btn btn-primary">Record mortality</a>
        </x-slot:actions>
    </x-page.header>

    <p class="vitarich-banner">
        Mortality images are supporting evidence for record-keeping only. The system does not diagnose diseases, classify images, or use computer vision on uploaded photographs.
    </p>

    <div class="card">
        <form method="GET" class="filters">
            <div class="field">
                <label for="mort-batch">Batch</label>
                <select id="mort-batch" name="batch_id" class="form-control">
                    <option value="">All batches</option>
                    @foreach ($batches as $batch)
                        <option value="{{ $batch->id }}" @selected((string)($filters['batch_id'] ?? '') === (string)$batch->id)>{{ $batch->batch_code }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="mort-from">From</label>
                <input type="date" id="mort-from" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="form-control">
            </div>
            <div class="field">
                <label for="mort-to">To</label>
                <input type="date" id="mort-to" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="form-control">
            </div>
            <button type="submit" class="btn btn-primary">Apply filters</button>
        </form>

        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Batch</th>
                        <th>Deaths</th>
                        <th>Cause</th>
                        <th>Photos</th>
                        <th>Analysis</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($records as $record)
                        <tr>
                            <td>{{ $record->record_date?->format('M j, Y') }}</td>
                            <td>{{ $record->batch?->batch_code }}</td>
                            <td>{{ $record->death_count }}</td>
                            <td class="cell-truncate">{{ $record->cause ?: '—' }}</td>
                            <td>{{ $record->images_count }}</td>
                            <td>
                                @if ($record->analysis)
                                    <span class="badge badge-warning">{{ strtoupper($record->analysis->risk_level) }}</span>
                                @else
                                    <span class="badge badge-muted">None</span>
                                @endif
                            </td>
                            <td>
                                <div class="table-actions">
                                    <a href="{{ route('web.mortality.show', $record) }}" class="btn btn-outline btn-sm">View</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <x-table.empty
                            :colspan="7"
                            title="No mortality records available"
                            message="Record daily mortality incidents to track trends and support management review."
                        >
                            <x-slot:action>
                                <a href="{{ route('web.mortality.create') }}" class="btn btn-primary btn-sm">Record mortality</a>
                            </x-slot:action>
                        </x-table.empty>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($records->hasPages())
            <div class="pagination-wrap">{{ $records->links() }}</div>
        @endif
    </div>
</div>
@endsection
