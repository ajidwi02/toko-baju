# PLAN-09 — Redesign Halaman Daftar Produk Admin (Retro "Buku Stok Toko")

> Dokumen eksekusi untuk junior programmer / model AI kecil.
> Kerjakan task berurutan. Jangan improvisasi di luar dokumen.
> Dokumen ini hanya rencana; jangan mengubah kode sebelum task dikerjakan terpisah.

## 1. Tujuan dan Hasil Akhir

Halaman `GET /admin/products` menjadi halaman retro **"Buku stok toko"**: lembar buku stok di atas shell admin yang sudah ada (topbar gelap, kertas krem, tinta, aksen oranye/kuning/merah), dengan header stempel, toolbar pencarian, tabel ledger yang berubah menjadi kartu bertumpuk di layar kecil, thumbnail produk + fallback inisial, badge status, aksi Edit/Hapus, empty state, pagination khusus, dan dialog konfirmasi hapus beranimasi.

Halaman responsif 320–1440 px, ringan (CSS/JS statis tanpa build tool/package baru), memakai satu rangkaian motion masuk (stempel, lembar, garis, baris bertahap) yang menghormati `prefers-reduced-motion`, serta tidak mengubah logika backend selain eager-load `primaryImage` untuk mencegah N+1.

## 2. Cakupan dan Non-Cakupan

**Termasuk**
- Tulis ulang `resources/views/admin/products/index.blade.php`.
- Partial pagination `resources/views/admin/products/_pagination.blade.php` [BARU].
- `public/css/admin-products.css` [BARU] dan `public/js/admin-products.js` [BARU] (ES5).
- Tambah `@stack('styles')` dan `@stack('scripts')` di `resources/views/layouts/app.blade.php`.
- Eager load `primaryImage` di `app/Http/Controllers/Admin/ProductController.php` (`index` saja).
- Tes fitur `tests/Feature/Admin/AdminProductsPageFrontendTest.php` [BARU].

**TIDAK termasuk**
- Halaman admin lain: `/admin`, `/admin/categories`, `/admin/products/create`, `/admin/products/{id}/edit`, varian, gambar.
- Mengubah `public/css/admin.css`, `base.css`, `storefront.css`, `public/js/retro.js`, `layouts/navigation.blade.php`, `admin/partials/*`.
- Mengubah route, middleware, validasi, `ProductRequest`, method controller selain `index`, logic search, urutan `orderByDesc('created_at')`, jumlah pagination (10), soft delete, atau CSRF.
- Package baru (composer/npm), build tool, `@vite`, Alpine, AJAX, endpoint, migration, atau fitur baru (filter status/kategori, sort kolom, bulk action, statistik).

**Keputusan user yang sudah dikunci**
1. Konsep visual **"Buku stok toko"** (lanjut shell admin + lembar ledger kertas/tinta, bukan katalog gradient penuh).
2. **Tampilkan foto utama produk** + fallback inisial bila tidak ada; eager-load `primaryImage`.
3. **Panel konfirmasi hapus kustom** (`<dialog>`) dengan fallback `confirm()` native.
4. **Aset khusus halaman + `@stack`** di layout admin; halaman admin lain tidak memuat aset ini.

## 3. Kondisi Kode Saat Ini

- `routes/web.php:54-78`: grup `admin` middleware `['auth','admin']`; resource `products` kecuali `show`; route `admin.products.index/create/store/edit/update/destroy`. Jangan diubah.
- `app/Http/Controllers/Admin/ProductController.php:14-29` (`index`): `$search = trim((string) $request->query('q'));` lalu `Product::with('category')->withCount('variants')->when($search !== '', ... where('name','like','%'.$search.'%'))->orderByDesc('created_at')->paginate(10)->withQueryString();` return `view('admin.products.index', compact('products','search'))`. Belum eager-load `primaryImage`; `Model::preventLazyLoading(! app()->isProduction())` aktif di `AppServiceProvider::boot()`, jadi akses relasi tanpa eager load error di dev/test.
- `resources/views/admin/products/index.blade.php` (87 baris): `<x-app-layout>`, `<x-slot name="header">`, class Tailwind (`flex`, `max-w-7xl`, `bg-white`, `rounded-md`, `text-gray-*`, `shadow-sm`, `min-w-full`, dll.), form GET `q`, tabel 7 kolom, `{{ $products->links() }}`, form hapus `onsubmit="return confirm('Hapus produk ini?');"`. Tailwind tidak dikompilasi/dimuat → tampilan tidak terdesign; `admin.css` hanya memberi fallback tabel/input/button.
- `resources/views/layouts/app.blade.php`: title tetap `Admin — Toko Baju Online`; memuat Google Fonts (Barlow Condensed 400–800, Roboto Slab 700), `css/base.css`, `css/admin.css`; belum ada `@stack`. Slot `$header` dibungkus `.admin-pagehead > .admin-pagehead__inner`; konten utama `.admin-content`.
- `public/css/admin.css`: shell `.admin-topbar*`, `.admin-pagehead h2` (32px display), `.admin-content`, fallback `.admin-content table/input/button[type="submit"]`, style dashboard, keyframe `admin-rise`. Jangan diubah. `public/css/base.css`: token `--color-paper`, `--color-paper-light`, `--color-ink`, `--color-ink-soft`, `--color-label-dark`, `--color-label-text`, `--color-accent-red/green/orange/yellow`, `--color-indigo-900`, `--font-display`, `--font-slab`, `--font-ui`, `--radius-pill`, `--ease-out`, `--dur-fast`; utilitas `.visually-hidden`, `.grain`, `.notice*`, `:focus-visible` outline oranye 3px. Jangan diubah.
- `resources/views/admin/partials/flash.blade.php` memakai `.notice` (ada di `base.css`). `admin/partials/errors.blade.php` memakai Tailwind yang tidak dimuat → view baru cukup render blok error lokal `.stock-alert`, jangan include partial errors.
- `app/Models/Product.php`: belongsTo `category`, hasMany `variants`/`images`, hasOne `primaryImage` (`where('is_primary', true)->orderBy('sort_order')`); kolom `name`, `slug`, `price` (int), `weight_gram` (int), `is_active` (bool). URL gambar memakai `Storage::url($image->image_path)` (contoh `resources/views/admin/products/edit.blade.php:68`).
- Tes terkait: `tests/Feature/Admin/AdminProductTest.php` (9 tes), `tests/Feature/FrontendAssetsTest.php` (2 tes), `tests/Feature/AdminAccessTest.php`. Baseline CHECKPOINT 2026-12-21: `php artisan test` = **181 passed**. Working tree kotor dari PLAN-01..08; file yang disentuh plan ini bersih di git. Jangan reset/stash file lain.
- Runtime: PHP 7.4.33, Laravel 8.83, PHPUnit 9.5, Node 24 (untuk tes harness JS). Belum ada selector/class `.stock-`.

