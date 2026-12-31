@extends('layouts.shop')

@section('title', $product->name . ' — Toko Baju Online')

@section('content')
    @php
        $category = $product->category;
        $categoryName = optional($category)->name ?: 'Katalog';
        $categoryUrl = $category
            ? route('products.index', ['category' => $category->slug])
            : route('products.index');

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

        $tone = $toneMap[optional($category)->slug] ?? 'silver';
        $toneHex = $toneHexMap[$tone];
        $images = $product->images;
        $firstImage = $images->first();
        $hasGallery = $images->count() > 1;
    @endphp

    <nav class="product-crumbs" aria-label="Jejak halaman">
        <ol class="product-crumbs__list">
            <li>
                <a href="{{ route('home') }}">Beranda</a>
            </li>
            <li>
                <a href="{{ route('products.index') }}">Katalog</a>
            </li>
            <li>
                <a href="{{ $categoryUrl }}">{{ $categoryName }}</a>
            </li>
        </ol>
    </nav>

    <article class="product-sheet" aria-labelledby="product-title" style="--tone: {{ $toneHex }}" data-product-sheet>
        <div class="product-plate">
            <div class="product-plate__head">
                <span class="product-plate__cat">{{ $categoryName }}</span>
                <span class="product-plate__retailer">Toko Baju</span>
            </div>

            <div class="product-plate__stage">
                @include('products._tee', ['tone' => $tone, 'class' => 'product-plate__tee'])

                @if ($firstImage)
                    <img class="product-plate__img"
                         src="{{ Storage::url($firstImage->image_path) }}"
                         alt="{{ $product->name }}"
                         width="800"
                         height="800"
                         fetchpriority="high"
                         data-gallery-main
                         onerror="this.hidden = true">
                @endif
            </div>

            @if ($hasGallery)
                <div class="product-plate__thumbs" data-gallery-thumbs>
                    @foreach ($images as $image)
                        <button type="button"
                                class="product-thumb {{ $loop->first ? 'is-active' : '' }}"
                                data-gallery-thumb
                                data-gallery-src="{{ Storage::url($image->image_path) }}"
                                data-gallery-alt="{{ $product->name }}"
                                aria-label="Tampilkan foto {{ $loop->iteration }} dari {{ $images->count() }}"
                                aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
                            <img src="{{ Storage::url($image->image_path) }}"
                                 alt=""
                                 width="96"
                                 height="96"
                                 loading="lazy"
                                 onerror="var strip=this.closest('[data-gallery-thumbs]'); this.parentNode.remove(); if (strip && !strip.querySelector('button')) strip.hidden = true;">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="product-slip">
            <div class="product-slip__head">
                <span class="product-slip__kicker">Nota pesanan</span>
                <span class="product-slip__brand">Toko Baju</span>
            </div>

            <div class="product-slip__body">
                <h1 class="product-slip__title" id="product-title">{{ $product->name }}</h1>

                <div class="product-slip__price">
                    @include('products._price', ['price' => $product->price, 'class' => 'product-slip__amount'])
                </div>

                <div class="product-slip__details">
                    <p class="product-slip__desc">{{ $product->description ?: 'Belum ada deskripsi untuk produk ini.' }}</p>

                    <div class="product-slip__rule" aria-hidden="true"></div>

                    @if ($sizes->isEmpty())
                        <div class="product-slip__empty">
                            <strong>Belum ada varian yang tersedia.</strong>
                            <span>Produk ini belum bisa ditambahkan ke keranjang sampai varian tersedia.</span>
                        </div>
                    @else
                        <div class="product-options">
                            <div class="option-group">
                                <h2 class="option-group__label" id="size-label">Ukuran</h2>
                                <div class="option-group__row" role="group" aria-labelledby="size-label">
                                    @foreach ($sizes as $size)
                                        @if ($stockBySize[$size] > 0)
                                            <a class="option-chip {{ $selectedSize === $size ? 'is-selected' : '' }}"
                                               href="{{ route('products.show', ['slug' => $product->slug, 'size' => $size]) }}"
                                               @if ($selectedSize === $size) aria-current="true" @endif>
                                                {{ $size }}
                                            </a>
                                        @else
                                            <span class="option-chip option-chip--out" aria-disabled="true">
                                                {{ $size }}<span class="visually-hidden">, stok habis</span>
                                            </span>
                                        @endif
                                    @endforeach
                                </div>
                            </div>

                            <div class="option-group">
                                <h2 class="option-group__label" id="color-label">Warna</h2>
                                <div class="option-group__row" role="group" aria-labelledby="color-label">
                                    @foreach ($colors as $color)
                                        <a class="option-chip {{ $selectedColor === $color ? 'is-selected' : '' }}"
                                           href="{{ route('products.show', ['slug' => $product->slug, 'size' => $selectedSize, 'color' => $color]) }}"
                                           @if ($selectedColor === $color) aria-current="true" @endif>
                                            {{ $color }}
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="product-slip__meta">
                        @if ($selectedVariant)
                            <p class="product-slip__stock {{ $selectedVariant->stock === 0 ? 'is-empty' : '' }}">Stok: {{ $selectedVariant->stock }}</p>
                        @endif
                        <p class="product-slip__weight">Berat {{ $product->weight_gram }} g</p>
                    </div>

                    @if ($selectedVariant && $selectedVariant->stock === 0)
                        <p class="product-slip__soldout">Stok habis untuk kombinasi ini.</p>
                    @elseif ($selectedVariant && $selectedVariant->stock > 0)
                        <form method="POST" action="{{ route('cart.store') }}" class="product-order">
                            @csrf
                            <input type="hidden" name="product_variant_id" value="{{ $selectedVariant->id }}">

                            <div class="product-order__qty-row">
                                <label class="product-order__label" for="quantity">Jumlah</label>
                                <div class="qty" data-qty>
                                    <button type="button" class="qty__step" data-qty-step="-1" aria-label="Kurangi jumlah">&minus;</button>
                                    <input class="qty__input"
                                           id="quantity"
                                           type="number"
                                           name="quantity"
                                           value="1"
                                           min="1"
                                           max="{{ $selectedVariant->stock }}"
                                           inputmode="numeric"
                                           data-qty-input>
                                    <button type="button" class="qty__step" data-qty-step="1" aria-label="Tambah jumlah">+</button>
                                </div>
                            </div>

                            <button type="submit" class="retro-btn retro-btn--solid product-order__submit">Tambah ke Keranjang</button>

                            @guest
                                <p class="product-order__note">Keranjang membutuhkan akun. Anda akan diarahkan ke halaman masuk, lalu kembali ke lembar ini.</p>
                            @endguest
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </article>
@endsection

@push('scripts')
    <script src="{{ asset('js/product-detail.js') }}" defer></script>
@endpush
