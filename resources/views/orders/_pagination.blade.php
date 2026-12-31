@if ($paginator->hasPages())
    <nav class="pager" aria-label="Halaman pesanan">
        <p class="pager__summary">
            Menampilkan <strong>{{ $paginator->firstItem() }}</strong> sampai
            <strong>{{ $paginator->lastItem() }}</strong> dari
            <strong>{{ $paginator->total() }}</strong> pesanan
        </p>

        <ul class="pager__list">
            <li>
                @if ($paginator->onFirstPage())
                    <span class="pager__link" aria-disabled="true">Sebelumnya</span>
                @else
                    <a class="pager__link"
                       href="{{ $paginator->previousPageUrl() }}"
                       rel="prev"
                       aria-label="Halaman sebelumnya">Sebelumnya</a>
                @endif
            </li>

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li>
                        <span class="pager__ellipsis" aria-hidden="true">{{ $element }}</span>
                    </li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li>
                            @if ($page == $paginator->currentPage())
                                <span class="pager__link is-current"
                                      aria-current="page"
                                      aria-label="Halaman {{ $page }}">{{ $page }}</span>
                            @else
                                <a class="pager__link"
                                   href="{{ $url }}"
                                   aria-label="Halaman {{ $page }}">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach

            <li>
                @if ($paginator->hasMorePages())
                    <a class="pager__link"
                       href="{{ $paginator->nextPageUrl() }}"
                       rel="next"
                       aria-label="Halaman berikutnya">Berikutnya</a>
                @else
                    <span class="pager__link" aria-disabled="true">Berikutnya</span>
                @endif
            </li>
        </ul>
    </nav>
@endif
