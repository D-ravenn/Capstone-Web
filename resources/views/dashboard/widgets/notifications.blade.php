@php
    $groups = [
        'critical' => ['label' => 'Critical', 'class' => 'danger', 'items' => $notificationsByPriority['critical'] ?? collect()],
        'warning' => ['label' => 'Warnings', 'class' => 'warning', 'items' => $notificationsByPriority['warning'] ?? collect()],
        'informational' => ['label' => 'Information', 'class' => 'info', 'items' => $notificationsByPriority['informational'] ?? collect()],
    ];
    $summaryAlerts = collect($summary['alerts'] ?? []);
@endphp

@foreach ($groups as $key => $group)
    @php
        $inlineAlerts = $summaryAlerts->where('priority', $key === 'informational' ? 'info' : $key);
        $hasItems = $group['items']->isNotEmpty() || $inlineAlerts->isNotEmpty();
    @endphp
    <section class="notif-priority-group">
        <h3 class="notif-priority-group__title">{{ $group['label'] }}</h3>
        @if ($hasItems)
            <ul class="notif-priority-list">
                @foreach ($inlineAlerts as $alert)
                    <li>
                        <span class="badge badge-{{ $group['class'] }}">{{ ucfirst($alert['priority'] ?? $key) }}</span>
                        {{ $alert['message'] }}
                    </li>
                @endforeach
                @foreach ($group['items'] as $notification)
                    <li class="{{ $notification->isRead() ? 'is-read' : '' }}">
                        <strong>{{ $notification->title }}</strong>
                        <p>{{ $notification->message }}</p>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="muted notif-priority-empty">No {{ strtolower($group['label']) }} alerts.</p>
        @endif
    </section>
@endforeach

<p style="margin-top:1rem;">
    <a href="{{ route('web.notifications.index') }}" class="btn btn-outline btn-sm">View all notifications</a>
</p>
