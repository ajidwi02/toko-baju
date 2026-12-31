# PLAN-11 — Redesign Halaman Kategori Admin (Retro "Buku Indeks Toko")

> Dokumen eksekusi untuk junior programmer / model AI kecil.
> Kerjakan task berurutan. Jangan improvisasi di luar dokumen.
> Dokumen ini hanya rencana; jangan mengubah kode sebelum task dikerjakan terpisah.

## 1. Tujuan dan Hasil Akhir

Halaman `GET /admin/categories` menjadi **"Buku Indeks Toko"**: halaman kategori admin bergaya retro katalog kartu, dengan header label lemari indeks, grid **kartu indeks kategori** (2 kolom di ≥760 px, 1 kolom di mobile), nomor kartu, nama, slug, deskripsi ringkas, jumlah produk, aksi Edit/Hapus, state kosong, pagination kustom, dan dialog konfirmasi hapus kustom.

Kartu menampilkan seluruh data yang sudah tersedia dari controller existing tanpa query baru: `name`, `slug`, `description`, `products_count`. Halaman responsif 320–1440 px, memakai motion terukur (satu rangkaian masuk bertahap + hover/focus + dialog) yang menghormati `prefers-reduced-motion`, serta ringan: CSS/JS statis tanpa build tool/package baru, tanpa gambar/font tambahan, tanpa loop animasi, tanpa AJAX.

Seluruh perilaku lama tetap sama: urutan nama A–Z, 10 kategori per halaman, tombol `Tambah Kategori`, link Edit, hapus via `DELETE`, pesan flash sukses/error, serta fallback `confirm()` native bila JavaScript atau `<dialog>` tidak didukung. Backend, route, validasi, database, dan halaman admin lain **tidak berubah**.

## 2. Cakupan dan Non-Cakupan

**Termasuk**
- Tulis ulang `resources/views/admin/categories/index.blade.php`.
- `resources/views/admin/categories/_pagination.blade.php` [BARU].
- `public/css/admin-categories.css` [BARU].
- `public/js/admin-categories.js` [BARU].
- `tests/Feature/Admin/AdminCategoriesPageFrontendTest.php` [BARU] (9 tes).
- Dokumen `plans/PLAN-11-ADMIN-CATEGORIES-PAGE-RETRO.md` [BARU] (dokumen ini).

**TIDAK termasuk**
- Menu/halaman lain: `/admin`, `/admin/products` (index/edit/create), `/admin/categories/create`, `/admin/categories/{category}/edit`, halaman customer, auth, keranjang, checkout, order, invoice/address.
- Mengubah `resources/views/layouts/app.blade.php`, `layouts/navigation.blade.php`, `admin/partials/*`, atau view kategori create/edit.
- Mengubah `public/css/base.css`, `admin.css`, `admin-products.css`, `admin-product-edit.css`, `storefront.css`, `public/js/admin-products.js`, `admin-product-edit.js`, `retro.js`, atau aset lain.
- Backend: `routes/web.php`, middleware, `Admin/CategoryController`, `CategoryRequest`, model `Category`/`Product`, migration, factory, seeder, cache `Category::cached()`.
- Package baru (composer/npm), build tool, `@vite`, Alpine, jQuery, library dialog, search/filter, bulk action, sort kolom, ubah pagination di backend, atau endpoint baru.
- Mengubah tes existing, `AGENTS.md`, `CHECKPOINT.md`, atau melakukan commit.

**Keputusan desain yang sudah dikunci**
1. Identitas visual: **"Buku Indeks Toko"** — lemari kartu katalog dengan kartu indeks per kategori; tetap satu keluarga retro dengan "Buku Stok Toko" tetapi tidak meniru halaman daftar produk.
2. Struktur: header label + grid kartu (2 kolom ≥760 px, 1 kolom <760 px); tanpa tabel dan tanpa pencarian (backend tidak punya filter).
3. Aksi dipertahankan: `Tambah Kategori`, `Edit`, `Hapus`; hapus memakai **satu dialog retro kustom + fallback `confirm()` native**.
4. Deskripsi ditampilkan maksimal 140 karakter + `...` (kosong → `Belum ada deskripsi.`); jumlah produk memakai `products_count` existing.
5. Pagination memakai partial kategori sendiri (10/halaman, `linkCollection()->slice(1, -1)`); ada state kosong dan state halaman di luar jangkauan.
6. Motion terukur CSS-only: **tepat 7 keyframe**, hanya `opacity`/`transform`, `prefers-reduced-motion` blok terakhir.
7. Aset terisolasi: CSS/JS baru hanya dimuat oleh view index kategori lewat `@push`.

## 3. Kondisi Kode Saat Ini

- **Route** `routes/web.php:54-61`: grup prefix `admin`, name `admin.`, middleware `['auth', 'admin']` (di dalam grup `web` Laravel). `Route::resource('categories', CategoryController::class)->except(['show'])` menghasilkan:
  - `GET /admin/categories` → `admin.categories.index`
  - `GET /admin/categories/create` → `admin.categories.create`
  - `POST /admin/categories` → `admin.categories.store`
  - `GET /admin/categories/{category}/edit` → `admin.categories.edit`
  - `PUT/PATCH /admin/categories/{category}` → `admin.categories.update`
  - `DELETE /admin/categories/{category}` → `admin.categories.destroy`
- **Controller** `app/Http/Controllers/Admin/CategoryController.php:12-19` (`index`): `Category::withCount('products')->orderBy('name')->paginate(10)` lalu `view('admin.categories.index', compact('categories'))`. Eager count existing; **tidak perlu diubah**.
- **Controller destroy** `CategoryController.php:61-75`: menolak hapus bila `$category->products()->withTrashed()->exists()` dan redirect ke index dengan flash error `Kategori tidak bisa dihapus karena masih memiliki produk (termasuk produk yang sudah dihapus).`; sukses redirect dengan flash success `Kategori berhasil dihapus.`. Store/update redirect index dengan `Kategori berhasil dibuat.` / `Kategori berhasil diperbarui.`.
- **Model** `app/Models/Category.php`: fillable `name`, `slug`, `description`; relasi `products()` hasMany; `cached()` (1 jam) dan `forgetCached()` untuk area customer — jangan disentuh. `Product.php:9-11` memakai `SoftDeletes`, sehingga `withCount('products')` **tidak menghitung produk terhapus**; karena itu kartu tidak boleh menjanjikan kategori pasti bisa dihapus; dialog memuat catatan penolakan server.
- **Validasi** `app/Http/Requests/Admin/CategoryRequest.php`: `name` required string max 100; `description` nullable string; slug dibuat controller. Migration `database/migrations/2026_12_13_000002_create_categories_table.php`: `name` string(100), `slug` string(120) unique, `description` text nullable, timestamps.
- **View sekarang** `resources/views/admin/categories/index.blade.php` (59 baris): `<x-app-layout>` + Tailwind classes (tidak terkompilasi), header `Kategori` + link `Tambah Kategori`, `@include('admin.partials.flash')`, `@include('admin.partials.errors')`, tabel kolom `Nama`, `Slug`, `Jumlah Produk`, `Aksi`, link Edit, form DELETE dengan `onsubmit="return confirm('Hapus kategori ini?');"`, empty `Belum ada kategori.`, lalu `{{ $categories->links() }}` Tailwind. Tampilan belum terdesign. Teks `Kategori` wajib tetap ada (tes existing).
- **Layout admin** `resources/views/layouts/app.blade.php`: memuat Google Fonts (Barlow Condensed 400–800, Roboto Slab 700), `css/base.css`, `css/admin.css`, `@stack('styles')` di `<head>`, `@stack('scripts')` sebelum `</body>`. Slot `$header` dirender di `.admin-pagehead > .admin-pagehead__inner` **di luar** `<main class="admin-content">`; konten di dalam `.admin-content`. View bebas memakai `@push('styles')`/`@push('scripts')` di atas `<x-app-layout>` seperti `resources/views/admin/products/index.blade.php:1-9`.
- **CSS existing yang ikut memengaruhi halaman**: `public/css/admin.css` punya fallback `:root` tokens via `base.css`, `.admin-pagehead h2`, `.admin-content h2/h3/p`, `.admin-content table/th/td`, `.admin-content input/select/textarea`, `.admin-content label`, `.admin-content button[type="submit"]` (baris 219–315). CSS baru harus menang spesifisitas dengan scope `.indeks-...` (≥2 class untuk elemen di dalam konten) tanpa `!important`. Jangan mengubah `admin.css`.
- **Token tersedia di** `public/css/base.css:6-64`: `--color-paper`, `--color-paper-light`, `--color-ink`, `--color-ink-soft`, `--color-label-dark`, `--color-label-text`, `--color-indigo-900`, `--color-indigo-700`, `--color-indigo-500`, `--color-mist`, `--color-accent-red`, `--color-accent-green`, `--color-accent-orange`, `--color-accent-yellow`, `--color-silver`, `--font-display`, `--font-body`, `--font-slab`, `--font-ui`, `--radius-label`, `--radius-pill`, `--ease-out`, `--dur-fast` (180ms), `--dur-mid` (320ms). Utilitas: `.visually-hidden`, `.notice` (dipakai flash), `:focus-visible` outline oranye.
- **Flash/error**: `admin.partials.flash` memakai `.notice` base.css → tetap `@include('admin.partials.flash')`. `admin.partials.errors` memakai Tailwind → **jangan di-include**; buat alert lokal `.indeks-alert`.
- **Referensi pola** (jangan diubah): `resources/views/admin/products/index.blade.php` + `_pagination.blade.php`, `public/css/admin-products.css` (939 baris), `public/js/admin-products.js` (IIFE ES5 dialog + fallback `onsubmit`), `plans/PLAN-09-ADMIN-PRODUCTS-PAGE-RETRO.md`, `plans/PLAN-10-ADMIN-PRODUCT-EDIT-PAGE-RETRO.md`. Prefix `.indeks-` dipilih karena `.cat-` sudah dipakai di `public/css/storefront.css` (`.cat-strip*`).
- **Lazy loading guard** `app/Providers/AppServiceProvider.php:29`: `Model::preventLazyLoading(! app()->isProduction())` aktif. View hanya memakai atribut model (`$category->name`, `slug`, `description`, `products_count`, `id`); jangan akses relasi `$category->products`.
- **Tes existing**:
  - `tests/Feature/Admin/AdminCategoryTest.php` (10 method): akses admin/customer, index 200 + lihat `Kategori`, create/edit form, store slug unik, validasi nama, update, kategori berproduk/soft-deleted tidak bisa dihapus, kategori kosong bisa dihapus. **Jangan ubah tes existing**; semua harus tetap hijau.
  - `tests/Feature/FrontendAssetsTest.php`: hanya memeriksa home & dashboard; tidak terpengaruh aset baru.
  - Baseline `php artisan test` = **196 passed** (diverifikasi 2026-12-26; `AGENTS.md` masih menulis 155 = basi). Target setelah 9 tes baru = **205 passed**.
