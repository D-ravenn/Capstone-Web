@extends('layouts.admin')

@section('title', 'New Health Screening — Riamel')
@section('page_title', 'New Health Screening')

@section('content')
<div class="page-shell">
    <x-page.header
        title="New health screening"
        subtitle="Upload one photo for an AI-assisted indication. Results are advisory only — confirm with a veterinarian."
    >
        <x-slot:actions>
            <a href="{{ route('web.disease-detection.index') }}" class="btn btn-outline">Back</a>
        </x-slot:actions>
    </x-page.header>

    <p class="vitarich-banner" role="note">{{ $disclaimer }}</p>

    <form
        method="POST"
        action="{{ route('web.disease-detection.store') }}"
        enctype="multipart/form-data"
        class="form-page form-stack"
        data-loading
        data-loading-label="Running screening…"
        data-guard-unsaved
    >
        @csrf

        <x-form.section title="Context (optional)" description="Link the screening to a house or batch when known.">
            <div class="form-row">
                <x-form.field label="Poultry house" name="poultry_house_id" type="select">
                    <option value="">No house selected</option>
                    @foreach ($houses as $house)
                        <option value="{{ $house->id }}" @selected(old('poultry_house_id') == $house->id)>{{ $house->name }}</option>
                    @endforeach
                </x-form.field>

                <x-form.field label="Batch" name="poultry_batch_id" type="select">
                    <option value="">No batch selected</option>
                    @foreach ($batches as $batch)
                        <option value="{{ $batch->id }}" @selected(old('poultry_batch_id', request('poultry_batch_id')) == $batch->id)>
                            {{ $batch->batch_code }} — {{ $batch->house?->name }}
                        </option>
                    @endforeach
                </x-form.field>
            </div>
        </x-form.section>

        <x-form.section title="Photo" description="JPG, PNG, or WebP up to 2 MB. Prefer a clear close-up in good light (droppings or bird).">
            <div class="mortality-upload disease-upload" data-mortality-upload data-max-files="1">
                <p class="mortality-upload__title">Screening photo <span class="required">*</span></p>

                <div class="mortality-upload__dropzone" data-dropzone tabindex="0" role="button" aria-label="Upload screening photo">
                    <p class="mortality-upload__hint">Drag a photo here</p>
                    <p class="mortality-upload__or">or</p>
                    <button type="button" class="btn btn-outline btn-sm" data-choose-images>Choose image</button>
                </div>

                <input
                    id="screening-image"
                    type="file"
                    name="image"
                    accept="image/jpeg,image/jpg,image/png,image/webp"
                    capture="environment"
                    class="mortality-upload__input @error('image') is-invalid @enderror"
                    data-file-input
                    hidden
                    required
                >

                <p class="help-text">One image per screening. The file is stored on disk; the model returns an advisory indication only.</p>

                <div class="mortality-gallery mortality-gallery--pending disease-upload__preview" data-preview-gallery hidden></div>

                @error('image')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </div>
        </x-form.section>

        <div class="form-actions">
            <a href="{{ route('web.disease-detection.index') }}" class="btn btn-outline">Cancel</a>
            <button type="submit" class="btn btn-primary">Run screening</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/mortality-photos.js') }}" defer></script>
@endpush
