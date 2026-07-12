@php
    $meta = $widgetMeta[$widget['id']] ?? [
        'title' => ucfirst(str_replace('_', ' ', $widget['id'])),
        'description' => null,
        'icon' => 'chart',
        'span' => 'half',
    ];
@endphp
<x-dashboard.widget
    :id="$widget['id']"
    :title="$meta['title']"
    :description="$meta['description']"
    :icon="$meta['icon']"
    :collapsed="$widget['collapsed']"
    :minimized="$widget['minimized']"
    :span="$meta['span'] ?? 'half'"
    :chart="$meta['chart'] ?? false">

    @include('dashboard.widgets.'.$widget['id'], [
        'summary' => $summary,
        'notificationsByPriority' => $notificationsByPriority,
        'recentNotifications' => $recentNotifications,
        'user' => $user,
    ])

</x-dashboard.widget>
