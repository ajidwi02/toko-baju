@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-products.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/admin-products.js') }}" defer></script>
@endpush

<x-app-layout>
    <x-slot name="header">
        <div class="stock-head">
            <div class="stock-head__copy">
                <p class="stock-kicker">Buku Stok Toko</p>
                <h1 class="stock-head__title">Daftar Produk</h1>
                <p class="stock-head__meta">{{ $products->total() }} produk tercatat</p>
            </div>
            <span class="stock-stamp" aria-hidden="true">Stok<br>Toko</span>
        </div>
    </x-slot>

    <div class="stock-page">
        @include('admin.partials.flash')
        @if ($errors->any())
            <div class="stock-alert" role="alert">
                <strong class="stock-alert__title">Periksa kembali isian berikut:</strong>
                <ul class="stock-alert__list">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="stock-toolbar">
            <form method="GET" action="{{ route('admin.products.index') }}" class="stock-search">
                <label for="stock-search-q" class="stock-search__label">Cari nama produk</label>
                <div class="stock-search__row">
                    <input id="stock-search-q" type="text" name="q" value="{{ $search }}"
                           placeholder="Cari nama produk..." class="stock-input">
                    <button type="submit" class="stock-btn stock-btn--ink">Cari</button>
                    @if ($search !== '')
                        <a href="{{ route('admin.products.index') }}" class="stock-btn stock-btn--ghost">Reset</a>
                    @endif
                </div>
            </form>
            <a href="{{ route('admin.products.create') }}" class="stock-btn stock-btn--accent">Tambah Produk</a>
        </div>

        <section class="stock-ledger" aria-label="Daftar produk">
            @if ($products->isEmpty())
                <div class="stock-empty">
                    <p class="stock-empty__title">Tidak ada produk yang cocok.</p>
                    @if ($search !== '')
                        <a href="{{ route('admin.products.index') }}" class="stock-btn stock-btn--ghost">Hapus pencarian</a>
                    @endif
                </div>
            @else
                <table class="stock-table">
                    <caption class="visually-hidden">Daftar produk toko</caption>
                    <thead>
                        <tr>
                            <th scope="col">Nama</th>
                            <th scope="col">Kategori</th>
                            <th scope="col">Harga</th>
                            <th scope="col">Berat</th>
                            <th scope="col">Varian</th>
                            <th scope="col">Status</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($products as $product)
                            <tr class="stock-row">
                                <td data-label="Nama">
                                    <div class="stock-product">
                                        @if ($product->primaryImage)
                                            <img src="{{ Storage::url($product->primaryImage->image_path) }}"
                                                 alt="Foto {{ $product->name }}" width="56" height="56"
                                                 loading="lazy" class="stock-thumb">
                                        @else
                                            <span class="stock-thumb stock-thumb--fallback" aria-hidden="true">{{ mb_strtoupper(mb_substr($product->name, 0, 2)) }}</span>
                                        @endif
                                        <span class="stock-product__name">{{ $product->name }}</span>
                                    </div>
                                </td>
                                <td data-label="Kategori">{{ $product->category->name }}</td>
                                <td data-label="Harga">Rp {{ number_format($product->price, 0, ',', '.') }}</td>
                                <td data-label="Berat">{{ $product->weight_gram }} g</td>
                                <td data-label="Varian">{{ $product->variants_count }}</td>
                                <td data-label="Status">
                                    <span class="stock-badge {{ $product->is_active ? 'stock-badge--active' : 'stock-badge--inactive' }}">
                                        {{ $product->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td data-label="Aksi">
                                    <div class="stock-actions">
                                        <a href="{{ route('admin.products.edit', $product) }}" class="stock-action stock-action--edit">Edit</a>
                                        <form action="{{ route('admin.products.destroy', $product) }}" method="POST"
                                              class="stock-delete-form" data-product-name="{{ $product->name }}"
                                              onsubmit="return confirm('Hapus produk ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="stock-action stock-action--danger">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>

        @if ($products->hasPages())
            @include('admin.products._pagination', ['paginator' => $products])
        @endif

        <dialog class="stock-dialog" id="stock-delete-dialog" aria-labelledby="stock-delete-title">
            <form method="dialog" class="stock-dialog__panel">
                <p class="stock-dialog__kicker">Konfirmasi Hapus</p>
                <h2 id="stock-delete-title" class="stock-dialog__title">Hapus produk ini?</h2>
                <p class="stock-dialog__text">Produk <strong data-stock-dialog-name></strong> akan dihapus dari daftar. Tindakan ini tidak dapat dibatalkan dari halaman ini.</p>
                <div class="stock-dialog__actions">
                    <button type="submit" value="cancel" class="stock-btn stock-btn--ghost" data-stock-dialog-cancel>Batal</button>
                    <button type="button" class="stock-btn stock-btn--danger" data-stock-dialog-confirm>Hapus</button>
                </div>
            </form>
        </dialog>
    </div>
</x-app-layout>
