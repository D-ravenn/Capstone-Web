@extends('layouts.admin')

@section('title', 'Edit '.$house->name.' — Riamel')
@section('page_title', 'Edit '.$house->name)

@section('content')
<x-page.header :title="'Edit '.$house->name">
    <x-slot:actions>
        <a href="{{ route('web.poultry-houses.index') }}" class="btn btn-outline">Cancel</a>
        <button type="submit" form="house-edit-form" class="btn btn-primary">
            Save changes
        </button>
    </x-slot:actions>
</x-page.header>

<form id="house-edit-form" method="POST" action="{{ route('web.poultry-houses.update', $house) }}" enctype="multipart/form-data"
      class="form-page form-stack" data-loading data-loading-label="Saving changes…" data-guard-unsaved>
    @csrf
    @method('PUT')

    <x-form.section title="House information">
        <div class="form-row">
            <x-form.field label="House name" name="name" :value="old('name', $house->name)" required />
            <x-form.field label="Capacity" name="capacity" type="text" inputmode="numeric" autocomplete="off" data-thousands placeholder="e.g. 25,000" :value="old('capacity', $house->capacity)" required />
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
                               @checked(old('status', $house->status->value) === $status->value)
                               required>
                        <span>{{ $status->label() }}</span>
                    </label>
                @endforeach
            </div>
            <span class="field-error">@error('status') {{ $message }} @enderror</span>
        </div>
        <x-form.field label="Description" name="description" type="textarea" :value="old('description', $house->description)" />

        <dl class="house-ops">
            <div>
                <dt>Current batch</dt>
                <dd>
                    @if ($activeBatch)
                        <a href="{{ route('web.poultry-batches.show', $activeBatch) }}">{{ $activeBatch->batch_code }}</a>
                        · {{ number_format($activeBatch->current_population) }} birds
                    @else
                        No active batch
                    @endif
                    <div class="house-ops__actions">
                        @if ($house->canReceiveBatch())
                            <a href="{{ route('web.poultry-batches.create', ['house' => $house->id]) }}" class="btn btn-primary btn-sm">
                                Place batch in this house
                            </a>
                        @elseif ($activeBatch)
                            <a href="{{ route('web.poultry-batches.show', $activeBatch) }}" class="btn btn-outline btn-sm">
                                View current batch
                            </a>
                        @else
                            <p class="help-text" style="margin:0.35rem 0 0;">Archived houses cannot receive new batches.</p>
                        @endif
                    </div>
                </dd>
            </div>
            <div>
                <dt>Assigned flockmen</dt>
                <dd>
                    @if ($house->flockmen->isEmpty())
                        None assigned.
                        <a href="{{ route('web.users.index') }}">Assign on Users</a>
                    @else
                        <ul class="house-ops__list">
                            @foreach ($house->flockmen as $flockman)
                                <li>{{ $flockman->name }}</li>
                            @endforeach
                        </ul>
                    @endif
                </dd>
            </div>
        </dl>
    </x-form.section>

    <x-form.section title="House photo" description="Optional. Shown on the poultry house cards.">
        @include('web.poultry-houses.partials.photo-upload', [
            'previewSrc' => $house->imageUrl(),
            'previewAlt' => $house->name,
        ])
    </x-form.section>
</form>
@endsection

@push('scripts')
<script src="{{ asset('js/image-preview.js') }}" defer></script>
<script src="{{ asset('js/thousands-input.js') }}" defer></script>
@endpush
