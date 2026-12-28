@if ($paginator->hasPages())
    <div class="pagination-area mt-20 mb-20">
        <nav aria-label="Page navigation">
            <ul class="pagination justify-content-start">
                <li class="page-item @if ($paginator->onFirstPage()) disabled @endif">
                    @if ($paginator->onFirstPage())
                        <span class="page-link" aria-disabled="true" aria-label="@lang('pagination.previous')"><i class="fi-rs-arrow-small-left"></i></span>
                    @else
                        <a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="@lang('pagination.previous')"><i class="fi-rs-arrow-small-left"></i></a>
                    @endif
                </li>

                @foreach ($elements as $element)
                    @if (is_string($element))
                        <li class="page-item disabled"><span class="page-link dot">...</span></li>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            <li class="page-item @if ($page == $paginator->currentPage()) active @endif">
                                @if ($page == $paginator->currentPage())
                                    <span class="page-link" aria-current="page">{{ $page }}</span>
                                @else
                                    <a class="page-link" href="{{ $url }}">{{ $page }}</a>
                                @endif
                            </li>
                        @endforeach
                    @endif
                @endforeach

                <li class="page-item @unless ($paginator->hasMorePages()) disabled @endunless">
                    @if ($paginator->hasMorePages())
                        <a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="@lang('pagination.next')"><i class="fi-rs-arrow-small-right"></i></a>
                    @else
                        <span class="page-link" aria-disabled="true" aria-label="@lang('pagination.next')"><i class="fi-rs-arrow-small-right"></i></span>
                    @endif
                </li>
            </ul>
        </nav>
    </div>
@endif
