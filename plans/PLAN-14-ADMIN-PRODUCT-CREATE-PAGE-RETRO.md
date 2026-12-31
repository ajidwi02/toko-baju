# PLAN-14 — Redesign Halaman Tambah Produk Admin (Retro "Kartu Stok Baru")

> Dokumen eksekusi untuk junior programmer / model AI kecil.
> Kerjakan task berurutan. Jangan improvisasi di luar dokumen.
> Dokumen ini hanya rencana; jangan mengubah kode sebelum task dikerjakan terpisah.

## 1. Tujuan dan Hasil Akhir

Halaman `GET /admin/products/create` menjadi **"Kartu Stok Baru"** dalam identitas **Buku Stok Toko** yang sudah dipakai halaman daftar (PLAN-09) dan edit produk (PLAN-10): header stempel, panel kiri berisi kartu stok draf dari `old()`, dan panel kanan berisi lembar form **"Data Produk Baru"** pada desktop ≥1024 px; di bawah 1024 px form tampil lebih dulu lalu kartu pratinjau.

Halaman responsif 320–1440 px, memakai motion CSS-only yang terukur (tepat 7 keyframe masuk bertahap, hover/focus halus, menghormati `prefers-reduced-motion`), serta ringan: satu file CSS statis tanpa JS, gambar, font tambahan, package baru, build tool, query tambahan, atau loop animasi.

Seluruh perilaku lama tetap sama: `POST` ke `admin.products.store`, `@csrf`, field `name`/`category_id`/`weight_gram`/`price`/`is_active`/`description`, prefill `old()`, validasi `ProductRequest`, slug dibuat server, redirect ke halaman edit dengan flash sukses, serta akses `auth` + `admin`. Termasuk petunjuk bahwa varian & gambar ditambahkan di halaman edit, dan blok bantuan bila belum ada kategori; backend, route, database, dan halaman lain tidak berubah.

## 2. Cakupan dan Non-Cakupan

**Termasuk**
- Tulis ulang `resources/views/admin/products/create.blade.php`.
- `public/css/admin-product-create.css` [BARU].
- `tests/Feature/Admin/AdminProductCreatePageFrontendTest.php` [BARU] (7 tes).
- Dokumen `plans/PLAN-14-ADMIN-PRODUCT-CREATE-PAGE-RETRO.md` [BARU] (dokumen ini).

**TIDAK termasuk**
- Menu/halaman lain: `/admin`, `/admin/products` (index), `/admin/products/{product}/edit`, `/admin/categories*`, halaman customer, auth, keranjang, checkout, order, invoice/address.
- Mengubah `resources/views/layouts/app.blade.php`, `layouts/navigation.blade.php`, `admin/partials/*`, `admin/products/form.blade.php`, `index.blade.php`, `edit.blade.php`, `_pagination.blade.php`, atau view lain.
  - Catatan: setelah create ditulis ulang, `admin/products/form.blade.php` tidak lagi dipanggil view mana pun; **biarkan file itu apa adanya** (jangan hapus/ubah di plan ini).
- Mengubah `public/css/base.css`, `admin.css`, `admin-products.css`, `admin-product-edit.css`, `admin-categories.css`, `admin-category-create.css`, `admin-category-edit.css`, `storefront.css`, atau `public/js/*`.
- Backend: `routes/web.php`, middleware, `Admin/ProductController`, `ProductRequest`, model `Product`/`Category`/`ProductImage`/`ProductVariant`, migration, factory, seeder.
- File JS baru, package baru (composer/npm), build tool, `@vite`, Alpine, AJAX/fetch/XHR, pratinjau live, format harga otomatis saat mengetik, unggah gambar/varian di halaman create, dialog hapus, endpoint/migration/fitur baru.
- Mengubah tes existing, `AGENTS.md`, `CHECKPOINT.md`, atau melakukan commit.

**Keputusan user yang sudah dikunci**
1. Konsep **"Kartu Stok Baru"**: lanjut identitas **Buku Stok Toko** (PLAN-09/PLAN-10); header `Buku Stok Toko` / `Tambah Produk`, stempel `Stok Baru`, kartu stok draf + lembar form.
2. Tata letak: desktop ≥1024 px dua kolom — kartu draf di kiri (sticky), lembar form di kanan; <1024 px satu kolom, form tampil lebih dulu, kartu pratinjau menyusul.
3. **CSS-only**: tanpa JS; pratinjau memakai nilai `old()` dari Blade setelah validasi gagal.
4. **Petunjuk & empty state**: catatan bahwa varian & gambar ditambahkan di halaman edit setelah produk disimpan; bila `$categories` kosong, tampil blok bantuan dengan tautan ke `/admin/categories/create`.
5. Motion **terukur**: satu rangkaian masuk bertahap (tepat 7 keyframe, durasi ≤500 ms), hover/focus halus, tanpa loop, `prefers-reduced-motion` dimatikan.

## 3. Kondisi Kode Saat Ini

- **Route** `routes/web.php:53-61`: grup prefix `admin`, name `admin.`, middleware `['auth', 'admin']`. `Route::resource('products', AdminProductController::class)->except(['show'])` menghasilkan `GET /admin/products/create` → `admin.products.create` dan `POST /admin/products` → `admin.products.store`.
- **Controller** `app/Http/Controllers/Admin/ProductController.php`:
  - `create()` (baris 31–36): `$categories = Category::orderBy('name')->get();` lalu `return view('admin.products.create', compact('categories'));` — satu query kategori; **tidak perlu diubah**.
  - `store(ProductRequest $request)` (baris 38–49): `$data = $request->validated();`; `$data['slug'] = $this->generateUniqueSlug($data['name']);`; `$data['is_active'] = $request->boolean('is_active');`; `Product::create($data);`; redirect `admin.products.edit` + flash `success` `Produk berhasil dibuat. Silakan tambahkan varian dan gambar.`. **Tidak perlu diubah**.