## 4. Keputusan Teknis dan Alasan

| Keputusan | Alasan |
|---|---|
| Konsep "Buku stok toko": pagehead stempel + lembar `.stock-ledger` (border tinta, kertas, topbar gelap, garis oranye, tabel ledger, kartu bertumpuk di mobile) | Melanjutkan identitas shell admin/dashboard; terasa seperti buku stok cetak tanpa mengorbankan kepadatan data admin. |
| Aset `admin-products.css` + `admin-products.js` khusus + `@stack` di `layouts/app.blade.php` | Isolasi scope: halaman admin lain tidak berubah dan tidak memuat payload tambahan; meniru pola stack `layouts/shop.blade.php`. |
| Tabel desktop → kartu grid mobile via `data-label` pada `td` (breakpoint 899/900 px) | Tanpa horizontal scroll, semantik tabel tetap di desktop, informasi lengkap di 320 px. |
| Thumbnail via eager-load `primaryImage`, `loading="lazy"`, `width="56" height="56"`, fallback inisial saat relasi null | Cegah N+1 dan CLS; hindari `Storage::exists()` per baris; tanpa `onerror` inline. |
| Pagination partial `.stock-pager`, bukan `$products->links()` | `links()` default merender markup Tailwind tanpa CSS; partial mempertahankan `withQueryString()` dan aksesibilitas. |
| `<dialog>` native + fallback inline `onsubmit confirm()` + `form.submit()` | `<dialog>` memberi focus trap/Esc/backdrop; tanpa JS form tetap dikonfirmasi native; `form.submit()` melewati inline `onsubmit` agar tidak konfirmasi dua kali. |
| Motion CSS-only: tepat 7 keyframe berprefix `stock-`, hanya `transform`/`opacity`, reduced-motion di blok terakhir | Ringan, tanpa loop, deterministik diuji statis; menghormati `prefers-reduced-motion`. |
| Controller hanya menambah `primaryImage` pada `with([...])` | Perubahan backend minimal; search, pagination, urutan, response tetap. |

## 5. Kontrak

### 5.1 Database
Tidak ada perubahan skema/migration/seeder/factory. Query tetap membaca `products`, `categories`, `product_variants` (count), `product_images`.

### 5.2 Endpoint dan Perilaku (tidak berubah)
| Method | URI | Name | Handler | Hasil |
|---|---|---|---|---|
| GET | `/admin/products` | `admin.products.index` | `Admin\ProductController@index` | 200 HTML; guest diarahkan ke login, non-admin 403 |
| GET | `/admin/products/create` | `admin.products.create` | `@create` | 200 (tidak diubah) |
| POST | `/admin/products` | `admin.products.store` | `@store` | redirect edit (tidak diubah) |
| GET | `/admin/products/{product}/edit` | `admin.products.edit` | `@edit` | 200 (tidak diubah) |
| PUT/PATCH | `/admin/products/{product}` | `admin.products.update` | `@update` | redirect edit (tidak diubah) |
| DELETE | `/admin/products/{product}` | `admin.products.destroy` | `@destroy` | redirect index + flash sukses; soft delete (tidak diubah) |

Semua route admin memakai middleware `auth` + `admin` (existing). Query `q` pada GET index: string di-trim; kosong = semua produk; pencarian `LIKE %q%` pada `name`; tanpa hasil = 200 + empty state. Pagination 10/halaman dengan query string dipertahankan. Error existing (403, redirect guest, 419 CSRF, redirect validasi) tidak diubah.

### 5.3 Aset, Layout, Isolasi
- `resources/views/layouts/app.blade.php`: `@stack('styles')` tepat setelah `<link rel="stylesheet" href="{{ asset('css/admin.css') }}">`; `@stack('scripts')` tepat sebelum `</body>`.
- `resources/views/admin/products/index.blade.php` di bagian paling atas (sebelum `<x-app-layout>`) memasang:
  - `@push('styles')` → `<link rel="stylesheet" href="{{ asset('css/admin-products.css') }}">`
  - `@push('scripts')` → `<script src="{{ asset('js/admin-products.js') }}" defer></script>`
- Halaman produk memuat `css/base.css`, `css/admin.css`, `css/admin-products.css`, `js/admin-products.js`; **tidak** memuat `@vite`, `css/auth.css`, `css/orders.css`, `js/retro.js`.
- Halaman admin lain (`/admin`, `/admin/categories`, `/admin/products/create`, `/admin/products/{id}/edit`) **tidak** boleh memuat `css/admin-products.css` atau `js/admin-products.js`.

### 5.4 Kontrak CSS (`public/css/admin-products.css`)

