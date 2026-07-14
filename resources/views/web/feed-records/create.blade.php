@extends('layouts.admin')

@section('title', 'Record Feed — Riamel')
@section('page_title', 'Record Feed')

@section('content')
<div class="page-header">
    <div>
        <h1>Record feed consumption</h1>
        <p class="page-subtitle">Fast daily feed entry — stock is deducted automatically.</p>
    </div>
</div>

<form method="POST" action="{{ route('web.feed-records.store') }}" class="form-page form-stack" data-loading data-loading-label="Saving record…" data-guard-unsaved>
    @csrf

    <x-form.section title="Feed record" class="form-section--full">
        <div class="form-row">
            <x-form.field label="Batch" name="poultry_batch_id" type="select" required>
                <option value="">Select batch</option>
                @foreach ($batches as $batch)
                    <option value="{{ $batch->id }}" @selected(old('poultry_batch_id', request('poultry_batch_id')) == $batch->id)>
                        {{ $batch->batch_code }} — {{ $batch->house?->name }}
                    </option>
                @endforeach
            </x-form.field>

            <x-form.field label="Feed item" name="inventory_item_id" type="select" required help="Only feed-category inventory items are listed.">
                <option value="">Select feed</option>
                @foreach ($feedItems as $item)
                    <option value="{{ $item->id }}" @selected(old('inventory_item_id') == $item->id)>
                        {{ $item->name }} ({{ number_format($item->current_stock, 2) }} {{ $item->unit }} available)
                    </option>
                @endforeach
            </x-form.field>
        </div>

        <div class="form-row">
            <x-form.field label="Quantity" name="quantity" type="number" step="0.01" min="0.01" placeholder="e.g. 25" :value="old('quantity')" required />
            <x-form.field label="Record date" name="record_date" type="date" :value="old('record_date', now()->toDateString())" required />
        </div>

        <x-form.field label="Remarks" name="remarks" type="textarea" placeholder="Optional notes" :value="old('remarks')" />
    </x-form.section>

    <div class="form-actions" style="border-top:none;padding-top:0;">
        <button type="submit" class="btn btn-primary">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 13l4 4L19 7"/></svg>
            Save feed record
        </button>
        <a href="{{ route('web.feed-records.index') }}" class="btn btn-danger">Cancel</a>
    </div>
</form>
@endsection
