@extends('layouts.admin')

@section('title', 'Add Batch — Riamel')
@section('page_title', 'Add Poultry Batch')

@section('content')
<div class="page-header">
    <div>
        <h1>Add poultry batch</h1>
        <p class="page-subtitle">Register a new flock arrival and assign flockmen.</p>
    </div>
    <a href="{{ route('web.poultry-batches.index') }}" class="btn btn-outline">Cancel</a>
</div>

<form method="POST" action="{{ route('web.poultry-batches.store') }}" class="form-page form-stack" data-loading data-loading-label="Saving batch…" data-guard-unsaved>
    @csrf

    <x-form.section title="Batch information" description="House, breed, and arrival details.">
        <div class="form-row">
            <x-form.field label="Poultry house" name="poultry_house_id" type="select" required>
                <option value="">Select house</option>
                @foreach ($houses as $house)
                    <option value="{{ $house->id }}" @selected(old('poultry_house_id') == $house->id)>
                        {{ $house->name }} (capacity {{ number_format($house->capacity) }})
                    </option>
                @endforeach
            </x-form.field>

            <x-form.field label="Breed" name="breed" placeholder="e.g. Cobb 500" :value="old('breed')" required />
        </div>

        <div class="form-row">
        <x-form.field label="Supplier (Vitarich)" name="supplier_company" placeholder="Vitarich" :value="old('supplier_company', 'Vitarich')" help="Company that supplies chicks to the farm." />
        <x-form.field label="Supplier notes" name="supplier" placeholder="Delivery reference or hatchery notes" :value="old('supplier')" />
            <x-form.field label="Arrival date" name="arrival_date" type="date" :value="old('arrival_date', now()->toDateString())" required />
        </div>

        <x-form.field label="Expected harvest date" name="expected_harvest_date" type="date" :value="old('expected_harvest_date')" help="Optional. Used for harvest-age alerts." />
    </x-form.section>

    <x-form.section title="Population information">
        <x-form.field label="Bird count" name="bird_count" type="number" placeholder="e.g. 40000" :value="old('bird_count')" min="1" required help="Initial number of birds placed in the house." />
    </x-form.section>

    <x-form.section title="Assignments">
        <p class="help-text" style="margin-top:0;margin-bottom:0.75rem;">Select flockmen responsible for daily operations on this batch.</p>
        @forelse ($flockmen as $flockman)
            <div class="form-check">
                <input type="checkbox" name="flockman_ids[]" value="{{ $flockman->id }}" id="fm{{ $flockman->id }}"
                    @checked(collect(old('flockman_ids', []))->contains($flockman->id))>
                <label for="fm{{ $flockman->id }}">{{ $flockman->name }}</label>
            </div>
        @empty
            <p class="muted">No active flockmen available.</p>
        @endforelse
    </x-form.section>

    <x-form.section title="Additional information">
        <x-form.field label="Remarks" name="remarks" type="textarea" placeholder="Operational notes for this batch" :value="old('remarks')" />
    </x-form.section>

    <div class="form-actions" style="border-top:none;padding-top:0;">
        <button type="submit" class="btn btn-primary">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 13l4 4L19 7"/></svg>
            Save batch
        </button>
        <a href="{{ route('web.poultry-batches.index') }}" class="btn btn-outline">Cancel</a>
    </div>
</form>
@endsection