- **Semua selector diawali `.stock-`** (termasuk di dalam `@media` dan pseudo). `dialog.stock-dialog::backdrop` boleh; jangan ada selector global seperti `body`, `table`, `button`, `:root`, `.admin-*`, `.is-*` berdiri sendiri.
- Hanya memakai token `base.css` (`--color-paper`, `--color-paper-light`, `--color-ink`, `--color-ink-soft`, `--color-label-dark`, `--color-label-text`, `--color-indigo-900`, `--color-accent-red`, `--color-accent-green`, `--color-accent-orange`, `--color-accent-yellow`, `--font-display`, `--font-slab`, `--font-ui`, `--radius-pill`, `--ease-out`, `--dur-fast`, `--dur-mid`). Boleh `rgba(27, 27, 27, ...)` untuk bayangan/garis; **tanpa hex mentah**.
- **Larangan CSS:** `@import`, `!important`, `overflow-x`, `backdrop-filter`, `animation: ... infinite`, `parallax`, `@media print`, `url(...)` eksternal, font baru, `@font-face`. Tidak ada `style=""` di Blade.
- **Fitur visual:** `.stock-page` pembungkus konten; `.stock-head` header di dalam `.admin-pagehead__inner` (flex, judul/kicker + stempel); `.stock-kicker` huruf kecil tracking lebar; `.stock-head__title` display condensed; `.stock-stamp` stempel miring bergaris ganda oranye; `.stock-toolbar` kartu kertas dengan border tinta + garis oranye; `.stock-search` form GET; `.stock-search__row` input + tombol; `.stock-btn` varian `--ink`, `--accent` (oranye), `--ghost`, `--danger` (merah) dan `:focus-visible`; `.stock-ledger` lembar ledger border tinta, sudut kecil, bayangan keras; `.stock-table` lebar 100%, header uppercase kecil, garis tiap baris; `.stock-product` flex thumbnail + teks; `.stock-thumb` 56×56 `object-fit: cover`, border tinta, `.stock-thumb--fallback` grid tengah inisial; `.stock-badge` pill dengan teks + titik, `--active` hijau, `--inactive` abu/tinta lembut (tidak hanya warna); `.stock-actions` flex; `.stock-action` link/tombol teks minimal area klik 40px, `--edit` indigo, `--danger` merah; `.stock-empty` state kosong dengan pesan persis `Tidak ada produk yang cocok.`; `.stock-alert` blok error lokal; `.stock-pager` navigasi; `.stock-dialog` modal konfirmasi.
- **Breakpoint wajib ada:** `@media (max-width: 899px)`, `@media (max-width: 520px)`, `@media (max-width: 480px)`, dan `@media (min-width: 900px)` (boleh untuk menyembunyikan label mobile). Di ≤899px: `.stock-table thead` disembunyikan secara visual (`position: absolute` + clip, bukan `display:none` jika ingin tetap a11y—boleh `display:none` untuk header visual), `tbody`, `tr`, `td` jadi block/grid; setiap `td[data-label]::before { content: attr(data-label); }` menampilkan label; baris jadi kartu bertumpuk; tanpa horizontal scroll. Di ≤520px toolbar/search menumpuk vertikal, input penuh; tombol tetap ≥40px. Di ≤480px padding lebih rapat, dialog hampir penuh (`calc(100vw - 24px)`), aksi menumpuk bila perlu. Tidak ada konten terpotong di lebar 320px (`min-width: 0`, `overflow-wrap: anywhere` pada nama panjang).
- **Motion:** tepat **7** `@keyframes` bernama `stock-head-in`, `stock-stamp-in`, `stock-sheet-in`, `stock-rule-in`, `stock-row-in`, `stock-dialog-in`, `stock-backdrop-in`. Hanya menganimasikan `transform`/`opacity`; durasi ≤ 500ms; `stock-row-in` boleh stagger lewat `nth-child` (maks 10 baris); `.stock-dialog[open]` memakai `stock-dialog-in`, `.stock-dialog::backdrop` memakai `stock-backdrop-in`. Tanpa loop.
- **Reduced motion:** blok `@media (prefers-reduced-motion: reduce)` diletakkan paling akhir file; selector berprefix `.stock-` yang relevan diberi `animation: none; transition: none;` (tanpa `!important`), sehingga semua elemen langsung terlihat.
- CSS tidak boleh mengandalkan Tailwind/Breeze utility; tidak mengubah file CSS lain.

### 5.5 Kontrak JS (`public/js/admin-products.js`)

- ES5 IIFE: `(function () { 'use strict'; ... }());`; **tanpa** arrow function, `const`, `let`, template literal, `fetch(`, `XMLHttpRequest`, `console.`, `innerHTML`, `eval`. Boleh `var`, function expression, `document.querySelector`, `addEventListener`, `textContent`.
- Target: semua `form.stock-delete-form` dan satu `<dialog class="stock-dialog" id="stock-delete-dialog">`. Form delete memiliki atribut `data-product-name="{{ $product->name }}"` dan inline fallback `onsubmit="return confirm('Hapus produk ini?');"`.
- Perilaku:
  1. Jika `typeof dialog.showModal !== 'function'`, JS berhenti; form memakai `onsubmit` native (satu konfirmasi).
  2. Saat form delete di-submit: `event.preventDefault()`; simpan form terakhir + tombol pemicu; isi `[data-stock-dialog-name]` dengan `textContent = form.getAttribute('data-product-name') || 'ini'`; panggil `dialog.showModal()` (bila sudah terbuka, update nama tanpa error).
  3. Tombol `[data-stock-dialog-cancel]` menutup dialog tanpa submit. Klik backdrop (`event.target === dialog`) dan tombol Esc (event `cancel`/`close`) menutup tanpa submit; fokus kembali ke tombol pemicu bila memungkinkan.
  4. Tombol `[data-stock-dialog-confirm]` menutup dialog lalu memanggil `pendingForm.submit()` (method native, **bukan** `requestSubmit`) sehingga inline `onsubmit` tidak dipicu dua kali. Tidak ada AJAX; CSRF dan `_method=DELETE` dari form tetap terkirim.
  5. Event `close`/`cancel` selalu membersihkan `pendingForm` dan nama; tidak ada error bila dialog belum didukung.
- Tidak ada handler global lain, tidak menyentuh form pencarian, tidak mengubah URL, tidak ada dependensi eksternal. `defer` dipasang di layout melalui `@push('scripts')`, jadi tidak perlu `DOMContentLoaded` khusus (tetap aman bila dibungkus).

### 5.6 Kontrak Markup / Copy

File `resources/views/admin/products/index.blade.php` (acuan wajib; detail CSS boleh disesuaikan tanpa melanggar kontrak):

```blade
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
```

- Copy yang dipertahankan: `Cari nama produk...`, `Cari`, `Reset`, `Tambah Produk`, `Edit`, `Hapus`, `Aktif`, `Nonaktif`, `Tidak ada produk yang cocok.`, `Hapus produk ini?`, `Rp {{ number_format(...) }}`, `{{ $product->weight_gram }} g`, `{{ $product->variants_count }}`.
- Tidak boleh ada `@include('admin.partials.errors')`, `{{ $products->links() }}`, `@vite`, class Tailwind (`flex`, `px-`, `text-gray-`, `bg-`, `rounded-`, `shadow-`, `max-w-`), atau `style=`.
- Satu-satunya inline handler: `onsubmit="return confirm('Hapus produk ini?');"` pada form delete.

### 5.7 Kontrak Partial Pagination (`resources/views/admin/products/_pagination.blade.php`)

Menerima `$paginator` (LengthAwarePaginator dari `withQueryString()`). Markup memakai `<nav class="stock-pager" aria-label="Navigasi halaman produk">`, info `Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}`, tautan Sebelumnya/Berikutnya (`rel="prev"`/`rel="next"`), `$elements` untuk nomor + elipsis, status aktif `aria-current="page"` pada `<span>` (bukan link), nonaktif memakai `<span aria-disabled="true">`. Semua URL dari `$paginator->previousPageUrl()`, `nextPageUrl()`, dan `$url` (sudah membawa `q`). Tidak boleh memakai `$paginator->links()`; semua class berprefix `stock-`; teks Indonesia.

