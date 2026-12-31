# PLAN-12 — Redesign Halaman Edit Kategori Admin (Retro "Lembar Revisi Kategori")

> Dokumen eksekusi untuk junior programmer / model AI kecil.
> Kerjakan task berurutan. Jangan improvisasi di luar dokumen.
> Dokumen ini hanya rencana; jangan mengubah kode sebelum task dikerjakan terpisah.

## 1. Tujuan dan Hasil Akhir

Halaman `GET /admin/categories/{category}/edit` menjadi **"Lembar Revisi Kategori"** dalam identitas **Buku Indeks Toko**: header stempel, panel kiri **kartu indeks kategori tersimpan** (nomor kartu, nama, slug, deskripsi ringkas, badge `Tersimpan`), dan panel kanan **lembar form revisi** (Nama Kategori, Slug saat ini, Deskripsi, Batal, Simpan Perubahan) di desktop ≥1024 px; di bawah 1024 px menjadi satu kolom bertumpuk.

Halaman responsif 320–1440 px, memakai motion terukur CSS-only (satu rangkaian masuk bertahap, stagger field, hover/focus) yang menghormati `prefers-reduced-motion`, serta ringan: satu file CSS statis tanpa JS, tanpa build tool/package baru, tanpa gambar/font tambahan, tanpa query tambahan, tanpa loop animasi.

Seluruh perilaku lama tetap sama: `POST` + `@method('PUT')` ke `admin.categories.update`, prefill `old()`, validasi `CategoryRequest`, slug dibuat ulang server bila nama berubah, flash/error, serta akses `auth`+`admin`. **Tidak ada** tombol/dialog hapus di halaman ini; backend, route, database, dan halaman lain **tidak berubah**.

## 2. Cakupan dan Non-Cakupan

**Termasuk**
- Tulis ulang `resources/views/admin/categories/edit.blade.php`.
- `public/css/admin-category-edit.css` [BARU].
- `tests/Feature/Admin/AdminCategoryEditPageFrontendTest.php` [BARU] (6 tes).
- Dokumen `plans/PLAN-12-ADMIN-CATEGORY-EDIT-PAGE-RETRO.md` [BARU] (dokumen ini).

**TIDAK termasuk**
- Menu/halaman lain: `/admin`, `/admin/categories` (index), `/admin/categories/create`, `/admin/products*`, halaman customer, auth, keranjang, checkout, order, invoice/address.
- Mengubah `resources/views/layouts/app.blade.php`, `layouts/navigation.blade.php`, `admin/partials/*`, `admin/categories/index.blade.php`, `_pagination.blade.php`, `create.blade.php`, atau view lain.
- Mengubah `public/css/base.css`, `admin.css`, `admin-categories.css`, `admin-products.css`, `admin-product-edit.css`, `storefront.css`, atau `public/js/*` (termasuk `admin-categories.js`, `retro.js`).
- Backend: `routes/web.php`, middleware, `Admin/CategoryController`, `CategoryRequest`, model `Category`/`Product`, migration, factory, seeder, cache `Category::cached()`/`forgetCached()`.
- File JS baru, package baru (composer/npm), build tool, `@vite`, Alpine, AJAX/fetch/XHR, dialog hapus, tombol hapus, pratinjau slug live, penghitung karakter JS, WYSIWYG, endpoint/migration/fitur baru.
- Mengubah tes existing, `AGENTS.md`, `CHECKPOINT.md`, atau melakukan commit.

**Keputusan user yang sudah dikunci**
1. Arah visual: lanjut **Buku Indeks Toko**; halaman edit menjadi **"Lembar Revisi Kategori"**.
2. Tata letak: **dua kolom** di desktop ≥1024 px — kiri kartu indeks data tersimpan, kanan form edit; <1024 px satu kolom bertumpuk.
3. Tanpa tombol/dialog hapus di halaman edit; hapus tetap di halaman daftar kategori.
4. Tanpa logika form baru (tanpa pratinjau slug live/penghitung karakter); hanya catatan statis.
5. Motion **terukur CSS-only**: tepat 7 keyframe, hanya `opacity`/`transform`, durasi/delay ≤500 ms, `prefers-reduced-motion` dimatikan, tanpa library.

## 3. Kondisi Kode Saat Ini

- **Route** `routes/web.php:54-61`: grup prefix `admin`, name `admin.`, middleware `['auth','admin']`. `Route::resource('categories', CategoryController::class)->except(['show'])` menghasilkan `GET /admin/categories/{category}/edit` → `admin.categories.edit` dan `PUT/PATCH /admin/categories/{category}` → `admin.categories.update`.
- **Controller** `app/Http/Controllers/Admin/CategoryController.php`:
  - `edit(Category $category)` (baris 39–42): `return view('admin.categories.edit', compact('category'));` — tanpa query tambahan; **tidak perlu diubah**.
  - `update(CategoryRequest $request, Category $category)` (baris 44–59): validasi `validated()`; slug hanya dibuat ulang jika `$data['name'] !== $category->name` via `generateUniqueSlug($data['name'], $category->id)`; `$category->update($data); Category::forgetCached();` redirect `admin.categories.index` + flash success `Kategori berhasil diperbarui.`. `description` null/string diterima.
  - `destroy` (baris 61–76) tidak ditampilkan/diubah di halaman edit.
