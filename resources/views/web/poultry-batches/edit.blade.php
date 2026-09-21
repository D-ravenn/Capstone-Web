@extends('layouts.admin')

@section('title', 'Edit '.$batch->batch_code.' — Riamel')

@section('content')
<x-page.header :title="'Edit '.$batch->batch_code">
    <x-slot:actions>
        <a href="{{ route('web.poultry-batches.show', $batch) }}" class="btn btn-outline">Cancel</a>
        <button type="submit" form="batch-edit-form" class="btn btn-primary">Save changes</button>
    </x-slot:actions>
</x-page.header>

<div class="form-page form-stack">
<div class="card">
    <form id="batch-edit-form" method="POST" action="{{ route('web.poultry-batches.update', $batch) }}" data-guard-unsaved data-loading data-loading-label="Saving changes…">
        @csrf
        @method('PUT')
        <div class="form-row">
            <div>
                <label for="poultry_house_id">Poultry house</label>
                <select id="poultry_house_id" name="poultry_house_id" required>
                    @foreach ($houses as $house)
                        <option value="{{ $house->id }}" @selected(old('poultry_house_id', $batch->poultry_house_id) == $house->id)>{{ $house->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="breed">Breed</label>
                <input id="breed" type="text" name="breed" value="{{ old('breed', $batch->breed) }}" required>
            </div>
        </div>
        <div class="form-row">
            <div>
                <label for="supplier">Supplier</label>
                <input id="supplier" type="text" name="supplier" value="{{ old('supplier', $batch->supplier) }}">
            </div>
            <div>
                <label for="bird_count">Bird count</label>
                <input id="bird_count" type="number" name="bird_count" value="{{ old('bird_count', $batch->bird_count) }}" min="1" required>
            </div>
        </div>
        <div class="form-row">
            <div>
                <label for="arrival_date">Arrival date</label>
                <input id="arrival_date" type="date" name="arrival_date" value="{{ old('arrival_date', $batch->arrival_date?->format('Y-m-d')) }}" required>
            </div>
            <div>
                <label for="expected_harvest_date">Expected harvest</label>
                <input id="expected_harvest_date" type="date" name="expected_harvest_date" value="{{ old('expected_harvest_date', $batch->expected_harvest_date?->format('Y-m-d')) }}">
            </div>
        </div>
        <label>House flockmen</label>
        @php
            $houseFlockmen = $batch->poultryHouse?->flockmen ?? collect();
        @endphp
        @if ($houseFlockmen->isEmpty())
            <p class="muted">No flockmen assigned to this house.
                <a href="{{ route('web.users.index') }}">Assign flockmen on the Users page</a>
            </p>
        @else
            <p class="help-text" style="margin-top:0;">Access is set when creating or editing a flockman account. <a href="{{ route('web.users.index') }}">Manage users</a></p>
            <ul style="margin:0.5rem 0 1rem;padding-left:1.25rem;">
                @foreach ($houseFlockmen as $flockman)
                    <li>{{ $flockman->name }}</li>
                @endforeach
            </ul>
        @endif
        <label for="remarks">Remarks</label>
        <textarea id="remarks" name="remarks">{{ old('remarks', $batch->remarks) }}</textarea>
    </form>
</div>
</div>
@endsection
