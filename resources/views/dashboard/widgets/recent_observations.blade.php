<div class="table-wrap">
    <table class="data data--compact">
        <thead>
            <tr>
                <th>Date</th>
                <th>Type</th>
                <th>Details</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($summary['recent_monitoring'] ?? [] as $entry)
                <tr>
                    <td>{{ \Illuminate\Support\Carbon::parse($entry['record_date'])->format('M j') }}</td>
                    <td><span class="badge badge-info">{{ $entry['label'] ?? 'Record' }}</span></td>
                    <td>{{ $entry['description'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" class="muted">No recent observations or monitoring records.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