- **Konteks desain**: `plans/design-spec-retro-merch-store.md` (retro 80s–90s/Y2K, katalog cetak/merch, indigo→krem, condensed tebal, stempel, kertas) dan skill frontend-design (identitas distinctive, tipografi/palet/layout deliberatif, bukan template default).

## 4. Keputusan Teknis dan Alasan

| Keputusan | Alasan |
|---|---|
| Konsep "Buku Indeks Toko": header `.indeks-head` (kicker `Buku Indeks Toko`, `<h1>Indeks Kategori`, meta, stempel `Indeks Toko`, CTA), grid kartu `.indeks-grid` + kartu `.indeks-card`, dialog `.indeks-dialog` | Halaman kategori adalah katalog pengelompokan; kartu indeks membedakannya dari tabel "Buku Stok Toko" namun tetap satu keluarga visual retro admin. |
| Aset terpisah `admin-categories.css` + `admin-categories.js`, prefix `.indeks-`, dimuat via `@push` hanya dari view index | Isolasi scope; halaman lain tidak menerima payload atau selector bocor; kontrak tes aset existing tidak tersentuh. |
| View memakai `<x-slot name="header">` untuk header penuh + `<main>` untuk konten; semua CSS memakai selector berawalan `.indeks-`, termasuk `.indeks-head ...` untuk header yang berada di luar `.indeks-page` | Header slot dirender di `.admin-pagehead`, bukan di dalam `.admin-content`; scope tidak boleh bergantung pada `.indeks-page` untuk header. |
| Tanpa perubahan backend/controller/route/query | `index()` sudah `withCount('products')` + `paginate(10)` + urut nama; tidak ada N+1/query baru. Aturan proyek: jangan ubah backend di luar scope. |
| Kartu memakai elemen semantik `<ol class="indeks-grid">` → `<li class="indeks-item">` → `<article class="indeks-card">` + `<h3>` ber-id | Daftar kartu tetap bermakna untuk screen reader; `ol` menandai urutan A–Z; heading per kartu dapat direferensikan `aria-labelledby`. |
| Satu partial pagination sendiri `_pagination.blade.php` dengan kelas `.indeks-pager*` | `$categories->links()` memakai markup Tailwind yang tidak terkompilasi; partial existing `.stock-pager` ber-copy "produk" dan tidak boleh diubah. |
| Deskripsi `\Illuminate\Support\Str::limit($category->description, 140)` lalu `{{ ... }}` | Menjaga tinggi kartu seragam dan mengurangi DOM untuk deskripsi panjang; escaping Blade mencegah XSS. |
| Satu `<dialog id="indeks-delete-dialog">` selalu dirender; tiap form hapus `.indeks-delete-form` memakai `data-category-name` dan fallback `onsubmit="return confirm('Hapus kategori ini?');"` | Konsisten dengan pola PLAN-09/10; tanpa JS atau tanpa `showModal` fallback native tetap bekerja; `textContent` + `form.submit()` mencegah double confirm. |
| Copy dialog menyebut penolakan bila masih punya produk (termasuk soft-deleted) | Menjelaskan keanehan `products_count` (tidak menghitung produk terhapus) tanpa mengubah query/backend. |
| State kosong dan halaman di luar jangkauan dibedakan | `?page=99` menghasilkan `isEmpty()` walau `total() > 0`; pengguna diberi tautan kembali ke halaman pertama. |
| Motion CSS-only **tepat 7 keyframe**, hanya `opacity`/`transform`, durasi ≤500 ms, stagger pada `.indeks-item` (bukan `.indeks-card`) | Ringan dan deterministik; hover lift pada `.indeks-card` tidak bentrok dengan `animation-fill-mode: both` milik item. |
| JS ES5 IIFE `'use strict'` + `defer`: deteksi `showModal`, baru `removeAttribute('onsubmit')`, submit native via `form.submit()` | Tanpa build/transpile; fallback native aman; tidak ada fetch/XHR/innerHTML/console/requestSubmit. |
| Breakpoint mobile-first: 2 kolom di `min-width: 760px`, spasi tambahan `min-width: 1024px`, rapat di `max-width: 520px`/`480px` | Kartu nyaman di 320–759 px satu kolom dan 760+ dua kolom; tidak ada horizontal scroll; dialog `min(92vw, 460px)` lalu `calc(100vw - 24px)` di ≤480 px. |
| Tidak ada gambar/ikon raster/font baru; dekorasi hanya border, pseudo-element, gradient token | Performa render cepat, nol request aset tambahan; font sudah dimuat layout. |
| Tes statis kontrak CSS/JS + tes HTTP view | Gaya PLAN-10: membuktikan isolasi aset, ES5, escape, fallback, pagination, dialog, dan batas motion tanpa library tambahan. |

## 5. Kontrak

### 5.1 URL, Method, Route, Middleware

| Halaman/aksi | Method | URL | Name | Middleware | Payload/CSRF |
|---|---|---|---|---|---|
| Tampil indeks kategori | GET | `/admin/categories` | `admin.categories.index` | `web`, `auth`, `admin` | query opsional `?page=N` |
| Tampil form tambah | GET | `/admin/categories/create` | `admin.categories.create` | `web`, `auth`, `admin` | — |
| Simpan kategori | POST | `/admin/categories` | `admin.categories.store` | `web`, `auth`, `admin` | `@csrf` |
| Tampil form edit | GET | `/admin/categories/{category}/edit` | `admin.categories.edit` | `web`, `auth`, `admin` | — |
| Update kategori | PUT/PATCH | `/admin/categories/{category}` | `admin.categories.update` | `web`, `auth`, `admin` | `@csrf`, `@method('PUT')` |
| Hapus kategori | DELETE | `/admin/categories/{category}` | `admin.categories.destroy` | `web`, `auth`, `admin` | `@csrf`, `@method('DELETE')` |

**Tidak ada route/endpoint/controller baru.** View hanya merender `route(...)` existing.

### 5.2 Request/Response Existing (tidak diubah)

