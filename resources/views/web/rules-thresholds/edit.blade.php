@extends('layouts.admin')

@section('title', 'Farm Rules & Thresholds — Riamel')

@section('content')
<div class="page-shell">
    <x-page.header title="Farm rules & thresholds">
        @if ($canEdit)
            <x-slot:actions>
                <button type="submit" form="rules-thresholds-form" class="btn btn-primary">Save thresholds</button>
            </x-slot:actions>
        @endif
    </x-page.header>

    <p class="settings-note">
        These values control when the system flags problems. They do not change daily farm records.
        Farm profile and preferences are managed under <a href="{{ route('web.settings.edit') }}">Settings</a>.
    </p>

    <form id="rules-thresholds-form" method="POST" action="{{ route('web.rules-thresholds.update') }}" class="settings-sections" data-guard-unsaved data-loading data-loading-label="Saving thresholds…">
        @csrf
        @method('PUT')

        <section class="settings-card">
            <div class="settings-card__header">
                <h2>Mortality</h2>
                <p>Alert when daily deaths stay at the sustained threshold for consecutive days. Personnel should contact the veterinarian — the system does not diagnose or prescribe treatment.</p>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="mortality_sustained_threshold">Sustained mortality threshold (birds/day)</label>
                    <input id="mortality_sustained_threshold" type="number" min="1" name="mortality_sustained_threshold"
                           class="form-control" value="{{ old('mortality_sustained_threshold', $settings['mortality_sustained_threshold'] ?? 90) }}"
                           @disabled(! $canEdit) required>
                </div>
                <div class="form-group">
                    <label for="mortality_sustained_days">Consecutive days required</label>
                    <select id="mortality_sustained_days" name="mortality_sustained_days" class="form-control" @disabled(! $canEdit) required>
                        @foreach ([2, 3] as $days)
                            <option value="{{ $days }}" @selected((int) old('mortality_sustained_days', $settings['mortality_sustained_days'] ?? 2) === $days)>{{ $days }} days</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <input type="hidden" name="mortality_daily_threshold" value="{{ old('mortality_daily_threshold', $settings['mortality_daily_threshold'] ?? 90) }}">
        </section>

        <section class="settings-card">
            <div class="settings-card__header">
                <h2>Weighing schedule</h2>
                <p>How often growing batches should be weighed.</p>
            </div>
            <div class="form-group">
                <label for="weight_interval_days">Weighing interval (days)</label>
                <input id="weight_interval_days" type="number" min="1" max="14" name="weight_interval_days"
                       class="form-control" value="{{ old('weight_interval_days', $settings['weight_interval_days'] ?? 4) }}"
                       @disabled(! $canEdit) required>
            </div>
            <input type="hidden" name="manure_default_unit_price" value="{{ old('manure_default_unit_price', $settings['manure_default_unit_price'] ?? 80) }}">
        </section>

        <section class="settings-card">
            <div class="settings-card__header">
                <h2>Environment</h2>
                <p>Safe temperature and humidity ranges for field observations.</p>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="temp_min">Minimum safe temperature (°C)</label>
                    <input id="temp_min" type="number" step="0.1" name="temp_min" class="form-control"
                           value="{{ old('temp_min', $settings['temp_min']) }}" @disabled(! $canEdit) required>
                </div>
                <div class="form-group">
                    <label for="temp_max">Maximum safe temperature (°C)</label>
                    <input id="temp_max" type="number" step="0.1" name="temp_max" class="form-control"
                           value="{{ old('temp_max', $settings['temp_max']) }}" @disabled(! $canEdit) required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="humidity_min">Minimum safe humidity (%)</label>
                    <input id="humidity_min" type="number" step="0.1" name="humidity_min" class="form-control"
                           value="{{ old('humidity_min', $settings['humidity_min']) }}" @disabled(! $canEdit) required>
                </div>
                <div class="form-group">
                    <label for="humidity_max">Maximum safe humidity (%)</label>
                    <input id="humidity_max" type="number" step="0.1" name="humidity_max" class="form-control"
                           value="{{ old('humidity_max', $settings['humidity_max']) }}" @disabled(! $canEdit) required>
                </div>
            </div>
        </section>

        <section class="settings-card">
            <div class="settings-card__header">
                <h2>Batch & visitors</h2>
                <p>Harvest reminders and visitor overstay monitoring.</p>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="harvest_age_days">Harvest age alert (days)</label>
                    <input id="harvest_age_days" type="number" min="1" name="harvest_age_days" class="form-control"
                           value="{{ old('harvest_age_days', $settings['harvest_age_days']) }}" @disabled(! $canEdit) required>
                </div>
                <div class="form-group">
                    <label for="visitor_max_hours">Visitor overstay limit (hours)</label>
                    <input id="visitor_max_hours" type="number" min="1" name="visitor_max_hours" class="form-control"
                           value="{{ old('visitor_max_hours', $settings['visitor_max_hours']) }}" @disabled(! $canEdit) required>
                </div>
            </div>
        </section>
    </form>
</div>
@endsection
