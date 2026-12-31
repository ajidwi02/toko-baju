# PLAN-15 — Beranda Toko Responsif dengan Motion Halus (Retro "Katalog Cetak")

> Dokumen eksekusi untuk junior programmer / model AI kecil.
> Kerjakan task berurutan. Jangan improvisasi di luar dokumen.
> Dokumen ini hanya rencana; jangan mengubah kode sebelum task dikerjakan terpisah.

## 1. Tujuan dan Hasil Akhir

Beranda `GET /` tetap memakai identitas **Katalog cetak** retro (seluruh section, copy, palet, font, dan urutan konten sama), tetapi tata letaknya dirapikan agar proporsional di 320–1440 px—terutama kartu produk unggulan di mobile, kartu produk compact, hero, dan strip kategori—tanpa scroll horizontal dan dengan target sentuh minimal 44 px. Motion dibuat halus dan hemat: entrance hero scoped, stagger kartu saat section reveal memakai `retro.js` yang sudah ada, transisi hover/focus/tap, aturan cetak yang tergambar saat reveal, tanpa loop, tanpa JS baru, dan menghormati `prefers-reduced-motion`. Semua kontrak lama tetap: 8 produk aktif terbaru (4 kartu unggulan + 4 kartu rack), kategori + rubrik, harga minimum di tag hero, empty state, serta seluruh copy dan heading. Hanya `resources/views/home.blade.php` (tambah wrapper + push CSS), `public/css/home.css` [BARU], dan `tests/Feature/HomePageFrontendTest.php` [BARU] yang disentuh; target baseline 224 → **230 passed**.

## 2. Cakupan dan Non-Cakupan

**Termasuk**
- `resources/views/home.blade.php` — tambah `@push('styles')` untuk `public/css/home.css` dan wrapper `<div class="home-page">`; copy, section, partial, dan logika `@php` tetap.
- `public/css/home.css` [BARU] — seluruh perbaikan responsif dan motion ber-scope `.home-page`.
- `tests/Feature/HomePageFrontendTest.php` [BARU] — 6 tes (isolasi aset, kontrak CSS/responsif/motion, markup + 8 produk, empty state, escaping + media fallback, harga minimum + tautan kategori).
- `plans/PLAN-15-HOME-PAGE-RESPONSIVE-MOTION-RETRO.md` [BARU] — dokumen ini.

**TIDAK termasuk**
- Mengubah `public/css/storefront.css`, `public/css/base.css`, `public/js/retro.js`, `resources/views/layouts/shop.blade.php`, `resources/views/layouts/_shop-links.blade.php`, atau CSS/JS halaman lain.
- Mengubah partial bersama: `resources/views/products/_retro-card.blade.php`, `products/_tee.blade.php`, `products/_price.blade.php`, `home/_hero-art.blade.php`, `home/_rack-card.blade.php`, `partials/*`.
- Backend: `routes/web.php`, `HomeController`, model `Product`/`Category`/`ProductImage`, migration, factory, seeder, controller admin/customer lain.
- Menu/header/footer atau halaman lain (`/products`, `/cart`, `/checkout`, `/orders`, `/admin/*`, auth).
- File JS baru (`public/js/home.js`), package baru (composer/npm), build tool, `@vite`, CDN, font/gambar baru, Alpine, AJAX/fetch, tambahan endpoint/query/migrasi.
- Mengubah tes existing, `AGENTS.md`, `CHECKPOINT.md`, atau melakukan commit.

**Keputusan user yang sudah dikunci**
1. **Pertahankan identitas**: konsep Katalog cetak, palet, font, copy, dan urutan section tetap; fokus pada proporsi mobile, kerapian daftar produk, dan motion.
2. **Kartu produk mobile**: 2 kolom pada lebar ≥360 px dan 1 kolom di bawah 360 px; info kartu distack vertikal; deskripsi disembunyikan di <480 px; harga tidak terpotong.
3. **Motion halus dan hemat**: CSS-only; entrance stagger opacity/transform; transisi hover/focus/tap; tanpa loop; memakai reveal `retro.js` yang ada dan `prefers-reduced-motion`.
4. **Semua section dan copy dipertahankan**: hero, strip kategori, Pilihan edisi ini + Rubrik, Masih di edisi ini, closing band, dan seluruh copy tetap.
5. **Aset khusus home**: `public/css/home.css` via `@push('styles')`; tidak mengubah `storefront.css`, `retro.js`, `base.css`, layout, atau partial bersama; tambah `HomePageFrontendTest.php`.

## 3. Kondisi Kode Saat Ini

- **Route** `routes/web.php:21`: `Route::get('/', [HomeController::class, 'index'])->name('home');` (publik, middleware `web`).
- **Controller** `app/Http/Controllers/HomeController.php:10-23`: `Category::cached()` lalu `Product::query()->active()->with(['primaryImage', 'category'])->latest('id')->take(8)->get()`; `return view('home', compact('categories', 'products'));`. Tidak ada N+1; tidak perlu diubah.
- **View** `resources/views/home.blade.php` (115 baris): `@extends('layouts.shop')`, title `Beranda — Toko Baju Online`, `@php` membagi `$featured = $products->take(4)` dan `$rest = $products->slice(4)->values()` serta `$minPrice = $products->min('price')`. Urutan: (1) hero (`hero__grid`, copy, `_hero-art`, `hero-tag` "Mulai dari"); (2) `nav.cat-strip#kategori`; (3) `section.section[data-reveal]` "Pilihan edisi ini" + `featured-layout` (`featured-grid` 4× `products._retro-card` + `aside.rubric`); (4) `section.section[data-reveal]` "Masih di edisi ini" + `rack-grid` 4× `home._rack-card`; (5) `section.closing-band[data-reveal]`; fallback `p.notice.home-empty` berisi `Belum ada produk di edisi ini. Silakan kembali lagi nanti.`.
- **Layout** `resources/views/layouts/shop.blade.php:10-16`: Google Fonts Barlow Condensed + Roboto Slab, `css/base.css`, `css/storefront.css`, lalu `@stack('styles')`; `:44-49` `<main id="konten" class="shop-main">`; `:73` `js/retro.js` defer + `@stack('scripts')`. Layout dipakai semua halaman toko—**jangan diubah**; `@push('styles')` dari view home sudah cukup.
- **Partial**:
  - `resources/views/home/_hero-art.blade.php` (13 baris): SVG kaos dekoratif `aria-hidden="true"`.
  - `resources/views/home/_rack-card.blade.php` (34 baris): `<a class="rack-card">` → `rack-card__media` (SVG `_tee` + `img` opsional `loading="lazy" width="480" height="480" onerror="this.remove()"`) → `rack-card__body` (kategori, nama, `_price`). Hanya dipakai home.
  - `resources/views/products/_retro-card.blade.php` (53 baris): `<a class="retro-card" style="--tone: ...">` → head (kategori + retailer) → media (`_tee` + `img` lazy 480×480) → info (nama, deskripsi 2 baris, `_price`). Dipakai juga oleh katalog `/products`—**jangan diubah**; override hanya lewat `.home-page ...`.
  - `products/_tee.blade.php` (SVG), `products/_price.blade.php` (`<p class="price" aria-label="Rp ...">` dengan pecahan `aria-hidden`). Dipakai lintas halaman—**jangan diubah**.
