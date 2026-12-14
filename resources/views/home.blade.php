@extends('layouts.shop')

@section('title', 'Beranda — Toko Baju Online')

@section('content')
    @php
        $featured = $products->take(4);
        $rest = $products->slice(4)->values();
        $minPrice = $products->min('price');
    @endphp

    <section class="hero" aria-labelledby="hero-title">
        <div class="hero__grid">
            <div class="hero__copy">
                <p class="hero__eyebrow">Katalog cetak edisi web</p>
                <h1 class="hero__title" id="hero-title">Pakaian baru, cetakan lama.</h1>
                <p class="hero__lead">Kaos, kemeja, dan jaket pilihan dengan rasa katalog merch lama. Telusuri edisinya, lalu pilih potongan yang cocok.</p>
                <div class="hero__actions">
                    <a class="retro-btn retro-btn--solid" href="{{ route('products.index') }}">Lihat katalog</a>
                    <a class="retro-btn retro-btn--ghost" href="#kategori">Telusuri kategori</a>
                </div>
            </div>

            <div class="hero__art">
                @include('home._hero-art')

                @if ($products->isNotEmpty())
                    <figure class="hero-tag">
                        <span class="hero-tag__kicker">Mulai dari</span>
                        <span class="hero-tag__amount">Rp {{ number_format($minPrice, 0, ',', '.') }}</span>
                        <span class="hero-tag__note">Harga di katalog</span>
                    </figure>
                @endif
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
                    <small>Halaman depan</small>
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
                        <h3 class="rubric__head" id="rubric-title">Rubrik</h3>
                        <p class="rubric__lead">Jelajahi katalog per rak.</p>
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
                        <small>Lanjutan halaman</small>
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
@endsection
