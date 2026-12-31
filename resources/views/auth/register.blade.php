@extends('layouts.auth-register')

@section('title', 'Daftar — Toko Baju Online')

@section('content')
    @php
        $nameInvalid = $errors->has('name');
        $emailInvalid = $errors->has('email');
        $passwordInvalid = $errors->has('password');
        $confirmationInvalid = $errors->has('password_confirmation') || $passwordInvalid;
        $confirmationOwnError = $errors->has('password_confirmation');
    @endphp

    <section class="register-frame" aria-labelledby="register-title">
        <div class="register-poster grain">
            <div class="register-poster__head">
                <span class="register-poster__brand">Toko Baju</span>
                <span class="register-poster__edition">Kartu anggota</span>
            </div>

            <div class="register-poster__art">
                <div class="register-pass">
                    <div class="register-pass__copy">
                        <p class="register-pass__label">Kartu anggota</p>
                        <p class="register-pass__name">Nama kamu di sini</p>
                        <p class="register-pass__note">Berlaku selamanya</p>
                    </div>
                    @include('products._tee', ['tone' => 'red', 'class' => 'register-pass__tee'])
                    <span class="register-pass__stripe" aria-hidden="true"></span>
                </div>
            </div>

            <div class="register-poster__ticket">
                <p class="register-poster__title">Daftar jadi anggota.</p>
            </div>

            <p class="register-poster__copy">
                Simpan alamat, riwayat pesanan, dan struk belanja kamu di satu kartu anggota.
            </p>

            <div class="register-poster__foot">
                <span>Kartu anggota edisi web</span>
                <a class="register-back" href="{{ route('home') }}">Kembali ke beranda</a>
            </div>
        </div>

        <div class="register-slip">
            <div class="register-slip__head">
                <span class="register-slip__kicker">Formulir pendaftaran</span>
                <span class="register-slip__brand">Toko Baju</span>
            </div>

            <div class="register-slip__body">
                <h1 id="register-title" class="register-title">Buat akun baru</h1>
                <p class="register-subtitle">Isi data diri dan kata sandi untuk mulai belanja.</p>

                @if ($errors->any())
                    <div class="register-alert" role="alert">
                        <p class="register-alert__title">Periksa kembali isian Anda.</p>
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form id="register-form" class="register-form" method="POST" action="{{ route('register') }}" data-register-form>
                    @csrf

                    <div class="register-field">
                        <label class="register-field__label" for="name">Nama</label>
                        <input class="register-field__input"
                               id="name"
                               name="name"
                               type="text"
                               value="{{ old('name') }}"
                               required
                               autofocus
                               autocomplete="name"
                               @if ($nameInvalid) aria-invalid="true" aria-describedby="name-error" @endif>
                        @error('name')
                            <p class="register-field__error" id="name-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="register-field">
                        <label class="register-field__label" for="email">Email</label>
                        <input class="register-field__input"
                               id="email"
                               name="email"
                               type="email"
                               value="{{ old('email') }}"
                               required
                               autocomplete="email"
                               @if ($emailInvalid) aria-invalid="true" aria-describedby="email-error" @endif>
                        @error('email')
                            <p class="register-field__error" id="email-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="register-field">
                        <label class="register-field__label" for="password">Kata sandi</label>
                        <div class="register-field__control">
                            <input class="register-field__input"
                                   id="password"
                                   name="password"
                                   type="password"
                                   required
                                   autocomplete="new-password"
                                   aria-describedby="password-hint{{ $passwordInvalid ? ' password-error' : '' }}"
                                   @if ($passwordInvalid) aria-invalid="true" @endif>
                            <button class="register-field__reveal"
                                    type="button"
                                    data-password-toggle
                                    aria-controls="password"
                                    aria-pressed="false"
                                    aria-label="Tampilkan kata sandi">Lihat</button>
                        </div>
                        <p class="register-field__hint" id="password-hint">Minimal 8 karakter.</p>
                        @error('password')
                            <p class="register-field__error" id="password-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="register-field">
                        <label class="register-field__label" for="password_confirmation">Ulangi kata sandi</label>
                        <div class="register-field__control">
                            <input class="register-field__input"
                                   id="password_confirmation"
                                   name="password_confirmation"
                                   type="password"
                                   required
                                   autocomplete="new-password"
                                   @if ($confirmationInvalid) aria-invalid="true" @endif
                                   @if ($confirmationOwnError) aria-describedby="password_confirmation-error" @endif>
                            <button class="register-field__reveal"
                                    type="button"
                                    data-password-toggle
                                    aria-controls="password_confirmation"
                                    aria-pressed="false"
                                    aria-label="Tampilkan kata sandi">Lihat</button>
                        </div>
                        <p class="register-match" data-password-match role="status" aria-live="polite" hidden></p>
                        @error('password_confirmation')
                            <p class="register-field__error" id="password_confirmation-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="register-actions">
                        <button class="register-submit" type="submit" data-submit>Daftar</button>
                    </div>
                </form>

                <div class="register-links">
                    <span>Sudah punya akun?</span>
                    <a href="{{ route('login') }}">Masuk</a>
                </div>
            </div>
        </div>
    </section>
@endsection
