@extends('layouts.admin')

@section('title', 'Add Batch — Riamel')
@section('page_title', 'Add Poultry Batch')

@section('content')
<div class="page-header">
    <div>
        <h1>Add poultry batch</h1>
        <p class="page-subtitle">Register a new flock arrival. Flockman access follows the selected poultry house.</p>
    </div>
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

    <div class="form-stack-column">
        <x-form.section title="Population information">
            <x-form.field label="Bird count" name="bird_count" type="number" placeholder="e.g. 40000" :value="old('bird_count')" min="1" required help="Initial number of birds placed in the house." />
        </x-form.section>

        <x-form.section title="House flockmen" description="Assignments are managed on the Users page. Changing house assignments updates access for growing batches in that house.">
            <p class="help-text" style="margin-top:0;margin-bottom:0.75rem;">
                After you pick a house, only its assigned flockmen can record feed, medicine, mortality, and observations for this batch.
                <a href="{{ route('web.users.index') }}">Assign flockmen on Users</a>
            </p>
            <div id="house-flockmen-preview" class="muted">Select a poultry house to preview assigned flockmen.</div>
        </x-form.section>
    </div>

    <x-form.section title="Additional information">
        <x-form.field label="Remarks" name="remarks" type="textarea" placeholder="Operational notes for this batch" :value="old('remarks')" />
    </x-form.section>

    <div class="form-actions" style="border-top:none;padding-top:0;">
        <a href="{{ route('web.poultry-batches.index') }}" class="btn btn-outline">Cancel</a>
        <button type="submit" class="btn btn-primary">
            Save batch
        </button>
    </div>
</form>

@php
    $houseFlockmenMap = $houses->mapWithKeys(fn ($house) => [
        (string) $house->id => $house->flockmen->pluck('name')->values()->all(),
    ]);
@endphp
<script>
(() => {
    const houseSelect = document.querySelector('[name="poultry_house_id"]');
    const preview = document.getElementById('house-flockmen-preview');
    const houseFlockmen = @json($houseFlockmenMap);

    function renderPreview() {
        if (!houseSelect || !preview) return;
        const names = houseFlockmen[houseSelect.value] || [];
        if (!houseSelect.value) {
            preview.textContent = 'Select a poultry house to preview assigned flockmen.';
            preview.className = 'muted';
            return;
        }
        if (names.length === 0) {
            preview.textContent = 'No flockmen assigned to this house yet. Assign them on the Users page before field staff can record data.';
            preview.className = 'help-text';
            return;
        }
        preview.className = '';
        preview.textContent = 'Assigned flockmen: ' + names.join(', ');
    }

    houseSelect?.addEventListener('change', renderPreview);
    renderPreview();
})();
</script>
@endsection