## 6. Task Berurutan

Kerjakan berurutan. Setiap task harus lulus verifikasinya sebelum lanjut. Jangan menyentuh file di luar daftar.

### T1 — Preflight dan Baseline
- **Prasyarat:** tidak ada.
- **File:** tidak ada perubahan.
- **Langkah:** baca `AGENTS.md`, `plans/PLAN-09-ADMIN-PRODUCTS-PAGE-RETRO.md`, `plans/design-spec-retro-merch-store.md`; cek `git status --short` dan `git diff --stat`; pastikan file target (`layouts/app.blade.php`, `Admin/ProductController.php`, `admin/products/index.blade.php`) tidak sedang diubah orang lain; baca ulang file terkait; jalankan `php artisan test`.
- **Edge:** working tree memang kotor dari PLAN-01..08; jangan reset/stash/commit file lain. Bila baseline bukan 181, catat selisih dan laporkan sebelum lanjut.
- **Done:** baseline tercatat; tidak ada file berubah.
- **Verifikasi:** `php artisan test` → 181 passed; `git status --short` hanya menampilkan perubahan lama + (nanti) file plan ini.
- **Risiko:** menimpa perubahan lain; mitigasi: hanya edit file target dan cek diff sebelum/sesudah.

### T2 — Tambah Stack di Layout Admin
- **Prasyarat:** T1.
- **File:** `resources/views/layouts/app.blade.php`.
- **Langkah:** tambahkan `@stack('styles')` tepat setelah `<link rel="stylesheet" href="{{ asset('css/admin.css') }}">`; tambahkan `@stack('scripts')` tepat sebelum `</body>`. Jangan ubah title, font, shell, atau markup lain.
- **Edge:** halaman tanpa push harus tetap sama persis (stack kosong). Halaman storefront memakai layout lain; jangan sentuh.
- **Done:** kedua stack terpasang di posisi yang benar.
- **Verifikasi:** `php artisan test` → 181 passed (termasuk `FrontendAssetsTest` dan `AdminAccessTest`); cek diff hanya 2 baris tambahan.
- **Risiko:** stack di tempat salah membuat CSS/JS tidak termuat; mitigasi: cek urutan: base → admin → styles, dan scripts sebelum `</body>`.

### T3 — Eager Load `primaryImage` di Controller
- **Prasyarat:** T1.
- **File:** `app/Http/Controllers/Admin/ProductController.php` (`index` saja).
- **Langkah:** ubah `Product::with('category')` menjadi `Product::with(['category', 'primaryImage'])`. Pertahankan `withCount('variants')`, `when($search !== '', ...)`, `orderByDesc('created_at')`, `paginate(10)`, `withQueryString()`, dan `compact('products', 'search')`. Jangan ubah method lain.
- **Edge:** produk tanpa gambar → `$product->primaryImage` null (aman); relasi eager-loaded tidak memicu lazy-loading; `primaryImage()` sudah membatasi `is_primary = true` dan `orderBy('sort_order')`.
- **Done:** query index memuat `category` + `primaryImage`; perilaku search/pagination/urutan tetap.
- **Verifikasi:** `php artisan test --filter=AdminProductTest` → 9 passed; `php artisan test` → 181 passed.
- **Risiko:** typo nama relasi menyebabkan error; mitigasi: cocokkan dengan `app/Models/Product.php`.

### T4 — CSS Bagian 1: Struktur Halaman, Header, Toolbar, Tombol, Alert, Empty State
- **Prasyarat:** T1.
- **File:** `public/css/admin-products.css` [BARU].
- **Langkah:** buat file dengan komentar pembuka singkat; tulis style untuk `.stock-page`, `.stock-head*`, `.stock-kicker`, `.stock-stamp`, `.stock-toolbar`, `.stock-search*`, `.stock-input`, `.stock-btn` (`--ink`, `--accent`, `--ghost`, `--danger`, `:hover`, `:focus-visible`), `.stock-alert*`, `.stock-empty*`. Gunakan token `base.css`, `rgba(27, 27, 27, ...)` bila perlu, font display/slab/ui. Area klik tombol minimal 40px; kontras teks/latar cukup; label tidak hanya warna. Semua selector berprefix `.stock-`; tanpa hex mentah/`!important`/`@import`.
- **Edge:** nama produk/tombol panjang harus membungkus; toolbar di layar sempit belum diatur detail di sini (T5); flash `.notice` dari `base.css` tetap tampil normal (jangan override).
- **Done:** style dasar tersedia untuk header/toolbar/tombol/alert/empty.
- **Verifikasi:** file ada; pencarian manual memastikan semua selector diawali `.stock-` dan tidak ada `#` warna mentah; belum perlu render penuh.
- **Risiko:** memakai ulang class Tailwind atau token yang tidak ada; mitigasi: cek daftar token `base.css:8-63`.

### T5 — CSS Bagian 2: Ledger, Tabel/Kartu, Thumbnail, Badge, Aksi, Dialog, Pager, Responsif
- **Prasyarat:** T4.
- **File:** `public/css/admin-products.css`.
- **Langkah:** tambahkan style `.stock-ledger`, `.stock-table` (header, sel, garis, `.stock-row`), `.stock-product*`, `.stock-thumb` + `--fallback`, `.stock-badge` + `--active`/`--inactive`, `.stock-actions`, `.stock-action` + `--edit`/`--danger`, `.stock-pager*`, `.stock-dialog*` (panel, judul, teks, aksi, `::backdrop`). Tambahkan breakpoint:
  - `@media (min-width: 900px)`: perilaku tabel desktop (mis. sembunyikan label mobile bila ada).
  - `@media (max-width: 899px)`: header tabel disembunyikan; `tbody`/`tr`/`td` jadi block/grid kartu; `td[data-label]::before { content: attr(data-label); }`; tiap baris jadi kartu ledger; aksi bisa di baris bawah; **tidak boleh ada `overflow-x`**.
  - `@media (max-width: 520px)`: toolbar/search vertikal, input lebar penuh, tombol tetap mudah disentuh.
  - `@media (max-width: 480px)`: padding rapat, dialog `width: calc(100vw - 24px)`, aksi dialog/table menumpuk bila perlu.
  Pastikan `min-width: 0` dan `overflow-wrap: anywhere` untuk nama panjang di 320px. Fokus terlihat (outline oranye/tinta) pada link/aksi/tombol; status memakai teks `Aktif`/`Nonaktif` + titik.
