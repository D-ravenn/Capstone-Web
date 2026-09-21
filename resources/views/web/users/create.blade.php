@extends('layouts.admin')

@section('title', 'Register User — Riamel')
@section('page_title', 'Register User')

@section('content')
<x-page.header title="Register user">
    <x-slot:actions>
        <a href="{{ route('web.users.index') }}" class="btn btn-outline">Cancel</a>
        <button type="submit" form="user-create-form" class="btn btn-primary">Create user</button>
    </x-slot:actions>
</x-page.header>

<div class="form-page">
<div class="card">
    <form id="user-create-form" method="POST" action="{{ route('web.users.store') }}" data-guard-unsaved data-loading data-loading-label="Creating user…">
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

        <div class="form-group" id="house-assignment-field" hidden>
            <span class="field-label" id="house-assignment-label">Assigned poultry house</span>
            <div class="house-radio-list" role="radiogroup" aria-labelledby="house-assignment-label">
                @forelse ($houses as $house)
                    <label class="form-check house-radio-option" for="house-{{ $house->id }}">
                        <input type="radio"
                               name="poultry_house_id"
                               id="house-{{ $house->id }}"
                               value="{{ $house->id }}"
                               @checked((string) old('poultry_house_id') === (string) $house->id)>
                        <span>{{ $house->name }}</span>
                    </label>
                @empty
                    <p class="help-text">No active poultry houses yet. Create a house first, then assign this flockman.</p>
                @endforelse
            </div>
            <span class="help-text">Required for flockmen. Choose the house this worker can record data for.</span>
            <span class="field-error">@error('poultry_house_id') {{ $message }} @enderror</span>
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
    </form>
</div>
</div>

<script>
(() => {
    const role = document.getElementById('role');
    const field = document.getElementById('house-assignment-field');
    const radios = () => Array.from(document.querySelectorAll('input[name="poultry_house_id"]'));

    function syncHouseField() {
        const isFlockman = role?.value === 'flockman';
        if (field) field.hidden = !isFlockman;
        radios().forEach((radio) => {
            radio.disabled = !isFlockman;
            radio.required = isFlockman;
            if (!isFlockman) radio.checked = false;
        });
    }

    role?.addEventListener('change', syncHouseField);
    syncHouseField();
})();
</script>
@endsection
