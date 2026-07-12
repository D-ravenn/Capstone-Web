@extends('layouts.admin')



@section('title', 'Mortality Detail — Riamel')



@section('content')

@php

    $remainingPhotos = max(0, $maxPhotos - $record->images->count());

@endphp



<div class="page-header">

    <div>

        <h1>Mortality record</h1>

        <p class="muted" style="margin:0;">{{ $record->batch?->batch_code }} · {{ $record->record_date?->format('Y-m-d') }}</p>

    </div>

    <a href="{{ route('web.mortality.index') }}" class="btn btn-outline">Back</a>

</div>



<div class="card">

    <table class="data">

        <tr><th>Batch</th><td>{{ $record->batch?->batch_code }} ({{ $record->batch?->house?->name }})</td></tr>

        <tr><th>Death count</th><td>{{ $record->death_count }}</td></tr>

        <tr><th>Cause</th><td>{{ $record->cause }}</td></tr>

        <tr><th>Notes</th><td>{{ $record->description ?? '—' }}</td></tr>

        <tr><th>Recorded by</th><td>{{ $record->recorder?->name }}</td></tr>

        <tr><th>Date</th><td>{{ $record->record_date?->format('Y-m-d') }}</td></tr>

    </table>

</div>



<section class="card" aria-labelledby="mortality-photos-heading">

    <div class="page-header" style="margin-bottom:0.75rem;">

        <div>

            <h2 id="mortality-photos-heading" style="margin:0;">Supporting photo evidence</h2>

            <p class="muted" style="margin:0.35rem 0 0;font-size:0.85rem;">Documentation and transparency only. No image analysis or disease diagnosis.</p>

        </div>

    </div>



    @if ($record->images->isNotEmpty())

        <div class="mortality-gallery" data-existing-gallery>

            @foreach ($record->images as $image)

                <article class="mortality-gallery__item">

                    <button type="button" class="mortality-gallery__thumb" data-lightbox-trigger data-src="{{ $image->url() }}" data-caption="{{ $image->original_name ?? 'Mortality photo' }} · {{ $image->created_at?->format('M j, Y g:i A') }}">

                        <img src="{{ $image->url() }}" alt="{{ $image->original_name ?? 'Mortality photo' }}">

                    </button>

                    <div class="mortality-gallery__meta">

                        <strong>{{ $image->original_name ?? 'Photo #'.$image->id }}</strong>

                        <span>{{ $image->created_at?->format('M j, Y') }}</span>

                        <span>{{ number_format(($image->file_size ?? 0) / 1024, 0) }} KB</span>

                    </div>

                    <form method="POST" action="{{ route('web.mortality.photos.destroy', [$record, $image]) }}"
                          data-confirm-title="Remove this photo?"
                          data-confirm-message="The image will be permanently removed from this mortality record."
                          data-confirm-ok="Remove"
                          data-confirm-danger>

                        @csrf

                        @method('DELETE')

                        <button type="submit" class="btn btn-outline btn-sm mortality-gallery__remove">Remove</button>

                    </form>

                </article>

            @endforeach

        </div>

    @else

        <p class="text-empty mortality-gallery__empty">No supporting images uploaded.</p>

    @endif



    @if ($remainingPhotos > 0)

        <form method="POST" action="{{ route('web.mortality.photos.store', $record) }}" enctype="multipart/form-data" class="mortality-upload mortality-upload--inline" data-mortality-upload data-max-files="{{ $remainingPhotos }}" style="margin-top:1rem;">

            @csrf

            <p class="mortality-upload__title">Add more photos ({{ $remainingPhotos }} remaining)</p>

            <div class="mortality-upload__dropzone" data-dropzone tabindex="0" role="button">

                <p class="mortality-upload__hint">Drag files here</p>

                <p class="mortality-upload__or">or</p>

                <button type="button" class="btn btn-outline btn-sm" data-choose-images>Choose images</button>

            </div>

            <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple class="mortality-upload__input" data-file-input hidden>

            <div class="mortality-gallery mortality-gallery--pending" data-preview-gallery hidden></div>

            <button type="submit" class="btn btn-primary btn-sm" style="margin-top:0.75rem;">Upload selected photos</button>

        </form>

    @endif

</section>



<div class="card">

    <div class="page-header" style="margin-bottom:0.75rem;">

        <h2 style="margin:0;">AI Mortality Analysis</h2>

        @if (auth()->user()->isManager() && ! $record->analysis)

            <form method="POST" action="{{ route('web.mortality.analyze', $record) }}">

                @csrf

                <button type="submit" class="btn btn-primary">Run AI Analysis</button>

            </form>

        @endif

    </div>



    @if ($record->analysis)

        @php $a = $record->analysis; @endphp

        <div class="analysis-box">

            <p>

                <strong>Risk level:</strong>

                <span class="badge badge-warning">{{ strtoupper($a->risk_level) }}</span>

                &nbsp; <strong>Trend:</strong> {{ $a->trend_indicator ?? '—' }}

                @if ($a->confidence_score !== null)

                    &nbsp; <strong>Confidence:</strong> {{ $a->confidence_score }}%

                @endif

            </p>

            <p><strong>Summary</strong><br>{{ $a->summary }}</p>

            <p><strong>Recommendations</strong><br>{{ $a->recommendations }}</p>

            <p class="muted" style="margin-bottom:0;"><em>{{ $a->disclaimer }}</em></p>

            <p class="muted" style="margin-top:0.5rem;margin-bottom:0;">Analyzed by {{ $a->analyzer?->name }} · {{ $a->created_at?->format('Y-m-d H:i') }}</p>

        </div>

    @else

        <p class="muted">No analysis yet. @if(auth()->user()->isManager()) Advisory analysis uses historical mortality and environmental data — not uploaded photos. @else Ask the farm manager to run analysis. @endif</p>

    @endif

</div>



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

@endpush


