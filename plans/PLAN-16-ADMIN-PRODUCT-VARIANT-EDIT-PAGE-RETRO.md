# PLAN-16 — Redesign Halaman Edit Varian Produk Admin (Retro "Tag Varian")

> Dokumen eksekusi untuk junior programmer / model AI kecil.
> Kerjakan task berurutan. Jangan improvisasi di luar dokumen.
> Dokumen ini hanya rencana; jangan mengubah kode sebelum task dikerjakan terpisah.

## 1. Tujuan dan Hasil Akhir

Halaman `GET /admin/products/{product}/variants/{variant}/edit` menjadi **"Tag Varian"** dalam identitas **Buku Stok Toko** yang sudah dipakai halaman produk admin (PLAN-09/PLAN-10/PLAN-14): header stempel, **tag varian gaya hangtag** yang lengket di kiri pada desktop ≥1024 px, dan lembar form **"Data Varian"** di kanan; di bawah 1024 px form tampil lebih dulu lalu pratinjau tag.

Halaman responsif 320–1440 px, memakai motion CSS-only terukur (tepat 7 keyframe, hover/focus halus, menghormati `prefers-reduced-motion`), serta ringan: satu file CSS statis tanpa JS, gambar, font tambahan, package baru, build tool, query tambahan, atau loop animasi.

Seluruh perilaku lama tetap sama: form `POST` + `@method('PATCH')` ke `admin.products.variants.update`, `@csrf`, field `size`/`color`/`sku`/`stock`/`is_active`, prefill `old()` dengan fallback data varian, validasi `ProductVariantRequest`, redirect ke halaman edit produk dengan flash `Varian berhasil diperbarui.`, peringatan varian yang sudah pernah dipesan, serta akses `auth` + `admin`. Backend, route, database, dan halaman lain tidak berubah.

## 2. Cakupan dan Non-Cakupan

**Termasuk**
- Tulis ulang `resources/views/admin/products/variants/edit.blade.php`.
- `public/css/admin-product-variant-edit.css` [BARU].
- `tests/Feature/Admin/AdminProductVariantEditPageFrontendTest.php` [BARU] (7 tes).
- Dokumen `plans/PLAN-16-ADMIN-PRODUCT-VARIANT-EDIT-PAGE-RETRO.md` [BARU] (dokumen ini).

**TIDAK termasuk**
- Menu/halaman lain: `/admin`, `/admin/products` (index/create/edit), halaman edit produk, kategori, halaman customer, auth, keranjang, checkout, order.
- Mengubah `resources/views/layouts/app.blade.php`, `layouts/navigation.blade.php`, `admin/partials/*`, `admin/products/edit.blade.php`, `admin/products/variants/*` selain `edit.blade.php`, atau view lain.
- Mengubah `public/css/base.css`, `admin.css`, `admin-products.css`, `admin-product-edit.css`, `admin-product-create.css`, `storefront.css`, atau `public/js/*`.
- Backend: `routes/web.php`, middleware, `Admin/ProductVariantController`, `ProductVariantRequest`, model `Product`/`ProductVariant`/`OrderItem`, migration, factory, seeder.
- File JS baru, package baru (composer/npm), build tool, `@vite`, Alpine, AJAX/fetch/XHR, pratinjau live saat mengetik, dialog hapus, tombol hapus varian di halaman ini, endpoint/migration/fitur baru.
- Mengubah tes existing, `AGENTS.md`, `CHECKPOINT.md`, atau melakukan commit.

**Keputusan desain yang dikunci di plan ini**
1. Konsep **"Tag Varian"**: melanjutkan identitas **Buku Stok Toko**; tag meniru hangtag/label garmen dengan lubang gantung, ukuran sebagai angka raksasa, dan strip status; form tetap tenang dan mudah dipindai.
2. Tata letak: desktop ≥1024 px dua kolom — tag pratinjau di kiri (sticky), lembar form di kanan; <1024 px satu kolom, form tampil lebih dulu lalu tag pratinjau.
3. **CSS-only**: tanpa JS; pratinjau memakai data varian tersimpan atau `old()` setelah validasi gagal (bukan live typing).
4. Motion **terukur**: satu rangkaian masuk bertahap dengan tepat 7 keyframe, hover/focus halus, tanpa loop, `prefers-reduced-motion` dinonaktifkan.
5. Tidak ada aksi hapus/dialog di halaman ini; peringatan riwayat pesanan lama dipertahankan.

## 3. Kondisi Kode Saat Ini

- **Route** `routes/web.php:63-70`: di dalam grup prefix `admin`, name `admin.`, middleware `['auth', 'admin']`:
  - `GET /admin/products/{product}/variants/{variant}/edit` → `admin.products.variants.edit` (`ProductVariantController@edit`).
  - `PATCH /admin/products/{product}/variants/{variant}` → `admin.products.variants.update` (`ProductVariantController@update`).
  - Route store/destroy ada di baris yang sama tetapi di luar cakupan halaman ini.
- **Controller** `app/Http/Controllers/Admin/ProductVariantController.php`:
  - `edit()` (baris 25–30): memanggil `ensureBelongsToProduct()` (baris 66–70; `abort_unless((int) $variant->product_id === (int) $product->id, 404)`), lalu `return view('admin.products.variants.edit', compact('product', 'variant'));`. Tidak ada eager load; view hanya mengakses `$product->name`, `$variant->*`, dan `$variant->orderItems()->exists()` (satu query `exists`, bukan N+1). **Tidak perlu diubah.**
  - `update()` (baris 32–44): `$data = $request->validated(); $data['is_active'] = $request->boolean('is_active'); $variant->update($data);` lalu redirect ke `admin.products.edit` dengan flash `success` `Varian berhasil diperbarui.`. **Tidak perlu diubah.**
  - `destroy()` (baris 46–64) di luar cakupan; halaman ini tidak menampilkan tombol/dialog hapus.
- **Validasi** `app/Http/Requests/Admin/ProductVariantRequest.php` (tidak diubah):
  - `authorize()`: user login dan `isAdmin()`.
  - Aturan baris 38–44: `size` `['required','string','max:10', $comboUnique]`; `color` `['required','string','max:30']`; `sku` `['required','string','max:50', $skuUnique]`; `stock` `['required','integer','min:0']`; `is_active` `['nullable','boolean']`.
  - `$skuUnique`: unik global di `product_variants.sku`, mengabaikan id varian saat update.
  - `$comboUnique`: unik `product_id` + `size` + `color` (memakai `$this->input('color')`), mengabaikan id varian saat update.
  - Pesan kustom: `sku.unique` `SKU sudah dipakai varian lain.`; `size.unique` `Kombinasi ukuran + warna ini sudah ada untuk produk ini.`; `stock.min` `Stok tidak boleh negatif.`.
- **Model** `app/Models/ProductVariant.php`: `$fillable` = `product_id`, `sku`, `size`, `color`, `stock`, `is_active`; cast `stock => integer`, `is_active => boolean`; relasi `product()`, `cartItems()`, `orderItems()`. `Product::variants()` hasMany; `$product->name` dipakai di header/preview.
- **Migration** `database/migrations/2026_12_13_000004_create_product_variants_table.php` (tidak berubah): `id` bigincrements; `product_id` unsignedBigInteger FK ke `products.id` on delete cascade; `sku` varchar(50) unique; `size` varchar(10); `color` varchar(30); `stock` unsignedInteger default 0; `is_active` boolean default true; timestamps; unique komposit `['product_id','size','color']`.
- **View sekarang** `resources/views/admin/products/variants/edit.blade.php` (82 baris, tracked bersih):
  - `<x-app-layout>`, `<x-slot name="header">` berisi `Edit Varian — {{ $product->name }}` dan link `Kembali ke Produk`; semua kelas Tailwind mati karena Tailwind tidak dimuat.
  - `@include('admin.partials.flash')`, `@include('admin.partials.errors')` (partial errors memakai kelas Tailwind), lalu blok peringatan Tailwind `Varian ini sudah pernah dipesan, sehingga tidak bisa dihapus. Nonaktifkan dengan menghilangkan centang "Aktif".` bila `$variant->orderItems()->exists()`.
  - Kartu `bg-white shadow-sm` berisi form `POST` ke `route('admin.products.variants.update', [$product, $variant])`, `@csrf`, `@method('PATCH')`; `@php` checkbox:
    ```php
    $isActiveChecked = session()->hasOldInput()
        ? old('is_active') !== null
        : $variant->is_active;
    ```
  - Field `size` (text required, `old('size', $variant->size)`), `color` (text required, `old('color', $variant->color)`), `sku` (text required, `old('sku', $variant->sku)`), `stock` (number min=0 required, `old('stock', $variant->stock)`), checkbox `is_active` value `1` dengan label `Aktif (bisa dibeli)`; tombol `Simpan Perubahan` dan link `Batal` ke `admin.products.edit`. Tidak ada CSS halaman khusus dan tidak ada JS.
