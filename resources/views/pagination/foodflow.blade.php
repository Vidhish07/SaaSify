@if ($paginator->hasPages())
    <nav class="inline-actions" aria-label="Pagination">
        @if ($paginator->onFirstPage())
            <span class="btn btn-ghost btn-sm" style="opacity:.5">Previous</span>
        @else
            <a class="btn btn-ghost btn-sm" href="{{ $paginator->previousPageUrl() }}">Previous</a>
        @endif
        <span class="muted" style="align-self:center">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
        @if ($paginator->hasMorePages())
            <a class="btn btn-ghost btn-sm" href="{{ $paginator->nextPageUrl() }}">Next</a>
        @else
            <span class="btn btn-ghost btn-sm" style="opacity:.5">Next</span>
        @endif
    </nav>
@endif