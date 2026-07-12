@extends('layouts.admin')

@section('title', 'Harvest '.$batch->batch_code.' — Riamel')

@section('content')
<div class="page-header">
    <div>
        <h1>Record harvest</h1>
        <p class="page-subtitle">{{ $batch->batch_code }} · Sell to Vitarich based on weight pricing</p>
    </div>
    <a href="{{ route('web.poultry-batches.show', $batch) }}" class="btn btn-outline">Cancel</a>
</div>

<div class="vitarich-banner">Harvested birds are sold to <strong>Vitarich</strong>. Revenue is calculated from total kilograms and the weight category price below.</div>

<form method="POST" action="{{ route('web.poultry-batches.harvest.submit', $batch) }}" class="form-page form-stack" data-loading data-guard-unsaved
      data-confirm-title="Complete harvest?"
      data-confirm-message="This will close the batch and record harvest revenue to Vitarich. This action cannot be undone."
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
        <x-form.field label="Price per kg (optional — auto from bracket)" name="harvest_price_per_kg" type="number" step="0.01" :value="old('harvest_price_per_kg')" />
    </x-form.section>

    <x-form.section title="Weight pricing brackets">
        <table class="data">
            <thead><tr><th>Category</th><th>Weight range</th><th>Price/kg</th></tr></thead>
            <tbody>
                @foreach ($brackets as $bracket)
                    <tr>
                        <td>{{ $bracket->label }}</td>
                        <td>{{ number_format($bracket->min_weight_kg, 2) }} – {{ $bracket->max_weight_kg ? number_format($bracket->max_weight_kg, 2).' kg' : 'and above' }}</td>
                        <td>₱{{ number_format($bracket->price_per_kg, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p class="help-text" style="margin-top:0.75rem;"><a href="{{ route('web.weight-pricing.index') }}">Edit pricing brackets</a> (manager only)</p>
    </x-form.section>

    <div class="form-actions">
        <a href="{{ route('web.poultry-batches.show', $batch) }}" class="btn btn-outline">Cancel</a>
        <button type="submit" class="btn btn-primary">Complete harvest &amp; record revenue</button>
    </div>
</form>
@endsection
