@extends('layouts.admin')

@section('title', 'Scan Visitor QR — Riamel')

@push('styles')
<style>
.scan-page {
    display: flex;
    justify-content: center;
    align-items: flex-start;
    padding: 0.25rem 1rem 2.5rem;
}
.scan-page__card {
    width: 100%;
    max-width: 480px;
    margin: 0;
}
</style>
@endpush

@section('content')
<x-page.header title="Scan visitor QR">
    <x-slot:actions>
        <a href="{{ route('web.visitors.index') }}" class="btn btn-outline">Back</a>
    </x-slot:actions>
</x-page.header>

<div class="scan-page">
    <div class="card scan-page__card">
        <p class="muted">Enter a visitor QR code to open their record, or check them out if they are still on site.</p>
        <form method="POST" action="{{ route('web.visitors.scan.submit') }}" data-loading data-loading-label="Scanning…">
            @csrf
            <label for="qr_code">QR code</label>
            <input id="qr_code" type="text" name="qr_code" value="{{ old('qr_code') }}" required
                   placeholder="V-YYYYMMDD-001" autocomplete="off"
                   style="font-family:Consolas,monospace;font-size:1.1rem;">

            <label for="action">Action</label>
            <select id="action" name="action">
                <option value="lookup" @selected(old('action', 'lookup') === 'lookup')>Lookup / open record</option>
                <option value="check_out" @selected(old('action') === 'check_out')>Check out (checked-in only)</option>
            </select>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Submit</button>
            </div>
        </form>
    </div>
</div>
@endsection
