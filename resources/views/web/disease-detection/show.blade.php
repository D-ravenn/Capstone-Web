@extends('layouts.admin')

@section('title', 'Screening Result — Riamel')

@section('content')
@php
    $statusValue = $detection->status?->value ?? (string) $detection->status;
    $probs = is_array($detection->probabilities) ? $detection->probabilities : [];
    $label = $detection->predicted_label;
    $indicationClass = match ($label) {
        'healthy' => 'badge-success',
        'cocci', 'ncd', 'salmo' => 'badge-warning',
        default => 'badge-muted',
    };
    $confidence = $detection->confidence !== null ? (float) $detection->confidence : null;
    $subtitleParts = array_filter([
        $detection->created_at?->format('M j, Y g:i A'),
        $detection->house?->name,
        $detection->batch?->batch_code,
    ]);
@endphp

<div class="page-shell disease-result">
    <x-page.header
        title="Screening result"
        :subtitle="implode(' · ', $subtitleParts)"
    >
        <x-slot:actions>
            <a href="{{ route('web.disease-detection.index') }}" class="btn btn-outline">Back</a>
            <a href="{{ route('web.disease-detection.create') }}" class="btn btn-primary">New screening</a>
        </x-slot:actions>
    </x-page.header>

    <p class="vitarich-banner" role="note">{{ $detection->disclaimer }}</p>

    <div class="disease-result__grid">
        <section class="card disease-result__photo" aria-labelledby="dd-photo-heading">
            <h2 id="dd-photo-heading" class="disease-result__section-title">Uploaded photo</h2>

            <button
                type="button"
                class="disease-result__thumb"
                data-lightbox-trigger
                data-src="{{ $detection->url() }}"
                data-caption="{{ ($detection->original_name ?? 'Screening photo').' · '.($detection->created_at?->format('M j, Y g:i A') ?? '') }}"
            >
                <img src="{{ $detection->url() }}" alt="Screening photo">
            </button>

            <p class="disease-result__meta muted">
                {{ $detection->original_name ?? 'image' }}
                · {{ number_format(($detection->file_size ?? 0) / 1024, 1) }} KB
                · Uploaded by {{ $detection->uploader?->name ?? '—' }}
            </p>
        </section>

        <section class="card disease-result__indication" aria-labelledby="dd-indication-heading">
            <h2 id="dd-indication-heading" class="disease-result__section-title">Advisory indication</h2>

            <dl class="disease-result__facts">
                <div class="disease-result__fact">
                    <dt>Status</dt>
                    <dd>
                        @if ($statusValue === 'completed')
                            <span class="badge badge-success">Completed</span>
                        @elseif ($statusValue === 'failed')
                            <span class="badge badge-warning">Failed</span>
                        @else
                            <span class="badge badge-muted">Pending</span>
                        @endif
                    </dd>
                </div>

                <div class="disease-result__fact">
                    <dt>Indication</dt>
                    <dd>
                        <span class="badge {{ $indicationClass }} disease-result__label">
                            {{ $detection->displayLabel() }}
                        </span>
                    </dd>
                </div>

                <div class="disease-result__fact">
                    <dt>Confidence</dt>
                    <dd>
                        @if ($confidence !== null)
                            <span class="disease-result__confidence-value">{{ number_format($confidence, 1) }}%</span>
                            <div class="disease-meter" role="meter" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ round($confidence) }}" aria-label="Confidence">
                                <div class="disease-meter__fill disease-meter__fill--primary" style="width: {{ min(100, max(0, $confidence)) }}%;"></div>
                            </div>
                        @else
                            —
                        @endif
                    </dd>
                </div>

                <div class="disease-result__fact">
                    <dt>Model</dt>
                    <dd>{{ $detection->model_version ?? '—' }}</dd>
                </div>
            </dl>

            @if ($detection->advisory_notes)
                <p class="disease-result__notes">{{ $detection->advisory_notes }}</p>
            @endif

            <div class="disease-result__actions">
                @if ($statusValue === 'failed')
                    <form method="POST" action="{{ route('web.disease-detection.retry', $detection) }}">
                        @csrf
                        <button type="submit" class="btn btn-primary">Retry screening</button>
                    </form>
                @endif

                <a
                    href="{{ route('web.observations.create', array_filter(['poultry_batch_id' => $detection->poultry_batch_id])) }}"
                    class="btn btn-outline"
                >
                    Record a farm observation
                </a>
            </div>
        </section>
    </div>

    @if ($probs !== [])
        <section class="card disease-result__probs" aria-labelledby="dd-probs-heading">
            <h2 id="dd-probs-heading" class="disease-result__section-title">Class probabilities</h2>
            <ul class="disease-prob-list">
                @foreach ($probs as $class => $value)
                    @php $pct = (float) $value; @endphp
                    <li class="disease-prob-list__item">
                        <div class="disease-prob-list__row">
                            <span>{{ \App\Models\DiseaseDetection::LABEL_DISPLAY[$class] ?? ucfirst((string) $class) }}</span>
                            <strong>{{ number_format($pct, 1) }}%</strong>
                        </div>
                        <div class="disease-meter" role="meter" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ round($pct) }}">
                            <div class="disease-meter__fill" style="width: {{ min(100, max(0, $pct)) }}%;"></div>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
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