- **Layout admin** `resources/views/layouts/app.blade.php`: Google Fonts Barlow Condensed + Roboto Slab, `css/base.css`, `css/admin.css`, `@stack('styles')`, `@stack('scripts')`; slot `$header` dirender di `.admin-pagehead` di luar `<main class="admin-content">`. Pola yang diikuti (PLAN-10/PLAN-14): **jangan pakai `<x-slot name="header">`**; taruh header hero di dalam `.admin-content` agar semua selector ber-scope `.vtag-page ...`.
- **Fallback `public/css/admin.css:248-315`** yang mengenai konten: `h2`, `h3`, `p` (`max-width: 72ch`), input/select/textarea (`width:100%; max-width:460px; padding:9px 10px; border:2px solid rgba(27, 27, 27, 0.4); background:#FFFFFF`), `label` (13px/600), `button[type="submit"]` (border 2px ink, background label-dark, color label-text). CSS baru wajib menang dengan selector `.vtag-page ...` (≥2 class) tanpa `!important`.
- **Token `public/css/base.css:6-64`** (nilai aktual): `--color-paper`, `--color-paper-light` (`#F6F0DF`), `--color-ink`, `--color-ink-soft`, `--color-label-dark`, `--color-label-text`, `--color-indigo-900`, `--color-indigo-700`, `--color-indigo-500`, `--color-mist`, `--color-accent-red`, `--color-accent-green`, `--color-accent-orange`, `--color-accent-yellow`, `--color-silver`, `--gradient-card`, `--font-display`, `--font-body`, `--font-slab`, `--font-ui`, `--radius-label`, `--radius-pill`, `--ease-out`, `--dur-fast` (180ms), `--dur-mid` (320ms). Utilitas: `.notice`, `.visually-hidden`, `:focus-visible`.
- **Flash/error**: `admin/partials/flash.blade.php` memakai `.notice` dari `base.css` → tetap `@include('admin.partials.flash')`. `admin/partials/errors.blade.php` memakai Tailwind → jangan di-include; buat alert lokal `.vtag-alert`.
- **Referensi pola** (jangan diubah): `resources/views/admin/products/edit.blade.php` + `public/css/admin-product-edit.css` (PLAN-10), `resources/views/admin/products/create.blade.php` + `public/css/admin-product-create.css` (PLAN-14), `tests/Feature/Admin/AdminProductCreatePageFrontendTest.php`, `tests/Feature/Admin/AdminProductEditPageFrontendTest.php`, `plans/design-spec-retro-merch-store.md`.
- **Prefix `.vtag-` dan file `admin-product-variant-edit.css`** belum dipakai/ditemukan di repo (dicek saat perencanaan). Jangan mengutip prefix halaman lain (`.pform-`, `.pcreate-`, `.indeks-`, `.kedit-`, `.knew-`, `.stock-`, `.cat-strip`) di CSS baru.
- **Tes existing**: `tests/Feature/Admin/AdminProductVariantTest.php` (10 method) antara lain `test_admin_can_view_variant_edit_form` (baris 148–157) mengassert GET edit 200 dan teks SKU; `test_variant_of_another_product_returns_404`; `test_admin_can_update_variant`; `test_variant_with_order_items_cannot_be_deleted`. Baseline `php artisan test` = **230 passed** (diverifikasi 2026-12-27); `AdminProductVariantTest` = **10 passed**. Target setelah 7 tes baru = **237 passed**.

## 4. Keputusan Teknis dan Alasan

| Keputusan | Alasan |
|---|---|
| Konsep **"Tag Varian"**: header `.vtag-head` (kicker `Buku Stok Toko`, `<h1>Edit Varian`, meta nama produk + SKU, stempel `Revisi Varian`, link `Kembali ke Produk`), panel kiri `.vtag-preview` berisi hangtag `.vtag-tag`, panel kanan `.vtag-sheet` berisi form `Data Varian` | Melanjutkan identitas Buku Stok Toko; hangtag adalah metafora literal dari varian garmen (ukuran/warna/SKU/stok), berbeda dari "Lembar Perubahan Stok" (produk) dan "Kartu Stok Baru" (create), tetapi tetap satu keluarga visual. |
| DOM menaruh `.vtag-sheet` lebih dulu, lalu `.vtag-preview`; desktop memakai `grid-template-areas: "preview sheet"` dengan tag di kiri, form di kanan | Di mobile pengguna langsung melihat form (tugas utama); di desktop dua kolom sesuai keputusan desain. Tag pratinjau tidak punya elemen fokus sehingga urutan DOM tidak membingungkan keyboard. |
| Satu file aset baru `public/css/admin-product-variant-edit.css` berprefix `.vtag-`, dimuat via `@push('styles')` hanya dari view edit; **tanpa file JS** | Isolasi scope; halaman lain tidak menerima payload/selector bocor; CSS-only cukup karena tidak ada dialog/konfirmasi/aksi dinamis; render cepat (satu request CSS, nol JS). |
| Header hero di dalam `.admin-content`, tanpa `<x-slot name="header">` | Mengikuti PLAN-10/PLAN-14; semua selector dapat diawali `.vtag-page ...`; menghindari fallback `.admin-pagehead h2` global. |
| Layout mobile-first 1 kolom; `@media (min-width:1024px)` grid `minmax(260px, 320px) minmax(0, 1fr)`; preview `position: sticky; top: 84px; align-self: start` hanya desktop; grid form desktop 2 kolom (`size`/`color`, `sku` full, `stock`/status) | Form tetap nyaman di mobile; tag tetap terlihat saat menggulir form di desktop; tanpa JS. |
| Tag pratinjau menampilkan **data tersimpan** saat GET bersih dan **nilai `old()`** setelah validasi gagal; ukuran/ warna/ SKU kosong → `—`, stok tidak valid → `—`, stok valid diformat ribuan + ` pcs`; badge status `Aktif`/`Nonaktif`; tanpa mengarang data | Pengguna melihat konteks varian yang sedang diedit; setelah validasi gagal melihat isian terakhir; tidak menampilkan nilai palsu. |
| Preview tidak live saat mengetik (tanpa JS) dan diberi catatan `Tag ini hanya pratinjau. Perubahan baru tersimpan setelah kamu menekan Simpan Perubahan.` | Menjaga performa dan scope CSS-only; mencegah salah kira bahwa tag sudah tersimpan. |
| `@php` di awal view menormalkan semua `old()` menjadi string; nilai non-string (array) fallback ke data `$variant`; input memakai nilai string mentah; preview memformat stok hanya bila `ctype_digit()` | Mencegah bug `old()` array → 500 (pelajaran PLAN-12/PLAN-14); input mempertahankan input asli pengguna; preview tidak crash/overflow. |
| Field form dipertahankan `id`/`name`/`old()` existing (`size`, `color`, `sku`, `stock`, `is_active`), tambah `maxlength` (`10`/`30`/`50`), `min="0"`, `step="1"`, `autocomplete="off"`, helper `aria-describedby`; tombol `Simpan Perubahan` dan `Batal`; logika checkbox identik existing | Kontrak validasi/update lama utuh; atribut HTML membantu UX tanpa logika form baru; teks/atribut existing yang diassert tes tetap ada. |
| Alert error lokal `.vtag-alert[role="alert"]` dengan judul `Periksa kembali isian berikut:` dan seluruh `$errors->all()`; tetap `@include('admin.partials.flash')` | `admin.partials.errors` memakai Tailwind mati; alert lokal mewarisi pola PLAN-10/PLAN-14 dan pesan error mengikuti locale server (jangan hardcode pesan validasi). |
| Peringatan riwayat pesanan `.vtag-lock` tetap muncul hanya bila `$variant->orderItems()->exists()` dan mempertahankan teks lama persis; tidak ada tombol/dialog hapus | Mempertahankan perilaku/komunikasi bisnis existing tanpa menambah aksi yang bukan bagian halaman ini. |
| Tidak ada perubahan controller/route/model/migration/query | `edit()` sudah mengirim `$product` dan `$variant`; `orderItems()->exists()` adalah satu query yang sudah ada; tidak ada lazy loading relasi baru. |
| Motion CSS-only **tepat 7 keyframe** berprefix `vtag-`: `vtag-head-in`, `vtag-stamp-in`, `vtag-rule-in`, `vtag-preview-in`, `vtag-tag-in`, `vtag-sheet-in`, `vtag-field-in`; hanya `opacity`/`transform`, durasi ≤500 ms, stagger field, `prefers-reduced-motion` blok terakhir & datar | Ringan/deterministik, hanya properti compositor; tanpa loop; menghormati reduced motion; mudah diverifikasi statis. |
| Warna hanya `var(--token)` dari `base.css` + `rgba(27, 27, 27, ...)`; tanpa hex/rgb/hsl lain, `!important`, `overflow-x`, `backdrop-filter`, `infinite`, `@import`, `url(`, `@font-face`, `@media print`, `transition: all`, `animation-iteration-count` | Menjaga palet retro dan mencegah konflik; menang dari fallback `admin.css` lewat spesifisitas; target tes statis. |
| Badge status aktif memakai latar `--color-accent-yellow` + teks `--color-ink`; nonaktif memakai `--color-label-dark` + `--color-label-text` | Kontras tinggi (menghindari temuan kontras 3.81:1 `label-text` di atas `accent-green` dari PLAN-14); status juga disampaikan lewat teks, bukan warna saja. |
| Satu-satunya elemen berani: **ukuran varian sebagai glyph raksasa** di tag; sisanya tenang (border tinta, kertas krem, stempel merah, bayangan offset) | Mengikuti `frontend-design`: satu momen visual khas (hangtag garmen), bukan tumpukan kartu generik; tetap mudah dipindai admin. |
| Breakpoint tetap: `min-width: 1024px`, `max-width: 520px`, `max-width: 480px`; target sentuh ≥44 px (submit ≥48 px); `:focus-visible` orange; `overflow-wrap: anywhere; min-width: 0` | Konsisten dengan PLAN-10/PLAN-14; tidak ada horizontal scroll di 320 px; aksesibilitas keyboard tetap jelas. |

