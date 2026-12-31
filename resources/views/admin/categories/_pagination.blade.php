@if ($paginator->hasPages())
    <nav class="indeks-pager" aria-label="Navigasi halaman kategori">
        <p class="indeks-pager__info">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }} &middot; {{ $paginator->total() }} kategori</p>
        <ul class="indeks-pager__list">
            <li>
                @if ($paginator->onFirstPage())
                    <span class="indeks-pager__link is-disabled" aria-disabled="true">&lsaquo; Sebelumnya</span>
                @else
                    <a class="indeks-pager__link" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya">&lsaquo; Sebelumnya</a>
                @endif
            </li>
            @foreach ($paginator->linkCollection()->slice(1, -1) as $link)
                <li>
                    @if ($link['url'] === null)
                        <span class="indeks-pager__link indeks-pager__ellipsis" aria-hidden="true">...</span>
                    @elseif ($link['active'])
                        <span class="indeks-pager__link is-current" aria-current="page" aria-label="Halaman {{ $link['label'] }}">{{ $link['label'] }}</span>
                    @else
                        <a class="indeks-pager__link" href="{{ $link['url'] }}" aria-label="Halaman {{ $link['label'] }}">{{ $link['label'] }}</a>
                    @endif
                </li>
            @endforeach
            <li>
                @if ($paginator->hasMorePages())
                    <a class="indeks-pager__link" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya">Berikutnya &rsaquo;</a>
                @else
                    <span class="indeks-pager__link is-disabled" aria-disabled="true">Berikutnya &rsaquo;</span>
                @endif
            </li>
        </ul>
    </nav>
@endif
