# PLAN-13 — Redesign Halaman Tambah Kategori Admin (Retro "Kartu Indeks Baru")

> Dokumen eksekusi untuk junior programmer / model AI kecil.
> Kerjakan task berurutan. Jangan improvisasi di luar dokumen.
> Dokumen ini hanya rencana; jangan mengubah kode sebelum task dikerjakan terpisah.

## 1. Tujuan dan Hasil Akhir

Halaman `GET /admin/categories/create` menjadi **"Kartu Indeks Baru"** dalam identitas **Buku Indeks Toko**: header bergaya lembar indeks, panel kiri berisi kartu draf kosong/old input setelah validasi gagal, dan panel kanan berisi lembar form **"Data Kategori Baru"** pada desktop ≥1024 px; di bawah 1024 px form tampil lebih dulu lalu kartu pratinjau.

Halaman responsif 320–1440 px, memakai motion CSS-only yang halus dan terukur (7 keyframe masuk bertahap, hover/focus eksplisit, menghormati `prefers-reduced-motion`), serta ringan: satu file CSS statis tanpa JS, gambar, font tambahan, package baru, build tool, query tambahan, atau loop animasi.

Seluruh perilaku lama tetap sama: `POST` ke `admin.categories.store`, `@csrf`, prefill `old()`, validasi `CategoryRequest`, slug unik dibuat server, redirect ke indeks dengan flash sukses, serta akses `auth` + `admin`. Tidak ada tombol/dialog hapus di halaman ini; backend, route, database, dan halaman lain tidak berubah.

## 2. Cakupan dan Non-Cakupan

**Termasuk**
- Tulis ulang `resources/views/admin/categories/create.blade.php`.
- `public/css/admin-category-create.css` [BARU].
- `tests/Feature/Admin/AdminCategoryCreatePageFrontendTest.php` [BARU] (6 tes).
- Dokumen `plans/PLAN-13-ADMIN-CATEGORY-CREATE-PAGE-RETRO.md` [BARU] (dokumen ini).

**TIDAK termasuk**
- Menu/halaman lain: `/admin`, `/admin/categories` (index), `/admin/categories/{category}/edit`, `/admin/products*`, halaman customer, auth, keranjang, checkout, order, invoice/address.
- Mengubah `resources/views/layouts/app.blade.php`, `layouts/navigation.blade.php`, `admin/partials/*`, `admin/categories/index.blade.php`, `edit.blade.php`, `_pagination.blade.php`, atau view lain.
- Mengubah `public/css/base.css`, `admin.css`, `admin-categories.css`, `admin-category-edit.css`, `admin-products.css`, `admin-product-edit.css`, `storefront.css`, atau `public/js/*`.
- Backend: `routes/web.php`, middleware, `Admin/CategoryController`, `CategoryRequest`, model `Category`/`Product`, migration, factory, seeder, cache `Category::cached()`/`forgetCached()`.
- File JS baru, package baru (composer/npm), build tool, `@vite`, Alpine, AJAX/fetch/XHR, pratinjau slug live, penghitung karakter JS, WYSIWYG, endpoint/migration/fitur baru.
- Mengubah tes existing, `AGENTS.md`, `CHECKPOINT.md`, atau melakukan commit.

**Keputusan user yang sudah dikunci**
1. Konsep **"Kartu Indeks Baru"**: desktop ≥1024 px dua kolom — kartu draf/nilai `old()` di kiri, lembar form di kanan.
2. Di bawah 1024 px satu kolom; form tampil lebih dulu, kartu pratinjau menyusul.
3. **CSS-only**: tanpa JS, tanpa pratinjau slug/nama real-time; pratinjau memakai nilai `old()` dari Blade setelah validasi gagal.
4. Tanpa tombol/dialog hapus di halaman create; hapus tetap hanya di halaman daftar kategori.

## 3. Kondisi Kode Saat Ini

- **Route** `routes/web.php:53-61`: grup prefix `admin`, name `admin.`, middleware `['auth', 'admin']`. `Route::resource('categories', CategoryController::class)->except(['show'])` menghasilkan `GET /admin/categories/create` → `admin.categories.create` dan `POST /admin/categories` → `admin.categories.store`.
- **Controller** `app/Http/Controllers/Admin/CategoryController.php`:
  - `create()` (baris 21–24): `return view('admin.categories.create');` — tanpa query tambahan; **tidak perlu diubah**.
  - `store(CategoryRequest $request)` (baris 26–37): `$data = $request->validated();`; slug via `generateUniqueSlug($data['name'])`; `Category::create($data); Category::forgetCached();`; redirect `admin.categories.index` + flash `success` `Kategori berhasil dibuat.`. **Tidak perlu diubah**.
