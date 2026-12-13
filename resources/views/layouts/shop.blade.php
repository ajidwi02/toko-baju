<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', config('app.name', 'Toko Baju Online'))</title>

        <!-- Fonts -->
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700&display=swap">
    </head>
    <body class="font-sans antialiased bg-gray-50 text-gray-900">
        <header class="bg-white border-b border-gray-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex h-16 items-center justify-between">
                    <a href="{{ route('home') }}" class="text-lg font-bold">Toko Baju</a>

                    <nav class="flex items-center gap-4 text-sm">
                        <a href="{{ route('home') }}"
                           class="{{ request()->routeIs('home') ? 'font-semibold text-gray-900' : 'text-gray-600 hover:text-gray-900' }}">
                            Beranda
                        </a>
                        <a href="{{ route('products.index') }}"
                           class="{{ request()->routeIs('products.*') ? 'font-semibold text-gray-900' : 'text-gray-600 hover:text-gray-900' }}">
                            Katalog
                        </a>
                        <a href="{{ route('cart.index') }}"
                           class="{{ request()->routeIs('cart.*') ? 'font-semibold text-gray-900' : 'text-gray-600 hover:text-gray-900' }}">
                            @auth
                                Keranjang ({{ $cartItemCount }})
                            @else
                                Keranjang
                            @endauth
                        </a>

                        @auth
                            <a href="{{ route('orders.index') }}"
                               class="{{ request()->routeIs('orders.*') ? 'font-semibold text-gray-900' : 'text-gray-600 hover:text-gray-900' }}">
                                Pesanan
                            </a>
                        @endauth

                        @auth
                            @if (auth()->user()->isAdmin())
                                <a href="{{ route('admin.dashboard') }}" class="text-gray-600 hover:text-gray-900">Admin</a>
                            @endif
                            <span class="hidden sm:inline text-gray-400">{{ auth()->user()->name }}</span>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="text-gray-600 hover:text-gray-900">Keluar</button>
                            </form>
                        @else
                            <a href="{{ route('login') }}" class="text-gray-600 hover:text-gray-900">Masuk</a>
                            <a href="{{ route('register') }}" class="text-gray-600 hover:text-gray-900">Daftar</a>
                        @endauth
                    </nav>
                </div>
            </div>
        </header>

        <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            @include('partials.flash')
            @include('partials.errors')

            @yield('content')
        </main>

        <footer class="border-t border-gray-200 bg-white py-6">
            <p class="text-center text-sm text-gray-500">&copy; {{ date('Y') }} Toko Baju Online</p>
        </footer>
    </body>
</html>