- **Edge:** `<dialog>` tanpa `[open]` tidak terlihat; `::backdrop` hanya untuk dialog; pager banyak halaman harus wrap; sel harga/berat tidak memicu scroll horizontal; kartu mobile jangan sampai label `data-label` kosong. Jangan set `display:none` pada `dialog` sehingga `showModal()` rusak—gunakan aturan native atau `.stock-dialog:not([open])`.
- **Done:** seluruh komponen ter-style di desktop dan mobile tanpa scroll horizontal.
- **Verifikasi:** inspeksi CSS: hanya selector `.stock-*`/`dialog.stock-dialog::backdrop`; breakpoint 899/520/480/900 ada; tidak ada `overflow-x`, `!important`, hex, `backdrop-filter`, `infinite`.
- **Risiko:** tabel tetap melebar di mobile; mitigasi: uji aturan block/grid dan `max-width: 100%`/`min-width: 0`.

### T6 — CSS Bagian 3: Motion dan Reduced Motion
- **Prasyarat:** T5.
- **File:** `public/css/admin-products.css`.
- **Langkah:** definisikan **tepat 7** keyframe: `stock-head-in`, `stock-stamp-in`, `stock-sheet-in`, `stock-rule-in`, `stock-row-in`, `stock-dialog-in`, `stock-backdrop-in`; hanya `transform`/`opacity`; durasi ≤ 500ms; easing `var(--ease-out)`. Pasang ke `.stock-head`, `.stock-stamp`, `.stock-ledger`, garis aksen (`.stock-toolbar::before` atau elemen ber-class stock), `.stock-row` (stagger `nth-child` maks 10), `.stock-dialog[open]`, `.stock-dialog::backdrop`. Pastikan elemen tidak permanen tersembunyi saat animasi tidak berjalan. Tambahkan blok `@media (prefers-reduced-motion: reduce)` **paling akhir** yang mematikan `animation`/`transition` pada selector `.stock-*` yang beranimasi.
- **Edge:** browser reduced motion → semua konten langsung terlihat; tanpa `!important`; jangan animasikan `width/height/background`; jangan menambah keyframe lain (termasuk dari T4/T5).
- **Done:** 7 keyframe, stagger halus, reduced motion aman.
- **Verifikasi:** hitung `@keyframes` = 7; blok reduced-motion adalah blok `@media` terakhir; `php artisan test` masih 181.
- **Risiko:** konten tetap `opacity: 0` saat animasi gagal; mitigasi: `animation-fill-mode: both` hanya pada keyframe yang berakhir di `opacity: 1` dan tanpa opacity 0 pada state dasar; blok reduce menonaktifkan animasi.

### T7 — Partial Pagination `.stock-pager`
- **Prasyarat:** T4–T6 (gaya pager sudah ada) — boleh ditulis paralel setelah T4.
- **File:** `resources/views/admin/products/_pagination.blade.php` [BARU].
- **Langkah:** buat partial yang menerima `$paginator`; struktur:
  - `@if ($paginator->hasPages())` → `<nav class="stock-pager" aria-label="Navigasi halaman produk">`
  - info `<p class="stock-pager__info">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</p>`
  - `<ul class="stock-pager__list">`: Sebelumnya (`previousPageUrl()`; jika `onFirstPage()` pakai `<span class="stock-pager__link is-disabled" aria-disabled="true">`), loop `$elements` (string elipsis → `<span class="stock-pager__link stock-pager__ellipsis">`, array halaman → `<a ...>` atau `<span class="stock-pager__link is-current" aria-current="page">` untuk halaman aktif), Berikutnya (`hasMorePages()`/`nextPageUrl()`, `rel="next"`; jika habis pakai span disabled). Tautan sebelumnya `rel="prev"`.
  - Jangan panggil `$paginator->links()`; jangan pakai class Tailwind; semua class berprefix `stock-`; teks `Sebelumnya`/`Berikutnya` dengan panah `‹`/`›` (entitas HTML boleh).
- **Edge:** hanya 1 halaman → partial tidak merender apa pun (`hasPages()` false); query `q` harus terbawa karena URL berasal dari paginator `withQueryString()`; halaman aktif bukan link; `aria-current="page"` ada; `rel` benar.
- **Done:** partial siap dipakai index.
- **Verifikasi:** sementara bisa cek render lewat T8/T10; tidak ada `$paginator->links()`, `class="...` non-stock, atau `text-gray-` di file.
- **Risiko:** URL kehilangan query string bila URL dirakit manual; mitigasi: wajib pakai `$url`/`previousPageUrl()`/`nextPageUrl()`.

### T8 — Tulis Ulang View Index
- **Prasyarat:** T2, T3, T4, T5, T6, T7.
- **File:** `resources/views/admin/products/index.blade.php`.
- **Langkah:** ganti seluruh isi dengan markup pada bagian 5.6 (boleh menambah wrapper/atribut aksesibilitas ber-class `stock-` tanpa mengubah data/copy). Pastikan `@push('styles')` dan `@push('scripts')` berada di atas `<x-app-layout>`; header memakai `.stock-head` di dalam `<x-slot name="header">`; konten dalam `.stock-page`; `@include('admin.partials.flash')`; error lokal `.stock-alert`; toolbar GET `route('admin.products.index')` dengan `name="q"`; CTA `route('admin.products.create')`; ledger/tabel 7 kolom `Nama, Kategori, Harga, Berat, Varian, Status, Aksi`; setiap `td` punya `data-label`; thumbnail `primaryImage` + fallback inisial; badge status + teks; form delete `route('admin.products.destroy', $product)`, `@csrf`, `@method('DELETE')`, `data-product-name`, `onsubmit="return confirm('Hapus produk ini?');"`; partial pagination; dialog konfirmasi di luar tabel/form delete.
- **Edge:** `$products->isEmpty()` → `.stock-empty` dengan copy persis `Tidak ada produk yang cocok.` (jangan merender tabel kosong); `$search !== ''` → tombol Reset di toolbar dan link Hapus pencarian di empty state; produk tanpa gambar → fallback; nama dengan tanda kutip/HTML di-escape otomatis oleh `{{ }}`; jangan menaruh form delete di dalam form lain; jangan bungkus tombol Hapus dengan nested form.
- **Done:** halaman memakai markup baru tanpa sisa Tailwind/partial errors/`links()`; data dan route tetap sama.
- **Verifikasi:** kunjungi `/admin/products` sebagai admin (T11), dan tes T10; grep view: tidak ada `partials.errors`, `->links()`, `@vite`, `text-gray-`, `bg-white`, `rounded-md`, `px-`, `style=`.
- **Risiko:** akses `$product->primaryImage` memicu lazy-loading error bila T3 terlewat; mitigasi: pastikan T3 selesai. Kategori null? skema wajib kategori; tidak perlu null-safe tambahan.

