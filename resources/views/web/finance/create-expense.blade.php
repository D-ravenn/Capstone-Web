@extends('layouts.admin')

@section('title', 'Record Expense — Riamel')

@section('content')
<div class="page-header">
    <div>
        <h1>Record expense</h1>
        <p class="page-subtitle">Operational costs for feed, medicine, labor, and more.</p>
    </div>
    <a href="{{ route('web.finance.index') }}" class="btn btn-outline">Back</a>
</div>

<form method="POST" action="{{ route('web.finance.store-expense') }}" class="form-page form-stack" data-loading data-guard-unsaved>
    @csrf
    <x-form.section title="Expense details">
        <div class="form-row">
            <x-form.field label="Expense category" name="category" type="select" required>
                @foreach ($categories as $category)
                    <option value="{{ $category->value }}" @selected(old('category') === $category->value)>{{ $category->label() }}</option>
                @endforeach
            </x-form.field>
            <x-form.field label="Amount (₱)" name="amount" type="number" step="0.01" min="0.01" :value="old('amount')" required />
        </div>
        <x-form.field label="Transaction date" name="transaction_date" type="date" :value="old('transaction_date', now()->toDateString())" required />
        <x-form.field label="Description" name="description" type="textarea" placeholder="Supplier, invoice reference, notes…" :value="old('description')" />
    </x-form.section>
    <div class="form-actions-bar">
        <button type="submit" class="btn btn-primary">Save expense</button>
        <a href="{{ route('web.finance.index') }}" class="btn btn-outline">Cancel</a>
    </div>
</form>
@endsection