- **Validasi** `app/Http/Requests/Admin/CategoryRequest.php`: `authorize()` = user login & `isAdmin()`; `name` `['required','string','max:100']`; `description` `['nullable','string']`. Tidak diubah.
- **Model** `app/Models/Category.php`: `$fillable = ['name','slug','description']`; relasi `products()` ada tetapi **jangan dipanggil** dari view; `cached()`/`forgetCached()` tidak disentuh. Lazy loading guard `Model::preventLazyLoading` aktif di dev/test (`AppServiceProvider`), view hanya memakai atribut `$category->id`, `name`, `slug`, `description`.
- **Migration** `database/migrations/2026_12_13_000002_create_categories_table.php`: `id`, `name` string(100), `slug` string(120) unique, `description` text nullable, timestamps.
- **View sekarang** `resources/views/admin/categories/edit.blade.php` (48 baris, tracked bersih): `<x-app-layout>`, header `<x-slot name="header"><h2>Edit Kategori: {{ $category->name }}</h2></x-slot>`, `@include('admin.partials.errors')` (Tailwind tidak terkompilasi), kartu Tailwind berisi form `action="{{ route('admin.categories.update', $category) }}" method="POST"` + `@csrf` + `@method('PUT')`: input `id="name" name="name" value="{{ old('name', $category->name) }}" required`; teks slug `{{ $category->slug }}` + catatan `Slug dibuat ulang otomatis jika nama diubah.`; textarea `id="description" name="description" rows="4"` isi `{{ old('description', $category->description) }}`; link `Batal` ke `route('admin.categories.index')`; tombol submit `Simpan Perubahan`. Tampilan belum terdesign (kelas Tailwind mati).
- **Layout admin** `resources/views/layouts/app.blade.php`: Google Fonts (Barlow Condensed 400–800, Roboto Slab 700), `css/base.css`, `css/admin.css`, `@stack('styles')` di `<head>` setelah `admin.css`, `@stack('scripts')` sebelum `</body>`. Slot `$header` dirender di `.admin-pagehead` **di luar** `<main class="admin-content">`. Pola yang diikuti (seperti `resources/views/admin/products/edit.blade.php`/PLAN-10): **jangan pakai `<x-slot name="header">`**; taruh header hero di dalam `.admin-content` agar semua selector ber-scope `.kedit-page ...`. Navigation memuat 2 form logout (desktop + menu mobile) di luar konten.
- **Token `public/css/base.css:6-64`**: `--color-paper`, `--color-paper-light`, `--color-ink`, `--color-ink-soft`, `--color-label-dark`, `--color-label-text`, `--color-indigo-900`, `--color-indigo-700`, `--color-indigo-500`, `--color-mist`, `--color-accent-red`, `--color-accent-green`, `--color-accent-orange`, `--color-accent-yellow`, `--color-silver`, `--font-display`, `--font-body`, `--font-slab`, `--font-ui`, `--radius-label`, `--radius-pill`, `--ease-out`, `--dur-fast` (180ms), `--dur-mid` (320ms). Utilitas: `.notice` (flash), `.visually-hidden`, `:focus-visible` outline oranye 3px.
- **Fallback `public/css/admin.css:248-315`** yang mengenai elemen di `.admin-content`: `h2` (26px uppercase, margin-bottom 10px), `h3`, `p` (`max-width: 72ch`), `input[type=text|...]`/`select`/`textarea` (`width:100%; max-width:460px; padding:9px 10px; border:2px solid rgba(27,27,27,0.4); background:#FFFFFF`), `label` (13px/600), `button[type="submit"]` (padding, border 2px ink, background label-dark, color label-text, uppercase). CSS baru wajib menang dengan selector `.kedit-page ...` (≥2 class) tanpa `!important`. Jangan ubah `admin.css`.
- **Flash/error**: `admin.partials.flash` memakai `.notice` base.css → tetap `@include('admin.partials.flash')` (override margin di `.kedit-page > .notice`). `admin.partials.errors` memakai Tailwind → **jangan di-include**; buat alert lokal `.kedit-alert` (copy `Periksa kembali isian berikut:`, bukan `Periksa kembali input Anda:`).
- **Referensi pola** (jangan diubah): `resources/views/admin/categories/index.blade.php`, `public/css/admin-categories.css`, `plans/PLAN-11-ADMIN-CATEGORIES-PAGE-RETRO.md`, `resources/views/admin/products/edit.blade.php`, `public/css/admin-product-edit.css`, `plans/PLAN-10-ADMIN-PRODUCT-EDIT-PAGE-RETRO.md`. Prefix `.kedit-` **belum dipakai** (dicek `grep kedit-` = 0 match); `.cat-` sudah dipakai `storefront.css`, `.indeks-`, `.pform-`, `.stock-` sudah dipakai halaman lain.
- **Tes existing**: `tests/Feature/Admin/AdminCategoryTest.php` 10 method; method edit (baris 43–52) mengassert `GET edit` 200 + teks `Kaos Polos` + `kaos-polos`; method update (baris 90–106) mengassert redirect + DB. `tests/Feature/Admin/AdminAccessTest.php` dan `FrontendAssetsTest.php` tidak boleh berubah/regresi. Baseline `php artisan test` = **205 passed** (CHECKPOINT 2026-12-26; `AGENTS.md` angka 155 basi). Target setelah 6 tes baru = **211 passed**.
- **Konteks desain**: `plans/design-spec-retro-merch-store.md` (retro 80s–90s/katalog cetak, palet krem–indigo, condensed tebal, stempel) + skill `frontend-design` (tipografi/palet/layout deliberatif, bukan template default; restraint pada satu elemen fokus).

## 4. Keputusan Teknis dan Alasan

| Keputusan | Alasan |
|---|---|
| Konsep **"Lembar Revisi Kategori"**: header `.kedit-head`, panel kartu tersimpan `.kedit-preview` berisi `.kedit-card`, lembar form `.kedit-sheet` | Melanjutkan identitas Buku Indeks Toko (PLAN-11) dan pola lembar edit (PLAN-10); halaman edit kerap dianggap "seperti kartu indeks yang sedang direvisi". |
| Satu file aset baru `public/css/admin-category-edit.css` berprefix `.kedit-`, dimuat lewat `@push('styles')` hanya dari view edit; **tanpa file JS** | Isolasi scope; halaman lain tidak menerima payload/selector bocor; tidak ada dialog/handler yang perlu JS; performa render cepat (satu request CSS, nol JS). |
| Header hero di dalam `.admin-content` (tanpa `<x-slot name="header">`) | Mengikuti PLAN-10; semua selector dapat diawali `.kedit-page ...`; menghindari fallback `.admin-pagehead h2` global. |
| Layout mobile-first 1 kolom; `@media (min-width:1024px)` grid `minmax(260px, 340px) minmax(0, 1fr)`; preview `position: sticky; top: 84px; align-self: start` hanya di desktop | Kartu tersimpan tetap terlihat saat menggulir form panjang di desktop; mobile menumpuk agar field form tidak sempit; tidak ada JS. |
| Panel kiri = **data tersimpan** `$category` (bukan old input); panel kanan form memakai `old()` | Menegaskan mana data tersimpan vs draf yang belum disimpan (badge `Tersimpan` + hint); setelah error validasi, form menampilkan isian terakhir pengguna sementara kartu tetap data DB. |
| Deskripsi preview `filled()` + `Str::limit(..., 140)`; kosong → `Belum ada deskripsi.` | Mengikuti kartu indeks PLAN-11; menjaga tinggi panel; escaping Blade mencegah XSS. Textarea form tetap berisi deskripsi penuh via `old()`. |
| Field form dipertahankan `id`/`name`/`old()` existing (`name`, `description`), tambah `maxlength="100"` dan helper statis; `Batal` + `Simpan Perubahan` | Kontrak validasi/tes lama utuh; `maxlength` selaras aturan server; tanpa logika JS baru. |
| Tidak ada tombol/dialog hapus di halaman edit | Keputusan user; menghapus tetap dari halaman indeks; menghindari perilaku baru/dialog tanpa kebutuhan. |
| Motion CSS-only **tepat 7 keyframe** berprefix `kedit-`, hanya `opacity`/`transform`, durasi ≤500 ms, stagger field, transisi eksplisit ≤180 ms, `prefers-reduced-motion` blok terakhir & datar | Ringan/deterministik, hanya properti compositor; tanpa loop; menghormati reduced motion; mudah diuji statis. |
| Warna hanya `var(--token)` dari `base.css` + `rgba(27, 27, 27, ...)`; tanpa hex/nama warna literal/rgb/hsl lain; tanpa `!important`, `overflow-x`, `backdrop-filter`, `infinite`, `@import`, `url(`, `@font-face`, `@media print`, `transition: all` | Menjaga palet retro dan mencegah bocor; menang dari fallback `admin.css` lewat spesifisitas `.kedit-page ...`; target tes statis. |
| Tanpa perubahan backend/controller/route/query/migration | `edit()` cukup mengirim `$category`; tidak ada relasi yang perlu di-eager-load; aturan proyek: backend di luar scope. |

## 5. Kontrak

### 5.1 URL, Method, Route, Middleware

| Halaman/aksi | Method | URL | Name | Middleware | Payload/CSRF |
|---|---|---|---|---|---|
| Tampil form edit | GET | `/admin/categories/{category}/edit` | `admin.categories.edit` | `web`, `auth`, `admin` | — |
| Update kategori | PUT/POST (`@method('PUT')`) | `/admin/categories/{category}` | `admin.categories.update` | `web`, `auth`, `admin` | `@csrf`, `name`, `description` |

**Tidak ada route/endpoint/controller baru.** Guest diarahkan ke login, customer `403`, admin `200` (perilaku middleware existing). `{category}` route model binding → 404 bila tidak ada (existing).

### 5.2 Request/Response, Tipe Data, Error

- **GET edit** → 200, view `admin.categories.edit`, variabel `$category` (model `Category` hasil route binding).
- **Validasi update** (`CategoryRequest`, existing):

| Field | Aturan | Tipe | Catatan |
|---|---|---|---|
| `name` | required, string, max:100 | string | `old('name', $category->name)` |
| `description` | nullable, string | string\|null | `old('description', $category->description)`; string kosong/whitespace = blank |

