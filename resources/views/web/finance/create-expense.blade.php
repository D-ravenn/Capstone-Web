@extends('layouts.admin')

@section('title', 'Record Expense — Riamel')

@section('content')
<x-page.header title="Record expense">
    <x-slot:actions>
        <a href="{{ route($cancelRoute ?? 'web.finance.index') }}" class="btn btn-outline">Cancel</a>
        <button type="submit" form="expense-create-form" class="btn btn-primary">Save expense</button>
    </x-slot:actions>
</x-page.header>

<form id="expense-create-form" method="POST" action="{{ route('web.finance.store-expense') }}" class="form-page form-stack" data-loading data-guard-unsaved>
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
</form>
@endsection
