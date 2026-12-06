@if ($paginator->hasPages())
    <nav class="uc-pagination" aria-label="Pagination">
        <div>
            Affichage de {{ $paginator->firstItem() }} à {{ $paginator->lastItem() }} sur {{ $paginator->total() }} résultats
        </div>
        <div class="uc-pagination-links">
            @if ($paginator->onFirstPage())
                <span class="uc-page-link is-disabled">Précédent</span>
            @else
                <a class="uc-page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">Précédent</a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="uc-page-link is-disabled">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="uc-page-link is-active" aria-current="page">{{ $page }}</span>
                        @else
                            <a class="uc-page-link" href="{{ $url }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a class="uc-page-link" href="{{ $paginator->nextPageUrl() }}" rel="next">Suivant</a>
            @else
                <span class="uc-page-link is-disabled">Suivant</span>
            @endif
        </div>
    </nav>
@endif
