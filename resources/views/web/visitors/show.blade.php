@extends('layouts.admin')

@section('title', $visitor->visitor_name.' — Visitor')

@push('styles')
<style>
.checkout-time-box {
    margin-top: 0;
    padding: 0.9rem 1rem;
    border: 1px solid var(--border, #d4ddd6);
    border-radius: 12px;
    background: #f8faf8;
}
.checkout-time-box__label {
    margin: 0;
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: var(--muted, #6b7c72);
}
.checkout-time-box__value {
    margin: 0.35rem 0 0;
    font-size: 1.45rem;
    font-weight: 800;
    letter-spacing: -0.02em;
    color: var(--text, #1a2e24);
    font-variant-numeric: tabular-nums;
}
.checkout-time-box__hint {
    margin: 0.35rem 0 0;
    font-size: 0.85rem;
    color: var(--muted, #6b7c72);
}
.checkout-time-box__adjust {
    display: flex;
    flex-wrap: wrap;
    gap: 0.65rem;
    align-items: end;
    margin-top: 0.85rem;
}
.checkout-time-box__adjust label {
    margin: 0 0 0.25rem;
    font-size: 0.8rem;
}
.checkout-time-box__adjust select {
    min-width: 5.5rem;
    margin: 0;
}
.visitor-details-card .sanitation-block {
    margin-top: 1rem;
    padding-top: 1rem;
    border-top: 1px solid var(--border, #d4ddd6);
}
.visitor-details-card .sanitation-block h3 {
    margin: 0 0 0.65rem;
    font-size: 0.95rem;
}
.visitor-details-card .sanitation-block ul {
    margin: 0;
    padding-left: 1.15rem;
}
.visitor-pass-card .signature-block {
    margin-top: 1rem;
}
.visitor-pass-card .signature-block h3 {
    margin: 0 0 0.65rem;
    font-size: 0.95rem;
}
.signature-preview {
    display: block;
    width: 100%;
    max-width: none;
    border: 1px solid var(--border, #d4ddd6);
    border-radius: 12px;
    background: #fff;
    padding: 0.75rem;
    text-decoration: none;
    color: inherit;
    transition: box-shadow 0.2s ease, border-color 0.2s ease;
}
.signature-preview:hover,
.signature-preview:focus-visible {
    border-color: #16a34a;
    box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.18);
    outline: none;
}
.signature-preview img {
    display: block;
    width: 100%;
    height: auto;
    min-height: 80px;
    background: #fff;
}
.signature-preview__hint {
    margin: 0.55rem 0 0;
    font-size: 0.85rem;
    color: var(--muted, #6b7c72);
}
.signature-lightbox {
    position: fixed;
    inset: 0;
    z-index: 1200;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 1.25rem;
    background: rgba(15, 23, 20, 0.72);
}
.signature-lightbox.is-open { display: flex; }
.signature-lightbox__panel {
    position: relative;
    width: min(920px, 100%);
    max-height: min(90vh, 820px);
    overflow: auto;
    background: #fff;
    border-radius: 16px;
    padding: 1rem 1rem 1.15rem;
    box-shadow: 0 24px 48px rgba(0, 0, 0, 0.28);
}
.signature-lightbox__panel img {
    display: block;
    width: 100%;
    height: auto;
    background: #fff;
}
.signature-lightbox__close {
    position: absolute;
    top: 0.65rem;
    right: 0.65rem;
}
</style>
@endpush

@section('content')
<x-page.header title="Visitor details">
    <x-slot:actions>
        <a href="{{ route('web.visitors.index') }}" class="btn btn-outline">Back</a>
        @if ($visitor->isCheckedIn())
            <button type="button" id="visitor-checkout-btn" class="btn btn-primary">Check out</button>
        @endif
    </x-slot:actions>
</x-page.header>

@if ($visitor->isCheckedIn())
    <form id="visitor-checkout-form" method="POST" action="{{ route('web.visitors.check-out', $visitor) }}"
          data-loading data-loading-label="Checking out…" hidden>
        @csrf
        @method('PATCH')
        <input type="hidden" name="time_out" id="checkout-time-out" value="{{ now()->format('H:i') }}">
    </form>

    <div id="checkout-confirm-host" hidden>
        <div class="checkout-time-box" data-checkout-clock>
            <p class="checkout-time-box__label">Check-out time</p>
            <p class="checkout-time-box__value" id="checkout-time-display">--:--</p>
            <p class="checkout-time-box__hint">Using this device’s current time. Change only if needed.</p>
            <div class="checkout-time-box__adjust">
                <div>
                    <label for="checkout-hour">Hour</label>
                    <select id="checkout-hour" form="visitor-checkout-form" aria-label="Check-out hour">
                        @for ($h = 0; $h < 24; $h++)
                            <option value="{{ sprintf('%02d', $h) }}">{{ sprintf('%02d', $h) }}</option>
                        @endfor
                    </select>
                </div>
                <div>
                    <label for="checkout-minute">Minute</label>
                    <select id="checkout-minute" form="visitor-checkout-form" aria-label="Check-out minute">
                        @for ($m = 0; $m < 60; $m++)
                            <option value="{{ sprintf('%02d', $m) }}">{{ sprintf('%02d', $m) }}</option>
                        @endfor
                    </select>
                </div>
            </div>
        </div>
    </div>
@endif

@php($signatureUrl = $visitor->signatureUrl())

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:1rem;">
    <div class="card visitor-pass-card">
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

        @if ($signatureUrl)
            <div class="signature-block">
                <h3>Visitor signature</h3>
                <a href="{{ $signatureUrl }}" class="signature-preview" id="visitor-signature-open" aria-label="View full signature">
                    <img src="{{ $signatureUrl }}" alt="Visitor signature">
                    <p class="signature-preview__hint">Tap or click to view full size</p>
                </a>
            </div>
        @endif
    </div>

    <div class="card visitor-details-card">
        <h3>Visit details</h3>
        <table class="data">
            <tr><th>Visitor name</th><td>{{ $visitor->visitor_name }}</td></tr>
            <tr><th>Purpose</th><td>{{ $visitor->purpose }}</td></tr>
            <tr><th>Vehicle</th><td>{{ $visitor->vehicle_info ?? '—' }}</td></tr>
            <tr><th>Date</th><td>{{ $visitor->visit_date?->format('Y-m-d') }}</td></tr>
            <tr><th>Time in</th><td>{{ substr((string)$visitor->time_in, 0, 5) }}</td></tr>
            <tr>
                <th>Time out</th>
                <td>{{ $visitor->time_out ? substr((string) $visitor->time_out, 0, 5) : '—' }}</td>
            </tr>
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

        @if (is_array($visitor->sanitation_checklist))
            <div class="sanitation-block">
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
    </div>
</div>

@if ($signatureUrl)
    <div class="signature-lightbox" id="visitor-signature-lightbox" hidden>
        <div class="signature-lightbox__panel" role="dialog" aria-modal="true" aria-label="Visitor signature">
            <button type="button" class="btn btn-outline btn-sm signature-lightbox__close" id="visitor-signature-close">Close</button>
            <img src="{{ $signatureUrl }}" alt="Visitor signature full size">
        </div>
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

@push('scripts')
<script>
(function () {
    const form = document.getElementById('visitor-checkout-form');
    const checkoutBtn = document.getElementById('visitor-checkout-btn');
    const host = document.getElementById('checkout-confirm-host');
    const clockBox = host?.querySelector('[data-checkout-clock]');
    const hidden = document.getElementById('checkout-time-out');
    const hourSelect = document.getElementById('checkout-hour');
    const minuteSelect = document.getElementById('checkout-minute');
    const display = document.getElementById('checkout-time-display');
    let manualOverride = false;
    let tickTimer = null;

    function pad(n) {
        return String(n).padStart(2, '0');
    }

    function formatDisplay(date) {
        return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    }

    function applyTime(date, fromDevice) {
        const h = pad(date.getHours());
        const m = pad(date.getMinutes());
        if (hourSelect) hourSelect.value = h;
        if (minuteSelect) minuteSelect.value = m;
        if (hidden) hidden.value = h + ':' + m;
        if (display) {
            display.textContent = fromDevice
                ? formatDisplay(date) + ' (device)'
                : h + ':' + m;
        }
    }

    function syncFromSelects() {
        if (!hourSelect || !minuteSelect || !hidden) return;
        hidden.value = hourSelect.value + ':' + minuteSelect.value;
        if (display) display.textContent = hidden.value;
    }

    function startClock() {
        manualOverride = false;
        applyTime(new Date(), true);
        clearInterval(tickTimer);
        tickTimer = setInterval(function () {
            if (!manualOverride) applyTime(new Date(), true);
        }, 15000);
    }

    function stopClock() {
        clearInterval(tickTimer);
        tickTimer = null;
    }

    hourSelect?.addEventListener('change', function () {
        manualOverride = true;
        syncFromSelects();
    });
    minuteSelect?.addEventListener('change', function () {
        manualOverride = true;
        syncFromSelects();
    });

    checkoutBtn?.addEventListener('click', function () {
        if (!form || !clockBox) return;

        startClock();

        const open = window.RiamelConfirm && window.RiamelConfirm.open
            ? window.RiamelConfirm.open
            : null;

        if (!open) {
            if (window.confirm('Check out this visitor now?')) {
                if (!manualOverride) applyTime(new Date(), true);
                else syncFromSelects();
                form.submit();
            }
            return;
        }

        open({
            title: 'Check out visitor?',
            message: 'Confirm the check-out time, then proceed.',
            okLabel: 'Check out',
            cancelLabel: 'Cancel',
            extra: clockBox,
            extraHost: host,
        }).then(function (ok) {
            stopClock();
            if (!ok) return;
            if (!manualOverride) applyTime(new Date(), true);
            else syncFromSelects();
            form.submit();
        });
    });

    const openBtn = document.getElementById('visitor-signature-open');
    const lightbox = document.getElementById('visitor-signature-lightbox');
    const closeBtn = document.getElementById('visitor-signature-close');

    function openLightbox(e) {
        if (!lightbox) return;
        e.preventDefault();
        lightbox.hidden = false;
        lightbox.classList.add('is-open');
    }

    function closeLightbox() {
        if (!lightbox) return;
        lightbox.classList.remove('is-open');
        lightbox.hidden = true;
    }

    openBtn?.addEventListener('click', openLightbox);
    closeBtn?.addEventListener('click', closeLightbox);
    lightbox?.addEventListener('click', function (e) {
        if (e.target === lightbox) closeLightbox();
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeLightbox();
    });
})();
</script>
@endpush