- **CSS existing** `public/css/storefront.css` (2142 baris): blok shell + beranda di baris 1–1045; blok katalog mulai 1047; detail produk mulai 1506. Yang relevan untuk masalah mobile:
  - `.featured-grid` selalu 2 kolom (`673-677`); `@media (max-width: 420px)` hanya mengecilkan gap jadi 10 px (`679-683`).
  - `.retro-card` memakai `aspect-ratio: 1 / 0.96; min-height: 250px;` (`687-701`). Di 320 px setiap kartu 2 kolom hanya ±139–159 px lebar tetapi tinggi minimal 250 px sehingga rasio melar; `.retro-card__info` adalah satu baris flex nama+deskripsi di kiri dan harga di kanan (`779-788`), sementara `@supports (container-type: inline-size)` memaksa harga minimal **30 px** (`832-834`). Ini penyebab utama daftar produk terlihat berantakan/terpotong di mobile.
  - `.retro-card__retailer` hanya disembunyikan di <380 px (`742-746`); `.retro-card__desc` 2 baris (`805-815`).
  - Hero: `.hero__grid` 1 kolom di bawah 900 px, padding `clamp(20px, 4.5vw, 48px)`, gap 10 px (`458-471`); judul `clamp(44px, 8.4vw, 104px)` (`485-492`); `.hero-tag` `position: absolute; right: 4%; bottom: 6%; min-width: 150px` dengan animasi loop `tag-swing 4.5s ease-in-out infinite alternate` (`523-536`, `569-576`); animasi masuk `cover-rise` untuk eyebrow/judul/lead/aksi/art (`578-607`).
  - `.cat-strip__inner` overflow-x auto tanpa padding horizontal item; link `padding: 6px 16px` + font 16 px line-height 1 → tinggi ±28 px, di bawah target sentuh 44 px (`619-649`); label "Rak" ikut tergulir (`631-640`).
  - `.section` `margin-top: 56px` (`386-388`); `.section-head` `border-bottom: 2px solid var(--color-ink)` (`390-399`).
  - `.rubric__link` `padding: 12px 16px` (`879-882`), nama 18 px (`888-896`).
  - `.rack-card` `grid-template-columns: 104px minmax(0, 1fr)` (`928-937`), media `.tee` 78% (`959-967`), nama 19 px (`993-996`), harga 22 px (`998-1001`).
  - `.closing-band` flex wrap, padding `clamp(24px, 4vw, 44px)` (`1005-1016`).
  - Reveal global: `.reveal-ready [data-reveal]` opacity 0 + translateY(18px), transisi 0.55s (`421-438`); `prefers-reduced-motion` global di `1032-1045` dan `public/css/base.css:269-273`.
- **Token** `public/css/base.css:6-64` (nilai aktual yang wajib dipakai): `--color-paper` `#EDE6D2`, `--color-paper-light` `#F6F0DF`, `--color-ink` `#1B1B1B`, `--color-ink-soft` `#4A463A`, `--color-label-dark` `#2B2A1E`, `--color-label-text` `#F4EFE0`, `--color-indigo-900`, `--color-indigo-700`, `--color-indigo-500`, `--color-mist`, `--color-accent-red`, `--color-accent-green`, `--color-accent-orange`, `--color-accent-yellow`, `--color-silver`, `--gradient-card`, `--font-display`, `--font-body`, `--font-slab`, `--font-ui`, `--container` `1180px`, `--space-1` sampai `--space-8`, `--radius-label` `3px`, `--radius-pill` `999px`, `--shadow-product`, `--shadow-product-flat`, `--ease-out`, `--dur-fast` `180ms`, `--dur-mid` `320ms`. Utilitas: `.notice`, `.visually-hidden`, `:focus-visible` (outline 3px oranye, offset 3px).
- **Reveal JS** `public/js/retro.js` (38 baris): menambah `reveal-ready` ke `<html>`, mengamati `[data-reveal]`, menambah `.is-in` saat intersecting, `unobserve`, dan safety timeout 2500 ms `showAll()`. Menghormati `prefers-reduced-motion` (langsung `showAll`) dan fallback tanpa IntersectionObserver. **Jangan diubah**; home.css hanya memakai class/hook yang sudah ada.
- **Tes existing terkait**: `tests/Feature/CatalogTest.php` (17 method; method pertama `test_guest_can_view_home_with_latest_active_products` mengecek 8 produk terbaru, produk nonaktif tidak tampil, teks `Toko Baju Online`), `tests/Feature/FrontendAssetsTest.php` (2 method; `test_home_page_uses_static_storefront_assets_without_vite` mengecek `css/base.css`, `css/storefront.css`, `js/retro.js`, tanpa `@vite`), `tests/Feature/CatalogFrontendTest.php` (4 method; pola parsing CSS bisa diadaptasi dari `tests/Feature/Admin/AdminCategoryCreatePageFrontendTest.php:63-223`). Baseline `php artisan test` = **224 passed** (diverifikasi 2026-12-27, 17.14 dtk).
- **Pengecekan prasyarat (2026-12-27)**: `public/css/home.css` belum ada, `tests/Feature/HomePageFrontendTest.php` belum ada, `plans/PLAN-15-HOME-PAGE-RESPONSIVE-MOTION-RETRO.md` belum ada, string `.home-page`/`css/home.css`/`js/home.js` belum dipakai di `public/css/*.css` dan `resources/views/**`. Working tree sudah kotor dari PLAN-01–PLAN-14; **jangan reset/stash**.

## 4. Keputusan Teknis dan Alasan

| Keputusan | Alasan |
|---|---|
| Bungkus seluruh konten `@section('content')` dengan `<div class="home-page">` dan muat `css/home.css` lewat `@push('styles')` dari `home.blade.php` | Isolasi penuh: hanya beranda menerima file CSS baru; urutan setelah `storefront.css` (karena `@stack('styles')` ada di bawah link storefront) membuat override menang tanpa mengubah aset bersama. |
| Semua selector CSS diawali `.home-page` atau `.reveal-ready .home-page`; tanpa mengubah `storefront.css`, `retro.js`, `base.css`, layout, atau partial bersama | Memenuhi keputusan user + larangan AGENTS; halaman katalog/detail/keranjang tidak terpengaruh; override memakai spesifisitas ≥2 class. |
| Kartu unggulan: grid 1 kolom <360 px, 2 kolom ≥360 px; gap 12/10/14 px; pada ≤639 px kartu dibuat compact (`aspect-ratio: auto; min-height: 0;`), media berheight clamp, info distack vertikal, nama clamp 2 baris, harga `clamp(22px, 7vw, 34px)` dan boleh wrap; deskripsi + label retailer disembunyikan <480 px; pada <360 px (1 kolom) media 176 px dan teks lebih besar | Menghilangkan akar masalah: kartu 159 px × 250 px dan harga minimal 30 px yang bertabrakan dengan nama. Tetap mempertahankan grid 2×2 khas referensi di ≥360 px sesuai keputusan user/pedoman spec §9. |
| Pada ≥640 px biarkan tampilan kartu asli dari `storefront.css` (tidak ada override bentuk/ukuran di luar media maksimal); override desktop hanya sebatas target sentuh, aturan reveal, dan motion | Identitas desktop/tablet tidak berubah; perubahan layout hanya di rentang yang bermasalah. |
| Hero dipertahankan; hanya tag harga dibuat lebih kecil dan boleh wrap di <480 px, CTA dibuat full-width di <520 px, dan animasi loop `tag-swing` diganti animasi masuk sekali jalan `home-tag-in` | Hero bukan sumber utama kerusakan; perubahan minimal menjaga komposisi. Menghapus loop mengurangi beban repaint/CPU di perangkat mobile. |
| Strip kategori: label "Rak" dibuat `position: sticky; left: 0;` dengan latar `--color-paper-light`, link minimal 44 px, `scroll-snap-type: x proximity`, padding inner 0; section/heading/rubrik/rack/closing diberi jarak dan wrap yang aman | Navigasi kategori tetap terbaca saat digulir horizontal, target sentuh memenuhi 44 px, dan tidak ada teks yang meluber di 320 px. |
| `.retro-link` memakai `min-height: 44px; display: inline-flex; align-items: center;` dengan garis bawah via `text-decoration` (bukan `border-bottom`) alih-alih memperbesar kotak border | Menjaga garis tetap menempel pada teks sementara area klik mencapai 44 px. |
| Motion CSS-only: tepat **3 keyframe** (`home-rise`, `home-art-in`, `home-tag-in`) dengan durasi ≤500 ms, hanya `opacity`/`transform`; stagger kartu memakai `retro.js` yang ada + `opacity`/`translate`/`--card-delay`; garis `.section-head::after` digambar via `scaleX`; transisi hover/focus/tap memakai token `--dur-fast` dan `--ease-out` | Ringan (compositor-friendly), deterministik, tanpa JS/observer/scroll listener baru; `translate` terpisah dari `transform` mencegah konflik dengan hover lift yang sudah ada di `storefront.css`. Memakai reveal existing sebagai pemicu berarti tanpa JS kartu tetap terlihat (guard `.reveal-ready`). |
| Motion hover baru hanya di `@media (hover: hover)` (mis. skala `.tee`/`img` pada rack) dan state `:active` untuk sentuhan; tidak ada animasi loop/`infinite` | Perangkat sentuh tidak terjebak hover; tidak ada beban animasi kontinu. |
| Blok `@media (prefers-reduced-motion: reduce)` **paling akhir dan datar**: matikan semua animasi/transisi/transform hover beranda, tetap `hero-tag` miring 3°, `.tee` tetap `translate(-50%, -50%)`, kartu/reveal/rule langsung tampil | Menghormati spec §10 dan mencegah bug posisi SVG saat transform hover dimatikan. |
| Hanya memakai token `var(--...)` dan `transparent`/`none`; tanpa hex/rgb/hsl baru; tanpa `!important`, `overflow-x`, `backdrop-filter`, `infinite`, `@import`, `url(`, `@font-face`, `@media print`, `transition: all`, `animation-iteration-count` | Menjaga palet retro dan lolos kontrak statis yang sama dengan PLAN sebelumnya. |
| Performa: satu file CSS statis <20.000 byte, tanpa JS/font/gambar/package baru; animasi hanya opacity/transform/translate dan box-shadow hover area kecil; tidak ada animasi pada properti layout (`width/height/top/left`); gambar existing tetap `loading="lazy"` + `width`/`height` 480; `Category::cached()` dan eager load existing tidak berubah | Efisiensi rendering: payload kecil, tidak ada layout thrash/loop, CLS tetap terjaga, jumlah query tetap. |
| 6 tes fitur baru, total target 230 passed; pola parsing CSS dan `RefreshDatabase` + `Cache::flush()` di `setUp` mengikuti tes existing | Mengunci kontrak responsif, isolasi aset, escaping, empty state, dan tidak merusak regresi katalog/beranda. |

