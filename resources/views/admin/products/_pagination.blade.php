@if ($paginator->hasPages())
    <nav class="stock-pager" aria-label="Navigasi halaman produk">
        <p class="stock-pager__info">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</p>

        <ul class="stock-pager__list">
            <li>
                @if ($paginator->onFirstPage())
                    <span class="stock-pager__link is-disabled" aria-disabled="true">&lsaquo; Sebelumnya</span>
                @else
                    <a class="stock-pager__link"
                       href="{{ $paginator->previousPageUrl() }}"
                       rel="prev"
                       aria-label="Halaman sebelumnya">&lsaquo; Sebelumnya</a>
                @endif
            </li>

            @foreach ($paginator->linkCollection()->slice(1, -1) as $link)
                <li>
                    @if ($link['url'] === null)
                        <span class="stock-pager__link stock-pager__ellipsis" aria-hidden="true">...</span>
                    @elseif ($link['active'])
                        <span class="stock-pager__link is-current"
                              aria-current="page"
                              aria-label="Halaman {{ $link['label'] }}">{{ $link['label'] }}</span>
                    @else
                        <a class="stock-pager__link"
                           href="{{ $link['url'] }}"
                           aria-label="Halaman {{ $link['label'] }}">{{ $link['label'] }}</a>
                    @endif
                </li>
            @endforeach

            <li>
                @if ($paginator->hasMorePages())
                    <a class="stock-pager__link"
                       href="{{ $paginator->nextPageUrl() }}"
                       rel="next"
                       aria-label="Halaman berikutnya">Berikutnya &rsaquo;</a>
                @else
                    <span class="stock-pager__link is-disabled" aria-disabled="true">Berikutnya &rsaquo;</span>
                @endif
            </li>
        </ul>
    </nav>
@endif
