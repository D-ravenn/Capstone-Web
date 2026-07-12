@extends('layouts.admin')



@section('title', 'Edit Poultry House — Riamel')

@section('page_title', 'Edit Poultry House')



@section('content')

<div class="page-header">

    <div>

        <h1>Edit poultry house</h1>

        <p class="page-subtitle">{{ $house->name }}</p>

    </div>

    <a href="{{ route('web.poultry-houses.index') }}" class="btn btn-outline">Back</a>

</div>



<form method="POST" action="{{ route('web.poultry-houses.update', $house) }}" enctype="multipart/form-data"

      class="form-page form-stack" data-loading data-loading-label="Saving changes…" data-guard-unsaved>

    @csrf

    @method('PUT')



    <x-form.section title="House information">

        <div class="form-row">

            <x-form.field label="House name" name="name" :value="old('name', $house->name)" required />

            <x-form.field label="Capacity" name="capacity" type="number" min="1" :value="old('capacity', $house->capacity)" required />

        </div>

        <x-form.field label="Operational status" name="status" type="select" required>

            @foreach ($statuses as $status)

                <option value="{{ $status->value }}" @selected(old('status', $house->status->value) === $status->value)>{{ ucfirst($status->value) }}</option>

            @endforeach

        </x-form.field>

    </x-form.section>



    <x-form.section title="House photo">

        <div class="form-group">

            <label class="field-label">Current photo</label>

            <img src="{{ $house->imageUrl() }}" alt="{{ $house->name }}" style="width:100%;max-width:320px;height:160px;object-fit:cover;border-radius:12px;border:1px solid var(--border,#dfe6df);">

        </div>

        <div class="form-group" style="margin-top:1rem;">

            <label for="image" class="field-label">Replace image (optional)</label>

            <input id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp" class="form-control">

            <span class="help-text">Upload a new photo to replace the current one.</span>

        </div>

    </x-form.section>



    <x-form.section title="Additional information">

        <x-form.field label="Description" name="description" type="textarea" :value="old('description', $house->description)" />

    </x-form.section>



    <div class="form-actions-bar">

        <button type="submit" class="btn btn-primary">

            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 13l4 4L19 7"/></svg>

            Save changes

        </button>

        <a href="{{ route('web.poultry-houses.index') }}" class="btn btn-outline">Cancel</a>

    </div>

</form>

@endsection

