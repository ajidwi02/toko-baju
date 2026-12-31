# PLAN-10 — Redesign Halaman Edit Produk Admin (Retro "Lembar Perubahan Stok")

> Dokumen eksekusi untuk junior programmer / model AI kecil.
> Kerjakan task berurutan. Jangan improvisasi di luar dokumen.
> Dokumen ini hanya rencana; jangan mengubah kode sebelum task dikerjakan terpisah.

## 1. Tujuan dan Hasil Akhir

Halaman `GET /admin/products/{product}/edit` menjadi **"Lembar Perubahan Stok"** dalam identitas **Buku Stok Toko** yang sudah dipakai halaman daftar produk (PLAN-09): header stempel, indeks bagian lengket di desktop, tiga lembar berurutan (Data Produk, Gambar Produk, Varian), galeri gambar, tabel varian yang berubah menjadi kartu di mobile, dan dialog konfirmasi hapus kustom untuk gambar/varian.

Halaman responsif 320–1440 px, memakai motion terukur (satu rangkaian masuk + stagger + hover/focus + dialog) yang menghormati `prefers-reduced-motion`, serta ringan: CSS/JS statis tanpa build tool/package baru, tanpa query tambahan/N+1, dan tanpa pergeseran layout gambar.

Seluruh fungsi lama tetap sama: update produk, unggah banyak gambar, jadikan gambar utama, hapus gambar, tambah/edit/hapus varian, pesan flash/error, serta fallback `confirm()` native bila JavaScript atau `<dialog>` tidak didukung. Backend, route, validasi, database, dan halaman admin lain **tidak berubah**.

## 2. Cakupan dan Non-Cakupan

**Termasuk**
- Tulis ulang `resources/views/admin/products/edit.blade.php`.
- `public/css/admin-product-edit.css` [BARU].
- `public/js/admin-product-edit.js` [BARU].
- `tests/Feature/Admin/AdminProductEditPageFrontendTest.php` [BARU] (8 tes).
- Dokumen `plans/PLAN-10-ADMIN-PRODUCT-EDIT-PAGE-RETRO.md` [BARU] (dokumen ini).

**TIDAK termasuk**
- Menu/halaman lain: `/admin`, `/admin/categories`, `/admin/products` (index), `/admin/products/create`, `/admin/products/{product}/variants/{variant}/edit`, halaman customer, auth, keranjang, checkout, order.
- Mengubah `resources/views/admin/products/form.blade.php` (dipakai `create.blade.php`), `create.blade.php`, `index.blade.php`, `variants/edit.blade.php`, `_pagination.blade.php`.
- Mengubah `resources/views/layouts/app.blade.php` (stack sudah ada), `layouts/navigation.blade.php`, `admin/partials/*`.
- Mengubah `public/css/admin-products.css`, `public/js/admin-products.js`, `admin.css`, `base.css`, `storefront.css`, `retro.js`, atau aset halaman lain.
- Backend: `routes/web.php`, middleware, `Admin/ProductController`, `Admin/ProductImageController`, `Admin/ProductVariantController`, `ProductRequest`, `ProductImagesRequest`, `ProductVariantRequest`, model, migration, seeder, factory.
- Package baru (composer/npm), build tool, `@vite`, Alpine, AJAX/fetch/XHR, endpoint/migration/fitur baru (drag-reorder gambar, edit varian inline, pratinjau lokal sebelum unggah, hapus produk dari halaman edit, bulk action).
- Mengubah `plans/FASE-*.md` atau melakukan commit.

**Keputusan user yang sudah dikunci**
1. Arah visual: **lanjut "Buku Stok Toko"** (konsisten PLAN-09; edit sebagai "Lembar Perubahan Stok").
2. Struktur: **satu halaman gulir + indeks bagian lengket** (tanpa tab/accordion; semua section terlihat).
3. Konfirmasi hapus gambar/varian: **dialog retro kustom + fallback `confirm()` native**.
4. Motion: **terukur** — satu rangkaian masuk bertahap, hover/focus halus, dialog membuka, `prefers-reduced-motion` dimatikan.

## 3. Kondisi Kode Saat Ini

- **Route** `routes/web.php:54-78`: grup prefix `admin`, name `admin.`, middleware `['auth','admin']`. Resource `products` kecuali `show`; route tambahan:
  - `POST /admin/products/{product}/variants` → `admin.products.variants.store`
  - `GET /admin/products/{product}/variants/{variant}/edit` → `admin.products.variants.edit`
  - `PATCH /admin/products/{product}/variants/{variant}` → `admin.products.variants.update`
  - `DELETE /admin/products/{product}/variants/{variant}` → `admin.products.variants.destroy`
  - `POST /admin/products/{product}/images` → `admin.products.images.store`
  - `PATCH /admin/products/{product}/images/{image}/primary` → `admin.products.images.primary`
  - `DELETE /admin/products/{product}/images/{image}` → `admin.products.images.destroy`
- **Controller** `app/Http/Controllers/Admin/ProductController.php:51-66` (`edit`): sudah eager-load `category`, `variants` (urut `size`, lalu `color`), `images` (urut `is_primary desc`, lalu `sort_order`), dan `$categories = Category::orderBy('name')->get()`. Return `view('admin.products.edit', compact('product', 'categories'))`. **Tidak perlu diubah.**
- **Lazy loading guard** `app/Providers/AppServiceProvider.php:29`: `Model::preventLazyLoading(! app()->isProduction())` aktif di dev/test. View wajib hanya memakai relasi yang sudah di-load (`$product->category`, `$product->variants`, `$product->images`); jangan akses `$product->primaryImage` atau relasi lain.
- **View sekarang** `resources/views/admin/products/edit.blade.php` (190 baris): `<x-app-layout>`, header `<h2>Edit Produk: ...</h2>` + link "Kembali ke Daftar", `@include('admin.partials.flash')`, `@include('admin.partials.errors')` (Tailwind tidak dimuat), 3 blok Tailwind:
  1. Form update (`route('admin.products.update', $product)`, `@csrf`, `@method('PUT')`) yang `@include('admin.products.form')` + tombol `Simpan Perubahan`.
  2. Form upload banyak gambar (`route('admin.products.images.store', $product)`, `enctype="multipart/form-data"`, `name="images[]"`, `multiple`, `accept="image/*"`) + grid gambar (`Storage::url($image->image_path)`, badge `Gambar Utama` atau form PATCH `admin.products.images.primary`, form DELETE `admin.products.images.destroy` dengan `onsubmit="return confirm('Hapus gambar ini?');"`, tombol `Jadikan Utama`/`Hapus`), empty `Belum ada gambar.`
  3. Tabel varian (kolom `Ukuran, Warna, SKU, Stok, Status, Aksi`; status `Aktif`/`Nonaktif`; link Edit ke `admin.products.variants.edit`; form DELETE `admin.products.variants.destroy` dengan `onsubmit="return confirm('Hapus varian ini?');"`), empty `Belum ada varian.`, lalu form `Tambah Varian` (`route('admin.products.variants.store', $product)`, `@csrf`, field `size`, `color`, `sku`, `stock`, id `new-size`, `new-color`, `new-sku`, `new-stock`, default `old('stock', 0)`, tombol `Tambah`).
- **Partial form bersama** `resources/views/admin/products/form.blade.php`: dipakai `edit.blade.php` dan `create.blade.php`. Field: `name` (text, required), `category_id` (select, required, opsi `-- Pilih Kategori --`, selected via `(string) old(...) === (string) id`), `weight_gram` (number min=1, required, default 250 saat create), `price` (number min=0 step=1, required, help "Contoh: 149000 (tanpa titik atau koma)."), `is_active` (checkbox value=1), `description` (textarea rows=4, opsional). Logika checkbox:

  ```php
  $isActiveChecked = session()->hasOldInput()
      ? old('is_active') !== null
      : ($isEdit ? $product->is_active : true);
  ```

  **Jangan ubah file ini**; salin field yang sama ke `edit.blade.php` dengan id/name/old logic identik (khusus edit: `$product->is_active` saat tidak ada old input).
