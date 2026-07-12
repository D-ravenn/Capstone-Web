@extends('layouts.admin')

@section('title', 'Poultry Houses — Riamel')

@section('content')
@php
    $activeView = $filters['view'] ?? '';
    $isArchived = ($filters['archived'] ?? '') === 'only';
    $statusValue = $isArchived ? 'archived' : ($activeView !== '' ? $activeView : 'all');
    $occupiedCount = $houses->getCollection()->filter(fn ($h) => $h->displayStatus() === 'occupied')->count();
    $emptyCount = $houses->getCollection()->filter(fn ($h) => $h->displayStatus() === 'empty')->count();
    $statusOptions = [
        'all' => route('web.poultry-houses.index', array_filter(['search' => $filters['search'] ?? null])),
        'occupied' => route('web.poultry-houses.index', array_filter(['view' => 'occupied', 'search' => $filters['search'] ?? null])),
        'empty' => route('web.poultry-houses.index', array_filter(['view' => 'empty', 'search' => $filters['search'] ?? null])),
        'maintenance' => route('web.poultry-houses.index', array_filter(['view' => 'maintenance', 'search' => $filters['search'] ?? null])),
        'archived' => route('web.poultry-houses.index', array_filter(['archived' => 'only', 'search' => $filters['search'] ?? null])),
    ];
@endphp

<div class="page-shell">
    <div class="page-header page-header--toolbar">
        <div>
            <h1>Poultry house management</h1>
            <p class="page-subtitle">
                {{ $houses->total() }} house{{ $houses->total() === 1 ? '' : 's' }}
                @if ($activeView === '' && ! $isArchived)
                    · {{ $occupiedCount }} occupied · {{ $emptyCount }} empty
                @endif
            </p>
        </div>
        <div class="page-toolbar houses-toolbar">
            <form method="GET" class="houses-toolbar__form" role="search">
                <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search houses…" class="toolbar-search" aria-label="Search houses">
                <select class="toolbar-select" aria-label="Filter by status" onchange="if (this.value) window.location.href = this.value">
                    <option value="{{ $statusOptions['all'] }}" @selected($statusValue === 'all')>All statuses</option>
                    <option value="{{ $statusOptions['occupied'] }}" @selected($statusValue === 'occupied')>Occupied</option>
                    <option value="{{ $statusOptions['empty'] }}" @selected($statusValue === 'empty')>Empty</option>
                    <option value="{{ $statusOptions['maintenance'] }}" @selected($statusValue === 'maintenance')>Maintenance</option>
                    <option value="{{ $statusOptions['archived'] }}" @selected($statusValue === 'archived')>Archived</option>
                </select>
                <button type="submit" class="btn btn-outline btn-sm">Search</button>
            </form>
            <div class="houses-toolbar__actions">
                <a href="{{ route('web.poultry-houses.create') }}" class="btn btn-primary">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    Add house
                </a>
            </div>
        </div>
    </div>

    @if ($houses->count() > 0)
        <div class="entity-card-grid">
            @foreach ($houses as $house)
                @php
                    $batch = $house->activeBatch();
                    $status = $house->displayStatus();
                    $badgeClass = match ($status) {
                        'occupied' => 'badge-success',
                        'maintenance' => 'badge-warning',
                        'archived' => 'badge-muted',
                        default => 'badge-info',
                    };
                @endphp
                <article class="entity-card">
                    <div class="entity-card__image">
                        <span class="entity-card__status-bar {{ $status }}" aria-hidden="true"></span>
                        <img src="{{ $house->imageUrl() }}" alt="{{ $house->name }}">
                    </div>
                    <div class="entity-card__body">
                        <div class="entity-card__header">
                            <h3>{{ $house->name }}</h3>
                            <span class="badge {{ $badgeClass }}">{{ $house->displayStatusLabel() }}</span>
                        </div>
                        <p class="entity-card__meta">Capacity {{ number_format($house->capacity) }} birds</p>

                        <dl class="entity-card__stats">
                            <div class="entity-card__stat">
                                <dt>Current batch</dt>
                                <dd>
                                    @if ($batch)
                                        <a href="{{ route('web.poultry-batches.show', $batch) }}">{{ $batch->batch_code }}</a>
                                    @else
                                        <span class="text-empty">No active batch</span>
                                    @endif
                                </dd>
                            </div>
                            <div class="entity-card__stat">
                                <dt>Population</dt>
                                <dd>
                                    @if ($batch)
                                        {{ number_format($batch->current_population) }} birds
                                    @else
                                        <span class="text-empty">No birds assigned</span>
                                    @endif
                                </dd>
                            </div>
                        </dl>

                        <div class="entity-card__actions">
                            <a href="{{ route('web.poultry-houses.edit', $house) }}" class="btn btn-outline btn-sm">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.12 2.12 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                Edit
                            </a>
                            @if (auth()->user()->isManager())
                                @if ($house->isArchived())
                                    <form method="POST" action="{{ route('web.poultry-houses.unarchive', $house) }}" data-loading data-loading-label="Restoring…">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-primary btn-sm">Restore</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('web.poultry-houses.archive', $house) }}"
                                          data-confirm-title="Archive poultry house?"
                                          data-confirm-message="This house will be hidden from daily operations but records are preserved. This action cannot be undone."
                                          data-confirm-ok="Archive"
                                          data-confirm-danger>
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-danger btn-sm">Archive</button>
                                    </form>
                                @endif
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <div style="margin-top:1.5rem;">
            {{ $houses->links() }}
        </div>
    @else
        <x-empty-state title="No poultry houses found" message="Add a house or adjust your search and status filters." />
    @endif
</div>
@endsection