- **Update gagal** → 302 redirect back ke halaman edit + session `$errors` + old input; tampilan menampilkan `.kedit-alert[role="alert"]` dengan judul `Periksa kembali isian berikut:` dan seluruh `$errors->all()`. Pesan error mengikuti locale server (jangan hardcode teks pesan).
- **Update sukses** → `$category->update($data)`; bila nama berubah, `slug` baru via `generateUniqueSlug` (mis. `kaos-polos` → `kaos-polos-1` bila bentrok) lalu `Category::forgetCached()`; redirect 302 ke `admin.categories.index` + flash `success` `Kategori berhasil diperbarui.`. Tidak ada perubahan pada `slug` dari input klien.
- **Skema DB** (tidak berubah): tabel `categories` — `id` bigint unsigned PK, `name` varchar(100), `slug` varchar(120) unique, `description` text nullable, `created_at`/`updated_at`.
- **Flash** dibaca via `@include('admin.partials.flash')` (`.notice` base.css); aturan sukses hanya muncul setelah redirect ke index, tetapi partial tetap dirender di halaman edit agar semua session flash masa depan tampil.

### 5.3 Kontrak Markup, Copy, dan Atribut

**Aset (di atas `<x-app-layout>`)**
```blade
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-category-edit.css') }}">
@endpush
```
Hanya satu aset itu. **Tidak ada** `@push('scripts')`, file JS, `@vite`, `css/admin-categories.css`, `js/admin-categories.js`, `admin-products*`, `admin-product-edit*`, `js/retro.js`, CDN.

**Struktur view final** (`resources/views/admin/categories/edit.blade.php`)
```blade
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-category-edit.css') }}">
@endpush

<x-app-layout>
    <div class="kedit-page">
        <header class="kedit-head">
            <div class="kedit-head__copy">
                <p class="kedit-kicker">Buku Indeks Toko</p>
                <h1 class="kedit-title">Edit Kategori</h1>
                <p class="kedit-meta">
                    <span class="kedit-meta__card">Kartu #{{ str_pad((string) $category->id, 3, '0', STR_PAD_LEFT) }}</span>
                    <span class="kedit-meta__sep" aria-hidden="true">&middot;</span>
                    <span class="kedit-meta__name">{{ $category->name }}</span>
                    <span class="kedit-meta__sep" aria-hidden="true">&middot;</span>
                    <code class="kedit-meta__slug">{{ $category->slug }}</code>
                </p>
            </div>
            <div class="kedit-head__side">
                <span class="kedit-stamp" aria-hidden="true">Revisi Indeks</span>
                <a class="kedit-back" href="{{ route('admin.categories.index') }}">&larr; Kembali ke Indeks</a>
            </div>
        </header>

        @include('admin.partials.flash')

        @if ($errors->any())
            <div class="kedit-alert" role="alert">
                <p class="kedit-alert__title">Periksa kembali isian berikut:</p>
                <ul class="kedit-alert__list">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="kedit-layout">
            <aside class="kedit-preview" aria-labelledby="kedit-preview-title">
                <p class="kedit-preview__kicker">Kartu Tersimpan</p>
                <h2 id="kedit-preview-title" class="kedit-preview__title">Kartu Indeks Saat Ini</h2>

                <article class="kedit-card">
                    <header class="kedit-card__top">
                        <span class="kedit-card__no">Kartu #{{ str_pad((string) $category->id, 3, '0', STR_PAD_LEFT) }}</span>
                        <span class="kedit-card__badge">Tersimpan</span>
                    </header>
                    <div class="kedit-card__body">
                        <p class="kedit-card__label">Nama kategori</p>
                        <p class="kedit-card__name">{{ $category->name }}</p>
                        <p class="kedit-card__slug">
                            <span class="kedit-card__slug-label">Slug</span>
                            <code class="kedit-card__slug-value">{{ $category->slug }}</code>
                        </p>
                        <p class="kedit-card__label">Deskripsi</p>
                        <p class="kedit-card__note">
                            @if (filled($category->description))
                                {{ \Illuminate\Support\Str::limit($category->description, 140) }}
                            @else
                                <span class="kedit-card__note-empty">Belum ada deskripsi.</span>
                            @endif
                        </p>
                    </div>
                </article>

                <p class="kedit-preview__hint">Perubahan baru tersimpan setelah tombol <strong>Simpan Perubahan</strong> ditekan.</p>
            </aside>

            <section class="kedit-sheet" aria-labelledby="kedit-form-title">
                <div class="kedit-sheet__head">
                    <div>
                        <p class="kedit-sheet__kicker">Lembar Revisi Kategori</p>
                        <h2 id="kedit-form-title" class="kedit-sheet__title">Ubah Data Kategori</h2>
                    </div>
                    <span class="kedit-sheet__stamp" aria-hidden="true">Revisi</span>
                </div>

                <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="kedit-form">
                    @csrf
                    @method('PUT')

                    <div class="kedit-field kedit-field--name">
                        <label for="name" class="kedit-field__label">Nama Kategori</label>
                        <input id="name" name="name" type="text" class="kedit-field__input"
                               value="{{ old('name', $category->name) }}" required maxlength="100"
                               autocomplete="off" aria-describedby="kedit-name-help">
                        <p id="kedit-name-help" class="kedit-field__help">Wajib diisi, maksimal 100 karakter.</p>
                    </div>

                    <div class="kedit-field kedit-field--slug">
                        <p class="kedit-field__label">Slug saat ini</p>
                        <p class="kedit-slug"><code class="kedit-slug__value">{{ $category->slug }}</code></p>
                        <p class="kedit-field__help">Slug dibuat ulang otomatis jika nama diubah.</p>
                    </div>

                    <div class="kedit-field kedit-field--description">
                        <label for="description" class="kedit-field__label">Deskripsi (opsional)</label>
                        <textarea id="description" name="description" rows="5"
                                  class="kedit-field__input kedit-field__input--textarea"
                                  aria-describedby="kedit-description-help">{{ old('description', $category->description) }}</textarea>
                        <p id="kedit-description-help" class="kedit-field__help">Boleh dikosongkan. Perubahan diterapkan setelah disimpan.</p>
                    </div>

                    <div class="kedit-form__actions">
                        <a class="kedit-btn kedit-btn--ghost" href="{{ route('admin.categories.index') }}">Batal</a>
                        <button type="submit" class="kedit-btn kedit-btn--primary">Simpan Perubahan</button>
                    </div>
                </form>
            </section>
        </div>
    </div>
</x-app-layout>
```

Ketentuan markup:
- Semua output dinamis wajib `{{ ... }}` (tanpa `{!! !!}`); `old()` diutamakan untuk form.
- Hanya **satu** form update (plus form logout dari layout); tidak boleh ada form/aksi hapus, `<dialog>`, `onsubmit`, `confirm(`, tombol `Hapus`, atau link ke `admin.categories.destroy`.
- Jangan `@include('admin.partials.errors')`; error hanya lewat `.kedit-alert` di atas.
- Nama field/ID wajib persis: `id="name" name="name"`, `id="description" name="description"`; `@csrf` + `@method('PUT')`; action `route('admin.categories.update', $category)`.
- `filled()` menganggap `null`, `''`, dan whitespace sebagai kosong → preview menampilkan `Belum ada deskripsi.`; textarea tetap `{{ old('description', $category->description) }}`.
- Jangan akses `$category->products` atau relasi lain; cukup atribut model.
- Jangan menambah `wire:`, Alpine `x-data`, atau inline handler lain; `autocomplete="off"` pada input nama, `required maxlength="100"` statis.
- Teks `Kartu Indeks Saat Ini`/`Kartu Tersimpan`/`Lembar Revisi Kategori`/`Edit Kategori`/`Simpan Perubahan` dipakai sebagai identitas; jangan menghapus teks existing `Slug saat ini`, `Slug dibuat ulang otomatis jika nama diubah.`, `Deskripsi (opsional)`, `Batal`.

