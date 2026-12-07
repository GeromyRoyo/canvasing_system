@if ($paginator->hasPages())
    <nav class="pagination" role="navigation" aria-label="Pagination">
       @if ($paginator->onFirstPage())
            <span class="page-btn is-disabled">Prev</span>
        @else
            <a class="page-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev">Prev</a>
        @endif

        <span class="page-status">
            Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}
            <span class="muted">· {{ $paginator->total() }} total</span>
        </span>

        @if ($paginator->hasMorePages())
            <a class="page-btn" href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>
        @else
            <span class="page-btn is-disabled">Next</span>
        @endif
    </nav>
@endif
