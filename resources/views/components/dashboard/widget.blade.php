@props(['id', 'title', 'description' => null, 'icon' => 'chart', 'collapsed' => false, 'minimized' => false, 'span' => 'half', 'chart' => false])

@php
    $isCollapsed = $collapsed || $minimized;
    $spanClass = $span === 'full' ? 'dash-widget--full' : 'dash-widget--half';
@endphp

<div class="dash-widget {{ $spanClass }} {{ $chart ? 'dash-widget--chart' : '' }} {{ $isCollapsed ? 'is-collapsed' : '' }}"
     data-widget-id="{{ $id }}"
     data-widget-collapsed="{{ $isCollapsed ? '1' : '0' }}"
     data-widget-chart="{{ $chart ? '1' : '0' }}">
    <div class="dash-widget__header">
        <button type="button" class="dash-widget__drag" aria-label="Drag to reorder" title="Drag to reorder">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true"><circle cx="9" cy="6" r="1.5"/><circle cx="15" cy="6" r="1.5"/><circle cx="9" cy="12" r="1.5"/><circle cx="15" cy="12" r="1.5"/><circle cx="9" cy="18" r="1.5"/><circle cx="15" cy="18" r="1.5"/></svg>
        </button>
        <div class="dash-widget__heading">
            <span class="dash-widget__icon" aria-hidden="true">
                @include('partials.widget-icon', ['icon' => $icon])
            </span>
            <div class="dash-widget__text">
                <h2 class="dash-widget__title">{{ $title }}</h2>
                @if ($description)
                    <p class="dash-widget__desc">{{ $description }}</p>
                @endif
            </div>
        </div>
        <div class="dash-widget__actions">
            @unless ($chart)
                <button type="button" class="dash-widget__btn" data-widget-refresh title="Refresh widget data" aria-label="Refresh widget data">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 12a9 9 0 1 1-2.64-6.36"/>
                        <polyline points="21 3 21 9 15 9"/>
                    </svg>
                </button>
            @endunless
            <button type="button"
                    class="dash-widget__btn {{ $chart ? 'dash-widget__btn--toggle' : '' }}"
                    data-widget-collapse
                    title="{{ $isCollapsed ? 'Expand' : 'Collapse' }}"
                    aria-label="{{ $isCollapsed ? 'Expand widget' : 'Collapse widget' }}"
                    aria-expanded="{{ $isCollapsed ? 'false' : 'true' }}">
                @if ($chart)
                    <span class="dash-widget__toggle-label" data-collapse-label>{{ $isCollapsed ? 'Expand chart' : 'Collapse chart' }}</span>
                    <svg class="dash-widget__collapse-icon" viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                @else
                    <svg class="dash-widget__collapse-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                @endif
            </button>
        </div>
    </div>
    <div class="dash-widget__body">
        {{ $slot }}
    </div>
</div>
