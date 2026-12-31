@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-categories.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/admin-categories.js') }}" defer></script>
@endpush

<x-app-layout>
    <x-slot name="header">
        <div class="indeks-head">
            <div class="indeks-head__copy">
                <p class="indeks-kicker">Buku Indeks Toko</p>
                <h1 class="indeks-title">Indeks Kategori</h1>
                <p class="indeks-meta">{{ $categories->total() }} kategori &middot; urut nama A&ndash;Z &middot; {{ $categories->perPage() }} kartu per halaman</p>
            </div>
            <div class="indeks-head__side">
                <span class="indeks-stamp" aria-hidden="true">Indeks<br>Toko</span>
                <a class="indeks-btn indeks-btn--accent" href="{{ route('admin.categories.create') }}">Tambah Kategori</a>
            </div>
        </div>
    </x-slot>

    <div class="indeks-page" data-indeks-root>
        @include('admin.partials.flash')

        @if ($errors->any())
            <div class="indeks-alert" role="alert">
                <p class="indeks-alert__title">Periksa kembali isian berikut:</p>
                <ul class="indeks-alert__list">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($categories->isEmpty())
            @if ($categories->total() === 0)
                <section class="indeks-empty" aria-labelledby="indeks-empty-title">
                    <p class="indeks-empty__kicker">Lemari Indeks Kosong</p>
                    <h2 id="indeks-empty-title" class="indeks-empty__title">Belum ada kategori.</h2>
                    <p class="indeks-empty__text">Tambahkan kategori pertama agar produk toko bisa dikelompokkan.</p>
                    <a class="indeks-btn indeks-btn--accent" href="{{ route('admin.categories.create') }}">Tambah Kategori</a>
                </section>
            @else
                <section class="indeks-empty indeks-empty--range" aria-labelledby="indeks-empty-title">
                    <p class="indeks-empty__kicker">Halaman Kosong</p>
                    <h2 id="indeks-empty-title" class="indeks-empty__title">Halaman ini tidak berisi kategori.</h2>
                    <p class="indeks-empty__text">Kembali ke halaman pertama untuk melihat kartu kategori yang tersedia.</p>
                    <a class="indeks-btn indeks-btn--ink" href="{{ route('admin.categories.index') }}">Ke halaman pertama</a>
                </section>
            @endif
        @else
            <section class="indeks-drawer" aria-labelledby="indeks-list-title">
                <div class="indeks-drawer__head">
                    <div class="indeks-drawer__heading">
                        <p class="indeks-drawer__kicker">Kartu Kategori</p>
                        <h2 id="indeks-list-title" class="indeks-drawer__title">Daftar Indeks</h2>
                    </div>
                    <p class="indeks-drawer__meta">{{ $categories->count() }} kartu di halaman ini</p>
                </div>

                <ol class="indeks-grid">
                    @foreach ($categories as $category)
                        <li class="indeks-item">
                            <article class="indeks-card" aria-labelledby="indeks-name-{{ $category->id }}">
                                <header class="indeks-card__top">
                                    <span class="indeks-card__no">Kartu #{{ str_pad((string) $category->id, 3, '0', STR_PAD_LEFT) }}</span>
                                    <p class="indeks-card__count">
                                        <span class="indeks-card__count-label">Jumlah produk</span>
                                        <strong class="indeks-card__count-value">{{ $category->products_count }}</strong>
                                    </p>
                                </header>

                                <div class="indeks-card__body">
                                    <h3 id="indeks-name-{{ $category->id }}" class="indeks-card__name">{{ $category->name }}</h3>
                                    <p class="indeks-card__slug">
                                        <span class="indeks-card__slug-label">Slug</span>
                                        <code class="indeks-card__slug-value">{{ $category->slug }}</code>
                                    </p>
                                    <p class="indeks-card__note">
                                        @if (filled($category->description))
                                            {{ \Illuminate\Support\Str::limit($category->description, 140) }}
                                        @else
                                            <span class="indeks-card__note-empty">Belum ada deskripsi.</span>
                                        @endif
                                    </p>
                                </div>

                                <footer class="indeks-card__foot">
                                    <div class="indeks-card__actions">
                                        <a class="indeks-action indeks-action--edit"
                                           href="{{ route('admin.categories.edit', $category) }}"
                                           aria-label="Edit kategori {{ $category->name }}">Edit</a>
                                        <form class="indeks-delete-form"
                                              action="{{ route('admin.categories.destroy', $category) }}"
                                              method="POST"
                                              data-category-name="{{ $category->name }}"
                                              onsubmit="return confirm('Hapus kategori ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="indeks-action indeks-action--danger"
                                                    aria-label="Hapus kategori {{ $category->name }}">Hapus</button>
                                        </form>
                                    </div>
                                </footer>
                            </article>
                        </li>
                    @endforeach
                </ol>
            </section>

            @if ($categories->hasPages())
                @include('admin.categories._pagination', ['paginator' => $categories])
            @endif
        @endif

        <dialog class="indeks-dialog" id="indeks-delete-dialog" aria-labelledby="indeks-delete-title">
            <form method="dialog" class="indeks-dialog__panel">
                <p class="indeks-dialog__kicker">Konfirmasi Hapus</p>
                <h2 id="indeks-delete-title" class="indeks-dialog__title">Hapus kategori ini?</h2>
                <p class="indeks-dialog__text">Kartu <strong data-indeks-dialog-name></strong> akan dihapus dari indeks kategori. Tindakan ini tidak dapat dibatalkan.</p>
                <p class="indeks-dialog__hint">Kategori yang masih memiliki produk (termasuk produk yang sudah dihapus) akan ditolak oleh server.</p>
                <div class="indeks-dialog__actions">
                    <button type="submit" value="cancel" class="indeks-btn indeks-btn--ghost" data-indeks-dialog-cancel>Batal</button>
                    <button type="button" class="indeks-btn indeks-btn--danger" data-indeks-dialog-confirm>Ya, hapus</button>
                </div>
            </form>
        </dialog>
    </div>
</x-app-layout>