- **Validasi** `app/Http/Requests/Admin/ProductRequest.php` (tidak diubah): `authorize()` = user login & `isAdmin()`; aturan `name` `['required','string','max:255']`; `category_id` `['required','integer','exists:categories,id']`; `description` `['nullable','string']`; `price` `['required','integer','min:0','max:999999999999']`; `weight_gram` `['required','integer','min:1','max:65535']`; `is_active` `['nullable','boolean']`. Pesan kustom: `category_id.exists`, `price.integer`, `weight_gram.max`.
- **Model** `app/Models/Product.php`: `$fillable` memuat `category_id`, `name`, `slug`, `description`, `price`, `weight_gram`, `is_active`; kolom `is_active` di-cast boolean. View create tidak memanggil relasi model apa pun (hanya `$categories`), jadi tidak ada risiko lazy-loading.
- **Migration** `database/migrations/2026_12_13_000003_create_products_table.php`: `id`, `category_id` unsignedBigInteger FK restrict, `name` varchar, `slug` varchar(280) unique, `description` text nullable, `price` unsignedBigInteger, `weight_gram` unsignedSmallInteger default 250, `is_active` boolean default true, `deleted_at` softDeletes, timestamps.
- **View sekarang** `resources/views/admin/products/create.blade.php` (30 baris, tracked bersih): `<x-app-layout>`, `<x-slot name="header"><h2>Tambah Produk</h2></x-slot>`, `@include('admin.partials.errors')`, form `POST` `route('admin.products.store')` + `@csrf` + `@include('admin.products.form')`, link `Batal` ke `route('admin.products.index')`, tombol `Simpan Produk`. Semua kelas Tailwind mati sehingga tampilan belum terdesain; tidak ada CSS halaman khusus.
- **Partial form bersama** `resources/views/admin/products/form.blade.php` (62 baris; **jangan diubah**): field `name` (text required, `old('name', ...)`), `category_id` (select required, opsi `-- Pilih Kategori --`, selected via `(string) old(...) === (string) id`), `weight_gram` (number min=1 required, default `250` saat create via `old('weight_gram', 250)`), `price` (number min=0 step=1 required, help `Contoh: 149000 (tanpa titik atau koma).`), `is_active` (checkbox value=1, logika `$isActiveChecked = session()->hasOldInput() ? old('is_active') !== null : ($isEdit ? $product->is_active : true);`), `description` (textarea rows=4 opsional). Field/atribut ini yang harus dipertahankan di view baru.
- **Partial error** `resources/views/admin/partials/errors.blade.php`: kelas Tailwind, teks `Periksa kembali input Anda:` → **jangan di-include**; buat alert lokal `.pcreate-alert` dengan `Periksa kembali isian berikut:` seperti PLAN-10/PLAN-13.
- **Flash** `resources/views/admin/partials/flash.blade.php`: memakai `.notice` dari `base.css` → tetap `@include('admin.partials.flash')`.
- **Layout admin** `resources/views/layouts/app.blade.php`: Google Fonts Barlow Condensed + Roboto Slab, `css/base.css`, `css/admin.css`, `@stack('styles')`, `@stack('scripts')`; slot `$header` dirender di `.admin-pagehead` di luar `<main class="admin-content">`. Pola yang diikuti (PLAN-10/PLAN-12/PLAN-13): **jangan pakai `<x-slot name="header">`**; taruh header hero di dalam `.admin-content` agar semua selector ber-scope `.pcreate-page ...`. Navigation tidak memuat tautan `admin.categories.create` (hanya `admin.categories.index`).
- **Fallback `public/css/admin.css:248-315`** yang mengenai konten: `h2`, `h3`, `p` (`max-width: 72ch`), input/select/textarea (`width:100%; max-width:460px; padding:9px 10px; border:2px solid rgba(27,27,27,0.4); background:#FFFFFF`), `label` (13px/600), `button[type="submit"]` (border 2px ink, background label-dark, color label-text). CSS baru wajib menang dengan selector `.pcreate-page ...` (≥2 class) tanpa `!important`.
- **Token `public/css/base.css:6-64`** (nilai aktual, pakai ini): `--color-paper`, `--color-paper-light` (`#F6F0DF`), `--color-ink`, `--color-ink-soft`, `--color-label-dark`, `--color-label-text`, `--color-indigo-900`, `--color-indigo-700`, `--color-indigo-500`, `--color-mist`, `--color-accent-red`, `--color-accent-green`, `--color-accent-orange`, `--color-accent-yellow`, `--color-silver`, `--gradient-card`, `--font-display`, `--font-body`, `--font-slab`, `--font-ui`, `--radius-label`, `--radius-pill`, `--ease-out`, `--dur-fast` (180ms), `--dur-mid` (320ms). Utilitas: `.notice`, `.visually-hidden`, `:focus-visible`.
- **Referensi pola** (jangan diubah): `resources/views/admin/products/index.blade.php` (identitas `Buku Stok Toko`), `resources/views/admin/products/edit.blade.php` + `public/css/admin-product-edit.css` (PLAN-10), `resources/views/admin/categories/create.blade.php` + `public/css/admin-category-create.css` (pola create CSS-only, PLAN-13), `tests/Feature/Admin/AdminCategoryCreatePageFrontendTest.php` (pola tes), `tests/Feature/Admin/AdminProductEditPageFrontendTest.php`, `plans/design-spec-retro-merch-store.md`.
- **Prefix `.pcreate-` dan file `admin-product-create.css`** belum dipakai/ditemukan di repo (dicek saat perencanaan). Jangan mengutip prefix halaman lain (`.knew-`, `.kedit-`, `.indeks-`, `.pform-`, `.stock-`, `.cat-strip`) di CSS baru, termasuk di komentar.
- **Tes existing**: `AdminProductTest` (9 method) menguji store valid/validasi/slug/update/soft delete; **tidak ada** assert khusus halaman create, tetapi teks `Tambah Produk` tetap dipakai di header & halaman index (`AdminProductsPageFrontendTest`). Baseline `php artisan test` = **217 passed** (diverifikasi 2026-12-27); target setelah 7 tes baru = **224 passed**.

## 4. Keputusan Teknis dan Alasan

| Keputusan | Alasan |
|---|---|
| Konsep **"Kartu Stok Baru"**: header `.pcreate-head` (kicker `Buku Stok Toko`, `<h1>Tambah Produk`, meta `Kartu Stok Baru` · `Produk belum tersimpan`, stempel `Stok Baru`), panel kiri `.pcreate-preview` berisi kartu draf `.pcreate-card`, panel kanan `.pcreate-sheet` berisi lembar form | Melanjutkan identitas Buku Stok Toko (PLAN-09/PLAN-10); pasangan create dari "Lembar Perubahan Stok" namun dibedakan lewat badge `Draf`, kartu draf, dan label `Kartu Stok Baru`. |
| DOM menaruh `.pcreate-sheet` lebih dulu, lalu `.pcreate-preview`; desktop memakai `grid-template-areas: "preview sheet"` dengan preview di kiri, sheet di kanan | Di mobile pengguna langsung melihat form (tugas utama); di desktop dua kolom sesuai keputusan user. Preview statis tidak punya elemen fokus sehingga urutan DOM tidak membingungkan keyboard. |
| Satu file aset baru `public/css/admin-product-create.css` berprefix `.pcreate-`, dimuat via `@push('styles')` hanya dari view create; **tanpa file JS** | Isolasi scope; halaman lain tidak menerima payload/selector bocor; keputusan user CSS-only; render cepat (satu request CSS, nol JS); tidak ada handler/dialog yang perlu JS. |
| Header hero di dalam `.admin-content`, tanpa `<x-slot name="header">` | Mengikuti PLAN-10/PLAN-13; semua selector dapat diawali `.pcreate-page ...`; menghindari fallback `.admin-pagehead h2` global. |
| Layout mobile-first 1 kolom; `@media (min-width:1024px)` grid `minmax(260px, 340px) minmax(0, 1fr)`; preview `position: sticky; top: 84px; align-self: start` hanya desktop | Form tetap nyaman di mobile; kartu draf tetap terlihat saat menggulir form di desktop; tanpa JS. |
| Kartu pratinjau menampilkan **draf dari `old()`** (bukan data DB) dan badge `Draf`; nama kosong → `Nama produk baru`, kategori belum dipilih → `Kategori belum dipilih`, harga tidak valid/kosong → `Rp —`, berat tidak valid → `—`, deskripsi kosong → `Belum ada deskripsi.`, slug tidak dikarang | Halaman create belum punya data tersimpan; setelah validasi gagal pengguna melihat isian terakhirnya. Tidak menampilkan slug/harga palsu yang bisa menyesatkan. |
| `@php` di awal view menormalkan semua `old()` menjadi string (array → `''`); input/textarea memakai nilai string mentah, preview memakai `trim()`, `ctype_digit()` + `number_format`, dan `Str::limit(..., 140)` | Mencegah bug `old()` array → 500 (pelajaran PLAN-12); input mempertahankan input asli pengguna; preview hanya memformat angka valid; harga tidak valid tidak crash/overflow. |
| Field form dipertahankan `id`/`name`/`old()` existing (`name`, `category_id`, `weight_gram`, `price`, `is_active`, `description`), tambah `maxlength="255"`, `max`/`min`/`step` selaras aturan server, helper `aria-describedby`; tombol `Simpan Produk` dan `Batal` | Kontrak validasi/store lama utuh; atribut HTML membantu UX tanpa logika form baru. |
| Alert error lokal `.pcreate-alert[role="alert"]` dengan judul `Periksa kembali isian berikut:` dan seluruh `$errors->all()`; tetap `@include('admin.partials.flash')` | `admin.partials.errors` memakai Tailwind mati; alert lokal mewarisi pola PLAN-10/PLAN-13 dan pesan error mengikuti locale server (jangan hardcode pesan validasi). |
| Blok bantuan `.pcreate-guide` hanya saat `$categories->isEmpty()` berisi `Belum ada kategori.` + tautan `Tambah Kategori` → `route('admin.categories.create')`; select tetap dirender | Membantu admin keluar dari jalan buntu tanpa mengubah backend; memanfaatkan route kategori existing; tanpa JS. |
| Petunjuk alur setelah simpan tampil dua kali secara ringkas (di aksi form dan hint kartu): varian & gambar ditambahkan di halaman edit setelah produk disimpan | Store memang redirect ke halaman edit; pengguna tahu langkah berikutnya; tidak menambah upload/varian di halaman create (di luar kontrak backend). |
| Motion CSS-only **tepat 7 keyframe** berprefix `pcreate-`: `pcreate-head-in`, `pcreate-stamp-in`, `pcreate-rule-in`, `pcreate-preview-in`, `pcreate-card-in`, `pcreate-sheet-in`, `pcreate-field-in`; hanya `opacity`/`transform`, durasi ≤500 ms, stagger field, `prefers-reduced-motion` blok terakhir & datar | Ringan/deterministik, hanya properti compositor; tanpa loop; menghormati reduced motion; mudah diverifikasi statis. |
| Warna hanya `var(--token)` dari `base.css` + `rgba(27, 27, 27, ...)`; tanpa hex/rgb/hsl lain, `!important`, `overflow-x`, `backdrop-filter`, `infinite`, `@import`, `url(`, `@font-face`, `@media print`, `transition: all`, `animation-iteration-count` | Menjaga palet retro dan mencegah konflik; menang dari fallback `admin.css` lewat spesifisitas; target tes statis. |
| Kartu `pcreate-card` menjadi elemen fokus visual: kertas krem, bar atas gradient token indigo, badge kuning `Draf`, blok harga kuning besar, garis putus-putus ala nota stok, placeholder; panel lain tenang | Mengikuti `frontend-design`: satu elemen berkarakter, sisanya disiplin; tetap sesuai palet dan tipografi retro yang ada. |
| Tanpa perubahan backend/controller/route/query/migration; tanpa menyentuh `form.blade.php` | `create()` sudah mengirim `$categories`; view baru mandiri; aturan proyek: backend & file di luar scope tidak diubah. |

