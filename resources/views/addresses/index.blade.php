@extends('layouts.shop')

@section('title', 'Alamat Pengiriman — Toko Baju Online')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/address-book.css') }}">
@endpush

@section('content')
    <div class="address-book" data-address-book>
        <nav class="address-book-crumbs" aria-label="Jejak halaman">
            <a href="{{ route('home') }}">Beranda</a>
            <span class="address-book-crumbs__sep" aria-hidden="true">/</span>
            <a href="{{ route('cart.index') }}">Keranjang</a>
            <span class="address-book-crumbs__sep" aria-hidden="true">/</span>
            <span class="address-book-crumbs__current" aria-current="page">Alamat pengiriman</span>
        </nav>

        <div class="address-book-intro">
            <header class="address-book-head">
                <p class="address-book-head__kicker">Buku alamat</p>
                <h1 class="address-book-head__title" id="address-book-title">Alamat pengiriman</h1>
                <p class="address-book-head__copy">Kelola alamat penerima untuk checkout. Alamat default dipakai lebih dulu saat membuat pesanan.</p>
            </header>
            <a href="{{ route('addresses.create') }}" class="address-book-cta">Tambah alamat</a>
        </div>

        <ol class="address-book-steps" aria-label="Langkah checkout">
            <li class="address-book-step address-book-step--done">
                <span class="address-book-step__num" aria-hidden="true">1</span>
                <a href="{{ route('cart.index') }}">Keranjang</a>
            </li>
            <li class="address-book-step address-book-step--current" aria-current="step">
                <span class="address-book-step__num" aria-hidden="true">2</span>
                <span>Alamat</span>
            </li>
            <li class="address-book-step">
                <span class="address-book-step__num" aria-hidden="true">3</span>
                <span>Checkout</span>
            </li>
        </ol>

        @if ($addresses->isEmpty())
            <section class="address-book-empty" data-address-empty aria-labelledby="address-book-empty-title">
                <div class="address-book-empty__art" aria-hidden="true">
                    <div class="address-book-empty__stamp">
                        <span class="address-book-empty__stamp-main">ALAMAT</span>
                        <span class="address-book-empty__stamp-sub">TOKO BAJU</span>
                    </div>
                </div>
                <div class="address-book-empty__body">
                    <p class="address-book-empty__kicker">Buku alamat kosong</p>
                    <h2 class="address-book-empty__title" id="address-book-empty-title">Belum ada alamat tersimpan.</h2>
                    <p class="address-book-empty__copy">Tambahkan alamat penerima agar pesanan bisa dikirim saat checkout.</p>
                    <a href="{{ route('addresses.create') }}" class="address-book-cta">Tambah alamat pertama</a>
                </div>
            </section>
        @else
            <div class="address-book-layout">
                <section class="address-book-panel" aria-labelledby="address-book-list-title">
                    <div class="address-book-panel__head">
                        <h2 class="address-book-panel__title" id="address-book-list-title">Daftar alamat</h2>
                        <p class="address-book-panel__count">{{ $addresses->count() }} alamat</p>
                    </div>

                    <ul class="address-book-list">
                        @foreach ($addresses as $address)
                            <li class="address-book-card {{ $address->is_default ? 'address-book-card--default' : '' }}"
                                data-address-card
                                style="--address-book-index: {{ min($loop->index, 5) }}">
                                <div class="address-book-card__top">
                                    <h2 class="address-book-card__label">{{ $address->label }}</h2>
                                    @if ($address->is_default)
                                        <span class="address-book-card__badge">Default</span>
                                    @endif
                                </div>

                                <div class="address-book-card__body">
                                    <div class="address-book-card__block">
                                        <p class="address-book-card__field-label">Penerima</p>
                                        <p class="address-book-card__recipient">{{ $address->recipient_name }}</p>
                                        <p class="address-book-card__phone">{{ $address->phone }}</p>
                                    </div>

                                    <div class="address-book-card__block">
                                        <p class="address-book-card__field-label">Alamat kirim</p>
                                        <address class="address-book-card__address">
                                            <span class="address-book-card__line">{{ $address->address_line }}</span>
                                            <span class="address-book-card__line">{{ $address->district ? $address->district.', ' : '' }}{{ $address->city }}, {{ $address->province }} {{ $address->postal_code }}</span>
                                        </address>
                                    </div>
                                </div>

                                <div class="address-book-card__actions">
                                    <a href="{{ route('addresses.edit', $address) }}" class="address-book-card__edit">Edit</a>
                                    <form method="POST" action="{{ route('addresses.destroy', $address) }}"
                                          class="address-book-card__form"
                                          onsubmit="return confirm('Hapus alamat ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="address-book-card__delete">Hapus</button>
                                    </form>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>

                <aside class="address-book-guide" aria-labelledby="address-book-guide-title">
                    <div class="address-book-guide__head">
                        <span class="address-book-guide__kicker">Panduan alamat</span>
                        <span class="address-book-guide__brand">Toko Baju</span>
                    </div>

                    <div class="address-book-guide__body">
                        <h2 class="address-book-guide__title" id="address-book-guide-title">Sebelum checkout</h2>

                        <dl class="address-book-stats">
                            <div class="address-book-stats__row">
                                <dt>Alamat tersimpan</dt>
                                <dd>{{ $addresses->count() }}</dd>
                            </div>
                        </dl>

                        <ul class="address-book-guide__notes">
                            <li>Alamat default dipilih lebih dulu saat checkout.</li>
                            <li>Ubah isi alamat lewat tombol Edit.</li>
                            <li>Menghapus alamat default memindahkan default ke alamat terbaru.</li>
                        </ul>

                        <div class="address-book-guide__stamp" aria-hidden="true">
                            <span class="address-book-guide__stamp-main">ALAMAT</span>
                            <span class="address-book-guide__stamp-sub">TOKO BAJU</span>
                        </div>

                        <a href="{{ route('checkout.index') }}" class="address-book-cta">Kembali ke Checkout</a>
                    </div>
                </aside>
            </div>
        @endif
    </div>
@endsection
