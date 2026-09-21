@extends('layouts.admin')

@section('title', 'Harvest '.$batch->batch_code.' — Riamel')

@section('content')
<x-page.header :title="'Harvest '.$batch->batch_code">
    <x-slot:actions>
        <a href="{{ route('web.poultry-batches.show', $batch) }}" class="btn btn-outline">Cancel</a>
        <button type="submit" form="harvest-form" class="btn btn-primary">Complete harvest</button>
    </x-slot:actions>
</x-page.header>

<div class="vitarich-banner">
    Record operational harvest details for <strong>Vitarich</strong>.
    Settlement payment is recorded separately under Finance when the farm receives it.
</div>

<form id="harvest-form" method="POST" action="{{ route('web.poultry-batches.harvest.submit', $batch) }}" class="form-page form-stack" data-loading data-guard-unsaved
      data-confirm-title="Complete harvest?"
      data-confirm-message="This will mark the batch as harvested. Vitarich settlement must be recorded separately in Finance."
      data-confirm-ok="Complete harvest">
    @csrf
    <x-form.section title="Harvest details">
        <div class="form-row">
            <x-form.field label="Harvest date" name="harvest_date" type="date" :value="old('harvest_date', now()->toDateString())" required />
            <x-form.field label="Buyer" name="harvest_buyer" :value="old('harvest_buyer', 'Vitarich')" />
        </div>
        <div class="form-row">
            <x-form.field label="Birds harvested" name="birds_harvested" type="number" :value="old('birds_harvested', $batch->current_population)" min="1" required />
            <x-form.field label="Average weight per bird (kg)" name="avg_harvest_weight_kg" type="number" step="0.001" :value="old('avg_harvest_weight_kg')" required />
        </div>
        <p class="help-text">Harvest recovery will be calculated as harvested birds × 0.95 after save.</p>
    </x-form.section>

    <x-form.section title="Weight categories (reference)">
        <p class="help-text" style="margin-bottom:0.75rem;">Weight brackets are used for category labeling only — not for automatic Vitarich revenue.</p>
        <table class="data">
            <thead><tr><th>Category</th><th>Weight range (kg)</th></tr></thead>
            <tbody>
                @foreach ($brackets as $bracket)
                    <tr>
                        <td>{{ $bracket->label }}</td>
                        <td>{{ $bracket->rangeLabel() }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p class="help-text" style="margin-top:0.75rem;"><a href="{{ route('web.weight-pricing.index') }}">Edit weight categories</a> (manager only)</p>
    </x-form.section>
</form>
@endsection
