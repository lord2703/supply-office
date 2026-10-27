{{-- Page navigation for every list (set as the default in AppServiceProvider). --}}
@if ($paginator->total() > 0)
<nav class="app-pagination" role="navigation" aria-label="Pages">
    <p class="app-pagination-info">
        Showing <strong>{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</strong> of <strong>{{ $paginator->total() }}</strong>
    </p>
    <ul class="app-pagination-pages">
        @if ($paginator->onFirstPage())
            <li><span class="pg-btn disabled" aria-disabled="true" aria-label="Previous page"><i class="fas fa-chevron-left" aria-hidden="true"></i></span></li>
        @else
            <li><a class="pg-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous page"><i class="fas fa-chevron-left" aria-hidden="true"></i></a></li>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <li><span class="pg-btn dots" aria-hidden="true">…</span></li>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <li><span class="pg-btn active" aria-current="page">{{ $page }}</span></li>
                    @else
                        <li><a class="pg-btn" href="{{ $url }}" aria-label="Page {{ $page }}">{{ $page }}</a></li>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <li><a class="pg-btn" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next page"><i class="fas fa-chevron-right" aria-hidden="true"></i></a></li>
        @else
            <li><span class="pg-btn disabled" aria-disabled="true" aria-label="Next page"><i class="fas fa-chevron-right" aria-hidden="true"></i></span></li>
        @endif
    </ul>
</nav>
@endif
