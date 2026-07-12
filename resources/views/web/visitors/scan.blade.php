@extends('layouts.admin')

@section('title', 'Scan Visitor QR — Riamel')

@section('content')
<div class="page-header">
    <h1>Scan visitor QR</h1>
    <a href="{{ route('web.visitors.index') }}" class="btn btn-outline">Back</a>
</div>

<div class="card" style="max-width:480px;">
    <p class="muted">Enter the visitor QR code (e.g. V-20260710-001) to look up or check out.</p>
    <form method="POST" action="{{ route('web.visitors.scan.submit') }}">
        @csrf
        <label for="qr_code">QR code</label>
        <input id="qr_code" type="text" name="qr_code" value="{{ old('qr_code') }}" required placeholder="V-YYYYMMDD-001" style="font-family:Consolas,monospace;font-size:1.1rem;">

        <label for="action">Action</label>
        <select id="action" name="action">
            <option value="lookup" @selected(old('action', 'lookup') === 'lookup')>Lookup / validate</option>
            <option value="check_out" @selected(old('action') === 'check_out')>Check out</option>
        </select>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Submit</button>
        </div>
    </form>
</div>
@endsection