## 5. Kontrak

### 5.1 Endpoint, Request, Response, Error

| Halaman/aksi | Method | URL | Name | Middleware | Payload/CSRF |
|---|---|---|---|---|---|
| Tampil form tambah produk | GET | `/admin/products/create` | `admin.products.create` | `web`, `auth`, `admin` | — |
| Simpan produk | POST | `/admin/products` | `admin.products.store` | `web`, `auth`, `admin` | `@csrf`, `name`, `category_id`, `weight_gram`, `price`, `is_active` (opsional), `description` (opsional) |

- **GET create** → 200, view `admin.products.create`, variabel `$categories` (`Category::orderBy('name')->get()`); guest → redirect login, customer → 403, admin → 200 (existing). Halaman tetap 200 saat `$categories` kosong (tampil blok bantuan).
- **POST store** memakai `ProductRequest` (tidak diubah): `name` required string max 255; `category_id` required integer exists di `categories`; `description` nullable string; `price` required integer 0..999999999999; `weight_gram` required integer 1..65535; `is_active` nullable boolean (checkbox mengirim `"1"` atau tidak dikirim). Payload tidak valid → 302 redirect kembali ke `admin.products.create` + session `$errors` + old input; tidak ada baris `products` dibuat.
- **Sukses** → slug dibuat otomatis dan unik di server (mis. `Kaos Polos` → `kaos-polos`; bentrok → `kaos-polos-1`), `is_active` dari `$request->boolean('is_active')`, `Product::create`, redirect 302 ke `admin.products.edit` + flash `success` `Produk berhasil dibuat. Silakan tambahkan varian dan gambar.`. Form create tidak mengirim slug, tidak punya `_method`, dan tidak mengirim `images`/varian.
- **CSRF invalid** → 419 (existing).

### 5.2 Skema Database (tidak berubah)

| Kolom `products` | Tipe | Aturan |
|---|---|---|
| `id` | bigint unsigned | primary key, auto increment |
| `category_id` | bigint unsigned | wajib dari input, FK `categories.id` on delete restrict |
| `name` | varchar | wajib dari input |
| `slug` | varchar(280) | unique, dibuat server dari `name` (cek `withTrashed`) |
| `description` | text | nullable, dari input |
| `price` | bigint unsigned | wajib, integer Rupiah utuh 0..999999999999 |
| `weight_gram` | smallint unsigned | wajib 1..65535, default DB 250 |
| `is_active` | boolean | dari checkbox, default DB true |
| `deleted_at` | timestamp nullable | soft delete |
| `created_at`, `updated_at` | timestamp | otomatis |

### 5.3 Kontrak Aset

- Hanya satu aset halaman: `@push('styles')` berisi `<link rel="stylesheet" href="{{ asset('css/admin-product-create.css') }}">` di atas `<x-app-layout>`.
- **Tidak ada** `@push('scripts')`, file JS, `@vite`, CDN, `css/admin-products.css`, `css/admin-product-edit.css`, `css/admin-category-create.css`, `css/admin-categories.css`, `css/admin-category-edit.css`, `js/retro.js`, atau aset halaman lain.
- CSS baru hanya memakai selector berawalan `.pcreate-` (setiap selector dalam daftar dipisah koma wajib diawali `.pcreate-`); `@keyframes` hanya 7 nama di §4.

### 5.4 Kontrak Markup, Copy, dan Atribut

Struktur wajib (urutan anak `.pcreate-layout`: `.pcreate-sheet` lalu `.pcreate-preview`):

- Root `.pcreate-page`; header `.pcreate-head`:
  - `.pcreate-kicker`: `Buku Stok Toko`; `<h1 class="pcreate-title">Tambah Produk</h1>`.
  - `.pcreate-meta`: `.pcreate-meta__card` `Kartu Stok Baru`, `.pcreate-meta__sep` `aria-hidden="true"` berisi `&middot;`, `.pcreate-meta__name` `Produk belum tersimpan`.
  - `.pcreate-head__side`: `.pcreate-stamp` `aria-hidden="true"` berisi `Stok Baru`; link `.pcreate-back` ke `route('admin.products.index')` berisi `&larr; Kembali ke Daftar`.
