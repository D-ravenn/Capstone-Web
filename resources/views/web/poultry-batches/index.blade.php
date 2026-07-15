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
                <x-icon.plus />
                Add batch
            </a>
        </x-slot:actions>
    </x-page.header>

    <div class="card">
        <div class="list-filter-row">
            <form method="GET" class="filters filters--inline">
                <input type="hidden" name="per_page" value="{{ request('per_page', $batches->perPage()) }}">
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

            @if ($batches->total() > 0)
                @include('partials.per-page-select', ['paginator' => $batches])
            @endif
        </div>

        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr>
                        <x-table.row-number-header />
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
                            <x-table.row-number :paginator="$batches" :loop="$loop" />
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
                            <td colspan="9">
                                <x-empty-state title="No batches found" message="Create a batch or adjust your filters." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