- **GET index** (admin): 200, view `admin.categories.index`, variabel `$categories` = `LengthAwarePaginator` hasil `Category::withCount('products')->orderBy('name')->paginate(10)`. Query `?page=N` ditangani paginator. Customer/guest tetap ditolak middleware (`403`/redirect login); tidak ada perubahan aturan akses.
- **DELETE destroy**:
  - Kategori masih punya produk (termasuk soft-deleted) → redirect `admin.categories.index` + flash `error` (teks §3).
  - Kategori tanpa produk → delete + `Category::forgetCached()` + redirect index + flash `success` `Kategori berhasil dihapus.`
- **Store/update** existing hanya ditautkan dari halaman ini (CTA/Edit); validasi/request tidak berubah.
- **View data contract**: `$categories` selalu ada; `$errors` dibagikan middleware `ShareErrorsFromSession`; flash session dibaca partial `flash`.

### 5.3 Kontrak Markup, Kelas, dan Teks

**Aset (di atas `<x-app-layout>`)**
```blade
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-categories.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/admin-categories.js') }}" defer></script>
@endpush
```
Hanya dua aset itu; tanpa `@vite`, tanpa aset `admin-products*`, `admin-product-edit*`, `retro.js`, CDN.

**Header (`<x-slot name="header">`)**
```blade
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
```
Teks `Buku Indeks Toko`, `Indeks Kategori`, `Tambah Kategori` wajib ada. `Indeks Kategori` mengandung `Kategori` untuk tes existing. Stamp dekoratif `aria-hidden="true"`.

**Root konten**
```blade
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
    ...
</div>
```
Jangan `@include('admin.partials.errors')`. Root selalu dirender (termasuk saat kosong/out-of-range). Dialog juga selalu dirender sekali di akhir `.indeks-page`.

**State A — `$categories->isEmpty()` dan `$categories->total() === 0` (benar-benar kosong)**
- `<section class="indeks-empty" aria-labelledby="indeks-empty-title">`
- `.indeks-empty__kicker`: `Lemari Indeks Kosong`
- `<h2 id="indeks-empty-title" class="indeks-empty__title">Belum ada kategori.</h2>`
- `.indeks-empty__text`: `Tambahkan kategori pertama agar produk toko bisa dikelompokkan.`
- Link `.indeks-btn.indeks-btn--accent` ke `route('admin.categories.create')` teks `Tambah Kategori`.
- Tidak ada `.indeks-grid`, `.indeks-drawer`, atau `.indeks-pager`.

**State B — `$categories->isEmpty()` dan `$categories->total() > 0` (halaman di luar jangkauan)**
- `<section class="indeks-empty indeks-empty--range" aria-labelledby="indeks-empty-title">`
- `.indeks-empty__kicker`: `Halaman Kosong`
- `<h2 id="indeks-empty-title" class="indeks-empty__title">Halaman ini tidak berisi kategori.</h2>`
- `.indeks-empty__text`: `Kembali ke halaman pertama untuk melihat kartu kategori yang tersedia.`
- Link `.indeks-btn.indeks-btn--ink` ke `route('admin.categories.index')` teks `Ke halaman pertama`.
- Jangan menampilkan `Belum ada kategori.` pada state ini.

**State C — ada data**
```blade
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
```
Ketentuan markup kartu:
- Semua output dinamis wajib `{{ ... }}` (tanpa `{!! !!}`); `aria-label`/`data-category-name` otomatis ter-escape.
- `class="indeks-card"` harus persis (tanpa kelas tambahan pada atribut `class` yang sama) agar tes hitung kartu stabil.
- Nomor kartu memakai ID kategori dipad 3 digit (`str_pad((string) $category->id, 3, '0', STR_PAD_LEFT)`); ID ≥1000 tampil apa adanya.
- Deskripsi dipotong 140 karakter dengan `Str::limit` (menambah `...`); jika `description` null/string kosong/spasi saja (`filled()` false) tampil `Belum ada deskripsi.`.
- `products_count` adalah atribut hasil `withCount('products')` (produk non-soft-deleted); jangan panggil `$category->products`.
- Link Edit route `admin.categories.edit`; form hapus route `admin.categories.destroy` + `@csrf` + `@method('DELETE')`; tombol submit teks `Hapus`. Tidak ada aksi lain.
- `class="indeks-delete-form"` + `data-category-name` + `onsubmit` fallback wajib di tiap form hapus.

**Partial pagination** `resources/views/admin/categories/_pagination.blade.php`:
```blade
@if ($paginator->hasPages())
    <nav class="indeks-pager" aria-label="Navigasi halaman kategori">
        <p class="indeks-pager__info">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }} &middot; {{ $paginator->total() }} kategori</p>
        <ul class="indeks-pager__list">
            <li>
                @if ($paginator->onFirstPage())
                    <span class="indeks-pager__link is-disabled" aria-disabled="true">&lsaquo; Sebelumnya</span>
                @else
                    <a class="indeks-pager__link" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya">&lsaquo; Sebelumnya</a>
                @endif
            </li>
            @foreach ($paginator->linkCollection()->slice(1, -1) as $link)
                <li>
                    @if ($link['url'] === null)
                        <span class="indeks-pager__link indeks-pager__ellipsis" aria-hidden="true">...</span>
                    @elseif ($link['active'])
                        <span class="indeks-pager__link is-current" aria-current="page" aria-label="Halaman {{ $link['label'] }}">{{ $link['label'] }}</span>
                    @else
                        <a class="indeks-pager__link" href="{{ $link['url'] }}" aria-label="Halaman {{ $link['label'] }}">{{ $link['label'] }}</a>
                    @endif
                </li>
            @endforeach
            <li>
                @if ($paginator->hasMorePages())
                    <a class="indeks-pager__link" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya">Berikutnya &rsaquo;</a>
                @else
                    <span class="indeks-pager__link is-disabled" aria-disabled="true">Berikutnya &rsaquo;</span>
                @endif
            </li>
        </ul>
    </nav>
@endif
```
Tidak memakai class `.stock-pager*`, tidak memakai `$paginator->links()`.

**Dialog (satu kali, di akhir `.indeks-page`, di luar semua form hapus)**
```blade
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
```
Dialog **selalu** dirender sekali (baik ada data, kosong, maupun out-of-range). Tombol `Batal` submit form `method="dialog"` native (menutup tanpa menghapus); tombol `Ya, hapus` `type="button"` ditangani JS. Jangan menaruh dialog di dalam form hapus.

**Teks/atribut yang wajib muncul (kontrak copy)**
`Buku Indeks Toko`, `Indeks Kategori`, `Tambah Kategori`, `Kartu Kategori`, `Daftar Indeks`, `Jumlah produk`, `Slug`, `Edit`, `Hapus`, `Kartu #`, `Belum ada deskripsi.`, `Belum ada kategori.`, `Lemari Indeks Kosong`, `Halaman Kosong`, `Halaman ini tidak berisi kategori.`, `Ke halaman pertama`, `Halaman {x} dari {y}`, `kategori`, `Sebelumnya`, `Berikutnya`, `Konfirmasi Hapus`, `Hapus kategori ini?`, `Ya, hapus`, `Batal`, `Periksa kembali isian berikut:`, `onsubmit="return confirm('Hapus kategori ini?');"`, `id="indeks-delete-dialog"`, `data-indeks-dialog-name`, `data-indeks-dialog-confirm`, `data-indeks-dialog-cancel`.

### 5.4 Kontrak CSS (`public/css/admin-categories.css`)

- File CSS statis polos. **Semua selector diawali `.indeks-`** (termasuk `.indeks-head ...`, `.indeks-page ...`, `.indeks-dialog`, `.indeks-dialog::backdrop`). Dilarang `html`, `body`, `*`, `:root`, `:where(...)` global, `@import`, `url(`, `@font-face`, `@media print`.
- **Warna**: hanya `var(--token)` dari `base.css` (daftar §3) dan **`rgba(27, 27, 27, <alpha>)`** untuk tinta/transparansi. Dilarang hex (`#...`), `rgb(`/`hsl(` lain, nama warna literal. Gradient hanya dari token (mis. `linear-gradient(180deg, var(--color-indigo-900), var(--color-indigo-700))`). Semua `rgba` harus persis berawalan `rgba(27, 27, 27,`.
- **Dilarang**: `!important`, `overflow-x`, `backdrop-filter`, animasi `infinite`, `transition: all`, `animation-name` di luar daftar keyframe, keyframe duplikat/lebih dari 7, `animation-iteration-count`.
- **Keyframe: tepat 7**, nama persis:
  1. `indeks-head-in` (opacity + translateY)
  2. `indeks-stamp-in` (opacity + rotate/scale)
  3. `indeks-rule-in` (opacity + scaleX)
  4. `indeks-card-in` (opacity + translateY)
  5. `indeks-pager-in` (opacity + translateY)
  6. `indeks-dialog-in` (opacity + translateY/scale)
  7. `indeks-backdrop-in` (opacity saja)
  Setiap blok keyframe hanya memakai properti `opacity` dan/atau `transform`; hanya `from`/`to` (boleh `0%`/`100%`); tidak ada properti lain di dalam keyframe. Semua durasi/`animation-duration`/`transition-duration` dalam `ms` dan **≤500 ms**; easing `var(--ease-out)` atau `ease-out`; `fill-mode: both`.