## 5. Kontrak

### 5.1 Endpoint, Request, Response, Error

| Halaman/aksi | Method | URL | Name | Middleware | Payload/CSRF |
|---|---|---|---|---|---|
| Tampil beranda | GET | `/` | `home` | `web` | — (tanpa request body/CSRF) |

- **GET `/`** → 200, view `home`, variabel `$categories` (`Category::cached()`, urut nama) dan `$products` (8 produk aktif terbaru, eager load `primaryImage`, `category`). Guest maupun user login sama-sama 200.
- Kondisi kosong: tanpa kategori dan/atau tanpa produk tetap 200; `$products` kosong → `p.notice.home-empty`; `$categories` kosong → strip kategori, rubrik, dan tautan kategori tidak dirender; closing band tetap dirender.
- Tidak ada endpoint, method, validasi, redirect, atau kode error baru. 500 hanya bila infrastruktur existing gagal (tidak ada penanganan khusus baru). Aset `css/home.css` 404 hanya bila file tidak dibuat (tugas T2).

### 5.2 Skema Database (tidak berubah)

Tidak ada migration/perubahan skema. Kolom yang dibaca tetap:

| Tabel | Kolom relevan | Sumber tampilan |
|---|---|---|
| `categories` | `id`, `name`, `slug`, `description` (nullable) | strip "Rak", rubric (nama + deskripsi opsional), tone card via `slug` |
| `products` | `id`, `category_id`, `name`, `slug`, `description` (nullable), `price` (unsigned bigint, Rupiah utuh), `is_active` (bool), `deleted_at` (soft delete nullable) | diambil via `active()->latest('id')->take(8)`; harga diformat `_price` |
| `product_images` | `product_id`, `image_path`, `is_primary`, `sort_order` | `primaryImage` relasi hasOne `is_primary = true`; `img` opsional di kartu |

### 5.3 Kontrak Aset

- Hanya satu aset halaman baru: di `resources/views/home.blade.php`, setelah `@extends('layouts.shop')`:
  ```blade
  @push('styles')
      <link rel="stylesheet" href="{{ asset('css/home.css') }}">
  @endpush
  ```
- Di HTML hasil, `css/base.css` → `css/storefront.css` → `css/home.css` → `js/retro.js` (home.css setelah storefront, sebelum script defer).
- **Tidak ada** `@push('scripts')`, `public/js/home.js`, `@vite`, CDN, CSS halaman lain, font/gambar baru, atau package baru.
- `public/css/home.css` hanya berisi selector berawalan `.home-page` atau `.reveal-ready .home-page ...` (pseudo-element/kelas turunan seperti `.home-page .retro-card__name` tetap dihitung awal `.home-page`); `@keyframes` top-level hanya 3 nama di §5.5; `@media` dan blok reduced motion datar (tanpa nested at-rule).

### 5.4 Kontrak Markup, Copy, dan Atribut

Perubahan view **hanya** dua hal: `@push('styles')` dan wrapper `<div class="home-page">` di dalam `@section('content')`. Seluruh isi lama dipertahankan apa adanya:

```blade
@extends('layouts.shop')

@section('title', 'Beranda — Toko Baju Online')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/home.css') }}">
@endpush

@section('content')
    <div class="home-page">
        @php
            $featured = $products->take(4);
            $rest = $products->slice(4)->values();
            $minPrice = $products->min('price');
        @endphp

        {{-- seluruh section hero, cat-strip, featured+rubrik, rack, closing-band, empty state tetap --}}
    </div>
@endsection
```

Struktur/copy wajib yang tidak boleh berubah:
- Root `.home-page`; `<title>` `Beranda — Toko Baju Online`; heading hero `Pakaian baru, cetakan lama.`; eyebrow `Katalog cetak edisi web`; lead `Kaos, kemeja, dan jaket pilihan dengan rasa katalog merch lama. Telusuri edisinya, lalu pilih potongan yang cocok.`; tombol `Lihat katalog` (ke `route('products.index')`) dan `Telusuri kategori` (`#kategori`).
- `.hero-tag` hanya saat `$products->isNotEmpty()`: `Mulai dari`, `Rp {{ number_format($minPrice, 0, ',', '.') }}`, `Harga di katalog`.
- `nav.cat-strip#kategori[aria-label="Kategori produk"]` hanya saat `$categories->isNotEmpty()`: label `Rak` + link per kategori ke `route('products.index', ['category' => $category->slug])`.
- Section featured: `class="section" aria-labelledby="featured-title" data-reveal`; small `Halaman depan`; judul `Pilihan edisi ini`; link `Semua produk`; `featured-layout` berisi `featured-grid` (4 kartu `@include('products._retro-card')`) lalu `aside.rubric` (h3 `Rubrik`, lead `Jelajahi katalog per rak.`, list tautan `{{ $category->name }}` + `Lihat` + deskripsi opsional).
- Section rack hanya bila `$rest->isNotEmpty()`: `class="section" aria-labelledby="rack-title" data-reveal`; small `Lanjutan halaman`; judul `Masih di edisi ini`; link `Buka katalog`; `rack-grid` berisi 4 kartu `@include('home._rack-card')`.
- Empty state persis `Belum ada produk di edisi ini. Silakan kembali lagi nanti.` dengan class `notice home-empty`; `section.closing-band[data-reveal]` selalu ada: judul `Satu katalog, banyak pilihan.`, teks `Temukan potongan yang cocok, lalu lanjutkan ke keranjang saat sudah yakin.`, tombol `Buka katalog`.
- Tidak boleh menambah/menghapus heading, section, tautan, `data-reveal` (tetap 3 di featured/rack/closing), `aria-labelledby`, `aria-hidden`, `aria-label` harga, `id="kategori"`, atau mengubah `@php`/loop/`@include`. Tanpa `<style>` inline, tanpa `@push('scripts')`, tanpa `js/home.js`.

### 5.5 Kontrak CSS dan Motion (`public/css/home.css`)

**Prinsip**: mobile-first untuk aturan baru; semua selector ber-scope `.home-page`/`.reveal-ready .home-page`; muat setelah `storefront.css`; jangan menimpa properti desktop di luar media yang ditentukan (spesifisitas `.home-page .X` mengalahkan aturan media lama di `storefront.css`, jadi bungkus perubahan khusus mobile dalam `@media (max-width: ...)`).

**Breakpoint dan perilaku wajib**

| Rentang | Perilaku |
|---|---|
| `< 360px` | `featured-grid` 1 kolom; kartu compact; media kartu `176px`; nama `20px`; harga `32px`; CTA hero/closing full-width (`max-width: 519px`); deskripsi + retailer disembunyikan (`max-width: 479px`); tag hero compact |
| `360–479px` | `featured-grid` 2 kolom gap 10px; kartu compact; media `clamp(118px, 34vw, 160px)`; deskripsi + retailer disembunyikan; info kartu vertikal; nama clamp 2 baris; harga `clamp(22px, 7vw, 34px)` |
| `480–639px` | `featured-grid` 2 kolom gap 14px; kartu compact (`aspect-ratio: auto; min-height: 0`), media `clamp(118px, 30vw, 190px)`, info vertikal, deskripsi 2 baris tampil, retailer tampil (aturan base <380 tetap); rubric padding 16px |
| `≥ 640px` | Bentuk kartu, tipografi, dan grid mengikuti `storefront.css` asli; hanya target sentuh/min-width, motion, rule reveal, dan perilaku strip kategori yang berlaku |
| `≥ 720 / 900 / 980px` | Breakpoint existing (`rack-grid` 2 kolom, hero 2 kolom, `featured-layout` + rubrik 2 kolom) tidak diubah |
| `≤ 519px` | Tombol hero dan closing band full-width (`flex: 1 1 100%; width: 100%`) |
| `≤ 479px` | Tag hero: `right: 2%; bottom: 2%; min-width: 132px; max-width: calc(100% - 8px); padding: 10px 12px 9px;` amount `clamp(20px, 5.8vw, 28px)`; deskripsi & retailer kartu `display: none` |
| `≤ 639px` | Closing band `align-items: flex-start`; padding minimal 20px; compact card berlaku |

