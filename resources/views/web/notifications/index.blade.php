@extends('layouts.admin')

@section('title', 'Notifications — Riamel')
@section('page_title', 'Notifications')

@section('content')
@php
    $filterBase = array_filter([
        'read' => ($read ?? 'all') !== 'all' ? ($read ?? null) : null,
        'priority' => $priority ?: null,
        'type' => $type ?: null,
        'per_page' => request('per_page'),
    ], fn ($v) => $v !== null && $v !== '');
@endphp

<div class="page-header">
    <div>
        <h1>Notifications</h1>
        <p class="page-subtitle">Operational alerts and notifications</p>
    </div>
    <form method="POST" action="{{ route('web.notifications.read-all') }}"
          data-confirm-title="Mark all as read?"
          data-confirm-message="Active notifications will be marked as read. Underlying farm conditions are not resolved."
          data-confirm-ok="Mark all read">
        @csrf
        @method('PATCH')
        <button type="submit" class="btn btn-outline">Mark all as read</button>
    </form>
</div>

<div class="card notifications-page">
    <nav class="filter-tabs" aria-label="Notification state">
        <a href="{{ route('web.notifications.index', array_merge($filterBase, ['state' => 'active'])) }}"
           class="{{ ($state ?? 'active') === 'active' ? 'is-active' : '' }}">Active</a>
        <a href="{{ route('web.notifications.index', array_merge($filterBase, ['state' => 'archived'])) }}"
           class="{{ ($state ?? '') === 'archived' ? 'is-active' : '' }}">Archived</a>
        <a href="{{ route('web.notifications.index', array_merge($filterBase, ['state' => 'all'])) }}"
           class="{{ ($state ?? '') === 'all' ? 'is-active' : '' }}">All</a>
    </nav>

    <div class="list-filter-row">
        <form method="GET" class="filters filters--inline notifications-filters">
            <input type="hidden" name="state" value="{{ $state ?? 'active' }}">
            <input type="hidden" name="per_page" value="{{ request('per_page', $notifications->perPage()) }}">
            <div class="field">
                <label for="read">Read status</label>
                <select id="read" name="read">
                    <option value="all" @selected(($read ?? 'all') === 'all')>All</option>
                    <option value="unread" @selected(($read ?? '') === 'unread')>Unread</option>
                    <option value="read" @selected(($read ?? '') === 'read')>Read</option>
                </select>
            </div>
            <div class="field">
                <label for="priority">Priority</label>
                <select id="priority" name="priority">
                    <option value="">All priorities</option>
                    <option value="critical" @selected(($priority ?? '') === 'critical')>Critical</option>
                    <option value="warning" @selected(($priority ?? '') === 'warning')>Warning</option>
                    <option value="informational" @selected(($priority ?? '') === 'informational')>Informational</option>
                </select>
            </div>
            <div class="field">
                <label for="type">Type</label>
                <select id="type" name="type">
                    <option value="">All types</option>
                    @foreach ($typeOptions as $value => $label)
                        <option value="{{ $value }}" @selected(($type ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Apply filters</button>
        </form>

        @if ($notifications->total() > 0)
            @include('partials.per-page-select', ['paginator' => $notifications])
        @endif
    </div>

    <div class="table-wrap">
        <table class="data notifications-table">
            <thead>
                <tr>
                    <x-table.row-number-header />
                    <th>Type</th>
                    <th>When</th>
                    <th>Priority</th>
                    <th>Title / Description</th>
                    <th>House</th>
                    <th>Batch</th>
                    <th>Read status</th>
                    <th aria-label="Actions"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($notifications as $notification)
                    @php
                        $actionUrl = $notification->actionUrl();
                        $p = $notification->priority?->value ?? 'informational';
                    @endphp
                    <tr class="{{ $notification->isRead() ? '' : 'notif-row-unread' }}">
                        <x-table.row-number :paginator="$notifications" :loop="$loop" />
                        <td>
                            <span class="badge badge-muted">{{ $notification->categoryLabel() }}</span>
                        </td>
                        <td class="notifications-when">{{ $notification->formattedWhen() }}</td>
                        <td>
                            @if ($p === 'critical')
                                <span class="status-dot status-dot--critical">Critical</span>
                            @elseif ($p === 'warning')
                                <span class="status-dot status-dot--warning">Warning</span>
                            @else
                                <span class="status-dot status-dot--info">Informational</span>
                            @endif
                        </td>
                        <td>
                            <strong>{{ $notification->title }}</strong>
                            <div class="muted">{{ $notification->message }}</div>
                        </td>
                        <td>{{ $notification->poultryHouse?->name ?? '—' }}</td>
                        <td>{{ $notification->poultryBatch?->batch_code ?? '—' }}</td>
                        <td>
                            @if ($notification->isArchived())
                                <span class="status-dot status-dot--muted">Archived</span>
                                <div class="muted" style="font-size:0.75rem;">{{ $notification->readStatusLabel() }}</div>
                            @elseif ($notification->isRead())
                                <span class="status-dot status-dot--read">Read</span>
                            @else
                                <span class="status-dot status-dot--unread">Unread</span>
                            @endif
                        </td>
                        <td class="table-actions notifications-actions">
                            @if ($actionUrl)
                                <a href="{{ $actionUrl }}" class="btn btn-outline btn-sm">Open</a>
                            @endif
                            @unless ($notification->isRead())
                                <form method="POST" action="{{ route('web.notifications.read', $notification) }}" style="display:inline;">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-outline btn-sm">Read</button>
                                </form>
                            @endunless
                            @unless ($notification->isArchived())
                                <form method="POST" action="{{ route('web.notifications.archive', $notification) }}" style="display:inline;"
                                      data-confirm-title="Archive notification?"
                                      data-confirm-message="This will move the notification to your archive."
                                      data-confirm-ok="Archive">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-outline btn-sm">Archive</button>
                                </form>
                            @endunless
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9">
                            <x-empty-state title="No notifications" message="You're all caught up for now." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($notifications->hasPages())
        <div class="pagination-wrap">
            {{ $notifications->links() }}
        </div>
    @endif
</div>
@endsection
