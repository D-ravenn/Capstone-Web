@extends('layouts.admin')

@section('title', 'Poultry Houses — Riamel')

@section('content')
@php
    $activeView = $filters['view'] ?? '';
    $isArchived = ($filters['archived'] ?? '') === 'only';
    $statusValue = $isArchived ? 'archived' : ($activeView !== '' ? $activeView : 'all');
    $statusOptions = [
        'all' => route('web.poultry-houses.index'),
        'occupied' => route('web.poultry-houses.index', ['view' => 'occupied']),
        'empty' => route('web.poultry-houses.index', ['view' => 'empty']),
        'maintenance' => route('web.poultry-houses.index', ['view' => 'maintenance']),
        'archived' => route('web.poultry-houses.index', ['archived' => 'only']),
    ];
@endphp

<div class="page-shell">
    <x-page.header title="Poultry house management">
        <x-slot:actions>
            <a href="{{ route('web.poultry-houses.create') }}" class="btn btn-primary">
                <x-icon.plus />
                Add house
            </a>
        </x-slot:actions>
    </x-page.header>

    <div class="houses-filter-row">
        <div class="houses-status-filter">
            <select id="house-status-filter" class="toolbar-select" aria-label="Filter by status"
                    onchange="if (this.value) window.location.href = this.value">
                <option value="{{ $statusOptions['all'] }}" @selected($statusValue === 'all')>All statuses</option>
                <option value="{{ $statusOptions['occupied'] }}" @selected($statusValue === 'occupied')>Occupied</option>
                <option value="{{ $statusOptions['empty'] }}" @selected($statusValue === 'empty')>Empty</option>
                <option value="{{ $statusOptions['maintenance'] }}" @selected($statusValue === 'maintenance')>Maintenance</option>
                <option value="{{ $statusOptions['archived'] }}" @selected($statusValue === 'archived')>Archived</option>
            </select>
            @if ($houseSummary)
                <div class="houses-summary" role="status" aria-label="House counts">
                    <span class="houses-summary__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M3 10.5 12 3l9 7.5V21a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1v-10.5z"/>
                        </svg>
                    </span>
                    <span class="houses-summary__stat">
                        <strong>{{ $houseSummary['total'] }}</strong>
                        house{{ $houseSummary['total'] === 1 ? '' : 's' }}
                    </span>
                    <span class="houses-summary__divider" aria-hidden="true"></span>
                    <span class="houses-summary__stat houses-summary__stat--occupied">
                        <strong>{{ $houseSummary['occupied'] }}</strong>
                        occupied
                    </span>
                    <span class="houses-summary__divider" aria-hidden="true"></span>
                    <span class="houses-summary__stat houses-summary__stat--empty">
                        <strong>{{ $houseSummary['empty'] }}</strong>
                        empty
                    </span>
                    <span class="houses-summary__divider" aria-hidden="true"></span>
                    <span class="houses-summary__stat houses-summary__stat--maintenance">
                        <strong>{{ $houseSummary['maintenance'] }}</strong>
                        maintenance
                    </span>
                </div>
            @endif
        </div>
        @if ($houses->total() > 0)
            @include('partials.per-page-select', ['paginator' => $houses])
        @endif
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
                        'empty' => 'badge-muted',
                        'archived' => 'badge-muted',
                        default => 'badge-muted',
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
                        <p class="entity-card__meta">
                            @if ($house->flockmen->isEmpty())
                                <span class="text-empty">No flockmen assigned</span>
                            @else
                                Flockmen: {{ $house->flockmen->pluck('name')->join(', ') }}
                            @endif
                        </p>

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
                            @if ($house->canReceiveBatch())
                                <a href="{{ route('web.poultry-batches.create', ['house' => $house->id]) }}" class="btn btn-primary btn-sm">
                                    Add batch
                                </a>
                            @endif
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
    @else
        <x-empty-state title="No poultry houses found" message="Add a house or adjust the status filter." />
    @endif
</div>
@endsection