- **Stagger kartu**: animasi `indeks-card-in` pada `.indeks-item` (bukan `.indeks-card`), durasi 320ms; delay `:nth-child(1)`…`:nth-child(10)` bertahap 40ms, 75ms, 110ms, 145ms, 180ms, 215ms, 250ms, 285ms, 320ms, 355ms (semua ≤500ms); item ke-11+ tanpa delay tambahan (tetap animasi). Hover lift pada `.indeks-card` (`transform: translateY(-3px) rotate(-0.35deg)`) + bayangan offset; `.indeks-item` yang memegang animasi sehingga hover tidak bentrok dengan `fill-mode: both`.
- **Header** (di luar `.admin-content`): `.indeks-head` flex wrap, align-items flex-end, justify-content space-between, gap 12px 18px; animasi `indeks-head-in 360ms var(--ease-out) both`. `.indeks-kicker` merah slab 700 11px uppercase tracking; `.indeks-title` 800 `clamp(34px, 6vw, 48px)/0.92` display uppercase ink; `.indeks-meta` 13px UI ink-soft. `.indeks-head__side` flex wrap align-center gap 10–12px. `.indeks-stamp` border 2px accent-red + outline 1px accent-red offset -5px, teks accent-red slab 800 17px uppercase tracking, rotate -3deg, animasi `indeks-stamp-in 380ms var(--ease-out) 90ms both`. (Spesifisitas: `.indeks-head .indeks-title`, dst. agar aman dari `.admin-pagehead h2`/global.)
- **Tombol/aksi** (di dalam `.admin-content`): gunakan selector minimal 2 class, mis. `.indeks-page .indeks-btn`, `.indeks-page .indeks-btn[type="submit"]`, `.indeks-page .indeks-action`, `.indeks-page .indeks-action[type="submit"]` untuk mengalahkan `.admin-content button[type="submit"]` tanpa `!important`. Semua tombol/link aksi `min-height: 44px`; border 2px ink; radius `var(--radius-label)`; font display 700 12px uppercase tracking; transisi hanya properti eksplisit (transform/opacity/background-color/color/box-shadow), durasi ≤180ms. Varian: `.indeks-btn--accent` (oranye/ink), `.indeks-btn--ink` (ink/paper-light), `.indeks-btn--ghost` (paper-light/ink), `.indeks-btn--danger` (merah/label-text), `.indeks-action--edit` (indigo/ink), `.indeks-action--danger` (merah/ink). Hover lift/translateY(-1px), active translateY(1px); fokus memakai `:focus-visible` base (jangan `outline: none` tanpa pengganti).
- **Alert**: `.indeks-alert` border 2px ink, border-left 8px accent-red, background paper-light, box-shadow 4px; `.indeks-alert__title` display 700 13px uppercase; `.indeks-alert__list` list disc padding-left 20px font UI 14px. `.indeks-page > .notice { margin: 0; }` agar jarak flash mengikuti gap grid.
- **Drawer**: `.indeks-page` grid gap 18px min-width 0. `.indeks-drawer` position relative, border 2px ink, background paper-light, box-shadow 6px 6px rgba tinta 0.14, min-width 0. `::before` garis oranye atas (height 5–6px, kiri/kanan -2px, `transform-origin: left center`, animasi `indeks-rule-in 400ms var(--ease-out) 80ms both`). `.indeks-drawer__head` flex wrap center justify-between gap, padding 16–18px, border-bottom 2px ink; `.indeks-drawer__title` display 800 24px uppercase. `.indeks-grid` list-style none, margin 0, padding 14–16px, display grid, grid-template-columns 1fr, gap 14–16px, min-width 0.
- **Kartu**: `.indeks-item` min-width 0. `.indeks-card` height 100%, display grid, grid-template-rows auto 1fr auto, border 2px ink, background paper-light, color ink, box-shadow 4px 4px rgba tinta 0.14, transition transform/box-shadow `var(--dur-fast)`. `.indeks-card__top` flex wrap/nowrap align-center justify-between gap 8px, padding 12px 14px, border-bottom 2px ink, background gradient indigo-900→indigo-700, color label-text. `.indeks-card__no` slab 700 11px uppercase tracking warna accent-yellow. `.indeks-card__count` flex align baseline gap 6px, background accent-yellow, color ink, border 2px ink, border-radius `var(--radius-label)`/pill, padding 5px 9px, margin 0; `.indeks-card__count-label` slab 700 9px uppercase tracking; `.indeks-card__count-value` display 800 18px/1. `.indeks-card__body` padding 16px 18px, display grid, gap 10px, min-width 0. `.indeks-card__name` display 800 `clamp(24px, 3vw, 30px)/1` uppercase, overflow-wrap anywhere, margin 0 (selector `.indeks-card .indeks-card__name` untuk mengalahkan `.admin-content h3`). `.indeks-card__slug` flex wrap align-center gap 6–8px, margin 0; label slab 700 9px uppercase tracking accent-red/ink-soft; code `font-family: var(--font-ui)`, font-size 13px, font-weight 500/600, color ink-soft, background paper, border 1px dashed rgba tinta 0.3, padding 3px 7px, overflow-wrap anywhere. `.indeks-card__note` margin 0, font UI 14px/1.5 ink-soft, overflow-wrap anywhere; `.indeks-card__note-empty` font-style italic? boleh, color ink-soft. `.indeks-card__foot` border-top 1px dashed rgba tinta 0.18, padding 12px 14px, background rgba tinta 0.04, display flex justify-content flex-end. `.indeks-card__actions` display flex flex-wrap gap 8px width 100%; `.indeks-action` flex 1 1 110px, justify-content center. `.indeks-delete-form` display flex flex 1 1 110px margin 0; tombol submit lebar 100%. Semua teks panjang `overflow-wrap: anywhere`; tidak boleh ada `white-space: nowrap` pada nama/slug/deskripsi.
- **Empty state**: `.indeks-empty` border 2px ink, background paper-light, box-shadow 6px 6px rgba tinta 0.14, padding `clamp(28px, 6vw, 56px) 20px`, display grid justify-items center gap 12px, text-align center, position relative; garis/aksen oranye atas via `::before` (tanpa overflow horizontal negatif di luar padding viewport); `.indeks-empty__kicker` slab 700 11px uppercase tracking accent-red; `.indeks-empty__title` display 800 `clamp(24px, 4vw, 34px)/1.05` uppercase max-width 24ch; `.indeks-empty__text` UI 14px/1.5 ink-soft max-width 46ch; link tombol `.indeks-btn`.
- **Pager**: `.indeks-pager` flex wrap align-center justify-between gap 10px 16px, min-width 0, animasi `indeks-pager-in 280ms var(--ease-out) 130ms both`. `.indeks-pager__info` margin 0, slab 700 11px uppercase tracking ink-soft. `.indeks-pager__list` flex wrap align-center gap 6px, list-style none, margin 0, padding 0, min-width 0. `.indeks-pager__link` inline-flex center min-width 42px min-height 42px padding 6px 10px border 2px ink background paper-light color ink font display 700 12px uppercase; `[href]:hover` background accent-yellow; `.is-current` background indigo-900 color label-text; `.is-disabled` border rgba tinta 0.25, background rgba tinta 0.04, color ink-soft; `.indeks-pager__ellipsis` min-width 24px, border-color transparent, background transparent.
- **Dialog**: `.indeks-dialog` `width: min(92vw, 460px); max-width: 460px; max-height: calc(100vh - 32px); margin: auto; padding: 0; border: 3px solid var(--color-ink); border-radius: 0; background: var(--color-paper-light); color: var(--color-ink); box-shadow: 8px 8px 0 rgba(27, 27, 27, 0.3); overflow-y: auto;`. `.indeks-dialog:not([open]) { display: none; }`; `.indeks-dialog[open]` animasi `indeks-dialog-in 220ms var(--ease-out) both`; `.indeks-dialog::backdrop` background `rgba(27, 27, 27, 0.58)` + animasi `indeks-backdrop-in 200ms var(--ease-out) both`. `.indeks-dialog__panel` display grid gap 10px padding 22px border-top 6px solid accent-orange background paper-light. `.indeks-dialog__kicker` accent-red slab; `.indeks-dialog__title` display 800 28px uppercase; `.indeks-dialog__text` UI 14px/1.5 ink-soft, `strong` ink + overflow-wrap; `.indeks-dialog__hint` UI 12px/1.45 ink-soft, border-left 3px solid accent-orange, padding-left 10px; `.indeks-dialog__actions` flex wrap justify-end gap 10px. Jangan mengubah body/document element atau mengunci scroll global.
- **Override admin.css**: semua aturan elemen di dalam `.admin-content` memakai `.indeks-page ...` (≥2 class) untuk `h2`/`h3`/`p`/tombol; aturan header memakai `.indeks-head ...`; tanpa `!important`.
- **Responsif (mobile-first)**:
  - Default: `.indeks-grid` 1 kolom; `.indeks-head` wrap; kartu penuh; tidak ada lebar tetap yang melebihi viewport; `min-width: 0` pada root/grid/item/card/body.
  - `@media (min-width: 760px)`: `.indeks-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }`; grid gap 18px; padding drawer 18px.
  - `@media (min-width: 1024px)`: drawer padding/grid gap 20–22px; body card padding 18px 22px; drawer head padding 18px 22px.
  - `@media (max-width: 520px)`: `.indeks-head__side` memenuhi lebar, CTA dapat membesar; `.indeks-pager` flex-direction column align-items stretch; `.indeks-pager__list` justify-content center; grid gap 12–14px, drawer padding lebih rapat.
  - `@media (max-width: 480px)`: `.indeks-page` gap 14px; card top wrap; body/foot padding 12–14px; `.indeks-dialog { width: calc(100vw - 24px); max-width: none; }`; panel padding 16px; title 24px; dialog actions column stretch dan tombol lebar 100%; `.indeks-action` min-height 44px.