- **Layout admin** `resources/views/layouts/app.blade.php`: sudah memuat Google Fonts (Barlow Condensed 400–800, Roboto Slab 700), `css/base.css`, `css/admin.css`, `@stack('styles')` setelah `admin.css`, `@stack('scripts')` sebelum `</body>`. Slot `$header` dirender di `.admin-pagehead > .admin-pagehead__inner`; konten di `.admin-content`. **Tidak perlu diubah.**
- **Referensi pola "Buku Stok Toko"**: `resources/views/admin/products/index.blade.php`, `public/css/admin-products.css`, `public/js/admin-products.js`, `plans/PLAN-09-ADMIN-PRODUCTS-PAGE-RETRO.md` — pelajari polanya (push aset di atas `<x-app-layout>`, prefix class, token warna, dialog + fallback native, ES5 IIFE), tetapi **jangan mengubah file tersebut** dan jangan memakai prefix `.stock-` untuk halaman edit.
- **CSS yang sudah dimuat**: `public/css/admin.css` punya fallback yang ikut mengenai elemen di `.admin-content` (`h2`, `h3`, `table`, `th`, `td`, `input[type=text|number|file|...]`, `select`, `textarea`, `label`, `button[type=submit]`). CSS baru harus menang spesifisitas dengan scope `.pform-page ...` tanpa `!important`. `base.css` menyediakan token: `--color-paper`, `--color-paper-light`, `--color-ink`, `--color-ink-soft`, `--color-label-dark`, `--color-label-text`, `--color-indigo-900`, `--color-accent-red/green/orange/yellow`, `--font-display`, `--font-slab`, `--font-ui`, `--radius-label`, `--radius-pill`, `--ease-out`, `--dur-fast`, `--dur-mid`, utilitas `.visually-hidden`, `.notice`, dan `:focus-visible`.
- **Flash/error**: `admin/partials/flash.blade.php` memakai `.notice` dari `base.css` → tetap `@include('admin.partials.flash')`. `admin/partials/errors.blade.php` memakai Tailwind → jangan di-include; buat blok error lokal `.pform-alert`.
- **Model** `Product`: relasi `category()` belongsTo, `variants()` hasMany, `images()` hasMany; kolom `name`, `price` (int), `weight_gram` (int), `is_active` (bool), `description`. `ProductImage`: `image_path`, `is_primary`, `sort_order`. `ProductVariant`: `size`, `color`, `sku`, `stock`, `is_active`.
- **Tes terkait** (jangan diubah/dihapus): `tests/Feature/Admin/AdminProductTest.php` (baris 72–88 mengassert halaman edit 200 + teks `Data Produk`, `Gambar Produk`, `Tambah Varian`), `AdminProductImageTest.php`, `AdminProductVariantTest.php`, `AdminAccessTest.php`, `FrontendAssetsTest.php`, `AdminProductsPageFrontendTest.php`. Baseline `php artisan test` = **188 passed** (diverifikasi 2026-12-26). Catatan: `AGENTS.md` masih menulis 155 (basi); pakai 188.

## 4. Keputusan Teknis dan Alasan

| Keputusan | Alasan |
|---|---|
| Konsep "Lembar Perubahan Stok": header `.pform-head` (kicker `Buku Stok Toko`, `<h1>Edit Produk`, meta nama · kategori · harga, stempel `Revisi Stok`), indeks lengket `.pform-index`, tiga lembar `.pform-sheet` (Data Produk, Gambar Produk, Varian), dialog `.pform-dialog` | Melanjutkan identitas Buku Stok Toko halaman daftar produk; terasa satu buku kerja admin, bukan formulir Tailwind mentah. |
| Aset terpisah `admin-product-edit.css` + `admin-product-edit.js` berbprefix `.pform-`, dimuat lewat `@push('styles')`/`@push('scripts')` dari view edit saja | Isolasi scope: halaman lain tidak memuat payload baru; kontrak tes `admin-products.css` (prefix `.stock-`, tepat 7 keyframe) tidak tersentuh; layout tidak diubah. |
| Satu halaman gulir + indeks anchor lengket (≥1024 px dua kolom `216px minmax(0,1fr)`; <1024 px satu kolom, indeks statis berisi chip yang wrap) | Semua form selalu ada di DOM (tidak ada error validasi tersembunyi di tab), tanpa JS tab; mobile tetap ringkas; anchor memakai perilaku native. |
| Field produk ditulis ulang di `edit.blade.php` dengan id/name/old logic identik, bukan mengubah `form.blade.php` | `form.blade.php` dipakai halaman create (di luar cakupan); perilaku validasi/old input edit dipertahankan. |
| Satu `<dialog id="pform-delete-dialog">` dipakai bersama untuk hapus gambar & varian; tiap form hapus memakai class `.pform-confirm-form`, `data-pform-title`, `data-pform-name`, dan fallback inline `onsubmit` | Konsisten dengan pola PLAN-09; `textContent` + `showModal` + `form.submit()` mencegah double-confirm; tanpa JS tetap `confirm()` native. |
| Tidak ada perubahan controller/route/model/migration | `edit()` sudah eager-load `category`, `variants`, `images`; tidak ada query tambahan. `preventLazyLoading` di dev/test akan menangkap pelanggaran. |
| Gambar galeri `loading="lazy" width="320" height="320" decoding="async"` + CSS `aspect-ratio: 1 / 1; object-fit: cover` | Menghindari CLS dan memuat gambar di bawah lipatan secara malas; tanpa JS/pustaka gambar. |
| Motion CSS-only: **tepat 7** keyframe berprefix `pform-`, hanya `transform`/`opacity`, durasi ≤500 ms, tanpa loop; transisi hover/focus ≤200 ms; blok `@media (prefers-reduced-motion: reduce)` paling akhir | Ringan, deterministik, diuji statis, menghormati reduced motion; tanpa animasi properti layout. |
| ES5 IIFE strict untuk JS; tanpa arrow/const/let/fetch/XHR/innerHTML/console/requestSubmit | Konsisten dengan aset statis existing (tanpa build/transpile) dan pola lolos tes PLAN-09. |
| Semua selector CSS diawali `.pform-`; hanya token `base.css` + `rgba(27, 27, 27, ...)`; tanpa hex mentah/`!important`/`overflow-x`/`backdrop-filter`/`infinite`/`@import`/`url(`/`@media print`/`@font-face` | Mencegah bocor ke halaman lain dan menjaga palet retro; meniru kontrak bersih PLAN-09 tanpa mewarisi 5 rgba non-tinta. |
| Breakpoint tetap: `min-width: 1024px` (layout 2 kolom + grid form 2 kolom), `max-width: 899px` (tabel varian → kartu `data-label`), `max-width: 520px` (stack vertikal), `max-width: 480px` (rapat, dialog `calc(100vw - 24px)`) | Konsisten dengan 899/520/480 PLAN-09; tidak ada horizontal scroll di 320 px. |

## 5. Kontrak

### 5.1 URL, Method, Route, Middleware

| Halaman/aksi | Method | URL | Name | Middleware | Payload/CSRF |
|---|---|---|---|---|---|
| Tampil edit | GET | `/admin/products/{product}/edit` | `admin.products.edit` | `web`, `auth`, `admin` | — |
| Update produk | PUT/POST (`@method('PUT')`) | `/admin/products/{product}` | `admin.products.update` | `web`, `auth`, `admin` | `@csrf`, multipart/tidak wajib |
| Unggah gambar | POST | `/admin/products/{product}/images` | `admin.products.images.store` | `web`, `auth`, `admin` | `@csrf`, `enctype="multipart/form-data"`, `images[]` |
| Jadikan utama | PATCH/POST (`@method('PATCH')`) | `/admin/products/{product}/images/{image}/primary` | `admin.products.images.primary` | `web`, `auth`, `admin` | `@csrf` |
| Hapus gambar | DELETE/POST (`@method('DELETE')`) | `/admin/products/{product}/images/{image}` | `admin.products.images.destroy` | `web`, `auth`, `admin` | `@csrf` |
| Tambah varian | POST | `/admin/products/{product}/variants` | `admin.products.variants.store` | `web`, `auth`, `admin` | `@csrf` |
| Edit varian | GET | `/admin/products/{product}/variants/{variant}/edit` | `admin.products.variants.edit` | `web`, `auth`, `admin` | — |
| Hapus varian | DELETE/POST (`@method('DELETE')`) | `/admin/products/{product}/variants/{variant}` | `admin.products.variants.destroy` | `web`, `auth`, `admin` | `@csrf` |

