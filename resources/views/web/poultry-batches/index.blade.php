@extends('layouts.admin')

@section('title', 'Poultry Batches — Riamel')
@section('page_title', 'Poultry Batches')

@section('content')
<div class="page-shell">
    <x-page.header
        title="Poultry Batches"
        subtitle="Track flock arrivals, population, and batch status."
    >
        <x-slot:actions>
            <a href="{{ route('web.poultry-batches.create') }}" class="btn btn-primary">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                Add batch
            </a>
        </x-slot:actions>
    </x-page.header>

<div class="card">
    <form method="GET" class="filters">
        <div class="field">
            <label for="search">Search</label>
            <input id="search" type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Code, breed, supplier">
        </div>
        <div class="field">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">All statuses</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ ucfirst($status->value) }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="house_id">House</label>
            <select id="house_id" name="house_id">
                <option value="">All houses</option>
                @foreach ($houses as $house)
                    <option value="{{ $house->id }}" @selected((string)($filters['house_id'] ?? '') === (string)$house->id)>{{ $house->name }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Apply filters</button>
    </form>

    <div class="table-wrap">
        <table class="data">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>House</th>
                    <th>Breed</th>
                    <th>Population</th>
                    <th>Avg weight</th>
                    <th>Status</th>
                    <th>Arrival</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($batches as $batch)
                    <tr>
                        <td><a href="{{ route('web.poultry-batches.show', $batch) }}">{{ $batch->batch_code }}</a></td>
                        <td>{{ $batch->poultryHouse?->name ?? '—' }}</td>
                        <td>{{ $batch->breed }}</td>
                        <td>{{ number_format($batch->current_population) }} / {{ number_format($batch->bird_count) }}</td>
                        <td>{{ $batch->averageWeightKg() ? number_format($batch->averageWeightKg(), 2).' kg' : '—' }}</td>
                        <td>
                            @php
                                $badge = match($batch->status->value) {
                                    'growing' => 'badge-success',
                                    'harvested' => 'badge-info',
                                    default => 'badge-muted',
                                };
                            @endphp
                            <span class="badge {{ $badge }}">{{ ucfirst($batch->status->value) }}</span>
                        </td>
                        <td>{{ $batch->arrival_date?->format('Y-m-d') }}</td>
                        <td><a href="{{ route('web.poultry-batches.show', $batch) }}" class="btn btn-outline btn-sm">View</a></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <x-empty-state title="No batches found" message="Create a batch or adjust your filters." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $batches->links() }}
</div>
</div>
@endsection