- Setelah header: `@include('admin.partials.flash')`.
- Lalu `@if ($categories->isEmpty())` → `<div class="pcreate-guide" role="status">` berisi `<p class="pcreate-guide__title">Belum ada kategori.</p>`, `<p class="pcreate-guide__text">Buat kategori terlebih dahulu agar produk bisa disimpan.</p>`, dan `<a class="pcreate-btn pcreate-btn--ghost" href="{{ route('admin.categories.create') }}">Tambah Kategori</a>`.
- Lalu `@if ($errors->any())` → `<div class="pcreate-alert" role="alert">`, judul `.pcreate-alert__title` `Periksa kembali isian berikut:`, daftar `.pcreate-alert__list` dari `$errors->all()`.
- **Sheet** `<section class="pcreate-sheet" aria-labelledby="pcreate-form-title">`:
  - `.pcreate-sheet__head`: `.pcreate-sheet__kicker` `Lembar Produk Baru`, `<h2 id="pcreate-form-title" class="pcreate-sheet__title">Data Produk Baru</h2>`, `.pcreate-sheet__stamp` `aria-hidden="true"` berisi `Baru`.
  - `<form method="POST" action="{{ route('admin.products.store') }}" class="pcreate-form">` dengan `@csrf` saja.
  - `.pcreate-grid` berisi 6 field berurutan:
    1. `.pcreate-field.pcreate-field--full`: `<label for="name" class="pcreate-field__label">Nama Produk</label>`; `<input id="name" name="name" type="text" class="pcreate-input" value="{{ $nameValue }}" required maxlength="255" autocomplete="off" aria-describedby="pcreate-name-help">`; `<p id="pcreate-name-help" class="pcreate-field__help">Wajib diisi, maksimal 255 karakter. Slug dibuat otomatis dari nama.</p>`.
    2. `.pcreate-field`: `<label for="category_id" class="pcreate-field__label">Kategori</label>`; `<select id="category_id" name="category_id" class="pcreate-input" required aria-describedby="pcreate-category-help">` dengan `<option value="">-- Pilih Kategori --</option>` dan opsi `@foreach ($categories as $category)`: `<option value="{{ $category->id }}"{{ $categoryValue === (string) $category->id ? ' selected' : '' }}>{{ $category->name }}</option>`; help `id="pcreate-category-help"` teks `Pilih kategori yang tersedia.` (saat kosong tampil blok bantuan di atas).
    3. `.pcreate-field`: `<label for="weight_gram" class="pcreate-field__label">Berat (gram)</label>`; `<input id="weight_gram" name="weight_gram" type="number" min="1" max="65535" step="1" class="pcreate-input" value="{{ $weightValue }}" required aria-describedby="pcreate-weight-help">`; help `Bilangan bulat 1–65535 gram.` (default create 250 dari `old('weight_gram', 250)`).
    4. `.pcreate-field`: `<label for="price" class="pcreate-field__label">Harga (Rupiah utuh)</label>`; `<input id="price" name="price" type="number" min="0" max="999999999999" step="1" class="pcreate-input" value="{{ $priceValue }}" required aria-describedby="pcreate-price-help">`; help `Contoh: 149000 (tanpa titik atau koma).`.
    5. `.pcreate-field.pcreate-field--check`: `<span class="pcreate-field__label">Status</span>`; `<label for="is_active" class="pcreate-check"><input id="is_active" name="is_active" type="checkbox" value="1" class="pcreate-check__input" {{ $isActiveChecked ? 'checked' : '' }}><span class="pcreate-check__text">Aktif (tampil di katalog)</span></label>`. Tanpa hidden input `is_active=0`.
    6. `.pcreate-field.pcreate-field--full`: `<label for="description" class="pcreate-field__label">Deskripsi (opsional)</label>`; `<textarea id="description" name="description" rows="4" class="pcreate-input pcreate-textarea" aria-describedby="pcreate-description-help">{{ $descriptionValue }}</textarea>`; help `Boleh dikosongkan. Deskripsi tampil di halaman produk setelah disimpan.`.
  - `.pcreate-form__actions`: `<p class="pcreate-flow">Setelah disimpan, kamu akan diarahkan ke halaman edit untuk menambahkan varian dan gambar.</p>`; `<div class="pcreate-form__buttons">` berisi `<a class="pcreate-btn pcreate-btn--ghost" href="{{ route('admin.products.index') }}">Batal</a>` dan `<button type="submit" class="pcreate-btn pcreate-btn--primary">Simpan Produk</button>`.
- **Preview** `<aside class="pcreate-preview" aria-labelledby="pcreate-preview-title">`:
  - `.pcreate-preview__kicker` `Pratinjau Kartu`; `<h2 id="pcreate-preview-title" class="pcreate-preview__title">Kartu Stok Baru</h2>`.
  - `<article class="pcreate-card">`: header `.pcreate-card__top` berisi `.pcreate-card__no` `Kartu Baru` dan `.pcreate-card__badge` `Draf`; body `.pcreate-card__body` berisi:
    - label `Nama produk`; nilai `{{ $draftName }}` atau `<span class="pcreate-card__placeholder">Nama produk baru</span>` bila kosong.
    - label `Kategori`; nilai `{{ $selectedCategoryName }}` atau `<span class="pcreate-card__placeholder">Kategori belum dipilih</span>` bila kosong.
    - label `Harga`; nilai besar `.pcreate-card__price` `{{ $draftPrice }}`.
    - baris meta `.pcreate-card__meta`: `Berat` dengan nilai `{{ $draftWeight }}`; `Status` dengan `<span class="pcreate-card__status {{ $isActiveChecked ? 'pcreate-card__status--active' : 'pcreate-card__status--inactive' }}">{{ $isActiveChecked ? 'Aktif' : 'Nonaktif' }}</span>`.
    - label `Slug`; catatan `.pcreate-card__slug-note` `Dibuat otomatis dari nama saat disimpan.`.
    - label `Deskripsi`; nilai `{{ \Illuminate\Support\Str::limit($draftDescription, 140) }}` atau `<span class="pcreate-card__note-empty">Belum ada deskripsi.</span>` bila kosong.
  - `<p class="pcreate-preview__hint">Varian dan gambar ditambahkan setelah produk disimpan.</p>`.
- **Tidak boleh ada**: `<x-slot name="header">`, `@include('admin.partials.errors')`, `@include('admin.products.form')`, kelas Tailwind (`grid-cols-1`, `rounded-md`, `shadow-sm`, `bg-red-50`, dst.), `_method`, `admin.products.update`, `admin.products.destroy`, teks `Hapus`, `<dialog`, `onsubmit`, `confirm(`, JS, `name="slug"`, input file/varian.
- State awal (tanpa old input): `name` kosong, `category_id` tidak ada yang terpilih, `weight_gram` = `250`, `price` kosong, `is_active` checked, `description` kosong; preview menampilkan semua placeholder (`Nama produk baru`, `Kategori belum dipilih`, `Rp —`, `—` atau weight draft sesuai default? **Catatan**: pada GET bersih `$weightValue` = `250` sehingga draft berat menampilkan `250 g`; placeholder `—` hanya untuk nilai tidak valid/kosong), status `Aktif`, `Belum ada deskripsi.`.

**Potongan kritis yang wajib disalin polanya**

```blade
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
    {{-- .pcreate-page ... --}}
</x-app-layout>
```

```blade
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
        {{-- field weight_gram, price, status (checkbox), description ... --}}
    </div>

    <div class="pcreate-form__actions">
        <p class="pcreate-flow">Setelah disimpan, kamu akan diarahkan ke halaman edit untuk menambahkan varian dan gambar.</p>
        <div class="pcreate-form__buttons">
            <a class="pcreate-btn pcreate-btn--ghost" href="{{ route('admin.products.index') }}">Batal</a>
            <button type="submit" class="pcreate-btn pcreate-btn--primary">Simpan Produk</button>
        </div>
    </div>
</form>
```

### 5.5 Kontrak CSS dan Motion

