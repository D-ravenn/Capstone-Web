@extends('layouts.admin')

@section('title', 'Edit '.$item->name.' — Inventory')

@section('content')
<x-page.header :title="'Edit '.$item->name">
    <x-slot:actions>
        <a href="{{ route('web.inventory.show', $item) }}" class="btn btn-outline">Cancel</a>
        <button type="submit" form="inventory-edit-form" class="btn btn-primary">Save changes</button>
    </x-slot:actions>
</x-page.header>

<div class="form-page">
<div class="card">
    <form id="inventory-edit-form" method="POST" action="{{ route('web.inventory.update', $item) }}" data-guard-unsaved data-loading data-loading-label="Saving changes…">
        @csrf
        @method('PUT')
        <label for="name">Name</label>
        <input id="name" type="text" name="name" value="{{ old('name', $item->name) }}" required>

        <div class="form-row">
            <div>
                <label for="category">Category</label>
                <select id="category" name="category" required>
                    @foreach ($categories as $category)
                        <option value="{{ $category->value }}" @selected(old('category', $item->category->value) === $category->value)>{{ ucfirst($category->value) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="unit">Unit</label>
                <input id="unit" type="text" name="unit" value="{{ old('unit', $item->unit) }}" required>
            </div>
        </div>
        <div class="form-row">
            <div>
                <label for="reorder_level">Reorder level</label>
                <input id="reorder_level" type="number" step="0.01" min="0" name="reorder_level" value="{{ old('reorder_level', $item->reorder_level) }}" required>
            </div>
            <div>
                <label for="critical_level">Critical level (optional)</label>
                <input id="critical_level" type="number" step="0.01" min="0" name="critical_level" value="{{ old('critical_level', $item->critical_level) }}">
            </div>
        </div>
        <label for="expires_at">Expiry date (optional)</label>
        <input id="expires_at" type="date" name="expires_at" value="{{ old('expires_at', $item->expires_at?->toDateString()) }}">

        <label for="description">Description</label>
        <textarea id="description" name="description">{{ old('description', $item->description) }}</textarea>

        <p class="muted">Stock is changed only through stock-in / stock-out to keep the audit trail.</p>
    </form>
</div>
</div>
@endsection