**Tidak berubah**: tidak ada route/endpoint/controller baru. URL di atas adalah kontrak existing; view hanya merender `route(...)`.

### 5.2 Request/Validasi Existing (tidak diubah)

- **Update produk** (`ProductRequest`): `name` required string max:255; `category_id` required integer `exists:categories,id`; `description` nullable string; `price` required integer min:0 max:999999999999; `weight_gram` required integer min:1 max:65535; `is_active` nullable boolean. Checkbox mengirim `"1"` atau tidak terkirim sama sekali; `$product->is_active` harus tetap bool.
- **Unggah gambar** (`ProductImagesRequest`): `images` required array min:1; `images.*` required image mimes `jpeg,jpg,png,webp` max:2048 KB.
- **Tambah varian** (`ProductVariantRequest` store): `size` required string max:10; `color` required string max:30; `sku` required string max:50 unik di `product_variants`; `stock` required integer min:0; `is_active` nullable boolean (form tambah tidak mengirimnya → default DB). Keunikan kombinasi `size+color` per `product_id` divalidasi via `after()`/Rule existing; pesan error masuk ke `$errors`.
- **Hapus varian** gagal (varian punya item order) → controller redirect dengan error/notice; view hanya menampilkan `admin.partials.flash` + error validasi.

### 5.3 Kontrak Markup dan Teks yang Wajib Dipertahankan

- `<x-app-layout>` di atas, `@push('styles')` → `<link rel="stylesheet" href="{{ asset('css/admin-product-edit.css') }}">`; `@push('scripts')` → `<script src="{{ asset('js/admin-product-edit.js') }}" defer></script>`. **Hanya** dua aset itu (tanpa `@vite`, tanpa `admin-products.css`, tanpa `retro.js`).
- Root `<div class="pform-page" data-pform-root>`; semua selector CSS baru diawali `.pform-`.
- Header `.pform-head`: `.pform-kicker` "Buku Stok Toko"; `<h1 class="pform-title">Edit Produk</h1>`; `.pform-meta` berisi nama produk (escape `{{ $product->name }}`), nama kategori (`{{ $product->category->name }}`), harga terformat `Rp {{ number_format($product->price, 0, ',', '.') }}`; stempel `.pform-stamp` "Revisi Stok"; link `.pform-back` `href="{{ route('admin.products.index') }}"` teks `Kembali ke Daftar`.
- Flash: `@include('admin.partials.flash')` (memakai `.notice` base.css). Error validasi lokal:
  ```blade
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
  ```
  Jangan `@include('admin.partials.errors')`.
- Indeks lengket `.pform-index` (`<nav aria-label="Bagian halaman">`) berisi tautan anchor: `#pform-data` "Data Produk", `#pform-images` "Gambar Produk", `#pform-variants` "Tambah Varian". Tiga `<section class="pform-sheet">` ber-id sama: `pform-data` (`<h2>Data Produk</h2>`), `pform-images` (`<h2>Gambar Produk</h2>`), `pform-variants` (`<h2>Tambah Varian</h2>` + subjudul tabel). Teks `<h2>Data Produk</h2>`, `Gambar Produk`, `Tambah Varian` wajib ada (tes existing).
- **Form produk** (`action="{{ route('admin.products.update', $product) }}" method="POST"` + `@csrf @method('PUT')`): field dengan `id`/`name` persis `name`, `category_id`, `weight_gram`, `price`, `is_active`, `description`; `old()` diutamakan; checkbox pakai logika identik partial:
  ```php
  $isActiveChecked = session()->hasOldInput()
      ? old('is_active') !== null
      : $product->is_active;
  ```
  `value="{{ old('name', $product->name) }}"`, `category_id` selected `(string) old('category_id', $product->category_id) === (string) $category->id`, `weight_gram` `old('weight_gram', $product->weight_gram)`, `price` `old('price', $product->price)`, `description` `old('description', $product->description)`, `checked` bila `$isActiveChecked`. Tombol submit `Simpan Perubahan`.
- **Bagian gambar**: form upload `action="{{ route('admin.products.images.store', $product) }}" method="POST" enctype="multipart/form-data"` `@csrf`, `<input type="file" name="images[]" id="pform-images-input" multiple accept="image/*" required>` + label `Unggah`, tombol submit `Unggah` (atau teks "Unggah Gambar" — cukup mengandung `Unggah`). Grid `.pform-gallery`:
  - Bila `$product->images->isEmpty()`: `<p class="pform-empty">Belum ada gambar.</p>`.
  - Tiap gambar index `$image`: `<img src="{{ Storage::url($image->image_path) }}" alt="Gambar {{ $product->name }}" width="320" height="320" loading="lazy" decoding="async">`; badge `.pform-badge` teks `Gambar Utama` bila `$image->is_primary`; form PATCH primary (`.pform-form-inline`) action `route('admin.products.images.primary', [$product, $image])`, `@csrf @method('PATCH')`, tombol `Jadikan Utama` (hanya bila belum primary); form hapus class `pform-confirm-form` action `route('admin.products.images.destroy', [$product, $image])`, `@csrf @method('DELETE')`, atribut `data-pform-title="Hapus gambar?"`, `data-pform-name="{{ $product->name }}"`, tombol submit `Hapus` dengan atribut `onsubmit="return confirm('Hapus gambar ini?');"` pada `<form>` (fallback native tanpa JS), tanpa link edit.
- **Bagian varian**: bila kosong `<p class="pform-empty">Belum ada varian.</p>`; tabel `.pform-table` dengan `<thead>` kolom `Ukuran`, `Warna`, `SKU`, `Stok`, `Status`, `Aksi`; tiap baris `tr.pform-row` dengan `data-label` pada `<td>` = nama kolomnya (untuk kartu mobile via `content: attr(data-label)`). Sel: `{{ $variant->size }}`, `{{ $variant->color }}`, `{{ $variant->sku }}`, `{{ $variant->stock }}`, badge `Aktif`/`Nonaktif` (`$variant->is_active ? 'Aktif' : 'Nonaktif'`), aksi: link `Edit` (`route('admin.products.variants.edit', [$product, $variant])`) + form hapus `DELETE` `route('admin.products.variants.destroy', [$product, $variant])`, `@csrf @method('DELETE')`, class `pform-confirm-form`, `data-pform-title="Hapus varian?"`, `data-pform-name="{{ $variant->size }} / {{ $variant->color }}"`, tombol `Hapus`, `onsubmit="return confirm('Hapus varian ini?');"`.
  - Form tambah: `action="{{ route('admin.products.variants.store', $product) }}" method="POST"` `@csrf`; field `size` (`id="new-size"`, `name="size"`, `value="{{ old('size') }}"`, required, maxlength 10), `color` (`id="new-color"`, `name="color"`, `value="{{ old('color') }}"`, required, maxlength 30), `sku` (`id="new-sku"`, `name="sku"`, `value="{{ old('sku') }}"`, required, maxlength 50), `stock` (`id="new-stock"`, `name="stock"`, type number min=0 step=1, `value="{{ old('stock', 0) }}"`, required); tombol submit `Tambah`. Tidak ada input `is_active` di form tambah.