- Mobile-first: `.pcreate-page .pcreate-layout` 1 kolom; `.pcreate-page .pcreate-sheet` `grid-area: sheet`; `.pcreate-page .pcreate-preview` `grid-area: preview`.
- Di `@media (min-width: 1024px)`: `.pcreate-page .pcreate-layout` memakai persis `grid-template-columns: minmax(260px, 340px) minmax(0, 1fr);` dan `grid-template-areas: "preview sheet";`; `.pcreate-page .pcreate-preview` `position: sticky; top: 84px; align-self: start;`.
- Grid form desktop: 2 kolom untuk `category_id`/`weight_gram` dan `price`/`status`; `name` dan `description` full width; mobile 1 kolom.
- Override fallback `admin.css` dengan selector ≥2 class, termasuk `.pcreate-page .pcreate-btn[type="submit"]`; input/select/textarea `max-width: none; background: var(--color-paper);`; tombol/link/input `min-height: 44px` (submit minimal 48px); checkbox tetap terlihat dan area label `.pcreate-check` minimal 44 px; `overflow-wrap: anywhere; min-width: 0;` pada elemen rawan; tanpa `!important`.
- Visual: kertas krem (`--color-paper-light`), border tinta 2px, aksen oranye/merah/kuning/indigo dari token, bayangan offset `rgba(27, 27, 27, ...)`; kartu memakai bar atas gradient token indigo (`--color-indigo-900` → `--color-indigo-700`), badge kuning `Draf`, blok harga kuning besar (`--color-accent-yellow`), garis putus-putus ala nota stok; tanpa gambar/ikon/font baru.
- Keyframe tepat 7: `pcreate-head-in`, `pcreate-stamp-in`, `pcreate-rule-in`, `pcreate-preview-in`, `pcreate-card-in`, `pcreate-sheet-in`, `pcreate-field-in`. Semua isi frame hanya `opacity` dan/atau `transform`; nama frame hanya `from`/`to`/`0%`/`100%`; semua durasi `ms` ≤500.
- Pemakaian animasi: `.pcreate-head` → `pcreate-head-in`; `.pcreate-stamp` → `pcreate-stamp-in` (delay ≤100ms); `.pcreate-sheet::before` dan `.pcreate-preview::before` → `pcreate-rule-in`; `.pcreate-preview` → `pcreate-preview-in`; `.pcreate-card` → `pcreate-card-in`; `.pcreate-sheet` → `pcreate-sheet-in`; tiap `.pcreate-field` → `pcreate-field-in` dengan stagger via `:nth-child(1..6)` delay bertahap (mis. 0–150ms). Total durasi + delay tiap elemen ≤600ms. Hover tombol/back/input hanya transisi eksplisit (`--dur-fast`), tanpa `transition: all`. Tidak ada loop/`infinite`.
- `@media (max-width: 520px)` dan `@media (max-width: 480px)` untuk penyesuaian heading/aksi/form/kartu; jangan memakai `overflow-x`.
- `:focus-visible` eksplisit di scope: outline `3px solid var(--color-accent-orange)` offset `2px` (jangan `outline: none` tanpa pengganti).
- Blok `@media (prefers-reduced-motion: reduce)` **paling akhir dan datar** (hanya rule biasa di dalamnya): minimal satu rule dengan selector yang memuat `.pcreate-page .pcreate-sheet` berisi `animation: none;` DAN `transition: none;`; matikan juga animasi/transisi elemen beranimasi lain dan `transform: none` untuk hover/active yang memakai transform.
- Dilarang di CSS: `!important`, `overflow-x`, `backdrop-filter`, `infinite`, `@import`, `url(`, `@font-face`, `@media print`, `transition: all`, `animation-iteration-count`, hex `#...`, `rgb(`/`hsl(` selain `rgba(27, 27, 27, ...)`.

### 5.6 Kontrak Tes (`tests/Feature/Admin/AdminProductCreatePageFrontendTest.php`)

Pakai `RefreshDatabase`, helper `admin()` (`User::factory()->create(['role' => UserRole::ADMIN])`), factory `Category`/`Product`. Ikuti pola `AdminCategoryCreatePageFrontendTest.php` (parsing CSS dan gaya assert). **Tujuh method**:

1. `test_create_page_loads_only_product_create_assets` — admin GET `admin.products.create` → 200, lihat `css/admin-product-create.css`, `Buku Stok Toko`, `Tambah Produk`, `Kartu Stok Baru`, `Simpan Produk`; tidak lihat `css/admin-product-edit.css`, `css/admin-products.css`, `css/admin-category-create.css`, `css/admin-categories.css`, `css/admin-category-edit.css`, `css/storefront.css`, `js/admin-product-edit.js`, `js/admin-products.js`, `js/admin-categories.js`, `js/retro.js`, `@vite`, `cdn.jsdelivr`, `cdnjs`, `unpkg`. Halaman index, dashboard, dan edit (dengan `Product::factory()->create()`) tidak memuat `css/admin-product-create.css`.
2. `test_product_create_css_exists_and_follows_contract` — salin struktur method `test_category_create_css_exists_and_follows_contract` di `AdminCategoryCreatePageFrontendTest.php`, ganti prefix `.pcreate-` dan nama keyframe. File ada; buang komentar; tepat 7 `@keyframes` dengan nama `['pcreate-card-in','pcreate-field-in','pcreate-head-in','pcreate-preview-in','pcreate-rule-in','pcreate-sheet-in','pcreate-stamp-in']`; setiap frame hanya `opacity`/`transform` dan selector frame `from|to|0%|100%`; semua nilai `ms` ≤500; assert string `min-width: 1024px`, `max-width: 520px`, `max-width: 480px`, `grid-template-columns: minmax(260px, 340px) minmax(0, 1fr)`, `grid-template-areas: "preview sheet"`, `position: sticky`, `top: 84px`, `overflow-wrap: anywhere`, `min-height: 44px`, `.pcreate-preview::before`, `.pcreate-sheet::before`; larangan §5.5; tanpa hex; semua `rgba()` berawalan `rgba(27, 27, 27,`; setelah menghapus rgba tinta tidak ada `rgb/rgba/hsl`; semua selector diawali `.pcreate-` (checkedSelectors > 30); tidak ada prefix `.indeks-`, `.kedit-`, `.knew-`, `.pform-`, `.stock-`, `.cat-strip`; `prefers-reduced-motion` terakhir & datar; rule yang mematikan `animation: none;` + `transition: none;` memuat `.pcreate-page .pcreate-sheet`.
3. `test_create_page_renders_stock_card_and_form_contract` — buat 1 kategori; GET create → 200; assert copy §5.4 (header, sheet, preview, labels, help, tombol) termasuk `Nama produk baru`, `Kategori belum dipilih`, `Rp —`, `Belum ada deskripsi.`, `Varian dan gambar ditambahkan setelah produk disimpan.`, `Setelah disimpan, kamu akan diarahkan ke halaman edit untuk menambahkan varian dan gambar.`; assert `action="'.route('admin.products.store').'"`, `method="POST"`, `name="_token"`, `name`/`id` semua field, `value="250"` pada weight, `checked` pada is_active, `required`, `maxlength="255"`, `min="1"`, `max="65535"`, `min="0"`, `max="999999999999"`, `step="1"`, `aria-describedby` tiap helper, `aria-labelledby="pcreate-preview-title"`, `aria-labelledby="pcreate-form-title"`, href index, opsi `<option value="{id}"` + nama kategori, `-- Pilih Kategori --`; assert tidak ada `name="_method"`, `admin.products.destroy`, `Hapus`, `<dialog`, `onsubmit`, `confirm(`, `Periksa kembali input Anda:`, `bg-red-50`, `grid-cols-1`, `admin-pagehead`; `assertDatabaseCount('products', 0)`.
4. `test_create_page_shows_validation_errors_and_old_input` — kategori ada; POST dari create dengan `name => 'Kaos Draft'`, `category_id => $category->id`, `price => '-1'`, `weight_gram => '0'`, `description => 'Draf produk.'`, tanpa `is_active` → redirect create + `assertSessionHasErrors(['price', 'weight_gram'])`; GET create → 200, `class="pcreate-alert"`, `role="alert"`, `Periksa kembali isian berikut:`, `value="Kaos Draft"`, `value="-1"`, `value="0"`, `>Draf produk.</textarea>`, selected option kategori, preview `Kaos Draft` + `Draf produk.` + `Rp —` + status `Nonaktif`, dan checkbox tidak checked (`assertDontSee('checked', false)`), bukan `Periksa kembali input Anda:`; DB `products` = 0. Lalu POST `[]` dari create → error `['name','category_id','price','weight_gram']`; GET create → 200, alert tampil, preview placeholder, DB 0. Jangan assert teks pesan validasi spesifik.
5. `test_create_page_handles_array_old_input_without_server_error` — POST dari create dengan semua field array (`name`, `category_id`, `weight_gram`, `price`, `description`, `is_active` masing-masing `['tidak valid']`) → redirect create + `assertSessionHasErrors(['name','category_id','weight_gram','price','description','is_active'])`; GET create → 200 (bukan 500), `class="pcreate-alert"`, `Periksa kembali isian berikut:`, `value=""` (name/price/weight kosong), `aria-describedby="pcreate-description-help"></textarea>`, preview `Nama produk baru`, `Kategori belum dipilih`, `Rp —`, `Belum ada deskripsi.`, tanpa raw `Array`; DB 0.
6. `test_create_page_renders_draft_preview_from_old_input` — kategori `Kaos Polos`; (a) POST dari create: name `Kaos Draft`, category, weight `300`, price `'149.000'`, description `'Kaos katun combed.'`, tanpa is_active → error `price`; GET create → preview `Kaos Draft`, `Kaos Polos`, `Rp —`, `300 g`, `Nonaktif`, `Kaos katun combed.`; input `value="149.000"` tetap mentah; option kategori terpilih; (b) POST dari create: name `Kaos Polos Hitam`, category, price `149000`, weight `'x'`, description `'   '` → error `weight_gram`; GET create → preview `Rp 149.000`, `Belum ada deskripsi.`, name & kategori tampil, input `value="149000"`; (c) POST dari create: name `''`, category, price `149000`, weight `250`, description `$longDescription = str_repeat('Catatan panjang ', 12).'AKHIR'` → error `name`; GET create → preview memuat `e(Str::limit($longDescription, 140))` (assert tidak sama dengan teks penuh) dan textarea memuat `e($longDescription)` penuh; DB tetap 0.
7. `test_create_page_shows_empty_category_guidance_and_escapes_values` — (a) tanpa kategori, GET create → 200, `Belum ada kategori.`, `Buat kategori terlebih dahulu agar produk bisa disimpan.`, `Tambah Kategori`, `href="'.route('admin.categories.create').'"`, select tetap ada; (b) buat kategori, GET create → tidak lihat `Belum ada kategori.` dan tidak lihat link create kategori; (c) POST dari create dengan name `'<script>alert(1)</script> & "X"'`, category valid, price `'abc'`, weight `250`, description `'<b>tebal</b> <script>alert(2)</script>'` → error `price`; GET create → 200, tidak ada raw `<script>alert(1)</script>`, `<b>tebal</b>`, `<script>alert(2)</script>`; ada `&lt;script&gt;alert(1)&lt;/script&gt;`, `&quot;X&quot;`, `&lt;b&gt;tebal&lt;/b&gt;`; DB 0.

