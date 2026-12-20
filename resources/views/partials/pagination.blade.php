@if ($paginator->hasPages())
<nav class="pagination" aria-label="Pages">
    <span class="muted">{{ $paginator->firstItem() }}&ndash;{{ $paginator->lastItem() }} of {{ $paginator->total() }}</span>
    <div>
        @if ($paginator->onFirstPage())<span class="button secondary small disabled">Previous</span>@else<a class="button secondary small" href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>@endif
        @if ($paginator->hasMorePages())<a class="button secondary small" href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>@else<span class="button secondary small disabled">Next</span>@endif
    </div>
</nav>
@endif