- **Dialog global** (satu kali di akhir halaman): `<dialog id="pform-delete-dialog" class="pform-dialog" aria-labelledby="pform-dialog-title">` berisi judul `<h2 id="pform-dialog-title" class="pform-dialog__title">Hapus item?</h2>`, `<p class="pform-dialog__name" data-pform-dialog-name></p>`, tombol `Batal` (`type="button"`, `data-pform-cancel`) dan tombol `Ya, hapus` (`type="button"`, `data-pform-confirm`). JS men-submit form aktif dengan `form.submit()`; dialog tidak memuat `<form>` sendiri. Dialog tidak boleh berada di dalam form hapus mana pun.

### 5.4 Kontrak CSS (`public/css/admin-product-edit.css`)

- File CSS statis polos; **semua selector** diawali `.pform-` (termasuk `.pform-page`, `.pform-dialog`, `.pform-dialog::backdrop`). Tanpa `html`, `body`, `*`, `:root`, `:where(...)` global, tanpa `@import`, tanpa `url(`, tanpa `@font-face`, tanpa `@media print`.
- **Warna**: hanya `var(--token)` dari `base.css` + `rgba(27, 27, 27, ...)` (tinta). Dilarang hex (`#...`), `rgb(`/`hsl(` selain `rgba(27, 27, 27,`), nama warna literal. Token yang boleh dipakai mis. `--color-paper`, `--color-paper-light`, `--color-ink`, `--color-ink-soft`, `--color-indigo-900`, `--color-label-dark`, `--color-label-text`, `--color-accent-red`, `--color-accent-green`, `--color-accent-orange`, `--color-accent-yellow`, `--font-display`, `--font-slab`, `--font-ui`, `--radius-label`, `--radius-pill`, `--ease-out`, `--dur-fast`, `--dur-mid`. Fallback bila token tidak yakin → pakai token yang terdaftar di `base.css`; **baca file dulu sebelum menulis**.
- **Dilarang**: `!important`, `overflow-x`, `backdrop-filter`, animasi `infinite`, `transition: all`, keyframe di luar 7 nama di bawah, `animation-name` di luar daftar, `@keyframes` duplikat.
- **Keyframe: tepat 7** (dihitung dari `@keyframes`), nama persis: `pform-head-in`, `pform-stamp-in`, `pform-rule-in`, `pform-sheet-in`, `pform-item-in`, `pform-dialog-in`, `pform-backdrop-in`. Isi hanya `from`/`to` (atau `0%`/`100%`), properti hanya `opacity`/`transform`; durasi tiap animasi ≤ 500 ms; easing `var(--ease-out)` atau `ease-out`; tanpa iterasi/infinite; fill-mode `both`/`backwards` aman. Stagger: `.pform-sheet:nth-of-type(...)` / `.pform-index__item:nth-child(n)` dengan `animation-delay` bertahap (mis. 40ms) maksimal total ≤ 500 ms atau durasi + delay ≤ 600 ms; keyframe `pform-item-in` dipakai pada item galeri/baris.
- **Layout**: default (mobile-first) satu kolom. `@media (min-width: 1024px)`: `.pform-layout` grid `grid-template-columns: 216px minmax(0, 1fr)` (boleh `gap`), `.pform-index` `position: sticky; top: 84px; align-self: start`; grid field produk 2 kolom (`category_id`/`weight_gram`, `price`/`is_active`); `description` dan tombol full-width. `@media (max-width: 899px)`: tabel varian tampil sebagai kartu — `thead` disembunyikan (`.visually-hidden`-like atau `display:none`), `tr.pform-row` blok/kartu, `td` blok dengan `::before { content: attr(data-label) ... }`. `@media (max-width: 520px)`: padding rapat, indeks horizontal wrap, tombol aksi full-width, grid galeri 1 kolom. `@media (max-width: 480px)`: `.pform-dialog { width: calc(100vw - 24px); max-width: calc(100vw - 24px); }` (di dalam media; boleh `max-width: 100%`), galeri dan field rapat.
- **Galeri**: `.pform-gallery` grid `repeat(auto-fill, minmax(140px, 1fr))`; `.pform-figure img` `aspect-ratio: 1 / 1; object-fit: cover; width: 100%; height: auto; display: block`.
- **Dialog & backdrop**: `.pform-dialog` memakai `border`, `background: var(--color-paper)`, `color: var(--color-ink)`, dan aksen retro; `.pform-dialog::backdrop { background: rgba(27, 27, 27, 0.55); animation: pform-backdrop-in ...; }`; `.pform-dialog[open]` memakai `animation: pform-dialog-in ...`. Tidak ada body lock/scroll lock global dari CSS maupun JS (dialog modal native sudah mengunci interaksi; jangan sentuh `document.body`/`document.documentElement.style`).
- **Focus**: `:focus-visible` outline `2px solid var(--color-ink)`, `outline-offset: 2px`; jangan hapus `outline: none` tanpa pengganti.
- **Reduced motion**: blok `@media (prefers-reduced-motion: reduce)` **paling akhir** di file dan berbentuk datar (tanpa nesting), mis. `.pform-head, .pform-stamp, ... { animation: none; transition: none; }`; tidak ada aturan CSS lain setelahnya. Tanpa `!important`.
- **Override admin.css**: karena `admin.css` memakai selector seperti `.admin-content h2`, `.admin-content table`, dsb., tulis selector `.pform-page .pform-title`, `.pform-page .pform-table`, `.pform-page input...` agar menang tanpa `!important` (spesifisitas ≥ 2 class). Jangan mengubah `admin.css`.

### 5.5 Kontrak JS (`public/js/admin-product-edit.js`)

- ES5 murni, dibungkus `(function () { 'use strict'; ... }());` (atau IIFE ES5). **Dilarang**: `=>`, `const`, `let`, template literal, `class`, `fetch`, `XMLHttpRequest`, `.innerHTML`, `console.*`, `form.requestSubmit`, `Array.from`, `NodeList.forEach`, optional chaining, spread/rest, `async`/`await`, default parameter.
- Dipanggil dengan `defer`; jalan hanya bila ada root `.pform-page` dan `document.querySelector`/`addEventListener` tersedia (`document.addEventListener('DOMContentLoaded', init)` tidak perlu karena `defer`; tetap boleh cek `document.readyState === 'loading'`).
- Perilaku:
  1. Ambil semua `form.pform-confirm-form` (querySelectorAll + loop `for (var i = 0; ...)`).
  2. Ambil `#pform-delete-dialog`; deteksi dukungan: `dialog && typeof dialog.showModal === 'function'`. Jika tidak didukung → **tidak mengikat apa pun**, biarkan atribut inline `onsubmit="return confirm(...);"` bekerja (fallback native).
  3. Jika didukung: untuk tiap form simpan `form.getAttribute('onsubmit')` tidak perlu; setelah yakin didukung, `form.removeAttribute('onsubmit')` (wajib; mencegah double confirm). Pasang listener `submit`:
     - `event.preventDefault()`.
     - simpan `activeForm = form`, `submitter = event.submitter || null` (gunakan properti `event.submitter` hanya bila ada; ES5 sintaks tetap boleh, akses properti bukan sintaks ES6; beri fallback `null`).
     - isi `dialogTitle.textContent = form.getAttribute('data-pform-title') || 'Hapus item?'`; `dialogName.textContent = form.getAttribute('data-pform-name') || ''`; `dialogName.hidden = !dialogName.textContent` (atau set style).
     - `if (typeof dialog.showModal === 'function') { dialog.showModal(); } else { /* fallback */ }`; cek `dialog.open`; jika throw/tidak didukung, pulihkan submit native: `activeForm = null; form.submit();` (atau `form.requestSubmit` tidak boleh → `form.submit()`). Sebelum `removeAttribute`, semua sudah yakin didukung, jadi jarang.
     - simpan elemen pemicu untuk fokus kembali: `lastTrigger = submitter || document.activeElement`.
  4. Tombol `Batal` (`[data-pform-cancel]`): `dialog.close('cancel')` (cek `dialog.close` ada; jika tidak, `dialog.removeAttribute('open')`); tidak submit.
  5. Tombol `Ya, hapus` (`[data-pform-confirm]`): bila `activeForm` ada → `var f = activeForm; activeForm = null;` lalu `f.submit()` (**native submit, bukan requestSubmit**; `submit()` melewati event handler dan inline onsubmit sehingga tidak minta konfirmasi dua kali). Jangan `dialog.close()` dulu sebelum submit (boleh tutup setelah `submit()`).
  6. Klik backdrop: listener `click` pada `dialog`: bila `event.target === dialog` → `dialog.close('cancel')` (klik di dalam konten tidak menutup). Jangan pakai koordinat.
  7. Event `close` pada dialog: `activeForm = null`; bila `lastTrigger && typeof lastTrigger.focus === 'function'` → `lastTrigger.focus()` (kembalikan fokus); reset judul? tidak perlu.
  8. Event `cancel` (Esc): biarkan default menutup; event `close` membersihkan. Jangan `preventDefault`.
