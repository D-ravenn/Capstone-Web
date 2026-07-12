@extends('layouts.admin')

@section('title', 'Register User — Riamel')
@section('page_title', 'Register User')

@section('content')
<div class="page-header">
    <h1>Register user</h1>
    <a href="{{ route('web.users.index') }}" class="btn btn-outline" data-ignore-unsaved>Cancel</a>
</div>

<div class="form-page">
<div class="card">
    <form method="POST" action="{{ route('web.users.store') }}" data-guard-unsaved data-loading data-loading-label="Creating user…">
        @csrf
        <div class="form-row">
            <x-form.field label="Name" name="name" placeholder="Full name" :value="old('name')" required />
            <x-form.field label="Email" name="email" type="email" placeholder="user@riamelfarm.com" :value="old('email')" required />
        </div>
        <div class="form-row">
            <x-form.field label="Phone" name="phone" placeholder="Optional" :value="old('phone')" />
            <div class="form-group">
                <label for="role" class="field-label">Role</label>
                <select id="role" name="role" class="form-control" required>
                    @foreach ($roles as $role)
                        @if (auth()->user()->isSecretary() && $role->value === 'manager')
                            @continue
                        @endif
                        <option value="{{ $role->value }}" @selected(old('role') === $role->value)>{{ $role->label() }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group password-field-wrap">
                <label for="password" class="field-label">Password</label>
                <input id="password" type="password" name="password" class="form-control" data-password-strength="user-password" placeholder="Min 8 chars, mixed case, number, symbol" required autocomplete="new-password">
                <button type="button" class="password-toggle" data-toggle-password="password">Show</button>
                <span class="password-meter" data-password-meter="user-password"></span>
                <span class="help-text">Must include uppercase, lowercase, number, and special character.</span>
                <span class="field-error">@error('password') {{ $message }} @enderror</span>
            </div>
            <x-form.field label="Confirm password" name="password_confirmation" type="password" placeholder="Re-enter password" required autocomplete="new-password" />
        </div>
        @unless (auth()->user()->isManager())
            <p class="muted">Secretary-created accounts stay inactive until the farm manager approves them.</p>
        @endunless
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Create user</button>
        </div>
    </form>
</div>
</div>
@endsection
