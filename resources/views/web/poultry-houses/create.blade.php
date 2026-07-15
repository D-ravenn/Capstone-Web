@extends('layouts.admin')

@section('title', 'Add Poultry House — Riamel')
@section('page_title', 'Add Poultry House')

@section('content')
<div class="page-header">
    <div>
        <h1>Add poultry house</h1>
        <p class="page-subtitle">Register a poultry house for flock placements and capacity tracking.</p>
    </div>
</div>

<form method="POST" action="{{ route('web.poultry-houses.store') }}" enctype="multipart/form-data"
      class="form-page form-stack" data-loading data-loading-label="Creating house…" data-guard-unsaved>
    @csrf

    <x-form.section title="House information">
        <div class="form-row">
            <x-form.field label="House name" name="name" placeholder="e.g. House A" :value="old('name')" required />
            <x-form.field label="Capacity" name="capacity" type="number" min="1" placeholder="e.g. 10000" :value="old('capacity')" required />
        </div>
        <x-form.field label="Operational status" name="status" type="select" required>
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected(old('status', 'active') === $status->value)>{{ ucfirst($status->value) }}</option>
            @endforeach
        </x-form.field>
    </x-form.section>

    <x-form.section title="House photo" description="Optional. Shown on the poultry house cards.">
        <div class="form-group">
            <label for="image" class="field-label">Upload image</label>
            <input id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp" class="form-control">
            <span class="help-text">JPEG, PNG, or WebP. Max 5 MB.</span>
        </div>
    </x-form.section>

    <x-form.section title="Additional information">
        <x-form.field label="Description" name="description" type="textarea" placeholder="Location, layout, or operational notes" :value="old('description')" />
    </x-form.section>

    <div class="form-actions-bar">
        <a href="{{ route('web.poultry-houses.index') }}" class="btn btn-outline">Cancel</a>
        <button type="submit" class="btn btn-primary">
            Create house
        </button>
    </div>
</form>
@endsection
