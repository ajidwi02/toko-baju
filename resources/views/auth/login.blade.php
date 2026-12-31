@extends('layouts.auth-login')

@section('title', 'Masuk — Toko Baju Online')

@section('content')
    <section class="auth-frame" aria-labelledby="auth-title">
        <div class="auth-poster grain">
            <div class="auth-poster__head">
                <span class="auth-poster__brand">Toko Baju</span>
                <span class="auth-poster__edition">Katalog cetak</span>
            </div>

            <div class="auth-poster__art">
                @include('products._tee', ['tone' => 'yellow', 'class' => 'auth-poster__tee'])
            </div>

            <div class="auth-poster__ticket">
                <p class="auth-poster__title">Kembali ke etalase.</p>
            </div>

            <p class="auth-poster__copy">
                Masuk untuk melanjutkan belanja, memeriksa pesanan, dan menyimpan isi keranjang.
            </p>

            <div class="auth-poster__foot">
                <span>Katalog cetak edisi web</span>
                <a class="auth-back" href="{{ route('home') }}">Kembali ke beranda</a>
            </div>
        </div>

        <div class="auth-slip">
            <div class="auth-slip__head">
                <span class="auth-slip__kicker">Nota masuk</span>
                <span class="auth-slip__brand">Toko Baju</span>
            </div>

            <div class="auth-slip__body">
                <h1 id="auth-title" class="auth-title">Masuk ke akun</h1>
                <p class="auth-subtitle">Gunakan email dan kata sandi akun Anda.</p>

                @if (session('status'))
                    <div class="auth-alert auth-alert--success" role="status">
                        {{ session('status') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="auth-alert" role="alert">
                        <p class="auth-alert__title">Periksa kembali isian Anda.</p>
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form id="auth-form" class="auth-form" method="POST" action="{{ route('login') }}" data-auth-form>
                    @csrf

                    @php $emailInvalid = $errors->has('email'); @endphp

                    <div class="auth-field">
                        <label class="auth-field__label" for="email">Email</label>
                        <input class="auth-field__input"
                               id="email"
                               name="email"
                               type="email"
                               value="{{ old('email') }}"
                               required
                               autofocus
                               autocomplete="email"
                               @if ($emailInvalid) aria-invalid="true" aria-describedby="email-error" @endif>
                        @error('email')
                            <p class="auth-field__error" id="email-error">{{ $message }}</p>
                        @enderror
                    </div>

                    @php $passwordInvalid = $errors->has('password'); @endphp

                    <div class="auth-field">
                        <label class="auth-field__label" for="password">Kata sandi</label>
                        <div class="auth-field__control">
                            <input class="auth-field__input"
                                   id="password"
                                   name="password"
                                   type="password"
                                   required
                                   autocomplete="current-password"
                                   @if ($passwordInvalid) aria-invalid="true" aria-describedby="password-error" @endif>
                            <button class="auth-field__reveal"
                                    type="button"
                                    data-password-toggle
                                    aria-controls="password"
                                    aria-pressed="false"
                                    aria-label="Tampilkan kata sandi">Lihat</button>
                        </div>
                        @error('password')
                            <p class="auth-field__error" id="password-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <label class="auth-check" for="remember">
                        <input id="remember" name="remember" type="checkbox">
                        <span>Ingat saya</span>
                    </label>

                    <div class="auth-actions">
                        <button class="auth-submit" type="submit" data-submit>Masuk</button>
                    </div>
                </form>

                <div class="auth-links">
                    @if (Route::has('password.request'))
                        <a href="{{ route('password.request') }}">Lupa kata sandi?</a>
                    @endif
                    <a href="{{ route('register') }}">Belum punya akun? Daftar</a>
                </div>
            </div>
        </div>
    </section>
@endsection
