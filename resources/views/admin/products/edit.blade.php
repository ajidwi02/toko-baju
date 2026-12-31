@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-product-edit.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/admin-product-edit.js') }}" defer></script>
@endpush

<x-app-layout>
    <div class="pform-page" data-pform-root>
        <header class="pform-head">
            <div class="pform-head__copy">
                <p class="pform-kicker">Buku Stok Toko</p>
                <h1 class="pform-title">Edit Produk</h1>
                <p class="pform-meta">
                    <span class="pform-meta__name">{{ $product->name }}</span>
                    <span class="pform-meta__sep" aria-hidden="true">&middot;</span>
                    <span>{{ $product->category->name }}</span>
                    <span class="pform-meta__sep" aria-hidden="true">&middot;</span>
                    <span>Rp {{ number_format($product->price, 0, ',', '.') }}</span>
                </p>
            </div>
            <div class="pform-head__side">
                <span class="pform-stamp" aria-hidden="true">Revisi Stok</span>
                <a class="pform-back" href="{{ route('admin.products.index') }}">&larr; Kembali ke Daftar</a>
            </div>
        </header>

        @include('admin.partials.flash')

        @if ($errors->any())
            <div class="pform-alert" role="alert">
                <p class="pform-alert__title">Periksa kembali isian berikut:</p>
                <ul class="pform-alert__list">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @php
            $isActiveChecked = session()->hasOldInput()
                ? old('is_active') !== null
                : $product->is_active;
        @endphp

        <div class="pform-layout">
            <nav class="pform-index" aria-label="Bagian halaman">
                <p class="pform-index__title">Isi Lembar</p>
                <ul class="pform-index__list">
                    <li class="pform-index__item">
                        <a class="pform-index__link" href="#pform-data">
                            <span class="pform-index__no" aria-hidden="true">01</span>
                            Data Produk
                        </a>
                    </li>
                    <li class="pform-index__item">
                        <a class="pform-index__link" href="#pform-images">
                            <span class="pform-index__no" aria-hidden="true">02</span>
                            Gambar Produk
                        </a>
                    </li>
                    <li class="pform-index__item">
                        <a class="pform-index__link" href="#pform-variants">
                            <span class="pform-index__no" aria-hidden="true">03</span>
                            Tambah Varian
                        </a>
                    </li>
                </ul>
            </nav>

            <div class="pform-main">
                <section id="pform-data" class="pform-sheet" aria-labelledby="pform-data-title">
                    <header class="pform-sheet__head">
                        <span class="pform-sheet__no" aria-hidden="true">01</span>
                        <div>
                            <h2 id="pform-data-title" class="pform-sheet__title">Data Produk</h2>
                            <p class="pform-sheet__note">Perbarui nama, kategori, berat, harga, dan status tampil produk.</p>
                        </div>
                    </header>

                    <form method="POST" action="{{ route('admin.products.update', $product) }}" class="pform-form">
                        @csrf
                        @method('PUT')

                        <div class="pform-grid">
                            <div class="pform-field pform-field--full">
                                <label for="name" class="pform-field__label">Nama Produk</label>
                                <input id="name" name="name" type="text"
                                       value="{{ old('name', $product->name) }}"
                                       class="pform-input" required aria-describedby="pform-name-help">
                                <p id="pform-name-help" class="pform-help">Slug dibuat otomatis dari nama.</p>
                            </div>

                            <div class="pform-field">
                                <label for="category_id" class="pform-field__label">Kategori</label>
                                <select id="category_id" name="category_id" class="pform-input" required>
                                    <option value="">-- Pilih Kategori --</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}"
                                            {{ (string) old('category_id', $product->category_id) === (string) $category->id ? 'selected' : '' }}>
                                            {{ $category->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="pform-field">
                                <label for="weight_gram" class="pform-field__label">Berat (gram)</label>
                                <input id="weight_gram" name="weight_gram" type="number" min="1"
                                       value="{{ old('weight_gram', $product->weight_gram) }}"
                                       class="pform-input" required>
                            </div>

                            <div class="pform-field">
                                <label for="price" class="pform-field__label">Harga (Rupiah utuh)</label>
                                <input id="price" name="price" type="number" min="0" step="1"
                                       value="{{ old('price', $product->price) }}"
                                       class="pform-input" required aria-describedby="pform-price-help">
                                <p id="pform-price-help" class="pform-help">Contoh: 149000 (tanpa titik atau koma).</p>
                            </div>

                            <div class="pform-field pform-field--check">
                                <span class="pform-field__label">Status</span>
                                <label for="is_active" class="pform-check">
                                    <input id="is_active" name="is_active" type="checkbox" value="1"
                                           class="pform-check__input" {{ $isActiveChecked ? 'checked' : '' }}>
                                    <span class="pform-check__text">Aktif (tampil di katalog)</span>
                                </label>
                            </div>

                            <div class="pform-field pform-field--full">
                                <label for="description" class="pform-field__label">Deskripsi (opsional)</label>
                                <textarea id="description" name="description" rows="4"
                                          class="pform-input pform-textarea">{{ old('description', $product->description) }}</textarea>
                            </div>
                        </div>

                        <div class="pform-form__actions">
                            <button type="submit" class="pform-btn pform-btn--ink">Simpan Perubahan</button>
                        </div>
                    </form>
                </section>

                <section id="pform-images" class="pform-sheet" aria-labelledby="pform-images-title">
                    <header class="pform-sheet__head">
                        <span class="pform-sheet__no" aria-hidden="true">02</span>
                        <div>
                            <h2 id="pform-images-title" class="pform-sheet__title">Gambar Produk</h2>
                            <p class="pform-sheet__note">Unggah beberapa gambar sekaligus, lalu pilih satu sebagai gambar utama.</p>
                        </div>
                    </header>

                    <div class="pform-upload">
                        <form method="POST" action="{{ route('admin.products.images.store', $product) }}"
                              enctype="multipart/form-data" class="pform-upload__form">
                            @csrf
                            <div class="pform-field">
                                <label for="pform-images-input" class="pform-field__label">Unggah gambar (bisa pilih beberapa sekaligus)</label>
                                <input id="pform-images-input" name="images[]" type="file" multiple accept="image/*"
                                       class="pform-input pform-input--file" required aria-describedby="pform-images-help">
                                <p id="pform-images-help" class="pform-help">JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB per gambar.</p>
                            </div>
                            <button type="submit" class="pform-btn pform-btn--accent">Unggah</button>
                        </form>
                    </div>

                    @if ($product->images->isEmpty())
                        <p class="pform-empty">Belum ada gambar.</p>
                    @else
                        <div class="pform-gallery">
                            @foreach ($product->images as $image)
                                <figure class="pform-figure">
                                    <div class="pform-figure__frame">
                                        <img src="{{ Storage::url($image->image_path) }}"
                                             alt="Gambar {{ $product->name }}"
                                             width="320" height="320" loading="lazy" decoding="async">
                                        @if ($image->is_primary)
                                            <span class="pform-badge pform-badge--primary">Gambar Utama</span>
                                        @endif
                                    </div>

                                    <figcaption class="pform-figure__meta">
                                        <span class="pform-figure__order">Lembar {{ $loop->iteration }}</span>
                                        <div class="pform-figure__actions">
                                            @if (! $image->is_primary)
                                                <form method="POST"
                                                      action="{{ route('admin.products.images.primary', [$product, $image]) }}"
                                                      class="pform-form-inline">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="pform-action pform-action--primary">Jadikan Utama</button>
                                                </form>
                                            @endif

                                            <form method="POST"
                                                  action="{{ route('admin.products.images.destroy', [$product, $image]) }}"
                                                  class="pform-form-inline pform-confirm-form"
                                                  data-pform-title="Hapus gambar?"
                                                  data-pform-name="{{ $product->name }}"
                                                  onsubmit="return confirm('Hapus gambar ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="pform-action pform-action--danger">Hapus</button>
                                            </form>
                                        </div>
                                    </figcaption>
                                </figure>
                            @endforeach
                        </div>
                    @endif
                </section>

                <section id="pform-variants" class="pform-sheet" aria-labelledby="pform-variants-title">
                    <header class="pform-sheet__head">
                        <span class="pform-sheet__no" aria-hidden="true">03</span>
                        <div>
                            <h2 id="pform-variants-title" class="pform-sheet__title">Tambah Varian</h2>
                            <p class="pform-sheet__note">Catat ukuran, warna, SKU, dan stok untuk setiap varian produk.</p>
                        </div>
                    </header>

                    <div class="pform-block">
                        <h3 class="pform-subhead">Daftar Varian</h3>

                        @if ($product->variants->isEmpty())
                            <p class="pform-empty">Belum ada varian.</p>
                        @else
                            <div class="pform-table-wrap">
                                <table class="pform-table">
                                    <caption class="visually-hidden">Daftar varian produk {{ $product->name }}</caption>
                                    <thead>
                                        <tr>
                                            <th scope="col">Ukuran</th>
                                            <th scope="col">Warna</th>
                                            <th scope="col">SKU</th>
                                            <th scope="col">Stok</th>
                                            <th scope="col">Status</th>
                                            <th scope="col">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($product->variants as $variant)
                                            <tr class="pform-row">
                                                <td data-label="Ukuran">{{ $variant->size }}</td>
                                                <td data-label="Warna">{{ $variant->color }}</td>
                                                <td data-label="SKU"><span class="pform-mono">{{ $variant->sku }}</span></td>
                                                <td data-label="Stok"><span class="pform-stock">{{ $variant->stock }}</span></td>
                                                <td data-label="Status">
                                                    <span class="pform-badge {{ $variant->is_active ? 'pform-badge--active' : 'pform-badge--inactive' }}">
                                                        {{ $variant->is_active ? 'Aktif' : 'Nonaktif' }}
                                                    </span>
                                                </td>
                                                <td data-label="Aksi">
                                                    <div class="pform-actions">
                                                        <a href="{{ route('admin.products.variants.edit', [$product, $variant]) }}"
                                                           class="pform-action pform-action--edit">Edit</a>
                                                        <form method="POST"
                                                              action="{{ route('admin.products.variants.destroy', [$product, $variant]) }}"
                                                              class="pform-form-inline pform-confirm-form"
                                                              data-pform-title="Hapus varian?"
                                                              data-pform-name="{{ $variant->size }} / {{ $variant->color }}"
                                                              onsubmit="return confirm('Hapus varian ini?');">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="pform-action pform-action--danger">Hapus</button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>

                    <div class="pform-block pform-add">
                        <h3 class="pform-subhead">Tambah Varian Baru</h3>
                        <form method="POST" action="{{ route('admin.products.variants.store', $product) }}" class="pform-form">
                            @csrf
                            <div class="pform-add-grid">
                                <div class="pform-field">
                                    <label for="new-size" class="pform-field__label">Ukuran</label>
                                    <input id="new-size" name="size" type="text" value="{{ old('size') }}"
                                           placeholder="M" maxlength="10" class="pform-input" required>
                                </div>
                                <div class="pform-field">
                                    <label for="new-color" class="pform-field__label">Warna</label>
                                    <input id="new-color" name="color" type="text" value="{{ old('color') }}"
                                           placeholder="Hitam" maxlength="30" class="pform-input" required>
                                </div>
                                <div class="pform-field">
                                    <label for="new-sku" class="pform-field__label">SKU</label>
                                    <input id="new-sku" name="sku" type="text" value="{{ old('sku') }}"
                                           placeholder="KAOS-HTM-M" maxlength="50" class="pform-input" required>
                                </div>
                                <div class="pform-field">
                                    <label for="new-stock" class="pform-field__label">Stok</label>
                                    <input id="new-stock" name="stock" type="number" min="0" step="1"
                                           value="{{ old('stock', 0) }}" class="pform-input" required>
                                </div>
                                <div class="pform-add-grid__submit">
                                    <button type="submit" class="pform-btn pform-btn--ink">Tambah</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </section>
            </div>
        </div>

        <dialog id="pform-delete-dialog" class="pform-dialog" aria-labelledby="pform-dialog-title">
            <p class="pform-dialog__kicker">Konfirmasi Hapus</p>
            <h2 id="pform-dialog-title" class="pform-dialog__title">Hapus item?</h2>
            <p class="pform-dialog__name" data-pform-dialog-name></p>
            <p class="pform-dialog__hint">Tindakan ini tidak dapat dibatalkan.</p>
            <div class="pform-dialog__actions">
                <button type="button" class="pform-btn pform-btn--ghost" data-pform-cancel>Batal</button>
                <button type="button" class="pform-btn pform-btn--danger" data-pform-confirm>Ya, hapus</button>
            </div>
        </dialog>
    </div>
</x-app-layout>
