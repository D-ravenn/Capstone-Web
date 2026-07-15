@extends('layouts.admin')

@section('title', 'Visitors — Riamel')

@section('content')
<div class="page-shell">
    <x-page.header
        title="Visitors (QR)"
        subtitle="Register visitors, log entry and exit, and maintain biosecurity traceability."
    >
        <x-slot:actions>
            <a href="{{ route('web.visitors.scan') }}" class="btn btn-outline">Scan QR</a>
            <a href="{{ route('web.visitors.create') }}" class="btn btn-primary">
                <x-icon.plus />
                Register visitor
            </a>
        </x-slot:actions>
    </x-page.header>

    <div class="card">
        <div class="list-filter-row">
            <form method="GET" class="filters filters--inline">
                <input type="hidden" name="per_page" value="{{ request('per_page', $visitors->perPage()) }}">
                <div class="field">
                    <label for="vis-search">Search</label>
                    <input type="search" id="vis-search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Name, vehicle, QR code…" class="form-control">
                </div>
                <div class="field">
                    <label for="vis-date">Date</label>
                    <input type="date" id="vis-date" name="date" value="{{ $filters['date'] ?? '' }}" class="form-control">
                </div>
                <div class="field">
                    <label for="vis-status">Status</label>
                    <select id="vis-status" name="status" class="form-control">
                        <option value="">All statuses</option>
                        <option value="checked_in" @selected(($filters['status'] ?? '') === 'checked_in')>Checked in</option>
                        <option value="checked_out" @selected(($filters['status'] ?? '') === 'checked_out')>Checked out</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Apply filters</button>
            </form>

            @if ($visitors->total() > 0)
                @include('partials.per-page-select', ['paginator' => $visitors])
            @endif
        </div>

        <div class="table-wrap">
            <table class="data table--visitors">
                <thead>
                    <tr>
                        <x-table.row-number-header />
                        <th>QR</th>
                        <th>Visitor</th>
                        <th>Purpose</th>
                        <th>Date</th>
                        <th>In / Out</th>
                        <th>Status</th>
                        <th class="table-actions-cell">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($visitors as $visitor)
                        <tr>
                            <x-table.row-number :paginator="$visitors" :loop="$loop" />
                            <td><code>{{ $visitor->qr_code }}</code></td>
                            <td>{{ $visitor->visitor_name }}</td>
                            <td class="cell-truncate">{{ $visitor->purpose }}</td>
                            <td>{{ $visitor->visit_date?->format('M j, Y') }}</td>
                            <td>{{ substr((string)$visitor->time_in, 0, 5) }} / {{ $visitor->time_out ? substr((string)$visitor->time_out, 0, 5) : '—' }}</td>
                            <td>
                                @if ($visitor->isCheckedIn())
                                    <span class="badge badge-success">Checked in</span>
                                @else
                                    <span class="badge badge-muted">Checked out</span>
                                @endif
                            </td>
                            <td class="table-actions-cell">
                                <div class="table-actions table-actions--visitor">
                                    @if ($visitor->isCheckedIn())
                                        <form method="POST"
                                              action="{{ route('web.visitors.check-out', $visitor) }}"
                                              class="table-actions__form"
                                              data-confirm-title="Check out visitor?"
                                              data-confirm-message="Record check-out for {{ $visitor->visitor_name }} using the current time."
                                              data-confirm-ok="Checkout">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-primary btn-sm">Checkout</button>
                                        </form>
                                    @else
                                        <span class="table-actions__placeholder" aria-hidden="true"></span>
                                    @endif
                                    <a href="{{ route('web.visitors.show', $visitor) }}" class="btn btn-outline btn-sm">View</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <x-table.empty
                            :colspan="8"
                            title="No visitors have checked in"
                            message="Register visitors and log their entry to maintain biosecurity records."
                        >
                            <x-slot:action>
                                <a href="{{ route('web.visitors.create') }}" class="btn btn-primary btn-sm">
                                    <x-icon.plus />
                                    Register visitor
                                </a>
                            </x-slot:action>
                        </x-table.empty>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
