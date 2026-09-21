@extends('layouts.admin')

@section('title', 'Record Revenue — Riamel')

@section('content')
<x-page.header title="Record revenue">
    <x-slot:actions>
        <a href="{{ route($cancelRoute ?? 'web.finance.index') }}" class="btn btn-outline">Cancel</a>
        <button type="submit" form="revenue-form" class="btn btn-primary">Save revenue</button>
    </x-slot:actions>
</x-page.header>

<p class="vitarich-banner">
    @if (auth()->user()->canRecordVitarichSettlement())
        <strong>Vitarich harvest revenue</strong> is recorded manually when settlement payment is confirmed.
    @endif
    <strong>Chicken manure</strong> defaults to ₱{{ number_format($manureDefaultUnitPrice ?? 80, 2) }} per sack.
    <strong>Used feed sacks (sako)</strong> are recorded separately with the actual selling price.
</p>

<form method="POST" action="{{ route('web.finance.store-revenue') }}" class="form-page form-stack" data-loading data-guard-unsaved id="revenue-form">
    @csrf
    <x-form.section title="Revenue details">
        <div class="form-row">
            <x-form.field label="Revenue source" name="category" type="select" required>
                @foreach ($categories as $category)
                    <option value="{{ $category->value }}" @selected(old('category', auth()->user()->canRecordVitarichSettlement() ? 'vitarich_sales' : 'manure_sales') === $category->value)>{{ $category->label() }}</option>
                @endforeach
            </x-form.field>
            <x-form.field label="Transaction date" name="transaction_date" type="date" :value="old('transaction_date', now()->toDateString())" required />
        </div>
        <div class="form-row" id="vitarich-fields">
            <x-form.field label="Related batch" name="poultry_batch_id" type="select">
                <option value="">Select batch</option>
                @foreach ($batches as $batch)
                    <option value="{{ $batch->id }}" @selected(old('poultry_batch_id') == $batch->id)>{{ $batch->batch_code }}</option>
                @endforeach
            </x-form.field>
            <x-form.field label="Settlement amount (₱)" name="amount" type="number" step="0.01" min="0.01" :value="old('amount')" required />
        </div>
        <div class="form-row" id="manure-fields" hidden>
            <x-form.field label="Buyer name" name="buyer_name" type="text" placeholder="External manure buyer" :value="old('buyer_name')" />
            <x-form.field label="Sacks sold" name="quantity" type="number" step="0.01" min="0" :value="old('quantity')" />
        </div>
        <div class="form-row" id="manure-pricing" hidden>
            <x-form.field label="Unit price per sack (₱)" name="unit_price" type="number" step="0.01" min="0" :value="old('unit_price', $manureDefaultUnitPrice ?? 80)" />
            <x-form.field label="Total amount (₱)" name="amount_manure" type="number" step="0.01" min="0.01" :value="old('amount')" />
        </div>
        <div class="form-row" id="sako-fields" hidden>
            <x-form.field label="Buyer name" name="buyer_name_sako" type="text" placeholder="Sack buyer" :value="old('buyer_name')" />
            <x-form.field label="Sacks sold" name="quantity_sako" type="number" step="0.01" min="0" :value="old('quantity')" />
        </div>
        <div class="form-row" id="sako-pricing" hidden>
            <x-form.field label="Unit price per sack (₱)" name="unit_price_sako" type="number" step="0.01" min="0" :value="old('unit_price')" />
            <x-form.field label="Total amount (₱)" name="amount_sako" type="number" step="0.01" min="0.01" :value="old('amount')" />
        </div>
        <x-form.field label="Notes" name="description" type="textarea" placeholder="Delivery details, buyer reference, sack count…" :value="old('description')" />
    </x-form.section>
</form>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const category = document.querySelector('[name="category"]');
    const vitarichFields = document.getElementById('vitarich-fields');
    const manureFields = document.getElementById('manure-fields');
    const manurePricing = document.getElementById('manure-pricing');
    const sakoFields = document.getElementById('sako-fields');
    const sakoPricing = document.getElementById('sako-pricing');
    const amountInput = document.querySelector('#vitarich-fields [name="amount"]');

    const syncFields = () => {
        const value = category.value;
        const isManure = value === 'manure_sales';
        const isSako = value === 'sack_sales';

        vitarichFields.hidden = isManure || isSako;
        manureFields.hidden = !isManure;
        manurePricing.hidden = !isManure;
        sakoFields.hidden = !isSako;
        sakoPricing.hidden = !isSako;

        document.querySelectorAll('[name="amount"]').forEach((el) => {
            el.removeAttribute('name');
            el.required = false;
        });

        if (isManure) {
            document.querySelector('[name="amount_manure"]')?.setAttribute('name', 'amount');
            document.querySelector('[name="amount_manure"]').required = true;
            document.querySelector('#manure-fields [name="buyer_name"]')?.setAttribute('name', 'buyer_name');
            document.querySelector('#manure-pricing [name="unit_price"]')?.setAttribute('name', 'unit_price');
            document.querySelector('#manure-fields [name="quantity"]')?.setAttribute('name', 'quantity');
        } else if (isSako) {
            document.querySelector('[name="amount_sako"]')?.setAttribute('name', 'amount');
            document.querySelector('[name="amount_sako"]').required = true;
            document.querySelector('#sako-fields [name="buyer_name_sako"]')?.setAttribute('name', 'buyer_name');
            document.querySelector('#sako-pricing [name="unit_price_sako"]')?.setAttribute('name', 'unit_price');
            document.querySelector('#sako-fields [name="quantity_sako"]')?.setAttribute('name', 'quantity');
        } else if (amountInput) {
            amountInput.setAttribute('name', 'amount');
            amountInput.required = true;
        }
    };

    category?.addEventListener('change', syncFields);
    syncFields();
});
</script>
@endpush
