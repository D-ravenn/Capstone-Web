@props([
    'title',
    'subtitle' => null,
])

<div {{ $attributes->class(['page-header', 'page-header--toolbar', 'page-header--stacked']) }}>
    <div class="page-header__title">
        <h1>{{ $title }}</h1>
        @if ($subtitle)
            <p class="page-subtitle">{{ $subtitle }}</p>
        @endif
    </div>
    <div class="page-header-meta">
        @if (isset($actions))
            <div class="page-toolbar">
                {{ $actions }}
            </div>
        @endif
    </div>
</div>
