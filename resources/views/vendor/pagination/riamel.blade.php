@if ($paginator->hasPages() || $paginator->total() > 0)
    <div class="pagination-wrap">
        @include('partials.per-page-select', ['paginator' => $paginator])
    </div>
@endif
