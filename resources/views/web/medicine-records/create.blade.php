@extends('layouts.admin')

@section('title', 'Record Medicine — Riamel')

@section('content')
<div class="page-shell">
    <x-page.header
        title="Record medicine"
        subtitle="Log what was administered after following the farm medication chart. Stock is deducted automatically."
    />

    <form method="POST" action="{{ route('web.medicine-records.store') }}" class="form-page form-stack" data-loading data-loading-label="Saving record…" data-guard-unsaved>
        @csrf

        <x-form.section title="Medicine record" class="form-section--full">
            <x-form.field label="Batch" name="poultry_batch_id" type="select" required>
                <option value="">Select batch</option>
                @foreach ($batches as $batch)
                    <option value="{{ $batch->id }}" @selected(old('poultry_batch_id', request('poultry_batch_id')) == $batch->id)>
                        {{ $batch->batch_code }} — Day {{ $batch->ageInDays() }} ({{ $batch->house?->name }})
                    </option>
                @endforeach
            </x-form.field>

            <x-form.field label="Medicine item" name="inventory_item_id" type="select" required help="Only medicine-category inventory items are listed.">
                <option value="">Select medicine</option>
                @foreach ($medicineItems as $item)
                    <option value="{{ $item->id }}" @selected(old('inventory_item_id') == $item->id)>
                        {{ $item->name }} ({{ number_format($item->current_stock, 2) }} {{ $item->unit }} available)
                    </option>
                @endforeach
            </x-form.field>

            <div class="form-row">
                <x-form.field label="Quantity used" name="quantity" type="number" step="0.01" min="0.01" placeholder="e.g. 250" :value="old('quantity')" required />
                <x-form.field label="Record date" name="record_date" type="date" :value="old('record_date', now()->toDateString())" required />
            </div>

            <x-form.field label="Dosage instruction" name="dosage" placeholder="e.g. 0.05 mL/L drinking water" :value="old('dosage')" required />
            <x-form.field label="Purpose / time slot" name="purpose" placeholder="e.g. AM slot — Clorox water" :value="old('purpose')" required />
            <x-form.field label="Remarks" name="remarks" type="textarea" placeholder="Optional notes" :value="old('remarks')" />
        </x-form.section>

        <div class="form-actions" style="border-top:none;padding-top:0;">
            <a href="{{ route('web.medicine-records.index') }}" class="btn btn-outline">Cancel</a>
            <button type="submit" class="btn btn-primary">Save medicine record</button>
        </div>
    </form>
</div>
@endsection
