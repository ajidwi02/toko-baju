@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-product-create.css') }}">
@endpush

<x-app-layout>
    @php
        $oldName = old('name');
        $nameValue = is_string($oldName) ? $oldName : '';

        $oldCategory = old('category_id');
        $categoryValue = is_string($oldCategory) || is_int($oldCategory)
            ? (string) $oldCategory
            : '';

        $oldWeight = old('weight_gram', 250);
        $weightValue = is_string($oldWeight) || is_int($oldWeight)
            ? (string) $oldWeight
            : '';

        $oldPrice = old('price');
        $priceValue = is_string($oldPrice) || is_int($oldPrice)
            ? (string) $oldPrice
            : '';

        $oldDescription = old('description');
        $descriptionValue = is_string($oldDescription) ? $oldDescription : '';

        $isActiveChecked = session()->hasOldInput()
            ? old('is_active') !== null
            : true;

        $draftName = trim($nameValue);

        $selectedCategoryName = '';
        foreach ($categories as $category) {
            if ((string) $category->id === $categoryValue) {
                $selectedCategoryName = $category->name;
                break;
            }
        }

        $trimmedPrice = trim($priceValue);
        $hasDraftPrice = $trimmedPrice !== '' && ctype_digit($trimmedPrice);
        $draftPrice = $hasDraftPrice
            ? 'Rp '.number_format((int) $trimmedPrice, 0, ',', '.')
            : 'Rp —';

        $trimmedWeight = trim($weightValue);
        $hasDraftWeight = $trimmedWeight !== '' && ctype_digit($trimmedWeight);
        $draftWeight = $hasDraftWeight
            ? number_format((int) $trimmedWeight, 0, ',', '.').' g'
            : '—';

        $draftDescription = trim($descriptionValue);
    @endphp

    <div class="pcreate-page">
        <header class="pcreate-head">
            <div class="pcreate-head__copy">
                <p class="pcreate-kicker">Buku Stok Toko</p>
                <h1 class="pcreate-title">Tambah Produk</h1>
                <p class="pcreate-meta">
                    <span class="pcreate-meta__card">Kartu Stok Baru</span>
                    <span class="pcreate-meta__sep" aria-hidden="true">&middot;</span>
                    <span class="pcreate-meta__name">Produk belum tersimpan</span>
                </p>
            </div>
            <div class="pcreate-head__side">
                <span class="pcreate-stamp" aria-hidden="true">Stok Baru</span>
                <a class="pcreate-back" href="{{ route('admin.products.index') }}">&larr; Kembali ke Daftar</a>
            </div>
        </header>

        @include('admin.partials.flash')

        @if ($categories->isEmpty())
            <div class="pcreate-guide" role="status">
                <p class="pcreate-guide__title">Belum ada kategori.</p>
                <p class="pcreate-guide__text">Buat kategori terlebih dahulu agar produk bisa disimpan.</p>
                <a class="pcreate-btn pcreate-btn--ghost" href="{{ route('admin.categories.create') }}">Tambah Kategori</a>
            </div>
        @endif

        @if ($errors->any())
            <div class="pcreate-alert" role="alert">
                <p class="pcreate-alert__title">Periksa kembali isian berikut:</p>
                <ul class="pcreate-alert__list">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="pcreate-layout">
            <section class="pcreate-sheet" aria-labelledby="pcreate-form-title">
                <div class="pcreate-sheet__head">
                    <div>
                        <p class="pcreate-sheet__kicker">Lembar Produk Baru</p>
                        <h2 id="pcreate-form-title" class="pcreate-sheet__title">Data Produk Baru</h2>
                    </div>
                    <span class="pcreate-sheet__stamp" aria-hidden="true">Baru</span>
                </div>

                <form method="POST" action="{{ route('admin.products.store') }}" class="pcreate-form">
                    @csrf

                    <div class="pcreate-grid">
                        <div class="pcreate-field pcreate-field--full">
                            <label for="name" class="pcreate-field__label">Nama Produk</label>
                            <input id="name" name="name" type="text" class="pcreate-input"
                                   value="{{ $nameValue }}" required maxlength="255"
                                   autocomplete="off" aria-describedby="pcreate-name-help">
                            <p id="pcreate-name-help" class="pcreate-field__help">Wajib diisi, maksimal 255 karakter. Slug dibuat otomatis dari nama.</p>
                        </div>

                        <div class="pcreate-field">
                            <label for="category_id" class="pcreate-field__label">Kategori</label>
                            <select id="category_id" name="category_id" class="pcreate-input" required
                                    aria-describedby="pcreate-category-help">
                                <option value="">-- Pilih Kategori --</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}"{{ $categoryValue === (string) $category->id ? ' selected' : '' }}>{{ $category->name }}</option>
                                @endforeach
                            </select>
                            <p id="pcreate-category-help" class="pcreate-field__help">Pilih kategori yang tersedia.</p>
                        </div>

                        <div class="pcreate-field">
                            <label for="weight_gram" class="pcreate-field__label">Berat (gram)</label>
                            <input id="weight_gram" name="weight_gram" type="number" min="1" max="65535" step="1"
                                   class="pcreate-input" value="{{ $weightValue }}" required
                                   aria-describedby="pcreate-weight-help">
                            <p id="pcreate-weight-help" class="pcreate-field__help">Bilangan bulat 1–65535 gram.</p>
                        </div>

                        <div class="pcreate-field">
                            <label for="price" class="pcreate-field__label">Harga (Rupiah utuh)</label>
                            <input id="price" name="price" type="number" min="0" max="999999999999" step="1"
                                   class="pcreate-input" value="{{ $priceValue }}" required
                                   aria-describedby="pcreate-price-help">
                            <p id="pcreate-price-help" class="pcreate-field__help">Contoh: 149000 (tanpa titik atau koma).</p>
                        </div>

                        <div class="pcreate-field pcreate-field--check">
                            <span class="pcreate-field__label">Status</span>
                            <label for="is_active" class="pcreate-check">
                                <input id="is_active" name="is_active" type="checkbox" value="1"
                                       class="pcreate-check__input" {{ $isActiveChecked ? 'checked' : '' }}>
                                <span class="pcreate-check__text">Aktif (tampil di katalog)</span>
                            </label>
                        </div>

                        <div class="pcreate-field pcreate-field--full">
                            <label for="description" class="pcreate-field__label">Deskripsi (opsional)</label>
                            <textarea id="description" name="description" rows="4"
                                      class="pcreate-input pcreate-textarea"
                                      aria-describedby="pcreate-description-help">{{ $descriptionValue }}</textarea>
                            <p id="pcreate-description-help" class="pcreate-field__help">Boleh dikosongkan. Deskripsi tampil di halaman produk setelah disimpan.</p>
                        </div>
                    </div>

                    <div class="pcreate-form__actions">
                        <p class="pcreate-flow">Setelah disimpan, kamu akan diarahkan ke halaman edit untuk menambahkan varian dan gambar.</p>
                        <div class="pcreate-form__buttons">
                            <a class="pcreate-btn pcreate-btn--ghost" href="{{ route('admin.products.index') }}">Batal</a>
                            <button type="submit" class="pcreate-btn pcreate-btn--primary">Simpan Produk</button>
                        </div>
                    </div>
                </form>
            </section>

            <aside class="pcreate-preview" aria-labelledby="pcreate-preview-title">
                <p class="pcreate-preview__kicker">Pratinjau Kartu</p>
                <h2 id="pcreate-preview-title" class="pcreate-preview__title">Kartu Stok Baru</h2>

                <article class="pcreate-card">
                    <header class="pcreate-card__top">
                        <span class="pcreate-card__no">Kartu Baru</span>
                        <span class="pcreate-card__badge">Draf</span>
                    </header>
                    <div class="pcreate-card__body">
                        <p class="pcreate-card__label">Nama produk</p>
                        <p class="pcreate-card__name">
                            @if ($draftName !== '')
                                {{ $draftName }}
                            @else
                                <span class="pcreate-card__placeholder">Nama produk baru</span>
                            @endif
                        </p>

                        <p class="pcreate-card__label">Kategori</p>
                        <p class="pcreate-card__category">
                            @if ($selectedCategoryName !== '')
                                {{ $selectedCategoryName }}
                            @else
                                <span class="pcreate-card__placeholder">Kategori belum dipilih</span>
                            @endif
                        </p>

                        <p class="pcreate-card__label">Harga</p>
                        <p class="pcreate-card__price">{{ $draftPrice }}</p>

                        <div class="pcreate-card__meta">
                            <p class="pcreate-card__meta-item">
                                <span class="pcreate-card__meta-label">Berat</span>
                                <span class="pcreate-card__meta-value">{{ $draftWeight }}</span>
                            </p>
                            <p class="pcreate-card__meta-item">
                                <span class="pcreate-card__meta-label">Status</span>
                                <span class="pcreate-card__status {{ $isActiveChecked ? 'pcreate-card__status--active' : 'pcreate-card__status--inactive' }}">{{ $isActiveChecked ? 'Aktif' : 'Nonaktif' }}</span>
                            </p>
                        </div>

                        <p class="pcreate-card__slug">
                            <span class="pcreate-card__slug-label">Slug</span>
                            <span class="pcreate-card__slug-note">Dibuat otomatis dari nama saat disimpan.</span>
                        </p>

                        <p class="pcreate-card__label">Deskripsi</p>
                        <p class="pcreate-card__note">
                            @if ($draftDescription !== '')
                                {{ \Illuminate\Support\Str::limit($draftDescription, 140) }}
                            @else
                                <span class="pcreate-card__note-empty">Belum ada deskripsi.</span>
                            @endif
                        </p>
                    </div>
                </article>

                <p class="pcreate-preview__hint">Varian dan gambar ditambahkan setelah produk disimpan.</p>
            </aside>
        </div>
    </div>
</x-app-layout>
