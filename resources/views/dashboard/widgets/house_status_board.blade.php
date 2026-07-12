@if (count($summary['house_status_board'] ?? []) > 0)
    <div class="house-grid">
        @foreach ($summary['house_status_board'] ?? [] as $row)
            <article class="house-card">
                <div class="house-card-header">
                    <h3>{{ $row['house'] }}</h3>
                    <span class="badge {{ $row['status'] === 'critical' ? 'badge-danger' : ($row['status'] === 'warning' ? 'badge-warning' : 'badge-success') }}">
                        {{ ucfirst($row['status']) }}
                    </span>
                </div>
                <dl class="house-meta">
                    <dt>Batch</dt><dd><a href="{{ route('web.poultry-batches.show', $row['batch_id']) }}">{{ $row['batch_code'] }}</a></dd>
                    <dt>Age</dt><dd>{{ $row['age_days'] }} days</dd>
                    <dt>Birds alive</dt><dd>{{ number_format($row['birds_alive']) }}</dd>
                </dl>
            </article>
        @endforeach
    </div>
@else
    <x-empty-state title="No active batches" message="Start a new batch to see house status here." />
@endif