## 5. Kontrak

### 5.1 Endpoint, Request, Response, Error

| Halaman/aksi | Method | URL | Name | Middleware | Payload/CSRF |
|---|---|---|---|---|---|
| Tampil edit varian | GET | `/admin/products/{product}/variants/{variant}/edit` | `admin.products.variants.edit` | `web`, `auth`, `admin` | — |
| Update varian | PATCH/POST (`@method('PATCH')`) | `/admin/products/{product}/variants/{variant}` | `admin.products.variants.update` | `web`, `auth`, `admin` | `@csrf`, `size`, `color`, `sku`, `stock`, `is_active` (opsional) |

- **GET edit** → 200, view `admin.products.variants.edit`, variabel `$product` dan `$variant`; guest → redirect login, customer → 403, admin → 200; varian milik produk lain / tidak ada → 404 (existing).
- **PATCH update** memakai `ProductVariantRequest` (tidak diubah): `size` required string max 10 + unik kombinasi per produk; `color` required string max 30; `sku` required string max 50 unik global; `stock` required integer min 0; `is_active` nullable boolean. Payload tidak valid → 302 redirect kembali ke halaman edit varian + session `$errors` + old input; tidak ada baris `product_variants` berubah.
- **Sukses** → update `size`, `color`, `sku`, `stock`, `is_active` (checkbox mengirim `"1"` atau tidak dikirim; `$request->boolean('is_active')`), redirect 302 ke `admin.products.edit` + flash `success` `Varian berhasil diperbarui.`. Form tidak mengirim `_method=DELETE`, tidak punya aksi hapus.
- **CSRF invalid** → 419 (existing). **IDOR** → 404 (existing `ensureBelongsToProduct`).

### 5.2 Skema Database (tidak berubah)

| Kolom `product_variants` | Tipe | Aturan |
|---|---|---|
| `id` | bigint unsigned | primary key, auto increment |
| `product_id` | bigint unsigned | FK `products.id` on delete cascade, wajib ada |
| `sku` | varchar(50) | wajib dari input, unik global |
| `size` | varchar(10) | wajib dari input; unik bersama `product_id` + `color` |
| `color` | varchar(30) | wajib dari input; unik bersama `product_id` + `size` |
| `stock` | unsignedInteger | wajib integer ≥ 0, default DB 0 |
| `is_active` | boolean | dari checkbox, default DB true |
| `created_at`, `updated_at` | timestamp | otomatis |

Relasi: `ProductVariant` belongsTo `Product`; hasMany `OrderItem` (dipakai hanya untuk cek `exists()` peringatan). Tidak ada migration baru.

### 5.3 Kontrak Aset

- Hanya satu aset halaman: `@push('styles')` berisi `<link rel="stylesheet" href="{{ asset('css/admin-product-variant-edit.css') }}">` di atas `<x-app-layout>`.
- **Tidak ada** `@push('scripts')`, file JS, `@vite`, CDN, `css/admin-product-edit.css`, `css/admin-product-create.css`, `css/admin-products.css`, `css/admin-categories.css`, `css/admin-category-edit.css`, `css/storefront.css`, `js/retro.js`, atau aset halaman lain.
- CSS baru hanya memakai selector berawalan `.vtag-` (setiap selector dalam daftar dipisah koma wajib diawali `.vtag-`); `@keyframes` hanya 7 nama di §5.5.

### 5.4 Kontrak Markup, Copy, Atribut, dan Normalisasi `old()`

Struktur wajib (urutan anak `.vtag-layout`: `.vtag-sheet` lalu `.vtag-preview`):

- Root `<div class="vtag-page">`; header `.vtag-head`:
  - `.vtag-head__copy`: `.vtag-kicker` `Buku Stok Toko`; `<h1 class="vtag-title">Edit Varian</h1>`; `.vtag-meta` berisi `<span class="vtag-meta__product">{{ $product->name }}</span>`, separator `.vtag-meta__sep` `aria-hidden="true"` `&middot;`, `<span class="vtag-meta__sku">SKU {{ $variant->sku }}</span>`.
  - `.vtag-head__side`: `<span class="vtag-stamp" aria-hidden="true">Revisi Varian</span>`; `<a class="vtag-back" href="{{ route('admin.products.edit', $product) }}">&larr; Kembali ke Produk</a>`.
