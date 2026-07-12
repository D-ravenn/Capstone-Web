@if ($paginator->hasPages() || $paginator->total() > 0)
    <div class="pagination-wrap">
        <div class="per-page-select">
            <label for="per_page">Rows per page</label>
            <select id="per_page" name="per_page" aria-label="Rows per page">
                @foreach ([15, 25, 50, 100] as $size)
                    <option value="{{ $size }}" @selected((int) request('per_page', 50) === $size)>{{ $size }}</option>
                @endforeach
            </select>
            <span class="muted">
                @if (method_exists($paginator, 'total'))
                    {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ $paginator->total() }}
                @endif
            </span>
        </div>

        @if ($paginator->hasPages())
            <nav class="pagination" role="navigation" aria-label="Pagination">
                @if ($paginator->onFirstPage())
                    <span aria-disabled="true">&laquo;</span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous page">&laquo;</a>
                @endif

                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span aria-hidden="true">{{ $element }}</span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span class="active" aria-current="page"><span>{{ $page }}</span></span>
                            @else
                                <a href="{{ $url }}" aria-label="Page {{ $page }}">{{ $page }}</a>
                            @endif
                        @endforeach
                    @endif
                @endforeach

                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next page">&raquo;</a>
                @else
                    <span aria-disabled="true">&raquo;</span>
                @endif
            </nav>
        @endif
    </div>
@endif