- **Validasi** `app/Http/Requests/Admin/CategoryRequest.php`: `authorize()` = user login & `isAdmin()`; `name` `['required','string','max:100']`; `description` `['nullable','string']`. **Tidak diubah**.
- **Model** `app/Models/Category.php`: `$fillable = ['name','slug','description']`; relasi `products()` ada tetapi **jangan dipanggil** dari view create; `cached()`/`forgetCached()` tidak disentuh.
- **Migration** `database/migrations/2026_12_13_000002_create_categories_table.php`: `id`, `name` string(100), `slug` string(120) unique, `description` text nullable, timestamps.
- **View sekarang** `resources/views/admin/categories/create.blade.php` (42 baris, tracked bersih): `<x-app-layout>`, `<x-slot name="header"><h2>Tambah Kategori</h2></x-slot>`, `@include('admin.partials.errors')`, form `action="{{ route('admin.categories.store') }}" method="POST"` + `@csrf`, field `id="name" name="name" value="{{ old('name') }}"` + `required`, catatan slug statis, textarea `id="description" name="description" rows="4"` isi `{{ old('description') }}`, link `Batal` ke `route('admin.categories.index')`, tombol `Simpan`. Semua kelas Tailwind mati sehingga tampilan belum terdesain.
- **Partial error** `resources/views/admin/partials/errors.blade.php` memakai kelas Tailwind dan teks `Periksa kembali input Anda:` → **jangan di-include**; buat alert lokal `.knew-alert` dengan `Periksa kembali isian berikut:` seperti halaman edit.
- **Flash** `resources/views/admin/partials/flash.blade.php` memakai `.notice` dari `base.css` → tetap `@include('admin.partials.flash')`.
- **Layout admin** `resources/views/layouts/app.blade.php`: Google Fonts Barlow Condensed + Roboto Slab, `css/base.css`, `css/admin.css`, `@stack('styles')`, `@stack('scripts')`; slot `$header` dirender di `.admin-pagehead` di luar `<main class="admin-content">`. Pola yang diikuti (seperti PLAN-10/PLAN-12): **jangan pakai `<x-slot name="header">`**; taruh header hero di dalam `.admin-content` agar semua selector ber-scope `.knew-page ...`. Navigation memuat 2 form logout dan tautan Kategori.
- **Token `public/css/base.css:6-64`**: `--color-paper`, `--color-paper-light`, `--color-ink`, `--color-ink-soft`, `--color-label-dark`, `--color-label-text`, `--color-indigo-900`, `--color-indigo-700`, `--color-indigo-500`, `--color-mist`, `--color-accent-red`, `--color-accent-green`, `--color-accent-orange`, `--color-accent-yellow`, `--color-silver`, `--font-display`, `--font-body`, `--font-slab`, `--font-ui`, `--radius-label`, `--radius-pill`, `--ease-out`, `--dur-fast` (180ms), `--dur-mid` (320ms). Utilitas: `.notice`, `.visually-hidden`, `:focus-visible` outline oranye 3px.
- **Fallback `public/css/admin.css:248-315`** yang mengenai `h2`, `h3`, `p` (`max-width: 72ch`), input/select/textarea (`width:100%; max-width:460px; padding:9px 10px; border:2px solid rgba(27,27,27,0.4); background:#FFFFFF`), `label` (13px/600), `button[type="submit"]` (border 2px ink, background label-dark, color label-text). CSS baru wajib menang dengan selector `.knew-page ...` (≥2 class) tanpa `!important`.
- **Referensi pola** (jangan diubah): `resources/views/admin/categories/edit.blade.php`, `public/css/admin-category-edit.css`, `tests/Feature/Admin/AdminCategoryEditPageFrontendTest.php`, `resources/views/admin/categories/index.blade.php`, `public/css/admin-categories.css`, `tests/Feature/Admin/AdminCategoriesPageFrontendTest.php`, `plans/PLAN-12-ADMIN-CATEGORY-EDIT-PAGE-RETRO.md`, `plans/design-spec-retro-merch-store.md`.
- **Prefix `.knew-`** belum dipakai di repo (dicek `Select-String` = 0 match). `.indeks-` dan `.kedit-` sudah dipakai halaman lain; jangan dikutip di CSS baru, termasuk di komentar sekalipun.
- **Tes existing**: `tests/Feature/Admin/AdminCategoryTest.php` 10 method (create: `GET create` 200 + teks `Tambah Kategori`; store valid redirect + slug unik; name required); `tests/Feature/Admin/AdminAccessTest.php`; `tests/Feature/FrontendAssetsTest.php`. Baseline `php artisan test` = **211 passed** (CHECKPOINT 2026-12-26); target setelah 6 tes baru = **217 passed**.

## 4. Keputusan Teknis dan Alasan