- Setelah header: `@include('admin.partials.flash')`.
- Lalu `@if ($variant->orderItems()->exists())` → `<div class="vtag-lock" role="status">` dengan judul opsional `.vtag-lock__title` `Riwayat pesanan` dan teks persis: `Varian ini sudah pernah dipesan, sehingga tidak bisa dihapus. Nonaktifkan dengan menghilangkan centang "Aktif".`
- Lalu `@if ($errors->any())` → `<div class="vtag-alert" role="alert">`, judul `.vtag-alert__title` `Periksa kembali isian berikut:`, daftar `.vtag-alert__list` dari `$errors->all()`.
- **Sheet** `<section class="vtag-sheet" aria-labelledby="vtag-form-title">`:
  - `.vtag-sheet__head`: `.vtag-sheet__kicker` `Slip Revisi Varian`, `<h2 id="vtag-form-title" class="vtag-sheet__title">Data Varian</h2>`, `.vtag-sheet__stamp` `aria-hidden="true"` berisi `Varian`.
  - `<form method="POST" action="{{ route('admin.products.variants.update', [$product, $variant]) }}" class="vtag-form">` dengan `@csrf` dan `@method('PATCH')`.
  - `.vtag-grid` berisi 5 field:
    1. `.vtag-field`: `<label for="size" class="vtag-field__label">Ukuran</label>`; `<input id="size" name="size" type="text" class="vtag-input" value="{{ $sizeValue }}" required maxlength="10" autocomplete="off" aria-describedby="vtag-size-help">`; `<p id="vtag-size-help" class="vtag-field__help">Mis. S, M, L, XL.</p>`.
    2. `.vtag-field`: `<label for="color" class="vtag-field__label">Warna</label>`; `<input id="color" name="color" type="text" class="vtag-input" value="{{ $colorValue }}" required maxlength="30" autocomplete="off" aria-describedby="vtag-color-help">`; `<p id="vtag-color-help" class="vtag-field__help">Mis. Hitam, Putih.</p>`.
    3. `.vtag-field.vtag-field--full`: `<label for="sku" class="vtag-field__label">SKU</label>`; `<input id="sku" name="sku" type="text" class="vtag-input" value="{{ $skuValue }}" required maxlength="50" autocomplete="off" aria-describedby="vtag-sku-help">`; `<p id="vtag-sku-help" class="vtag-field__help">Harus unik di seluruh varian.</p>`.
    4. `.vtag-field`: `<label for="stock" class="vtag-field__label">Stok</label>`; `<input id="stock" name="stock" type="number" min="0" step="1" class="vtag-input" value="{{ $stockValue }}" required aria-describedby="vtag-stock-help">`; `<p id="vtag-stock-help" class="vtag-field__help">Bilangan bulat 0 atau lebih.</p>`.
    5. `.vtag-field.vtag-field--check`: `<span class="vtag-field__label">Status</span>`; `<label for="is_active" class="vtag-check"><input id="is_active" name="is_active" type="checkbox" value="1" class="vtag-check__input" aria-describedby="vtag-active-help" {{ $isActiveChecked ? 'checked' : '' }}><span class="vtag-check__text">Aktif (bisa dibeli)</span></label>`; `<p id="vtag-active-help" class="vtag-field__help">Hilangkan centang untuk menonaktifkan varian tanpa menghapusnya.</p>`.
  - `.vtag-form__note`: `Perubahan hanya berlaku untuk varian ini. Menghapus varian dilakukan dari halaman edit produk.` (bukan tombol/tautan hapus).
  - `.vtag-form__actions`: `<a class="vtag-btn vtag-btn--ghost" href="{{ route('admin.products.edit', $product) }}">Batal</a>` dan `<button type="submit" class="vtag-btn vtag-btn--primary">Simpan Perubahan</button>`.
- **Preview** `<aside class="vtag-preview" aria-labelledby="vtag-preview-title">`:
  - `.vtag-preview__kicker` `Pratinjau Tag`; `<h2 id="vtag-preview-title" class="vtag-preview__title">Tag Varian</h2>`.
  - `<article class="vtag-tag">`:
    - `.vtag-tag__top`: `.vtag-tag__brand` `Buku Stok Toko`; `<span class="vtag-tag__badge {{ $isActiveChecked ? 'vtag-tag__badge--active' : 'vtag-tag__badge--inactive' }}">{{ $isActiveChecked ? 'Aktif' : 'Nonaktif' }}</span>`.
    - Hero: `<p class="vtag-tag__label">Ukuran</p>`, `<p class="vtag-tag__size">{{ $previewSize }}</p>`, `<p class="vtag-tag__color">{{ $previewColor }}</p>`.
    - `<dl class="vtag-tag__rows">` dengan pasangan `dt`/`dd`: `Produk` → `{{ $product->name }}`; `SKU` → `{{ $previewSku }}`; `Stok` → `{{ $previewStock }}`. Semua memakai `{{ }}`.
    - `<p class="vtag-tag__note">Tag ini hanya pratinjau. Perubahan baru tersimpan setelah kamu menekan Simpan Perubahan.</p>`.
- **Tidak boleh ada**: `<x-slot name="header">`, `@include('admin.partials.errors')`, `@include('admin.products.form')`, kelas Tailwind (`grid-cols-1`, `rounded-md`, `shadow-sm`, `bg-white`, `text-gray-700`, dst.), form/aksi `admin.products.variants.destroy`, `<dialog`, `onsubmit`, `confirm(`, `Hapus varian`, JS, `@push('scripts')`, `@vite`, `method="DELETE"`.
- State awal (tanpa old input): nilai field = data `$variant` (`size`, `color`, `sku`, `stock`); checkbox checked bila `$variant->is_active` true; preview menampilkan nilai sama, stok terformat (mis. `10 pcs`), badge `Aktif`/`Nonaktif`. Preview tidak berubah saat mengetik (tanpa JS); setelah PATCH gagal, preview memakai `old()`.
- **Normalisasi wajib di blok `@php` awal view** (jangan memakai `old()` langsung ke `value`):
  ```php
  @php
      $rawSize = old('size');
      $sizeValue = is_string($rawSize) || is_int($rawSize)
          ? (string) $rawSize
          : (string) $variant->size;

      $rawColor = old('color');
      $colorValue = is_string($rawColor) || is_int($rawColor)
          ? (string) $rawColor
          : (string) $variant->color;

      $rawSku = old('sku');
      $skuValue = is_string($rawSku) || is_int($rawSku)
          ? (string) $rawSku
          : (string) $variant->sku;

      $rawStock = old('stock');
      $stockValue = is_string($rawStock) || is_int($rawStock)
          ? (string) $rawStock
          : (string) $variant->stock;

      $isActiveChecked = session()->hasOldInput()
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
  ```
  - `old()` array/kosong dari input tidak valid tidak boleh sampai ke `e()`/`number_format`; fallback ke nilai `$variant` untuk edit.
  - `old('is_active')` array/non-null tetap aman karena hanya dipakai dalam kondisi boolean; setelah validasi gagal tanpa `is_active`, checkbox unchecked.
  - Semua output memakai `{{ }}`; jangan `{!! !!}`. Nama produk/SKU/teks pengguna wajib ter-escape.

### 5.5 Kontrak CSS dan Motion

