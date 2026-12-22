@if ($paginator->hasPages())
    <div class="pagination">
        <span class="page-status">
            Showing {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ $paginator->total() }}
        </span>
        <div class="row" style="gap:6px;">
            @if ($paginator->onFirstPage())
                <span class="page-btn is-disabled">Previous</span>
            @else
                <a class="page-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>
            @endif

            <span class="page-status">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>

            @if ($paginator->hasMorePages())
                <a class="page-btn" href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>
            @else
                <span class="page-btn is-disabled">Next</span>
            @endif
        </div>
    </div>
@endif