**Aturan CSS minimum yang wajib ada** (boleh ditambah seperlunya, tetap dalam kontrak):
- Root/umum: `.home-page { min-width: 0; }`; `min-width: 0` untuk `.home-page .hero__copy`, `.home-page .hero__art`, `.home-page .retro-card`, `.home-page .rack-card`, `.home-page .rubric`; `overflow-wrap: anywhere` untuk `.home-page .hero-tag`, `.home-page .section-title`, `.home-page .rubric__name`, `.home-page .rubric__desc`, `.home-page .rack-card__name`, `.home-page .closing-band__title`, `.home-page .closing-band__text`, `.home-page .retro-card__name`.
- Tombol/tautan: `.home-page .retro-btn { min-height: 44px; transition: transform var(--dur-fast) var(--ease-out), box-shadow var(--dur-fast) var(--ease-out), background-color var(--dur-fast) var(--ease-out), color var(--dur-fast) var(--ease-out); }`; `.home-page .retro-btn:active { transform: translate(1px, 1px); box-shadow: none; }`; `.home-page .retro-link { display: inline-flex; align-items: center; min-height: 44px; border-bottom: 0; text-decoration: underline; text-decoration-thickness: 2px; text-underline-offset: 4px; text-decoration-color: var(--color-accent-red); transition: color var(--dur-fast) var(--ease-out); }`.
- Hero motion dan tag: `.home-page .hero__eyebrow`, `.home-page .hero__title`, `.home-page .hero__lead`, `.home-page .hero__actions` memakai `home-rise` 420ms delay 0/50/100/150ms; `.home-page .hero__art` memakai `home-art-in` 480ms delay 100ms; `.home-page .hero-tag` memakai `home-tag-in` 420ms delay 180ms `both` (mengganti `tag-swing` loop), `max-width: calc(100% - 8px); overflow-wrap: anywhere;`.
- Section/rule: `.home-page .section, .home-page .closing-band { margin-top: clamp(36px, 6vw, 56px); }`; `.home-page .section-head { position: relative; border-bottom: 0; }`; `.home-page .section-head::after { content: ""; position: absolute; left: 0; bottom: 0; width: 100%; height: 2px; background: var(--color-ink); transform: scaleX(1); transform-origin: left center; transition: transform 480ms var(--ease-out) 80ms; }`; `.reveal-ready .home-page [data-reveal] .section-head::after { transform: scaleX(0); }`; `.reveal-ready .home-page [data-reveal].is-in .section-head::after { transform: scaleX(1); }`.
- Strip kategori: `.home-page .cat-strip__inner { padding: 0; scroll-snap-type: x proximity; }`; `.home-page .cat-strip__label { position: sticky; left: 0; z-index: 1; display: inline-flex; align-items: center; min-height: 44px; margin-right: 0; padding: 0 12px 0 10px; background: var(--color-paper-light); }`; `.home-page .cat-strip a { display: inline-flex; align-items: center; min-height: 44px; padding: 8px 14px; scroll-snap-align: start; transition: background-color var(--dur-fast) var(--ease-out), color var(--dur-fast) var(--ease-out); }`; `.home-page .cat-strip a:active { background: var(--color-accent-yellow); }`.
- Grid: `.home-page .featured-grid { grid-template-columns: 1fr; gap: 12px; }`; `@media (min-width: 360px)` → `.home-page .featured-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }`; `@media (min-width: 480px)` → `.home-page .featured-grid { gap: 14px; }`.
- Kartu compact `@media (max-width: 639px)`: `.home-page .retro-card { aspect-ratio: auto; min-height: 0; padding: 8px 9px 10px; }`; `.home-page .retro-card__media { height: clamp(118px, 30vw, 190px); }`; `.home-page .retro-card__info { flex-direction: column; align-items: flex-start; gap: 4px; padding-top: 8px; }`; `.home-page .retro-card__text { width: 100%; }`; `.home-page .retro-card__name { display: -webkit-box; overflow: hidden; font-size: clamp(15px, 4.2vw, 20px); line-height: 1.02; -webkit-box-orient: vertical; -webkit-line-clamp: 2; }`; `.home-page .retro-card__desc { font-size: 12px; line-height: 1.25; }`; `.home-page .retro-card .price { margin-top: 2px; flex-wrap: wrap; font-size: clamp(22px, 7vw, 34px); white-space: normal; }`.
- `@media (max-width: 479px)`: `.home-page .retro-card__desc { display: none; }`, `.home-page .retro-card__retailer { display: none; }`, `.home-page .retro-card__media { height: clamp(118px, 34vw, 160px); }`, aturan `.home-page .hero-tag` di tabel atas.
- `@media (max-width: 359px)`: `.home-page .retro-card__media { height: 176px; }`, `.home-page .retro-card__name { font-size: 20px; }`, `.home-page .retro-card .price { font-size: 32px; }`.
- Rubrik: `.home-page .rubric__link { display: flex; flex-direction: column; justify-content: center; min-height: 44px; padding: 12px 14px; transition: background-color var(--dur-fast) var(--ease-out); }`; `.home-page .rubric__name { flex-wrap: wrap; gap: 4px 10px; font-size: clamp(16px, 4.6vw, 18px); }`; `@media (min-width: 480px) { .home-page .rubric__link { padding: 12px 16px; } }`; `.home-page .rubric__desc { overflow-wrap: anywhere; }`.
- Rack: `.home-page .rack-card { grid-template-columns: clamp(88px, 26vw, 104px) minmax(0, 1fr); }`; `.home-page .rack-card__name`, `.home-page .rack-card .price { overflow-wrap: anywhere; }`; `.home-page .rack-card .price { flex-wrap: wrap; white-space: normal; }`; `.home-page .rack-card__media .tee, .home-page .rack-card__media img { transition: transform var(--dur-fast) var(--ease-out); }`; di `@media (hover: hover)`: `.home-page .rack-card:hover .tee { transform: translate(-50%, -50%) scale(1.04); }` dan `.home-page .rack-card:hover .rack-card__media img { transform: scale(1.04); }`; `.home-page .rack-card:active { transform: translateX(1px); }`.
- Closing: `@media (max-width: 639px) { .home-page .closing-band { align-items: flex-start; padding: clamp(20px, 5vw, 44px); } }`; teks `.home-page .closing-band__text { overflow-wrap: anywhere; }`.
- **Stagger reveal** (memakai hook existing; tanpa JS baru):
  ```css
  .reveal-ready .home-page [data-reveal] .retro-card,
  .reveal-ready .home-page [data-reveal] .rack-card {
    opacity: 0;
    translate: 0 12px;
    transition: opacity 360ms var(--ease-out) var(--card-delay, 0ms),
      translate 360ms var(--ease-out) var(--card-delay, 0ms),
      transform var(--dur-fast) var(--ease-out) 0ms,
      box-shadow var(--dur-fast) var(--ease-out) 0ms;
  }
  .reveal-ready .home-page [data-reveal].is-in .retro-card,
  .reveal-ready .home-page [data-reveal].is-in .rack-card {
    opacity: 1;
    translate: 0 0;
  }
  .reveal-ready .home-page .featured-grid > .retro-card:nth-child(1),
  .reveal-ready .home-page .rack-grid > .rack-card:nth-child(1) { --card-delay: 0ms; }
  .reveal-ready .home-page .featured-grid > .retro-card:nth-child(2),
  .reveal-ready .home-page .rack-grid > .rack-card:nth-child(2) { --card-delay: 70ms; }
  .reveal-ready .home-page .featured-grid > .retro-card:nth-child(3),
  .reveal-ready .home-page .rack-grid > .rack-card:nth-child(3) { --card-delay: 140ms; }
  .reveal-ready .home-page .featured-grid > .retro-card:nth-child(4),
  .reveal-ready .home-page .rack-grid > .rack-card:nth-child(4) { --card-delay: 210ms; }
  ```