- File `public/css/admin-product-variant-edit.css`; seluruh selector diawali `.vtag-`; tanpa selector global (`html`, `body`, `*`, `:root`), tanpa `@import`, `url(`, `@font-face`, `@media print`.
- Mobile-first: `.vtag-page .vtag-layout` 1 kolom; `.vtag-sheet` `grid-area: sheet`; `.vtag-preview` `grid-area: preview`.
- Di `@media (min-width: 1024px)`: `.vtag-page .vtag-layout` memakai persis `grid-template-columns: minmax(260px, 320px) minmax(0, 1fr);` dan `grid-template-areas: "preview sheet";`; `.vtag-preview` `position: sticky; top: 84px; align-self: start`; `.vtag-grid` 2 kolom; `.vtag-field--full` span 2 kolom.
- Form/input: input `max-width: none; background: var(--color-paper-light);` (override fallback admin.css); label/helper font sesuai; tombol/link/input `min-height: 44px`, submit minimal `48px`; `.vtag-check` area label minimal 44px; checkbox native tetap terlihat (jangan `display:none`). Override global `button[type="submit"]` dengan `.vtag-page .vtag-btn[type="submit"]`.
- Visual: kertas krem (`--color-paper-light`), border tinta 2px, aksen stempel merah, hangtag dengan lubang gantung `.vtag-tag::before` (lingkaran paper + border tinta) dan bayangan offset `rgba(27, 27, 27, ...)`, strip atas label-dark teks label-text; ukuran varian menjadi glyph terbesar; garis aksen tipis pada `.vtag-sheet::before` dan `.vtag-preview::before`; tanpa gambar/ikon/font baru.
- Warna: hanya `var(--token)` dari `base.css` + `rgba(27, 27, 27, ...)`; dilarang hex, `rgb(`, `hsl(`, nama warna literal, `!important`, `overflow-x`, `backdrop-filter`, `infinite`, `@import`, `url(`, `@font-face`, `@media print`, `transition: all`, `animation-iteration-count`.
- Keyframe tepat 7, nama persis (urutan bebas): `vtag-head-in`, `vtag-stamp-in`, `vtag-rule-in`, `vtag-preview-in`, `vtag-tag-in`, `vtag-sheet-in`, `vtag-field-in`. Setiap frame hanya `opacity` dan/atau `transform`; selector frame hanya `from`/`to`/`0%`/`100%`; semua durasi `ms` ≤500; tanpa loop.
- Pemakaian: `.vtag-head` → `vtag-head-in`; `.vtag-stamp` → `vtag-stamp-in`; `.vtag-sheet::before` + `.vtag-preview::before` → `vtag-rule-in`; `.vtag-preview` → `vtag-preview-in`; `.vtag-tag` → `vtag-tag-in`; `.vtag-sheet` → `vtag-sheet-in`; tiap `.vtag-field` dan `.vtag-lock` → `vtag-field-in` dengan stagger delay `:nth-child(1..5)` (0–120ms). Total durasi + delay tiap elemen ≤600ms.
- Hover/focus halus: tombol/back transisi eksplisit `--dur-fast` (transform/box-shadow/warna), input transisi border-color/box-shadow; hover tombol `translateY(-2px)`, active kembali; tidak ada `transition: all`; tanpa animasi loop. `:focus-visible` eksplisit `.vtag-page :focus-visible` outline `3px solid var(--color-accent-orange)` offset `2px` (jangan hapus outline tanpa pengganti).
- `@media (max-width: 520px)` dan `@media (max-width: 480px)`: padding rapat, tombol aksi stack penuh lebar, tag/heading menyesuaikan; `overflow-wrap: anywhere` pada elemen panjang; tanpa `overflow-x`.
- Blok `@media (prefers-reduced-motion: reduce)` **paling akhir dan datar** (hanya rule biasa di dalamnya): mematikan `animation: none; transition: none;` pada `.vtag-head`, `.vtag-stamp`, `.vtag-preview`, `.vtag-tag`, `.vtag-sheet`, `.vtag-field`, `.vtag-lock` (termasuk selector `.vtag-page .vtag-sheet`); `transform: none` untuk state hover/active tombol/back; rotasi statis stempel boleh tetap. Tidak ada aturan CSS lain setelah blok ini.
- Dilarang juga memakai prefix halaman lain: `.pform-`, `.pcreate-`, `.indeks-`, `.kedit-`, `.knew-`, `.stock-`, `.cat-strip`.

### 5.6 Kontrak Tes (`tests/Feature/Admin/AdminProductVariantEditPageFrontendTest.php`)

Pakai `RefreshDatabase`, helper `admin()` (`User::factory()->create(['role' => UserRole::ADMIN])`), factory `Category`/`Product`/`ProductVariant`. Ikuti pola parsing CSS dan gaya assert `AdminProductCreatePageFrontendTest.php` (method CSS baris 68–228) dengan prefix `.vtag-` dan nama keyframe baru. **Tujuh method**:

1. `test_variant_edit_page_loads_only_variant_edit_assets` — admin GET edit → 200, lihat `css/admin-product-variant-edit.css`, `Buku Stok Toko`, `Edit Varian`, `Tag Varian`, `Simpan Perubahan`; tidak lihat `css/admin-product-edit.css`, `css/admin-product-create.css`, `css/admin-products.css`, `css/admin-categories.css`, `css/storefront.css`, `js/admin-product-edit.js`, `js/admin-products.js`, `js/retro.js`, `@vite`, `cdn.jsdelivr`, `cdnjs`, `unpkg`. Halaman edit produk, create produk, index produk, dan dashboard tidak memuat `css/admin-product-variant-edit.css`.
2. `test_variant_edit_css_exists_and_follows_contract` — file ada; buang komentar; tepat 7 `@keyframes` dengan nama ter-sort `['vtag-field-in','vtag-head-in','vtag-preview-in','vtag-rule-in','vtag-sheet-in','vtag-stamp-in','vtag-tag-in']`; setiap frame hanya `opacity`/`transform` dan selector `from|to|0%|100%`; semua nilai `ms` ≤500; assert string `min-width: 1024px`, `max-width: 520px`, `max-width: 480px`, `grid-template-columns: minmax(260px, 320px) minmax(0, 1fr)`, `grid-template-areas: "preview sheet"`, `position: sticky`, `top: 84px`, `overflow-wrap: anywhere`, `min-height: 44px`, `.vtag-preview::before`, `.vtag-sheet::before`, `.vtag-tag::before`; larangan §5.5; tanpa hex; semua `rgba()` berawalan `rgba(27, 27, 27,`; setelah menghapus rgba tinta tidak ada `rgb/rgba/hsl`; semua selector diawali `.vtag-` (checkedSelectors > 30); tidak ada prefix terlarang; `prefers-reduced-motion` terakhir & datar; rule yang mematikan `animation: none;` + `transition: none;` memuat `.vtag-page .vtag-sheet` dan `.vtag-page .vtag-tag`.
3. `test_variant_edit_page_renders_tag_form_and_preserves_contract` — buat kategori, produk, dan varian aktif (mis. size `M`, color `Hitam`, sku `KAOS-HTM-M`, stock `10`); GET edit → 200; assert copy §5.4 (header, meta, lock tidak muncul, sheet, preview, badge `Aktif`, `10 pcs`, catatan preview, tombol); assert `action="'.route('admin.products.variants.update', [$product, $variant]).'"`, `method="POST"`, `name="_token"`, `name="_method"`, `value="PATCH"`; assert `id`/`name` semua field, `value="M"`, `value="Hitam"`, `value="KAOS-HTM-M"`, `value="10"`, `checked` pada is_active, `required`, `maxlength="10"`, `maxlength="30"`, `maxlength="50"`, `min="0"`, `step="1"`, `aria-describedby` tiap helper, `aria-labelledby="vtag-form-title"`, `aria-labelledby="vtag-preview-title"`, href `admin.products.edit`; assert tidak ada `<x-slot`, `admin.partials.errors` (cek `Periksa kembali input Anda:` tidak ada), kelas Tailwind (`grid-cols-1`, `rounded-md`, `shadow-sm`, `bg-white`), `admin.products.variants.destroy`, `<dialog`, `onsubmit`, `confirm(`, `Hapus varian`, `@push('scripts')`/`<script`; `assertDatabaseHas('product_variants', [...])` tetap 1 baris.
4. `test_variant_edit_shows_validation_errors_and_old_input` — dari edit PATCH payload invalid: `size => ''`, `color => 'Putih'`, `sku => 'KAOS-PTH-M'`, `stock => '-1'`, tanpa `is_active` → redirect kembali ke edit + `assertSessionHasErrors(['size', 'stock'])`; GET edit → 200, lihat `class="vtag-alert"`, `role="alert"`, `Periksa kembali isian berikut:`, old `value="Putih"`, `value="KAOS-PTH-M"`, `value="-1"`, preview `Putih` + `KAOS-PTH-M` + `—` (stok) + `Nonaktif`, checkbox tidak checked (`assertDontSee('checked', false)` aman karena hanya satu checkbox); DB varian tetap nilai lama (tidak berubah); bukan `Periksa kembali input Anda:`. Lalu PATCH valid (size/color/sku/stock sama, `is_active => '1'`) → redirect `admin.products.edit` + flash `Varian berhasil diperbarui.`; DB berubah (existing behavior).
5. `test_variant_edit_handles_array_old_input_without_server_error` — varian aktif; PATCH dari edit dengan semua field array (`size`, `color`, `sku`, `stock`, `is_active` masing-masing `['tidak valid']`) → redirect edit + `assertSessionHasErrors(['size','color','sku','stock','is_active'])`; GET edit → 200 (bukan 500), `class="vtag-alert"`, `Periksa kembali isian berikut:`, semua input/preview fallback ke data varian tersimpan (`M`, `Hitam`, `KAOS-HTM-M`, `10 pcs`, `Aktif`), tidak ada `Array` mentah, checkbox checked (varian aktif), DB tidak berubah.
6. `test_variant_edit_preview_and_escaping_follow_old_input` — (a) PATCH invalid (stock `'abc'`, size `'XL'`, color `'Putih'`, sku `'KAOS-PTH-XL'`, tanpa `is_active`) → error `stock`; GET edit → preview `XL`, `Putih`, `KAOS-PTH-XL`, `—`, `Nonaktif`; input `value="abc"` tetap raw; (b) PATCH invalid stock `'x'` dengan size `'<b>M</b>'`, color `'<i>H</i>'`, sku `'<script>'` (semua masih ≤ batas max) → GET edit 200; tidak ada raw `<b>M</b>`, `<i>H</i>`, `<script>`; ada `&lt;b&gt;M&lt;/b&gt;`, `&lt;i&gt;H&lt;/i&gt;`, `&lt;script&gt;`; preview menampilkan teks ter-escape; DB tidak berubah.
7. `test_variant_edit_shows_order_warning_and_inactive_state` — (a) varian aktif tanpa `order_items`: GET edit → 200, tidak lihat teks peringatan; buat `Order` + `OrderItem` untuk varian (salin pola helper `AdminProductVariantTest::createOrderItemFor`, baris 33–61) → GET edit → lihat teks peringatan persis + `class="vtag-lock"`; tidak ada `<dialog`, `admin.products.variants.destroy`, `Hapus varian`, `onsubmit=`, `confirm(`; (b) varian nonaktif (`is_active => false`) tanpa order: GET edit → 200, checkbox tidak checked, badge `Nonaktif`, preview `Nonaktif`; varian aktif menampilkan badge `Aktif`. Jangan mengubah tes existing.

