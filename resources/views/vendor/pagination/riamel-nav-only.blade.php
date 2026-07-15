@if ($paginator->hasPages())
    <div class="pagination-wrap pagination-wrap--nav-only">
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
    </div>
@endif