- **Keyframe tepat 3** (top-level, hanya `opacity`/`transform`, frame `from`/`to`, semua durasi `ms` ≤500):
  - `home-rise`: `from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: translateY(0); }`
  - `home-art-in`: `from { opacity: 0; transform: translateY(16px) scale(0.97); } to { opacity: 1; transform: translateY(0) scale(1); }`
  - `home-tag-in`: `from { opacity: 0; transform: rotate(0deg) translateY(-10px) scale(0.96); } to { opacity: 1; transform: rotate(3deg) translateY(0) scale(1); }`
- **Reduced motion** — blok terakhir, datar, wajib memuat minimal:
  ```css
  @media (prefers-reduced-motion: reduce) {
    .home-page .hero__eyebrow,
    .home-page .hero__title,
    .home-page .hero__lead,
    .home-page .hero__actions,
    .home-page .hero__art,
    .home-page .hero-tag {
      animation: none;
      opacity: 1;
      transform: none;
    }

    .home-page .hero-tag {
      transform: rotate(3deg);
    }

    .reveal-ready .home-page [data-reveal] .retro-card,
    .reveal-ready .home-page [data-reveal] .rack-card {
      opacity: 1;
      translate: none;
      transition: none;
    }

    .reveal-ready .home-page [data-reveal] .section-head::after,
    .reveal-ready .home-page [data-reveal].is-in .section-head::after {
      transform: scaleX(1);
      transition: none;
    }

    .home-page .retro-btn,
    .home-page .retro-btn:hover,
    .home-page .retro-btn:active {
      transform: none;
      box-shadow: none;
      transition: none;
    }

    .home-page .retro-card,
    .home-page .retro-card:hover,
    .home-page .rack-card,
    .home-page .rack-card:hover,
    .home-page .rack-card:active {
      transform: none;
      transition: none;
    }

    .home-page .retro-card:hover .retro-card__img,
    .home-page .rack-card:hover .rack-card__media img {
      transform: none;
    }

    .home-page .retro-card__media .tee,
    .home-page .retro-card:hover .tee,
    .home-page .rack-card__media .tee,
    .home-page .rack-card:hover .tee {
      transform: translate(-50%, -50%);
      transition: none;
    }
  }
  ```
- **Larangan keras CSS**: `!important`, `overflow-x`, `backdrop-filter`, `infinite`, `@import`, `url(`, `@font-face`, `@media print`, `transition: all`, `animation-iteration-count`; tanpa hex `#...`, `rgb(`/`rgba(`/`hsl(`/`hsla(` (hanya token dan kata kunci seperti `none`/`transparent`); tanpa selector global di luar scope; semua nilai `ms` mentah ≤500; total ukuran file <20.000 byte; tanpa nested `@media`; `prefers-reduced-motion` harus blok terakhir.

### 5.6 Kontrak Tes (`tests/Feature/HomePageFrontendTest.php`)

Gunakan namespace `Tests\Feature`, `RefreshDatabase`, dan `Cache::flush()` di `setUp()` (karena `Category::cached()` menyimpan hasil selama satu proses). Ikuti pola parsing CSS dari `AdminCategoryCreatePageFrontendTest.php`, tetapi **sesuaikan** pengecekan scope agar selector boleh diawali `.home-page` **atau** `.reveal-ready .home-page`. PHP 7.4: jangan gunakan `str_starts_with`/`str_contains`; gunakan `assertStringStartsWith`, `strpos`, `assertStringContainsString`. Enam method:

1. `test_home_page_loads_home_scoped_assets_after_storefront_css_and_other_pages_do_not`
   - GET `route('home')` → 200; assert lihat `css/base.css`, `css/storefront.css`, `css/home.css`, `js/retro.js`; tidak lihat `js/home.js`, `@vite`, `cdn.jsdelivr`, `cdnjs`, `unpkg`.
   - Ambil HTML (`$response->getContent()`); pastikan posisi `css/base.css` < `css/storefront.css` < `css/home.css` (pakai `strpos` + `assertGreaterThan`).
   - GET `route('products.index')`, `route('login')` → 200 dan `assertDontSee('css/home.css', false)`.

2. `test_home_css_exists_and_follows_responsive_motion_contract`
   - `public_path('css/home.css')` ada; baca, hapus komentar `/* ... */`; isi tidak kosong.
   - `substr_count($css, '@keyframes') === 3`; parse blok keyframe: nama persis `home-rise`, `home-art-in`, `home-tag-in` (urut setelah sort); frame hanya `from|to|0%|100%`; properti hanya `opacity`/`transform`.
   - Semua nilai `/\b(\d+(?:\.\d+)?)ms\b/` ≤500.
   - `assertLessThan(20000, strlen($css))` (setelah komentar dihapus).
   - Wajib memuat string: `min-width: 360px`, `max-width: 359px`, `max-width: 479px`, `max-width: 519px`, `max-width: 639px`, `min-width: 480px`, `grid-template-columns: 1fr;`, `grid-template-columns: repeat(2, minmax(0, 1fr));`, `aspect-ratio: auto;`, `flex-direction: column;`, `min-height: 44px;`, `overflow-wrap: anywhere;`, `position: sticky;`, `scroll-snap-type: x proximity;`, `text-decoration-thickness: 2px;`, `.home-page .section-head::after`, `--card-delay`, `translate: 0 12px;`, `animation: home-tag-in`, `@media (hover: hover)`, `@media (prefers-reduced-motion: reduce)`, `prefers-reduced-motion`.
   - Larangan string: `!important`, `overflow-x`, `backdrop-filter`, `infinite`, `@import`, `url(`, `@font-face`, `@media print`, `transition: all`, `animation-iteration-count`; regex `/#[0-9a-fA-F]{3,8}/` tidak match; regex `/rgba?\(|hsla?\(/` tidak match.
   - Scope selector: buang blok `@keyframes`, buang header `@media...{`; kumpulkan setiap selector (pisah koma), abaikan yang kosong/`@`; setiap selector harus diawali `.home-page` atau `.reveal-ready .home-page`; jumlah selector terperiksa >25.
   - Reduced motion: regex blok `prefers-reduced-motion` berada di akhir file dan datar; isi memuat `animation: none;`, `transition: none;`, `transform: rotate(3deg);`, `transform: translate(-50%, -50%);`; ada rule ber-`animation: none;` yang daftar selectornya memuat `.home-page .hero-tag`; ada rule ber-`transition: none;` yang daftar selectornya memuat `.reveal-ready .home-page [data-reveal] .retro-card`.

3. `test_home_page_renders_existing_sections_copy_and_latest_eight_products`
   - Buat kategori `Kaos` slug `kaos`; buat 8 produk aktif berurutan `Produk 01`..`Produk 08` (slug `produk-01`..`produk-08`, harga bervariasi, harga minimum mis. `79000` pada salah satu produk) + 1 produk nonaktif `Produk Nonaktif`; `Cache::flush()` sebelum request.
   - GET `route('home')` → 200; assert `class="home-page"`, copy: `Katalog cetak edisi web`, `Pakaian baru, cetakan lama.`, lead lengkap, `Lihat katalog`, `Telusuri kategori`, `id="kategori"`, `Rak`, `Pilihan edisi ini`, `Halaman depan`, `Semua produk`, `Masih di edisi ini`, `Lanjutan halaman`, `Buka katalog`, `Rubrik`, `Jelajahi katalog per rak.`, `Satu katalog, banyak pilihan.`, teks closing, `Toko Baju Online`, `Mulai dari`, `Rp 79.000`, `Harga di katalog`.
   - Hitung: `substr_count($html, 'class="retro-card"') === 4`, `substr_count($html, 'class="rack-card"') === 4`, `substr_count($html, 'class="hero-tag"') === 1`, `substr_count($html, 'data-reveal') >= 3`; semua `Produk 01`..`Produk 08` tampil; `Produk Nonaktif` tidak tampil; `assertSee('css/home.css', false)`.

