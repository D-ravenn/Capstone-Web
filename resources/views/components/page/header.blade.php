@props([
    'title',
    'subtitle' => null,
])

<div class="page-header page-header--toolbar">
    <div>
        <h1>{{ $title }}</h1>
        @if ($subtitle)
            <p class="page-subtitle">{{ $subtitle }}</p>
        @endif
    </div>
    @if (isset($actions))
        <div class="page-toolbar">
            {{ $actions }}
        </div>
    @endif
</div>