### T9 — JavaScript Dialog Konfirmasi Hapus (ES5)
- **Prasyarat:** T6 (animasi dialog) dan T8 (markup dialog/form) — JS boleh ditulis setelah markup disepakati.
- **File:** `public/js/admin-products.js` [BARU].
- **Langkah:** tulis IIFE ES5 `(function () { 'use strict'; ... }());`:
  - ambil `forms = document.querySelectorAll('form.stock-delete-form')`, `dialog = document.getElementById('stock-delete-dialog')`; jika tidak ada form/dialog atau `typeof dialog.showModal !== 'function'`, `return` (fallback inline `onsubmit` bekerja).
  - `var pendingForm = null, lastTrigger = null;`
  - untuk tiap form: `addEventListener('submit', function (event) { event.preventDefault(); pendingForm = form; lastTrigger = event.submitter || form.querySelector('button[type="submit"]'); var nameEl = dialog.querySelector('[data-stock-dialog-name]'); if (nameEl) { nameEl.textContent = form.getAttribute('data-product-name') || 'ini'; } if (dialog.open) { /* sudah terbuka: nama sudah diperbarui */ } else { dialog.showModal(); } });` (`event.submitter` opsional; jangan memakai arrow).
  - tombol `[data-stock-dialog-confirm]`: `click` → simpan `formToSubmit = pendingForm`, `dialog.close('confirm')` atau langsung `pendingForm = null` setelah submit; panggil `formToSubmit.submit()` hanya jika ada. Pastikan `onsubmit` inline tidak terpanggil dua kali (native `submit()` melewatinya). Jangan pakai `requestSubmit()`.
  - tombol `[data-stock-dialog-cancel]` bertipe `submit` di `<form method="dialog">` sudah menutup dialog; event `close` mereset `pendingForm = null`; klik backdrop: `dialog.addEventListener('click', function (event) { if (event.target === dialog) { dialog.close('cancel'); } });`; event `cancel`/`close`: bersihkan state dan bila `lastTrigger && lastTrigger.focus` panggil `lastTrigger.focus()` (tanpa melempar error).
  - jangan menyentuh form pencarian, tidak ada AJAX/fetch/XHR, tidak mengubah DOM selain `textContent` nama, tidak memakai `innerHTML`, `console`, `alert` (kecuali fallback native `confirm` yang inline, bukan JS ini).
- **Edge:** dialog sudah terbuka lalu trigger lain → nama berganti, submit mengikuti form terakhir; batal/Esc/backdrop → tidak ada submit; JS mati → `onsubmit` native tetap konfirmasi satu kali; `showModal()` melempar bila elemen bukan dialog/terputus → berada dalam DOM normal; klik backdrop harus hanya saat target dialog, bukan isi panel.
- **Done:** dialog kustom berfungsi, fallback native tetap ada, JS ES5 bersih.
- **Verifikasi:** `node --check public/js/admin-products.js`; T10 tes statis; T11 uji browser.
- **Risiko:** double confirm atau delete tanpa konfirmasi; mitigasi: intercept `submit` dengan `preventDefault`, submit hanya lewat tombol confirm, cek `pendingForm`; jangan menambahkan event click langsung pada tombol submit delete.

### T10 — Tes Fitur Frontend Halaman Produk (7 Tes)
- **Prasyarat:** T2–T9.
- **File:** `tests/Feature/Admin/AdminProductsPageFrontendTest.php` [BARU].
- **Langkah:** namespace `Tests\Feature\Admin`; gunakan `RefreshDatabase`; helper `admin(): User` membuat `User::factory()->create(['role' => UserRole::ADMIN])`, factory `Category`, `Product`, `ProductImage`; buat 7 tes:
  1. `test_admin_products_index_loads_dedicated_assets_only_on_this_page`: GET index `assertOk`, `assertSee('css/base.css')`, `css/admin.css`, `css/admin-products.css`, `js/admin-products.js`; `assertDontSee('@vite')`, `css/orders.css`, `js/retro.js`; GET dashboard → `assertOk`, `assertDontSee('css/admin-products.css')`, `assertDontSee('js/admin-products.js')`.
  2. `test_admin_products_assets_exist_and_javascript_is_es5_safe`: `file_exists` CSS + JS; isi CSS tidak kosong; JS `assertStringNotContainsString('=>', $js)`, regex tanpa `\b(?:const|let)\s+`, `\bfetch\s*\(`, `XMLHttpRequest`, `innerHTML`, `console\.`, `requestSubmit`; `assertStringContainsString('showModal', $js)`, `'textContent'`, `'.submit()'`.
  3. `test_admin_products_index_renders_ledger_search_and_empty_state`: buat `Alpha Shirt` + `Beta Pants`; GET index → `assertSee('stock-ledger', false)`, `Cari nama produk...`, `Tambah Produk`, `stock-delete-form`, `Edit`, `Hapus`, `Aktif`, `Nonaktif` (buat satu nonaktif), dan tidak ada class Tailwind umum (`text-gray-`, `bg-white`, `rounded-md`, `min-w-full` via `assertDontSee`); GET `?q=Alpha` → lihat `Alpha Shirt`, tidak lihat `Beta Pants`, lihat `Reset` dan `value="Alpha"`; GET `?q=tidak-ada` → lihat `Tidak ada produk yang cocok.` dan `stock-empty`.
  4. `test_admin_products_index_renders_primary_image_and_initials_fallback`: buat produk `Kaos Utama` + `ProductImage` `is_primary => true`, `image_path => 'products/primary.jpg'`, plus gambar non-primary `products/secondary.jpg`; produk lain `Sepatu Lari` tanpa gambar; GET index → `assertSee(Storage::url('products/primary.jpg'), false)`, `alt="Foto Kaos Utama"`, `stock-thumb--fallback`, teks `SE`, `loading="lazy"`; `assertDontSee(Storage::url('products/secondary.jpg'), false)`.
  5. `test_admin_products_index_uses_custom_pagination_with_query_string`: buat 11 produk (factory, nama berisi `Produk`); GET `route('admin.products.index', ['q' => 'Produk'])` → `assertSee('stock-pager', false)`, `Halaman 1 dari 2`, `q=Produk`, `page=2`, `rel="next"`; `assertDontSee('text-gray-')`; halaman 1 memuat 10 produk sehingga produk ke-11 tidak tampil di halaman 1 (bila urutan created_at memungkinkan; atau cek `assertDontSee` nama produk yang dibuat pertama/terakhir sesuai urutan—jika tidak deterministik, cukup cek pager + count link).
  6. `test_admin_products_index_renders_custom_delete_dialog_and_native_fallback`: buat produk `Kaos Stok`; GET index → `assertSee('id="stock-delete-dialog"', false)`, `data-stock-dialog-confirm`, `data-stock-dialog-cancel`, `data-stock-dialog-name`, `data-product-name="Kaos Stok"`, `onsubmit="return confirm('Hapus produk ini?');"`, `name="_method" value="DELETE"`, `name="_token"`; `assertDontSee('@include', false)` (opsional) dan `assertDontSee('admin.partials.errors')` tidak relevan di HTML—lebih baik assert view source tidak memuat partial errors.
  7. `test_admin_products_css_contract_and_markup_avoid_tailwind_and_forbidden_features`: baca CSS + view; CSS: tepat 7 keyframe dengan nama sesuai 5.4 (`preg_match_all('/@keyframes\s+([a-z-]+)/', $css, $m)` bandingkan daftar), tidak ada `@import`, `!important`, `overflow-x`, `backdrop-filter`, `infinite`, `@media print`, regex hex `#[0-9a-fA-F]{3,8}`, blok `@media (prefers-reduced-motion: reduce)` adalah `@media` terakhir; ada breakpoint `max-width: 899px`, `max-width: 520px`, `max-width: 480px`, `min-width: 900px`; semua rule selector diawali `.stock-` atau `dialog.stock-dialog` (abaikan `from`/`to`/persen di keyframes); render index sebagai admin → `assertDontSee('text-gray-')`, `assertDontSee('class="flex ')`, `assertDontSee('bg-white')`, `assertDontSee('@vite')`; file view tidak memuat `partials.errors`/`->links()`.
