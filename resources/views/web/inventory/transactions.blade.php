@extends('layouts.admin')

@section('title', 'Transactions — '.$item->name)

@section('content')
<div class="page-shell">
    <x-page.header
        :title="'Transactions — '.$item->name"
        subtitle="Stock-in and stock-out history for this inventory item."
    >
        <x-slot:actions>
            <a href="{{ route('web.inventory.show', $item) }}" class="btn btn-outline">Back to item</a>
        </x-slot:actions>
    </x-page.header>

    <div class="card">
        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr>
                        <x-table.row-number-header />
                        <th>Date</th>
                        <th>Type</th>
                        <th>Quantity</th>
                        <th>Stock after</th>
                        <th>Recorded by</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($transactions as $tx)
                        <tr>
                            <x-table.row-number :paginator="$transactions" :loop="$loop" />
                            <td>{{ $tx->created_at?->format('M j, Y g:i A') }}</td>
                            <td>
                                <span class="badge {{ $tx->type->value === 'stock_in' ? 'badge-success' : 'badge-warning' }}">
                                    {{ str_replace('_', ' ', $tx->type->value) }}
                                </span>
                            </td>
                            <td>{{ number_format($tx->quantity, 2) }}</td>
                            <td>{{ number_format($tx->stock_after, 2) }}</td>
                            <td>{{ $tx->recorder?->name ?? '—' }}</td>
                            <td class="cell-truncate">{{ $tx->remarks ?? '—' }}</td>
                        </tr>
                    @empty
                        <x-table.empty
                            :colspan="7"
                            title="No transactions yet"
                            message="Stock movements will appear here when stock-in or stock-out records are added."
                        />
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($transactions->hasPages())
            <div class="pagination-wrap">{{ $transactions->links() }}</div>
        @endif
    </div>
</div>
@endsection