**Daftar copy/atribut wajib**
`Buku Indeks Toko`, `Edit Kategori`, `Revisi Indeks`, `Kembali ke Indeks`, `Kartu Tersimpan`, `Kartu Indeks Saat Ini`, `Kartu #`, `Tersimpan`, `Nama kategori`, `Slug`, `Deskripsi`, `Nama Kategori`, `Slug saat ini`, `Deskripsi (opsional)`, `Wajib diisi, maksimal 100 karakter.`, `Slug dibuat ulang otomatis jika nama diubah.`, `Boleh dikosongkan. Perubahan diterapkan setelah disimpan.`, `Simpan Perubahan`, `Batal`, `Belum ada deskripsi.`, `Lembar Revisi Kategori`, `Ubah Data Kategori`, `Revisi`, `Periksa kembali isian berikut:`, `Kartu #` + ID terpad 3 digit, `value="PUT"`, `name="_token"`, `aria-labelledby="kedit-preview-title"`, `aria-labelledby="kedit-form-title"`, `aria-describedby="kedit-name-help"`, `aria-describedby="kedit-description-help"`.

### 5.4 Kontrak CSS (`public/css/admin-category-edit.css`)

- File CSS statis polos. **Semua selector diawali `.kedit-`** (termasuk `.kedit-page`, `.kedit-head`, `.kedit-preview::before`, `.kedit-sheet::before`). Dilarang selector global `html`, `body`, `*`, `:root`, `:where(...)`; dilarang `@import`, `url(`, `@font-face`, `@media print`.
- **Warna**: hanya `var(--token)` dari daftar token `base.css` §3 dan `rgba(27, 27, 27, <alpha>)` untuk tinta/transparansi. Dilarang hex (`#...`), `rgb(`/`hsl(` lain, nama warna literal (termasuk `transparent`/`white`/`black`). Gradient hanya dari token (mis. `linear-gradient(180deg, var(--color-indigo-900), var(--color-indigo-700))`). Semua `rgba` harus persis berawalan `rgba(27, 27, 27,`.
- **Dilarang**: `!important`, `overflow-x`, `backdrop-filter`, animasi `infinite`, `transition: all`, `animation-iteration-count`, keyframe di luar daftar 7, `@keyframes` duplikat/lebih dari 7.
- **Keyframe: tepat 7**, nama persis:
  1. `kedit-head-in` (opacity + translateY)
  2. `kedit-stamp-in` (opacity + rotate/scale)
  3. `kedit-rule-in` (opacity + scaleX)
  4. `kedit-preview-in` (opacity + translateY)
  5. `kedit-card-in` (opacity + translateY + rotate halus)
  6. `kedit-sheet-in` (opacity + translateY)
  7. `kedit-field-in` (opacity + translateY)
  Setiap blok keyframe hanya memakai properti `opacity` dan/atau `transform`; hanya frame `from`/`to` (atau `0%`/`100%`); tidak ada properti lain. Semua nilai `ms` (durasi dan delay) di seluruh CSS **≤500 ms**; easing `var(--ease-out)` atau `ease-out`; fill-mode `both`.
- **Pemakaian animasi/stagger**:
  - `.kedit-page .kedit-head`: `kedit-head-in 340ms var(--ease-out) both`.
  - `.kedit-page .kedit-stamp`: `kedit-stamp-in 360ms var(--ease-out) 90ms both`; base `transform: rotate(-3deg)`.
  - `.kedit-page .kedit-preview::before` dan `.kedit-page .kedit-sheet::before`: garis oranye atas (`height: 6px`, `position: absolute`, `top: -2px`, `left: -2px`, `right: -2px`, `transform-origin: left center`, `background: var(--color-accent-orange)`), animasi `kedit-rule-in 400ms var(--ease-out) both` (preview) / delay `100ms` (sheet).
  - `.kedit-page .kedit-preview`: `kedit-preview-in 360ms var(--ease-out) both`.
  - `.kedit-page .kedit-card`: `kedit-card-in 320ms var(--ease-out) 120ms both` (tanpa hover lift karena kartu non-interaktif).
  - `.kedit-page .kedit-sheet`: `kedit-sheet-in 360ms var(--ease-out) 100ms both`.
  - `.kedit-page .kedit-field--name` delay `40ms`, `--slug` delay `90ms`, `--description` delay `140ms`, `.kedit-form__actions` delay `190ms`: `kedit-field-in 280ms var(--ease-out) both` (total maksimum 470 ms).
  - `.kedit-page .kedit-alert`: `kedit-field-in 240ms var(--ease-out) both`.
