@if ($paginator->hasPages())
    <div class="pagination-wrap">
        <div>
            Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} data
        </div>
        <nav aria-label="Navigasi halaman">
            <ul class="pagination">
                @if ($paginator->onFirstPage())
                    <li class="page-item disabled"><span class="page-link"><x-icon name="chevron-left" :size="13" /></span></li>
                @else
                    <li class="page-item"><a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev"><x-icon name="chevron-left" :size="13" /></a></li>
                @endif

                @foreach ($elements as $element)
                    @if (is_string($element))
                        <li class="page-item disabled"><span class="page-link">{{ $element }}</span></li>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <li class="page-item active"><span class="page-link">{{ $page }}</span></li>
                            @else
                                <li class="page-item"><a class="page-link" href="{{ $url }}">{{ $page }}</a></li>
                            @endif
                        @endforeach
                    @endif
                @endforeach

                @if ($paginator->hasMorePages())
                    <li class="page-item"><a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next"><x-icon name="chevron-right" :size="13" /></a></li>
                @else
                    <li class="page-item disabled"><span class="page-link"><x-icon name="chevron-right" :size="13" /></span></li>
                @endif
            </ul>
        </nav>
    </div>
@else
    @if($paginator->total() > 0)
        <div class="pagination-wrap">
            <div>Menampilkan {{ $paginator->count() }} dari {{ $paginator->total() }} data</div>
        </div>
    @endif
@endif
