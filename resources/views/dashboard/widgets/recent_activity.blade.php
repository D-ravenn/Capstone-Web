<ul class="activity-timeline">
    @forelse ($summary['recent_activity'] ?? [] as $entry)
        <li class="activity-timeline__item activity-timeline__item--{{ $entry['type'] ?? 'audit' }}">
            <span class="activity-timeline__dot" aria-hidden="true"></span>
            <div class="activity-timeline__body">
                <p>{{ $entry['description'] }}</p>
                @if (!empty($entry['occurred_at']))
                    <time datetime="{{ $entry['occurred_at'] }}">{{ \Illuminate\Support\Carbon::parse($entry['occurred_at'])->diffForHumans() }}</time>
                @endif
            </div>
        </li>
    @empty
        <li class="muted">No recent activity recorded yet.</li>
    @endforelse
</ul>
