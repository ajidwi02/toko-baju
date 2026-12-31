@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-product-variant-edit.css') }}">
@endpush

<x-app-layout>
    @php
        $hasOldInput = session()->hasOldInput();

        $rawSize = old('size');
        if (is_string($rawSize) || is_int($rawSize)) {
            $sizeValue = (string) $rawSize;
        } elseif ($hasOldInput && $rawSize === null) {
            $sizeValue = '';
        } else {
            $sizeValue = (string) $variant->size;
        }

        $rawColor = old('color');
        if (is_string($rawColor) || is_int($rawColor)) {
            $colorValue = (string) $rawColor;
        } elseif ($hasOldInput && $rawColor === null) {
            $colorValue = '';
        } else {
            $colorValue = (string) $variant->color;
        }

        $rawSku = old('sku');
        if (is_string($rawSku) || is_int($rawSku)) {
            $skuValue = (string) $rawSku;
        } elseif ($hasOldInput && $rawSku === null) {
            $skuValue = '';
        } else {
            $skuValue = (string) $variant->sku;
        }

        $rawStock = old('stock');
        if (is_string($rawStock) || is_int($rawStock)) {
            $stockValue = (string) $rawStock;
        } elseif ($hasOldInput && $rawStock === null) {
            $stockValue = '';
        } else {
            $stockValue = (string) $variant->stock;
        }

        $isActiveChecked = $hasOldInput
            ? old('is_active') !== null
            : $variant->is_active;

        $previewSize = trim($sizeValue) !== '' ? $sizeValue : '—';
        $previewColor = trim($colorValue) !== '' ? $colorValue : '—';
        $previewSku = trim($skuValue) !== '' ? $skuValue : '—';

        $trimmedStock = trim($stockValue);
        $previewStock = ($trimmedStock !== '' && ctype_digit($trimmedStock))
            ? number_format((int) $trimmedStock, 0, ',', '.').' pcs'
            : '—';
    @endphp

    <div class="vtag-page">
        <header class="vtag-head">
            <div class="vtag-head__copy">
                <p class="vtag-kicker">Buku Stok Toko</p>
                <h1 class="vtag-title">Edit Varian</h1>
                <p class="vtag-meta">
                    <span class="vtag-meta__product">{{ $product->name }}</span>
                    <span class="vtag-meta__sep" aria-hidden="true">&middot;</span>
                    <span class="vtag-meta__sku">SKU {{ $variant->sku }}</span>
                </p>
            </div>
            <div class="vtag-head__side">
                <span class="vtag-stamp" aria-hidden="true">Revisi Varian</span>
                <a class="vtag-back" href="{{ route('admin.products.edit', $product) }}">&larr; Kembali ke Produk</a>
            </div>
        </header>

        @include('admin.partials.flash')

        @if ($variant->orderItems()->exists())
            <div class="vtag-lock" role="status">
                <p class="vtag-lock__title">Riwayat pesanan</p>
                <p class="vtag-lock__text">Varian ini sudah pernah dipesan, sehingga tidak bisa dihapus. Nonaktifkan dengan menghilangkan centang "Aktif".</p>
            </div>
        @endif

        @if ($errors->any())
            <div class="vtag-alert" role="alert">
                <p class="vtag-alert__title">Periksa kembali isian berikut:</p>
                <ul class="vtag-alert__list">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="vtag-layout">
            <section class="vtag-sheet" aria-labelledby="vtag-form-title">
                <div class="vtag-sheet__head">
                    <div>
                        <p class="vtag-sheet__kicker">Slip Revisi Varian</p>
                        <h2 id="vtag-form-title" class="vtag-sheet__title">Data Varian</h2>
                    </div>
                    <span class="vtag-sheet__stamp" aria-hidden="true">Varian</span>
                </div>

                <form method="POST" action="{{ route('admin.products.variants.update', [$product, $variant]) }}" class="vtag-form">
                    @csrf
                    @method('PATCH')

                    <div class="vtag-grid">
                        <div class="vtag-field">
                            <label for="size" class="vtag-field__label">Ukuran</label>
                            <input id="size" name="size" type="text" class="vtag-input"
                                   value="{{ $sizeValue }}" required maxlength="10"
                                   autocomplete="off" aria-describedby="vtag-size-help">
                            <p id="vtag-size-help" class="vtag-field__help">Mis. S, M, L, XL.</p>
                        </div>

                        <div class="vtag-field">
                            <label for="color" class="vtag-field__label">Warna</label>
                            <input id="color" name="color" type="text" class="vtag-input"
                                   value="{{ $colorValue }}" required maxlength="30"
                                   autocomplete="off" aria-describedby="vtag-color-help">
                            <p id="vtag-color-help" class="vtag-field__help">Mis. Hitam, Putih.</p>
                        </div>

                        <div class="vtag-field vtag-field--full">
                            <label for="sku" class="vtag-field__label">SKU</label>
                            <input id="sku" name="sku" type="text" class="vtag-input"
                                   value="{{ $skuValue }}" required maxlength="50"
                                   autocomplete="off" aria-describedby="vtag-sku-help">
                            <p id="vtag-sku-help" class="vtag-field__help">Harus unik di seluruh varian.</p>
                        </div>

                        <div class="vtag-field">
                            <label for="stock" class="vtag-field__label">Stok</label>
                            <input id="stock" name="stock" type="number" min="0" step="1"
                                   class="vtag-input" value="{{ $stockValue }}" required
                                   aria-describedby="vtag-stock-help">
                            <p id="vtag-stock-help" class="vtag-field__help">Bilangan bulat 0 atau lebih.</p>
                        </div>

                        <div class="vtag-field vtag-field--check">
                            <span class="vtag-field__label">Status</span>
                            <label for="is_active" class="vtag-check">
                                <input id="is_active" name="is_active" type="checkbox" value="1"
                                       class="vtag-check__input" aria-describedby="vtag-active-help"
                                       {{ $isActiveChecked ? 'checked' : '' }}>
                                <span class="vtag-check__text">Aktif (bisa dibeli)</span>
                            </label>
                            <p id="vtag-active-help" class="vtag-field__help">Hilangkan centang untuk menonaktifkan varian tanpa menghapusnya.</p>
                        </div>
                    </div>

                    <p class="vtag-form__note">Perubahan hanya berlaku untuk varian ini. Menghapus varian dilakukan dari halaman edit produk.</p>

                    <div class="vtag-form__actions">
                        <a class="vtag-btn vtag-btn--ghost" href="{{ route('admin.products.edit', $product) }}">Batal</a>
                        <button type="submit" class="vtag-btn vtag-btn--primary">Simpan Perubahan</button>
                    </div>
                </form>
            </section>

            <aside class="vtag-preview" aria-labelledby="vtag-preview-title">
                <p class="vtag-preview__kicker">Pratinjau Tag</p>
                <h2 id="vtag-preview-title" class="vtag-preview__title">Tag Varian</h2>

                <article class="vtag-tag">
                    <div class="vtag-tag__top">
                        <span class="vtag-tag__brand">Buku Stok Toko</span>
                        <span class="vtag-tag__badge {{ $isActiveChecked ? 'vtag-tag__badge--active' : 'vtag-tag__badge--inactive' }}">{{ $isActiveChecked ? 'Aktif' : 'Nonaktif' }}</span>
                    </div>

                    <p class="vtag-tag__label">Ukuran</p>
                    <p class="vtag-tag__size">{{ $previewSize }}</p>
                    <p class="vtag-tag__color">{{ $previewColor }}</p>

                    <dl class="vtag-tag__rows">
                        <dt>Produk</dt>
                        <dd>{{ $product->name }}</dd>
                        <dt>SKU</dt>
                        <dd>{{ $previewSku }}</dd>
                        <dt>Stok</dt>
                        <dd>{{ $previewStock }}</dd>
                    </dl>

                    <p class="vtag-tag__note">Tag ini hanya pratinjau. Perubahan baru tersimpan setelah kamu menekan Simpan Perubahan.</p>
                </article>
            </aside>
        </div>
    </div>
</x-app-layout>