4. `test_home_page_renders_empty_catalog_and_category_only_states`
   - Kondisi tanpa kategori & produk: GET `route('home')` → 200; lihat `Belum ada produk di edisi ini. Silakan kembali lagi nanti.`, `class="closing-band"`, `css/home.css`; tidak lihat `class="featured-grid"`, `class="rack-grid"`, `class="rubric"`, `class="cat-strip"`, `class="hero-tag"`, `Pilihan edisi ini`, `Masih di edisi ini`, `Mulai dari`.
   - Buat kategori `Kaos` (dengan deskripsi), lalu `Category::forgetCached()` atau `Cache::flush()` (karena request pertama mungkin meng-cache koleksi kosong); GET ulang → 200; lihat `id="kategori"`, `Rak`, `Kaos`, notice empty, closing band; tetap tidak lihat `class="featured-grid"`, `class="rack-grid"`, `class="rubric"`, `class="hero-tag"`.

5. `test_home_page_escapes_dynamic_content_and_renders_image_fallback`
   - Kategori `Kaos` slug `kaos` dengan nama `'<b>Kaos</b> & "X"'` dan deskripsi `'<script>alert("cat")</script>'`.
   - Produk A: nama `'<script>alert(1)</script> & "Kaos"'`, slug `kaos-xss`, deskripsi `'<b>tebal</b> <script>alert(2)</script>'`, `ProductImage::factory()->create(['product_id' => ..., 'image_path' => 'products/kaos.jpg', 'is_primary' => true, 'sort_order' => 1])`.
   - Produk B tanpa gambar: nama `Produk Polos`, slug `produk-polos`.
   - GET `route('home')` → 200; tidak ada raw `<script>alert(1)</script>`, `<b>tebal</b>`, `<script>alert(2)</script>`, `<script>alert("cat")</script>`, `<b>Kaos</b>`; ada versi ter-escape (pakai `e(...)` / `&lt;script&gt;...`, `&amp;`, `&quot;`).
   - `substr_count($html, '<img') === 1`; lihat `loading="lazy"`, `width="480"`, `height="480"`, `onerror="this.remove()"`, `products/kaos.jpg`; produk tanpa gambar tidak menambah `<img>`.

6. `test_home_page_hero_tag_uses_lowest_active_price_and_links_categories`
   - Kategori `Kaos` slug `kaos` (tanpa deskripsi opsional) dan kategori `Jaket` slug `jaket`.
   - Produk aktif harga `150000` dan `79000` (nama/slug unik), plus produk nonaktif harga `1000`; `Cache::flush()`.
   - GET `route('home')` → 200; lihat `Mulai dari`, `Rp 79.000`, `Harga di katalog`; tidak lihat `Rp 1.000`; URL `route('products.index', ['category' => 'kaos'])` muncul minimal 2 kali di HTML (strip + rubrik); `route('products.index', ['category' => 'jaket'])` juga muncul.

**Catatan tes**: `Cache::flush()` wajib di `setUp()` dan setelah membuat kategori di tengah method; gunakan nama/data deterministik (bukan Faker/acak) untuk teks yang di-assert; `assertSee(..., false)` untuk potongan HTML; jangan mengubah tes existing; bila assert gagal karena markup berbeda, perbaiki view/CSS—jangan melemahkan kontrak.

## 6. Daftar Task

### T1 — Preflight
- **Prasyarat**: tidak ada.
- **File**: tidak ada perubahan.
- **Langkah**: baca `AGENTS.md`, `CHECKPOINT.md`, dokumen ini, `resources/views/home.blade.php`, `resources/views/home/_hero-art.blade.php`, `_rack-card.blade.php`, `resources/views/products/_retro-card.blade.php`, `_tee.blade.php`, `_price.blade.php`, `resources/views/layouts/shop.blade.php`, `public/css/base.css`, `public/css/storefront.css` baris 1–1045, `public/js/retro.js`, `tests/Feature/CatalogTest.php`, `FrontendAssetsTest.php`, `CatalogFrontendTest.php`, `tests/Feature/Admin/AdminCategoryCreatePageFrontendTest.php`, `plans/design-spec-retro-merch-store.md` §9–§13/§16–§17. Konfirmasi prefix `.home-page`, `home.css`, `HomePageFrontendTest.php` bebas; jangan reset/stash working tree kotor.
- **Kriteria selesai**: baseline `php artisan test` = `224 passed`; `Test-Path public\css\home.css` = `False`; `Test-Path tests\Feature\HomePageFrontendTest.php` = `False`; `Select-String -Path public\css\*.css,resources\views\home.blade.php -Pattern '\.home-page|css/home\.css'` tidak menemukan apa pun. Jika berbeda, berhenti dan laporkan.
- **Verifikasi**: `php artisan test 2>&1 | Select-Object -Last 4` → `Tests: 224 passed`; `Test-Path public\css\home.css` → `False`; `Test-Path tests\Feature\HomePageFrontendTest.php` → `False`; `git status --short` → perubahan lama tetap ada, jangan commit.
- **Risiko**: rendah.

### T2 — Tulis `public/css/home.css` [BARU]
- **Prasyarat**: T1.
- **File**: `public/css/home.css` [BARU].
- **Langkah**: tulis CSS sesuai §4 dan §5.5. Urutan yang disarankan: komentar header → root/min-width/overflow-wrap → tombol & tautan → animasi hero + 3 keyframe → section/rule pseudo → strip kategori → grid featured (`1fr`, `min-width: 360px`, `min-width: 480px`) → `@media (max-width: 639px)` kartu compact + closing → `@media (max-width: 519px)` CTA → `@media (max-width: 479px)` tag hero + sembunyikan deskripsi/retailer → `@media (max-width: 359px)` kartu 1 kolom → rubrik → rack + `@media (hover: hover)` → stagger reveal `--card-delay` → blok `@media (prefers-reduced-motion: reduce)` paling akhir dan datar. Semua selector diawali `.home-page` atau `.reveal-ready .home-page`. Hanya token `var(--...)`; tanpa hex/rgb/hsl dan tanpa larangan §5.5.
- **Edge case**: jangan menaruh perubahan kartu di luar `@media (max-width: 639px)` agar desktop ≥640 tetap memakai bentuk asli; jangan menimpa `gap` hero desktop (biarkan aturan `min-width: 900px` lama berlaku); `translate` untuk stagger harus terpisah dari `transform` agar hover lift tidak hilang; transisi stagger wajib memuat `transform`/`box-shadow` 0ms agar hover tetap halus; di reduced motion `.tee` harus tetap `translate(-50%, -50%)` (jangan `transform: none`); `hero-tag` punya dua rule di reduced (animation none + rotate 3deg); pastikan semua `ms` ≤500 dan `--card-delay` maksimal 210ms.
- **Kriteria selesai**: file ada <20.000 byte; 3 keyframe sesuai nama/batas properti/durasi; seluruh breakpoint/selector/reduced motion sesuai §5.5; tidak ada aset lain tersentuh.
- **Verifikasi**:
  - `(Select-String -Path public\css\home.css -Pattern '@keyframes' -AllMatches).Matches.Count` → `3`.
  - `Select-String -Path public\css\home.css -Pattern '!important|overflow-x|backdrop-filter|infinite|@import|url\(|@font-face|@media print|transition:\s*all|animation-iteration-count'` → tidak ada output.
  - `Select-String -Path public\css\home.css -Pattern '#[0-9a-fA-F]{3,8}|rgba?\(|hsla?\('` → tidak ada output.
  - `(Get-Item public\css\home.css).Length` → `< 20000`.
  - `Select-String -Path public\css\home.css -Pattern '@media \(max-width|@media \(min-width|prefers-reduced-motion'` → breakpoint sesuai §5.5 dan blok reduce terakhir.
- **Risiko**: sedang.

### T3 — Ubah `resources/views/home.blade.php` (push CSS + wrapper)
- **Prasyarat**: T2.
- **File**: `resources/views/home.blade.php` (tracked bersih; hanya tambah push + wrapper; jangan ubah copy/logika).
- **Langkah**: tambahkan `@push('styles')` + `<link rel="stylesheet" href="{{ asset('css/home.css') }}">` setelah `@extends`/`@section('title')` sesuai §5.4; bungkus seluruh isi `@section('content')` (mulai `@php` sampai `</section>` closing band) dengan `<div class="home-page">...</div>`. Jangan mengubah `@php`, urutan section, partial, atribut, atau teks apa pun.
- **Edge case**: `@push('styles')` harus menghasilkan link setelah `css/storefront.css` (stack ada di layout line 16); wrapper harus menutup sebelum `@endsection`; jangan menghapus `@if ($products->isNotEmpty())`/`@else`/`data-reveal`/`aria-*`; jangan menambah `@push('scripts')`.
- **Kriteria selesai**: `git diff -- resources/views/home.blade.php` hanya menunjukkan penambahan push + wrapper; halaman 200 dengan/tanpa produk; `CatalogTest` & `FrontendAssetsTest` tetap hijau.
- **Verifikasi**: `php artisan view:cache` → sukses, lalu `php artisan view:clear`; `php artisan test --filter=CatalogTest` → `Tests: 17 passed`; `php artisan test --filter=FrontendAssetsTest` → `Tests: 2 passed`; `git diff --check` → exit 0.
- **Risiko**: rendah.

