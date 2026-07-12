@php $tasks = $summary['todays_tasks'] ?? []; @endphp
@if (count($tasks) > 0)
    <ul class="task-list">
        @foreach ($tasks as $task)
            <li class="task-list__item task-list__item--{{ $task['priority'] ?? 'informational' }}">
                <span class="task-list__badge">{{ ucfirst($task['priority'] ?? 'info') }}</span>
                @if (!empty($task['url']))
                    <a href="{{ $task['url'] }}" class="task-list__label">{{ $task['label'] }}</a>
                @else
                    <span class="task-list__label">{{ $task['label'] }}</span>
                @endif
            </li>
        @endforeach
    </ul>
@else
    <p class="muted">No pending tasks for today. Operations are up to date.</p>
@endif