- **Reduced motion**: blok `@media (prefers-reduced-motion: reduce)` **paling akhir** di file, datar (satu level), tanpa aturan CSS lain setelahnya. Matikan `animation: none; transition: none;` pada `.indeks-head`, `.indeks-stamp`, `.indeks-drawer::before`, `.indeks-item`, `.indeks-pager`, `.indeks-dialog[open]`, `.indeks-dialog::backdrop`, tombol/aksi; matikan transform hover/active (`.indeks-card:hover`, tombol/aksi hover/active → `transform: none`). Tanpa `!important`.
- **Target performa**: satu file CSS statis (tanpa base64/gambar/font), tanpa loop, hanya properti compositor untuk animasi; tidak ada dekorasi yang memicu reflow berulang.

### 5.5 Kontrak JS (`public/js/admin-categories.js`)

- ES5 murni dibungkus `(function () { 'use strict'; ... }());`. **Dilarang**: `=>`, `const`, `let`, template literal/backtick, `class`, `fetch`, `XMLHttpRequest`, `.innerHTML`, `console.*`, `form.requestSubmit`, `Array.from`, `NodeList.forEach`, optional chaining, spread/rest, `async`/`await`, default parameter.
- File dimuat `defer`; jalan saat dieksekusi (DOM sudah siap). Cek:
  ```js
  var root = document.querySelector('[data-indeks-root]');
  var dialog = document.getElementById('indeks-delete-dialog');
  if (!root || !dialog || typeof dialog.showModal !== 'function') { return; }
  var forms = document.querySelectorAll('form.indeks-delete-form');
  if (!forms.length) { return; }
  ```
- Deteksi dukungan **sebelum** mengikat/menghapus `onsubmit`; jika `showModal` tidak ada, `return` dan biarkan fallback inline `onsubmit="return confirm('Hapus kategori ini?');"` bekerja. Jangan pernah memanggil `removeAttribute('onsubmit')` sebelum lolos deteksi.
- Ambil `nameTarget = dialog.querySelector('[data-indeks-dialog-name]')`, `confirmButton = dialog.querySelector('[data-indeks-dialog-confirm]')`; simpan `pendingForm = null`, `lastTrigger = null`.
- Untuk tiap form (`for (var i = 0; i < forms.length; i++)`):
  1. `forms[i].removeAttribute('onsubmit');`
  2. Tambah listener `submit`: `event.preventDefault(); pendingForm = this; lastTrigger = event.submitter || this.querySelector('button[type="submit"]');`
  3. Isi `nameTarget.textContent = this.getAttribute('data-category-name') || 'ini';` (hanya `textContent`, bukan `innerHTML`).
  4. Jika `!dialog.open`, panggil `dialog.showModal()`.
- Tombol konfirmasi (`confirmButton` listener `click`):
  - `var formToSubmit = pendingForm; pendingForm = null;`
  - Jika `dialog.open`, `dialog.close('confirm');`
  - Jika `formToSubmit`, panggil `formToSubmit.submit();` (native submit, bukan `requestSubmit`; `onsubmit` sudah dihapus sehingga tidak ada konfirmasi kedua).
- Klik backdrop: listener `click` pada `dialog`; jika `event.target === dialog`, `dialog.close('cancel')` (klik di dalam panel tidak menutup).
- Event `cancel` dialog: `pendingForm = null;` (Esc ditangani native).
- Event `close` dialog: `pendingForm = null;` lalu jika `lastTrigger && typeof lastTrigger.focus === 'function'` → `lastTrigger.focus(); lastTrigger = null;`. Fokus kembali ke tombol pemicu; `Batal` ditutup native oleh form `method="dialog"` lalu event `close` mengembalikan fokus.
- Tidak ada AJAX, storage, timer, manipulasi DOM item/tabel, atau perubahan body scroll. Semua ID/atribut yang diikat wajib ada di markup §5.3: `#indeks-delete-dialog`, `form.indeks-delete-form`, `data-category-name`, `[data-indeks-dialog-name]`, `[data-indeks-dialog-confirm]`; `data-indeks-dialog-cancel` ada untuk tombol Batal.

### 5.6 Struktur View Final (`resources/views/admin/categories/index.blade.php`)

Urutan render:
```blade
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-categories.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/admin-categories.js') }}" defer></script>
@endpush

<x-app-layout>
    <x-slot name="header">
        {{-- .indeks-head ... (tanpa root .indeks-page) --}}
    </x-slot>

    <div class="indeks-page" data-indeks-root>
        {{-- flash --}}
        {{-- alert error lokal bila $errors->any() --}}
        {{-- salah satu: State A kosong, State B out-of-range, State C drawer + grid + pagination --}}
        {{-- dialog global sekali --}}
    </div>
</x-app-layout>
```
File saat ini tracked bersih; rewrite total boleh (bukan append). Jangan menambah `wire:`, Alpine `x-data`, atau handler `onclick`/`onchange` lain; satu-satunya inline handler adalah `onsubmit` fallback pada form hapus. Jangan panggil relasi model. Jangan ubah create/edit.

### 5.7 Kontrak Tes (`tests/Feature/Admin/AdminCategoriesPageFrontendTest.php`)

Pakai `RefreshDatabase`, helper `admin(): User` seperti `AdminCategoryTest` (`User::factory()->create(['role' => UserRole::ADMIN])`), `actingAs($admin)`. Ikuti gaya nama method `test_...` dan assertion PHPUnit/Laravel. **Sembilan method** (total file = 9):