**Catatan tes**: gunakan `$this->from(route('admin.products.create'))->post(route('admin.products.store'), ...)` agar redirect kembali ke create; jangan memakai Faker/acak untuk teks yang di-assert; `assertSee(..., false)` untuk potongan HTML; `checked`/`selected` cukup diverifikasi sesuai skenario; jangan mengubah tes existing; bila assert copy gagal karena markup berbeda, sesuaikan view bukan melemahkan kontrak.

## 6. Daftar Task

### T1 — Preflight
- **Prasyarat**: tidak ada.
- **File**: tidak ada perubahan.
- **Langkah**: baca `AGENTS.md`, `CHECKPOINT.md`, dokumen ini, `resources/views/admin/products/create.blade.php`, `form.blade.php`, `edit.blade.php`, `index.blade.php`, `public/css/admin-product-edit.css`, `admin-category-create.css`, `admin.css` bagian fallback, `ProductController`, `ProductRequest`, `Product`, migration products, `tests/Feature/Admin/AdminProductTest.php`, `AdminProductEditPageFrontendTest.php`, `AdminCategoryCreatePageFrontendTest.php`. Konfirmasi route create/store, baseline tes, dan prefix `.pcreate-` bebas. Jangan reset/stash working tree yang sudah kotor dari PLAN-01–PLAN-13.
- **Kriteria selesai**: baseline `php artisan test` = `Tests: 217 passed`; `Test-Path public\css\admin-product-create.css` = False; `Test-Path tests\Feature\Admin\AdminProductCreatePageFrontendTest.php` = False; `Select-String -Path public\css\*,resources\views\admin\**\*.blade.php -Pattern 'pcreate-|admin-product-create'` tidak menemukan apa pun. Jika berbeda, berhenti dan laporkan.
- **Verifikasi**: `php artisan test` → `217 passed`; `Test-Path ...` → `False`; `git status --short` → perubahan lama tetap ada, jangan commit.
- **Risiko**: rendah.

### T2 — Tulis CSS `public/css/admin-product-create.css` [BARU]
- **Prasyarat**: T1.
- **File**: `public/css/admin-product-create.css` [BARU].
- **Langkah**: tulis CSS sesuai §4 dan §5.5 dengan urutan: komentar header → root/layout → header/stamp/back → guide/alert → preview/card → sheet/form/field/check/actions/button → 7 keyframe → `@media (min-width: 1024px)` → `@media (max-width: 520px)` / `480px` → blok `prefers-reduced-motion` paling akhir. Semua selector diawali `.pcreate-`; warna hanya token `var(--...)` dan `rgba(27, 27, 27, ...)`; tidak ada hex, rgb/hsl lain, `!important`, `overflow-x`, `backdrop-filter`, `infinite`, `@import`, `url(`, `@font-face`, `@media print`, `transition: all`, `animation-iteration-count`.
- **Edge case**: fallback `admin.css` memberi `max-width: 460px` + background putih pada input/select/textarea → override dengan `max-width: none` dan background token; `p` fallback `max-width: 72ch` → atur `.pcreate-page .pcreate-...`; tombol submit kena `button[type="submit"]` global → pakai `.pcreate-page .pcreate-btn[type="submit"]`; checkbox jangan `display:none` (tetap native, area label minimal 44px); pseudo-element `.pcreate-preview::before`/`.pcreate-sheet::before` harus berada di dalam border dan tidak menyebabkan overflow horizontal; jangan menaruh animasi pada tombol/back yang punya transform hover; letakkan 7 keyframe sebelum media queries; semua literal `ms` ≤500.
- **Kriteria selesai**: file ada; 7 keyframe sesuai nama dan batas properti/durasi; layout/breakpoint/selector/reduced-motion sesuai §5.5; tidak ada file lain tersentuh.
- **Verifikasi**:
  - `(Select-String -Path public\css\admin-product-create.css -Pattern '@keyframes' -AllMatches).Matches.Count` → `7`.
  - `Select-String -Path public\css\admin-product-create.css -Pattern '!important|overflow-x|backdrop-filter|infinite|@import|url\(|@font-face|@media print|transition:\s*all|animation-iteration-count'` → tidak ada output.
  - `Select-String -Path public\css\admin-product-create.css -Pattern '#[0-9a-fA-F]{3,8}|rgba\((?!27, 27, 27,)|(?<!a)rgb\(|hsl\('` → tidak ada output.
  - `Select-String -Path public\css\admin-product-create.css -Pattern '\.(indeks|kedit|knew|pform|stock)-'` → tidak ada output.
  - `git diff --check` → exit 0, tanpa error whitespace (warning line-ending LF/CRLF bukan error).
- **Risiko**: sedang.