| Keputusan | Alasan |
|---|---|
| Konsep **"Kartu Indeks Baru"**: header `.knew-head`, panel kiri `.knew-preview` berisi kartu draf `.knew-card`, panel kanan `.knew-sheet` berisi lembar form | Melanjutkan identitas Buku Indeks Toko (PLAN-11) dan pasangan visual Lembar Revisi Kategori (PLAN-12), tetapi membedakan create lewat badge `Draf`, kartu kosong/placeholder, dan label `Entri Baru`. |
| DOM menaruh `.knew-sheet` lebih dulu, lalu `.knew-preview`; desktop memakai `grid-template-areas: "preview sheet"` dengan preview di kiri, sheet di kanan | Di mobile pengguna langsung melihat form (tugas utama) tanpa harus melewati kartu kosong; di desktop dua kolom sesuai keputusan user. Preview statis tidak memiliki elemen fokus sehingga urutan DOM tidak membingungkan keyboard. |
| Satu file aset baru `public/css/admin-category-create.css` berprefix `.knew-`, dimuat via `@push('styles')` hanya dari view create; **tanpa file JS** | Isolasi scope; halaman lain tidak menerima payload/selector bocor; keputusan user CSS-only; tidak ada handler/dialog yang perlu JS; render cepat (satu request CSS, nol JS). |
| Header hero di dalam `.admin-content`, tanpa `<x-slot name="header">` | Mengikuti PLAN-12; semua selector dapat diawali `.knew-page ...`; menghindari fallback `.admin-pagehead h2` global. |
| Layout mobile-first 1 kolom; `@media (min-width:1024px)` grid `minmax(260px, 340px) minmax(0, 1fr)`; preview `position: sticky; top: 84px; align-self: start` hanya desktop | Form tetap sempit/nyaman di mobile; kartu draf tetap terlihat saat menggulir form di desktop; tanpa JS. |
| Kartu pratinjau menampilkan **draf dari `old()`** (bukan data DB) dan badge `Draf`; nama kosong → `Nama kategori baru`, deskripsi kosong → `Belum ada deskripsi.`, slug tidak dikarang | Halaman create belum memiliki data tersimpan; setelah validasi gagal pengguna melihat isian terakhirnya. Tidak menampilkan slug palsu yang bisa menyesatkan karena slug final dibuat server dan bisa mendapat sufiks unik. |
| `@php` di awal view menormalkan `old('name')` dan `old('description')` menjadi string; input/textarea memakai nilai string mentah, pratinjau memakai `trim()` + `Str::limit(..., 140)` | Mencegah bug PLAN-12: `old()` bisa berupa array setelah input tidak valid dan `e()` akan melempar 500. Input form mempertahankan spasi/karakter asli pengguna; pratinjau menganggap whitespace saja sebagai kosong. |
| Field form dipertahankan `id`/`name`/`old()` existing (`name`, `description`), tambah `maxlength="100"`, `autocomplete="off"`, helper `aria-describedby`; tombol `Simpan Kategori` dan `Batal` | Kontrak validasi/store lama utuh; `maxlength` selaras aturan server; CTA menyebut akibat tindakan; tanpa logika form baru. |
| Alert error lokal `.knew-alert[role="alert"]` dengan judul `Periksa kembali isian berikut:` dan seluruh `$errors->all()`; tetap `@include('admin.partials.flash')` | `admin.partials.errors` memakai Tailwind mati; alert lokal mewarisi pola PLAN-12 dan pesan error mengikuti locale server (jangan hardcode pesan validasi). |
| Motion CSS-only **tepat 7 keyframe** berprefix `knew-`: `knew-head-in`, `knew-stamp-in`, `knew-rule-in`, `knew-preview-in`, `knew-card-in`, `knew-sheet-in`, `knew-field-in`; hanya `opacity`/`transform`, durasi ≤500 ms, stagger field, `prefers-reduced-motion` blok terakhir & datar | Ringan/deterministik, hanya properti compositor; tanpa loop; menghormati reduced motion; mudah diverifikasi statis. |
| Warna hanya `var(--token)` dari `base.css` + `rgba(27, 27, 27, ...)`; tanpa hex/rgb/hsl lain, `!important`, `overflow-x`, `backdrop-filter`, `infinite`, `@import`, `url(`, `@font-face`, `@media print`, `transition: all`, `animation-iteration-count` | Menjaga palet retro dan mencegah konflik; menang dari fallback `admin.css` lewat spesifisitas; target tes statis. |
| Kartu `knew-card` menjadi elemen fokus visual: kertas krem, bar atas indigo, badge kuning, garis putus-putus, dan placeholder; panel lain tenang | Mengikuti `frontend-design`: satu elemen berkarakter, sisanya disiplin; tetap sesuai palet dan tipografi retro yang ada. |
| Tanpa perubahan backend/controller/route/query/migration | `create()` sudah mengirim view tanpa data; tidak ada relasi yang diakses; aturan proyek: backend di luar scope. |

## 5. Kontrak

### 5.1 Endpoint, Request, Response, Error

| Halaman/aksi | Method | URL | Name | Middleware | Payload/CSRF |
|---|---|---|---|---|---|
| Tampil form tambah | GET | `/admin/categories/create` | `admin.categories.create` | `web`, `auth`, `admin` | — |
| Simpan kategori | POST | `/admin/categories` | `admin.categories.store` | `web`, `auth`, `admin` | `@csrf`, `name`, `description` |

- **GET create** → 200, view `admin.categories.create`, tanpa variabel khusus; guest → redirect login (existing), customer → 403 (existing).
- **POST store** memakai `CategoryRequest` (tidak diubah): `name` required, string, max 100; `description` nullable, string. Nama kosong/terlalu panjang/bukan string → 302 redirect kembali ke `admin.categories.create` + session `$errors` + old input; tidak ada baris `categories` dibuat. `description` bukan string/null → error validasi.
- **Sukses** → slug dibuat otomatis dan unik di server (mis. `Kaos Polos` → `kaos-polos`; bentrok → `kaos-polos-1`), `Category::create`, `Category::forgetCached()`, redirect 302 ke `admin.categories.index` + flash `success` `Kategori berhasil dibuat.`. Form create tidak mengirim slug dan tidak punya `_method`.
- **CSRF invalid** → 419 (existing). **Kategori tidak ada** bukan kasus route create.

### 5.2 Skema Database (tidak berubah)

| Kolom | Tipe | Aturan |
|---|---|---|
| `id` | bigint unsigned | primary key, auto increment |
| `name` | varchar(100) | wajib dari input |
| `slug` | varchar(120) | unique, dibuat server dari `name` |
| `description` | text | nullable, dari input |
| `created_at`, `updated_at` | timestamp | otomatis |

### 5.3 Kontrak Aset

- Hanya satu aset halaman: `@push('styles')` berisi `<link rel="stylesheet" href="{{ asset('css/admin-category-create.css') }}">` di atas `<x-app-layout>`.
- **Tidak ada** `@push('scripts')`, file JS, `@vite`, CDN, `css/admin-categories.css`, `css/admin-category-edit.css`, `css/admin-products.css`, `css/admin-product-edit.css`, `js/retro.js`, atau aset halaman lain.
- CSS baru hanya memakai selector berawalan `.knew-` (setiap selector dalam daftar dipisah koma wajib diawali `.knew-`); `@keyframes` hanya 7 nama di §4.

### 5.4 Kontrak Markup, Copy, dan Atribut

Struktur wajib (urutan anak `.knew-layout`: `.knew-sheet` lalu `.knew-preview`):

- Root `.knew-page`; header `.knew-head`:
  - `.knew-kicker`: `Buku Indeks Toko`; `<h1 class="knew-title">Tambah Kategori</h1>` (mempertahankan teks tes existing).
  - `.knew-meta`: `Kartu Baru` · `Entri belum tersimpan` (pakai `.knew-meta__card`, `.knew-meta__sep` `aria-hidden="true"`, `.knew-meta__name`).
  - `.knew-head__side`: `.knew-stamp` `aria-hidden="true"` berisi `Entri Baru`; link `.knew-back` ke `route('admin.categories.index')` berisi `&larr; Kembali ke Indeks`.
