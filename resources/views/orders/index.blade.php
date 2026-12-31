@extends('layouts.shop')

@section('title', 'Pesanan Saya — Toko Baju Online')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/orders.css') }}">
@endpush

@section('content')
    @php
        $isOutOfRange = $orders->total() > 0 && $orders->isEmpty();
    @endphp

    <div class="orders-page" data-orders-page>
        <nav class="orders-crumbs" aria-label="Jejak halaman">
            <a href="{{ route('home') }}">Beranda</a>
            <span class="orders-crumbs__sep" aria-hidden="true">/</span>
            <span class="orders-crumbs__current" aria-current="page">Pesanan</span>
        </nav>

        <section class="orders-masthead grain" aria-labelledby="orders-title">
            <div class="orders-masthead__bar" aria-hidden="true">
                <span class="orders-masthead__brand">Toko Baju</span>
                <span class="orders-masthead__tag">Buku pesanan</span>
            </div>

            <div class="orders-masthead__body">
                <div class="orders-masthead__copy">
                    <p class="orders-masthead__kicker">Arsip pembelian</p>
                    <h1 class="orders-masthead__title" id="orders-title">Pesanan Saya</h1>
                    <p class="orders-masthead__lead">Semua struk belanja yang pernah kamu buat, tersimpan rapi di buku arsip ini.</p>
                </div>

                <div class="orders-count">
                    <span class="orders-count__label">Pesanan tercatat</span>
                    <span class="orders-count__value">{{ $orders->total() }}</span>
                    @if ($orders->hasPages() && ! $isOutOfRange)
                        <span class="orders-count__note">Halaman {{ $orders->currentPage() }} dari {{ $orders->lastPage() }}</span>
                    @endif
                </div>
            </div>
        </section>

        @if ($orders->total() === 0)
            <div class="orders-empty">
                <span class="orders-empty__stamp" aria-hidden="true">Arsip kosong</span>
                <h2 class="orders-empty__title">Belum ada pesanan.</h2>
                <p class="orders-empty__text">Struk belanja yang kamu selesaikan akan tersimpan di buku arsip ini.</p>
                <a class="retro-btn retro-btn--solid orders-empty__cta" href="{{ route('products.index') }}">Mulai Belanja</a>
            </div>
        @elseif ($orders->isEmpty())
            <div class="orders-empty">
                <h2 class="orders-empty__title">Tidak ada pesanan di halaman ini.</h2>
                <p class="orders-empty__text">Pilih halaman lain untuk melihat daftar pesananmu.</p>
                <a class="retro-btn retro-btn--solid orders-empty__cta" href="{{ $orders->url(1) }}">Ke halaman pertama</a>
            </div>
        @else
            <ol class="orders-list" aria-label="Daftar pesanan">
                @foreach ($orders as $order)
                    @php
                        $itemCount = (int) $order->items->sum('quantity');
                    @endphp
                    <li class="orders-list__item" style="--orders-index: {{ min($loop->index, 3) }}">
                        <a class="orders-struk orders-struk--{{ $order->status }}"
                           href="{{ route('orders.show', $order->order_number) }}"
                           aria-label="Lihat invoice pesanan {{ $order->order_number }}">
                            <div class="orders-struk__strip">
                                <h2 class="orders-struk__number">{{ $order->order_number }}</h2>
                                <span class="orders-struk__kind" aria-hidden="true">Struk pesanan</span>
                            </div>

                            <div class="orders-struk__body">
                                <div class="orders-struk__head">
                                    <div class="orders-struk__meta">
                                        <p class="orders-struk__date">
                                            <span class="orders-struk__meta-label">Dibuat</span>
                                            {{ $order->created_at->format('d M Y H:i') }}
                                        </p>
                                        @if ($order->isPendingPayment() && $order->expires_at)
                                            <p class="orders-deadline">Bayar sebelum <strong>{{ $order->expires_at->format('d M Y H:i') }}</strong></p>
                                        @endif
                                    </div>

                                    <div class="orders-stamp orders-stamp--{{ $order->status }}">
                                        <span class="orders-stamp__label">Status pesanan</span>
                                        <span class="orders-stamp__value">{{ $order->status_label }}</span>
                                    </div>
                                </div>

                                <ul class="orders-lines">
                                    @forelse ($order->items as $item)
                                        @php
                                            $product = $item->product;
                                            $image = $product ? $product->primaryImage : null;
                                        @endphp
                                        <li class="orders-line">
                                            <div class="orders-thumb">
                                                @include('products._tee', ['tone' => 'silver', 'class' => 'orders-thumb__tee'])
                                                @if ($image)
                                                    <img class="orders-thumb__img"
                                                         src="{{ Storage::url($image->image_path) }}"
                                                         alt="Foto {{ $item->product_name }}"
                                                         width="64"
                                                         height="64"
                                                         loading="lazy"
                                                         decoding="async"
                                                         onerror="this.hidden = true">
                                                @endif
                                            </div>

                                            <div class="orders-line__info">
                                                <p class="orders-line__name">{{ $item->product_name }}</p>
                                                <p class="orders-line__variant">{{ $item->size }} / {{ $item->color }}</p>
                                                <span class="orders-line__sku">SKU: {{ $item->sku }}</span>
                                            </div>

                                            <dl class="orders-line__money">
                                                <div class="orders-line__cell orders-line__cell--price">
                                                    <dt>Harga satuan</dt>
                                                    <dd>@include('products._price', ['price' => $item->price, 'class' => 'orders-line__price'])</dd>
                                                </div>
                                                <div class="orders-line__cell orders-line__cell--qty">
                                                    <dt>Jumlah</dt>
                                                    <dd>{{ $item->quantity }}</dd>
                                                </div>
                                                <div class="orders-line__cell orders-line__cell--subtotal">
                                                    <dt>Subtotal</dt>
                                                    <dd>@include('products._price', ['price' => $item->subtotal, 'class' => 'orders-line__subtotal'])</dd>
                                                </div>
                                            </dl>
                                        </li>
                                    @empty
                                        <li class="orders-line orders-line--empty">
                                            <p class="orders-struk__empty">Tidak ada item pada pesanan ini.</p>
                                        </li>
                                    @endforelse
                                </ul>

                                <div class="orders-struk__foot">
                                    <dl class="orders-sum">
                                        <div class="orders-sum__row">
                                            <dt>Jumlah item</dt>
                                            <dd>{{ $itemCount }} item</dd>
                                        </div>
                                        <div class="orders-sum__row">
                                            <dt>Subtotal</dt>
                                            <dd>@include('products._price', ['price' => $order->subtotal, 'class' => 'orders-sum__amount'])</dd>
                                        </div>
                                        <div class="orders-sum__row">
                                            <dt>Ongkir</dt>
                                            <dd>@include('products._price', ['price' => $order->shipping_cost, 'class' => 'orders-sum__amount'])</dd>
                                        </div>
                                    </dl>

                                    <div class="orders-aside">
                                        <div class="orders-total">
                                            <span class="orders-total__label">Total</span>
                                            @include('products._price', ['price' => $order->total_amount, 'class' => 'orders-total__price'])
                                        </div>
                                        <span class="orders-struk__cta" aria-hidden="true">Lihat invoice</span>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ol>

            {{ $orders->links('orders._pagination') }}
        @endif
    </div>
@endsection
