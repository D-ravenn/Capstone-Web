<ul class="stock-alert-list">
    @forelse ($summary['low_stock_items'] ?? [] as $item)
        <li class="stock-alert-item">
            <span><a href="{{ route('web.inventory.show', $item['id']) }}">{{ $item['name'] }}</a></span>
            <span>{{ number_format($item['current_stock'], 1) }} {{ $item['unit'] }}
                <span class="badge {{ ($item['is_critical'] ?? false) ? 'badge-danger' : 'badge-warning' }}">{{ ($item['is_critical'] ?? false) ? 'Critical' : 'Low' }}</span>
            </span>
        </li>
    @empty
        <li class="muted">All stock levels are OK.</li>
    @endforelse
</ul>