**Catatan tes**: gunakan `$this->from(route('admin.products.variants.edit', [$product, $variant]))->patch(route('admin.products.variants.update', [$product, $variant]), ...)` agar redirect kembali ke edit; jangan memakai Faker/acak untuk teks yang di-assert; `assertSee(..., false)` untuk potongan HTML; jangan menguji pesan validasi spesifik di luar pesan kustom existing; bila assert copy gagal karena markup berbeda, sesuaikan view bukan melemahkan kontrak.

## 6. Daftar Task

### T1 — Preflight
- **Prasyarat**: tidak ada.
- **File**: tidak ada perubahan.
- **Langkah**: baca `AGENTS.md`, `CHECKPOINT.md`, dokumen ini, `resources/views/admin/products/variants/edit.blade.php`, `layouts/app.blade.php`, `admin/partials/{flash,errors}.blade.php`, `public/css/{base,admin,admin-product-edit,admin-product-create}.css`, `app/Http/Controllers/Admin/ProductVariantController.php`, `ProductVariantRequest.php`, `app/Models/ProductVariant.php`, migration `2026_12_13_000004_create_product_variants_table.php`, `tests/Feature/Admin/{AdminProductVariantTest,AdminProductCreatePageFrontendTest}.php`, dan `plans/design-spec-retro-merch-store.md`. Konfirmasi route edit/update, baseline tes, dan prefix `.vtag-` bebas. Jangan reset/stash working tree yang sudah kotor dari PLAN-01–PLAN-15.
- **Edge case**: bila baseline bukan 230 passed atau nama route/field berbeda dari §5, berhenti dan laporkan; jangan menyesuaikan diam-diam.
- **Kriteria selesai**: baseline `php artisan test` = `230 passed`; `Test-Path public\css\admin-product-variant-edit.css` = False; `Test-Path tests\Feature\Admin\AdminProductVariantEditPageFrontendTest.php` = False; pencarian `vtag-|admin-product-variant-edit` di CSS/view existing tidak menemukan apa pun.
- **Verifikasi**: `php artisan test` → `230 passed`; `Test-Path ...` → `False`; `Select-String -Path public\css\*,resources\views\admin\**\*.blade.php -Pattern 'vtag-|admin-product-variant-edit'` → tidak ada output; `git status --short` → perubahan lama tetap ada, jangan commit.
- **Risiko**: rendah.

### T2 — Tulis CSS `public/css/admin-product-variant-edit.css` [BARU]
- **Prasyarat**: T1.
- **File**: `public/css/admin-product-variant-edit.css` [BARU].
- **Langkah**: tulis CSS sesuai §4 dan §5.5 dengan urutan: komentar header → root/layout → header/stamp/back → lock/alert → preview/tag (termasuk `.vtag-tag::before`) → sheet/form/field/check/note/actions/button → 7 keyframe → `@media (min-width: 1024px)` → `@media (max-width: 520px)` / `@media (max-width: 480px)` → blok `prefers-reduced-motion` paling akhir. Semua selector diawali `.vtag-`; warna hanya token `var(--...)` dan `rgba(27, 27, 27, ...)`; tanpa hex/rgb/hsl lain, `!important`, `overflow-x`, `backdrop-filter`, `infinite`, `@import`, `url(`, `@font-face`, `@media print`, `transition: all`, `animation-iteration-count`.
- **Edge case**: fallback `admin.css` memberi `max-width: 460px` + background putih pada input → override `max-width: none` dan background token; `.admin-content p` `max-width: 72ch` → atur `.vtag-page .vtag-...`; tombol submit kena `button[type="submit"]` global → pakai `.vtag-page .vtag-btn[type="submit"]`; checkbox jangan `display:none` (area label minimal 44px); `.vtag-tag::before` lubang gantung dan `.vtag-preview::before`/`.vtag-sheet::before` garis aksen tidak boleh menyebabkan overflow horizontal; jangan menaruh animasi pada tombol/back yang punya transform hover; letakkan keyframe sebelum media queries; semua literal `ms` ≤500; badge aktif pakai kuning+ink, bukan label-text di atas hijau.
- **Kriteria selesai**: file ada; 7 keyframe sesuai nama dan batas properti/durasi; layout/breakpoint/selector/reduced-motion sesuai §5.5; tidak ada file lain tersentuh.
- **Verifikasi**:
  - `(Select-String -Path public\css\admin-product-variant-edit.css -Pattern '@keyframes' -AllMatches).Matches.Count` → `7`.
  - `Select-String -Path public\css\admin-product-variant-edit.css -Pattern '!important|overflow-x|backdrop-filter|infinite|@import|url\(|@font-face|@media print|transition:\s*all|animation-iteration-count'` → tidak ada output.
  - `Select-String -Path public\css\admin-product-variant-edit.css -Pattern '#[0-9a-fA-F]{3,8}|rgba\((?!27, 27, 27,)|(?<!a)rgb\(|hsl\('` → tidak ada output.
  - `Select-String -Path public\css\admin-product-variant-edit.css -Pattern '\.(pform|pcreate|indeks|kedit|knew|stock|cat-strip)-'` → tidak ada output.
  - `git diff --check` → exit 0, tanpa error whitespace.
- **Risiko**: sedang.

