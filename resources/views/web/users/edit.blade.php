@extends('layouts.admin')

@section('title', 'Edit '.$user->name.' — Riamel')

@section('content')
<x-page.header :title="'Edit '.$user->name">
    <x-slot:actions>
        <a href="{{ route('web.users.index') }}" class="btn btn-outline">Cancel</a>
        <button type="submit" form="user-edit-form" class="btn btn-primary">Save changes</button>
    </x-slot:actions>
</x-page.header>

<div class="form-page">
    @if ($user->isManager())
        <div class="alert alert-info" role="status" style="margin-bottom:1.25rem;">
            This is a farm manager account. Manager accounts cannot be deactivated or removed — the system must always retain at least one active manager.
        </div>
    @endif

    <div class="card">
    <form id="user-edit-form" method="POST" action="{{ route('web.users.update', $user) }}" data-guard-unsaved data-loading data-loading-label="Saving changes…">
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
        <div id="house-assignment-field" @if(old('role', $user->role->value) !== 'flockman') hidden @endif>
            <span class="field-label" id="house-assignment-label">Assigned poultry house</span>
            @php
                $selectedHouseId = old(
                    'poultry_house_id',
                    $user->assignedHouses->first()?->id
                );
            @endphp
            <div class="house-radio-list" role="radiogroup" aria-labelledby="house-assignment-label">
                @forelse ($houses as $house)
                    <label class="form-check house-radio-option" for="house-{{ $house->id }}">
                        <input type="radio"
                               name="poultry_house_id"
                               id="house-{{ $house->id }}"
                               value="{{ $house->id }}"
                               @checked((string) $selectedHouseId === (string) $house->id)
                               @disabled(old('role', $user->role->value) !== 'flockman')>
                        <span>{{ $house->name }}</span>
                    </label>
                @empty
                    <p class="help-text">No active poultry houses yet. Create a house first, then assign this flockman.</p>
                @endforelse
            </div>
            <p class="help-text">Required for flockmen. Choose the house this worker can record data for.</p>
            @error('poultry_house_id')
                <p class="field-error">{{ $message }}</p>
            @enderror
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