- **Header**: `.kedit-page .kedit-head` flex wrap, align-items flex-end, justify-content space-between, gap 12px 18px, padding-bottom 14px, border-bottom 2px solid ink. `.kedit-page .kedit-kicker` slab 700 11px uppercase tracking 0.16em accent-red; `.kedit-page .kedit-title` display 800 `clamp(34px, 6vw, 48px)/0.92` uppercase ink, margin 0, overflow-wrap anywhere; `.kedit-page .kedit-meta` flex wrap align-center gap 4px 8px max-width 68ch UI 13px/1.4 ink-soft; `.kedit-meta__name` ink 700 overflow-wrap anywhere; `.kedit-meta__slug` font UI 13px ink-soft overflow-wrap anywhere; `.kedit-meta__sep` accent-orange 700. `.kedit-head__side` flex wrap align-center gap 10px 14px. `.kedit-stamp` inline-grid place-items center padding 7px 12px border 2px accent-red + outline 1px accent-red offset -5px, color accent-red, slab 800 15px uppercase tracking 0.1em, rotate(-3deg), text-align center. `.kedit-page .kedit-back` inline-flex align-center justify-center min-height 44px padding 9px 14px border 2px ink, background var(--color-paper-light), color ink, display 700 12px uppercase tracking, radius var(--radius-label); hover background ink/color label-text translateY(-1px); active translateY(1px).
- **Layout**: `.kedit-page` grid gap 18px min-width 0 color ink. `.kedit-page .kedit-layout` grid 1fr gap 16px min-width 0 align-items start. `.kedit-page > .notice { margin: 0; }`. Preview/sheet `min-width: 0`.
- **Preview**: `.kedit-page .kedit-preview` position relative, display grid gap 12px, padding 16px, border 2px ink, background paper-light, box-shadow 6px 6px rgba(27, 27, 27, 0.14), min-width 0; `::before` garis oranye atas. `.kedit-preview__kicker` slab 700 10px uppercase tracking accent-red; `.kedit-preview__title` display 800 `clamp(22px, 3vw, 28px)/1` uppercase ink margin 0; `.kedit-card` border 2px ink, background paper, box-shadow 4px 4px rgba tinta 0.14, min-width 0; `.kedit-card__top` flex wrap align-center justify-between gap 8px padding 10px 12px border-bottom 2px ink color label-text background linear-gradient token indigo-900→indigo-700; `.kedit-card__no` slab 700 11px uppercase tracking accent-yellow; `.kedit-card__badge` display 700 10px uppercase padding 3px 8px border 2px ink border-radius var(--radius-pill) background accent-yellow color ink; `.kedit-card__body` display grid gap 8px padding 14px min-width 0; `.kedit-card__label` slab 700 10px uppercase tracking ink-soft margin 0; `.kedit-card__name` display 800 `clamp(22px, 3vw, 28px)/1.05` uppercase ink margin 0 overflow-wrap anywhere (selector `.kedit-page .kedit-card__name` agar menang dari `.admin-content p`); `.kedit-card__slug` flex wrap align-center gap 8px margin 0; `.kedit-card__slug-label` slab 700 10px uppercase tracking ink-soft; `.kedit-card__slug-value` font UI 13px/1.3 ink-soft background paper-light border 1px dashed rgba(27, 27, 27, 0.3) padding 3px 7px overflow-wrap anywhere; `.kedit-card__note` UI 14px/1.5 ink-soft margin 0 overflow-wrap anywhere; `.kedit-card__note-empty` font-style italic color ink-soft; `.kedit-preview__hint` UI 12px/1.45 ink-soft margin 0 border-left 3px solid accent-orange padding-left 10px max-width none.
- **Sheet & form**: `.kedit-page .kedit-sheet` position relative, display grid gap 16px, padding 18px, border 2px ink, background paper-light, box-shadow 6px 6px rgba tinta 0.14, min-width 0; `::before` garis oranye atas. `.kedit-sheet__head` flex wrap align-center justify-between gap 10px padding-bottom 12px border-bottom 2px ink; `.kedit-sheet__kicker` slab 700 10px uppercase tracking accent-red margin 0; `.kedit-sheet__title` display 800 `clamp(24px, 3.4vw, 32px)/1` uppercase ink margin 0 overflow-wrap anywhere (`.kedit-page .kedit-sheet__title`); `.kedit-sheet__stamp` border 2px accent-red color accent-red slab 700 11px uppercase tracking padding 4px 8px transform rotate(2deg). `.kedit-form` display grid gap 16px. `.kedit-field` display grid gap 6px min-width 0. `.kedit-field__label` display 700 12px/1.2 display-font uppercase tracking 0.08em ink margin 0; `.kedit-field__help` UI 12px/1.45 ink-soft margin 0 max-width 60ch. `.kedit-page .kedit-field__input` width 100% max-width none min-height 44px padding 10px 12px border 2px solid rgba(27, 27, 27, 0.45) border-radius 0 (atau `var(--radius-label)`) background var(--color-paper) color ink font 500 15px/1.5 var(--font-ui), transition `border-color 180ms var(--ease-out), background-color 180ms var(--ease-out), box-shadow 180ms var(--ease-out)`; `:focus` border-color ink background paper-light box-shadow 3px 3px 0 rgba tinta 0.18; jangan `outline: none` (biarkan `:focus-visible` base atau tambah `outline: 3px solid var(--color-accent-orange); outline-offset: 2px`). `.kedit-field__input--textarea` min-height 132px resize vertical line-height 1.5. `.kedit-slug` flex wrap align-center gap 8px margin 0; `.kedit-slug__value` font UI 13px/1.3 ink-soft background paper border 1px dashed rgba tinta 0.3 padding 3px 7px overflow-wrap anywhere; `.kedit-form__actions` flex wrap align-center justify-content flex-end gap 10px padding-top 14px border-top 1px dashed rgba tinta 0.2. `.kedit-btn` inline-flex align-center justify-center gap 6px min-height 44px padding 9px 18px border 2px solid ink border-radius var(--radius-label) font display 700 13px/1 uppercase tracking 0.08em text-align center transition `background-color 180ms var(--ease-out), color 180ms var(--ease-out), transform 180ms var(--ease-out), box-shadow 180ms var(--ease-out)`; hover translateY(-1px); active translateY(1px). `.kedit-page .kedit-btn--ghost` background var(--color-paper-light) color ink; hover background rgba tinta 0.08. `.kedit-page .kedit-btn--primary` background var(--color-accent-orange) color ink box-shadow 4px 4px 0 rgba tinta 0.2; hover background var(--color-accent-yellow); `.kedit-page .kedit-btn[type="submit"]` wajib ada untuk mengalahkan `.admin-content button[type="submit"]` tanpa `!important`.
- **Alert**: `.kedit-page .kedit-alert` border 2px ink border-left 8px solid accent-red background paper-light box-shadow 4px 4px rgba tinta 0.14 padding 12px 14px; `.kedit-alert__title` display 700 13px uppercase tracking ink margin 0 0 6px; `.kedit-alert__list` list-style disc padding-left 20px margin 0 UI 14px/1.5 ink. Semua selector alert ≥2 class.
- **Override `admin.css`**: setiap aturan untuk elemen di dalam `.admin-content` memakai minimal `.kedit-page .kedit-...` (≥2 class), termasuk `h2`/`p`/`label`/`input`/`textarea`/`button[type="submit"]`; tanpa `!important`.
- **Responsif (mobile-first)**:
  - Default: `.kedit-layout` 1 kolom; preview di atas sheet (urutan DOM); tanpa lebar tetap >viewport; `min-width: 0` pada root/layout/preview/sheet/field/card/body.
  - `@media (min-width: 1024px)`: `.kedit-page .kedit-layout { grid-template-columns: minmax(260px, 340px) minmax(0, 1fr); gap: 22px; }`; `.kedit-page .kedit-preview { position: sticky; top: 84px; align-self: start; }`; `.kedit-page .kedit-sheet { padding: 22px; }`.
  - `@media (max-width: 520px)`: `.kedit-page .kedit-field__input { font-size: 16px; }` (mencegah zoom iOS); `.kedit-page .kedit-preview, .kedit-page .kedit-sheet { padding: 14px; }`; `.kedit-page .kedit-head__side { width: 100%; }`; `.kedit-page .kedit-form__actions { flex-direction: column-reverse; align-items: stretch; }`; `.kedit-page .kedit-btn { width: 100%; }`; tombol/link tetap `min-height: 44px`.
  - `@media (max-width: 480px)`: `.kedit-page { gap: 14px; }`; `.kedit-page .kedit-card__body { padding: 12px; }`; `.kedit-page .kedit-preview, .kedit-page .kedit-sheet { box-shadow: 4px 4px 0 rgba(27, 27, 27, 0.14); }`; `.kedit-page .kedit-sheet__head { align-items: flex-start; }`; judul tetap memakai `clamp`.
- **Reduced motion**: blok `@media (prefers-reduced-motion: reduce)` **paling akhir** di file, datar (satu level, tanpa nesting), tanpa aturan CSS lain setelahnya. Matikan `animation: none; transition: none;` pada `.kedit-page .kedit-head`, `.kedit-page .kedit-stamp`, `.kedit-page .kedit-preview`, `.kedit-page .kedit-card`, `.kedit-page .kedit-sheet`, `.kedit-page .kedit-field`, `.kedit-page .kedit-form__actions`, `.kedit-page .kedit-alert`, `.kedit-page .kedit-btn`, `.kedit-page .kedit-back`, `.kedit-page .kedit-preview::before`, `.kedit-page .kedit-sheet::before`; netralkan hover/active transform (`.kedit-page .kedit-btn:hover`, `.kedit-page .kedit-btn:active`, `.kedit-page .kedit-back:hover` → `transform: none`). Tanpa `!important`.
- **Target performa**: satu file CSS statis tanpa gambar/base64/font/import, tanpa loop, animasi hanya `opacity`/`transform`, transisi hanya properti eksplisit; tidak ada dekorasi yang memicu reflow berulang.

### 5.5 Kontrak Tes (`tests/Feature/Admin/AdminCategoryEditPageFrontendTest.php`)

Pakai `RefreshDatabase`, helper `admin(): User` (`User::factory()->create(['role' => UserRole::ADMIN])`), `actingAs($admin)`, `Category::factory()`. Ikuti gaya `AdminCategoriesPageFrontendTest`. **Enam method**:

