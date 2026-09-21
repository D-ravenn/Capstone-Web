@extends('layouts.admin')

@section('title', 'Add Inventory Item — Riamel')

@section('content')
<x-page.header title="Add inventory item">
    <x-slot:actions>
        <a href="{{ route('web.inventory.index') }}" class="btn btn-outline">Cancel</a>
        <button type="submit" form="inventory-create-form" class="btn btn-primary">Create item</button>
    </x-slot:actions>
</x-page.header>

<div class="form-page">
<div class="card">
    <form id="inventory-create-form" method="POST" action="{{ route('web.inventory.store') }}" data-guard-unsaved data-loading data-loading-label="Creating item…">
        @csrf
        <label for="name">Name</label>
        <input id="name" type="text" name="name" value="{{ old('name') }}" required>

        <div class="form-row">
            <div>
                <label for="category">Category</label>
                <select id="category" name="category" required>
                    @foreach ($categories as $category)
                        <option value="{{ $category->value }}" @selected(old('category') === $category->value)>{{ ucfirst($category->value) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="unit">Unit</label>
                <input id="unit" type="text" name="unit" value="{{ old('unit', 'kg') }}" required>
            </div>
        </div>
        <div class="form-row">
            <div>
                <label for="reorder_level">Reorder level</label>
                <input id="reorder_level" type="number" step="0.01" min="0" name="reorder_level" value="{{ old('reorder_level', 0) }}" required>
            </div>
            <div>
                <label for="critical_level">Critical level (optional)</label>
                <input id="critical_level" type="number" step="0.01" min="0" name="critical_level" value="{{ old('critical_level') }}">
            </div>
        </div>
        <div class="form-row">
            <div>
                <label for="initial_stock">Opening stock (optional)</label>
                <input id="initial_stock" type="number" step="0.01" min="0" name="initial_stock" value="{{ old('initial_stock') }}">
            </div>
            <div>
                <label for="expires_at">Expiry date (optional)</label>
                <input id="expires_at" type="date" name="expires_at" value="{{ old('expires_at') }}">
            </div>
        </div>
        <label for="description">Description</label>
        <textarea id="description" name="description">{{ old('description') }}</textarea>
    </form>
</div>
</div>
@endsection
