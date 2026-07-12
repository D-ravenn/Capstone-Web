@extends('layouts.admin')

@section('title', 'Farm Settings — Riamel')

@section('content')
<div class="page-header">
    <div>
        <h1>Farm settings</h1>
        <p class="muted" style="margin:0.25rem 0 0;">Configurable thresholds for alerts and house status.</p>
    </div>
</div>

<div class="form-page">
<div class="card">
    <form method="POST" action="{{ route('web.settings.update') }}" data-guard-unsaved data-loading data-loading-label="Saving settings…">
        @csrf
        @method('PUT')

        <h3>Mortality</h3>
        <label for="mortality_daily_threshold">Daily mortality alert threshold (birds)</label>
        <input id="mortality_daily_threshold" type="number" min="1" name="mortality_daily_threshold"
               value="{{ old('mortality_daily_threshold', $settings['mortality_daily_threshold']) }}"
               @disabled(! $canEdit) required>

        <h3>Environment</h3>
        <div class="form-row">
            <div>
                <label for="temp_min">Min temperature (°C)</label>
                <input id="temp_min" type="number" step="0.1" name="temp_min"
                       value="{{ old('temp_min', $settings['temp_min']) }}"
                       @disabled(! $canEdit) required>
            </div>
            <div>
                <label for="temp_max">Max temperature (°C)</label>
                <input id="temp_max" type="number" step="0.1" name="temp_max"
                       value="{{ old('temp_max', $settings['temp_max']) }}"
                       @disabled(! $canEdit) required>
            </div>
        </div>
        <div class="form-row">
            <div>
                <label for="humidity_min">Min humidity (%)</label>
                <input id="humidity_min" type="number" step="0.1" name="humidity_min"
                       value="{{ old('humidity_min', $settings['humidity_min']) }}"
                       @disabled(! $canEdit) required>
            </div>
            <div>
                <label for="humidity_max">Max humidity (%)</label>
                <input id="humidity_max" type="number" step="0.1" name="humidity_max"
                       value="{{ old('humidity_max', $settings['humidity_max']) }}"
                       @disabled(! $canEdit) required>
            </div>
        </div>

        <h3>Batch & visitors</h3>
        <div class="form-row">
            <div>
                <label for="harvest_age_days">Harvest age alert (days)</label>
                <input id="harvest_age_days" type="number" min="1" name="harvest_age_days"
                       value="{{ old('harvest_age_days', $settings['harvest_age_days']) }}"
                       @disabled(! $canEdit) required>
            </div>
            <div>
                <label for="visitor_max_hours">Visitor overstay (hours)</label>
                <input id="visitor_max_hours" type="number" min="1" name="visitor_max_hours"
                       value="{{ old('visitor_max_hours', $settings['visitor_max_hours']) }}"
                       @disabled(! $canEdit) required>
            </div>
        </div>

        <div class="form-actions">
            @if ($canEdit)
                <button type="submit" class="btn btn-primary">Save thresholds</button>
            @else
                <p class="muted" style="margin:0;">Only the farm manager can change these values.</p>
            @endif
        </div>
    </form>
</div>
</div>
@endsection