- Setelah header: `@include('admin.partials.flash')`; lalu `@if ($errors->any())` → `<div class="knew-alert" role="alert">`, judul `.knew-alert__title` `Periksa kembali isian berikut:`, daftar `.knew-alert__list` dari `$errors->all()`.
- **Sheet** `<section class="knew-sheet" aria-labelledby="knew-form-title">`:
  - `.knew-sheet__head`: `.knew-sheet__kicker` `Lembar Entri Baru`, `<h2 id="knew-form-title" class="knew-sheet__title">Data Kategori Baru</h2>`, `.knew-sheet__stamp` `aria-hidden="true"` berisi `Baru`.
  - `<form method="POST" action="{{ route('admin.categories.store') }}" class="knew-form">` dengan `@csrf` saja.
  - Field nama `.knew-field.knew-field--name`: `<label for="name" class="knew-field__label">Nama Kategori</label>`; `<input id="name" name="name" type="text" class="knew-field__input" value="{{ $nameValue }}" required maxlength="100" autocomplete="off" aria-describedby="knew-name-help">`; `<p id="knew-name-help" class="knew-field__help">Wajib diisi, maksimal 100 karakter.</p>`.
  - Blok slug `.knew-field.knew-field--slug` (bukan input): label `.knew-field__label` `Slug`; teks `.knew-slug` `Dibuat otomatis dari nama saat disimpan.`; help `Slug dibuat otomatis dari nama dan dijaga unik saat disimpan.` (id `knew-slug-help`). Tidak ada field `name="slug"`.
  - Field deskripsi `.knew-field.knew-field--description`: `<label for="description" class="knew-field__label">Deskripsi (opsional)</label>`; `<textarea id="description" name="description" rows="5" class="knew-field__input knew-field__input--textarea" aria-describedby="knew-description-help">{{ $descriptionValue }}</textarea>`; `<p id="knew-description-help" class="knew-field__help">Boleh dikosongkan. Deskripsi tampil di kartu kategori setelah disimpan.</p>`.
  - `.knew-form__actions`: `<a class="knew-btn knew-btn--ghost" href="{{ route('admin.categories.index') }}">Batal</a>` dan `<button type="submit" class="knew-btn knew-btn--primary">Simpan Kategori</button>`.
- **Preview** `<aside class="knew-preview" aria-labelledby="knew-preview-title">`:
  - `.knew-preview__kicker` `Pratinjau Kartu`; `<h2 id="knew-preview-title" class="knew-preview__title">Kartu Indeks Baru</h2>`.
  - `<article class="knew-card">`: header `.knew-card__top` berisi `.knew-card__no` `Kartu Baru` dan `.knew-card__badge` `Draf`; body `.knew-card__body` berisi label `Nama kategori`, nama draf/placeholder, blok slug dengan label `Slug` + catatan `Dibuat otomatis saat disimpan.`, label `Deskripsi`, dan deskripsi draf/placeholder.
  - `<p class="knew-preview__hint">Nomor kartu resmi diberikan setelah kategori disimpan.</p>`.
- Preview memakai: `$draftName = trim($nameValue)`, `$draftDescription = trim($descriptionValue)`; nama kosong → `<span class="knew-card__placeholder">Nama kategori baru</span>`; deskripsi kosong → `<span class="knew-card__note-empty">Belum ada deskripsi.</span>`; deskripsi tidak kosong → `Str::limit($draftDescription, 140)`.
- **Tidak boleh ada**: `<x-slot name="header">`, `@include('admin.partials.errors')`, kelas Tailwind, `_method`, `admin.categories.destroy`, teks `Hapus`, `<dialog`, `onsubmit`, `confirm(`, JS, `name="slug"`.

**Potongan kritis yang wajib disalin polanya**

```blade
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-category-create.css') }}">
@endpush

<x-app-layout>
    @php
        $oldName = old('name');
        $nameValue = is_string($oldName) ? $oldName : '';
        $oldDescription = old('description');
        $descriptionValue = is_string($oldDescription) ? $oldDescription : '';
        $draftName = trim($nameValue);
        $draftDescription = trim($descriptionValue);
    @endphp
    {{-- .knew-page ... --}}
</x-app-layout>
```

```blade
<form method="POST" action="{{ route('admin.categories.store') }}" class="knew-form">
    @csrf

    <div class="knew-field knew-field--name">
        <label for="name" class="knew-field__label">Nama Kategori</label>
        <input id="name" name="name" type="text" class="knew-field__input"
               value="{{ $nameValue }}" required maxlength="100"
               autocomplete="off" aria-describedby="knew-name-help">
        <p id="knew-name-help" class="knew-field__help">Wajib diisi, maksimal 100 karakter.</p>
    </div>

    <div class="knew-field knew-field--description">
        <label for="description" class="knew-field__label">Deskripsi (opsional)</label>
        <textarea id="description" name="description" rows="5"
                  class="knew-field__input knew-field__input--textarea"
                  aria-describedby="knew-description-help">{{ $descriptionValue }}</textarea>
        <p id="knew-description-help" class="knew-field__help">Boleh dikosongkan. Deskripsi tampil di kartu kategori setelah disimpan.</p>
    </div>

    <div class="knew-form__actions">
        <a class="knew-btn knew-btn--ghost" href="{{ route('admin.categories.index') }}">Batal</a>
        <button type="submit" class="knew-btn knew-btn--primary">Simpan Kategori</button>
    </div>
</form>
```

### 5.5 Kontrak CSS dan Motion