### T3 — Tulis ulang `resources/views/admin/products/create.blade.php`
- **Prasyarat**: T2.
- **File**: `resources/views/admin/products/create.blade.php` (rewrite total, tracked bersih).
- **Langkah**: susun view persis §5.4: `@push('styles')` → `<x-app-layout>` tanpa slot header → blok `@php` normalisasi `old()` + nilai draf → `.pcreate-page` dengan header, flash, blok bantuan kategori kosong, alert lokal, `.pcreate-layout` berisi `.pcreate-sheet` lebih dulu lalu `.pcreate-preview`. Form `POST` ke `route('admin.products.store')` dengan `@csrf` saja; field `name`/`category_id`/`weight_gram`/`price`/`is_active`/`description` memakai nilai string ternormalisasi; tombol `Simpan Produk` + `Batal`; petunjuk alur. Jangan menambahkan JS, dialog, tombol hapus, `@method`, `@include('admin.products.form')`, atau aset lain.
- **Edge case**: `old()` array untuk semua field → nilai string `''` (weight juga `''`, bukan `'250'`, bila array/null dari old input) dan tidak pernah dikirim ke `e()`/`number_format`/`Str::limit`; `$isActiveChecked` memakai logika identik partial; `$categories` kosong → loop aman, blok bantuan tampil, select tetap ada; nama/deskripsi berisi `<`, `>`, `&`, kutip → escaping otomatis `{{ }}`; harga `'149.000'`/`'abc'`/kosong → preview `Rp —` tetapi input tetap raw; berat kosong/`'x'` → preview `—`; angka sangat panjang → `number_format((int))` aman; whitespace-only nama/deskripsi → placeholder; hash `pcreate-form-title`/`pcreate-preview-title` cocok dengan `aria-labelledby`; `id` helper cocok dengan `aria-describedby`; teks `Tambah Produk` tetap ada.
- **Kriteria selesai**: `GET create` 200 (dengan/tanpa kategori); form contract sesuai §5.4; tidak ada `admin.partials.errors`, `admin.products.form`, `x-slot header`, kelas Tailwind, `Hapus`, `dialog`, `onsubmit`; `AdminProductTest` tetap hijau.
- **Verifikasi**: `php artisan test --filter=AdminProductTest` → `Tests: 9 passed`; `php artisan view:cache` lalu `php artisan view:clear` → sukses; `git diff --check` → exit 0.
- **Risiko**: sedang.

### T4 — Tulis tes isolasi aset, kontrak CSS, dan markup [BARU]
- **Prasyarat**: T2, T3.
- **File**: `tests/Feature/Admin/AdminProductCreatePageFrontendTest.php` [BARU].
- **Langkah**: buat kelas `AdminProductCreatePageFrontendTest` dengan helper `admin()` seperti `AdminCategoryCreatePageFrontendTest`; tambahkan 3 method pertama §5.6 (aset, CSS contract, markup form). Salin pola parsing CSS dari method CSS `AdminCategoryCreatePageFrontendTest.php:63-223` dan ganti prefix/nama keyframe/assert sesuai §5.6 butir 2.
- **Kriteria selesai**: 3 method T4 hijau; `AdminProductTest` tetap 9 passed; tidak mengubah tes existing.
- **Verifikasi**: `php artisan test --filter=AdminProductCreatePageFrontendTest` → `Tests: 3 passed`; `php artisan test --filter=AdminProductTest` → `Tests: 9 passed`; `git diff --check`.
- **Risiko**: sedang.

### T5 — Tulis tes validasi, old input, dan array old input
- **Prasyarat**: T4.
- **File**: `tests/Feature/Admin/AdminProductCreatePageFrontendTest.php` (edit file yang sama).
- **Langkah**: tambah method 4 dan 5 §5.6. Pastikan memakai kategori factory untuk skenario validasi; gunakan `from(route('admin.products.create'))`; assert `assertSessionHasErrors([...])`, isi alert, nilai `old()`, status preview, checkbox unchecked (method 4), dan tidak ada 500 untuk array old input (method 5).
- **Edge case**: `assertDontSee('checked', false)` aman karena hanya ada satu checkbox di halaman; teks `Periksa kembali isian berikut:` peka huruf; jangan assert pesan validasi spesifik; `weight_gram => '0'` string harus tampil `value="0"`; POST `[]` mengisi old input kosong dan default berat `250` tetap muncul; array `is_active` tidak boleh menyebabkan error PHP.
- **Kriteria selesai**: total file 5 method hijau; `AdminProductTest` tetap hijau.
- **Verifikasi**: `php artisan test --filter=AdminProductCreatePageFrontendTest` → `Tests: 5 passed`; `php artisan test --filter=AdminProductTest` → `Tests: 9 passed`; `git diff --check`.
- **Risiko**: sedang.

### T6 — Tulis tes pratinjau draf, kategori kosong, dan escaping
- **Prasyarat**: T5.
- **File**: `tests/Feature/Admin/AdminProductCreatePageFrontendTest.php` (edit file yang sama).
- **Langkah**: tambah method 6 dan 7 §5.6. Untuk method 6 gunakan 3 skenario (a/b/c) dengan `Str::limit`/`e()` seperti `AdminCategoryCreatePageFrontendTest`; untuk method 7 uji urutan: kategori kosong → buat kategori → XSS escaping. Jangan menambah data produk pada skenario gagal.
- **Edge case**: `Str::limit($longDescription, 140)` harus berbeda dari teks penuh (pastikan panjang cukup); `e()`/`assertSee(..., false)` untuk teks ter-escape; teks `Rp —` dan `—` memakai em dash (UTF-8); jangan assert `selected`/`checked` di luar skenario yang relevan; link `admin.categories.create` tidak muncul di navigasi halaman create saat kategori ada.
- **Kriteria selesai**: total file 7 method hijau; `AdminProductTest` tetap hijau.
- **Verifikasi**: `php artisan test --filter=AdminProductCreatePageFrontendTest` → `Tests: 7 passed`; `php artisan test --filter=AdminProductTest` → `Tests: 9 passed`; `git diff --check`.
- **Risiko**: sedang.

### T7 — Pengujian penuh, pemeriksaan scope, dan laporan
- **Prasyarat**: T1–T6.
- **File**: tidak ada file baru; hanya verifikasi.
- **Langkah**: jalankan seluruh suite; cek whitespace; tinjau `git status --short`/`git diff --stat` memastikan hanya target baru/ubahan yang bertambah di luar pekerjaan lama: `resources/views/admin/products/create.blade.php` (modified), `public/css/admin-product-create.css` (baru), `tests/Feature/Admin/AdminProductCreatePageFrontendTest.php` (baru), dan dokumen rencana ini. Jangan commit, jangan reset/stash perubahan lama. Pastikan CSS baru tidak mengandung `rgba` non-tinta, `form.blade.php` tidak berubah, tidak ada file JS/aset halaman lain bertambah.
- **Kriteria selesai**: `php artisan test` → `Tests: 224 passed`, 0 failed; `php artisan test --filter=AdminProductCreatePageFrontendTest` → `7 passed`; `git diff --check` exit 0; tidak ada perubahan di luar scope.
- **Verifikasi**:
  - `php artisan test` → `224 passed`.
  - `git diff --check` → exit 0.
  - `git status --short` → hanya target di atas yang berubah/baru selain pekerjaan PLAN-01–PLAN-13 yang sudah ada.
- **Risiko**: rendah.

## 7. Pengujian Akhir

**Normal (harus hijau)**
- `php artisan test` → `224 passed` (217 existing + 7 baru).
- `php artisan test --filter=AdminProductCreatePageFrontendTest` → `7 passed`.
- `php artisan test --filter=AdminProductTest` → `9 passed`.
- `git diff --check` → exit 0.
- Manual lokal (opsional, server + browser): login admin → `/admin/products/create`; cek lebar 320/375/768/1024/1440 px tanpa scroll horizontal; <1024 px form di atas kartu pratinjau; ≥1024 px kartu kiri dan form kanan (kartu sticky saat scroll); animasi masuk halus; OS reduced motion → tanpa animasi/transform; isi field valid lalu submit → redirect halaman edit + flash `Produk berhasil dibuat. Silakan tambahkan varian dan gambar.`; slug terbentuk dari nama; tombol `Batal` kembali ke daftar; tanpa kategori → blok bantuan + tautan `Tambah Kategori` berfungsi.

