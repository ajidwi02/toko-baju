@extends('layouts.shop')

@section('title', 'Keranjang — Toko Baju Online')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/cart.css') }}">
@endpush

@section('content')
    @php
        $itemCount = (int) $items->sum('quantity');
    @endphp

    <nav class="cart-crumbs" aria-label="Jejak halaman">
        <a href="{{ route('home') }}">Beranda</a>
        <span class="cart-crumbs__sep" aria-hidden="true">/</span>
        <a href="{{ route('products.index') }}">Katalog</a>
        <span class="cart-crumbs__sep" aria-hidden="true">/</span>
        <span class="cart-crumbs__current" aria-current="page">Keranjang</span>
    </nav>

    <header class="cart-head">
        <p class="cart-head__kicker">Nota belanja</p>
        <h1 class="cart-head__title" id="cart-title">Keranjang belanja</h1>
        <p class="cart-head__copy">Periksa jumlah dan varian sebelum lanjut ke checkout.</p>
    </header>

    @if ($items->isEmpty())
        <section class="cart-empty" aria-labelledby="cart-empty-title">
            <div class="cart-empty__art">
                @include('products._tee', ['tone' => 'yellow', 'class' => 'cart-empty__tee'])
            </div>
            <div class="cart-empty__body">
                <p class="cart-empty__kicker">Struk masih kosong</p>
                <h2 class="cart-empty__title" id="cart-empty-title">Keranjang masih kosong.</h2>
                <p class="cart-empty__copy">Pilih kaos atau item lain dari katalog, lalu tambahkan ke keranjang.</p>
                <a href="{{ route('products.index') }}" class="cart-cta">Lihat Katalog</a>
            </div>
        </section>
    @else
        <div class="cart-layout" data-cart-page>
            <section class="cart-list-wrap" aria-labelledby="cart-list-title">
                <div class="cart-list-head">
                    <h2 id="cart-list-title">Daftar belanja</h2>
                    <p class="cart-list-count">{{ $itemCount }} item</p>
                </div>

                <ul class="cart-list" data-cart-list>
                    @foreach ($items as $item)
                        @php
                            $variant = $item->variant;
                            $product = $variant ? $variant->product : null;
                            $isUnavailable = $product === null;
                            $price = $product ? $product->price : 0;
                            $lineTotal = $product ? $price * $item->quantity : 0;
                            $stock = $variant ? $variant->stock : 0;
                            $lowStock = $stock > 0 && $item->quantity > $stock;
                            $outOfStock = $stock === 0;
                        @endphp

                        <li class="cart-item {{ $isUnavailable ? 'cart-item--unavailable' : '' }}"
                            data-cart-item
                            style="--cart-index: {{ min($loop->index, 5) }}">
                            <div class="cart-thumb">
                                @include('products._tee', ['tone' => 'silver', 'class' => 'cart-thumb__tee'])
                                @if ($product && $product->primaryImage)
                                    <img class="cart-thumb__img"
                                         src="{{ Storage::url($product->primaryImage->image_path) }}"
                                         alt="Foto {{ $product->name }}"
                                         width="96"
                                         height="96"
                                         loading="lazy"
                                         decoding="async"
                                         onerror="this.hidden = true">
                                @endif
                            </div>

                            <div class="cart-item__info">
                                @if ($product)
                                    <a class="cart-item__name" href="{{ route('products.show', $product->slug) }}">
                                        {{ $product->name }}
                                    </a>
                                @else
                                    <p class="cart-item__unavailable">Produk tidak tersedia</p>
                                @endif

                                @if ($variant)
                                    <p class="cart-item__variant">{{ $variant->size }} / {{ $variant->color }} <span class="cart-item__sku">{{ $variant->sku }}</span></p>
                                    <p class="cart-item__stock {{ $outOfStock ? 'is-empty' : ($lowStock ? 'is-warning' : '') }}">
                                        Stok: {{ $stock }}
                                        @if ($outOfStock)
                                            <span class="cart-item__stock-flag">Stok habis</span>
                                        @elseif ($lowStock)
                                            <span class="cart-item__stock-flag">Stok kurang</span>
                                        @endif
                                    </p>
                                @endif
                            </div>

                            <div class="cart-item__money">
                                @if ($product)
                                    <div class="cart-item__price-block cart-item__unit">
                                        <span class="cart-item__price-label">Harga satuan</span>
                                        @include('products._price', ['price' => $price, 'class' => 'cart-item__unit-amount'])
                                    </div>
                                    <div class="cart-item__price-block cart-item__subtotal">
                                        <span class="cart-item__price-label">Subtotal</span>
                                        @include('products._price', ['price' => $lineTotal, 'class' => 'cart-item__subtotal-amount'])
                                    </div>
                                @else
                                    <div class="cart-item__price-block cart-item__unit">
                                        <span class="cart-item__price-label">Harga satuan</span>
                                        <span class="cart-item__dash" aria-hidden="true">—</span>
                                    </div>
                                    <div class="cart-item__price-block cart-item__subtotal">
                                        <span class="cart-item__price-label">Subtotal</span>
                                        <span class="cart-item__dash" aria-hidden="true">—</span>
                                    </div>
                                @endif
                            </div>

                            <div class="cart-item__actions">
                                @if ($variant)
                                    <form method="POST" action="{{ route('cart.update', $item) }}"
                                          class="cart-qty-form" data-cart-qty-form>
                                        @csrf
                                        @method('PATCH')
                                        <div class="qty cart-qty" data-qty>
                                            <button type="button" class="qty__step" data-qty-step="-1" aria-label="Kurangi jumlah">&minus;</button>
                                            <input class="qty__input"
                                                   type="number"
                                                   name="quantity"
                                                   value="{{ $item->quantity }}"
                                                   min="1"
                                                   max="{{ max(1, $stock) }}"
                                                   step="1"
                                                   inputmode="numeric"
                                                   aria-label="Jumlah {{ $product ? $product->name : 'item' }}"
                                                   data-qty-input>
                                            <button type="button" class="qty__step" data-qty-step="1" aria-label="Tambah jumlah">+</button>
                                        </div>
                                        <button type="submit" class="cart-qty__submit">Ubah</button>
                                    </form>
                                @endif

                                <form method="POST" action="{{ route('cart.destroy', $item) }}"
                                      class="cart-remove-form"
                                      onsubmit="return confirm('Hapus item ini dari keranjang?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="cart-remove" data-cart-remove>Hapus</button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>

            <aside class="cart-note" aria-labelledby="cart-note-title">
                <div class="cart-note__head">
                    <span class="cart-note__kicker">Ringkasan nota</span>
                    <span class="cart-note__brand">Toko Baju</span>
                </div>

                <div class="cart-note__body">
                    <h2 id="cart-note-title" class="visually-hidden">Ringkasan pesanan</h2>

                    <dl class="cart-totals">
                        <div class="cart-totals__row">
                            <dt>Jumlah item</dt>
                            <dd>{{ $itemCount }}</dd>
                        </div>
                        <div class="cart-totals__row">
                            <dt>Subtotal</dt>
                            <dd>Rp {{ number_format($total, 0, ',', '.') }}</dd>
                        </div>
                    </dl>

                    <div class="cart-totals__rule" aria-hidden="true"></div>

                    <div class="cart-note__ticket">
                        <span class="cart-note__label">Total belanja</span>
                        @include('products._price', ['price' => $total, 'class' => 'cart-note__price'])
                    </div>

                    <p class="cart-note__hint">Ongkir flat dihitung di halaman checkout.</p>

                    <a href="{{ route('checkout.index') }}" class="cart-cta">Lanjut ke Checkout</a>
                    <a href="{{ route('products.index') }}" class="cart-note__continue">Tambah item lain</a>
                </div>
            </aside>
        </div>
    @endif
@endsection

@push('scripts')
    <script src="{{ asset('js/cart.js') }}" defer></script>
@endpush
