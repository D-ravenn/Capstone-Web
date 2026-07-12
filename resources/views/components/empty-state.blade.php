@props(['title' => 'No records found', 'message' => 'Try adjusting your filters or add a new record.'])

<div class="empty-state">
    <div class="empty-state-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" stroke-width="1.5"><path d="M4 7h16M4 12h16M4 17h10"/></svg>
    </div>
    <h3>{{ $title }}</h3>
    <p class="empty-state-message">{{ $message }}</p>
    @if (isset($action))
        <div class="empty-state-action">{{ $action }}</div>
    @endif
</div>