1. `test_edit_page_loads_only_category_edit_assets` — GET `route('admin.categories.edit', $category)` admin → 200; lihat `css/admin-category-edit.css`; tidak lihat `admin-categories.css`, `admin-categories.js`, `admin-products.css`, `admin-products.js`, `admin-product-edit.css`, `admin-product-edit.js`, `admin-category-edit.js`, `js/retro.js`, `@vite`, `cdn.jsdelivr`, `cdnjs`, `unpkg`; GET `route('admin.categories.index')` dan `route('admin.dashboard')` tidak memuat `admin-category-edit.css`.
2. `test_category_edit_css_exists_and_follows_contract` — file `public/css/admin-category-edit.css` ada & non-kosong; strip komentar; `substr_count($css, '@keyframes') === 7`; ekstrak nama keyframe dan bandingkan ter-sort dengan `kedit-card-in`, `kedit-field-in`, `kedit-head-in`, `kedit-preview-in`, `kedit-rule-in`, `kedit-sheet-in`, `kedit-stamp-in`; tiap blok keyframe hanya properti `opacity`/`transform` dan hanya frame `from|to|0%|100%`; semua nilai `(\d+(?:\.\d+)?)ms` ≤500; ada `min-width: 1024px`, `max-width: 520px`, `max-width: 480px`, `grid-template-columns: minmax(260px, 340px) minmax(0, 1fr)`, `position: sticky`, `overflow-wrap: anywhere`, `min-height: 44px`, `.kedit-preview::before`, `.kedit-sheet::before`; tidak ada `!important`, `overflow-x`, `backdrop-filter`, `infinite`, `@import`, `url(`, `@font-face`, `@media print`, `transition: all`, `animation-iteration-count`; tidak ada hex `#[0-9a-fA-F]{3,8}`; semua match `rgba\([^)]*\)` harus berawalan `rgba(27, 27, 27,` dan setelah dihapus tidak tersisa `rgba?\(|hsla?\(`; setelah blok keyframe & prelude `@media[^{]*\{` dihapus, setiap selector (split koma) diawali `.kedit-`; jumlah selector terperiksa > 30; tidak ada `.indeks-`, `.pform-`, `.stock-`, `.cat-strip`; blok `@media (prefers-reduced-motion: reduce)` cocok dengan `'/@media\s*\(prefers-reduced-motion:\s*reduce\)\s*\{\s*(?:[^{}]+\{[^{}]*\}\s*)+\}\s*$/'`; ekstrak blok tersebut dan pastikan ada aturan berisi `animation: none;` + `transition: none;` yang memuat `.kedit-sheet`.
3. `test_edit_page_renders_identity_preview_card_and_form_contract` — kategori `Aksesoris` slug `aksesoris` description `Pelengkap gaya harian.`; GET edit → 200; lihat `Buku Indeks Toko`, `Edit Kategori`, `Revisi Indeks`, `Kembali ke Indeks`, `Kartu Tersimpan`, `Kartu Indeks Saat Ini`, `Kartu #` + ID terpad 3 digit, `Tersimpan`, `Aksesoris`, `aksesoris`, `Pelengkap gaya harian.`, `Slug saat ini`, `Slug dibuat ulang otomatis jika nama diubah.`, `Nama Kategori`, `Deskripsi (opsional)`, `Simpan Perubahan`, `Batal`; lihat `route('admin.categories.update', $category)` (false), `method="POST"` (false), `name="_method" value="PUT"` (false), `name="_token"` (false), `name="name"` + `value="Aksesoris"` + `required` + `maxlength="100"` (false), `name="description"`, link `route('admin.categories.index')` (false), `aria-labelledby="kedit-preview-title"` (false), `aria-labelledby="kedit-form-title"` (false); tidak lihat `bg-red-50`, `Periksa kembali input Anda:`.
4. `test_edit_page_has_no_delete_action_or_dialog` — kategori (+ opsional 1 produk); GET edit; hitung `substr_count($html, 'action="'.route('admin.categories.update', $category).'"') === 1`; `assertDontSee(route('admin.categories.destroy', $category), false)`; `assertDontSee('name="_method" value="DELETE"', false)`; `assertDontSee('<dialog', false)`; `assertDontSee('onsubmit', false)`; `assertDontSee('confirm(', false)`; `assertDontSee('Hapus', false)`; `assertDontSee('admin.categories.destroy', false)`.
5. `test_edit_page_shows_validation_errors_and_old_input` — kategori `Kaos Polos` description `Lama.`; kirim PUT invalid dari edit: `$this->actingAs($admin)->from(route('admin.categories.edit', $category))->put(route('admin.categories.update', $category), ['name' => '', 'description' => 'Draf baru.'])` → redirect ke edit + `assertSessionHasErrors('name')`; ikuti redirect GET edit → lihat `class="kedit-alert"` (false), `role="alert"` (false), `Periksa kembali isian berikut:`, draf `Draf baru.` di textarea, nilai lama `Kaos Polos` masih tampil di preview; DB kategori tetap `Kaos Polos`/`Lama.`. Skenario kedua: nama 101 karakter (`str_repeat('a', 101)`) → `assertSessionHasErrors('name')`; ikuti redirect → nilai 101 karakter ter-escape tampil sebagai old input (di `value`) dan alert tetap tampil. Pastikan tidak lihat teks partial lama `Periksa kembali input Anda:`.
6. `test_edit_page_escapes_values_and_handles_empty_description` — kategori nama `Kaos <b>Spesial</b> & "Co"`, slug `kaos-spesial-co`, description `<script>alert(1)</script> Catatan panjang`; GET edit → 200; `assertDontSee('<script>alert(1)</script>', false)`, `assertDontSee('<b>Spesial</b>', false)`; `assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)`, `assertSee('&lt;b&gt;Spesial&lt;/b&gt;', false)`, `assertSee('&quot;Co&quot;', false)`; kategori kedua `description` null (atau `'   '`) → GET edit → `assertSee('Belum ada deskripsi.')`; uji juga deskripsi >140 karakter berakhiran `AKHIR-DESKRIPSI` → `assertSee(e(\Illuminate\Support\Str::limit($longDescription, 140)), false)` di preview dan teks penuh tetap ada di textarea.

Baseline total: 205 + 6 = **211 passed**. Jika tes existing gagal karena teks/atribut hilang, perbaiki view agar kontrak existing tetap ada; **jangan mengubah tes existing**.

## 6. Daftar Task

Kerjakan berurutan. Tiap task selesai hanya jika kriteria selesai dan verifikasi dijalankan. Jangan commit.

### T1 — Siapkan baseline & baca referensi
- **Prasyarat**: tidak ada.
- **File**: baca `AGENTS.md`, `CHECKPOINT.md`, `routes/web.php`, `app/Http/Controllers/Admin/CategoryController.php`, `app/Http/Requests/Admin/CategoryRequest.php`, `app/Models/Category.php`, `database/migrations/2026_12_13_000002_create_categories_table.php`, `resources/views/admin/categories/edit.blade.php`, `resources/views/layouts/app.blade.php`, `resources/views/layouts/navigation.blade.php`, `resources/views/admin/partials/{flash,errors}.blade.php`, `resources/views/admin/categories/index.blade.php`, `public/css/{base,admin,admin-categories}.css`, `tests/Feature/Admin/{AdminCategoryTest,AdminCategoriesPageFrontendTest}.php`, `tests/Feature/FrontendAssetsTest.php`, `plans/design-spec-retro-merch-store.md`, `plans/PLAN-11-ADMIN-CATEGORIES-PAGE-RETRO.md`, `plans/PLAN-10-ADMIN-PRODUCT-EDIT-PAGE-RETRO.md`.
- **Langkah**: catat token `base.css`, fallback `admin.css` yang mengenai form/teks, kontrak `old()`+validasi, dan pola 7 keyframe/tes CSS; pastikan prefix `.kedit-` belum terpakai. Jangan mengubah file.
- **Edge case**: angka baseline di `AGENTS.md` (155) basi; gunakan hasil tes aktual/CHECKPOINT (205). Jangan reset/stash working tree yang sudah kotor dari PLAN-01–11.
- **Kriteria selesai**: baseline dan kontrak dipahami; tidak ada file berubah.
- **Verifikasi**: `php artisan test` → `Tests: 205 passed`; `git status --short` mencatat dirty tree existing dan tidak ada file yang dihapus/rollback.
- **Risiko**: rendah.