- Tidak ada AJAX, tidak ada manipulasi DOM item selain text/hidden di dialog, tidak ada storage, tidak ada timer.
- ID/atribut yang diikat: `#pform-delete-dialog`, `.pform-confirm-form`, `[data-pform-cancel]`, `[data-pform-confirm]`, `data-pform-title`, `data-pform-name`, `.pform-dialog__title`, `[data-pform-dialog-name]`. Semua **wajib ada** di view (kecuali dialog hanya bila ada item hapus? Selalu render dialog di view untuk kesederhanaan; atau hanya bila `$product->images->isNotEmpty() || $product->variants->isNotEmpty()`). Rekomendasi: selalu render dialog agar tes stabil.
- Bila form di-submit via `f.submit()`, `onsubmit` sudah dihapus sehingga tidak ada konfirmasi native tambahan. Bila JS gagal dimuat, `onsubmit` native tetap mencegah hapus tak sengaja.

### 5.6 Struktur View Final (`resources/views/admin/products/edit.blade.php`)

Urutan render (lihat `index.blade.php` untuk pola push aset sebelum `<x-app-layout>`):

```blade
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
            <div class="pform-alert" role="alert"> ... </div>
        @endif

        <div class="pform-layout">
            <nav class="pform-index" aria-label="Bagian halaman"> ... anchor #pform-data/#pform-images/#pform-variants ... </nav>
            <div class="pform-main">
                <section id="pform-data" class="pform-sheet"> h2 Data Produk + form update ... </section>
                <section id="pform-images" class="pform-sheet"> h2 Gambar Produk + upload + galeri ... </section>
                <section id="pform-variants" class="pform-sheet"> h2 Tambah Varian + tabel/kartu + form tambah ... </section>
            </div>
        </div>

        <dialog id="pform-delete-dialog" class="pform-dialog" aria-labelledby="pform-dialog-title">
            <h2 id="pform-dialog-title" class="pform-dialog__title">Hapus item?</h2>
            <p class="pform-dialog__name" data-pform-dialog-name></p>
            <div class="pform-dialog__actions">
                <button type="button" class="pform-btn pform-btn--ghost" data-pform-cancel>Batal</button>
                <button type="button" class="pform-btn pform-btn--danger" data-pform-confirm>Ya, hapus</button>
            </div>
        </dialog>
    </div>
</x-app-layout>
```

Catatan markup:
- Label setiap input/select/textarea dengan `<label for="...">`; `aria-describedby` untuk teks bantuan; `@error('field')` boleh menambah `<p class="pform-field__error">` tetapi pesan ringkas global `.pform-alert` sudah cukup; jika dipakai jangan ubah `name`/`id`.
- Tombol submit memakai `.pform-btn`; `admin.css` mungkin men-style `button[type=submit]`, override di scope `.pform-page .pform-btn`.
- Form hapus memakai `onsubmit` fallback; pastikan tanda kutip di dalam atribut aman (contoh `onsubmit="return confirm('Hapus gambar ini?');"`).
- `$product->category` dijamin ada oleh FK `category_id` (required); tetap aman pakai `{{ $product->category->name }}` (eager loaded).
- `Storage::url($image->image_path)` hanya untuk gambar; tidak ada fallback placeholder yang perlu file baru.
- Jangan menambah `wire:`, Alpine `x-data`, `onclick` JS handler selain `onsubmit` fallback.
- `edit.blade.php` saat ini tracked bersih; rewrite total file boleh, bukan append.
- Teks `Edit Produk`, `Data Produk`, `Gambar Produk`, `Tambah Varian`, `Belum ada gambar.`, `Belum ada varian.`, `Simpan Perubahan`, `Unggah`, `Jadikan Utama`, `Gambar Utama`, `Hapus`, `Edit`, `Tambah`, `Kembali ke Daftar` harus muncul persis.

### 5.7 Kontrak Tes (`tests/Feature/Admin/AdminProductEditPageFrontendTest.php`)

Pakai `RefreshDatabase`, `User` factory + role admin (lihat cara `AdminProductTest.php`/`AdminProductImageTest.php` membuat admin & produk/category/gambar/varian), `Storage::fake('public')`, `actingAs($admin)`. Ikuti gaya tes existing (nama method `test_...`, `assertSee`, `assertDontSee`, `assertOk`). **Delapan method** berikut (nama boleh sedikit beda, cakupan wajib):

1. `test_edit_page_loads_only_edit_assets` — GET edit 200; lihat `css/admin-product-edit.css` dan `js/admin-product-edit.js`; tidak melihat `css/admin-products.css`, `js/admin-products.js`, `css/orders.css`, `js/retro.js`, `@vite`, `cdn.jsdelivr`, `cdnjs`, `unpkg`; halaman admin lain (mis. index produk atau dashboard) tidak memuat `admin-product-edit.css`/`admin-product-edit.js`.
2. `test_edit_assets_exist_and_script_is_es5` — `public_path('css/admin-product-edit.css')` & `public_path('js/admin-product-edit.js')` ada; isi JS tidak mengandung `=>`, `const `, `let `, `fetch(`, `XMLHttpRequest`, `.innerHTML`, `console.`, `requestSubmit`, backtick; JS memuat `pform-confirm-form` dan `showModal`; CSS memuat `.pform-`.
3. `test_edit_form_is_prefilled_and_has_required_contract` — buat produk + kategori; GET edit; lihat action `route('admin.products.update', $product)`, `_method` `PUT`, field `name`, `category_id`, `weight_gram`, `price`, `is_active`, `description`, nilai prefill (nama, harga, berat, deskripsi), opsi kategori terpilih (`selected`), teks `Simpan Perubahan`; produk nonaktif tidak `checked`, produk aktif `checked`.
4. `test_edit_page_shows_validation_errors_and_old_input` — submit update tidak valid (mis. price `-1`, name kosong, weight `0`) dari halaman edit (atau `from(route('admin.products.edit', $product))` POST update) → redirect back; follow redirect GET edit → lihat `Periksa kembali isian berikut:`, pesan error; nilai `old()` tetap tampil (mis. nama valid yang dikirim, kategori terpilih); skenario old input `is_active` tidak dikirim → checkbox tidak checked karena `session()->hasOldInput()` true; skenario valid update untuk `is_active` unchecked (tidak ada field) tetap mengubah status.
5. `test_edit_gallery_shows_upload_form_images_and_empty_state` — produk tanpa gambar → lihat `Belum ada gambar.`; tambah gambar primer & non-primer (Storage fake `putFile`/`put`), GET edit → lihat `Storage::url(...)` untuk keduanya, `alt="Gambar {nama}"`, `width="320"`, `height="320"`, `loading="lazy"`, `decoding="async"`, `Gambar Utama` hanya untuk primary, form `Jadikan Utama` (PATCH) hanya untuk non-primary, form hapus dengan action destroy, teks/atribut `Hapus gambar ini?`, `data-pform-title="Hapus gambar?"`.
6. `test_edit_variants_show_table_add_form_and_empty_state` — produk tanpa varian → lihat `Belum ada varian.`, form tambah `route('admin.products.variants.store', $product)`, field `new-size`/`size`, `new-color`/`color`, `new-sku`/`sku`, `new-stock`/`stock`, tombol `Tambah`, `Tambah Varian`. Tambah 2 varian aktif/nonaktif → lihat ukuran, warna, SKU, stok, badge `Aktif`/`Nonaktif`, link edit ke `route('admin.products.variants.edit', [$product, $variant])`, form hapus DELETE dengan `Hapus varian ini?`, `data-label` pada sel (`Ukuran`, `Warna`, `SKU`, `Stok`, `Status`, `Aksi`), judul kolom `thead`.
7. `test_edit_uses_retro_delete_dialog_with_native_fallback` — lihat `id="pform-delete-dialog"`, kelas `pform-dialog`, `data-pform-cancel`, `data-pform-confirm`, `data-pform-dialog-name`, `data-pform-title`, `data-pform-name`, `onsubmit="return confirm('Hapus gambar ini?');"` (bila ada gambar) dan `onsubmit="return confirm('Hapus varian ini?');"` (bila ada varian); tidak ada `confirm(` lain selain atribut onsubmit; jumlah dialog hanya 1.
8. `test_edit_css_contract_responsive_and_forbidden` — baca CSS: hitung `@keyframes` tepat 7 dan nama persis `pform-head-in`, `pform-stamp-in`, `pform-rule-in`, `pform-sheet-in`, `pform-item-in`, `pform-dialog-in`, `pform-backdrop-in`; tiap keyframe ≤500ms (regex `/(\d+(?:\.\d+)?)ms/` dalam blok keyframe/aturan animasi; atau cukup assert semua durasi `ms` ≤ 500) dan hanya `opacity`/`transform` di dalam keyframe; ada `prefers-reduced-motion: reduce` dan menjadi aturan terakhir (mis. posisi `@media` terakhir setelah semua rule `.pform-`); ada `min-width: 1024px`, `max-width: 899px`, `max-width: 520px`, `max-width: 480px`, `content: attr(data-label)`, `position: sticky`, `aspect-ratio: 1 / 1`, `object-fit: cover`; tidak ada `!important`, `overflow-x`, `backdrop-filter`, `infinite`, `@import`, `url(`, `@font-face`, `@media print`, hex `#` (kecuali di komentar? lebih baik CSS tanpa komentar/hex), `rgb(`/`hsl(`; setiap selector (setelah `@media`/keyframes) diawali `.pform-` dan tidak ada di JS/CSS prefix `.stock-` (di CSS ini).

