@php
    /** @var \Illuminate\Contracts\Pagination\LengthAwarePaginator $paginator */
    $sizes = \App\Models\FarmSetting::paginationSizeOptions();
    $current = (int) request('per_page', $paginator->perPage());
    $selectId = $selectId ?? 'per_page';
    $hasPages = method_exists($paginator, 'hasPages') && $paginator->hasPages();
    $total = method_exists($paginator, 'total') ? (int) $paginator->total() : 0;
@endphp

<div class="per-page-select">
    <label for="{{ $selectId }}">Rows per page</label>
    <select id="{{ $selectId }}" name="per_page" aria-label="Rows per page">
        @foreach ($sizes as $size)
            <option value="{{ $size }}" @selected($current === $size)>{{ $size }}</option>
        @endforeach
    </select>

    @if ($total > 0)
        <span class="muted per-page-select__range">
            {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ $paginator->total() }}
        </span>
    @endif

    @if ($total > 0)
        <nav class="per-page-pager" aria-label="Pagination">
            @if ($paginator->onFirstPage())
                <span class="per-page-pager__btn is-disabled" aria-disabled="true" title="Previous page">‹</span>
            @else
                <a class="per-page-pager__btn" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous page" title="Previous page">‹</a>
            @endif

            <span class="per-page-pager__status">
                Page {{ $paginator->currentPage() }} of {{ max(1, $paginator->lastPage()) }}
            </span>

            @if ($paginator->hasMorePages())
                <a class="per-page-pager__btn" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next page" title="Next page">›</a>
            @else
                <span class="per-page-pager__btn is-disabled" aria-disabled="true" title="Next page">›</span>
            @endif
        </nav>
    @endif
</div>
