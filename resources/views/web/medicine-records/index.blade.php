@extends('layouts.admin')

@section('title', 'Medicine Records — Riamel')

@section('content')
<div class="page-shell">
    <x-page.header
        title="Medicine records"
        subtitle="Log medicine administration the same way workers follow the farm medication chart."
    >
        <x-slot:actions>
            @if (auth()->user()->isManager() || auth()->user()->isSecretary())
                <a href="{{ route('web.medicine-records.create') }}" class="btn btn-primary">
                    <x-icon.plus />
                    Record medicine
                </a>
            @endif
        </x-slot:actions>
    </x-page.header>

    <div class="card">
        <div class="list-filter-row">
            <form method="GET" class="filters filters--inline">
                <input type="hidden" name="per_page" value="{{ request('per_page', $records->perPage()) }}">
                <div class="field">
                    <label for="med-batch">Batch</label>
                    <select id="med-batch" name="batch_id" class="form-control">
                        <option value="">All batches</option>
                        @foreach ($batches as $batch)
                            <option value="{{ $batch->id }}" @selected((string)($filters['batch_id'] ?? '') === (string)$batch->id)>{{ $batch->batch_code }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="med-from">From</label>
                    <input type="date" id="med-from" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="form-control">
                </div>
                <div class="field">
                    <label for="med-to">To</label>
                    <input type="date" id="med-to" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="form-control">
                </div>
                <button type="submit" class="btn btn-primary">Apply filters</button>
            </form>

            @if ($records->total() > 0)
                @include('partials.per-page-select', ['paginator' => $records])
            @endif
        </div>

        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr>
                        <x-table.row-number-header />
                        <th>Date</th>
                        <th>Batch</th>
                        <th>Medicine</th>
                        <th>Quantity</th>
                        <th>Dosage</th>
                        <th>Purpose</th>
                        <th>Recorded by</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($records as $record)
                        <tr>
                            <x-table.row-number :paginator="$records" :loop="$loop" />
                            <td>{{ $record->record_date->format('M j, Y') }}</td>
                            <td>{{ $record->batch?->batch_code }}</td>
                            <td>{{ $record->item?->name }}</td>
                            <td>{{ number_format($record->quantity, 2) }} {{ $record->item?->unit }}</td>
                            <td>{{ $record->dosage }}</td>
                            <td>{{ $record->purpose }}</td>
                            <td>{{ $record->recorder?->name }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="muted">No medicine records yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
