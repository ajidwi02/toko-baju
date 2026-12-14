<header class="admin-topbar">
    <div class="admin-topbar__inner">
        <a class="admin-brand" href="{{ route('admin.dashboard') }}">
            <span class="admin-brand__word">Toko Baju</span>
            <span class="admin-brand__stamp">Admin</span>
        </a>

        <nav class="admin-nav" aria-label="Navigasi admin">
            <a href="{{ route('admin.dashboard') }}"
               class="admin-nav__link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}">
                Dashboard
            </a>
            <a href="{{ route('admin.products.index') }}"
               class="admin-nav__link {{ request()->routeIs('admin.products.*') ? 'is-active' : '' }}">
                Produk
            </a>
            <a href="{{ route('admin.categories.index') }}"
               class="admin-nav__link {{ request()->routeIs('admin.categories.*') ? 'is-active' : '' }}">
                Kategori
            </a>
        </nav>

        <div class="admin-topbar__side">
            <a class="admin-topbar__store" href="{{ route('home') }}">Lihat toko</a>
            <span class="admin-topbar__user">{{ Auth::user()->name }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="admin-topbar__logout">Keluar</button>
            </form>
        </div>

        <details class="admin-menu">
            <summary class="admin-menu__button">Menu</summary>
            <div class="admin-menu__panel">
                <a href="{{ route('admin.dashboard') }}">Dashboard</a>
                <a href="{{ route('admin.products.index') }}">Produk</a>
                <a href="{{ route('admin.categories.index') }}">Kategori</a>
                <a href="{{ route('home') }}">Lihat toko</a>
                <div class="admin-menu__meta">
                    <strong>{{ Auth::user()->name }}</strong>
                    {{ Auth::user()->email }}
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit">Keluar</button>
                </form>
            </div>
        </details>
    </div>
</header>