- Mobile-first: `.knew-page .knew-layout` 1 kolom; `.knew-page .knew-sheet` `grid-area: sheet`; `.knew-page .knew-preview` `grid-area: preview`.
- Di `@media (min-width: 1024px)`: `.knew-page .knew-layout` memakai persis `grid-template-columns: minmax(260px, 340px) minmax(0, 1fr);` dan `grid-template-areas: "preview sheet";`; `.knew-page .knew-preview` `position: sticky; top: 84px; align-self: start;`.
- Override fallback `admin.css` dengan selector ≥2 class, termasuk `.knew-page .knew-btn[type="submit"]`; input/textarea `max-width: none; background: var(--color-paper);`; tombol/link `min-height: 44px` (submit minimal 48px); `overflow-wrap: anywhere; min-width: 0;` pada elemen rawan; tanpa `!important`.
- Visual: kertas krem (`--color-paper-light`), border tinta 2px, aksen oranye/merah/kuning dari token, bayangan offset `rgba(27, 27, 27, ...)`; kartu memakai bar atas gradient token indigo (`--color-indigo-900` → `--color-indigo-700`) dan badge kuning; tanpa gambar/ikon/font baru.
- Keyframe tepat 7: `knew-head-in`, `knew-stamp-in`, `knew-rule-in`, `knew-preview-in`, `knew-card-in`, `knew-sheet-in`, `knew-field-in`. Semua isi frame hanya `opacity` dan/atau `transform`; nama frame hanya `from`/`to`/`0%`/`100%`; semua durasi `ms` ≤500.
- Animasi: header-sheet-preview masuk halus dengan stagger; `knew-rule-in` pada `.knew-preview::before` dan `.knew-sheet::before`; `knew-field-in` pada tiap field; hover tombol/back hanya transisi eksplisit (≥ `min-height: 44px`, tanpa `transition: all`). Tidak ada loop/`infinite`.
- `@media (max-width: 520px)` dan `@media (max-width: 480px)` untuk penyesuaian heading/aksi/form; jangan memakai `overflow-x`.
- Blok `@media (prefers-reduced-motion: reduce)` **paling akhir dan datar** (hanya rule biasa di dalamnya): minimal `.knew-page .knew-sheet` memuat `animation: none;` dan `transition: none;`; matikan juga animasi/transisi elemen beranimasi lain dan `transform: none` untuk hover/active yang memakai transform.

## 6. Daftar Task

### T1 — Preflight
- **Prasyarat**: tidak ada.
- **File**: tidak ada perubahan.
- **Langkah**: baca `AGENTS.md`, `CHECKPOINT.md`, dokumen ini, `resources/views/admin/categories/create.blade.php`, `edit.blade.php`, `public/css/admin-category-edit.css`, `CategoryController`, `CategoryRequest`, `Category`, migration, `tests/Feature/Admin/AdminCategoryTest.php`, `AdminCategoryEditPageFrontendTest.php`. Konfirmasi route create/store, baseline tes, dan prefix `.knew-` bebas. Jangan reset/stash working tree yang sudah kotor dari PLAN-01–PLAN-12.
- **Kriteria selesai**: baseline `php artisan test` = `Tests: 211 passed`; `Test-Path public\css\admin-category-create.css` = False; `Test-Path tests\Feature\Admin\AdminCategoryCreatePageFrontendTest.php` = False; `Select-String` prefix `knew-` di `public\css`/`resources\views` tidak menemukan apa pun. Jika berbeda, berhenti dan laporkan.
- **Verifikasi**: `php artisan test` → `211 passed`; `Test-Path ...` → `False`; `git status --short` → perubahan lama tetap ada, jangan commit.
- **Risiko**: rendah.

### T2 — Tulis CSS `public/css/admin-category-create.css` [BARU]
- **Prasyarat**: T1.
- **File**: `public/css/admin-category-create.css` [BARU].
- **Langkah**: tulis CSS sesuai §4 dan §5.5 dengan urutan: komentar header → root/layout → header/stamp/back → preview/card → sheet/form/field/slug/actions/button → alert → 7 keyframe → `@media (min-width: 1024px)` → `@media (max-width: 520px)` / `480px` → blok `prefers-reduced-motion` paling akhir. Semua selector diawali `.knew-`; warna hanya token `var(--...)` dan `rgba(27, 27, 27, ...)`; tidak ada hex, rgb/hsl lain, `!important`, `overflow-x`, `backdrop-filter`, `infinite`, `@import`, `url(`, `@font-face`, `@media print`, `transition: all`, `animation-iteration-count`.
- **Edge case**: fallback `admin.css` memberi `max-width: 460px` + background putih pada input/textarea → override dengan `max-width: none` dan background token; `p` fallback `max-width: 72ch` → atur `.knew-page .knew-...`; tombol submit kena `button[type="submit"]` global → pakai `.knew-page .knew-btn[type="submit"]`; pseudo-element `.knew-preview::before`/`.knew-sheet::before` harus berada di dalam border dan tidak menyebabkan overflow horizontal; jangan menaruh animasi pada tombol/back yang punya transform hover; letakkan 7 keyframe sebelum media queries.
- **Kriteria selesai**: file ada; 7 keyframe sesuai nama dan batas properti/durasi; layout/breakpoint/selector/reduced-motion sesuai §5.5; tidak ada file lain tersentuh.
- **Verifikasi**:
  - `(Select-String -Path public\css\admin-category-create.css -Pattern '@keyframes' -AllMatches).Matches.Count` → `7`.
  - `Select-String -Path public\css\admin-category-create.css -Pattern '!important|overflow-x|backdrop-filter|infinite|@import|url\(|@font-face|@media print|transition:\s*all|animation-iteration-count'` → tidak ada output.
  - `Select-String -Path public\css\admin-category-create.css -Pattern '#[0-9a-fA-F]{3,8}|rgba\((?!27, 27, 27,)|(?<!a)rgb\(|hsl\('` → tidak ada output.
  - `Select-String -Path public\css\admin-category-create.css -Pattern '\.(indeks|kedit|pform|stock|cat)-'` → tidak ada output.
  - `git diff --check` → exit 0, tanpa error whitespace (warning line-ending LF/CRLF bukan error).
- **Risiko**: sedang.

