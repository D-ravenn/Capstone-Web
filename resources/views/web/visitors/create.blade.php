@extends('layouts.admin')

@section('title', 'Register Visitor — Riamel')

@push('styles')
<style>
.signature-field { margin: 1.25rem 0 0.5rem; }
.signature-field__head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    margin-bottom: 0.5rem;
}
.signature-field__head label { margin: 0; }
.signature-pad-wrap {
    border: 1.5px solid var(--border, #d4ddd6);
    border-radius: 12px;
    background: #fff;
    overflow: hidden;
    touch-action: none;
    -webkit-user-select: none;
    user-select: none;
}
.signature-pad-wrap.is-invalid { border-color: #c0392b; }
#visitor-signature-canvas {
    display: block;
    width: 100%;
    height: 180px;
    touch-action: none;
    cursor: crosshair;
}
.signature-hint {
    margin: 0.45rem 0 0;
    font-size: 0.85rem;
    color: var(--muted, #6b7c72);
}
@media (max-width: 640px) {
    #visitor-signature-canvas { height: 220px; }
}
</style>
@endpush

@section('content')
<x-page.header title="Register visitor">
    <x-slot:actions>
        <a href="{{ route('web.visitors.index') }}" class="btn btn-outline">Cancel</a>
        <button type="submit" form="visitor-register-form" class="btn btn-primary">Register &amp; generate QR</button>
    </x-slot:actions>
</x-page.header>

<div class="card" style="max-width:1180px;">
    <form id="visitor-register-form" method="POST" action="{{ route('web.visitors.store') }}" data-guard-unsaved data-loading data-loading-label="Registering visitor…">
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

        <div class="signature-field">
            <div class="signature-field__head">
                <label for="visitor-signature-canvas">Visitor signature <span class="text-danger">*</span></label>
                <button type="button" class="btn btn-outline btn-sm" id="visitor-signature-clear">Clear</button>
            </div>
            <div class="signature-pad-wrap @error('signature') is-invalid @enderror" id="visitor-signature-wrap">
                <canvas id="visitor-signature-canvas" width="800" height="220" aria-label="Signature pad"></canvas>
            </div>
            <input type="hidden" name="signature" id="visitor-signature-input" value="">
            @error('signature')
                <p class="text-danger" style="margin:0.4rem 0 0;">{{ $message }}</p>
            @else
                <p class="signature-hint">Ask the visitor to sign with their finger on this pad (works on phones).</p>
            @enderror
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const canvas = document.getElementById('visitor-signature-canvas');
    const input = document.getElementById('visitor-signature-input');
    const clearBtn = document.getElementById('visitor-signature-clear');
    const form = document.getElementById('visitor-register-form');
    const wrap = document.getElementById('visitor-signature-wrap');
    if (!canvas || !input || !form) return;

    const ctx = canvas.getContext('2d');
    let drawing = false;
    let hasInk = false;
    let lastX = 0;
    let lastY = 0;

    function resizeCanvas() {
        const ratio = window.devicePixelRatio || 1;
        const rect = canvas.getBoundingClientRect();
        const w = Math.max(1, Math.floor(rect.width));
        const h = Math.max(1, Math.floor(rect.height));
        canvas.width = w * ratio;
        canvas.height = h * ratio;
        ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, w, h);
        ctx.strokeStyle = '#1a2e24';
        ctx.lineWidth = 2.5;
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
        hasInk = false;
        input.value = '';
    }

    function pointFromEvent(e) {
        const rect = canvas.getBoundingClientRect();
        const src = e.touches && e.touches[0] ? e.touches[0] : e;
        return {
            x: src.clientX - rect.left,
            y: src.clientY - rect.top,
        };
    }

    function startDraw(e) {
        e.preventDefault();
        drawing = true;
        const p = pointFromEvent(e);
        lastX = p.x;
        lastY = p.y;
    }

    function moveDraw(e) {
        if (!drawing) return;
        e.preventDefault();
        const p = pointFromEvent(e);
        ctx.beginPath();
        ctx.moveTo(lastX, lastY);
        ctx.lineTo(p.x, p.y);
        ctx.stroke();
        lastX = p.x;
        lastY = p.y;
        hasInk = true;
        wrap.classList.remove('is-invalid');
    }

    function endDraw(e) {
        if (!drawing) return;
        e.preventDefault();
        drawing = false;
        if (hasInk) {
            input.value = canvas.toDataURL('image/png');
        }
    }

    canvas.addEventListener('mousedown', startDraw);
    canvas.addEventListener('mousemove', moveDraw);
    canvas.addEventListener('mouseup', endDraw);
    canvas.addEventListener('mouseleave', endDraw);
    canvas.addEventListener('touchstart', startDraw, { passive: false });
    canvas.addEventListener('touchmove', moveDraw, { passive: false });
    canvas.addEventListener('touchend', endDraw, { passive: false });
    canvas.addEventListener('touchcancel', endDraw, { passive: false });

    clearBtn?.addEventListener('click', function () {
        resizeCanvas();
        wrap.classList.remove('is-invalid');
    });

    form.addEventListener('submit', function (e) {
        if (!hasInk) {
            e.preventDefault();
            e.stopImmediatePropagation();
            wrap.classList.add('is-invalid');
            wrap.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return false;
        }
        input.value = canvas.toDataURL('image/png');
    }, true);

    window.addEventListener('resize', function () {
        if (!hasInk) resizeCanvas();
    });

    resizeCanvas();
})();
</script>
@endpush
