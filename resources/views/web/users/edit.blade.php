@extends('layouts.admin')

@section('title', 'Edit User — Riamel')

@section('content')
<div class="page-header">
    <h1>Edit user</h1>
    <a href="{{ route('web.users.index') }}" class="btn btn-outline">Back</a>
</div>

<div class="form-page">
    @if ($user->isManager())
        <div class="alert alert-info" role="status" style="margin-bottom:1.25rem;">
            This is a farm manager account. Manager accounts cannot be deactivated or removed — the system must always retain at least one active manager.
        </div>
    @endif

    <div class="card">
    <form method="POST" action="{{ route('web.users.update', $user) }}">
        @csrf
        @method('PUT')
        <div class="form-row">
            <div>
                <label for="name">Name</label>
                <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required>
            </div>
            <div>
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required>
            </div>
        </div>
        <div class="form-row">
            <div>
                <label for="phone">Phone</label>
                <input id="phone" type="text" name="phone" value="{{ old('phone', $user->phone) }}">
            </div>
            <div>
                <label for="role">Role</label>
                <select id="role" name="role" required>
                    @foreach ($roles as $role)
                        <option value="{{ $role->value }}" @selected(old('role', $user->role->value) === $role->value)>{{ $role->label() }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="form-row">
            <div>
                <label for="password">New password (optional)</label>
                <input id="password" type="password" name="password">
            </div>
            <div>
                <label for="password_confirmation">Confirm password</label>
                <input id="password_confirmation" type="password" name="password_confirmation">
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save changes</button>
        </div>
    </form>
    </div>
</div>
@endsection
