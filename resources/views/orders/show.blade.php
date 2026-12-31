@extends('layouts.shop')

@section('title', 'Invoice ' . $order->order_number . ' — Toko Baju Online')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/order-invoice.css') }}">
@endpush

@section('content')
    @php
        $itemCount = (int) $order->items->sum('quantity');
    @endphp

    <div class="invoice-page" data-invoice-page>
        <nav class="invoice-crumbs" aria-label="Jejak halaman">
            <a href="{{ route('home') }}">Beranda</a>
            <span class="invoice-crumbs__sep" aria-hidden="true">/</span>
            <a href="{{ route('orders.index') }}">Pesanan</a>
            <span class="invoice-crumbs__sep" aria-hidden="true">/</span>
            <span class="invoice-crumbs__current" aria-current="page">{{ $order->order_number }}</span>
        </nav>

        <article class="invoice-sheet" aria-labelledby="invoice-title">
            <div class="invoice-sheet__strip" aria-hidden="true">
                <span class="invoice-sheet__brand">Toko Baju</span>
                <span class="invoice-sheet__tag">Lembar tagihan</span>
            </div>

            <div class="invoice-sheet__body">
                <header class="invoice-head">
                    <div class="invoice-head__main">
                        <p class="invoice-head__kicker">Lembar tagihan</p>
                        <h1 class="invoice-head__title" id="invoice-title">Invoice <span class="invoice-head__number">{{ $order->order_number }}</span></h1>
                        <p class="invoice-head__copy">Rincian item, alamat kirim, dan total pesanan.</p>
                        <dl class="invoice-head__meta">
                            <dt>Dibuat</dt>
                            <dd>{{ $order->created_at->format('d M Y H:i') }}</dd>
                        </dl>
                    </div>

                    <div class="invoice-head__aside">
                        <div class="invoice-stamp invoice-stamp--{{ $order->status }}">
                            <span class="invoice-stamp__label">Status pesanan</span>
                            <span class="invoice-stamp__value">{{ $order->status_label }}</span>
                        </div>

                        @if ($order->isPendingPayment() && $order->expires_at)
                            <p class="invoice-deadline">Bayar sebelum <strong>{{ $order->expires_at->format('d M Y H:i') }}</strong></p>
                        @endif

                        <div class="invoice-actions">
                            <button type="button" class="invoice-print" data-invoice-print hidden>Cetak Invoice</button>
                            <a class="invoice-back" href="{{ route('orders.index') }}">Kembali ke Pesanan</a>

                            @if ($order->isPendingPayment())
                                <form method="POST" action="{{ route('orders.cancel', $order->order_number) }}"
                                      onsubmit="return confirm('Batalkan pesanan ini? Stok akan dikembalikan.');">
                                    @csrf
                                    <button type="submit" class="invoice-cancel">Batalkan Pesanan</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </header>

                <div class="invoice-layout">
                    <div class="invoice-main">
                        <section class="invoice-section" aria-labelledby="invoice-items-title">
                            <div class="invoice-section__head">
                                <h2 class="invoice-section__title" id="invoice-items-title">Item pesanan</h2>
                                <p class="invoice-section__count">{{ $itemCount }} item</p>
                            </div>

                            @forelse ($order->items as $item)
                                @php
                                    $product = $item->product;
                                    $image = $product ? $product->primaryImage : null;
                                @endphp

                                @if ($loop->first)
                                    <ul class="invoice-lines">
                                @endif

                                <li class="invoice-item">
                                    <div class="invoice-thumb">
                                        @include('products._tee', ['tone' => 'silver', 'class' => 'invoice-thumb__tee'])
                                        @if ($image)
                                            <img class="invoice-thumb__img"
                                                 src="{{ Storage::url($image->image_path) }}"
                                                 alt="Foto {{ $item->product_name }}"
                                                 width="80"
                                                 height="80"
                                                 loading="lazy"
                                                 decoding="async"
                                                 onerror="this.hidden = true">
                                        @endif
                                    </div>

                                    <div class="invoice-item__info">
                                        <p class="invoice-item__name">{{ $item->product_name }}</p>
                                        <p class="invoice-item__variant">{{ $item->size }} / {{ $item->color }}</p>
                                        <span class="invoice-item__sku">SKU: {{ $item->sku }}</span>
                                    </div>

                                    <dl class="invoice-item__money">
                                        <div class="invoice-item__cell">
                                            <dt>Harga satuan</dt>
                                            <dd>@include('products._price', ['price' => $item->price, 'class' => 'invoice-item__price'])</dd>
                                        </div>
                                        <div class="invoice-item__cell">
                                            <dt>Jumlah</dt>
                                            <dd>{{ $item->quantity }}</dd>
                                        </div>
                                        <div class="invoice-item__cell invoice-item__cell--subtotal">
                                            <dt>Subtotal</dt>
                                            <dd>@include('products._price', ['price' => $item->subtotal, 'class' => 'invoice-item__subtotal'])</dd>
                                        </div>
                                    </dl>
                                </li>

                                @if ($loop->last)
                                    </ul>
                                @endif
                            @empty
                                <p class="invoice-section__empty">Tidak ada item pada pesanan ini.</p>
                            @endforelse
                        </section>

                        <section class="invoice-section" aria-labelledby="invoice-address-title">
                            <div class="invoice-section__head">
                                <h2 class="invoice-section__title" id="invoice-address-title">Alamat pengiriman</h2>
                            </div>

                            <div class="invoice-address">
                                <p class="invoice-address__recipient">{{ $order->recipient_name }}</p>
                                <p class="invoice-address__phone">{{ $order->phone }}</p>
                                <p class="invoice-address__line">{{ $order->address_line }}</p>
                                <p class="invoice-address__line">{{ $order->district ? $order->district.', ' : '' }}{{ $order->city }}, {{ $order->province }} {{ $order->postal_code }}</p>
                            </div>
                        </section>
                    </div>

                    <aside class="invoice-summary" aria-labelledby="invoice-summary-title">
                        <div class="invoice-summary__head">
                            <h2 class="invoice-summary__title" id="invoice-summary-title">Ringkasan tagihan</h2>
                            <span class="invoice-summary__brand">Toko Baju</span>
                        </div>

                        <div class="invoice-summary__body">
                            <dl class="invoice-totals">
                                <div class="invoice-totals__row">
                                    <dt>Jumlah item</dt>
                                    <dd>{{ $itemCount }} item</dd>
                                </div>
                                <div class="invoice-totals__row">
                                    <dt>Subtotal</dt>
                                    <dd>@include('products._price', ['price' => $order->subtotal, 'class' => 'invoice-totals__amount'])</dd>
                                </div>
                                <div class="invoice-totals__row">
                                    <dt>Ongkir</dt>
                                    <dd>@include('products._price', ['price' => $order->shipping_cost, 'class' => 'invoice-totals__amount'])</dd>
                                </div>
                            </dl>

                            <div class="invoice-summary__rule" aria-hidden="true"></div>

                            <div class="invoice-summary__ticket">
                                <span class="invoice-summary__ticket-label">Total</span>
                                @include('products._price', ['price' => $order->total_amount, 'class' => 'invoice-summary__ticket-price'])
                            </div>

                            <p class="invoice-summary__hint">Total yang tercatat saat pesanan dibuat.</p>
                        </div>
                    </aside>
                </div>
            </div>
        </article>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/order-invoice.js') }}" defer></script>
@endpush