### T4 — Tulis 3 tes pertama `tests/Feature/HomePageFrontendTest.php` [BARU]
- **Prasyarat**: T2, T3.
- **File**: `tests/Feature/HomePageFrontendTest.php` [BARU].
- **Langkah**: buat kelas `HomePageFrontendTest` dengan `RefreshDatabase`, `setUp()` + `Cache::flush()`, helper data deterministik; tulis method 1–3 §5.6 (isolasi aset + urutan CSS; kontrak CSS dengan parser CSS diadaptasi dari `AdminCategoryCreatePageFrontendTest`, scope selector menerima `.home-page` dan `.reveal-ready .home-page`, cek reduced motion; markup + copy + 8 produk). Gunakan `assertSee(..., false)` untuk markup; PHP 7.4 (`strpos`, `assertStringStartsWith`).
- **Edge case**: `Cache::flush()` di `setUp` agar cache kategori tidak bocor antar tes; jumlah `class="retro-card"` tepat 4 dan `class="rack-card"` tepat 4; `data-reveal` minimal 3; keyframe `@keyframes` regex harus ringan; reduced motion regex harus mengizinkan selector `.reveal-ready .home-page ...`; jangan membandingkan seluruh HTML (hanya substring/hitungan); `strlen($css)` setelah hapus komentar.
- **Kriteria selesai**: 3 method pertama hijau; `CatalogTest` dan `FrontendAssetsTest` tetap hijau.
- **Verifikasi**: `php artisan test --filter=HomePageFrontendTest` → `Tests: 3 passed`; `php artisan test --filter=CatalogTest` → `Tests: 17 passed`; `git diff --check`.
- **Risiko**: sedang.

### T5 — Tambah 3 tes terakhir (empty state, escaping/media, harga minimum/kategori)
- **Prasyarat**: T4.
- **File**: `tests/Feature/HomePageFrontendTest.php` (edit file yang sama).
- **Langkah**: tambahkan method 4–6 §5.6. Method 4: skenario tanpa kategori/produk lalu kategori saja; **panggil `Cache::flush()` atau `Category::forgetCached()` setelah membuat kategori di tengah method**. Method 5: kategori/produk berisi XSS + `ProductImage::factory()` untuk produk A dan produk B tanpa gambar; assert escaped + tepat 1 `<img>`. Method 6: produk aktif 150000/79000 + nonaktif 1000; assert tag hero minimum aktif dan tautan kategori muncul di strip + rubrik.
- **Edge case**: `ProductImage` factory butuh `product_id`, `is_primary => true`, `sort_order`; `Storage::url()` tidak perlu file fisik; `assertSee(e($value), false)` untuk teks ter-escape; `assertDontSee('Rp 1.000')` aman karena nonaktif tidak dirender; kategori tanpa deskripsi tidak merender `.rubric__desc` (tidak perlu di-assert); route kategori satu parameter tidak mengandung `&`.
- **Kriteria selesai**: total file 6 method hijau; `CatalogTest`/`FrontendAssetsTest` tetap hijau.
- **Verifikasi**: `php artisan test --filter=HomePageFrontendTest` → `Tests: 6 passed`; `php artisan test --filter=CatalogTest` → `Tests: 17 passed`; `git diff --check`.
- **Risiko**: sedang.

### T6 — QA manual responsif & motion (tanpa perubahan file)
- **Prasyarat**: T2, T3, T4, T5.
- **File**: tidak ada perubahan.
- **Langkah**: jalankan server lokal (`php artisan serve` atau Laragon) dan buka `/`; gunakan DevTools responsive mode untuk lebar `320, 359, 360, 375, 479, 480, 519, 520, 639, 640, 768, 1024, 1440` px. Cek: tidak ada scroll horizontal; featured 1 kolom <360 dan 2 kolom ≥360; kartu compact info vertikal, nama tidak menumpuk harga, harga tidak terpotong/overflow, deskripsi & retailer hilang <480 dan muncul kembali ≥480; media kartu proporsional; hero tag tidak keluar hero; tombol full-width ≤519; strip kategori bisa digulir horizontal dengan label "Rak" tetap terlihat; tautan/area klik ≥44 px; rack 1 kolom <720 dan 2 kolom ≥720; rubrik/closing rapi; pada ≥640 tampilan kartu sama seperti sebelumnya. Uji motion: hero masuk halus tanpa loop berulang pada tag; scroll ke section → rule tergambar + kartu stagger; hover kartu/rack/tombol halus; aktifkan `prefers-reduced-motion: reduce` → tidak ada animasi/loop dan SVG tetap di posisi; matikan JavaScript → semua konten terlihat.
- **Edge case**: uji harga sangat besar (mis. 999.999.999.999) dan nama produk/kategori panjang via data uji lokal; uji tanpa gambar; uji keranjang kosong/login vs login untuk memastikan layout toko lain tidak berubah; catat lebar/UA yang diuji.
- **Kriteria selesai**: seluruh checklist visual/motion lolos di 320–1440 px; jika ada browser/lingkungan tidak tersedia, laporkan bagian yang tidak bisa diuji manual (jangan diklaim lolos).
- **Verifikasi**: screenshot/catatan manual; tidak ada error console; tidak ada request CSS/JS tambahan selain `css/home.css` (satu request baru).
- **Risiko**: rendah.

### T7 — Pengujian penuh, pemeriksaan scope, dan laporan
- **Prasyarat**: T1–T6.
- **File**: tidak ada file baru; hanya verifikasi.
- **Langkah**: jalankan seluruh suite; cek whitespace; tinjau `git status --short` dan `git diff --stat` untuk memastikan hanya target bertambah di luar pekerjaan PLAN-01–PLAN-14: `resources/views/home.blade.php` (modified), `public/css/home.css` (baru), `tests/Feature/HomePageFrontendTest.php` (baru), dan dokumen rencana ini. Pastikan `storefront.css`, `retro.js`, `base.css`, layout, partial bersama, controller, route, migration, dan tes existing tidak berubah pada pekerjaan ini. Jangan commit/reset/stash.
- **Kriteria selesai**: `php artisan test` → `Tests: 230 passed`, 0 failed; `php artisan test --filter=HomePageFrontendTest` → `6 passed`; `git diff --check` exit 0; tidak ada aset/berkas di luar scope.
- **Verifikasi**:
  - `php artisan test` → `Tests: 230 passed`.
  - `php artisan test --filter=HomePageFrontendTest` → `Tests: 6 passed`.
  - `git diff --check` → exit 0.
  - `git status --short` → hanya target di atas yang baru/berubah pada pekerjaan ini (selain perubahan lama PLAN-01–PLAN-14).
- **Risiko**: rendah.

## 7. Pengujian Akhir

**Normal (harus hijau)**
- `php artisan test` → `230 passed` (224 existing + 6 baru).
- `php artisan test --filter=HomePageFrontendTest` → `6 passed`.
- `php artisan test --filter=CatalogTest` → `17 passed`; `php artisan test --filter=FrontendAssetsTest` → `2 passed`.
- `php artisan view:cache` → sukses, lalu `php artisan view:clear`.
- `git diff --check` → exit 0.
- `(Select-String -Path public\css\home.css -Pattern '@keyframes' -AllMatches).Matches.Count` → `3`; larangan §5.5 tidak ada; ukuran file <20.000 byte.
- QA manual T6: 320–1440 px tanpa scroll horizontal; featured 1 kolom <360, 2 kolom ≥360; info kartu vertikal; deskripsi/retailer hilang <480; harga/nama panjang tidak overflow; strip kategori scroll + label sticky; target sentuh ≥44 px; desktop ≥640 tidak berubah; reveal/hero/hover halus; reduced motion mematikan animasi; tanpa JS konten tampil.

