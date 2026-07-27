@extends('layouts.admin')

@section('title', 'Transactions — '.$item->name)

@section('content')
<div class="page-shell">
    <x-page.header
        :title="'History — '.$item->name"
        subtitle="Stock-in and stock-out history for this inventory item."
    >
        <x-slot:actions>
            <a href="{{ route('web.inventory.show', $item) }}" class="btn btn-outline">Back to item</a>
        </x-slot:actions>
    </x-page.header>

    <div class="card">
        <div class="list-filter-row">
            <form method="GET" class="filters filters--inline">
                <input type="hidden" name="per_page" value="{{ request('per_page', $transactions->perPage()) }}">
                <div class="field">
                    <label for="inv-tx-sort">Sort</label>
                    <select id="inv-tx-sort" name="direction" class="form-control" onchange="this.form.submit()">
                        <option value="desc" @selected($direction === 'desc')>Newest to oldest</option>
                        <option value="asc" @selected($direction === 'asc')>Oldest to newest</option>
                    </select>
                </div>
            </form>

            @if ($transactions->total() > 0)
                @include('partials.per-page-select', ['paginator' => $transactions])
            @endif
        </div>

        @if ($transactions->isEmpty())
            <div class="empty-state">
                <h3>No transactions yet</h3>
                <p>Stock movements will appear here when stock-in or stock-out records are added.</p>
            </div>
        @else
            <div class="inv-tx-list">
                @foreach ($transactions as $tx)
                    <x-inventory.transaction-card :transaction="$tx" :unit="$item->unit" />
                @endforeach
            </div>
        @endif

        @if ($transactions->hasPages())
            <div class="pagination-wrap">{{ $transactions->links() }}</div>
        @endif
    </div>
</div>
@endsection