### T3 — Tulis ulang `resources/views/admin/categories/create.blade.php`
- **Prasyarat**: T2.
- **File**: `resources/views/admin/categories/create.blade.php` (rewrite total, tracked bersih).
- **Langkah**: susun view persis §5.4: `@push('styles')` → `<x-app-layout>` tanpa slot header → blok `@php` normalisasi `old()` → `.knew-page` dengan header, flash, alert lokal, `.knew-layout` berisi `.knew-sheet` lebih dulu lalu `.knew-preview`. Form `POST` ke `route('admin.categories.store')` dengan `@csrf` saja; field `name`/`description` memakai nilai string ternormalisasi; blok slug hanya teks; tombol `Simpan Kategori` + `Batal`. Jangan menambahkan JS, dialog, tombol hapus, `@method`, atau aset lain.
- **Edge case**: `old('name')`/`old('description')` bisa array → `$nameValue`/`$descriptionValue` harus `''` dan tidak pernah dikirim ke `e()`/`Str::limit`; input/textarea memakai nilai mentah string, pratinjau memakai `trim()`; whitespace-only deskripsi → `Belum ada deskripsi.`; nama/deskripsi berisi `<`, `>`, `&`, kutip → escaping otomatis `{{ }}`; jangan mengandalkan `filled()` pada array; kategori dengan produk tetap bisa dibuka (tidak ada query relasi); hash `knew-preview-title`/`knew-form-title` cocok dengan `aria-labelledby`; `id` helper cocok dengan `aria-describedby`; tests existing `AdminCategoryTest` membutuhkan teks `Tambah Kategori`.
- **Kriteria selesai**: `GET create` 200; form contract sesuai §5.4; tidak ada `admin.partials.errors`, `x-slot header`, kelas Tailwind, `Hapus`, `dialog`, `onsubmit`; `AdminCategoryTest` tetap hijau.
- **Verifikasi**: `php artisan test --filter=AdminCategoryTest` → `Tests: 10 passed`; `php artisan view:cache` lalu `php artisan view:clear` → sukses; `git diff --check` → exit 0.
- **Risiko**: sedang.

### T4 — Tulis tes isolasi aset, kontrak CSS, dan markup [BARU]
- **Prasyarat**: T2, T3.
- **File**: `tests/Feature/Admin/AdminCategoryCreatePageFrontendTest.php` [BARU].
- **Langkah**: buat kelas `AdminCategoryCreatePageFrontendTest` dengan helper `admin()` seperti `AdminCategoryEditPageFrontendTest`; tambahkan 3 method:
  1. `test_create_page_loads_only_category_create_assets`: admin GET `admin.categories.create` → 200, lihat `css/admin-category-create.css`, `Buku Indeks Toko`, `Tambah Kategori`, `Kartu Indeks Baru`; tidak lihat `css/admin-category-edit.css`, `css/admin-categories.css`, `css/admin-products.css`, `css/admin-product-edit.css`, `js/admin-categories.js`, `js/admin-products.js`, `js/admin-product-edit.js`, `js/retro.js`, `@vite`, CDN (`jsdelivr`, `cdnjs`, `unpkg`). Pastikan halaman index, dashboard, dan edit (dengan kategori factory) tidak memuat `css/admin-category-create.css`.
  2. `test_category_create_css_exists_and_follows_contract`: ikuti pola parsing `AdminCategoryEditPageFrontendTest`; file ada; buang komentar; tepat 7 keyframe dengan nama `['knew-card-in','knew-field-in','knew-head-in','knew-preview-in','knew-rule-in','knew-sheet-in','knew-stamp-in']`; setiap frame hanya `opacity`/`transform` dan selector frame `from|to|0%|100%`; semua durasi `ms` ≤500; assert string: `min-width: 1024px`, `max-width: 520px`, `max-width: 480px`, `grid-template-columns: minmax(260px, 340px) minmax(0, 1fr)`, `grid-template-areas: "preview sheet"`, `position: sticky`, `top: 84px`, `overflow-wrap: anywhere`, `min-height: 44px`, `.knew-preview::before`, `.knew-sheet::before`; larangan §5.5; tanpa hex; semua `rgba()` berawalan `rgba(27, 27, 27,`; after menghapus rgba tinta tidak ada `rgb/rgba/hsl`; semua selector diawali `.knew-`; tidak ada prefix `.indeks-`, `.kedit-`, `.pform-`, `.stock-`, `.cat-strip`; `prefers-reduced-motion` terakhir dan datar; `.knew-page .knew-sheet` ada di daftar rule yang mematikan `animation` dan `transition`.
  3. `test_create_page_renders_new_index_card_and_form_contract`: GET create → 200; assert copy `Pratinjau Kartu`, `Kartu Baru`, `Draf`, `Nama kategori baru`, `Belum ada deskripsi.`, `Nomor kartu resmi diberikan setelah kategori disimpan.`, `Lembar Entri Baru`, `Data Kategori Baru`, `Nama Kategori`, `Wajib diisi, maksimal 100 karakter.`, `Slug`, `Dibuat otomatis dari nama saat disimpan.`, `Deskripsi (opsional)`, `Boleh dikosongkan. Deskripsi tampil di kartu kategori setelah disimpan.`, `Simpan Kategori`, `Batal`; assert `action="'.route('admin.categories.store').'"`, `method="POST"`, `name="_token"`, `name="name"`, `name="description"`, `id="name"`, `id="description"`, `required`, `maxlength="100"`, `aria-describedby="knew-name-help"`, `aria-describedby="knew-description-help"`, `aria-labelledby="knew-preview-title"`, `aria-labelledby="knew-form-title"`, link index; assert tidak ada `name="_method"`, `admin.categories.destroy`, `Hapus`, `<dialog`, `onsubmit`, `confirm(`, `Periksa kembali input Anda:`, `bg-red-50`.
