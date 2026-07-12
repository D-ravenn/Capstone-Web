@extends('layouts.admin')

@section('title', 'Farm Rules & Thresholds — Riamel')

@section('content')
<div class="page-shell">
    <x-page.header
        title="Farm rules & thresholds"
        subtitle="Alert limits and monitoring rules used by notifications, dashboards, and house status."
    />

    <p class="settings-note">
        These values control when the system flags problems. They do not change daily farm records.
        Farm profile and preferences are managed under <a href="{{ route('web.settings.edit') }}">Settings</a>.
    </p>

    <form method="POST" action="{{ route('web.rules-thresholds.update') }}" class="settings-sections" data-guard-unsaved data-loading data-loading-label="Saving thresholds…">
        @csrf
        @method('PUT')

        <section class="settings-card">
            <div class="settings-card__header">
                <h2>Mortality</h2>
                <p>When daily deaths exceed this number, the farm is alerted.</p>
            </div>
            <div class="form-group">
                <label for="mortality_daily_threshold">Daily mortality alert threshold (birds)</label>
                <input id="mortality_daily_threshold" type="number" min="1" name="mortality_daily_threshold"
                       class="form-control" value="{{ old('mortality_daily_threshold', $settings['mortality_daily_threshold']) }}"
                       @disabled(! $canEdit) required>
            </div>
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

        <div class="settings-actions">
            @if ($canEdit)
                <button type="submit" class="btn btn-primary">Save thresholds</button>
            @else
                <p class="muted" style="margin:0;">Only the farm manager can change these values.</p>
            @endif
        </div>
    </form>
</div>
@endsection