**Gagal (harus tertolak/tertangani)**
- `css/home.css` tidak dimuat di halaman lain (`/products`, `/login`) atau muncul sebelum `storefront.css` → tes isolasi/urutan gagal.
- CSS melanggar scope/prefix/selector global, memuat hex/rgb/hsl, `!important`, `overflow-x`, `infinite`, `transition: all`, >3 keyframe, properti keyframe selain opacity/transform, durasi >500 ms, atau >20.000 byte → tes kontrak CSS gagal.
- `prefers-reduced-motion` hilang/bukan blok terakhir/datar atau tidak menonaktifkan animasi/transisi → tes gagal.
- Data dinamis XSS (nama/deskripsi produk atau kategori) tampil mentah → tes escaping gagal; halaman error 500 → tes gagal.
- Kategori/produk kosong menyebabkan error atau `hero-tag` tetap tampil → tes empty state gagal.
- Produk nonaktif ikut tampil, produk ke-9 ikut tampil, jumlah kartu bukan 4+4, atau harga minimum memakai produk nonaktif → tes markup/harga minimum atau `CatalogTest` gagal.
- Harga/berat/nama sangat panjang di data uji atau viewport 320 px meluber horizontal → QA manual/T6 gagal, perbaiki CSS (bukan mengecilkan kontrak).

**Batas/edge**
- Lebar tepat 359/360 px (1 kolom → 2 kolom), 479/480 px (deskripsi & retailer muncul, gap 14), 519/520 px (CTA full-width → inline), 639/640 px (kartu compact → bentuk desktop asli).
- 320 px: kartu 1 kolom, media 176 px, nama 20 px, harga 32 px; tag hero compact tidak keluar area hero.
- Harga sangat besar (mis. `999999999999`) → `_price` tetap format Rupiah, kartu/rack hero tag wrap tanpa overflow; nama/kategori panjang `overflow-wrap: anywhere`.
- Tanpa gambar (`primaryImage` null) → hanya SVG `.tee`, tanpa `<img>`; dengan gambar → `loading="lazy"`, `width`/`height` 480, alt ter-escape, `onerror="this.remove()"`.
- Kategori kosong / produk kosong / keduanya kosong → 200, section terkait hilang, empty notice/closing band tampil sesuai kontrak.
- JS dimatikan → `.reveal-ready` tidak ada, semua section/kartu terlihat; JS aktif tapi observer lambat → safety timeout `retro.js` 2500 ms tetap menampilkan; reduced motion → `retro.js` langsung `showAll`, blok CSS reduce mematikan animasi.
- `Cache::flush()`/`Category::forgetCached()` di tes mencegah cache kategori kosong/berlebih antar skenario.

## 8. Risiko dan Cara Rollback

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Spesifisitas `.home-page .X` mengalahkan aturan media desktop di `storefront.css` | Tampilan desktop/tablet berubah tanpa sengaja | Perubahan kartu hanya di dalam `@media (max-width: 639px)`; aturan dasar hanya `min-width: 0`, target sentuh, motion, rule, strip; QA manual ≥640 px |
| Kartu stagger tersembunyi bila JS gagal setelah `reveal-ready` ditambahkan | Kartu tidak terlihat | Guard hanya aktif jika `.reveal-ready` ada; `retro.js` punya safety timeout 2500 ms; tanpa JS konten normal; reduced motion memaksa `opacity: 1` |
| Konflik `transform` hover kartu dengan transisi reveal | Hover lift hilang/patah | Stagger memakai properti individual `translate`, bukan `transform`; transisi stagger menyertakan `transform`/`box-shadow` dengan delay 0ms; QA hover |
| Reduced motion membuat SVG `.tee` salah posisi | Ilustrasi bergeser karena `transform: none` | Blok reduce eksplisit mengembalikan `transform: translate(-50%, -50%)` untuk `.tee`; dites kontrak CSS + QA |
| `storefront.css`/`retro.js`/layout/partial ikut berubah | Regresi katalog/toko lain & melanggar larangan AGENTS | Hanya `home.blade.php` + file baru; tes isolasi aset; T7 cek `git status`; jangan sentuh file shared |
| Aset home bocor ke halaman lain atau salah urutan muat | Payload/selector bocor atau override kalah | Hanya `@push('styles')` di view home; tes urutan `<link>`; selector ber-scope `.home-page` |
| Loop `tag-swing` lama tetap berjalan | Boros repaint/CPU dan tidak sesuai keputusan motion hemat | `.home-page .hero-tag` (spesifisitas lebih tinggi) mengganti `animation` dengan `home-tag-in`; tidak ada `infinite` di `home.css`; QA reduced/loop |
| Harga/nama/kategori panjang overflow di 320 px | Layout rusak/terpotong | `min-width: 0`, `overflow-wrap: anywhere`, harga wrap, clamp ukuran, media height tetap; QA 320 px + edge data |
| `Cache::flush()` terlewat di tes | Hasil kategori basi antar method | `Cache::flush()` di `setUp()`; flush setelah membuat kategori di tengah method 4 |
| QA manual tidak bisa dijalankan di lingkungan eksekusi | Bug visual mobile lolos | Wajib laporkan status QA; tes statis mengunci breakpoint/kontrak; minta user verifikasi visual jika perlu |
| Regresi kontrak lama (8 produk, nonaktif, Aset statis) | Tes existing merah | Controller/view copy/loop tidak diubah; jalankan `CatalogTest` 17, `FrontendAssetsTest` 2, dan full suite |

**Rollback**
1. Pulihkan view: `git restore -- resources/views/home.blade.php` (sebelumnya tracked bersih). Jangan reset/stash seluruh working tree karena perubahan PLAN-01–PLAN-14 belum di-commit.
2. Hapus tepat file baru: `Remove-Item public\css\home.css`, `Remove-Item tests\Feature\HomePageFrontendTest.php`, dan dokumen rencana ini bila perlu. Jangan memakai `git clean -fd`.
3. Jalankan `php artisan test` → kembali `224 passed`; pastikan `git status --short` tidak menyisakan target baru.
4. Tidak ada rollback DB/migration/route/controller karena tidak ada perubahan backend/skema.

## 9. Asumsi dan Pertanyaan yang Masih Terbuka

**Asumsi**
- Seluruh token warna/font/motion di `public/css/base.css:6-64` tersedia dengan nilai aktual; tidak ada token baru yang dibuat.
- Route `home`, `HomeController@index`, view `home`, jumlah 8 produk aktif terbaru, eager load `primaryImage`/`category`, `Category::cached()`, dan seluruh copy/section existing tidak berubah selama eksekusi.
- Prefix `.home-page`, file `public/css/home.css`, `tests/Feature/HomePageFrontendTest.php`, dan dokumen ini bebas konflik (dicek saat perencanaan; verifikasi ulang di T1).
- Baseline `php artisan test` = 224 passed (diverifikasi 2026-12-27); target = 230 passed dengan 6 tes baru.
- Browser target mendukung CSS custom properties, grid, `clamp`, `min()`/`max()`, scroll-snap, `@media (hover: hover)`, `prefers-reduced-motion`, dan properti individual `translate`; bila `translate` tidak didukung, opacity stagger tetap berfungsi tanpa merusak tampilan.
- Motion memakai CSS-only + `retro.js` existing; tidak ada JS baru, package baru, build tool, atau font/gambar baru.
- `@push('styles')` dari view home dirender setelah `css/storefront.css` oleh `layouts/shop.blade.php:14-16`.
- Tes manual T6 membutuhkan server/browser; bila tidak tersedia di lingkungan eksekusi, statusnya dilaporkan terbuka dan tidak diklaim lolos.

**Pertanyaan terbuka**: tidak ada yang memblokir. Bila saat eksekusi ditemukan nama token/route/kelas/aset/struktur berbeda dari asumsi, ikuti kode aktual dengan tetap mempertahankan perilaku, copy wajib, dan kontrak §5; jangan menambah package, JS, endpoint, migrasi, atau fitur di luar cakupan tanpa konfirmasi user.

**Usulan tambahan (di luar cakupan, jangan dikerjakan tanpa persetujuan)**
- Perbaikan target sentuh/kerapian menu mobile di `layouts/shop.blade.php` (berlaku semua halaman toko, bukan hanya `/`).
- Optimasi grain fixed full-viewport (`mix-blend-mode`) di `storefront.css` untuk perangkat low-end.
- Menyelaraskan kartu katalog `/products` dengan kartu mobile baru (ubah partial/CSS bersama, perlu rencana terpisah).
- Gambar produk `srcset`/WebP/AVIF, `decoding="async"`, dan self-host/subset font untuk LCP lebih baik.
- Motion interaktif berbasis pointer/scroll (butuh JS kecil baru dan anggaran performa terpisah).
- Penanda jumlah hasil filter/kategori atau panah navigasi strip kategori (JS/elemen baru).