- **Kriteria selesai**: 3 method T4 hijau; `AdminCategoryTest` tetap 10 passed; tidak mengubah tes existing.
- **Verifikasi**: `php artisan test --filter=AdminCategoryCreatePageFrontendTest` → `Tests: 3 passed`; `php artisan test --filter=AdminCategoryTest` → `Tests: 10 passed`; `git diff --check`.
- **Risiko**: sedang.

### T5 — Tulis tes error validasi, old input, array, dan escaping
- **Prasyarat**: T4.
- **File**: `tests/Feature/Admin/AdminCategoryCreatePageFrontendTest.php` (edit file yang sama).
- **Langkah**: tambah 3 method:
  1. `test_create_page_shows_validation_errors_and_old_input`: admin POST dari `route('admin.categories.create')` dengan `name => ''`, `description => 'Draf baru.'` → redirect create + `assertSessionHasErrors('name')`; GET create → 200, `class="knew-alert"`, `role="alert"`, `Periksa kembali isian berikut:`, `value=""`, `>Draf baru.</textarea>`, `Draf baru.` (pratinjau), `Batal`, bukan `Periksa kembali input Anda:`; `assertDatabaseCount('categories', 0)`. Ulangi dengan `name => str_repeat('a', 101)` dan `description => 'Draf panjang.'` → redirect + error `name`, GET menampilkan `value="..."` dan `>Draf panjang.</textarea>`, DB tetap kosong.
  2. `test_create_page_handles_array_old_input_without_server_error`: POST `name => ['tidak valid']`, `description => ['tidak valid']` → redirect create + `assertSessionHasErrors(['name', 'description'])`; GET create → 200 (bukan 500), `class="knew-alert"`, `Periksa kembali isian berikut:`, `value=""`, `aria-describedby="knew-description-help"></textarea>`, `Nama kategori baru`, `Belum ada deskripsi.`, tanpa `Periksa kembali input Anda:`; `assertDatabaseCount('categories', 0)`.
  3. `test_create_page_escapes_values_and_handles_empty_preview`: GET create awal → `Nama kategori baru`, `Belum ada deskripsi.`; POST invalid `name => '<script>alert(1)</script> & "X"'`, `description => '<b>tebal</b> <script>alert(2)</script>'` → GET create → tidak ada raw `<script>`/`<b>`, ada `&lt;script&gt;alert(1)&lt;/script&gt;` dan `&quot;X&quot;`/`&lt;b&gt;tebal&lt;/b&gt;`; POST invalid `name => ''`, `description => '   '` → GET create menampilkan `Belum ada deskripsi.`; POST invalid `name => ''`, `description => str_repeat('Catatan panjang ', 12).'AKHIR'` → GET create menampilkan `Str::limit($description, 140)` yang ter-escape dan teks penuh di textarea; DB tetap kosong. Jangan assert teks pesan validasi spesifik (locale server bisa Inggris).
- **Edge case**: gunakan `from(route('admin.categories.create'))` sebelum POST agar redirect kembali ke create; jangan pakai Faker/acak untuk teks yang di-assert; `assertSee(..., false)` untuk potongan HTML; `old()` array harus aman di preview dan field; jangan menambah data kategori saat gagal.
- **Kriteria selesai**: total file 6 method hijau; `AdminCategoryTest` tetap hijau.
- **Verifikasi**: `php artisan test --filter=AdminCategoryCreatePageFrontendTest` → `Tests: 6 passed`; `php artisan test --filter=AdminCategoryTest` → `Tests: 10 passed`; `git diff --check`.
- **Risiko**: sedang.

### T6 — Pengujian penuh, pemeriksaan scope, dan laporan
- **Prasyarat**: T1–T5.
- **File**: tidak ada file baru; hanya verifikasi.
- **Langkah**: jalankan seluruh suite; cek whitespace; tinjau `git status --short`/`git diff --stat` ensuring hanya target baru/ubahan yang bertambah di luar pekerjaan lama: `resources/views/admin/categories/create.blade.php` (modified), `public/css/admin-category-create.css` (baru), `tests/Feature/Admin/AdminCategoryCreatePageFrontendTest.php` (baru), dan dokumen rencana. Jangan commit, jangan reset/stash perubahan lama.
- **Kriteria selesai**: `php artisan test` → `Tests: 217 passed`, 0 failed; `git diff --check` exit 0; tidak ada perubahan di luar scope; tidak ada file JS/asset halaman lain bertambah.
- **Verifikasi**:
  - `php artisan test` → `Tests: 217 passed`.
  - `git diff --check` → exit 0, tanpa whitespace error.
  - `git status --short` → hanya target di atas yang berubah/baru selain pekerjaan PLAN-01–PLAN-12 yang sudah ada.
- **Risiko**: rendah.

## 7. Pengujian Akhir

**Normal (harus hijau)**
- `php artisan test` → `217 passed` (211 existing + 6 baru).
- `php artisan test --filter=AdminCategoryCreatePageFrontendTest` → `6 passed`.
- `php artisan test --filter=AdminCategoryTest` → `10 passed` (create 200 + `Tambah Kategori`, store valid + slug unik, name required).
- `git diff --check` → exit 0.
- Manual lokal (opsional, server + browser): login admin → `/admin/categories/create`; cek lebar 320/375/768/1024/1440 px tanpa scroll horizontal; <1024 px form tampil di atas kartu pratinjau; ≥1024 px kartu kiri dan form kanan (kartu sticky saat scroll); animasi masuk halus; OS reduced motion → tanpa animasi/transform; isi nama/deskripsi lalu submit valid → redirect indeks + flash `Kategori berhasil dibuat.`; slug terbentuk dari nama; tombol `Batal` kembali ke indeks.

