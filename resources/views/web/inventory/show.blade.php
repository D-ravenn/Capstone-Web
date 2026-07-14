@extends('layouts.admin')

@section('title', $item->name.' — Inventory')

@section('content')
<div class="page-header">
    <div>
        <h1>{{ $item->name }}</h1>
        <p class="muted" style="margin:0;">
            {{ ucfirst($item->category->value) }}
            · Reorder at {{ number_format($item->reorder_level, 2) }} {{ $item->unit }}
            @if ($item->critical_level !== null)
                · Critical at {{ number_format($item->critical_level, 2) }} {{ $item->unit }}
            @endif
            @if ($item->expires_at)
                · Expires {{ $item->expires_at->toDateString() }}
            @endif
        </p>
    </div>
    <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
        <a href="{{ route('web.inventory.index') }}" class="btn btn-outline">Back</a>
        <a href="{{ route('web.inventory.edit', $item) }}" class="btn btn-secondary">Edit item</a>
        <a href="{{ route('web.inventory.transactions', $item) }}" class="btn btn-secondary">Transactions</a>
    </div>
</div>

<div class="stats">
    <div class="stat-card">
        <p class="label">Current stock</p>
        <p class="value">{{ number_format($item->current_stock, 2) }} <span style="font-size:1rem;">{{ $item->unit }}</span></p>
    </div>
    <div class="stat-card">
        <p class="label">Status</p>
        <p class="value" style="font-size:1.25rem;">
            @if ($item->isCriticalStock())
                <span class="badge badge-danger">Critical stock</span>
            @elseif ($item->isLowStock())
                <span class="badge badge-warning">Low stock</span>
            @else
                <span class="badge badge-success">OK</span>
            @endif
        </p>
    </div>
    <div class="stat-card">
        <p class="label">Expiry</p>
        <p class="value" style="font-size:1.1rem;">
            @if ($item->expires_at)
                {{ $item->expires_at->toDateString() }}
                @php $days = $item->daysUntilExpiry(); @endphp
                @if ($days !== null && $days <= 30)
                    <span class="badge badge-warning">{{ $days }} day(s)</span>
                @endif
            @else
                —
            @endif
        </p>
    </div>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:1rem;">
    <div class="card">
        <h3>Stock in</h3>
        <form method="POST" action="{{ route('web.inventory.stock-in', $item) }}">
            @csrf
            <label for="qty_in">Quantity</label>
            <input id="qty_in" type="number" step="0.01" min="0.01" name="quantity" required>
            <label for="remarks_in">Remarks</label>
            <input id="remarks_in" type="text" name="remarks">
            <button type="submit" class="btn btn-primary" style="margin-top:0.75rem;">Add stock</button>
        </form>
    </div>
    <div class="card">
        <h3>Stock out</h3>
        <form method="POST" action="{{ route('web.inventory.stock-out', $item) }}"
              data-confirm-title="Remove stock?"
              data-confirm-message="Confirm stock removal from inventory. This action is recorded in the audit trail."
              data-confirm-ok="Remove stock"
              data-confirm-danger>
            @csrf
            <label for="qty_out">Quantity</label>
            <input id="qty_out" type="number" step="0.01" min="0.01" name="quantity" required>
            <label for="remarks_out">Remarks</label>
            <input id="remarks_out" type="text" name="remarks">
            <button type="submit" class="btn btn-danger" style="margin-top:0.75rem;">Deduct stock</button>
        </form>
    </div>
</div>

@if ($item->description)
    <div class="card">
        <h3>Description</h3>
        <p>{{ $item->description }}</p>
    </div>
@endif
@endsection