### T2 — Tulis CSS `public/css/admin-category-edit.css` [BARU]
- **Prasyarat**: T1.
- **File**: `public/css/admin-category-edit.css` [BARU].
- **Langkah**: tulis CSS sesuai §5.4 dengan urutan: root/layout → header/stempel/back → preview/card → sheet/form/field/slug/actions/button → alert → 7 keyframe → media `min-width:1024px` → `max-width:520px`/`480px` → blok `prefers-reduced-motion` paling akhir. Semua selector diawali `.kedit-`; warna hanya token + `rgba(27, 27, 27, ...)`; pastikan selector tombol memakai `.kedit-page .kedit-btn[type="submit"]` agar menang `admin.css`; tanpa `!important`, hex, `overflow-x`, `backdrop-filter`, `infinite`, `url(`, `@import`, `transition: all`, `animation-iteration-count`.
- **Edge case**: `admin.css` memberi `max-width: 460px` dan background putih pada input → override dengan `max-width: none` dan `background: var(--color-paper)`; `label`/`p`/`h2` fallback → selector ≥2 class; `transform` hover jangan bentrok dengan animasi `both` → animasi pada `.kedit-preview`/`.kedit-sheet`/`.kedit-field`, hover hanya pada `.kedit-btn`/`.kedit-back`; pastikan `.kedit-preview::before`/`.kedit-sheet::before` tidak membuat overflow horizontal (left/right -2px di dalam border yang `position: relative`).
- **Kriteria selesai**: file ada; seluruh kontrak §5.4 terpenuhi; tidak ada file lain tersentuh.
- **Verifikasi**:
  - `(Select-String -Path public/css/admin-category-edit.css -Pattern '@keyframes' -AllMatches).Matches.Count` → `7`.
  - `Select-String -Path public/css/admin-category-edit.css -Pattern '!important|overflow-x|backdrop-filter|infinite|@import|url\(|@font-face|@media print|transition:\s*all|animation-iteration-count'` → tidak ada match.
  - `Select-String -Path public/css/admin-category-edit.css -Pattern '#[0-9a-fA-F]{3,8}|rgba\((?!27, 27, 27,)|(?<!a)rgb\(|hsl\('` → tidak ada match.
  - `Select-String -Path public/css/admin-category-edit.css -Pattern '\.(indeks|pform|stock|cat)-'` → tidak ada match.
  - `git diff --check` → bersih.
- **Risiko**: sedang.

### T3 — Tulis ulang `resources/views/admin/categories/edit.blade.php`
- **Prasyarat**: T2.
- **File**: `resources/views/admin/categories/edit.blade.php` (rewrite total, tracked bersih).
- **Langkah**: susun view persis §5.3: `@push('styles')` di atas `<x-app-layout>` (tanpa `@push('scripts')`); root `.kedit-page`; header hero + stempel + link kembali; `@include('admin.partials.flash')`; alert error lokal; `.kedit-layout` berisi `.kedit-preview` (kartu data tersimpan) dan `.kedit-sheet` (form update `@csrf @method('PUT')`, field `name`/`description` dengan `old()`, slug statis, catatan, aksi Batal/Simpan Perubahan). Jangan memakai `<x-slot name="header">`, `@include('admin.partials.errors')`, dialog/hapus, atau relasi model.
- **Edge case**: `old('name', $category->name)` dan `old('description', $category->description)` wajib; `filled()` untuk deskripsi kosong/whitespace; `Str::limit` hanya di preview; teks existing `Edit Kategori`, nama, slug tetap muncul untuk `AdminCategoryTest`; jangan lupa `maxlength="100"` dan `required` pada input nama; `aria-describedby` menunjuk ID yang ada; `@method('PUT')` menghasilkan `name="_method" value="PUT"`.
- **Kriteria selesai**: view memuat seluruh kontrak §5.3; `AdminCategoryTest` tetap hijau; tidak ada error Blade.
- **Verifikasi**: `php artisan test --filter=AdminCategoryTest` → `Tests: 10 passed`; `php artisan view:cache` lalu `php artisan view:clear` (opsional, memastikan kompilasi Blade); `git diff --check`.
- **Risiko**: sedang.

### T4 — Tulis tes isolasi aset, kontrak CSS, dan struktur halaman [BARU]
- **Prasyarat**: T2, T3.
- **File**: `tests/Feature/Admin/AdminCategoryEditPageFrontendTest.php` [BARU].
- **Langkah**: buat kelas tes dengan helper admin; tulis method 1, 2, 3, 4 §5.5. Ikuti pola regex `AdminCategoriesPageFrontendTest::test_category_css_contract_responsive_and_forbidden` untuk ekstraksi keyframe/selector/reduced-motion; gunakan `assertSee(..., false)` untuk markup/atribut.
- **Edge case**: halaman memuat 2 form logout dari navigation sehingga jumlah `<form>` bukan 1 → hitung `action="..."` form update / `_method` PUT, bukan total form; `assertDontSee` teks `Hapus` hanya aman karena tidak ada copy `Hapus` di edit/layout; `assertSee` teks `&quot;` membutuhkan `false`; jangan assert urutan atribut.
- **Kriteria selesai**: 4 method hijau; tidak mengubah tes existing.
- **Verifikasi**: `php artisan test --filter=AdminCategoryEditPageFrontendTest` → `Tests: 4 passed`; `php artisan test --filter=AdminCategoryTest` tetap `10 passed`; `git diff --check`.
- **Risiko**: sedang.

### T5 — Tulis tes error validasi, old input, escaping, dan deskripsi kosong
- **Prasyarat**: T4.
- **File**: `tests/Feature/Admin/AdminCategoryEditPageFrontendTest.php`.
- **Langkah**: tambah method 5 dan 6 §5.5. Untuk error validasi gunakan `from(route(...))->put(...)`, lalu `followingRedirects()` atau GET ulang route edit; pastikan old input tampil dan DB tidak berubah. Untuk escaping pakai nama/deskripsi berisi `<script>`/`<b>`/`&`/kutip; untuk deskripsi kosong cek `Belum ada deskripsi.`.
- **Edge case**: pesan error validasi default server bisa berbahasa Inggris (jangan assert teks pesan spesifik, cukup alert dan `$errors`); `e()` menghasilkan `&quot;`; kategori dengan `description => null` atau `'   '` harus memakai `filled()` false; nilai 101 karakter di old input wajib ter-escape; jangan gunakan nama acak faker untuk assert teks.
- **Kriteria selesai**: total file tes = 6 method hijau; `AdminCategoryTest` tetap hijau.
- **Verifikasi**: `php artisan test --filter=AdminCategoryEditPageFrontendTest` → `Tests: 6 passed`; `git diff --check`.
- **Risiko**: sedang.

### T6 — Pengujian penuh, pembersihan, dan laporan
- **Prasyarat**: T1–T5.
- **File**: tidak ada file baru; hanya verifikasi.
- **Langkah**: jalankan seluruh suite; cek whitespace git; tinjau `git diff --stat`/`git status --short` memastikan hanya target berubah/baru: `resources/views/admin/categories/edit.blade.php` (modified), `public/css/admin-category-edit.css` (baru), `tests/Feature/Admin/AdminCategoryEditPageFrontendTest.php` (baru), dokumen rencana ini. Jangan commit. Pastikan CSS tidak memuat `rgba` non-tinta, JS tidak ada yang ditambah, dan tidak ada file di luar scope berubah.
- **Kriteria selesai**: `php artisan test` → **211 passed**, 0 failed; `git diff --check` bersih; daftar file sesuai cakupan.
- **Verifikasi (jalankan persis)**:
  - `php artisan test` (harap `Tests: 211 passed`).
  - `git diff --check`.
  - `git status --short`.
- **Risiko**: rendah.

## 7. Pengujian Akhir

