<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', config('app.name', 'Toko Baju Online'))</title>
        @stack('meta')

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@400;500;600;700;800&family=Roboto+Slab:wght@700&display=swap" rel="stylesheet">

        <link rel="stylesheet" href="{{ asset('css/base.css') }}">
        <link rel="stylesheet" href="{{ asset('css/storefront.css') }}">
        @stack('styles')
    </head>
    <body class="shop-body">
        <a class="skip-link" href="#konten">Lompat ke konten</a>

        <header class="shop-head">
            <div class="shop-wrap shop-head__inner">
                <a class="shop-brand" href="{{ route('home') }}">
                    <span class="shop-brand__word">Toko Baju</span>
                    <span class="shop-brand__stamp">Katalog cetak</span>
                </a>

                <nav class="shop-nav" aria-label="Navigasi toko">
                    @include('layouts._shop-links', ['mobile' => false])
                </nav>

                <details class="shop-menu">
                    <summary class="shop-menu__button">
                        <span class="shop-menu__bars" aria-hidden="true"></span>
                        Menu
                    </summary>
                    <div class="shop-menu__panel">
                        @include('layouts._shop-links', ['mobile' => true])
                    </div>
                </details>
            </div>
        </header>

        <main id="konten" class="shop-main">
            @include('partials.flash')
            @include('partials.errors')

            @yield('content')
        </main>

        <footer class="shop-foot">
            <div class="shop-wrap shop-foot__inner">
                <div class="shop-foot__brand">
                    <p class="shop-foot__word">Toko Baju</p>
                    <p class="shop-foot__note">Pakaian dengan rasa katalog cetak lama.</p>
                </div>

                <nav class="shop-foot__links" aria-label="Navigasi kaki">
                    <a href="{{ route('home') }}">Beranda</a>
                    <a href="{{ route('products.index') }}">Katalog</a>
                    <a href="{{ route('cart.index') }}">Keranjang</a>
                    @auth
                        <a href="{{ route('orders.index') }}">Pesanan</a>
                    @else
                        <a href="{{ route('login') }}">Masuk</a>
                    @endauth
                </nav>

                <p class="shop-foot__legal">&copy; {{ date('Y') }} Toko Baju Online. Dicetak ulang untuk web.</p>
            </div>
        </footer>

        <script src="{{ asset('js/retro.js') }}" defer></script>
        @stack('scripts')
    </body>
</html>