- **Edge:** tes pencarian/urutan bergantung `created_at`; buat nama unik dan hindari asumsi urutan yang tidak perlu. Jangan memakai `Storage::fake` bila mengubah URL yang diharapkan—cukup factory path. Jangan mengubah tes lama; baseline 181 + 7 = 188. Tes harus lulus tanpa jaringan/aset eksternal.
- **Done:** 7 tes baru lulus; total 188.
- **Verifikasi:** `php artisan test --filter=AdminProductsPageFrontendTest` → 7 passed; `php artisan test` → 188 passed.
- **Risiko:** asersi HTML rapuh terhadap spasi/quote; mitigasi: pakai potongan stabil (`data-stock-dialog-confirm`, `stock-thumb--fallback`, URL) dan `assertSee(..., false)` hanya untuk string literal markup. Tes tidak boleh melemahkan kontrak.

### T11 — QA Manual, Verifikasi Akhir, dan Review Scope
- **Prasyarat:** T10 lulus.
- **File:** tidak ada penambahan; hanya perbaikan bug dalam scope bila QA menemukan masalah (kembali ke task terkait).
- **Langkah:**
  1. Jalankan `php artisan serve` (atau buka via Laragon), login sebagai admin, buka `/admin/products`; cek Network: CSS/JS 200, tidak ada 404, tidak ada aset halaman ini di `/admin` atau `/admin/categories` (buka DevTools Network).
  2. Cek visual di lebar 1440, 1024, 899, 520, 480, 320 px: tak ada horizontal scroll, toolbar/search rapi, tabel jadi kartu di ≤899, dialog muat di ≤480, tombol ≥40px, teks panjang wrap.
  3. Cek alur: cari `q` → hasil menyempit; `Reset` muncul; pencarian tanpa hasil → empty state; pagination >10 produk mempertahankan `q`; buka halaman 2; tombol Tambah/Edit mengarah ke route benar.
  4. Cek gambar: produk ber-primaryImage menampilkan thumbnail 56×56; produk tanpa gambar menampilkan inisial; tidak ada broken image.
  5. Cek hapus: klik Hapus → dialog kustom terbuka dengan nama produk; Batal/Esc/klik backdrop menutup tanpa request DELETE; konfirmasi Hapus mengirim satu request DELETE dengan CSRF + `_method=DELETE`, redirect index + flash sukses, produk soft-deleted. Nonaktifkan JS di DevTools → konfirmasi native tetap muncul satu kali. (Gunakan produk uji lokal, bukan data penting.)
  6. Cek keyboard: Tab mencapai semua kontrol, fokus terlihat, dialog memerangkap fokus, Esc menutup, fokus kembali ke tombol; aktifkan emulasi `prefers-reduced-motion: reduce` → konten langsung terlihat tanpa animasi berlebih.
  7. Cek console browser bersih (tanpa error JS).
  8. Jalankan verifikasi akhir di bawah.
- **Edge:** cache Blade lama → `php artisan view:clear` bila perlu; dialog tidak didukung browser → fallback confirm; klik backdrop tidak boleh menutup saat klik di dalam panel; data uji QA jangan sampai tertinggal sebagai produk aktif yang tidak diinginkan (bila membuat produk uji, hapus via alur yang diuji).
- **Done:** seluruh daftar QA lulus; verifikasi akhir lulus.
- **Verifikasi:** `php artisan test` → **188 passed**; `node --check public/js/admin-products.js` exit 0; `git diff --check`; `git status --short` + `git diff --stat` hanya memuat 7 file scope (plus plan ini) dan tidak ada file terlarang.
- **Risiko:** regresi tersembunyi di halaman admin lain; mitigasi: tes isolasi aset, cek dashboard/categories manual, dan jangan mengubah aset bersama.

## 7. Verifikasi Akhir

Jalankan dari root repo:

```bash
php artisan test
node --check public/js/admin-products.js
git diff --check
git status --short
git diff --stat
```

