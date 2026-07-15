@extends('layouts.admin')

@section('title', 'Feed Records — Riamel')

@section('content')
<div class="page-shell">
    <x-page.header
        title="Feed records"
        subtitle="Track feed consumption by poultry batch and monitor inventory deductions."
    >
        <x-slot:actions>
            @if (auth()->user()->isManager())
                <a href="{{ route('web.feed-records.create') }}" class="btn btn-primary">
                    <x-icon.plus />
                    Record feed
                </a>
            @endif
        </x-slot:actions>
    </x-page.header>

    <div class="card">
        <div class="list-filter-row">
            <form method="GET" class="filters filters--inline">
                <input type="hidden" name="per_page" value="{{ request('per_page', $records->perPage()) }}">
                <div class="field">
                    <label for="feed-batch">Batch</label>
                    <select id="feed-batch" name="batch_id" class="form-control">
                        <option value="">All batches</option>
                        @foreach ($batches as $batch)
                            <option value="{{ $batch->id }}" @selected((string)($filters['batch_id'] ?? '') === (string)$batch->id)>{{ $batch->batch_code }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="feed-from">From</label>
                    <input type="date" id="feed-from" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="form-control">
                </div>
                <div class="field">
                    <label for="feed-to">To</label>
                    <input type="date" id="feed-to" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="form-control">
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
                        <th>Feed item</th>
                        <th>Quantity</th>
                        <th>Recorded by</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($records as $record)
                        <tr>
                            <x-table.row-number :paginator="$records" :loop="$loop" />
                            <td>{{ $record->record_date?->format('M j, Y') }}</td>
                            <td>{{ $record->batch?->batch_code }}</td>
                            <td>{{ $record->item?->name }}</td>
                            <td>{{ number_format($record->quantity, 2) }} {{ $record->item?->unit }}</td>
                            <td>{{ $record->recorder?->name }}</td>
                            <td class="cell-truncate">{{ $record->remarks ?? '—' }}</td>
                        </tr>
                    @empty
                        <x-table.empty
                            :colspan="7"
                            title="No feed records found"
                            message="Feed consumption logs will appear here once field records are submitted."
                        >
                            @if (auth()->user()->isManager())
                                <x-slot:action>
                                    <a href="{{ route('web.feed-records.create') }}" class="btn btn-primary btn-sm">
                                        <x-icon.plus />
                                        Record feed
                                    </a>
                                </x-slot:action>
                            @endif
                        </x-table.empty>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