**Gagal (harus tertolak/tertangani)**
- Field kosong/tidak valid: `name` kosong, `category_id` kosong/tidak ada, `price` `-1`/`'149.000'`/`'abc'`, `weight_gram` `0`/`'x'`/`70000` → 302 kembali ke create + `$errors` + old input; `.pcreate-alert` tampil; tidak ada produk dibuat.
- `price` > 999999999999 atau `weight_gram` > 65535 → error validasi; DB tidak berubah.
- Guest → redirect login; customer → 403; admin → 200 (existing).
- Nama/deskripsi berisi `<script>`/`<b>`/`&`/kutip → ter-escape di preview dan field; tidak ada XSS; tidak ada 500.
- `old()` semua field berupa array → error validasi, GET create 200 (bukan 500), field dinormalisasi, preview placeholder; tidak ada produk dibuat.
- Submit tanpa CSRF → 419 (existing).

**Batas/edge**
- Kategori kosong → halaman tetap 200, blok bantuan + tautan `admin.categories.create`; tidak crash.
- `description` null/kosong/spasi → preview `Belum ada deskripsi.`; textarea mempertahankan nilai string mentah.
- Deskripsi >140 karakter → preview terpotong `Str::limit(..., 140)`, textarea menyimpan teks penuh.
- Harga/berat berupa angka sangat panjang atau non-digit → preview `Rp —`/`—`, input tetap raw, tidak overflow horizontal; `number_format` aman.
- Nama 255 karakter / kategori panjang / harga besar → wrap di header/kartu/form, tanpa overflow horizontal 320 px.
- `old('is_active')` array/non-null → tidak error; checkbox mengikuti logika `!== null`; setelah validasi gagal tanpa `is_active` → unchecked.
- `old('weight_gram')` array/null → field kosong (bukan `'250'`), preview `—`; GET bersih → `250`.
- JS dimatikan → halaman, pratinjau, blok bantuan, dan form tetap berfungsi penuh (tidak ada JS yang dibutuhkan).
- `prefers-reduced-motion: reduce` → semua animasi/transisi mati; hover/active transform netral.
- Produk/kategori existing tidak memengaruhi halaman create; slug tetap dihitung server saat store.

## 8. Risiko dan Cara Rollback

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Aset create bocor ke halaman lain | Payload CSS/selector bocor | CSS hanya di-`@push('styles')` dari view create; tes isolasi aset memeriksa index/edit/dashboard |
| CSS kalah dari fallback `admin.css` | Input/heading/tombol tidak konsisten | Selector `.pcreate-page .pcreate-...` (≥2 class), `.pcreate-page .pcreate-btn[type="submit"]`, tanpa `!important` |
| Keyframe ≠7 / properti atau durasi >500 ms | Kontrak motion/performa gagal | Tulis persis §5.5; method CSS memvalidasi nama, properti, frame, durasi |
| `old()` array → 500 | Halaman create error setelah validasi gagal | Normalisasi `@php` dengan `is_string`/`is_int`; input/preview memakai string ternormalisasi; method 5 meregresikannya |
| XSS di preview/field | Celah keamanan | Semua output `{{ }}`; `Str::limit` sebelum escaping; tanpa `{!! !!}`; test escaping |
| Overflow horizontal di 320 px | Layout rusak | Mobile-first 1 kolom, `min-width: 0`, `overflow-wrap: anywhere`, `clamp`; uji manual |
| Form create berubah kontrak/backend | Store/tes existing gagal | Pertahankan action `admin.products.store`, POST, `@csrf`, `id`/`name` semua field, default berat 250, logika checkbox, teks `Tambah Produk`; jalankan `AdminProductTest` |
| Kembali memakai error partial Tailwind/header slot/partial form | Tampilan/heading/field rusak | Alert lokal `.pcreate-alert`; tanpa `<x-slot name="header">`; tanpa `@include('admin.products.form')`; tes markup |
| File di luar scope berubah (mis. `form.blade.php`) | Regresi halaman lain/tugas lain | Hanya rewrite create + 2 file baru + dokumen; cek `git status`; jangan commit |
| `$categories` kosong saat runtime | Select kosong / buntu | Blok bantuan `.pcreate-guide` + tautan buat kategori; tes method 7 |

**Rollback**
1. Pulihkan view create dari versi tracked bersih: `git restore -- resources/views/admin/products/create.blade.php`. Jangan reset/stash seluruh working tree karena perubahan PLAN-01–PLAN-13 dan file untracked lain belum di-commit.
2. Hapus tepat file baru: `public/css/admin-product-create.css` dan `tests/Feature/Admin/AdminProductCreatePageFrontendTest.php` (dan dokumen rencana ini bila perlu). Jangan memakai `git clean -fd`.
3. Jalankan `php artisan test` → kembali `217 passed`; pastikan `git status --short` tidak menyisakan file target.
4. Tidak ada rollback DB/migration karena tidak ada perubahan skema/data/route/controller.

## 9. Asumsi dan Pertanyaan yang Masih Terbuka

**Asumsi**
- `ProductController::create()`, `store()`, `ProductRequest`, route resource, model, migration, factory, dan view lain tidak berubah selama eksekusi.
- Token CSS yang disebut benar-benar ada di `public/css/base.css` dengan nilai aktual (termasuk `--color-paper-light` `#F6F0DF`); `--font-display`, `--font-body`, `--font-slab`, `--font-ui`, `--ease-out`, `--dur-fast`, `--dur-mid` tersedia.
- Prefix `.pcreate-` dan nama file `admin-product-create.css`/`AdminProductCreatePageFrontendTest.php` bebas konflik (dicek saat perencanaan; verifikasi ulang di T1).
- View create tidak membutuhkan data model/query baru; `$categories` sudah dikirim controller; semua data pratinjau berasal dari `old()` dan `$errors` framework.
- Browser target mendukung CSS custom properties, grid, sticky, clamp, keyframes; tanpa JS seluruh alur tetap bekerja.
- Baseline tes = 217 passed (diverifikasi 2026-12-27); target = 224 passed (7 tes baru).
- Copy UI berbahasa Indonesia; pesan validasi default server bisa berbahasa Inggris dan ditampilkan apa adanya dari `$errors->all()` (jangan di-hardcode kecuali pesan kustom `ProductRequest`).
- Konsep "Kartu Stok Baru", urutan mobile form-dulu, CSS-only, petunjuk alur + empty state kategori, dan motion terukur sudah dipilih user; tidak perlu pertanyaan pembuka tambahan.
- `admin/products/form.blade.php` sengaja dibiarkan tidak berubah meski tidak lagi dipakai create; mungkin masih dirujuk dokumentasi/rencana lama.

**Pertanyaan terbuka**: tidak ada yang memblokir. Bila saat eksekusi ditemukan nama token/route/kelas/aset berbeda dari asumsi, ikuti kode aktual dengan tetap mempertahankan perilaku, teks wajib, dan kontrak §5; jangan menambah package, JS, endpoint, migrasi, atau fitur di luar cakupan tanpa konfirmasi user.

**Usulan tambahan (di luar cakupan, jangan dikerjakan tanpa persetujuan)**
- Pratinjau harga/nama/kategori real-time dengan JS progressive enhancement dan penghitung karakter.
- Menghapus atau mengekstrak `admin/products/form.blade.php` yang tidak terpakai setelah create ditulis ulang.
- Menampilkan pratinjau slug otomatis (butuh JS atau perhitungan server tambahan).
- File terjemahan `lang/id` untuk pesan validasi berbahasa Indonesia.
- Unggah gambar/varian langsung dari halaman create (di luar kontrak `store` saat ini).
