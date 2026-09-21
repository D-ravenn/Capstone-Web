@extends('layouts.admin')

@section('title', 'Add Observation — Riamel')

@section('content')
<x-page.header title="Environmental observation">
    <x-slot:actions>
        <a href="{{ route('web.observations.index') }}" class="btn btn-outline">Cancel</a>
        <button type="submit" form="observation-create-form" class="btn btn-primary">Save observation</button>
    </x-slot:actions>
</x-page.header>

<div class="card" style="max-width:960px;">
    <form id="observation-create-form" method="POST" action="{{ route('web.observations.store') }}" data-guard-unsaved data-loading data-loading-label="Saving observation…">
        @csrf
        <label for="poultry_batch_id">Batch</label>
        <select id="poultry_batch_id" name="poultry_batch_id" required>
            <option value="">Select batch</option>
            @foreach ($batches as $batch)
                <option value="{{ $batch->id }}" @selected(old('poultry_batch_id') == $batch->id)>
                    {{ $batch->batch_code }} — {{ $batch->house?->name }}
                </option>
            @endforeach
        </select>

        <div class="form-row">
            <div>
                <label for="temperature">Temperature (°C)</label>
                <input id="temperature" type="number" step="0.1" min="-10" max="60" name="temperature" value="{{ old('temperature') }}">
            </div>
            <div>
                <label for="humidity">Humidity (%)</label>
                <input id="humidity" type="number" step="0.1" min="0" max="100" name="humidity" value="{{ old('humidity') }}">
            </div>
        </div>

        <label for="environmental_conditions">Environmental conditions</label>
        <input id="environmental_conditions" type="text" name="environmental_conditions" value="{{ old('environmental_conditions') }}" required placeholder="e.g. Hot and humid, good ventilation">

        <fieldset style="margin:1rem 0;border:none;padding:0;">
            <legend style="font-weight:600;margin-bottom:0.5rem;">Observed farm health signs (optional)</legend>
            <p class="help-text" style="margin-top:0;">Farm terminology only — not linked to AI screening results.</p>
            <div class="form-row" style="gap:1rem;">
                @foreach ($healthTerms as $term)
                    <label style="display:flex;align-items:center;gap:0.35rem;">
                        <input type="checkbox" name="observed_signs[]" value="{{ $term }}" @checked(collect(old('observed_signs', []))->contains($term))>
                        {{ $term }}
                    </label>
                @endforeach
            </div>
        </fieldset>

        <label for="observation">Observation</label>
        <textarea id="observation" name="observation" required>{{ old('observation') }}</textarea>

        <div class="form-row">
            <div>
                <label for="record_date">Date</label>
                <input id="record_date" type="date" name="record_date" value="{{ old('record_date', now()->toDateString()) }}" required>
            </div>
            <div>
                <label for="remarks">Remarks</label>
                <input id="remarks" type="text" name="remarks" value="{{ old('remarks') }}">
            </div>
        </div>
    </form>
</div>
@endsection