1. `test_index_page_loads_only_category_index_assets` — GET `route('admin.categories.index')` sebagai admin → 200; lihat `css/admin-categories.css` dan `js/admin-categories.js`; tidak lihat `css/admin-products.css`, `js/admin-products.js`, `css/admin-product-edit.css`, `js/admin-product-edit.js`, `js/retro.js`, `@vite`, `cdn.jsdelivr`, `cdnjs`, `unpkg`; GET halaman admin lain (mis. `admin.products.index` atau `admin.dashboard`) tidak memuat `admin-categories.css`/`admin-categories.js`.
2. `test_category_assets_exist_and_script_is_es5` — `public_path('css/admin-categories.css')` dan `public_path('js/admin-categories.js')` ada dan tidak kosong; baca JS: tidak mengandung `=>`, `const `, `let `, backtick, `class `, `fetch(`, `XMLHttpRequest`, `.innerHTML`, `console.`, `requestSubmit`, `async `, `await `; JS memuat `indeks-delete-dialog`, `indeks-delete-form`, `showModal`, `removeAttribute('onsubmit')`, `.submit()`; CSS memuat `.indeks-`.
3. `test_index_shows_identity_cards_and_category_data` — buat `Aksesori` (slug `aksesori`, description `Pelengkap gaya.`) dan `Kaos Polos` (slug `kaos-polos`, description null) + 2 produk aktif di Kaos Polos + 1 produk soft-deleted di Kaos Polos; GET index → 200; lihat `Buku Indeks Toko`, `Indeks Kategori`, `Tambah Kategori`, `Kartu Kategori`, `Daftar Indeks`, `Jumlah produk`, `Kartu #` + ID terpad 3 digit, kedua nama/slug, `Pelengkap gaya.`, `Belum ada deskripsi.`, `Edit`, `Hapus`, `class="indeks-card"` (2 kartu), link edit `route('admin.categories.edit', $category)`, action destroy; urutan nama A–Z (`assertSeeInOrder`); `assertViewHas('categories', fn ($c) => $c->total() === 2)` dan pastikan `products_count` Kaos Polos = 2 (produk terhapus tidak dihitung; dapat dicek lewat item paginator/HTML count) tanpa query lazy.
4. `test_index_empty_state_and_out_of_range_page` — tanpa kategori: GET index → lihat `Lemari Indeks Kosong`, `Belum ada kategori.`, teks ajakan, CTA `Tambah Kategori` + `route('admin.categories.create')`, tidak ada `indeks-grid`/`indeks-drawer`/`indeks-pager`; lalu buat 11 kategori (nama unik berurutan) dan GET `route('admin.categories.index', ['page' => 99])` → 200, lihat `Halaman Kosong`, `Halaman ini tidak berisi kategori.`, `Ke halaman pertama`, `route('admin.categories.index')`; tidak lihat `Belum ada kategori.`, `Kartu #`, `class="indeks-card"`.
5. `test_index_escapes_category_fields_and_limits_description` — kategori bernama `Kaos <b>Spesial</b> & "Co"` dan deskripsi `<script>alert(1)</script> ` + 30×`catatan ` + `AKHIR-DESKRIPSI`; GET index: tidak lihat substring mentah `<script>alert(1)</script>` dan `<b>Spesial</b>`; lihat versi ter-escape `&lt;script&gt;alert(1)&lt;/script&gt;` dan `&lt;b&gt;Spesial&lt;/b&gt;`; `data-category-name` ter-escape (kutip `&quot;`); `AKHIR-DESKRIPSI` tidak tampil (terpotong 140 karakter); teks `...` tampil; tidak ada error 500.
6. `test_index_renders_custom_pagination_with_category_copy` — buat 12 kategori bernama `Kategori 01`…`Kategori 12` (slug unik); GET halaman 1: lihat `Halaman 1 dari 2`, `12 kategori`, `Berikutnya`, `aria-current="page"`, link `?page=2`; jumlah kartu `substr_count($html, 'class="indeks-card"') === 10`; tidak ada `stock-pager`. GET halaman 2: lihat `Halaman 2 dari 2`, 2 kartu, link `Halaman sebelumnya`/`?page=1`, `Sebelumnya`, `Berikutnya` berstatus disabled, tidak ada `stock-pager`.
7. `test_index_has_retro_delete_dialog_and_native_fallback` — buat 1 kategori; GET index: `substr_count($html, 'id="indeks-delete-dialog"') === 1`; lihat `class="indeks-dialog"`, `aria-labelledby="indeks-delete-title"`, `form method="dialog"`, `data-indeks-dialog-name`, `data-indeks-dialog-confirm`, `data-indeks-dialog-cancel`, `Batal`, `Ya, hapus`; lihat `class="indeks-delete-form"`, `data-category-name="..."`, `onsubmit="return confirm('Hapus kategori ini?');"` tepat 1; tidak ada `confirm(` lain di HTML.
8. `test_index_displays_flash_after_delete_success_and_protected_error` — kategori A + produk (boleh soft-deleted) dan kategori B kosong; sebagai admin DELETE A lalu ikuti redirect: GET index 200, lihat `.notice--error` dan teks `Kategori tidak bisa dihapus karena masih memiliki produk (termasuk produk yang sudah dihapus).`, A masih ada di DB; DELETE B lalu ikuti redirect: lihat `.notice--success` dan `Kategori berhasil dihapus.`, B tidak ada di DB.
9. `test_category_css_contract_responsive_and_forbidden` — baca CSS; strip komentar; hitung `@keyframes` tepat 7 dengan nama persis §5.4 (sort dibandingkan); tiap blok keyframe hanya properti `opacity`/`transform`; semua nilai `(\d+(?:\.\d+)?)ms` ≤ 500; ada `grid-template-columns: repeat(2, minmax(0, 1fr))`; ada `@media (min-width: 760px)`, `@media (min-width: 1024px)`, `@media (max-width: 520px)`, `@media (max-width: 480px)`; ada `.indeks-dialog[open]`, `.indeks-dialog::backdrop`, `content`/`attr` tidak wajib; `@media (prefers-reduced-motion: reduce)` adalah blok terakhir dan datar (regex akhir `@media\s*\(prefers-reduced-motion:\s*reduce\)\s*\{\s*(?:[^{}]+\{[^{}]*\}\s*)+\}\s*$`); tidak ada `!important`, `overflow-x`, `backdrop-filter`, `infinite`, `@import`, `url(`, `@font-face`, `@media print`, `transition: all`; tidak ada hex `#[0-9a-fA-F]{3,8}`; setelah semua `rgba(27, 27, 27, ...)` dihapus tidak tersisa `rgb(`/`rgba(`/`hsl(`; setelah blok keyframe dan prelude `@media` dihapus, tiap selector (split koma) diawali `.indeks-`; tidak ada `.stock-`, `.pform-`, `.cat-strip` di CSS.

Baseline total: 196 + 9 = **205 passed**. Jika tes existing gagal karena teks/atribut hilang, perbaiki view agar kontrak existing tetap ada; **jangan mengubah tes existing**.

## 6. Daftar Task

Kerjakan berurutan. Tiap task selesai hanya jika kriteria selesai dan verifikasi dijalankan. Jangan commit.

### T1 — Siapkan baseline & baca referensi
- **Prasyarat**: tidak ada.
- **File**: baca `AGENTS.md`, `CHECKPOINT.md`, `routes/web.php`, `app/Http/Controllers/Admin/CategoryController.php`, `app/Http/Requests/Admin/CategoryRequest.php`, `app/Models/Category.php`, `app/Models/Product.php`, `resources/views/admin/categories/{index,create,edit}.blade.php`, `resources/views/layouts/{app,navigation}.blade.php`, `resources/views/admin/partials/{flash,errors}.blade.php`, `public/css/{base,admin,admin-products}.css`, `public/js/admin-products.js`, `resources/views/admin/products/{index,_pagination}.blade.php`, `tests/Feature/Admin/AdminCategoryTest.php`, `tests/Feature/FrontendAssetsTest.php`, `plans/design-spec-retro-merch-store.md`, `plans/PLAN-09-ADMIN-PRODUCTS-PAGE-RETRO.md`, `plans/PLAN-10-ADMIN-PRODUCT-EDIT-PAGE-RETRO.md`.
- **Langkah**: catat token `base.css`, fallback `admin.css` yang mengenai elemen konten, perilaku `withCount` + soft delete + destroy, dan pola eselon tes. Pastikan prefix `.indeks-` belum dipakai. Jangan mengubah file.
- **Kriteria selesai**: baseline dan kontrak dipahami; tidak ada file berubah.
- **Verifikasi**: `php artisan test` → `Tests: 196 passed`; `git status --short` mencatat dirty tree existing (PLAN-01–10) dan tidak ada file yang di-reset/stash.
- **Risiko**: memakai angka `AGENTS.md` 155 → salah target; gunakan baseline aktual 196.

### T2 — Tulis CSS `public/css/admin-categories.css` [BARU]
- **Prasyarat**: T1.
- **File**: `public/css/admin-categories.css` [BARU].
- **Langkah**: tulis CSS sesuai §5.4: root/header/stempel/tombol/alert/drawer/grid/kartu/empty/pager/dialog/keyframe (7)/media/min-width 760 & 1024/max-width 520 & 480/reduced-motion terakhir. Pastikan semua selector berawalan `.indeks-`, warna hanya token + `rgba(27, 27, 27, ...)`, tanpa hex/`!important`/`overflow-x`/`backdrop-filter`/`infinite`/`transition: all`, dan selector tombol di konten memakai `.indeks-page ...` agar menang dari `admin.css`.
- **Kriteria selesai**: file ada; kontrak §5.4 terpenuhi; tidak ada file lain tersentuh.
- **Verifikasi**: jalankan pemeriksaan PowerShell:
  - `(Select-String -Path public/css/admin-categories.css -Pattern '@keyframes' -AllMatches).Matches.Count` → `7`.
  - `Select-String -Path public/css/admin-categories.css -Pattern '!important|overflow-x|backdrop-filter|infinite|@import|url\(|@font-face|@media print|transition:\s*all|#[0-9a-fA-F]{3,8}'` → tidak ada match.
  - `Select-String -Path public/css/admin-categories.css -Pattern 'rgb\(|hsl\(|rgba\((?!27, 27, 27,)'` → tidak ada match.
  - `git diff --check` → bersih.
