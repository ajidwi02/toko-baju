<x-app-layout>
    <section class="admin-hero grain">
        <p class="admin-hero__eyebrow">Panel pengelola</p>
        <h1>Katalog ada di tanganmu.</h1>
        <p>Tambahkan barang baru, rapikan kategori, dan pastikan etalase toko selalu siap dilihat pembeli.</p>
        <div class="admin-hero__meta">
            <span>Masuk sebagai <strong>{{ auth()->user()->name }}</strong></span>
            <span>{{ auth()->user()->email }}</span>
        </div>
    </section>

    <div class="admin-launch">
        <a class="admin-tile admin-tile--dark" href="{{ route('admin.products.index') }}">
            <svg class="admin-tile__icon" viewBox="0 0 40 40" fill="none" aria-hidden="true" focusable="false">
                <path d="M4 13 20 5l16 8v16l-16 8L4 29V13Z" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round"/>
                <path d="M4 13l16 8 16-8M20 21v16" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round"/>
            </svg>
            <span class="admin-tile__eyebrow">Etalase</span>
            <h2>Produk</h2>
            <p>Tambah barang baru, atur harga, dan perbarui stok sebelum masuk etalase.</p>
            <span class="admin-tile__cta">Kelola produk</span>
        </a>

        <a class="admin-tile" href="{{ route('admin.categories.index') }}">
            <svg class="admin-tile__icon" viewBox="0 0 40 40" fill="none" aria-hidden="true" focusable="false">
                <path d="M6 6h13l15 15-13 13L6 19V6Z" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round"/>
                <circle cx="14" cy="14" r="2.5" fill="currentColor"/>
            </svg>
            <span class="admin-tile__eyebrow">Rak katalog</span>
            <h2>Kategori</h2>
            <p>Rapikan kelompok barang agar pembeli mudah menjelajahi isi katalog.</p>
            <span class="admin-tile__cta">Kelola kategori</span>
        </a>
    </div>

    <div class="admin-strip">
        <p>Ingin melihat hasilnya dari sisi pembeli? Etalase selalu terbuka.</p>
        <a href="{{ route('home') }}">Buka beranda</a>
    </div>
</x-app-layout>