Baseline total: 188 + 8 = **196** tes. Jika ada tes existing gagal karena teks hilang, perbaiki view agar teks/atribut existing muncul; **jangan** mengubah tes existing.

## 6. Daftar Task

Kerjakan berurutan. Tiap task: selesai hanya jika kriteria selesai dan verifikasi dijalankan. Jangan melompat ke task lain sebelum verifikasi task sebelumnya lolos (kecuali tes task baru belum ada, gunakan baseline 188).

### T1 — Siapkan baseline & baca referensi
- **Prasyarat**: tidak ada.
- **File**: baca `AGENTS.md`, `routes/web.php`, `app/Http/Controllers/Admin/ProductController.php`, `ProductImageController.php`, `ProductVariantController.php`, `app/Http/Requests/Admin/*`, `resources/views/admin/products/{edit,form,index}.blade.php`, `resources/views/layouts/app.blade.php`, `resources/views/admin/partials/{flash,errors}.blade.php`, `public/css/{base,admin,admin-products}.css`, `public/js/admin-products.js`, `tests/Feature/Admin/{AdminProductTest,AdminProductImageTest,AdminProductVariantTest,AdminProductsPageFrontendTest}.php`, `tests/Feature/FrontendAssetsTest.php`, `plans/design-spec-retro-merch-store.md`, `plans/PLAN-09-ADMIN-PRODUCTS-PAGE-RETRO.md`.
- **Langkah**: catat daftar token `base.css` dan fallback `admin.css` yang mengenai elemen form/tabel; catat pola tes admin (factory role, Storage fake, assert) agar tes baru konsisten. Jangan mengubah file.
- **Verifikasi**: `php artisan test` → harus `Tests: 188 passed` (atau setara `196 passed` jika sudah ada tes baru). `git status` mencatat working tree kotor existing; jangan reset/stash.
- **Risiko**: salah mengira token/kelas existing → cek langsung file, jangan berasumsi.

### T2 — Tulis CSS `public/css/admin-product-edit.css` [BARU]
- **Prasyarat**: T1.
- **File**: `public/css/admin-product-edit.css` [BARU].
- **Langkah**: tulis token/layout/komponen/badge/tabel/kartu mobile/dialog/7 keyframe/transisi/reduced-motion terakhir sesuai §5.4. Urutan: reset lokal scope → `.pform-page` → header/stempel → layout + indeks sticky (min-width 1024) → sheet/field/form/button → alert/empty → galeri → tabel + kartu (max-width 899) → dialog + backdrop → keyframes (7) → media 520/480 → reduced motion terakhir. Pastikan tidak ada selector tanpa `.pform-`, tidak ada hex/`!important`/`overflow-x`/dll.
- **Kriteria selesai**: file ada; seluruh aturan ber-scope `.pform-`; 7 keyframe persis; semua batasan §5.4 terpenuhi; tidak ada file lain tersentuh.
- **Verifikasi**: `node --check` tidak berlaku untuk CSS; gunakan `grep -n "@keyframes\|!important\|#\|overflow-x\|backdrop-filter\|infinite\|@import\|url(\|@font-face\|@media print" public/css/admin-product-edit.css` (PowerShell: `Select-String` atau `rg`) untuk memastikan hanya yang diizinkan; hitung keyframe = 7; cek blok `prefers-reduced-motion` di akhir; `git diff --check`.
- **Risiko**: selector kalah dari `admin.css` → naikkan spesifisitas dengan `.pform-page .pform-...` (tanpa `!important`); sizing gambar → `aspect-ratio` + `object-fit: cover`.

### T3 — Tulis JS `public/js/admin-product-edit.js` [BARU]
- **Prasyarat**: T2 (tidak wajib menunggu, tapi urutan disarankan).
- **File**: `public/js/admin-product-edit.js` [BARU].
- **Langkah**: tulis IIFE ES5 strict sesuai §5.5: cari root, dialog, form konfirmasi; deteksi `showModal`; `removeAttribute('onsubmit')` hanya jika didukung; handler submit (preventDefault, isi judul/nama, simpan activeForm + lastTrigger, `showModal`, fallback `form.submit()` bila gagal); tombol batal; tombol konfirmasi (`form.submit()`); klik backdrop; event close (reset + fokus). Tanpa sintaks ES6/fetch/XHR/innerHTML/console/requestSubmit.
- **Kriteria selesai**: file ada; sintaks ES5; perilaku §5.5 lengkap; fallback native tidak di-remove saat `showModal` tidak didukung.
- **Verifikasi**: `node --check public/js/admin-product-edit.js` (wajib exit 0); `Select-String -Path public/js/admin-product-edit.js -Pattern '=>|\bconst\b|\blet\b|fetch\(|XMLHttpRequest|innerHTML|console\.|requestSubmit'` tidak menghasilkan match; `Select-String -Path public/js/admin-product-edit.js -SimpleMatch ([char]96)` tidak menghasilkan match (tanpa backtick); `git diff --check`.
- **Risiko**: `event.submitter` undefined di browser lama → akses defensif `var submitter = event.submitter || null;`; lupa `preventDefault` → form langsung submit; double confirm → pastikan `removeAttribute` dan `form.submit()`.