### T3 — Tulis ulang `resources/views/admin/products/variants/edit.blade.php`
- **Prasyarat**: T2.
- **File**: `resources/views/admin/products/variants/edit.blade.php` (rewrite total, tracked bersih).
- **Langkah**: susun view persis §5.4: `@push('styles')` → `<x-app-layout>` tanpa slot header → blok `@php` normalisasi `old()` + preview → `.vtag-page` dengan header, flash, lock (bila orderItems ada), alert lokal, `.vtag-layout` berisi `.vtag-sheet` lebih dulu lalu `.vtag-preview`. Form `POST` ke `route('admin.products.variants.update', [$product, $variant])` dengan `@csrf @method('PATCH')`; field `size`/`color`/`sku`/`stock`/`is_active` memakai nilai string ternormalisasi; tombol `Simpan Perubahan` + `Batal`; catatan form. Jangan menambahkan JS, dialog, tombol hapus, `@include('admin.partials.errors')`, atau aset lain.
- **Edge case**: `old()` array untuk semua field → fallback string data `$variant` dan tidak pernah dikirim ke `e()`/`number_format`; `old()` string kosong (mis. size dikosongkan) tetap tampil kosong (bukan fallback DB) dan preview `—`; `old('stock')` `'abc'`/`'-1'`/kosong → preview `—`, input tetap raw; `old('is_active')` array/non-null aman; `$variant->orderItems()->exists()` tetap satu query yang sudah ada; `$product->name`/`$variant->sku` ter-escape (`{{ }}`), nama panjang 255/ SKU 50 wrap; `aria-labelledby`/`aria-describedby` cocok dengan id; teks SKU tetap tampil agar `AdminProductVariantTest` existing lolos; jangan akses relasi lain (`$variant->product` tidak perlu karena `$product` sudah ada).
- **Kriteria selesai**: `GET edit` 200 dengan varian aktif/nonaktif dan dengan/tanpa order items; form contract §5.4 lengkap; tidak ada `admin.partials.errors`, `x-slot header`, kelas Tailwind, `<dialog`, hapus, `onsubmit`; `AdminProductVariantTest` tetap hijau.
- **Verifikasi**: `php artisan test --filter=AdminProductVariantTest` → `10 passed`; `php artisan view:cache` lalu `php artisan view:clear` → sukses; `git diff --check` → exit 0.
- **Risiko**: sedang.

### T4 — Tulis tes isolasi aset, kontrak CSS, dan markup/form [BARU]
- **Prasyarat**: T2, T3.
- **File**: `tests/Feature/Admin/AdminProductVariantEditPageFrontendTest.php` [BARU].
- **Langkah**: buat kelas `AdminProductVariantEditPageFrontendTest` dengan helper `admin()` seperti `AdminProductCreatePageFrontendTest`; tambahkan method 1–3 §5.6. Salin pola parsing CSS dari method CSS `AdminProductCreatePageFrontendTest.php:68-228` lalu ganti prefix/nama keyframe/assert sesuai §5.6 butir 2. Untuk method 3 buat data deterministik dan assert seluruh kontrak markup/form.
- **Edge case**: halaman lain yang diuji tanpa variant edit bisa memakai data factory; `assertDontSee('checked', false)` hanya aman di halaman dengan satu checkbox; jangan assert urutan atribut; `admin.products.edit` muncul di dua link (back & Batal) sehingga `assertSee` href cukup; jangan mengandalkan Faker untuk teks yang di-assert.
- **Kriteria selesai**: 3 method T4 hijau; `AdminProductVariantTest` tetap 10 passed; tidak mengubah tes existing.
- **Verifikasi**: `php artisan test --filter=AdminProductVariantEditPageFrontendTest` → `3 passed`; `php artisan test --filter=AdminProductVariantTest` → `10 passed`; `git diff --check`.
- **Risiko**: sedang.

### T5 — Tulis tes validasi, old input, dan array old input
- **Prasyarat**: T4.
- **File**: `tests/Feature/Admin/AdminProductVariantEditPageFrontendTest.php` (edit file yang sama).
- **Langkah**: tambah method 4 dan 5 §5.6. Gunakan `from(route('admin.products.variants.edit', [$product, $variant]))->patch(...)`; assert redirect/error/old/preview/checkbox; untuk method 4 lanjutkan skenario valid update; untuk method 5 kirim semua field array dan pastikan GET edit 200 fallback data varian.
- **Edge case**: `assertDontSee('checked', false)` aman karena hanya satu checkbox; `assertSessionHasErrors` memakai key yang benar (`size`, `color`, `sku`, `stock`, `is_active`); jangan assert pesan validasi default spesifik; array `is_active` tidak boleh menyebabkan error PHP; `old('stock') => '-1'` string harus tampil `value="-1"`; setelah PATCH valid pastikan flash `Varian berhasil diperbarui.`.
- **Kriteria selesai**: total file 5 method hijau; `AdminProductVariantTest` tetap hijau.
- **Verifikasi**: `php artisan test --filter=AdminProductVariantEditPageFrontendTest` → `5 passed`; `php artisan test --filter=AdminProductVariantTest` → `10 passed`; `git diff --check`.
- **Risiko**: sedang.

### T6 — Tulis tes pratinjau/escaping dan peringatan/nonaktif
- **Prasyarat**: T5.
- **File**: `tests/Feature/Admin/AdminProductVariantEditPageFrontendTest.php` (edit file yang sama).
- **Langkah**: tambah method 6 dan 7 §5.6. Untuk method 7 salin pola `createOrderItemFor` dari `AdminProductVariantTest.php:33-61` (buat `Order` + `OrderItem`), uji urutan tanpa order → dengan order, lalu varian nonaktif.
- **Edge case**: payload XSS pada method 6 harus tetap memenuhi batas `max` (`size` ≤10, `color` ≤30, `sku` ≤50) agar error yang diharapkan hanya `stock`; `assertSee('&lt;b&gt;M&lt;/b&gt;', false)` untuk teks ter-escape; jangan assert raw markup; teks peringatan memuat kutip `"Aktif"` — assert substring tanpa kutip atau gunakan escaping yang benar; varian nonaktif tanpa order tidak boleh menampilkan `checked`.
- **Kriteria selesai**: total file 7 method hijau; `AdminProductVariantTest` tetap hijau.
- **Verifikasi**: `php artisan test --filter=AdminProductVariantEditPageFrontendTest` → `7 passed`; `php artisan test --filter=AdminProductVariantTest` → `10 passed`; `git diff --check`.
- **Risiko**: sedang.

### T7 — Pengujian penuh, pemeriksaan scope, dan laporan
- **Prasyarat**: T1–T6.
- **File**: tidak ada file baru; hanya verifikasi.
- **Langkah**: jalankan seluruh suite; cek whitespace; tinjau `git status --short`/`git diff --stat` memastikan hanya target baru/ubahan yang bertambah di luar pekerjaan lama: `resources/views/admin/products/variants/edit.blade.php` (modified), `public/css/admin-product-variant-edit.css` (baru), `tests/Feature/Admin/AdminProductVariantEditPageFrontendTest.php` (baru), dan dokumen rencana ini. Jangan commit, jangan reset/stash perubahan lama. Pastikan tidak ada file JS/aset halaman lain bertambah, `admin.css`/`base.css`/`admin-product-edit.css`/`admin-product-create.css` tidak berubah, dan backend tidak berubah.
- **Kriteria selesai**: `php artisan test` → `Tests: 237 passed`, 0 failed; filter tes baru → `7 passed`; `AdminProductVariantTest` → `10 passed`; `view:cache`/`view:clear` sukses; `git diff --check` exit 0; tidak ada perubahan di luar scope.
- **Verifikasi**:
  - `php artisan test` → `237 passed`.
  - `php artisan test --filter=AdminProductVariantEditPageFrontendTest` → `7 passed`.
  - `php artisan test --filter=AdminProductVariantTest` → `10 passed`.
  - `php artisan view:cache` lalu `php artisan view:clear`.
  - `git diff --check` → exit 0.
  - `git status --short` → hanya target di atas yang berubah/baru selain pekerjaan PLAN-01–PLAN-15 yang sudah ada.
- **Risiko**: rendah.

## 7. Pengujian Akhir

**Normal (harus hijau)**
- `php artisan test` → **237 passed** (230 existing + 7 baru).
- `php artisan test --filter=AdminProductVariantEditPageFrontendTest` → `7 passed`.
- `php artisan test --filter=AdminProductVariantTest` → `10 passed`.
- `php artisan view:cache` lalu `php artisan view:clear` → sukses.
- `git diff --check` → exit 0.
- Manual lokal (opsional, server + browser): login admin → `/admin/products/{product}/variants/{variant}/edit`; cek lebar 320/375/768/1024/1440 px tanpa scroll horizontal; <1024 px form di atas tag; ≥1024 px tag kiri dan form kanan (tag sticky saat scroll); animasi masuk halus; OS reduced motion → tanpa animasi/transform; isi field valid lalu submit → redirect halaman edit produk + flash `Varian berhasil diperbarui.`; tombol `Batal`/`Kembali ke Produk` kembali ke edit produk; varian dengan order items menampilkan peringatan.

