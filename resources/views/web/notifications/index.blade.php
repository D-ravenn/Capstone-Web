@extends('layouts.admin')

@section('title', 'Notifications — Riamel')
@section('page_title', 'Notifications')

@section('content')
<div class="page-header">
    <div>
        <h1>Notifications</h1>
        <p class="page-subtitle">Action-required alerts only</p>
    </div>
    <form method="POST" action="{{ route('web.notifications.read-all') }}"
          data-confirm-title="Mark all as read?"
          data-confirm-message="All active notifications will be marked as read."
          data-confirm-ok="Mark all read">
        @csrf
        @method('PATCH')
        <button type="submit" class="btn btn-outline">Mark all as read</button>
    </form>
</div>

<div class="card">
    <div class="list-filter-row">
        <form method="GET" class="filters filters--inline">
            <input type="hidden" name="per_page" value="{{ request('per_page', $notifications->perPage()) }}">
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="active" @selected(($status ?? 'active') === 'active')>Active</option>
                    <option value="unread" @selected(($status ?? '') === 'unread')>Unread</option>
                    <option value="archived" @selected(($status ?? '') === 'archived')>Archived</option>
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
            <button type="submit" class="btn btn-primary">Apply filters</button>
        </form>

        @if ($notifications->total() > 0)
            @include('partials.per-page-select', ['paginator' => $notifications])
        @endif
    </div>

    <div class="table-wrap">
        <table class="data">
            <thead>
                <tr>
                    <x-table.row-number-header />
                    <th></th>
                    <th>When</th>
                    <th>Priority</th>
                    <th>Title / Description</th>
                    <th>House</th>
                    <th>Batch</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($notifications as $notification)
                    <tr class="{{ $notification->isRead() ? '' : 'notif-row-unread' }}">
                        <x-table.row-number :paginator="$notifications" :loop="$loop" />
                        <td>
                            @php $icon = $notification->icon ?? $notification->type->icon(); @endphp
                            <span class="badge badge-info" title="{{ $icon }}">{{ strtoupper(substr($icon, 0, 3)) }}</span>
                        </td>
                        <td>{{ $notification->created_at?->format('Y-m-d H:i') }}</td>
                        <td>
                            @php $p = $notification->priority?->value ?? 'informational'; @endphp
                            @if ($p === 'critical')
                                <span class="badge badge-danger">Critical</span>
                            @elseif ($p === 'warning')
                                <span class="badge badge-warning">Warning</span>
                            @else
                                <span class="badge badge-info">Informational</span>
                            @endif
                        </td>
                        <td>
                            <strong>{{ $notification->title }}</strong>
                            <div class="muted">{{ $notification->message }}</div>
                        </td>
                        <td>{{ $notification->poultryHouse?->name ?? '—' }}</td>
                        <td>{{ $notification->poultryBatch?->batch_code ?? '—' }}</td>
                        <td>{{ $notification->statusLabel() }}</td>
                        <td style="white-space:nowrap;">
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
</div>
@endsection
