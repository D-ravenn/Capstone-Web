@extends('layouts.admin')

@section('title', 'Inventory — Riamel')

@section('content')
<div class="page-shell">
    <x-page.header
        title="Inventory"
        subtitle="Monitor feed, medicine, and supply stock levels across the farm."
    >
        <x-slot:actions>
            <a href="{{ route('web.inventory.create') }}" class="btn btn-primary">
                <x-icon.plus />
                Add item
            </a>
        </x-slot:actions>
    </x-page.header>

    <div class="card">
        <div class="list-filter-row">
            <form method="GET" class="filters filters--inline">
                <input type="hidden" name="per_page" value="{{ request('per_page', $items->perPage()) }}">
                <div class="field">
                    <label for="inv-search">Search</label>
                    <input type="search" id="inv-search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search items…" class="form-control">
                </div>
                <div class="field">
                    <label for="inv-category">Category</label>
                    <select id="inv-category" name="category" class="form-control">
                        <option value="">All categories</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->value }}" @selected(($filters['category'] ?? '') === $category->value)>{{ ucfirst($category->value) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field field--filter-check">
                    <div class="form-check">
                        <input type="checkbox" name="low_stock" value="1" id="low_stock" @checked(!empty($filters['low_stock']))>
                        <label for="low_stock">Low stock only</label>
                    </div>
                </div>
                <div class="field field--filter-check">
                    <div class="form-check">
                        <input type="checkbox" name="expiring" value="1" id="expiring" @checked(!empty($filters['expiring']))>
                        <label for="expiring">Expiring ≤30 days</label>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Apply filters</button>
                @if (array_filter($filters ?? []))
                    <a href="{{ route('web.inventory.index') }}" class="btn btn-outline" data-confirm-reset-filters>Reset</a>
                @endif
            </form>

            @if ($items->total() > 0)
                @include('partials.per-page-select', ['paginator' => $items])
            @endif
        </div>

        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr>
                        <x-table.row-number-header />
                        <th>Name</th>
                        <th>Category</th>
                        <th>Stock</th>
                        <th>Reorder / Critical</th>
                        <th>Expiry</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $item)
                        <tr>
                            <x-table.row-number :paginator="$items" :loop="$loop" />
                            <td>
                                <a href="{{ route('web.inventory.show', $item) }}">{{ $item->name }}</a>
                                @if ($item->isCriticalStock())
                                    <span class="badge badge-danger">Critical</span>
                                @elseif ($item->isLowStock())
                                    <span class="badge badge-warning">Low</span>
                                @endif
                            </td>
                            <td>{{ ucfirst($item->category->value) }}</td>
                            <td>{{ number_format($item->current_stock, 2) }} {{ $item->unit }}</td>
                            <td>
                                {{ number_format($item->reorder_level, 2) }}
                                @if ($item->critical_level !== null)
                                    / {{ number_format($item->critical_level, 2) }}
                                @endif
                            </td>
                            <td>
                                @if ($item->expires_at)
                                    {{ $item->expires_at->toDateString() }}
                                    @php $days = $item->daysUntilExpiry(); @endphp
                                    @if ($days !== null && $days <= 30)
                                        <span class="badge badge-warning">{{ $days }}d</span>
                                    @endif
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                <div class="table-actions">
                                    <a href="{{ route('web.inventory.show', $item) }}" class="btn btn-outline btn-sm">View</a>
                                    <a href="{{ route('web.inventory.edit', $item) }}" class="btn btn-outline btn-sm">Edit</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <x-table.empty
                            :colspan="7"
                            title="No inventory items found"
                            message="Add feed, medicine, or supply items to start tracking stock levels."
                        >
                            <x-slot:action>
                                <a href="{{ route('web.inventory.create') }}" class="btn btn-primary btn-sm">
                                    <x-icon.plus />
                                    Add item
                                </a>
                            </x-slot:action>
                        </x-table.empty>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
