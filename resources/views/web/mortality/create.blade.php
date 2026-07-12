@extends('layouts.admin')



@section('title', 'Record Mortality — Riamel')

@section('page_title', 'Record Mortality')



@section('content')

<div class="page-header">

    <div>

        <h1>Record mortality</h1>

        <p class="page-subtitle">Use AM and PM counts like the daily logbook. Death count updates batch population. Photos are evidence only — not disease diagnosis.</p>

    </div>

    <a href="{{ route('web.mortality.index') }}" class="btn btn-outline">Cancel</a>

</div>



<form method="POST" action="{{ route('web.mortality.store') }}" enctype="multipart/form-data" class="form-page form-stack" data-loading data-loading-label="Saving record…" data-guard-unsaved id="mortality-create-form">

    @csrf



    <x-form.section title="Mortality details">

        <x-form.field label="Batch" name="poultry_batch_id" type="select" required>

            <option value="">Select batch</option>

            @foreach ($batches as $batch)

                <option value="{{ $batch->id }}" @selected(old('poultry_batch_id', request('poultry_batch_id')) == $batch->id)>

                    {{ $batch->batch_code }} — {{ number_format($batch->current_population) }} birds ({{ $batch->house?->name }})

                </option>

            @endforeach

        </x-form.field>



        <div class="form-row">
            <x-form.field label="Deaths — AM (Patay)" name="deaths_am" type="number" min="0" placeholder="Morning count" :value="old('deaths_am')" help="Same as the logbook AM column." />
            <x-form.field label="Deaths — PM (Patay)" name="deaths_pm" type="number" min="0" placeholder="Afternoon count" :value="old('deaths_pm')" help="Same as the logbook PM column." />
        </div>

        <div class="form-row">
            <x-form.field label="Total deaths (optional)" name="death_count" type="number" min="1" placeholder="Auto-filled from AM + PM" :value="old('death_count')" help="Leave blank when AM and PM are entered." />
            <x-form.field label="Record date" name="record_date" type="date" :value="old('record_date', now()->toDateString())" required />
        </div>



        <x-form.field label="Cause" name="cause" placeholder="e.g. Heat stress, unknown" :value="old('cause')" required />

        <x-form.field label="Notes / observations" name="description" type="textarea" placeholder="Additional observations" :value="old('description')" />

    </x-form.section>



    <x-form.section title="Upload mortality photos" description="Optional supporting evidence. JPG, PNG, or WebP up to 2 MB each. Maximum {{ $maxPhotos }} images.">

        <div class="mortality-upload" data-mortality-upload data-max-files="{{ $maxPhotos }}">

            <p class="mortality-upload__title">Upload mortality photos</p>

            <div class="mortality-upload__dropzone" data-dropzone tabindex="0" role="button" aria-label="Upload mortality photos">

                <p class="mortality-upload__hint">Drag files here</p>

                <p class="mortality-upload__or">or</p>

                <button type="button" class="btn btn-outline btn-sm" data-choose-images>Choose images</button>

            </div>

            <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple class="mortality-upload__input" data-file-input hidden>

            <p class="help-text">Images are stored on disk only. The database keeps metadata — never image blobs.</p>

            <div class="mortality-gallery mortality-gallery--pending" data-preview-gallery hidden></div>

        </div>

    </x-form.section>



    <div class="form-actions" style="border-top:none;padding-top:0;">

        <button type="submit" class="btn btn-primary">

            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 13l4 4L19 7"/></svg>

            Save mortality record

        </button>

        <a href="{{ route('web.mortality.index') }}" class="btn btn-outline">Cancel</a>

    </div>

</form>



<div class="mortality-lightbox" data-lightbox hidden>

    <div class="mortality-lightbox__backdrop" data-lightbox-close></div>

    <div class="mortality-lightbox__dialog" role="dialog" aria-modal="true" aria-label="Photo preview">

        <button type="button" class="mortality-lightbox__close" data-lightbox-close aria-label="Close preview">&times;</button>

        <img src="" alt="" data-lightbox-image>

        <p class="mortality-lightbox__caption" data-lightbox-caption></p>

    </div>

</div>

@endsection



@push('scripts')

<script src="{{ asset('js/mortality-photos.js') }}" defer></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const am = document.querySelector('[name="deaths_am"]');
    const pm = document.querySelector('[name="deaths_pm"]');
    const total = document.querySelector('[name="death_count"]');
    if (!am || !pm || !total) return;

    function syncTotal() {
        const a = parseInt(am.value, 10) || 0;
        const p = parseInt(pm.value, 10) || 0;
        if (a > 0 || p > 0) {
            total.value = a + p;
            total.readOnly = true;
        } else {
            total.readOnly = false;
        }
    }

    am.addEventListener('input', syncTotal);
    pm.addEventListener('input', syncTotal);
});
</script>

@endpush


