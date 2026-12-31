@extends('layouts.shop')

@section('title', 'Checkout — Toko Baju Online')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/checkout.css') }}">
@endpush

@section('content')
    @php
        $itemCount = (int) $items->sum('quantity');

        $activeAddressId = (int) old('address_id', $selectedAddressId);
        $activeAddress = $addresses->firstWhere('id', $activeAddressId);
        if ($activeAddress === null) {
            $activeAddress = $addresses->first();
            $activeAddressId = (int) $activeAddress->id;
        }

        $hasItemIssue = false;
        foreach ($items as $checkItem) {
            $checkVariant = $checkItem->variant;
            $checkProduct = $checkVariant ? $checkVariant->product : null;

            if (
                $checkVariant === null ||
                $checkProduct === null ||
                ! $checkVariant->is_active ||
                ! $checkProduct->is_active ||
                $checkItem->quantity > $checkVariant->stock
            ) {
                $hasItemIssue = true;
                break;
            }
        }
    @endphp

    <div class="checkout-page" data-checkout-page>
        <nav class="checkout-crumbs" aria-label="Jejak halaman">
            <a href="{{ route('home') }}">Beranda</a>
            <span class="checkout-crumbs__sep" aria-hidden="true">/</span>
            <a href="{{ route('cart.index') }}">Keranjang</a>
            <span class="checkout-crumbs__sep" aria-hidden="true">/</span>
            <span class="checkout-crumbs__current" aria-current="page">Checkout</span>
        </nav>

        <header class="checkout-head">
            <p class="checkout-head__kicker">Meja kasir</p>
            <h1 class="checkout-head__title" id="checkout-title">Checkout</h1>
            <p class="checkout-head__copy">Periksa alamat pengiriman dan item sebelum pesanan dibuat.</p>
        </header>

        <ol class="checkout-steps" aria-label="Langkah checkout">
            <li class="checkout-step checkout-step--done">
                <span class="checkout-step__num" aria-hidden="true">1</span>
                <a href="{{ route('cart.index') }}">Keranjang</a>
            </li>
            <li class="checkout-step checkout-step--done">
                <span class="checkout-step__num" aria-hidden="true">2</span>
                <a href="{{ route('addresses.index') }}">Alamat</a>
            </li>
            <li class="checkout-step checkout-step--current" aria-current="step">
                <span class="checkout-step__num" aria-hidden="true">3</span>
                <span>Checkout</span>
            </li>
        </ol>

        <form method="POST" action="{{ route('checkout.store') }}" class="checkout-layout" data-checkout-form>
            @csrf

            <div class="checkout-main">
                <section class="checkout-panel" aria-labelledby="checkout-address-title">
                    <div class="checkout-panel__head">
                        <h2 class="checkout-panel__title" id="checkout-address-title">Alamat pengiriman</h2>
                        <a class="checkout-panel__link" href="{{ route('addresses.index') }}">Kelola alamat</a>
                    </div>

                    <fieldset class="checkout-addresses">
                        <legend class="visually-hidden">Pilih alamat pengiriman</legend>

                        @foreach ($addresses as $address)
                            <label class="checkout-address">
                                <input class="checkout-address__input"
                                       type="radio"
                                       name="address_id"
                                       value="{{ $address->id }}"
                                       data-checkout-address-input
                                       data-recipient="{{ $address->recipient_name }}"
                                       data-city="{{ $address->city }}"
                                       @if ($activeAddressId === (int) $address->id) checked @endif>
                                <span class="checkout-address__body">
                                    <span class="checkout-address__top">
                                        <span class="checkout-address__label">{{ $address->label }}</span>
                                        @if ($address->is_default)
                                            <span class="checkout-address__badge">Default</span>
                                        @endif
                                    </span>
                                    <span class="checkout-address__pick" aria-hidden="true"></span>
                                    <span class="checkout-address__recipient">{{ $address->recipient_name }}</span>
                                    <span class="checkout-address__phone">{{ $address->phone }}</span>
                                    <span class="checkout-address__line">{{ $address->address_line }}</span>
                                    <span class="checkout-address__line">{{ $address->district ? $address->district.', ' : '' }}{{ $address->city }}, {{ $address->province }} {{ $address->postal_code }}</span>
                                </span>
                            </label>
                        @endforeach
                    </fieldset>
                </section>

                <section class="checkout-panel" aria-labelledby="checkout-items-title">
                    <div class="checkout-panel__head">
                        <h2 class="checkout-panel__title" id="checkout-items-title">Ringkasan keranjang</h2>
                        <p class="checkout-panel__count">{{ $itemCount }} item</p>
                    </div>

                    @if ($hasItemIssue)
                        <p class="checkout-alert" role="status">
                            Ada item yang perlu diperbaiki di keranjang.
                            <a href="{{ route('cart.index') }}">Perbaiki di keranjang</a>
                        </p>
                    @endif

                    <ul class="checkout-items">
                        @foreach ($items as $item)
                            @php
                                $variant = $item->variant;
                                $product = $variant ? $variant->product : null;
                                $isUnavailable = $product === null || ! $product->is_active || ($variant !== null && ! $variant->is_active);
                                $price = $product ? $product->price : 0;
                                $lineTotal = $product ? $price * $item->quantity : 0;
                                $stock = $variant ? $variant->stock : 0;
                                $outOfStock = $variant !== null && $stock === 0;
                                $lowStock = $variant !== null && $stock > 0 && $item->quantity > $stock;
                            @endphp

                            <li class="checkout-item {{ $isUnavailable ? 'checkout-item--unavailable' : '' }}"
                                data-checkout-item
                                style="--checkout-index: {{ min($loop->index, 5) }}">
                                <div class="checkout-thumb">
                                    @include('products._tee', ['tone' => 'silver', 'class' => 'checkout-thumb__tee'])
                                    @if ($product && $product->primaryImage)
                                        <img class="checkout-thumb__img"
                                             src="{{ Storage::url($product->primaryImage->image_path) }}"
                                             alt="Foto {{ $product->name }}"
                                             width="80"
                                             height="80"
                                             loading="lazy"
                                             decoding="async"
                                             onerror="this.hidden = true">
                                    @endif
                                </div>

                                <div class="checkout-item__info">
                                    @if ($isUnavailable)
                                        <p class="checkout-item__unavailable">Produk tidak tersedia</p>
                                    @else
                                        <p class="checkout-item__name">{{ $product->name }}</p>
                                    @endif

                                    @if ($variant)
                                        <p class="checkout-item__variant">{{ $variant->size }} / {{ $variant->color }} <span class="checkout-item__sku">{{ $variant->sku }}</span></p>
                                        <p class="checkout-item__qty">Jumlah: {{ $item->quantity }}</p>
                                        <p class="checkout-item__stock {{ $outOfStock ? 'is-empty' : ($lowStock ? 'is-warning' : '') }}">
                                            Stok: {{ $stock }}
                                            @if ($outOfStock)
                                                <span class="checkout-item__stock-flag">Stok habis</span>
                                            @elseif ($lowStock)
                                                <span class="checkout-item__stock-flag">Stok kurang</span>
                                            @endif
                                        </p>
                                    @endif
                                </div>

                                <div class="checkout-item__money">
                                    @if ($isUnavailable)
                                        <div class="checkout-item__price-block checkout-item__unit">
                                            <span class="checkout-item__price-label">Harga satuan</span>
                                            <span class="checkout-item__dash" aria-hidden="true">—</span>
                                        </div>
                                        <div class="checkout-item__price-block checkout-item__subtotal">
                                            <span class="checkout-item__price-label">Subtotal</span>
                                            <span class="checkout-item__dash" aria-hidden="true">—</span>
                                        </div>
                                    @else
                                        <div class="checkout-item__price-block checkout-item__unit">
                                            <span class="checkout-item__price-label">Harga satuan</span>
                                            @include('products._price', ['price' => $price, 'class' => 'checkout-item__unit-amount'])
                                        </div>
                                        <div class="checkout-item__price-block checkout-item__subtotal">
                                            <span class="checkout-item__price-label">Subtotal</span>
                                            @include('products._price', ['price' => $lineTotal, 'class' => 'checkout-item__subtotal-amount'])
                                        </div>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            </div>

            <aside class="checkout-note" aria-labelledby="checkout-note-title">
                <div class="checkout-note__head">
                    <span class="checkout-note__kicker">Ringkasan nota</span>
                    <span class="checkout-note__brand">Toko Baju</span>
                </div>

                <div class="checkout-note__body">
                    <h2 id="checkout-note-title" class="visually-hidden">Ringkasan pesanan</h2>

                    <div class="checkout-ship-to" data-checkout-ship-to aria-live="polite">
                        <span class="checkout-ship-to__label">Dikirim ke</span>
                        <p class="checkout-ship-to__name" data-checkout-recipient>{{ $activeAddress->recipient_name }}</p>
                        <p class="checkout-ship-to__city" data-checkout-city>{{ $activeAddress->city }}</p>
                    </div>

                    <dl class="checkout-totals">
                        <div class="checkout-totals__row">
                            <dt>Subtotal</dt>
                            <dd>@include('products._price', ['price' => $subtotal, 'class' => 'checkout-totals__amount'])</dd>
                        </div>
                        <div class="checkout-totals__row">
                            <dt>Ongkir</dt>
                            <dd>@include('products._price', ['price' => $shippingCost, 'class' => 'checkout-totals__amount'])</dd>
                        </div>
                    </dl>

                    <div class="checkout-totals__rule" aria-hidden="true"></div>

                    <div class="checkout-note__ticket">
                        <span class="checkout-note__ticket-label">Total</span>
                        @include('products._price', ['price' => $total, 'class' => 'checkout-note__price'])
                    </div>

                    <p class="checkout-note__hint">Ongkir flat sudah termasuk dalam total.</p>

                    <button type="submit" class="checkout-cta" data-checkout-submit>
                        <span data-checkout-submit-label>Buat Pesanan</span>
                    </button>
                    <a href="{{ route('cart.index') }}" class="checkout-note__back">Kembali ke Keranjang</a>
                </div>
            </aside>
        </form>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/checkout.js') }}" defer></script>
@endpush