### T4 — Tulis ulang `resources/views/admin/products/edit.blade.php`
- **Prasyarat**: T2, T3 (aset harus sudah ada).
- **File**: `resources/views/admin/products/edit.blade.php` (rewrite total, tracked bersih).
- **Langkah**: susun view sesuai §5.3/§5.6: push styles/scripts di atas `<x-app-layout>`; `.pform-page`; header + stempel + link kembali; flash; alert error lokal; layout + indeks sticky 3 anchor; section `pform-data` dengan seluruh field + old() + checkbox logic identik; section `pform-images` upload + galeri/empty + form primary & hapus (dialog class/atribut/onsubmit fallback); section `pform-variants` tabel `data-label`/badge/tombol edit/hapus/empty + form tambah (`new-*`, old stock 0, tanpa is_active); dialog global sekali. Jangan include `errors` partial, jangan pakai `.stock-`, jangan ubah partial/aset lain.
- **Kriteria selesai**: view memuat seluruh kontrak §5.3/§5.6; tes existing `AdminProductTest` (edit 200 + teks) tetap lolos; tidak ada error Blade; tanpa lazy load relasi.
- **Verifikasi**: `php artisan test --filter=AdminProductTest` → passed; `php artisan test --filter=AdminProductImageTest` & `AdminProductVariantTest` → passed; manual `php artisan view:cache` lalu `php artisan view:clear` (opsional, memastikan Blade valid); buka/curl route edit jika perlu (login admin) — tidak wajib. `git diff --check`.
- **Risiko**: teks existing hilang → tes existing gagal; lupa `old()` → tes old input gagal; `@error`/alert ganda → cukup alert global; jangan hapus atribut `onsubmit` saat render → harus tetap ada di HTML agar fallback native; atribut HTML `required`/`min` tidak dijalankan oleh tes HTTP Laravel tetapi harus benar untuk UX; checkbox `is_active` memakai `value="1"`, tanpa hidden input `is_active=0` (mengikuti partial existing agar logika old input benar).

### T5 — Tulis tes isolasi aset, ES5, dan kontrak CSS [BARU]
- **Prasyarat**: T2, T3, T4 (untuk menjalankan hijau; file tes boleh ditulis setelah view ada).
- **File**: `tests/Feature/Admin/AdminProductEditPageFrontendTest.php` [BARU].
- **Langkah**: buat tes dengan helper admin/produk mengikuti `AdminProductTest.php`; tulis method 1, 2, dan 8 pada §5.7. Hitung keyframe: `preg_match_all('/@keyframes\s+([a-z0-9-]+)/i', $css, $m)`, sort `$m[1]`, bandingkan dengan 7 nama ter-sort. Durasi: ambil semua `(\d+(?:\.\d+)?)ms` dari CSS, setiap angka harus ≤ 500. Keyframe hanya `opacity`/`transform`: ambil tiap blok `@keyframes ... { ... }` dan pastikan properti di dalamnya hanya `opacity`/`transform` (boleh ada `animation-timing-function`? tidak perlu; tulis CSS tanpa properti lain di keyframe). Reduced motion terakhir: `assertMatchesRegularExpression('/@media\s*\(prefers-reduced-motion:\s*reduce\)\s*\{\s*[^{}]+\{[^{}]*\}\s*\}\s*$/', trim($css))` — blok datar sesuai §5.4. Selector `.pform-`: hapus dulu blok keyframe dengan `preg_replace('/@keyframes\s+[^{}]+\{(?:[^{}]|\{[^{}]*\})*\}/s', '', $css)`, lalu `preg_match_all('/([^{}]+)\{/', $cssNoKeyframes, $m)`; untuk tiap kandidat, trim, lewati yang kosong atau diawali `@`; split dengan koma; tiap selector trim (setelah membuang `}` sisa) harus diawali `.pform-`. Assert semua lolos.
- **Kriteria selesai**: 3 method ada; jalan hijau setelah T2–T4; tidak ada tes existing diubah.
- **Verifikasi**: `php artisan test --filter=AdminProductEditPageFrontendTest` → 3 passed (atau total jika method sudah lengkap). `git diff --check`.
- **Risiko**: regex terlalu ketat pada keyframe/`@media` → perbaiki regex, jangan melonggarkan kontrak CSS; aset palsu dari cache → pakai `Storage::fake('public')` dan `RefreshDatabase`.

### T6 — Tulis tes form, old input, dan error validasi
- **Prasyarat**: T5.
- **File**: `tests/Feature/Admin/AdminProductEditPageFrontendTest.php`.
- **Langkah**: tambah method 3 dan 4 §5.7. Untuk skenario redirect-back, gunakan `$this->from(route('admin.products.edit', $product))->post(route('admin.products.update', $product), $payload)` atau `put(...)`; ikuti aturan route resource `PUT`. Pastikan payload invalid memicu `assertSessionHasErrors([...])`; follow redirect dan cek teks `Periksa kembali isian berikut:`. Uji old input: kirim nama valid + price invalid → halaman memuat nama tersebut di `value`; uji checkbox: kirim payload tanpa `is_active` (invalid price) → `session()->hasOldInput()` true dan `old('is_active')` null → tidak ada `checked` pada checkbox; lalu kirim update valid tanpa `is_active` → DB `is_active` false. Untuk produk aktif prefill, cek `checked` ada di HTML sekitar `name="is_active"` (mis. `assertSee('name="is_active"', false)` + `assertSee('checked', false)` atau regex pada HTML blok form).
- **Kriteria selesai**: 2 method hijau; tidak mengubah controller/request.
- **Verifikasi**: `php artisan test --filter=AdminProductEditPageFrontendTest` → 5 passed; `php artisan test --filter=AdminProductTest` tetap passed.
- **Risiko**: `old('is_active')` string `"1"` vs null → logika view harus identik partial; `assertSee` ter-escape → gunakan `assertSee(..., false)` untuk markup.

### T7 — Tulis tes galeri gambar, tabel varian, dan dialog
- **Prasyarat**: T6.
- **File**: `tests/Feature/Admin/AdminProductEditPageFrontendTest.php`.
- **Langkah**: tambah method 5, 6, 7 §5.7. Buat `Category`, `Product`, `ProductImage` (kolom `product_id`, `image_path`, `is_primary`, `sort_order`; cek migration/factory untuk kolom persis dan pakai `Storage::disk('public')->put($path, 'x')`/`UploadedFile::fake()`), `ProductVariant` (`product_id`, `size`, `color`, `sku`, `stock`, `is_active`). Cek markup `alt="Gambar {name}"`, `loading="lazy"`, `decoding="async"`, `width="320"`, `height="320"`, route action via `route(...)`; cek `data-label="Ukuran"` dst; cek dialog tunggal dan `onsubmit` fallback. Jangan assert hal yang tidak dikontrakkan (urutan atribut bebas).
- **Kriteria selesai**: 3 method hijau; total file tes = 8 method.
- **Verifikasi**: `php artisan test --filter=AdminProductEditPageFrontendTest` → 8 passed.
- **Risiko**: nama kolom/model beda → cek `app/Models/ProductImage.php`, `ProductVariant.php` dan migration dulu; `Storage::url` menghasilkan `/storage/...` → assert path yang sama via `Storage::url($image->image_path)` atau potongan nama file; hindari asumsi host.

### T8 — Pengujian penuh, pembersihan, dan laporan
- **Prasyarat**: T1–T7.
- **File**: tidak ada file baru; hanya verifikasi.
- **Langkah**: jalankan seluruh suite; cek sintaks JS; cek whitespace git; tinjau `git diff --stat`/`git status` memastikan hanya 4 file target berubah/baru (edit.blade.php + 3 file baru; plus dokumen rencana ini). Jangan commit. Pastikan `public/css/admin-product-edit.css` tidak berisi `rgba` non-tinta (selain `rgba(27, 27, 27,`). Pastikan tidak ada `console.` dsb.
- **Kriteria selesai**: `php artisan test` → **196 passed**; `node --check public/js/admin-product-edit.js` → exit 0; `git diff --check` → bersih; daftar file berubah sesuai cakupan.
- **Verifikasi (jalankan persis)**:
  - `php artisan test` (harap `Tests: 196 passed`).
  - `node --check public/js/admin-product-edit.js`.
  - `git diff --check`.
  - `git status --short`.
