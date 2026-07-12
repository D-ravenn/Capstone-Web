@extends('layouts.admin')



@section('title', 'Record Revenue — Riamel')



@section('content')

<div class="page-header">

    <div>

        <h1>Record revenue</h1>

        <p class="page-subtitle">Vitarich harvest revenue or chicken manure sales to external buyers — not full accounting.</p>

    </div>

    <a href="{{ route('web.finance.index') }}" class="btn btn-outline">Back</a>

</div>



<p class="vitarich-banner">

    <strong>Vitarich harvest revenue</strong> is recorded when birds are sold back to the integrator (weight-based).

    <strong>Chicken manure revenue</strong> is sold to external buyers and must never be linked to Vitarich.

</p>



<form method="POST" action="{{ route('web.finance.store-revenue') }}" class="form-page form-stack" data-loading data-guard-unsaved id="revenue-form">

    @csrf

    <x-form.section title="Revenue details">

        <div class="form-row">

            <x-form.field label="Revenue source" name="category" type="select" required>

                @foreach ($categories as $category)

                    <option value="{{ $category->value }}" @selected(old('category', 'vitarich_sales') === $category->value)>{{ $category->label() }}</option>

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

            <x-form.field label="Total payment (₱)" name="amount" type="number" step="0.01" min="0.01" :value="old('amount')" required />

        </div>

        <div class="form-row" id="manure-fields" hidden>

            <x-form.field label="Buyer name" name="buyer_name" type="text" placeholder="External manure buyer" :value="old('buyer_name')" />

            <x-form.field label="Quantity sold" name="quantity" type="number" step="0.01" min="0" :value="old('quantity')" />

        </div>

        <div class="form-row" id="manure-pricing" hidden>

            <x-form.field label="Unit price (₱)" name="unit_price" type="number" step="0.01" min="0" :value="old('unit_price')" />

            <x-form.field label="Total amount (₱)" name="amount_manure" type="number" step="0.01" min="0.01" :value="old('amount')" />

        </div>

        <x-form.field label="Notes" name="description" type="textarea" placeholder="Harvest delivery details, average weight, total kilograms, delivery notes…" :value="old('description')" />

    </x-form.section>

    <div class="form-actions-bar">

        <button type="submit" class="btn btn-primary">Save revenue</button>

        <a href="{{ route('web.finance.index') }}" class="btn btn-outline">Cancel</a>

    </div>

</form>

@endsection



@push('scripts')

<script>

document.addEventListener('DOMContentLoaded', function () {

    const category = document.querySelector('[name="category"]');

    const vitarichFields = document.getElementById('vitarich-fields');

    const manureFields = document.getElementById('manure-fields');

    const manurePricing = document.getElementById('manure-pricing');

    const amountInput = document.querySelector('[name="amount"]');

    const amountManure = document.querySelector('[name="amount_manure"]');



    const syncFields = () => {

        const isManure = category.value === 'manure_sales';

        vitarichFields.hidden = isManure;

        manureFields.hidden = !isManure;

        manurePricing.hidden = !isManure;

        if (isManure && amountManure) {

            amountInput.removeAttribute('name');

            amountManure.setAttribute('name', 'amount');

            amountInput.required = false;

            amountManure.required = true;

        } else if (amountInput) {

            amountManure?.removeAttribute('name');

            amountInput.setAttribute('name', 'amount');

            amountInput.required = true;

            amountManure && (amountManure.required = false);

        }

    };



    category?.addEventListener('change', syncFields);

    syncFields();

});

</script>

@endpush