- **Risiko**: selector kalah dari `.admin-content button[type=submit]` → naikkan ke `.indeks-page .indeks-...`; hover transform konflik dengan fill animation → animasi di `.indeks-item`, hover di `.indeks-card`; `@media` reduced motion tidak terakhir → pindahkan ke akhir.

### T3 — Tulis JS `public/js/admin-categories.js` [BARU]
- **Prasyarat**: T2 (urutan disarankan).
- **File**: `public/js/admin-categories.js` [BARU].
- **Langkah**: tulis IIFE ES5 strict sesuai §5.5: cek root/dialog/`showModal`/forms; loop form; `removeAttribute('onsubmit')` hanya setelah dukungan `showModal` terdeteksi; listener submit (preventDefault, isi `textContent`, `showModal`); klik konfirmasi (`pendingForm` disimpan, `dialog.close`, `form.submit()`); klik backdrop; event `cancel`/`close`; fokus kembali ke `lastTrigger`. Tanpa sintaks ES6/fetch/XHR/innerHTML/console/requestSubmit.
- **Kriteria selesai**: file ada; ES5; perilaku §5.5 lengkap; fallback native tidak dihapus bila `showModal` tidak didukung.
- **Verifikasi**: `node --check public/js/admin-categories.js` → exit 0; `Select-String -Path public/js/admin-categories.js -Pattern '=>|\bconst\b|\blet\b|`|\bfetch\(|XMLHttpRequest|innerHTML|console\.|requestSubmit'` → tidak ada match (cek backtick terpisah: `Select-String -Path public/js/admin-categories.js -SimpleMatch ([char]96)` → tidak ada match); `git diff --check`.
- **Risiko**: `event.submitter` tak didefinisikan di browser lama → `var submitter = event.submitter || this.querySelector('button[type="submit"]');`; lupa `removeAttribute` atau memakainya sebelum deteksi → double confirm/fallback rusak.

### T4 — Tulis ulang view index + partial pagination
- **Prasyarat**: T2, T3.
- **File**: `resources/views/admin/categories/index.blade.php` (rewrite), `resources/views/admin/categories/_pagination.blade.php` [BARU].
- **Langkah**: susun view sesuai §5.3/§5.6: push aset di atas `<x-app-layout>`; header slot `.indeks-head`; root `.indeks-page[data-indeks-root]`; flash; alert error lokal; state A/B/C; drawer + grid kartu (data, numbering, deskripsi `Str::limit`, empty note, Edit/Hapus); include partial pagination bila `hasPages()`; dialog global di akhir. Tulis partial persis kontrak §5.3. Jangan include `errors` partial; jangan ubah create/edit/partial flash; jangan memakai `$categories->links()` atau class `.stock-`.
- **Kriteria selesai**: view + partial ada; markup/teks/atribut §5.3 lengkap; `AdminCategoryTest` tetap hijau; tidak ada error Blade.
- **Verifikasi**: `php artisan test --filter=AdminCategoryTest` → 10 method lulus (total filter sesuai existing); `php artisan view:cache` lalu `php artisan view:clear` (opsional, memastikan kompilasi Blade); `git diff --check`.
- **Risiko**: teks `Kategori` hilang → tes existing gagal; `$category->products` memicu lazy loading → jangan akses relasi; lupa `@csrf`/`@method('DELETE')` → hapus 419/405; `data-category-name` tanpa `{{ }}` → XSS.

### T5 — Tulis tes isolasi aset, ES5, dan kontrak CSS [BARU]
- **Prasyarat**: T2, T3, T4 (tes boleh ditulis setelah aset/view siap).
- **File**: `tests/Feature/Admin/AdminCategoriesPageFrontendTest.php` [BARU].
- **Langkah**: buat kelas tes + helper admin; tulis method 1, 2, 9 pada §5.7. Untuk method 9 ikuti ekstraksi keyframe, selector, warna, dan regex reduced-motion di §5.7; strip komentar CSS dulu.
- **Kriteria selesai**: 3 method ada dan hijau; tidak mengubah tes existing.
- **Verifikasi**: `php artisan test --filter=AdminCategoriesPageFrontendTest` → 3 passed; `git diff --check`.
- **Risiko**: regex `rgba`/backdrop terlalu ketat pada teks komentar → strip komentar; ambang durasi `ms` termasuk delay → semua delay ≤500ms; aset palsu dari cache → `RefreshDatabase`.

### T6 — Tulis tes konten, empty state, escaping, dan batas deskripsi
- **Prasyarat**: T5.
- **File**: `tests/Feature/Admin/AdminCategoriesPageFrontendTest.php`.
- **Langkah**: tambah method 3, 4, 5 §5.7. Buat kategori/produk eksplisit (nama/slug/deskripsi tetap), uji 2 produk aktif + 1 soft-deleted, state kosong/`page=99`, escaping nama/deskripsi/atribut, batas 140 + `...`. Jangan mengandalkan urutan atribut HTML atau nama acak faker.
- **Kriteria selesai**: 3 method tambahan hijau (total file 6).
- **Verifikasi**: `php artisan test --filter=AdminCategoriesPageFrontendTest` → 6 passed; `php artisan test --filter=AdminCategoryTest` tetap passed.
- **Risiko**: `assertSee` ter-escape → gunakan `false` untuk substring markup/encoded; `Str::limit` memotong di 140 karakter → `AKHIR-DESKRIPSI` di ujung; route query `?page=99` → `route('admin.categories.index', ['page' => 99])`.

### T7 — Tulis tes pagination, dialog fallback, dan flash
- **Prasyarat**: T6.
- **File**: `tests/Feature/Admin/AdminCategoriesPageFrontendTest.php`.
- **Langkah**: tambah method 6, 7, 8 §5.7. Buat 12 kategori berurutan; cek info halaman, link prev/next, `aria-current`, jumlah kartu via `substr_count($response->getContent(), 'class="indeks-card"')`; cek satu dialog + atribut; cek fallback `onsubmit`; cek flash error untuk kategori berproduk (termasuk soft-deleted) dan flash sukses untuk kategori kosong via `followingRedirects()` atau redirect lalu GET index.
- **Kriteria selesai**: 3 method tambahan hijau (total file 9); tidak mengubah `AdminCategoryTest`.
- **Verifikasi**: `php artisan test --filter=AdminCategoriesPageFrontendTest` → 9 passed; `git diff --check`.
- **Risiko**: paginator `linkCollection()` berbeda label/nomor → assert teks `Halaman 1 dari 2` dan `Berikutnya`, bukan urutan link; delete protected butuh produk dengan `category_id` kategori; flash hanya tampil setelah follow redirect.

### T8 — Pengujian penuh, pembersihan, dan laporan
- **Prasyarat**: T1–T7.
- **File**: tidak ada file baru; hanya verifikasi.
- **Langkah**: jalankan seluruh suite; cek sintaks JS; cek whitespace; tinjau `git diff --stat`/`git status --short` memastikan hanya file target berubah/baru: index.blade.php (modified), `_pagination.blade.php` (baru), `admin-categories.css` (baru), `admin-categories.js` (baru), `AdminCategoriesPageFrontendTest.php` (baru), dokumen rencana ini. Jangan commit. Pastikan `public/css/admin-categories.css` tidak berisi `rgba` selain tinta dan JS tidak berisi sintaks terlarang.
- **Kriteria selesai**: `php artisan test` → **205 passed**, 0 failed; `node --check public/js/admin-categories.js` → exit 0; `git diff --check` → bersih; daftar file sesuai cakupan.
- **Verifikasi (jalankan persis)**:
  - `php artisan test` (harap `Tests: 205 passed`).
  - `node --check public/js/admin-categories.js`.
  - `git diff --check`.
  - `git status --short`.
- **Risiko**: total tes bukan 205 → hitung method (existing 196 + 9 baru), pastikan tidak ada method ter-skip; tes existing gagal karena teks/atribut hilang → perbaiki view, bukan tes existing; file di luar scope berubah → kembalikan hanya file itu tanpa reset working tree penuh.

## 7. Pengujian Akhir

**Normal (harus hijau)**
- `php artisan test`: 196 existing + 9 baru = **205 passed**, 0 failed.
- `php artisan test --filter=AdminCategoriesPageFrontendTest`: 9 passed.
- `php artisan test --filter=AdminCategoryTest`: 10 method existing tetap passed (index 200 + `Kategori`, create/edit/store/update/destroy).
- `node --check public/js/admin-categories.js`: exit 0.
- `git diff --check`: tanpa whitespace error.
- Manual (opsional, server lokal): login admin → `/admin/categories`; cek 320/375/768/1024/1440 px tanpa scroll horizontal; kartu 1 kolom <760 px dan 2 kolom ≥760 px; tombol Tambah/Edit mengarah ke form existing; tombol Hapus membuka dialog, Batal/Esc/klik backdrop menutup, `Ya, hapus` menghapus sekali tanpa konfirmasi kedua; nonaktifkan JS → `confirm()` native tetap muncul; OS reduced motion → tanpa animasi/transform hover; flash sukses/error tampil; pagination halaman 1↔2 berfungsi; `?page=99` menampilkan state halaman kosong.

**Gagal/edge yang harus tertangani**
- Kategori dengan nama/deskripsi mengandung `<`, `&`, kutip → ter-escape di teks, `aria-label`, `data-category-name`; tidak ada XSS.
- Deskripsi panjang >140 karakter → terpotong + `...`, tidak merusak layout; deskripsi kosong/null → `Belum ada deskripsi.`.
- `products_count` 0 pada kategori yang masih punya produk soft-deleted → halaman tetap tampil; hapus ditolak server dan flash error tampil di halaman (copy dialog mengingatkan).
- Halaman `?page=99` saat total >0 → state `Halaman ini tidak berisi kategori.` + `Ke halaman pertama`; tidak ada kartu/pager.
- 0 kategori → state `Belum ada kategori.` + CTA Tambah; dialog tetap dirender (bila dikontrakkan selalu ada).
- 10+ kartu per halaman → grid tetap rapi; animasi stagger item 1–10 tidak meninggalkan kartu tak terlihat (item ke-11+ memakai animasi tanpa delay).
- Viewport 320 px → tidak ada horizontal scroll; nama/slug/deskripsi panjang wrap; dialog `calc(100vw - 24px)`; tombol tetap dapat dijangkau.
- `prefers-reduced-motion: reduce` → semua animasi/transisi mati dan hover transform dinetralkan.

## 8. Risiko dan Rollback

**Risiko**
| Risiko | Dampak | Mitigasi |
|---|---|---|
| Teks `Kategori`/atribut existing hilang | `AdminCategoryTest` gagal | Heading `Indeks Kategori` dipertahankan; jalankan `--filter=AdminCategoryTest` setelah T4 |
| Prefix `.cat-` bentrok dengan `.cat-strip` storefront | Selector/asset tumpang tindih | Gunakan prefix `.indeks-`; tes memastikan tidak ada `.cat-strip` di CSS |
| CSS baru kalah dari fallback `admin.css` | Tampilan ganda/tidak konsisten | Selector `.indeks-page .indeks-...` (≥2 class) untuk konten; `.indeks-head ...` untuk header; tanpa `!important` |
| Header berada di luar `.indeks-page` | Aturan header tidak mengenai | Scope header terpisah `.indeks-head`; tes/markup §5.3 |
| Animasi fill-mode mengunci transform hover | Kartu tidak terangkat saat hover | Animasi di `.indeks-item`; hover transform di `.indeks-card`; reduced motion menetralkan |
| Keyframe >7 atau properti selain opacity/transform | Kontrak motion/performa gagal | Patuhi §5.4; tes method 9 menghitung keyframe/properti/durasi |
| JS ES6/tak sengaja memakai API terlarang | Gagal di browser lama/kontrak | `node --check` + tes string §5.7; ES5 IIFE |
| `onsubmit` dihapus sebelum cek dukungan dialog | Hapus tanpa fallback saat `<dialog>` tidak didukung | Cek `root`, `dialog`, `showModal` dan forms lebih dulu; baru `removeAttribute` |
| Double confirm / submit ganda | Hapus tidak jalan atau dobel | `removeAttribute('onsubmit')` + `form.submit()`; `pendingForm = null` sebelum submit; fokus kembali |
| Lazy loading karena akses relasi | Exception di dev/test | Hanya atribut `name/slug/description/products_count/id`; tidak panggil `$category->products` |
| `products_count` tanpa produk soft-deleted | Admin mengira aman dihapus lalu ditolak | Dialog hint + flash error existing; tidak ubah query/backend |
| Deskripsi XSS / atribut rusak | Celah keamanan / HTML pecah | Semua output `{{ }}`; `Str::limit` sebelum escaping; `data-category-name`/`aria-label` pakai `{{ }}`; JS `textContent` |
| Overflow horizontal di 320 px | Layout rusak | Grid 1 kolom mobile-first, `min-width: 0`, `overflow-wrap: anywhere`, tanpa lebar tetap > viewport; dialog `calc(100vw - 24px)` |
| `$categories->links()` Tailwind dipakai lagi | Pagination tanpa gaya | Wajib partial `_pagination.blade.php`; tes method 6 |
| Total tes salah (AGENTS 155) | Target verifikasi keliru | Baseline aktual 196 → target 205; tes method dihitung |
| Perubahan di luar cakupan (partial/asset/admin lain) | Regresi halaman lain | Hanya rewrite index + 4 file baru; T8 cek `git status`; jangan commit |

**Rollback**
1. Pulihkan hanya `resources/views/admin/categories/index.blade.php` (tracked bersih): `git checkout -- resources/views/admin/categories/index.blade.php` (atau `git restore -- resources/views/admin/categories/index.blade.php`). **Jangan** reset/stash seluruh working tree karena perubahan PLAN-01–10 dan file untracked lain belum di-commit.
2. Hapus tepat 4 file baru: `resources/views/admin/categories/_pagination.blade.php`, `public/css/admin-categories.css`, `public/js/admin-categories.js`, `tests/Feature/Admin/AdminCategoriesPageFrontendTest.php`. Jangan memakai `git clean -fd` (akan menghapus file untracked plan/aset existing).
3. Dokumen rencana ini boleh dipertahankan atau dihapus; tidak memengaruhi aplikasi.
4. Jalankan `php artisan test` → kembali **196 passed**; cek `git status --short` untuk memastikan tidak ada sisa file target.
5. Tidak ada rollback DB/migration karena tidak ada perubahan skema/data/route/controller.

## 9. Asumsi dan Pertanyaan Terbuka

**Asumsi**
- `Admin/CategoryController::index()`, route resource kategori, `CategoryRequest`, model, migration, factory, dan cache tidak berubah selama eksekusi (`routes/web.php:54-61`, `CategoryController.php:12-18`).
- Token CSS yang dipakai benar-benar ada di `public/css/base.css` (daftar §3); bila saat eksekusi nama token berbeda, baca ulang file dan gunakan token existing tanpa menambah hex/`!important`.
- Semua relasi yang dibutuhkan sudah tersedia sebagai atribut hasil query existing (`withCount('products')`); tidak ada lazy load.
- `$categories` adalah `LengthAwarePaginator`; `page` di luar jangkauan menghasilkan `isEmpty()` true dengan `total() > 0`; `_pagination` hanya dirender saat `hasPages()`.
- Browser target modern mendukung `<dialog>`/`showModal`; tanpa JS atau tanpa `showModal`, fallback `confirm()` native bekerja.
- Tes berjalan di SQLite in-memory sesuai `phpunit.xml`; baseline 196 dan target 205; `AGENTS.md` angka 155 basi.
- Copy UI berbahasa Indonesia; daftar copy final ada di §5.3. Nama visual "Buku Indeks Toko" dan label "Indeks Kategori" sudah dikunci oleh user berpedoman design spec retro dan skill frontend-design.
- Prefix kelas `.indeks-` bebas konflik (sudah dicek: `.cat-` terpakai di `storefront.css`).

**Pertanyaan terbuka**: tidak ada yang memblokir. Bila saat eksekusi ditemukan nama token/kolom/test berbeda dari asumsi, ikuti kode aktual dengan tetap mempertahankan perilaku, teks wajib, dan kontrak §5.3–§5.7; jangan menambah package, endpoint, migrasi, atau fitur di luar cakupan tanpa konfirmasi user.
