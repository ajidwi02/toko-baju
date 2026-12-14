@php
    $mobile = $mobile ?? false;
@endphp

<a href="{{ route('home') }}"
   class="shop-nav__link {{ request()->routeIs('home') ? 'is-active' : '' }}">
    Beranda
</a>

<a href="{{ route('products.index') }}"
   class="shop-nav__link {{ request()->routeIs('products.*') ? 'is-active' : '' }}">
    Katalog
</a>

@auth
    <a href="{{ route('cart.index') }}"
       class="shop-nav__link {{ request()->routeIs('cart.*') ? 'is-active' : '' }}">
        Keranjang ({{ $cartItemCount }})
    </a>
@else
    <a href="{{ route('cart.index') }}"
       class="shop-nav__link {{ request()->routeIs('cart.*') ? 'is-active' : '' }}">
        Keranjang
    </a>
@endauth

@auth
    <a href="{{ route('orders.index') }}"
       class="shop-nav__link {{ request()->routeIs('orders.*') ? 'is-active' : '' }}">
        Pesanan
    </a>

    @if (auth()->user()->isAdmin())
        <a href="{{ route('admin.dashboard') }}" class="shop-nav__link shop-nav__link--admin">
            Admin
        </a>
    @endif

    @if (! $mobile)
        <span class="shop-nav__user">{{ auth()->user()->name }}</span>
    @endif

    <form method="POST" action="{{ route('logout') }}" class="shop-nav__form">
        @csrf
        <button type="submit" class="shop-nav__logout">Keluar</button>
    </form>
@else
    <a href="{{ route('login') }}" class="shop-nav__link">Masuk</a>
    <a href="{{ route('register') }}" class="shop-nav__link shop-nav__link--cta">Daftar</a>
@endauth
