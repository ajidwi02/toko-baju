@extends('layouts.shop')

@section('title', 'Toko Baju Online | Kaos, Kemeja, dan Jaket Retro')

@php
    $heroProduct = $products->first();
    $heroProducts = $products->take(4);
    $heroCategoryName = optional(optional($heroProduct)->category)->name ?: 'Katalog';
    $featured = $products->take(4);
    $rest = $products->slice(4)->values();
    $minPrice = $products->min('price');
    $metaTitle = 'Toko Baju Online | Kaos, Kemeja, dan Jaket Retro';
    $metaDescription = 'Toko baju online dengan kaos, kemeja, dan jaket bergaya katalog cetak retro. Lihat koleksi terbaru, cek harga, lalu pesan langsung dari halaman produk.';

    $schema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'WebSite',
                '@id' => route('home').'#website',
                'url' => route('home'),
                'name' => 'Toko Baju Online',
                'inLanguage' => 'id-ID',
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => route('products.index').'?q={search_term_string}',
                    'query-input' => 'required name=search_term_string',
                ],
            ],
        ],
    ];

    if ($products->isNotEmpty()) {
        $items = [];
        foreach ($products as $index => $product) {
            $items[] = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'url' => route('products.show', $product->slug),
                'name' => $product->name,
            ];
        }

        $schema['@graph'][] = [
            '@type' => 'ItemList',
            'name' => 'Produk terbaru Toko Baju Online',
            'itemListElement' => $items,
        ];
    }

    $schemaJson = json_encode(
        $schema,
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG
            | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    );
@endphp

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/home.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/home-hero.js') }}" defer></script>
@endpush

@push('meta')
    <meta name="description" content="{{ $metaDescription }}">
    <link rel="canonical" href="{{ route('home') }}">

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Toko Baju Online">
    <meta property="og:locale" content="id_ID">
    <meta property="og:title" content="{{ $metaTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ route('home') }}">

    <meta name="twitter:card" content="{{ $heroProduct && $heroProduct->primaryImage ? 'summary_large_image' : 'summary' }}">
    <meta name="twitter:title" content="{{ $metaTitle }}">
    <meta name="twitter:description" content="{{ $metaDescription }}">

    @if ($heroProduct && $heroProduct->primaryImage)
        <meta property="og:image" content="{{ url(Storage::url($heroProduct->primaryImage->image_path)) }}">
        <meta property="og:image:alt" content="{{ $heroProduct->name }} ({{ $heroCategoryName }})">
        <meta name="twitter:image" content="{{ url(Storage::url($heroProduct->primaryImage->image_path)) }}">
    @endif

    <script type="application/ld+json">{!! $schemaJson !!}</script>
@endpush

@section('content')
    <div class="home-page">
    <section class="hero" aria-labelledby="hero-title">
        <div class="hero__grid">
            <div class="hero__copy">
                <h1 class="hero__title" id="hero-title">Kaos, kemeja, dan jaket dengan rasa katalog cetak lama.</h1>
                <p class="hero__lead">Toko baju online untuk potongan sehari-hari. Lihat koleksi terbaru, cek harga dan stok, lalu pesan langsung dari halaman produk.</p>
                <div class="hero__actions">
                    <a class="retro-btn retro-btn--solid" href="{{ route('products.index') }}">Lihat katalog</a>
                    <a class="retro-btn retro-btn--ghost" href="#kategori">Telusuri kategori</a>
                </div>
                @if ($minPrice !== null)
                    <p class="hero-price">
                        <span class="hero-price__kicker">Mulai dari</span>
                        <span class="hero-price__amount">Rp {{ number_format($minPrice, 0, ',', '.') }}</span>
                        <span class="hero-price__note">Harga di katalog</span>
                    </p>
                @endif
            </div>

            <div class="hero__art">
                @include('home._hero-slider', ['products' => $heroProducts])
            </div>
        </div>
    </section>

    @if ($categories->isNotEmpty())
        <nav class="cat-strip" id="kategori" aria-label="Kategori produk">
            <div class="cat-strip__inner">
                <span class="cat-strip__label">Rak</span>
                @foreach ($categories as $category)
                    <a href="{{ route('products.index', ['category' => $category->slug]) }}">{{ $category->name }}</a>
                @endforeach
            </div>
        </nav>
    @endif

    @if ($products->isNotEmpty())
        <section class="section" aria-labelledby="featured-title" data-reveal>
            <div class="section-head">
                <h2 class="section-title" id="featured-title">
                    <small>Koleksi terbaru</small>
                    Pilihan edisi ini
                </h2>
                <a class="retro-link" href="{{ route('products.index') }}">Semua produk</a>
            </div>

            <div class="featured-layout">
                <div class="featured-grid">
                    @foreach ($featured as $product)
                        @include('products._retro-card', ['product' => $product])
                    @endforeach
                </div>

                @if ($categories->isNotEmpty())
                    <aside class="rubric" aria-labelledby="rubric-title">
                        <h3 class="rubric__head" id="rubric-title">Rak kategori</h3>
                        <p class="rubric__lead">Pilih kategori untuk melihat produk yang tersedia.</p>
                        <ul class="rubric__list">
                            @foreach ($categories as $category)
                                <li>
                                    <a class="rubric__link" href="{{ route('products.index', ['category' => $category->slug]) }}">
                                        <span class="rubric__name">{{ $category->name }} <span>Lihat</span></span>
                                        @if ($category->description)
                                            <span class="rubric__desc">{{ $category->description }}</span>
                                        @endif
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </aside>
                @endif
            </div>
        </section>

        @if ($rest->isNotEmpty())
            <section class="section" aria-labelledby="rack-title" data-reveal>
                <div class="section-head">
                    <h2 class="section-title" id="rack-title">
                        <small>Produk lainnya</small>
                        Masih di edisi ini
                    </h2>
                    <a class="retro-link" href="{{ route('products.index') }}">Buka katalog</a>
                </div>

                <div class="rack-grid">
                    @foreach ($rest as $product)
                        @include('home._rack-card', ['product' => $product])
                    @endforeach
                </div>
            </section>
        @endif
    @else
        <p class="notice home-empty">Belum ada produk di edisi ini. Silakan kembali lagi nanti.</p>
    @endif

    <section class="closing-band" data-reveal>
        <div>
            <h2 class="closing-band__title">Satu katalog, banyak pilihan.</h2>
            <p class="closing-band__text">Temukan potongan yang cocok, lalu lanjutkan ke keranjang saat sudah yakin.</p>
        </div>
        <a class="retro-btn retro-btn--solid" href="{{ route('products.index') }}">Buka katalog</a>
    </section>
    </div>
@endsection
