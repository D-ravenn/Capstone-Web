@extends('layouts.admin')

@section('title', 'Revenue & Finance — Riamel')

@section('content')
@php
    $fmt = fn ($n) => '₱'.number_format($n, 2);
@endphp

<div class="page-shell">
<div class="page-header">
    <div>
        <h1>Revenue &amp; Finance</h1>
        <p class="page-subtitle">Vitarich harvest revenue, chicken manure sales, operational expenses, and estimated profit — not full accounting.</p>
    </div>
    <div class="page-toolbar">
        <a href="{{ route('web.finance.create-revenue') }}" class="btn btn-primary btn-sm">
            <x-icon.plus />
            Record revenue
        </a>
        <a href="{{ route('web.finance.create-expense') }}" class="btn btn-outline btn-sm">
            <x-icon.plus />
            Record expense
        </a>
    </div>
</div>

<p class="vitarich-banner">
    Chicks supplied by <strong>Vitarich</strong>. Harvested birds are sold back to Vitarich (weight-based revenue).
    Chicken manure is sold to <strong>external buyers</strong> — never associated with Vitarich.
</p>

<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-body">
            <p class="kpi-label">Total revenue</p>
            <p class="kpi-value">{{ $fmt($summary['total_revenue']) }}</p>
        </div>
    </div>
    <div class="kpi-card">
        <div class="kpi-body">
            <p class="kpi-label">Vitarich revenue</p>
            <p class="kpi-value">{{ $fmt($summary['vitarich_sales']) }}</p>
        </div>
    </div>
    <div class="kpi-card">
        <div class="kpi-body">
            <p class="kpi-label">Manure revenue</p>
            <p class="kpi-value">{{ $fmt($summary['manure_sales']) }}</p>
        </div>
    </div>
    <div class="kpi-card">
        <div class="kpi-body">
            <p class="kpi-label">Operational expenses</p>
            <p class="kpi-value">{{ $fmt($summary['total_expenses']) }}</p>
        </div>
    </div>
    <div class="kpi-card">
        <div class="kpi-body">
            <p class="kpi-label">Estimated net profit</p>
            <p class="kpi-value" style="color:{{ ($summary['net_profit'] ?? 0) >= 0 ? '#2e7d32' : '#c62828' }}">{{ $fmt($summary['net_profit']) }}</p>
        </div>
    </div>
</div>

<div class="analytics-row">
    <div class="card chart-card">
        <h2 style="margin:0 0 1rem;font-size:1.1rem;">Monthly income &amp; expenses</h2>
        <div class="chart-wrap">
            <canvas id="finance-trend-chart" aria-label="Monthly financial trends"></canvas>
        </div>
    </div>
    <div class="card chart-card">
        <h2 style="margin:0 0 1rem;font-size:1.1rem;">Profit trend</h2>
        <div class="chart-wrap">
            <canvas id="finance-profit-chart" aria-label="Monthly profit trend"></canvas>
        </div>
    </div>
    <div class="card chart-card">
        <h2 style="margin:0 0 1rem;font-size:1.1rem;">Manure sales trend</h2>
        <div class="chart-wrap">
            <canvas id="finance-manure-chart" aria-label="Monthly manure revenue trend"></canvas>
        </div>
    </div>
</div>

<div class="card">
    <div class="list-filter-row">
        <form method="GET" class="filters filters--inline">
            <input type="hidden" name="per_page" value="{{ request('per_page', $transactions->perPage()) }}">
            <div class="field">
                <label>From</label>
                <input type="date" name="date_from" value="{{ $filters['date_from'] ?? $summary['period_from'] }}">
            </div>
            <div class="field">
                <label>To</label>
                <input type="date" name="date_to" value="{{ $filters['date_to'] ?? $summary['period_to'] }}">
            </div>
            <div class="field">
                <label>Type</label>
                <select name="entry_type">
                    <option value="">All</option>
                    <option value="revenue" @selected(($filters['entry_type'] ?? '') === 'revenue')>Revenue</option>
                    <option value="expense" @selected(($filters['entry_type'] ?? '') === 'expense')>Expense</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Filter</button>
        </form>

        @if ($transactions->total() > 0)
            @include('partials.per-page-select', ['paginator' => $transactions])
        @endif
    </div>

    <div class="table-wrap">
        <table class="data">
            <thead>
                <tr>
                    <x-table.row-number-header />
                    <th>Date</th>
                    <th>Type</th>
                    <th>Category</th>
                    <th>Amount</th>
                    <th>Buyer / details</th>
                    <th>Batch</th>
                    <th>By</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($transactions as $tx)
                    <tr>
                        <x-table.row-number :paginator="$transactions" :loop="$loop" />
                        <td>{{ $tx->transaction_date?->format('M j, Y') }}</td>
                        <td>
                            <span class="badge {{ $tx->entry_type->value === 'revenue' ? 'badge-success' : 'badge-warning' }}">
                                {{ ucfirst($tx->entry_type->value) }}
                            </span>
                        </td>
                        <td>{{ $tx->categoryLabel() }}</td>
                        <td>{{ $fmt($tx->amount) }}</td>
                        <td>
                            @if ($tx->buyer_name)
                                <strong>{{ $tx->buyer_name }}</strong>
                                @if ($tx->quantity)
                                    · {{ $tx->quantity }} @ {{ $tx->unit_price ? $fmt($tx->unit_price) : '—' }}
                                @endif
                                <br>
                            @endif
                            {{ $tx->description ?? '—' }}
                        </td>
                        <td>{{ $tx->batch?->batch_code ?? '—' }}</td>
                        <td>{{ $tx->recorder?->name }}</td>
                    </tr>
                @empty
                    <x-table.empty
                        :colspan="8"
                        title="No financial transactions in this period"
                        message="Record poultry sales, manure revenue, or operational expenses to build financial summaries."
                    />
                @endforelse
            </tbody>
        </table>
    </div>
</div>
</div>
@endsection

@push('scripts')
<script>
    window.RiamelFinance = { trends: @json($monthlyTrends) };
</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" defer></script>
<script src="{{ asset('js/finance-charts-v4.js') }}" defer></script>
@endpush
