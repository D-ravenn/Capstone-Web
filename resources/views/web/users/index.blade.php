@extends('layouts.admin')

@section('title', 'Users — Riamel')

@section('content')
<div class="page-shell">
    <x-page.header
        title="Users"
        subtitle="Manage farm manager, secretary, and flockman accounts and approvals."
    >
        <x-slot:actions>
            <a href="{{ route('web.users.create') }}" class="btn btn-primary">
                <x-icon.plus />
                Register user
            </a>
        </x-slot:actions>
    </x-page.header>

@if ($pendingApprovals->isNotEmpty())
    <div class="card">
        <div class="card-header">
            <h2>Pending approvals</h2>
        </div>
        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Requested by</th>
                        <th>Role</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($pendingApprovals as $approval)
                        <tr>
                            <td>{{ $approval->subjectUser?->name }} ({{ $approval->subjectUser?->email }})</td>
                            <td>{{ $approval->requester?->name }}</td>
                            <td>{{ $approval->subjectUser?->role->label() }}</td>
                            <td style="white-space:nowrap;">
                                <form method="POST" action="{{ route('web.approvals.approve', $approval) }}" style="display:inline;"
                                      data-confirm-title="Approve registration?"
                                      data-confirm-message="Activate this user account and grant access?"
                                      data-confirm-ok="Approve"
                                      data-loading data-loading-label="Approving…">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-success btn-sm">Approve</button>
                                </form>
                                <form method="POST" action="{{ route('web.approvals.reject', $approval) }}" style="display:inline;"
                                      data-confirm-title="Reject registration?"
                                      data-confirm-message="The account will remain inactive."
                                      data-confirm-ok="Reject"
                                      data-confirm-danger>
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-danger btn-sm">Reject</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

<div class="card">
    <form method="GET" class="filters">
        <div class="field">
            <label>Search</label>
            <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Name or email">
        </div>
        <div class="field">
            <label>Role</label>
            <select name="role">
                <option value="">All</option>
                @foreach ($roles as $role)
                    <option value="{{ $role->value }}" @selected(($filters['role'] ?? '') === $role->value)>{{ $role->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label>Status</label>
            <select name="status">
                <option value="">All</option>
                <option value="active" @selected(($filters['status'] ?? '') === 'active')>Active</option>
                <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inactive</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Filter</button>
    </form>

    <div class="table-wrap">
    <table class="data">
        <thead>
            <tr>
                <x-table.row-number-header />
                <th>Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Phone</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($users as $user)
                <tr>
                    <x-table.row-number :paginator="$users" :loop="$loop" />
                    <td>{{ $user->name }}</td>
                    <td>{{ $user->email }}</td>
                    <td><span class="badge badge-info">{{ $user->role->label() }}</span></td>
                    <td>{{ $user->phone ?? '—' }}</td>
                    <td>
                        @if ($user->is_active)
                            <span class="badge badge-success">Active</span>
                        @else
                            <span class="badge badge-muted">Inactive</span>
                        @endif
                    </td>
                            <td>
                                <div class="table-actions">
                                    @if (auth()->user()->isManager())
                                        <a href="{{ route('web.users.edit', $user) }}" class="btn btn-outline btn-sm">Edit</a>
                                        @if ($user->is_active && ! $user->isManager())
                                            <form method="POST" action="{{ route('web.users.deactivate', $user) }}" style="display:inline;"
                                                  data-confirm-title="Deactivate user?"
                                                  data-confirm-message="This user will lose access immediately. This action cannot be undone."
                                                  data-confirm-ok="Deactivate"
                                                  data-confirm-danger>
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-danger btn-sm">Deactivate</button>
                                            </form>
                                        @elseif ($user->is_active && $user->isManager())
                                            <span class="muted" title="Manager accounts cannot be deactivated">Protected</span>
                                        @else
                                            <form method="POST" action="{{ route('web.users.reactivate', $user) }}" style="display:inline;"
                                                  data-confirm-title="Reactivate user?"
                                                  data-confirm-message="Restore access for this user account?"
                                                  data-confirm-ok="Reactivate">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-primary btn-sm">Reactivate</button>
                                            </form>
                                        @endif
                                    @else
                                        <span class="muted">View only</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <x-table.empty
                            :colspan="7"
                            title="No users found"
                            message="Register farm personnel to grant access to the management system."
                        >
                            <x-slot:action>
                                <a href="{{ route('web.users.create') }}" class="btn btn-primary btn-sm">
                                    <x-icon.plus />
                                    Register user
                                </a>
                            </x-slot:action>
                        </x-table.empty>
            @endforelse
        </tbody>
    </table>
    </div>
    @if ($users->hasPages())
        <div class="pagination-wrap">{{ $users->links() }}</div>
    @endif
</div>
</div>
@endsection