Kriteria lulus:
- `php artisan test` → **188 passed** (181 baseline + 7 tes baru), tanpa tes lama diubah/dihapus/dilemahkan.
- `php artisan test --filter=AdminProductsPageFrontendTest` → 7 passed; `--filter=AdminProductTest` → 9 passed; `--filter=FrontendAssetsTest` → 2 passed; `--filter=AdminAccessTest` → lulus.
- `node --check public/js/admin-products.js` keluar 0.
- `git diff --check` tanpa whitespace error.
- Manual QA T11 lulus untuk desktop/mobile, keyboard, reduced motion, dan fallback tanpa JS.
- File yang berubah hanya:
  - `resources/views/layouts/app.blade.php` (modifikasi: 2 stack)
  - `app/Http/Controllers/Admin/ProductController.php` (modifikasi: eager load `primaryImage`)
  - `resources/views/admin/products/index.blade.php` (modifikasi: rewrite)
  - `resources/views/admin/products/_pagination.blade.php` [BARU]
  - `public/css/admin-products.css` [BARU]
  - `public/js/admin-products.js` [BARU]
  - `tests/Feature/Admin/AdminProductsPageFrontendTest.php` [BARU]
  - `plans/PLAN-09-ADMIN-PRODUCTS-PAGE-RETRO.md` [BARU] (dokumen ini)
- Tidak ada perubahan pada route, migration, seeder, factory, `admin.css`, `base.css`, `storefront.css`, `retro.js`, `layouts/navigation.blade.php`, `admin/partials/*`, `composer.json`, `package.json`, `.env`.
- Bila satu tes gagal: perbaiki implementasi di task terkait; jangan mengubah tes lama, jangan menambah package, jangan mematikan pengecekan.

## 8. Risiko dan Rollback

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Stack mengubah halaman admin lain | Aset bocor ke dashboard/categories | Stack kosong tanpa push; tes isolasi T10; tidak menyentuh view admin lain |
| Lupa eager load `primaryImage` / typo relasi | Lazy-loading error di dev/test | T3 wajib sebelum view; tes render T10 |
| Selector CSS bocor / bentrok | Merusak halaman lain atau shell admin | Semua selector `.stock-`; file khusus via stack; tidak mengubah CSS existing |
| CSS memakai hex/`!important`/`overflow-x`/animasi loop | Melanggar kontrak & aksesibilitas | Tes statis T10 nomor 7 |
| Double confirm atau hapus tanpa sengaja | UX rusak/data terhapus | Intercept `submit` + `preventDefault`; submit hanya via confirm `form.submit()`; fallback `onsubmit` native; uji Batal/Esc/backdrop |
| Tabel melebar di 320px | Horizontal scroll | Breakpoint ≤899 kartu, `min-width: 0`, `overflow-wrap: anywhere`, uji 320px |
| Animasi menyembunyikan konten | Konten tak terlihat bila animasi gagal/reduced motion | State dasar terlihat; hanya `transform`/`opacity`; blok reduced-motion terakhir mematikan animasi |
| Working tree kotor dari PLAN sebelumnya | Perubahan orang lain tertimpa | T1 cek `git status`; hanya edit 7 file scope; rollback per-file, bukan reset global |
| Tes statis terlalu rapuh | Gagal palsu saat markup wajar berubah | Pakai potongan stabil; jangan longgarkan kontrak keamanan/ES5/forbidden CSS |
| Menghapus data nyata saat QA | Kehilangan data lokal | Buat produk uji sekali pakai di lingkungan lokal/test; jangan jalankan QA hapus di data penting |

**Rollback**
1. Hapus 4 file baru: `public/css/admin-products.css`, `public/js/admin-products.js`, `resources/views/admin/products/_pagination.blade.php`, `tests/Feature/Admin/AdminProductsPageFrontendTest.php`.
2. Kembalikan 3 file modifikasi ke kondisi T1: `resources/views/layouts/app.blade.php`, `app/Http/Controllers/Admin/ProductController.php`, `resources/views/admin/products/index.blade.php` (manual reverse atau `git restore -- <3 path>` hanya bila yakin file tersebut bersih sebelum tugas; jangan `git reset --hard` dan jangan sentuh file PLAN-01..08).
3. Opsional `php artisan view:clear`.
4. Tidak ada rollback database/migration karena tidak ada perubahan skema/data. Jalankan `php artisan test` → kembali 181 passed.
5. Dokumen `plans/PLAN-09-ADMIN-PRODUCTS-PAGE-RETRO.md` boleh tetap ada sebagai catatan; rollback tidak menghapus file plan milik pengguna.

## 9. Asumsi dan Pertanyaan Terbuka

**Asumsi**
- Baseline 181 passed dari `plans/CHECKPOINT.md` valid; file target bersih sebelum perubahan (working tree kotor hanya dari PLAN-01..08).
- Middleware `auth` + `admin`, route resource, soft delete, pencarian `q`, urutan `created_at desc`, dan pagination 10 tidak diubah.
- `Storage::url($image->image_path)` adalah cara yang benar untuk URL gambar (sama dengan halaman edit existing); tidak perlu `Storage::disk()` lain.
- Layout admin hanya memuat `base.css` + `admin.css`; Tailwind tidak tersedia, jadi rewrite wajib CSS khusus.
- Browser target modern (mendukung `<dialog>` dan `prefers-reduced-motion`); bila `<dialog>` tidak didukung, fallback `confirm()` bekerja. Tidak ada dukungan browser lama eksplisit.
- Tidak perlu judul halaman khusus; `<title>` layout tetap `Admin — Toko Baju Online`.
- 7 tes baru cukup untuk kontrak aset, markup, gambar, pagination, dialog, dan CSS; tidak perlu tes browser E2E/JS runtime (tidak ada infrastruktur E2E).
- `mbstring` tersedia (Laravel requirement) untuk inisial `mb_strtoupper`/`mb_substr`.
- Semua data yang ditampilkan tetap sama dengan halaman lama; tidak menambah kolom/fitur/filter/sort.

**Pertanyaan terbuka (tidak memblokir implementasi)**
- Apakah nanti filter status/kategori dan sort kolom diinginkan? Di luar cakupan PLAN-09.
- Apakah admin perlu menampilkan slug/deskripsi ringkas di kolom Nama? Tidak ada sebelumnya; tidak ditambahkan.
- Apakah bahasa desain ini akan diterapkan ke halaman admin lain? Di luar cakupan; butuh plan terpisah.

**Usulan di luar cakupan (jangan dikerjakan tanpa persetujuan)**
- Konsistensi "buku stok" untuk `/admin/categories`, `/admin/orders`, atau dashboard.
- Hapus via AJAX + toast, bulk action, filter status/kategori, sort kolom, ekspor CSV.
- Optimasi gambar/thumbnail server-side atau upload gambar di halaman index.
- Setiap usulan membutuhkan plan baru dan persetujuan pemilik proyek.

