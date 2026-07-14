@extends('layouts.admin')

@section('title', 'Register Visitor — Riamel')

@section('content')
<div class="page-header">
    <h1>Register visitor</h1>
    <a href="{{ route('web.visitors.index') }}" class="btn btn-outline">Back</a>
</div>

<div class="card" style="max-width:1180px;">
    <form method="POST" action="{{ route('web.visitors.store') }}">
        @csrf
        <label for="visitor_name">Visitor name</label>
        <input id="visitor_name" type="text" name="visitor_name" value="{{ old('visitor_name') }}" required>

        <div class="form-row">
            <div>
                <label for="vehicle_info">Vehicle info</label>
                <input id="vehicle_info" type="text" name="vehicle_info" value="{{ old('vehicle_info') }}">
            </div>
            <div>
                <label for="purpose">Purpose</label>
                <input id="purpose" type="text" name="purpose" value="{{ old('purpose') }}" required>
            </div>
        </div>

        <div class="form-row">
            <div>
                <label for="visit_date">Visit date</label>
                <input id="visit_date" type="date" name="visit_date" value="{{ old('visit_date', now()->toDateString()) }}" required>
            </div>
            <div>
                <label for="time_in">Time in</label>
                <input id="time_in" type="time" name="time_in" value="{{ old('time_in', now()->format('H:i')) }}" required>
            </div>
        </div>

        <label>Sanitation checklist</label>
        @php
            $checks = [
                'foot_bath_completed' => 'Foot bath completed',
                'hands_sanitized' => 'Hands sanitized',
                'protective_gear_worn' => 'Protective gear worn',
                'vehicle_disinfected' => 'Vehicle disinfected',
            ];
        @endphp
        @foreach ($checks as $key => $label)
            <div class="form-check">
                <input type="hidden" name="sanitation_checklist[{{ $key }}]" value="0">
                <input type="checkbox" name="sanitation_checklist[{{ $key }}]" value="1" id="sc_{{ $key }}"
                    @checked((string) old("sanitation_checklist.$key", '0') === '1')>
                <label for="sc_{{ $key }}">{{ $label }}</label>
            </div>
        @endforeach

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Register &amp; generate QR</button>
        </div>
    </form>
</div>
@endsection
