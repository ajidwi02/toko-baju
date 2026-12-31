@extends('layouts.shop')

@section('title', 'Tambah Alamat — Toko Baju Online')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/address-create.css') }}">
@endpush

@section('content')
    <div class="address-page" data-address-page>
        <nav class="address-crumbs" aria-label="Jejak halaman">
            <a href="{{ route('home') }}">Beranda</a>
            <span class="address-crumbs__sep" aria-hidden="true">/</span>
            <a href="{{ route('cart.index') }}">Keranjang</a>
            <span class="address-crumbs__sep" aria-hidden="true">/</span>
            <span class="address-crumbs__current" aria-current="page">Alamat pengiriman</span>
        </nav>

        <header class="address-head">
            <p class="address-head__kicker">Formulir pengiriman</p>
            <h1 class="address-head__title" id="address-title">Tambah alamat</h1>
            <p class="address-head__copy">Lengkapi data penerima dan alamat tujuan agar pesanan bisa dikirim.</p>
        </header>

        <ol class="address-steps" aria-label="Langkah checkout">
            <li class="address-step address-step--done">
                <span class="address-step__num" aria-hidden="true">1</span>
                <a href="{{ route('cart.index') }}">Keranjang</a>
            </li>
            <li class="address-step address-step--current" aria-current="step">
                <span class="address-step__num" aria-hidden="true">2</span>
                <span>Alamat</span>
            </li>
            <li class="address-step">
                <span class="address-step__num" aria-hidden="true">3</span>
                <span>Checkout</span>
            </li>
        </ol>

        <div class="address-layout">
            <section class="address-sheet" aria-labelledby="address-form-title">
                <div class="address-sheet__head">
                    <span class="address-sheet__kicker">Label kirim</span>
                    <span class="address-sheet__brand">Toko Baju</span>
                </div>

                <h2 class="visually-hidden" id="address-form-title">Formulir alamat pengiriman</h2>

                <form method="POST" action="{{ route('addresses.store') }}" class="address-form" id="address-form" data-address-form>
                    @csrf

                    <div class="address-form__body">
                        <div class="address-form__section">
                            <div class="address-form__section-head">
                                <h3 class="address-form__section-title">Penerima</h3>
                                <p class="address-form__section-note">Nama dan nomor yang bisa dihubungi kurir.</p>
                            </div>

                            <div class="address-grid">
                                <div class="address-field">
                                    <label class="address-field__label" for="label">Label alamat</label>
                                    <input class="address-field__input @error('label') is-invalid @enderror"
                                           id="label"
                                           type="text"
                                           name="label"
                                           value="{{ old('label') }}"
                                           maxlength="50"
                                           placeholder="Rumah / Kantor"
                                           autocomplete="off"
                                           required
                                           @error('label') aria-invalid="true" aria-describedby="label-error" @enderror>
                                    @error('label')
                                        <p class="address-field__error" id="label-error" role="alert">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="address-field">
                                    <label class="address-field__label" for="recipient_name">Nama penerima</label>
                                    <input class="address-field__input @error('recipient_name') is-invalid @enderror"
                                           id="recipient_name"
                                           type="text"
                                           name="recipient_name"
                                           value="{{ old('recipient_name') }}"
                                           maxlength="255"
                                           placeholder="Nama lengkap penerima"
                                           autocomplete="name"
                                           required
                                           @error('recipient_name') aria-invalid="true" aria-describedby="recipient_name-error" @enderror>
                                    @error('recipient_name')
                                        <p class="address-field__error" id="recipient_name-error" role="alert">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="address-field">
                                    <label class="address-field__label" for="phone">Telepon</label>
                                    <input class="address-field__input @error('phone') is-invalid @enderror"
                                           id="phone"
                                           type="tel"
                                           name="phone"
                                           value="{{ old('phone') }}"
                                           inputmode="numeric"
                                           pattern="08[0-9]{8,13}"
                                           minlength="10"
                                           maxlength="15"
                                           placeholder="081234567890"
                                           autocomplete="tel"
                                           aria-describedby="phone-hint @error('phone') phone-error @enderror"
                                           required
                                           @error('phone') aria-invalid="true" @enderror>
                                    <p class="address-field__hint" id="phone-hint">Diawali 08, 10–15 digit.</p>
                                    @error('phone')
                                        <p class="address-field__error" id="phone-error" role="alert">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="address-form__section">
                            <div class="address-form__section-head">
                                <h3 class="address-form__section-title">Lokasi</h3>
                                <p class="address-form__section-note">Wilayah tujuan pengiriman.</p>
                            </div>

                            <div class="address-grid">
                                <div class="address-field">
                                    <label class="address-field__label" for="province">Provinsi</label>
                                    <input class="address-field__input @error('province') is-invalid @enderror"
                                           id="province"
                                           type="text"
                                           name="province"
                                           value="{{ old('province') }}"
                                           maxlength="100"
                                           placeholder="Jawa Tengah"
                                           autocomplete="address-level1"
                                           required
                                           @error('province') aria-invalid="true" aria-describedby="province-error" @enderror>
                                    @error('province')
                                        <p class="address-field__error" id="province-error" role="alert">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="address-field">
                                    <label class="address-field__label" for="city">Kota / Kabupaten</label>
                                    <input class="address-field__input @error('city') is-invalid @enderror"
                                           id="city"
                                           type="text"
                                           name="city"
                                           value="{{ old('city') }}"
                                           maxlength="100"
                                           placeholder="Semarang"
                                           autocomplete="address-level2"
                                           required
                                           @error('city') aria-invalid="true" aria-describedby="city-error" @enderror>
                                    @error('city')
                                        <p class="address-field__error" id="city-error" role="alert">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="address-field">
                                    <label class="address-field__label" for="district">Kecamatan (opsional)</label>
                                    <input class="address-field__input @error('district') is-invalid @enderror"
                                           id="district"
                                           type="text"
                                           name="district"
                                           value="{{ old('district') }}"
                                           maxlength="100"
                                           placeholder="Banyumanik"
                                           autocomplete="address-level3"
                                           @error('district') aria-invalid="true" aria-describedby="district-error" @enderror>
                                    @error('district')
                                        <p class="address-field__error" id="district-error" role="alert">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="address-field">
                                    <label class="address-field__label" for="postal_code">Kode pos</label>
                                    <input class="address-field__input @error('postal_code') is-invalid @enderror"
                                           id="postal_code"
                                           type="text"
                                           name="postal_code"
                                           value="{{ old('postal_code') }}"
                                           inputmode="numeric"
                                           pattern="[0-9]{5}"
                                           minlength="5"
                                           maxlength="5"
                                           placeholder="50263"
                                           autocomplete="postal-code"
                                           aria-describedby="postal_code-hint @error('postal_code') postal_code-error @enderror"
                                           required
                                           @error('postal_code') aria-invalid="true" @enderror>
                                    <p class="address-field__hint" id="postal_code-hint">5 digit angka.</p>
                                    @error('postal_code')
                                        <p class="address-field__error" id="postal_code-error" role="alert">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="address-form__section">
                            <div class="address-form__section-head">
                                <h3 class="address-form__section-title">Alamat lengkap</h3>
                                <p class="address-form__section-note">Tulis jalan, nomor rumah, dan patokan bila ada.</p>
                            </div>

                            <div class="address-grid">
                                <div class="address-field address-field--wide">
                                    <label class="address-field__label" for="address_line">Alamat lengkap</label>
                                    <textarea class="address-field__input @error('address_line') is-invalid @enderror"
                                              id="address_line"
                                              name="address_line"
                                              rows="4"
                                              placeholder="Nama jalan, nomor rumah, RT/RW, patokan"
                                              autocomplete="street-address"
                                              required
                                              @error('address_line') aria-invalid="true" aria-describedby="address_line-error" @enderror>{{ old('address_line') }}</textarea>
                                    @error('address_line')
                                        <p class="address-field__error" id="address_line-error" role="alert">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="address-check address-field--wide @error('is_default') is-invalid @enderror">
                                    <input class="address-check__input"
                                           id="is_default"
                                           type="checkbox"
                                           name="is_default" value="1"
                                           aria-describedby="is_default-hint @error('is_default') is_default-error @enderror"
                                           @if (old('is_default')) checked @endif
                                           @error('is_default') aria-invalid="true" @enderror>
                                    <div class="address-check__body">
                                        <label class="address-check__label" for="is_default">Jadikan alamat default</label>
                                        <p class="address-field__hint" id="is_default-hint">Alamat pertama otomatis menjadi default. Alamat default dipilih lebih dulu saat checkout.</p>
                                        @error('is_default')
                                            <p class="address-field__error" id="is_default-error" role="alert">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="address-form__actions">
                            <button type="submit" class="address-submit" data-address-submit>
                                <span data-address-submit-label>Simpan Alamat</span>
                            </button>
                            <a href="{{ route('addresses.index') }}" class="address-cancel">Batal</a>
                        </div>
                    </div>
                </form>
            </section>

            <aside class="address-guide" aria-labelledby="address-guide-title">
                <div class="address-guide__head">
                    <span class="address-guide__kicker">Catatan kirim</span>
                    <span class="address-guide__brand">Toko Baju</span>
                </div>

                <div class="address-guide__body">
                    <h2 class="address-guide__title" id="address-guide-title">Sebelum kirim</h2>
                    <ul class="address-guide__notes">
                        <li>Tulis alamat selengkap mungkin: jalan, nomor rumah, RT/RW, dan patokan.</li>
                        <li>Alamat pertama otomatis menjadi default.</li>
                        <li>Alamat default dipilih lebih dulu saat checkout.</li>
                    </ul>
                    <div class="address-guide__stamp" aria-hidden="true">
                        <span class="address-guide__stamp-main">KIRIM</span>
                        <span class="address-guide__stamp-sub">TOKO BAJU</span>
                    </div>
                </div>
            </aside>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/address-create.js') }}" defer></script>
@endpush
