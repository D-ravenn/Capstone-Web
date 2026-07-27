@extends('layouts.admin')

@section('title', $item->name.' — Inventory')

@section('content')
@php
    $formatStock = static function (float $value): string {
        if (fmod($value, 1.0) === 0.0) {
            return number_format($value, 0);
        }

        return rtrim(rtrim(number_format($value, 2), '0'), '.');
    };
@endphp

<div class="page-shell">
    <x-page.header
        :title="$item->name"
        :subtitle="ucfirst($item->category->value)
            .' · Reorder at '.$formatStock((float) $item->reorder_level).' '.$item->unit
            .($item->critical_level !== null ? ' · Critical at '.$formatStock((float) $item->critical_level).' '.$item->unit : '')
            .($item->expires_at ? ' · Expires '.$item->expires_at->toDateString() : '')"
    >
        <x-slot:actions>
            <a href="{{ route('web.inventory.index') }}" class="btn btn-outline">Back</a>
            <a href="{{ route('web.inventory.edit', $item) }}" class="btn btn-secondary">Edit item</a>
            <a href="{{ route('web.inventory.transactions', $item) }}" class="btn btn-secondary">History</a>
        </x-slot:actions>
    </x-page.header>

    <div class="stats">
        <div class="stat-card">
            <p class="label">Current stock</p>
            <p class="value">
                {{ $formatStock((float) $item->current_stock) }}
                /
                {{ $formatStock((float) $item->recorded_stock) }}
                <span style="font-size:1rem;">{{ $item->unit }}</span>
            </p>
        </div>
        <div class="stat-card">
            <p class="label">Status</p>
            <p class="value" style="font-size:1.25rem;">
                @if ($item->isCriticalStock())
                    <span class="badge badge-danger">Critical stock</span>
                @elseif ($item->isLowStock())
                    <span class="badge badge-warning">Low stock</span>
                @else
                    <span class="badge badge-success">In stock</span>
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
        <div class="card" id="stock-in">
            <h3>Stock in</h3>
            <form method="POST" action="{{ route('web.inventory.stock-in', $item) }}"
                  data-confirm-title="Stock In"
                  data-confirm-message="Add stock to {{ $item->name }}?"
                  data-confirm-ok="Continue">
                @csrf
                <label for="qty_in">Quantity</label>
                <input id="qty_in" type="number" step="0.01" min="0.01" name="quantity" required>
                <label for="remarks_in">Remarks</label>
                <input id="remarks_in" type="text" name="remarks">
                <button type="submit" class="btn btn-primary" style="margin-top:0.75rem;">Add stock</button>
            </form>
        </div>
        <div class="card" id="stock-out">
            <h3>Stock out</h3>
            <form method="POST" action="{{ route('web.inventory.stock-out', $item) }}"
                  data-confirm-title="Stock Out"
                  data-confirm-message="Deduct stock from {{ $item->name }}?"
                  data-confirm-ok="Continue"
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

    <div class="card" style="margin-top:1rem;">
        <div class="inv-tx-section-header">
            <h3>Recent history</h3>
            <a href="{{ route('web.inventory.transactions', $item) }}" class="btn btn-outline btn-sm">View all</a>
        </div>
        @if ($recentTransactions->isEmpty())
            <div class="empty-state">
                <h3>No transactions yet</h3>
                <p>Stock movements will appear here when stock-in or stock-out records are added.</p>
            </div>
        @else
            <div class="inv-tx-list">
                @foreach ($recentTransactions as $tx)
                    <x-inventory.transaction-card :transaction="$tx" :unit="$item->unit" />
                @endforeach
            </div>
        @endif
    </div>

    @if ($item->description)
        <div class="card" style="margin-top:1rem;">
            <h3>Description</h3>
            <p>{{ $item->description }}</p>
        </div>
    @endif
</div>
@endsection
