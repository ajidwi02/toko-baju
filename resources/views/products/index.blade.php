@extends('layouts.shop')

@section('title', 'Katalog - Toko Baju Online')

@section('content')
    @php
        $toneMap = [
            'kaos' => 'red',
            'kemeja' => 'green',
            'celana' => 'indigo',
            'jaket' => 'orange',
            'aksesoris' => 'yellow',
        ];
        $toneHexMap = [
            'red' => '#D3262B',
            'green' => '#1E8A4A',
            'indigo' => '#2F2E85',
            'orange' => '#F29A1F',
            'yellow' => '#F7C531',
            'silver' => '#B8B9BE',
        ];

        $activeCategory = $categorySlug !== '' ? $categories->firstWhere('slug', $categorySlug) : null;
        $hasFilter = $search !== '' || $categorySlug !== '';
    @endphp

    <section class="catalog-masthead grain" aria-labelledby="catalog-title">
        <div class="catalog-masthead__grid">
            <div class="catalog-masthead__copy">
                <p class="catalog-masthead__eyebrow">Indeks cetak</p>
                <h1 class="catalog-masthead__title" id="catalog-title">Katalog edisi lengkap.</h1>
                <p class="catalog-masthead__lead">Semua rak dibuka. Saring per kategori atau cari langsung nama barangnya, lalu buka potongan yang cocok.</p>
            </div>

            <div class="catalog-masthead__stamp" aria-hidden="true">
                <svg viewBox="0 0 160 160" focusable="false">
                    <circle cx="80" cy="80" r="74" fill="none" stroke="currentColor" stroke-width="4"/>
                    <circle cx="80" cy="80" r="60" fill="none" stroke="currentColor" stroke-width="1.5" stroke-dasharray="3 5"/>
                    <text x="80" y="54" text-anchor="middle" font-family="Roboto Slab, Georgia, serif" font-size="10" font-weight="700" letter-spacing="2.4" fill="currentColor">TOKO BAJU</text>
                    <text x="80" y="93" text-anchor="middle" font-family="Barlow Condensed, Arial Narrow, sans-serif" font-size="27" font-weight="800" letter-spacing="1.5" fill="currentColor">KATALOG</text>
                    <text x="80" y="114" text-anchor="middle" font-family="Roboto Slab, Georgia, serif" font-size="8.5" font-weight="700" letter-spacing="1.6" fill="currentColor">CETAK {{ date('Y') }}</text>
                </svg>
            </div>
        </div>
    </section>

    <section class="catalog-tools" aria-label="Cari dan saring katalog">
        <form class="catalog-search" method="GET" action="{{ route('products.index') }}" role="search">
            @if ($categorySlug !== '')
                <input type="hidden" name="category" value="{{ $categorySlug }}">
            @endif

            <label class="catalog-search__label" for="catalog-q">Cari di katalog</label>

            <div class="catalog-search__row">
                <input class="catalog-search__input"
                       id="catalog-q"
                       type="search"
                       name="q"
                       value="{{ $search }}"
                       placeholder="Tulis nama barang..."
                       autocomplete="off">

                <button class="retro-btn retro-btn--solid catalog-search__submit" type="submit">Cari</button>

                @if ($hasFilter)
                    <a class="catalog-search__reset" href="{{ route('products.index') }}">Tampilkan semua</a>
                @endif
            </div>
        </form>

        <nav class="catalog-chips" aria-label="Saring per rak">
            <span class="catalog-chips__label">Rak</span>

            <a class="catalog-chip {{ $categorySlug === '' ? 'is-active' : '' }}"
               href="{{ route('products.index', $search !== '' ? ['q' => $search] : []) }}"
               @if ($categorySlug === '') aria-current="page" @endif>
                Semua
            </a>

            @foreach ($categories as $category)
                @php
                    $tone = $toneMap[$category->slug] ?? 'silver';
                    $isActive = $categorySlug === $category->slug;
                @endphp

                <a class="catalog-chip {{ $isActive ? 'is-active' : '' }}"
                   href="{{ route('products.index', array_filter(['category' => $category->slug, 'q' => $search])) }}"
                   style="--tone: {{ $toneHexMap[$tone] }}"
                   @if ($isActive) aria-current="page" @endif>
                    {{ $category->name }}
                </a>
            @endforeach
        </nav>
    </section>

    <h2 class="visually-hidden">Hasil produk</h2>

    <div class="catalog-results">
        <p class="catalog-results__count">
            <strong>{{ $products->total() }}</strong> produk
            @if ($activeCategory)
                <span>di rak {{ $activeCategory->name }}</span>
            @endif
            @if ($search !== '')
                <span>untuk "{{ $search }}"</span>
            @endif
        </p>

        @if ($products->hasPages())
            <p class="catalog-results__pages">Halaman {{ $products->currentPage() }} dari {{ $products->lastPage() }}</p>
        @endif
    </div>

    @if ($products->isNotEmpty())
        <div class="catalog-grid">
            @foreach ($products as $product)
                <div class="catalog-grid__item" style="--i: {{ min($loop->index, 8) }}">
                    @include('products._retro-card', ['product' => $product])
                </div>
            @endforeach
        </div>

        {{ $products->links('pagination.retro') }}
    @else
        <div class="catalog-empty">
            <p class="catalog-empty__title">Tidak ada produk yang cocok.</p>
            <p class="catalog-empty__text">Coba kata kunci lain, pilih rak berbeda, atau tampilkan semua produk untuk melihat edisi lengkap.</p>
            <a class="retro-btn retro-btn--solid" href="{{ route('products.index') }}">Tampilkan semua</a>
        </div>
    @endif
@endsection