**Gagal (harus tertolak/tertangani)**
- `name` kosong → 302 kembali ke create + `$errors` + old input; `.knew-alert` tampil; DB tidak berubah; kategori tidak dibuat.
- `name` >100 karakter → error validasi + old input tetap; `name` array/description array → error validasi, GET create 200 (tanpa 500), field kosong, alert+placeholder tampil.
- Guest → redirect login; customer → 403; admin → 200 (existing).
- Nama/deskripsi berisi `<script>`/`<b>`/`&`/kutip → ter-escape di preview dan field; tidak ada XSS; tidak ada 500.
- Submit tanpa CSRF → 419 (existing).

**Batas/edge**
- `description` null/kosong/spasi → preview `Belum ada deskripsi.`; textarea tetap mempertahankan nilai string mentah.
- Deskripsi >140 karakter → preview terpotong `Str::limit(..., 140)`, textarea menyimpan teks penuh.
- Nama 100 karakter/slug panjang → teks wrap di header/preview/form, tanpa overflow horizontal 320 px.
- `old('name')`/`old('description')` berupa array → dinormalisasi menjadi string kosong; tidak pernah dikirim ke escaping/Str.
- JS dimatikan → halaman, pratinjau, dan form tetap berfungsi penuh (tidak ada JS yang dibutuhkan).
- `prefers-reduced-motion: reduce` → semua animasi/transisi mati; hover/active transform netral.
- Kategori yang sudah ada tidak memengaruhi halaman create; slug tetap dihitung server saat store.

## 8. Risiko dan Cara Rollback

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Aset create bocor ke halaman lain | Payload CSS/selector bocor | CSS hanya di-`@push('styles')` dari view create; tes isolasi aset memeriksa index/edit/dashboard |
| CSS kalah dari fallback `admin.css` | Input/heading/tombol tidak konsisten | Selector `.knew-page .knew-...` (≥2 class), `.knew-page .knew-btn[type="submit"]`, tanpa `!important` |
| Keyframe >7/properti/durasi >500 ms | Kontrak motion/performa gagal | Tulis persis §5.5; method CSS memvalidasi nama, properti, frame, durasi |
| `old()` array → 500 | Halaman create error setelah validasi gagal | Normalisasi `@php` dengan `is_string()`; input/preview memakai string ternormalisasi; method 5 meregresikannya |
| XSS di preview/field | Celah keamanan | Semua output `{{ }}`; `Str::limit` sebelum escaping; tanpa `{!! !!}`; test escaping |
| Overflow horizontal di 320 px | Layout rusak | Mobile-first 1 kolom, `min-width: 0`, `overflow-wrap: anywhere`, `clamp`; uji manual |
| Form create berubah kontrak/backend | Store/tes existing gagal | Pertahankan action `admin.categories.store`, POST, `@csrf`, `id`/`name` `name` & `description`, teks `Tambah Kategori`; jalankan `AdminCategoryTest` |
| Kembali memakai error partial Tailwind/header slot | Tampilan error/heading rusak | Alert lokal `.knew-alert`; tanpa `<x-slot name="header">`; tes markup |
| File di luar scope berubah | Regresi halaman lain | Hanya rewrite create + 2 file baru + dokumen; cek `git status`; jangan commit |

**Rollback**
1. Pulihkan view create dari versi tracked bersih: `git restore -- resources/views/admin/categories/create.blade.php`. Jangan reset/stash seluruh working tree karena perubahan PLAN-01–PLAN-12 dan file untracked lain belum di-commit.
2. Hapus tepat file baru: `public/css/admin-category-create.css` dan `tests/Feature/Admin/AdminCategoryCreatePageFrontendTest.php` (dan dokumen rencana ini bila perlu). Jangan memakai `git clean -fd`.
3. Jalankan `php artisan test` → kembali `211 passed`; pastikan `git status --short` tidak menyisakan file target.
4. Tidak ada rollback DB/migration karena tidak ada perubahan skema/data/route/controller.

## 9. Asumsi dan Pertanyaan yang Masih Terbuka

**Asumsi**
- `CategoryController::create()`, `store()`, `CategoryRequest`, route resource, model, migration, factory, dan cache tidak berubah selama eksekusi.
- Token CSS yang disebut benar-benar ada di `public/css/base.css`; `--font-display`, `--font-body`, `--font-slab`, `--font-ui`, `--ease-out`, `--dur-fast`, `--dur-mid` tersedia.
- Prefix `.knew-` bebas konflik (sudah dicek 0 match); tidak ada aset `admin-category-create.css` atau kelas `.knew-` sebelumnya.
- View create tidak membutuhkan data model/query; semua data pratinjau berasal dari `old()` dan `$errors` yang disediakan framework.
- Browser target mendukung CSS custom properties, grid, sticky, clamp, keyframes; tanpa JS seluruh alur tetap bekerja.
- Baseline tes = 211 passed (CHECKPOINT 2026-12-26); target = 217 passed.
- Copy UI berbahasa Indonesia; pesan validasi default server bisa berbahasa Inggris dan ditampilkan apa adanya dari `$errors->all()` (jangan di-hardcode).
- Konsep "Kartu Indeks Baru", urutan mobile form-dulu, CSS-only, tanpa live preview sudah dipilih user; tidak perlu pertanyaan pembuka tambahan.

**Pertanyaan terbuka**: tidak ada yang memblokir. Bila saat eksekusi ditemukan nama token/route/kelas/aset berbeda dari asumsi, ikuti kode aktual dengan tetap mempertahankan perilaku, teks wajib, dan kontrak §5; jangan menambah package, JS, endpoint, migrasi, atau fitur di luar cakupan tanpa konfirmasi user.

**Usulan tambahan (di luar cakupan, jangan dikerjakan tanpa persetujuan)**
- Pratinjau slug/nama real-time dengan JS progressive enhancement dan penghitung karakter.
- Tombol hapus di halaman create (tidak relevan untuk create; tetap di indeks).
- File terjemahan `lang/id` untuk pesan validasi berbahasa Indonesia.
- Ekstraksi partial form kategori bersama antara create/edit.