**Normal (harus hijau)**
- `php artisan test` → 205 existing + 6 baru = **211 passed**, 0 failed.
- `php artisan test --filter=AdminCategoryEditPageFrontendTest` → 6 passed.
- `php artisan test --filter=AdminCategoryTest` → 10 existing passed (edit 200 + `Kaos Polos` + `kaos-polos`, update redirect/DB).
- `git diff --check` → tanpa whitespace error.
- Manual (opsional, server lokal): login admin → `/admin/categories/{id}/edit`; cek 320/375/768/1024/1440 px tanpa scroll horizontal; <1024 px satu kolom, ≥1024 px dua kolom (preview sticky); kartu tersimpan menampilkan data DB; form prefill; submit valid mengubah nama/deskripsi, slug berubah bila nama berubah, redirect ke index + flash `Kategori berhasil diperbarui.`; error validasi menampilkan alert dan mempertahankan old input; tidak ada tombol Hapus/dialog; Batal/kembali ke indeks berfungsi; OS reduced motion → tanpa animasi/transform.

**Gagal (harus tertolak/tertangani)**
- `name` kosong / >100 karakter / bukan string → 302 kembali ke edit + `$errors` + old input; `.kedit-alert` tampil; DB tidak berubah; kategori tetap ada.
- `description` bukan string → error validasi; old input dipertahankan.
- Guest → redirect login; customer → 403 (existing).
- Kategori tidak ada (ID asal) → 404 (existing route binding).
- Nama/deskripsi berisi `<script>`/`<b>`/`&`/kutip → ter-escape di preview, meta, dan `value`/textarea; tidak ada XSS; tidak ada 500.

**Batas/edge**
- Deskripsi `null`, `''`, atau spasi saja → preview `Belum ada deskripsi.`; textarea kosong.
- Deskripsi >140 karakter → preview terpotong `...`; textarea tetap menyimpan teks penuh via `old()`.
- Nama 100 karakter/slug panjang → wrap di header/preview/form; tidak overflow horizontal di 320 px.
- Kategori dengan produk (termasuk soft-deleted) tetap bisa dibuka halaman edit (tidak ada query relasi); tidak ada aksi hapus.
- JS dimatikan → halaman & form tetap berfungsi penuh (tidak ada JS yang dibutuhkan).
- `prefers-reduced-motion: reduce` → semua animasi/transisi mati; hover/active transform netral.
- Validasi error + old input + preview data tersimpan tampil bersamaan tanpa saling menimpa.

## 8. Risiko dan Rollback

**Risiko**

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Teks existing `Edit Kategori`/nama/slug hilang | `AdminCategoryTest` gagal | Pertahankan heading `Edit Kategori`, meta nama+slug, dan slug di preview/form; jalankan filter setelah T3 |
| Prefix `.kedit-` bentrok | Selector/aset bocor | Sudah dicek 0 match; tes forbids `.indeks-`, `.pform-`, `.stock-`, `.cat-strip` |
| CSS kalah dari fallback `admin.css` | Input/label/judul ganda/tidak konsisten | Selector `.kedit-page .kedit-...` (≥2 class), `.kedit-btn[type="submit"]`; tanpa `!important` |
| Header di luar `.admin-content` | Aturan header tidak mengenai | Header diletakkan di dalam `.kedit-page` di dalam `.admin-content` (tanpa header slot) |
| Animasi `fill-mode: both` mengunci transform hover | Tombol tidak merespons hover | Animasi hanya di panel/field; hover transform hanya pada `.kedit-btn`/`.kedit-back`; reduced motion mematikan keduanya |
| Keyframe >7/properti selain opacity/transform/durasi >500ms | Kontrak motion/performa gagal | Tulis persis §5.4; method 2 tes menghitung dan memvalidasi |
| Warna hex/`rgb`/`hsl` lain/`!important` lolos | Palet bocor/konflik | Tes method 2 memeriksa; gunakan token & `rgba(27, 27, 27, ...)` saja |
| `@media` reduced-motion tidak terakhir/tidak datar | Kontrak reduced motion gagal | Letakkan blok di paling akhir; hanya selector `animation/transition: none` dan `transform: none` |
| Highlighter CSS memicu scroll horizontal di 320 px | Layout rusak | Mobile-first 1 kolom; `min-width: 0`; `overflow-wrap: anywhere`; tanpa lebar tetap; tes/tinjau manual |
| Lazy loading karena akses relasi | Exception di dev/test | Hanya `$category->id/name/slug/description`; jangan `$category->products` |
| Lupa `@csrf`/`@method('PUT')`/action | Update 419/405 | Pertahankan form existing; method 3 assert `name="_method" value="PUT"` + `name="_token"` |
| Tombol/dialog hapus tak sengaja ditambah | Di luar keputusan user + behavior baru | Method 4 assert tidak ada aksi destroy/dialog/`onsubmit`/`Hapus` |
| Deskripsi XSS / atribut pecah | Celah keamanan | Semua output `{{ }}`; `Str::limit` sebelum escaping; tanpa `{!! !!}` |
| Total tes salah (AGENTS 155) | Target keliru | Baseline aktual 205 → target 211; hitung 6 method baru |
| File di luar scope berubah | Regresi halaman lain | Hanya rewrite edit + 2 file baru + dokumen; T6 cek `git status`; jangan commit |

**Rollback**
1. Pulihkan `resources/views/admin/categories/edit.blade.php` (tracked bersih): `git restore -- resources/views/admin/categories/edit.blade.php`. **Jangan** reset/stash seluruh working tree karena perubahan PLAN-01–11 dan file untracked lain belum di-commit.
2. Hapus tepat file baru: `public/css/admin-category-edit.css` dan `tests/Feature/Admin/AdminCategoryEditPageFrontendTest.php` (dan dokumen rencana ini bila perlu). Jangan memakai `git clean -fd` (akan menghapus file untracked plan/aset existing).
3. Jalankan `php artisan test` → kembali **205 passed**; `git status --short` memastikan tidak ada sisa file target.
4. Tidak ada rollback DB/migration karena tidak ada perubahan skema/data/route/controller.

## 9. Asumsi dan Pertanyaan Terbuka

**Asumsi**
- `CategoryController::edit()`, `update()`, `CategoryRequest`, route resource, model, migration, factory, dan cache tidak berubah selama eksekusi.
- Token CSS yang dipakai benar-benar ada di `public/css/base.css` (§3); bila saat eksekusi nama token berbeda, baca ulang file dan sesuaikan dengan token existing tanpa menambah hex/`!important`.
- Prefix `.kedit-` bebas konflik (sudah dicek 0 match di repo).
- `$category` selalu ada pada view edit (route model binding); hanya atribut `id`, `name`, `slug`, `description` yang diakses; tidak memerlukan eager loading.
- `filled()` menganggap `null`, string kosong, dan whitespace sebagai kosong; `Str::limit` tersedia via `Illuminate\Support\Str`.
- Browser target modern mendukung CSS custom properties, `clamp()`, grid, sticky, keyframes; tanpa JS seluruh alur tetap bekerja.
- Baseline tes = 205 passed (CHECKPOINT 2026-12-26); target = 211 passed; `AGENTS.md` angka 155 basi.
- Copy UI berbahasa Indonesia; pesan validasi error mengikuti locale server dan ditampilkan apa adanya dari `$errors->all()`.

**Pertanyaan terbuka**: tidak ada yang memblokir. Bila saat eksekusi ditemukan nama token/kolom/kelas berbeda dari asumsi, ikuti kode aktual dengan tetap mempertahankan perilaku, teks wajib, dan kontrak §5.3–§5.5; jangan menambah package, JS, endpoint, migrasi, atau fitur di luar cakupan tanpa konfirmasi user.

**Usulan tambahan (di luar cakupan, jangan dikerjakan tanpa persetujuan)**
- Tombol `Hapus kategori` di halaman edit dengan dialog konfirmasi kustom + fallback `confirm()` native.
- Pratinjau slug otomatis/penghitung karakter nama (JS progressive enhancement).
- File terjemahan `lang/id` untuk pesan validasi berbahasa Indonesia.
- Ekstraksi komponen/partial form admin bersama untuk halaman create/edit kategori.
