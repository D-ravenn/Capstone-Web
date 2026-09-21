@extends('layouts.admin')

@section('title', 'Add Poultry House — Riamel')
@section('page_title', 'Add Poultry House')

@section('content')
<x-page.header title="Add poultry house">
    <x-slot:actions>
        <a href="{{ route('web.poultry-houses.index') }}" class="btn btn-outline">Cancel</a>
        <button type="submit" form="house-create-form" class="btn btn-primary">
            Create house
        </button>
    </x-slot:actions>
</x-page.header>

<form id="house-create-form" method="POST" action="{{ route('web.poultry-houses.store') }}" enctype="multipart/form-data"
      class="form-page form-stack" data-loading data-loading-label="Creating house…" data-guard-unsaved>
    @csrf

    <x-form.section title="House information">
        <div class="form-row">
            <x-form.field label="House name" name="name" placeholder="e.g. House A" :value="old('name')" required />
            <x-form.field label="Capacity" name="capacity" type="text" inputmode="numeric" autocomplete="off" data-thousands placeholder="e.g. 10,000" :value="old('capacity')" required />
        </div>
        <div class="form-group">
            <span class="field-label" id="house-status-label">Operational status</span>
            <div class="status-choice" role="radiogroup" aria-labelledby="house-status-label">
                @foreach ($statuses as $status)
                    <label class="form-check" for="status-{{ $status->value }}">
                        <input type="radio"
                               name="status"
                               id="status-{{ $status->value }}"
                               value="{{ $status->value }}"
                               @checked(old('status', 'active') === $status->value)
                               required>
                        <span>{{ $status->label() }}</span>
                    </label>
                @endforeach
            </div>
            <span class="field-error">@error('status') {{ $message }} @enderror</span>
        </div>
        <x-form.field label="Description" name="description" type="textarea" placeholder="Location, layout, or operational notes" :value="old('description')" />
    </x-form.section>

    <x-form.section title="House photo" description="Optional. Shown on the poultry house cards.">
        @include('web.poultry-houses.partials.photo-upload')
    </x-form.section>
</form>
@endsection

@push('scripts')
<script src="{{ asset('js/image-preview.js') }}" defer></script>
<script src="{{ asset('js/thousands-input.js') }}" defer></script>
@endpush