- **Risiko**: tes existing gagal karena teks hilang → kembalikan teks/atribut existing di view, bukan mengubah tes; jumlah tes ≠ 196 → hitung method dan pastikan semua method berjalan (tidak ter-skip); migrasi SQLite in-memory vs MySQL → tes memakai SQLite sesuai `phpunit.xml`, jangan andalkan MySQL lokal.

## 7. Pengujian Akhir

**Normal (harus hijau)**
- `php artisan test`: 188 tes existing + 8 tes baru = **196 passed**, 0 failed, 0 skipped baru.
- `php artisan test --filter=AdminProductEditPageFrontendTest`: 8 passed.
- `php artisan test --filter=AdminProductTest`: tetap passed (assert edit 200 + `Data Produk`, `Gambar Produk`, `Tambah Varian`).
- `node --check public/js/admin-product-edit.js`: exit 0.
- `git diff --check`: tanpa whitespace error.
- Manual (opsional, bila menjalankan server lokal): login admin → `/admin/products/{id}/edit`; cek 320/375/768/1024/1440 px tanpa scroll horizontal; tombol hapus gambar/varian membuka dialog, Batal/Esc menutup, "Ya, hapus" menghapus sekali tanpa konfirmasi kedua; nonaktifkan JS → `confirm()` native tetap muncul; reduced motion (OS) → tanpa animasi; unggah/hapus/jadikan utama/tambah/edit varian tetap berfungsi; flash & error tampil.

**Gagal (harus ditolak/tertangani)**
- Update `price=-1`, `weight_gram=0`, `name` kosong, `category_id` tidak ada → kembali ke edit dengan `.pform-alert` berisi `Periksa kembali isian berikut:` + error; old input dipertahankan; tidak ada perubahan DB.
- Upload tanpa file / file bukan gambar / >2 MB → kembali dengan error validasi, pesan di alert; tidak ada file tersimpan.
- Tambah varian duplikat `sku` atau duplikat kombinasi ukuran+warna → kembali dengan error; field `new-*` terisi old input.
- Hapus varian yang sudah dipakai item order → controller menolak dengan flash/error; halaman tetap bisa dirender tanpa error.
- Gambar rusak/path hilang di storage → halaman tetap 200 (atribut `alt` tetap ada); tidak ada lazy loading exception.
- `preventLazyLoading`: akses halaman di `APP_ENV=local` tidak boleh melempar `LazyLoadingViolationException`.

**Batas**
- 0 gambar & 0 varian → dua empty state tampil; dialog tetap dirender.
- Banyak gambar (mis. 12) & banyak varian (mis. 25) → grid wrap, tabel/kartu tidak overflow; tetap tanpa query N+1.
- Nama produk/varian dengan karakter `<`, `&`, kutip → ter-escape di HTML dan atribut `data-pform-name`/`alt`; tidak XSS.
- `size` 10 karakter, `color` 30, `sku` 50, `stock=0`, `price=999999999999`, `weight_gram=65535` → lolos validasi; `stock` negatif → ditolak.
- Viewport 320 px (batas minimum) → tidak ada scroll horizontal; dialog `calc(100vw - 24px)`; breakpoint 480/520/899/1024 berurutan tanpa tumpang tindih yang merusak.
- `prefers-reduced-motion: reduce` → semua animasi/transisi mati (blok terakhir CSS).

## 8. Risiko dan Rollback

**Risiko**
| Risiko | Dampak | Mitigasi |
|---|---|---|
| Teks/ID existing hilang saat rewrite | Tes existing `AdminProductTest`/gambar/varian gagal | Checklist teks §5.3 & §5.6; jalankan `AdminProductTest` setelah T4 |
| CSS baru kalah spesifisitas dari `admin.css` | Tampilan ganda/tidak konsisten | Selector `.pform-page .pform-...` (≥2 class), tanpa `!important`; cek manual |
| JS ES5 tak sengaja memakai sintaks modern | Gagal di browser lama / kontrak tes | `node --check` tidak menangkap ES6 sintaks (Node mendukung); andalkan tes pola string §5.7 + review manual |
| Lupa `removeAttribute('onsubmit')` atau submit ganda | Dua konfirmasi / form tidak terkirim | Kode JS §5.5; tes keberadaan atribut fallback di HTML dan perilaku `form.submit()` |
| Query lazy load (mis. `$product->primaryImage`) | Exception di dev/test | Hanya pakai `$product->images`, `$product->variants`, `$product->category` (sudah eager load) |
| Path gambar/Storage fake salah di tes | Tes gagal palsu | Cek model/migration; pakai `Storage::fake('public')` dan `Storage::url($image->image_path)` |
| Dialog tidak didukung (browser lama/js off) | Hapus tidak berfungsi | Fallback `onsubmit="return confirm(...);"` tetap di HTML; JS hanya remove bila `showModal` ada |
| Aturan CSS di luar scope bocor ke halaman lain | Regresi global | Semua selector `.pform-`; aset hanya di-push view edit; tes isolasi aset |
| Perubahan file di luar cakupan (mis. `form.blade.php`) | Dampak ke halaman create | Daftar file final di T8; jangan sentuh file lain |
| Baseline `AGENTS.md` basi (155 vs 188) | Salah target tes | Gunakan baseline terverifikasi 188 → target 196 |

**Rollback**
1. `resources/views/admin/products/edit.blade.php` saat ini tracked bersih di git; pulihkan dengan `git checkout -- resources/views/admin/products/edit.blade.php` (atau `git restore`), **hanya file itu**; jangan reset seluruh working tree karena perubahan lain (PLAN-01–09, dokumen) belum di-commit.
2. Hapus 3 file baru: `public/css/admin-product-edit.css`, `public/js/admin-product-edit.js`, `tests/Feature/Admin/AdminProductEditPageFrontendTest.php`.
3. Dokumen rencana ini boleh dipertahankan atau dihapus; tidak memengaruhi aplikasi.
4. Jalankan `php artisan test` → kembali **188 passed**; `git status` untuk memastikan hanya file yang memang diinginkan yang berubah.
5. Tidak ada rollback DB/migration karena tidak ada perubahan skema/data.

## 9. Asumsi dan Pertanyaan Terbuka

**Asumsi**
- `edit()` tetap eager-load `category`, `variants`, `images`, dan `$categories` (diverifikasi di `ProductController.php:51-66`); tidak ada perubahan backend selama eksekusi.
- `base.css` menyediakan token yang dirujuk §5.4 (baca ulang sebelum menulis CSS; jika nama token beda, gunakan nama yang ada tanpa menambah hex).
- `Storage::url` dan disk `public` dipakai existing (sudah ada di view lama); tes memakai `Storage::fake('public')`.
- Semua route admin existing tetap sama (`routes/web.php:54-78`); tidak ada route/endpoint baru.
- `preventLazyLoading` aktif di dev/test (`AppServiceProvider.php:29`); tes berjalan di SQLite in-memory sesuai `phpunit.xml`.
- Browser target modern untuk `<dialog>`; fallback native menangani tanpa JS/dukungan dialog.
- Teks UI berbahasa Indonesia seperti existing; copy baru: `Buku Stok Toko`, `Edit Produk`, `Revisi Stok`, `Data Produk`, `Gambar Produk`, `Tambah Varian`, `Periksa kembali isian berikut:`, `Belum ada gambar.`, `Belum ada varian.`, `Kembali ke Daftar`, `Simpan Perubahan`, `Unggah`, `Jadikan Utama`, `Gambar Utama`, `Edit`, `Tambah`, `Hapus`, `Aktif`, `Nonaktif`, dialog `Hapus item?`, `Batal`, `Ya, hapus`, `Hapus gambar?`, `Hapus varian?`.
- Baseline tes 188 (bukan 155 di `AGENTS.md`); target 196.

**Pertanyaan terbuka**: tidak ada yang memblokir. Bila saat eksekusi ditemukan nama token CSS/kolom model berbeda dari asumsi, ikuti kode aktual (baca file) dan pertahankan kontrak perilaku/teks §5.3–§5.7; jangan menambah package/endpoint/migrasi tanpa konfirmasi user.