**Gagal (harus tertolak/tertangani)**
- `size` kosong/lebih dari 10, `color` kosong/lebih dari 30, `sku` kosong/lebih dari 50/duplikat global, kombinasi `size`+`color` duplikat di produk sama, `stock` negatif/`'abc'`, `is_active` bukan boolean → 302 kembali ke edit + `$errors` + old input; `.vtag-alert` tampil; tidak ada perubahan DB.
- Varian milik produk lain → 404; guest → redirect login; customer → 403 (existing).
- Nama/SKU berisi `<script>`/`<b>`/`&`/kutip → ter-escape di input/preview; tidak ada XSS; tidak ada 500.
- `old()` semua field berupa array → error validasi, GET edit 200 (bukan 500), fallback data varian, preview valid; tidak ada perubahan DB.
- Submit tanpa CSRF → 419 (existing).
- Halaman tidak memiliki form/aksi hapus atau dialog; tidak ada `admin.products.variants.destroy`.

**Batas/edge**
- `size` tepat 10 karakter, `color` 30, `sku` 50 diterima; lebih dari batas ditolak.
- `stock = 0` valid → preview `0 pcs`; stok besar tetap diformat ribuan; stok kosong/negatif/desimal/non-digit → preview `—`, input raw dipertahankan.
- Nama produk 255 karakter / SKU 50 / teks panjang → wrap di header/tag/form, tanpa overflow horizontal 320 px.
- Varian nonaktif → checkbox unchecked, badge/preview `Nonaktif`; setelah PATCH gagal tanpa `is_active` → unchecked; setelah PATCH gagal dengan `is_active` array → tidak error (sesuai logika `!== null`).
- `prefers-reduced-motion: reduce` → semua animasi/transisi mati; hover/active transform netral; rotasi statis stempel tetap.
- JavaScript dimatikan → halaman dan form tetap berfungsi penuh (memang tanpa JS).
- Peringatan riwayat pesanan hanya muncul bila `orderItems()->exists()`; varian tanpa order tetap 200 tanpa peringatan.

## 8. Risiko dan Cara Rollback

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Aset variant edit bocor ke halaman lain | Payload CSS/selector bocor | CSS hanya di-`@push('styles')` dari view edit; tes isolasi aset memeriksa halaman admin lain |
| CSS kalah dari fallback `admin.css` | Input/heading/tombol tidak konsisten | Selector `.vtag-page .vtag-...` (≥2 class), `.vtag-page .vtag-btn[type="submit"]`, tanpa `!important` |
| Keyframe ≠7 / properti atau durasi >500 ms | Kontrak motion/performa gagal | Tulis persis §5.5; method CSS memvalidasi nama, properti, frame, durasi, reduced-motion terakhir |
| `old()` array → 500 | Halaman edit error setelah validasi gagal | Normalisasi `@php` dengan `is_string`/`is_int` + fallback `$variant`; method 5 meregresikannya |
| XSS di input/preview | Celah keamanan | Semua output `{{ }}`; tanpa `{!! !!}`; test method 6 |
| Overflow horizontal di 320 px | Layout rusak | Mobile-first 1 kolom, `min-width: 0`, `overflow-wrap: anywhere`, `clamp`; uji manual |
| Form edit berubah kontrak/backend | Update/tes existing gagal | Pertahankan action `admin.products.variants.update`, POST, `@csrf`, `@method('PATCH')`, `id`/`name` semua field, logika checkbox, teks SKU; jalankan `AdminProductVariantTest` |
| Kembali memakai header slot/Tailwind/errors partial | Tampilan/heading field rusak | Header hero di `.admin-content`; alert lokal `.vtag-alert`; tanpa `@include('admin.partials.errors')`; tes markup |
| Peringatan riwayat hilang atau aksi hapus muncul | Perilaku bisnis berubah / scope melebar | Pertahankan blok `orderItems()->exists()` dengan teks lama; tanpa tombol/dialog hapus; test method 7 |
| File di luar scope berubah | Regresi halaman lain/tugas lain | Hanya rewrite view + 2 file baru + dokumen; cek `git status`; jangan commit |
| Kontras badge status rendah | Aksesibilitas buruk | Badge aktif kuning + ink; nonaktif label-dark + label-text; status juga teks, bukan warna saja |

**Rollback**
1. Pulihkan view edit varian dari versi tracked bersih: `git restore -- resources/views/admin/products/variants/edit.blade.php`. Jangan reset/stash seluruh working tree karena perubahan PLAN-01–PLAN-15 dan file untracked lain belum di-commit.
2. Hapus tepat file baru: `public/css/admin-product-variant-edit.css` dan `tests/Feature/Admin/AdminProductVariantEditPageFrontendTest.php` (dan dokumen rencana ini bila perlu). Jangan memakai `git clean -fd`.
3. Jalankan `php artisan test` → kembali `230 passed`; pastikan `git status --short` tidak menyisakan file target.
4. Tidak ada rollback DB/migration karena tidak ada perubahan skema/data/route/controller.

## 9. Asumsi dan Pertanyaan yang Masih Terbuka

**Asumsi**
- Route `admin.products.variants.edit`/`update`, `ProductVariantController`, `ProductVariantRequest`, model, migration, factory, dan view lain tidak berubah selama eksekusi.
- Token CSS yang disebut benar-benar ada di `public/css/base.css` dengan nilai aktual (termasuk `--color-paper-light` `#F6F0DF`); `--font-display`, `--font-body`, `--font-slab`, `--font-ui`, `--ease-out`, `--dur-fast`, `--dur-mid` tersedia.
- Prefix `.vtag-` dan nama file `admin-product-variant-edit.css`/`AdminProductVariantEditPageFrontendTest.php` bebas konflik (dicek saat perencanaan; verifikasi ulang di T1).
- `$product` dan `$variant` sudah dikirim controller; view tidak membutuhkan query/data tambahan; `$variant->orderItems()->exists()` adalah satu query existing yang dipertahankan.
- Baseline tes = **230 passed** (diverifikasi 2026-12-27); target = **237 passed** (7 tes baru). `AdminProductVariantTest` = 10 passed.
- Browser target mendukung CSS custom properties, grid, sticky, clamp, keyframes; tanpa JS seluruh alur tetap bekerja.
- Copy UI berbahasa Indonesia; pesan validasi default server bisa berbahasa Inggris dan ditampilkan apa adanya dari `$errors->all()` (jangan hardcode kecuali pesan kustom `ProductVariantRequest`).
- Konsep "Tag Varian", urutan mobile form-dulu, CSS-only, pratinjau non-live, tanpa aksi hapus, dan motion terukur dipilih di plan ini berdasarkan brief + referensi desain; tidak ada pertanyaan pembuka yang memblokir.

**Pertanyaan terbuka**: tidak ada yang memblokir. Bila saat eksekusi ditemukan nama token/route/kelas/aset berbeda dari asumsi, ikuti kode aktual dengan tetap mempertahankan perilaku, teks wajib, dan kontrak §5; jangan menambah package, JS, endpoint, migrasi, atau fitur di luar cakupan tanpa konfirmasi user.

**Usulan tambahan (di luar cakupan, jangan dikerjakan tanpa persetujuan)**
- Pratinjau live saat mengetik dengan JS progressive enhancement dan format stok otomatis.
- Tombol hapus varian + dialog konfirmasi kustom di halaman edit varian (saat ini hapus dari halaman edit produk).
- Riwayat perubahan stok/varian (audit log) atau penyesuaian stok massal.
- File terjemahan `lang/id` untuk pesan validasi berbahasa Indonesia.
- Thumbnail produk/gambar varian di tag (membutuhkan data/relasi yang tidak ada di halaman ini).
