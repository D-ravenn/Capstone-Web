@extends('layouts.admin')

@section('title', $visitor->visitor_name.' — Visitor')

@section('content')
<div class="page-header">
    <div>
        <h1>{{ $visitor->visitor_name }}</h1>
        <p class="muted" style="margin:0;">{{ $visitor->purpose }}</p>
    </div>
    <a href="{{ route('web.visitors.index') }}" class="btn btn-outline">Back</a>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:1rem;">
    <div class="card">
        <div class="qr-box">
            @if ($visitor->isQrValid())
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data={{ urlencode($visitor->qr_code) }}" alt="QR code" width="150" height="150">
            @else
                <p class="muted" style="margin:0;">QR code inactive</p>
            @endif
            <p class="qr-code-text">{{ $visitor->qr_code }}</p>
            <p class="muted" style="margin:0.35rem 0 0;">
                @if ($visitor->qr_expires_at)
                    Expires {{ $visitor->qr_expires_at->format('Y-m-d H:i') }}
                @endif
            </p>
            @if ($visitor->qr_active && ! $visitor->isQrExpired())
                <form method="POST" action="{{ route('web.visitors.deactivate-qr', $visitor) }}" style="margin-top:1rem;"
                      data-confirm-title="Deactivate QR access?"
                      data-confirm-message="Visitors will no longer be able to scan this QR code."
                      data-confirm-ok="Deactivate"
                      data-confirm-danger>
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-danger btn-sm">Deactivate QR</button>
                </form>
            @endif
        </div>
    </div>

    <div class="card">
        <h3>Visit details</h3>
        <table class="data">
            <tr><th>Vehicle</th><td>{{ $visitor->vehicle_info ?? '—' }}</td></tr>
            <tr><th>Date</th><td>{{ $visitor->visit_date?->format('Y-m-d') }}</td></tr>
            <tr><th>Time in</th><td>{{ substr((string)$visitor->time_in, 0, 5) }}</td></tr>
            <tr><th>Time out</th><td>{{ $visitor->time_out ? substr((string)$visitor->time_out, 0, 5) : '—' }}</td></tr>
            <tr><th>Registered by</th><td>{{ $visitor->registrar?->name }}</td></tr>
            <tr>
                <th>QR status</th>
                <td>
                    @if ($visitor->isQrValid())
                        <span class="badge badge-success">Active</span>
                    @elseif (! $visitor->qr_active)
                        <span class="badge badge-muted">Deactivated</span>
                    @else
                        <span class="badge badge-danger">Expired</span>
                    @endif
                </td>
            </tr>
            <tr>
                <th>Visit status</th>
                <td>
                    @if ($visitor->isCheckedIn())
                        <span class="badge badge-success">Checked in</span>
                    @else
                        <span class="badge badge-muted">Checked out</span>
                    @endif
                </td>
            </tr>
        </table>

        @if ($visitor->isCheckedIn())
            <form method="POST" action="{{ route('web.visitors.check-out', $visitor) }}" style="margin-top:1rem;"
                  data-loading data-loading-label="Checking out…">
                @csrf
                @method('PATCH')
                <label for="time_out">Check-out time</label>
                <input id="time_out" type="time" name="time_out" value="{{ now()->format('H:i') }}">
                <button type="submit" class="btn btn-primary">Check out</button>
            </form>
        @endif
    </div>
</div>

@if (is_array($visitor->sanitation_checklist))
    <div class="card">
        <h3>Sanitation checklist</h3>
        <ul>
            @foreach ($visitor->sanitation_checklist as $key => $value)
                <li>{{ str_replace('_', ' ', ucfirst($key)) }}:
                    @if ($value)
                        <span class="text-success">Yes</span>
                    @else
                        <span class="text-danger">No</span>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
@endif

@if ($visitor->scanLogs->isNotEmpty())
    <div class="card">
        <h3>QR scan log</h3>
        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr><th>When</th><th>Action</th><th>By</th></tr>
                </thead>
                <tbody>
                    @foreach ($visitor->scanLogs->take(10) as $log)
                        <tr>
                            <td>{{ $log->created_at?->format('Y-m-d H:i') }}</td>
                            <td>{{ ucfirst(str_replace('_', ' ', $log->action)) }}</td>
                            <td>{{ $log->scanner?->name ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection
