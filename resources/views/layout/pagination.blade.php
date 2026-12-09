@if ($paginator->hasPages())
    <nav class="pagination-links" aria-label="Page navigation">
        @if (!$paginator->onFirstPage())
            <a href="{{ $paginator->previousPageUrl() }}" class="button outline"><i class="bi bi-arrow-left"></i> Previous</a>
        @endif
        <span>Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="button outline">Next <i class="bi bi-arrow-right"></i></a>
        @endif
    </nav>
@endif
