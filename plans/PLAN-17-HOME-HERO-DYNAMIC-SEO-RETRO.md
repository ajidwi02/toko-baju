# PLAN-17 — Hero Banner Dinamis, Copy & SEO Beranda Retro "Katalog Cetak"

> Dokumen eksekusi untuk junior programmer / model AI kecil.
> Kerjakan task berurutan. Jangan improvisasi di luar dokumen.
> Dokumen ini hanya rencana; jangan mengubah kode sebelum task dikerjakan terpisah.
> Target tunggal: halaman utama toko `GET /` (`http://127.0.0.1:8000`). Menu lain tidak disentuh.

## 1. Tujuan dan Hasil Akhir

Beranda `GET /` menampilkan hero banner yang tidak lagi statis: satu produk aktif terbaru dari database (`$products->first()`, sudah di-eager-load) tampil sebagai kartu showcase retro berisi gambar produk (fallback ilustrasi SVG `home._hero-art`), kategori, nama, harga, dan tautan ke detail produk. Hero dirapikan proporsional di 320–1440 px dengan motion CSS halus satu rangkaian masuk (tanpa loop, tanpa file JS baru, menghormati `prefers-reduced-motion`), sementara copy seluruh section beranda ditulis ulang agar jelas, kunci SEO utama (`kaos, kemeja, jaket`) ada di H1, dan beranda memiliki head SEO sendiri (meta description, canonical, Open Graph/Twitter, JSON-LD `WebSite` + `SearchAction` + `ItemList`) lewat `@stack('meta')`. Halaman lain tidak berubah; kontrak 8 produk aktif terbaru (4 kartu unggulan + 4 kartu rack), kategori/rubrik, harga minimum, empty state, dan seluruh aset bersama tetap. Baseline tes yang diharapkan 237 passed (CHECKPOINT 2026-12-27) + 4 tes baru = **241 passed**.

## 2. Cakupan dan Non-Cakupan

**Termasuk**
- `resources/views/home.blade.php` — title SEO, `@php` data turunan di level atas, `@push('meta')`, copy hero + seluruh section, markup hero dengan showcase dinamis.
- `resources/views/home/_hero-showcase.blade.php` [BARU] — partial kartu showcase produk terbaru + fallback SVG.
- `resources/views/layouts/shop.blade.php` — hanya menambah satu baris `@stack('meta')` di `<head>`.
- `public/css/home.css` — layout hero/showcase responsif, 2 keyframe baru, hover/focus/tap, reduced motion; tetap satu file CSS beranda.
- `tests/Feature/HomePageFrontendTest.php` — memperbarui 6 tes existing yang mengunci copy/keyframe lama agar sesuai kontrak PLAN-17.
- `tests/Feature/HomeHeroSeoTest.php` [BARU] — 4 tes baru: hero dinamis, fallback, SEO head + JSON-LD, escaping data.
- `plans/PLAN-17-HOME-HERO-DYNAMIC-SEO-RETRO.md` [BARU] — dokumen ini.

**TIDAK termasuk**
- Mengubah `app/Http/Controllers/HomeController.php`, `routes/web.php`, model, migration, factory, seeder, atau query database (tetap 8 produk, eager load existing).
- Mengubah `public/css/base.css`, `public/css/storefront.css`, `public/js/retro.js`, `resources/views/layouts/_shop-links.blade.php`, footer/header, atau view/asset halaman lain (`/products`, `/cart`, `/checkout`, `/orders`, `/admin/*`, auth).
- Mengubah partial bersama `products/_retro-card.blade.php`, `products/_tee.blade.php`, `products/_price.blade.php`, `home/_hero-art.blade.php`, `home/_rack-card.blade.php`, `partials/*`.
- File JS baru (`public/js/home.js`), package baru, library, build tool, `@vite`, CDN, font/gambar baru, Alpine, AJAX/fetch, endpoint/migrasi tambahan, atau perubahan `config/app.php`/locale.
- Mengubah copy halaman lain atau layout global selain penambahan `@stack('meta')` (yang tidak menghasilkan output di halaman lain).
- Mengubah tes existing selain `tests/Feature/HomePageFrontendTest.php`, atau melakukan commit/reset/stash.

**Keputusan user yang sudah dikunci**
1. Target hanya beranda `/` (bukan halaman edit varian admin).
2. Hero menampilkan **1 produk aktif terbaru** dari database.
3. Copywriting boleh diubah untuk **semua section beranda** (urutan/struktur section tetap).
4. Motion/interaksi **CSS-only + `retro.js` existing**, tanpa file JS baru.
5. Penambahan **`@stack('meta')`** di `layouts/shop.blade.php` diizinkan; hanya beranda yang mengisinya.

## 3. Kondisi Kode Saat Ini

- **Route** `routes/web.php:23`: `Route::get('/', [HomeController::class, 'index'])->name('home');` (publik, middleware `web`).
- **Controller** `app/Http/Controllers/HomeController.php:10-23`: `Category::cached()`, lalu `Product::query()->active()->with(['primaryImage', 'category'])->latest('id')->take(8)->get()`, `return view('home', compact('categories', 'products'));`. Karena `latest('id')`, elemen pertama `$products->first()` adalah produk aktif terbaru; `Product::primaryImage()` adalah `hasOne(ProductImage)->where('is_primary', true)->orderBy('sort_order')` (`app/Models/Product.php:44-47`). Tidak perlu diubah dan tidak boleh menambah query.
- **View beranda** `resources/views/home.blade.php` (121 baris):
  - baris 1–7: `@extends('layouts.shop')`, `@section('title', 'Beranda — Toko Baju Online')`, `@push('styles')` → `css/home.css`.
  - baris 11–15: `@php $featured = $products->take(4); $rest = $products->slice(4)->values(); $minPrice = $products->min('price'); @endphp`.
  - baris 17–41: `<section class="hero" aria-labelledby="hero-title">`; `.hero__grid` → `.hero__copy` (eyebrow `Katalog cetak edisi web`, H1 `Pakaian baru, cetakan lama.`, lead, tombol `Lihat katalog` + `Telusuri kategori`) dan `.hero__art` (include `home._hero-art`, lalu `<figure class="hero-tag">` `Mulai dari` / `Rp {{ number_format($minPrice, 0, ',', '.') }}` / `Harga di katalog` hanya bila `$products->isNotEmpty()`).
  - baris 43–52: `nav.cat-strip#kategori` (label `Rak`, link kategori).
  - baris 54–90: section `Pilihan edisi ini` (small `Halaman depan`, link `Semua produk`, `featured-grid` 4× `products._retro-card`, `aside.rubric` H3 `Rubrik` + lead `Jelajahi katalog per rak.` + list kategori).
  - baris 92–108: section `Masih di edisi ini` (small `Lanjutan halaman`, link `Buka katalog`, `rack-grid` `home._rack-card`).
  - baris 109–119: `p.notice.home-empty` `Belum ada produk di edisi ini. Silakan kembali lagi nanti.` atau `section.closing-band` (judul `Satu katalog, banyak pilihan.`, teks, tombol `Buka katalog`).
- **Partial hero** `resources/views/home/_hero-art.blade.php` (13 baris): satu `<svg class="hero__tee" viewBox="0 0 360 340" aria-hidden="true" focusable="false">` ilustrasi kaos bertuliskan TOKO BAJU; hanya dipakai `home.blade.php:30`.
- **Partial harga** `resources/views/products/_price.blade.php` (15 baris): `<p class="price {{ $class ?? '' }}" aria-label="Rp ...">` dengan pecahan visual `aria-hidden="true"`; aman dipakai ulang di showcase (`['price' => $product->price, 'class' => 'hero-showcase__price']`).
- **Partial kartu** `resources/views/products/_retro-card.blade.php` (53 baris) dan `resources/views/home/_rack-card.blade.php` (34 baris): memakai `Storage::url($product->primaryImage->image_path)`, `width="480" height="480"`, `loading="lazy"`, `onerror="this.remove()"`, alt nama produk. Jangan diubah.
- **Layout** `resources/views/layouts/shop.blade.php:3-16`: `<head>` hanya charset, viewport, csrf-token, `<title>@yield('title', ...)</title>` (baris 8, `@yield` mengeluarkan isi section apa adanya), Google Fonts, `css/base.css`, `css/storefront.css`, `@stack('styles')`; baris 73 `js/retro.js` defer + `@stack('scripts')`. Belum ada `@stack('meta')`; grep seluruh `resources/views/` tidak menemukan `meta name="description"`, `og:`, `twitter:`, `canonical`, atau `application/ld+json`.
- **CSS beranda** `public/css/home.css` (452 baris, 9.430 byte): semua selector ber-scope `.home-page`/`.reveal-ready .home-page`; 3 keyframe `home-rise`, `home-art-in`, `home-tag-in`; stagger `.retro-card`/`.rack-card`; blok `@media (prefers-reduced-motion: reduce)` terakhir (baris 387–452). Batas tes existing: `< 20.000` byte, tanpa hex/rgb/hsl, tanpa `!important`, `overflow-x`, `backdrop-filter`, `infinite`, `@import`, `url(`, `@font-face`, `@media print`, `transition: all`, `animation-iteration-count`; keyframe hanya `opacity`/`transform`, durasi `ms` ≤500; selector wajib berawalan `.home-page` atau `.reveal-ready .home-page`.
- **CSS hero existing** di `public/css/storefront.css:442-607` (tidak boleh diubah, hanya di-override lewat `home.css`): `.hero` border 2px ink + gradient indigo→krem + overflow hidden; `.hero__grid` 1 kolom <900px, 2 kolom ≥900px (`min-height: 460px`); `.hero__title` `clamp(44px, 8.4vw, 104px)` max-width 14ch; `.hero__art` min-height 260px; `.hero-tag` `position: absolute; right: 4%; bottom: 6%` + animasi loop `tag-swing 4.5s infinite alternate` (di-override `home.css` menjadi `home-tag-in` sekali jalan); animasi `cover-rise` untuk copy/art.
- **Reveal JS** `public/js/retro.js` (38 baris): menambah `reveal-ready` ke `<html>`, IntersectionObserver pada `[data-reveal]`, menambah `.is-in`, safety timeout 2500ms; reduced motion → langsung `showAll()`. Jangan diubah.
- **Token** `public/css/base.css:6-64`: `--color-paper #EDE6D2`, `--color-paper-light #F6F0DF`, `--color-ink #1B1B1B`, `--color-ink-soft #4A463A`, `--color-label-dark #2B2A1E`, `--color-label-text #F4EFE0`, indigo 900/700/500, `--color-mist`, aksen red/green/orange/yellow, silver, `--gradient-card`, `--font-display`, `--font-body`, `--font-slab`, `--font-ui`, `--container 1180px`, `--space-1..8`, `--radius-label 3px`, `--radius-pill 999px`, `--shadow-product`, `--shadow-product-flat`, `--ease-out`, `--dur-fast 180ms`, `--dur-mid 320ms`. Utilitas `:focus-visible` outline 3px oranye offset 3px.
- **Tes existing terkait**: `tests/Feature/HomePageFrontendTest.php` (6 method; method 2 mengunci tepat 3 keyframe + nama, string CSS wajib/larangan, ukuran <20.000 byte, scope selector, reduced motion terakhir; method 3 mengunci copy lama `Pakaian baru, cetakan lama.`, `Halaman depan`, `Rubrik`, `Jelajahi katalog per rak.`; method 4 empty state; method 5 escaping + `substr_count($html, '<img') === 1`; method 6 harga minimum). `tests/Feature/CatalogTest.php:30-58` mengunci 8 produk aktif terbaru (dengan 9 produk aktif: `Produk 09`..`Produk 02` tampil, `Produk 01` tidak; produk nonaktif tidak tampil). `tests/Feature/FrontendAssetsTest.php:14-22` mengunci `css/base.css`, `css/storefront.css`, `js/retro.js`, tanpa `@vite`. Baseline `php artisan test` = **237 passed** menurut CHECKPOINT (2026-12-27); verifikasi ulang di T1.
- **Prasyarat**: `resources/views/home/_hero-showcase.blade.php` dan `tests/Feature/HomeHeroSeoTest.php` belum ada. Working tree sudah kotor dari PLAN-01–PLAN-16 (termasuk perubahan `home.blade.php`, `home.css`, `layouts/shop.blade.php` yang belum di-commit); **jangan reset/stash**. `config/app.php:83` locale `en` (di luar cakupan; lihat §9).

## 4. Keputusan Teknis dan Alasan

| Keputusan | Alasan |
|---|---|
| Hero memakai `$heroProduct = $products->first()` dari koleksi 8 produk yang sudah di-eager-load; `HomeController` dan query tidak diubah | Produk terbaru sudah ada di urutan pertama (`latest('id')`), jadi nol query tambahan, nol perubahan backend, dan performa tetap. |
| `$featured = $products->take(4)` dan `$rest = $products->slice(4)->values()` dipertahankan | Kontrak 8 produk (4 kartu unggulan + 4 kartu rack) dan `CatalogTest` tidak berubah; produk hero memang tampil lagi sebagai kartu pertama `Pilihan edisi ini` (lihat §9). |
| Showcase hero dibuat partial baru `resources/views/home/_hero-showcase.blade.php`; `_hero-art.blade.php` tetap statis sebagai fallback | Memisahkan markup dinamis dari ilustrasi fallback; partial lama tidak perlu diubah dan tetap bisa dipakai saat `$heroProduct` null atau tanpa `primaryImage`. |
| Seluruh kartu showcase adalah satu `<a class="hero-showcase">` ke `route('products.show', $product->slug)` | Mengikuti pola kartu existing (satu area klik, tanpa tautan bersarang) dan menambah jalur konversi langsung dari hero. |
| Produk tanpa `primaryImage` menampilkan SVG `home._hero-art` di dalam `.hero-showcase__frame`; tanpa produk menampilkan `.hero-showcase--empty` non-tautan | Tidak ada gambar rusak/tautan mati; empty state tetap 200 dan copy hero tetap tampil. |
| Gambar hero memakai `loading="eager"`, `fetchpriority="high"`, `decoding="async"`, `width="480"`, `height="480"`, `onerror="this.remove()"`, alt berisi nama + kategori | Gambar hero adalah kandidat LCP: dimuat segera, dimensi eksplisit mencegah CLS, `onerror` konsisten dengan partial kartu existing agar gambar rusak hilang dan fallback terlihat. |
| SEO head hanya dari beranda lewat `@push('meta')` + satu baris `@stack('meta')` di `layouts/shop.blade.php` setelah `<title>` | Halaman lain tidak mengisi stack sehingga output byte-nya tidak berubah; meta description, canonical, OG/Twitter, dan JSON-LD tetap berada di `<head>` yang valid. |
| Judul `<title>` = `Toko Baju Online | Kaos, Kemeja, dan Jaket Retro` (48 karakter, tanpa `&`), meta description 151 karakter | Unik, memuat brand + kata kunci utama, tidak melebihi batas tampilan; menghindari `&` mentah karena layout memakai `@yield` tanpa escaping. |
| JSON-LD `WebSite` + `SearchAction` (`/products?q={search_term_string}`) + `ItemList` 8 produk, disusun dari koleksi yang sudah ada | Memanfaatkan pencarian `q` yang benar-benar ada di `ProductController@index:15`; `ItemList` data-driven dan tidak mengklaim stok/harga yang tidak terverifikasi. |
| JSON-LD di-encode dengan `JSON_UNESCAPED_SLASHES \| JSON_UNESCAPED_UNICODE \| JSON_HEX_TAG \| JSON_HEX_AMP \| JSON_HEX_APOS \| JSON_HEX_QUOT` lalu `{!! $schemaJson !!}` | `JSON_HEX_TAG` mengubah `<`/`>` menjadi `\u003C`/`\u003E` sehingga nama produk/kategori berisi `</script>` tidak bisa keluar dari blok `<script type="application/ld+json">`; data lain tetap memakai `{{ }}`. |
| `og:image`/`twitter:image` hanya saat `$heroProduct && $heroProduct->primaryImage`, URL absolut via `url(Storage::url(...))`; tanpa gambar, `twitter:card` = `summary` | `storage/app/public/products` bisa kosong; lebih baik tidak memancarkan URL gambar rusak. |
| Copy seluruh section ditulis ulang dengan bahasa Indonesia konkret; H1 memuat kata kunci `kaos, kemeja, jaket`; `Rubrik` → `Rak kategori`; tidak ada klaim/statistik karangan | Memperbaiki kejelasan pesan, keyword H1/title/meta, dan bahasa pengguna tanpa mengubah fakta produk yang tersedia di data. |
| Motion hero CSS-only memakai 3 keyframe lama + 2 keyframe baru (`home-showcase-in`, `home-stamp-in`), total 5 keyframe; animasi masuk hanya `opacity`/`transform`, durasi ≤500ms, hover/focus/tap via transisi, tanpa loop/JS baru | Satu rangkaian masuk yang terarah (copy rise → art in → frame settle → stamp → body rise → tag tilt in), compositor-friendly, hemat CPU/repaint, dan menghormati `prefers-reduced-motion`. |
| Semua aturan hero baru ditulis di `public/css/home.css` ber-scope `.home-page`; file tetap <20.000 byte | Satu request CSS existing, tanpa menyentuh `storefront.css`/`base.css`/`retro.js`; isolasi halaman lain tetap. |
| Tes existing diperbarui dan 4 tes baru ditambahkan di file terpisah | Mengunci hero dinamis, fallback, SEO head/JSON-LD, escaping, heading tunggal, isolasi meta; target baseline 237 + 4 = 241 passed. |

## 5. Kontrak

### 5.1 Endpoint, Request, Response, Error

| Halaman/aksi | Method | URL | Name | Middleware | Payload/CSRF |
|---|---|---|---|---|---|
| Tampil beranda | GET | `/` | `home` | `web` | — (tanpa request body/CSRF) |

- **GET `/`** → 200, view `home`, variabel `$categories` (`Category::cached()`, urut nama) dan `$products` (maks. 8 produk aktif terbaru, eager load `primaryImage`, `category`). Guest maupun user login sama-sama 200.
- Tidak ada endpoint, method, validasi, redirect, atau kode error baru. 500 hanya bila infrastruktur existing gagal. Aset `css/home.css` 404 hanya bila file tidak ada.
- Kondisi data:
  - `$products` kosong → `$heroProduct = null`, `$minPrice = null`; hero tetap tampil dengan `home._hero-art` di `.hero-showcase--empty`, `hero-tag` tidak dirender, section featured/rack/rubrik tidak dirender, `p.notice.home-empty` tampil, closing band tampil.
  - `$products` berisi 1–7 produk → hero memakai produk pertama; featured/rack mengikuti `take(4)`/`slice(4)` existing; `hero-tag` tampil dengan harga minimum aktif.
  - Produk terbaru tanpa `primaryImage` → showcase tetap menaut ke detail, memakai SVG fallback, tanpa `<img>`; produk lain dengan gambar tetap menampilkan `<img loading="lazy">` seperti biasa.
  - Kategori produk null → label `Katalog`; tidak boleh error.

### 5.2 Skema Database (tidak berubah)

Tidak ada migration/perubahan skema. Kolom yang dibaca tetap:

| Tabel | Kolom relevan | Sumber tampilan |
|---|---|---|
| `categories` | `id`, `name`, `slug`, `description` (nullable) | strip "Rak", rubrik/rak kategori, nama kategori hero |
| `products` | `id`, `category_id`, `name`, `slug`, `description` (nullable), `price` (unsigned bigint, Rupiah utuh), `is_active` (bool), `deleted_at` (soft delete nullable) | `$products` via `active()->latest('id')->take(8)`; hero = elemen pertama; `ItemList` JSON-LD |
| `product_images` | `product_id`, `image_path`, `is_primary`, `sort_order` | `primaryImage` (`hasOne` `is_primary=true` order `sort_order`); gambar showcase `Storage::url()` |

### 5.3 Data Turunan dan Tipe

Dihitung di `@php` level atas `resources/views/home.blade.php` (sebelum `@push('meta')` dan `@section('content')`):

| Variabel | Tipe | Aturan |
|---|---|---|
| `$heroProduct` | `App\Models\Product\|null` | `$products->first()`; null bila koleksi kosong |
| `$heroCategoryName` | `string` | `optional(optional($heroProduct)->category)->name ?: 'Katalog'` |
| `$minPrice` | `int\|null` | `$products->min('price')`; null bila kosong |
| `$featured` | `Collection<int, Product>` | `$products->take(4)` (tidak berubah) |
| `$rest` | `Collection<int, Product>` | `$products->slice(4)->values()` (tidak berubah) |
| `$metaTitle` | `string` | `Toko Baju Online \| Kaos, Kemeja, dan Jaket Retro` |
| `$metaDescription` | `string` | lihat §5.4 |
| `$schemaJson` | `string` | hasil `json_encode` array JSON-LD dengan flag aman §5.4 |

Tidak ada tipe data/request baru; semua data berasal dari model existing (integer price, string name/slug, relasi nullable).

### 5.4 Kontrak SEO Head (`@push('meta')`)

`resources/views/layouts/shop.blade.php` di dalam `<head>`, tepat setelah `<title>...</title>` (baris 8), tambahkan persis:

```blade
        @stack('meta')
```

`resources/views/home.blade.php` mendefinisikan `@section('title', 'Toko Baju Online | Kaos, Kemeja, dan Jaket Retro')` dan `@push('meta')` berisi (urutan tag tidak diwajibkan, nilainya wajib):

```blade
@push('meta')
    <meta name="description" content="{{ $metaDescription }}">
    <link rel="canonical" href="{{ route('home') }}">

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Toko Baju Online">
    <meta property="og:locale" content="id_ID">
    <meta property="og:title" content="{{ $metaTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ route('home') }}">

    <meta name="twitter:card" content="{{ $heroProduct && $heroProduct->primaryImage ? 'summary_large_image' : 'summary' }}">
    <meta name="twitter:title" content="{{ $metaTitle }}">
    <meta name="twitter:description" content="{{ $metaDescription }}">

    @if ($heroProduct && $heroProduct->primaryImage)
        <meta property="og:image" content="{{ url(Storage::url($heroProduct->primaryImage->image_path)) }}">
        <meta property="og:image:alt" content="{{ $heroProduct->name }} ({{ $heroCategoryName }})">
        <meta name="twitter:image" content="{{ url(Storage::url($heroProduct->primaryImage->image_path)) }}">
    @endif

    <script type="application/ld+json">{!! $schemaJson !!}</script>
@endpush
```

Nilai copy SEO yang dikunci:
- `$metaTitle` = `Toko Baju Online | Kaos, Kemeja, dan Jaket Retro` (48 karakter).
- `$metaDescription` = `Toko baju online dengan kaos, kemeja, dan jaket bergaya katalog cetak retro. Lihat koleksi terbaru, cek harga, lalu pesan langsung dari halaman produk.` (151 karakter).

Skema JSON-LD (susun di `@php` sebelum `@push('meta')`; `$schemaJson` wajib memakai flag di §4):

```php
$schema = [
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'WebSite',
            '@id' => route('home').'#website',
            'url' => route('home'),
            'name' => 'Toko Baju Online',
            'inLanguage' => 'id-ID',
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => route('products.index').'?q={search_term_string}',
                'query-input' => 'required name=search_term_string',
            ],
        ],
    ],
];

if ($products->isNotEmpty()) {
    $items = [];
    foreach ($products as $index => $product) {
        $items[] = [
            '@type' => 'ListItem',
            'position' => $index + 1,
            'url' => route('products.show', $product->slug),
            'name' => $product->name,
        ];
    }

    $schema['@graph'][] = [
        '@type' => 'ItemList',
        'name' => 'Produk terbaru Toko Baju Online',
        'itemListElement' => $items,
    ];
}

$schemaJson = json_encode(
    $schema,
    JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG
        | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
);
```

Aturan keras:
- Meta/OG/Twitter/canonical/JSON-LD hanya boleh muncul di `/`; `/products`, `/login`, dan halaman toko lain tidak boleh memuat `rel="canonical"`, `og:title`, `application/ld+json`, atau meta description beranda (stack kosong).
- Jangan memakai `{!! !!}` untuk data dinamis selain `$schemaJson`; `$schemaJson` wajib string hasil `json_encode` dengan `JSON_HEX_TAG`.
- Jangan menambah `SearchAction` bila nanti parameter pencarian berubah; saat ini `ProductController@index:15` membaca `q`.
- `ItemList` hanya dirender bila `$products` tidak kosong; `WebSite` selalu ada.

### 5.5 Kontrak Markup, Copy, dan Atribut

Copy yang dikunci (teks persis, huruf besar/kecil dan tanda baca):

| Elemen | Copy baru |
|---|---|
| `<title>` | `Toko Baju Online | Kaos, Kemeja, dan Jaket Retro` |
| Hero eyebrow | `Katalog cetak edisi web` |
| Hero H1 | `Kaos, kemeja, dan jaket dengan rasa katalog cetak lama.` |
| Hero lead | `Toko baju online untuk potongan sehari-hari. Lihat koleksi terbaru, cek harga dan stok, lalu pesan langsung dari halaman produk.` |
| CTA utama hero | `Lihat katalog` → `route('products.index')` |
| CTA sekunder hero | `Telusuri kategori` → `#kategori` |
| Kicker showcase | `Produk terbaru` |
| CTA showcase | `Lihat detail produk` (di dalam kartu `<a>`) |
| Label empty fallback | (tidak ada teks tambahan; cukup SVG `home._hero-art`) |
| Tag hero (jika produk ada) | `Mulai dari` / `Rp {{ number_format($minPrice, 0, ',', '.') }}` / `Harga di katalog` |
| Strip kategori | `Rak` (tidak berubah), `aria-label="Kategori produk"` |
| Featured small | `Koleksi terbaru` (sebelumnya `Halaman depan`) |
| Featured H2 | `Pilihan edisi ini` (tetap) |
| Featured link | `Semua produk` (tetap) |
| Rubrik H3 | `Rak kategori` (sebelumnya `Rubrik`) |
| Rubrik lead | `Pilih kategori untuk melihat produk yang tersedia.` |
| Rubrik link | `{{ $category->name }}` + `Lihat` + deskripsi opsional (tetap) |
| Rack small | `Produk lainnya` (sebelumnya `Lanjutan halaman`) |
| Rack H2 | `Masih di edisi ini` (tetap) |
| Rack link | `Buka katalog` (tetap) |
| Closing judul | `Satu katalog, banyak pilihan.` (tetap) |
| Closing teks | `Temukan potongan yang cocok, lalu lanjutkan ke keranjang saat sudah yakin.` (tetap) |
| Closing CTA | `Buka katalog` (tetap) |
| Empty catalog | `Belum ada produk di edisi ini. Silakan kembali lagi nanti.` (tetap) |

Struktur markup hero (wajib):

```blade
<section class="hero" aria-labelledby="hero-title">
    <div class="hero__grid">
        <div class="hero__copy">
            <p class="hero__eyebrow">Katalog cetak edisi web</p>
            <h1 class="hero__title" id="hero-title">Kaos, kemeja, dan jaket dengan rasa katalog cetak lama.</h1>
            <p class="hero__lead">Toko baju online untuk potongan sehari-hari. Lihat koleksi terbaru, cek harga dan stok, lalu pesan langsung dari halaman produk.</p>
            <div class="hero__actions">
                <a class="retro-btn retro-btn--solid" href="{{ route('products.index') }}">Lihat katalog</a>
                <a class="retro-btn retro-btn--ghost" href="#kategori">Telusuri kategori</a>
            </div>
        </div>

        <div class="hero__art">
            @include('home._hero-showcase', ['product' => $heroProduct])

            @if ($minPrice !== null)
                <figure class="hero-tag">
                    <span class="hero-tag__kicker">Mulai dari</span>
                    <span class="hero-tag__amount">Rp {{ number_format($minPrice, 0, ',', '.') }}</span>
                    <span class="hero-tag__note">Harga di katalog</span>
                </figure>
            @endif
        </div>
    </div>
</section>
```

Partial baru `resources/views/home/_hero-showcase.blade.php` [BARU] (kontrak minimum):

```blade
@php
    $product = $product ?? null;
    $categoryName = optional(optional($product)->category)->name ?: 'Katalog';
@endphp

@if ($product)
    <a class="hero-showcase" href="{{ route('products.show', $product->slug) }}">
        <span class="hero-showcase__kicker">Produk terbaru</span>
        <span class="hero-showcase__frame">
            @if ($product->primaryImage)
                <img class="hero-showcase__img"
                     src="{{ Storage::url($product->primaryImage->image_path) }}"
                     alt="{{ $product->name }} ({{ $categoryName }})"
                     width="480"
                     height="480"
                     loading="eager"
                     fetchpriority="high"
                     decoding="async"
                     onerror="this.remove()">
            @else
                @include('home._hero-art')
            @endif
        </span>
        <span class="hero-showcase__body">
            <span class="hero-showcase__cat">{{ $categoryName }}</span>
            <span class="hero-showcase__name">{{ $product->name }}</span>
            @include('products._price', ['price' => $product->price, 'class' => 'hero-showcase__price'])
            <span class="hero-showcase__cta">Lihat detail produk</span>
        </span>
    </a>
@else
    <div class="hero-showcase hero-showcase--empty" aria-hidden="true">
        @include('home._hero-art')
    </div>
@endif
```

Aturan markup/aksesibilitas:
- Tepat satu `<h1>` di beranda (H1 hero); nama produk showcase memakai `<span>`, bukan heading; heading section tetap `<h2>` featured/rack, `<h3>` rak kategori.
- Tidak ada `<a>` bersarang di dalam `.hero-showcase`; partial `_price` tidak memiliki tautan.
- Semua data dinamis (nama/kategori/deskripsi/alt/atribut) keluar lewat `{{ }}` atau partial existing; tidak ada `{!! !!}` baru selain `$schemaJson`.
- `aria-labelledby="hero-title"`, `aria-label` kategori/harga, `aria-hidden` SVG/empty showcase dipertahankan; fokus keyboard terlihat lewat `:focus-visible` global (jangan `outline: none`).
- Tag hero tetap `<figure class="hero-tag">` hanya saat `$minPrice !== null`; tidak ada `hero-tag` saat kosong.
- `@php` existing `$featured`/`$rest`/`$minPrice` dipindah ke level atas (sebelum `@push`) tanpa mengubah rumus; `@push('styles')` `css/home.css` tetap.

### 5.6 Kontrak CSS dan Motion (`public/css/home.css`)

Prinsip: semua selector baru berawalan `.home-page` atau `.reveal-ready .home-page`; file tetap satu-satunya CSS tambahan beranda; muat setelah `storefront.css`; token warna/font hanya `var(--...)`; total file <20.000 byte.

**Keyframe: tepat 5** (3 existing dipertahankan + 2 baru; properti hanya `opacity`/`transform`; frame `from`/`to`; semua durasi `ms` ≤500):

| Nama | Status | Isi wajib |
|---|---|---|
| `home-rise` | existing | `from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: translateY(0); }` |
| `home-art-in` | existing | `from { opacity: 0; transform: translateY(16px) scale(0.97); } to { opacity: 1; transform: translateY(0) scale(1); }` |
| `home-tag-in` | existing | `from { opacity: 0; transform: rotate(0deg) translateY(-10px) scale(0.96); } to { opacity: 1; transform: rotate(3deg) translateY(0) scale(1); }` |
| `home-showcase-in` [BARU] | baru | `from { opacity: 0; transform: translateY(14px) rotate(2deg) scale(0.94); } to { opacity: 1; transform: translateY(0) rotate(0deg) scale(1); }` |
| `home-stamp-in` [BARU] | baru | `from { opacity: 0; transform: scale(0.8) rotate(-6deg); } to { opacity: 1; transform: scale(1) rotate(-2deg); }` |

**Kelas hook dan perilaku wajib**:
- Root/umum: `.home-page { min-width: 0; }`; `min-width: 0` juga untuk `.home-page .hero__copy`, `.home-page .hero__art`, `.home-page .hero-showcase`, `.home-page .hero-showcase__body`; `overflow-wrap: anywhere` untuk `.home-page .hero__title`, `.home-page .hero-showcase__name`, `.home-page .hero-showcase__cat`, `.home-page .hero-tag`, `.home-page .section-title`, `.home-page .rubric__name`, `.home-page .rubric__desc`, `.home-page .rack-card__name`, `.home-page .closing-band__title`, `.home-page .closing-band__text`, `.home-page .retro-card__name`.
- Tipografi hero: `.home-page .hero__title { max-width: 16ch; font-size: clamp(32px, 8.4vw, 88px); line-height: 0.9; }`; `.home-page .hero__lead { max-width: 44ch; }`; jangan mengubah warna teks hero (warisi `storefront.css`).
- Layout hero: `.home-page .hero__grid { gap: clamp(16px, 3vw, 32px); }`; `.home-page .hero__art { display: grid; justify-items: center; align-content: center; gap: 14px; width: 100%; min-height: 0; padding: 8px 0 4px; }`; breakpoint 2 kolom existing `@media (min-width: 900px)` tidak diubah.
- Showcase: `.home-page .hero-showcase { display: grid; width: min(100%, 340px); border: 2px solid var(--color-ink); background: var(--color-paper-light); color: var(--color-ink); text-decoration: none; box-shadow: 8px 8px 0 var(--color-label-dark); transform: rotate(-1.5deg); transition: transform var(--dur-fast) var(--ease-out), box-shadow var(--dur-fast) var(--ease-out); }`; `.home-page .hero-showcase__frame { position: relative; display: grid; place-items: center; min-height: clamp(210px, 34vw, 280px); padding: 16px 16px 24px; overflow: hidden; background: var(--gradient-card); animation: home-showcase-in 420ms var(--ease-out) 120ms both; }`; `.home-page .hero-showcase__frame .hero__tee { width: min(100%, 240px); }`; `.home-page .hero-showcase__img { max-height: 240px; width: auto; max-width: 82%; object-fit: contain; filter: var(--shadow-product); transition: transform var(--dur-fast) var(--ease-out); }`; `.home-page .hero-showcase__kicker { justify-self: start; margin: 0; padding: 4px 10px; border: 2px solid var(--color-ink); background: var(--color-accent-yellow); color: var(--color-ink); font: 800 11px/1 var(--font-slab); letter-spacing: 0.08em; text-transform: uppercase; transform: rotate(-2deg); animation: home-stamp-in 380ms var(--ease-out) 220ms both; }`; `.home-page .hero-showcase__body { display: grid; gap: 4px; padding: 12px 14px 14px; animation: home-rise 400ms var(--ease-out) 160ms both; }`; `.home-page .hero-showcase__cat { color: var(--color-ink-soft); font: 700 11px/1.2 var(--font-slab); letter-spacing: 0.14em; text-transform: uppercase; }`; `.home-page .hero-showcase__name { font: 800 clamp(22px, 5.6vw, 32px)/1 var(--font-display); text-transform: uppercase; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }`; `.home-page .hero-showcase__price { margin-top: 2px; font-size: clamp(30px, 8vw, 44px); }`; `.home-page .hero-showcase__cta { display: inline-flex; align-items: center; justify-content: center; min-height: 44px; padding: 8px 12px; background: var(--color-label-dark); color: var(--color-label-text); font: 700 13px/1 var(--font-display); letter-spacing: 0.04em; text-transform: uppercase; }`.
- Kicker/body harus berada di luar `.hero-showcase__frame` (struktur partial §5.5: kicker di atas frame, body di bawah frame) agar label kuning tidak menimpa teks produk; beri `position: relative; z-index: 1;` pada `.hero-showcase__kicker` bila perlu.
- Tag hero: `.home-page .hero-tag { position: static; order: 2; justify-self: end; margin: -6px 4px 0 0; max-width: calc(100% - 8px); overflow-wrap: anywhere; transform: rotate(3deg); animation: home-tag-in 420ms var(--ease-out) 180ms both; }`; `.home-page .hero-tag::before { display: none; }` (menghilangkan tali absolut lama; tag menjadi stiker di bawah showcase, tidak menimpa teks). Showcase `order: 1`.
- Breakpoint mobile: `@media (max-width: 479px)` → `.home-page .hero-showcase { width: min(100%, 320px); }`, `.home-page .hero-showcase__frame { min-height: 190px; padding: 12px 12px 18px; }`, `.home-page .hero-showcase__body { padding: 10px 12px 12px; }`, `.home-page .hero-tag { padding: 10px 12px 9px; min-width: 132px; }`, `.home-page .hero-tag__amount { font-size: clamp(20px, 5.8vw, 28px); }`; aturan existing `retro-card`/`rack-card` tetap.
- `@media (max-width: 359px)`: `.home-page .hero__title { font-size: 32px; }`, `.home-page .hero-showcase { width: 100%; }`, `.home-page .hero-showcase__name { font-size: 22px; }`, `.home-page .hero-showcase__price { font-size: 30px; }`; aturan kartu existing tetap.
- Interaksi `@media (hover: hover)`: `.home-page .hero-showcase:hover { transform: translateY(-4px) rotate(-1.5deg); box-shadow: 10px 12px 0 var(--color-label-dark); }`; `.home-page .hero-showcase:hover .hero-showcase__img { transform: scale(1.03); }`; `.home-page .hero-showcase:hover .hero__tee { transform: rotate(-2deg) scale(1.03); }`; state `:active` `.home-page .hero-showcase:active { transform: translateY(0) rotate(-1.5deg); box-shadow: 4px 4px 0 var(--color-label-dark); }`. Jangan memberi `outline: none`; fokus memakai `:focus-visible` global.
- `.reveal-ready` stagger dan rule `.section-head::after` existing tetap dipertahankan.
- **Reduced motion**: blok `@media (prefers-reduced-motion: reduce)` tetap blok terakhir dan datar (tanpa nested `@media`); wajib mematikan animasi/transisi/transform hover untuk `.hero__eyebrow`, `.hero__title`, `.hero__lead`, `.hero__actions`, `.hero__art`, `.hero-tag`, `.hero-showcase`, `.hero-showcase__frame`, `.hero-showcase__kicker`, `.hero-showcase__body`, `.hero-showcase__img`; mempertahankan transform statis `.hero-showcase { transform: rotate(-1.5deg); }`, `.hero-showcase__kicker { transform: rotate(-2deg); }`, `.hero-tag { transform: rotate(3deg); }`; semua kartu/reveal/rule langsung tampil; `.retro-card__media .tee`/`.rack-card__media .tee` tetap `transform: translate(-50%, -50%)` seperti existing. `home.css` harus tetap memuat `animation: none;`, `transition: none;`, `animation: home-tag-in`, `@media (hover: hover)`, `@media (prefers-reduced-motion: reduce)`.
- **Larangan keras CSS**: `!important`, `overflow-x`, `backdrop-filter`, `infinite`, `@import`, `url(`, `@font-face`, `@media print`, `transition: all`, `animation-iteration-count`; tanpa hex `#...`, `rgb(`/`rgba(`/`hsl(`/`hsla(` (hanya token/keyword); semua selector di luar `@keyframes` dan header `@media` harus diawali `.home-page` atau `.reveal-ready .home-page`; total ukuran file <20.000 byte; tanpa nested `@media`.

### 5.7 Kontrak Tes

Tetap PHP 7.4: jangan memakai `str_starts_with`/`str_contains`; gunakan `strpos`, `assertStringStartsWith`, `assertStringContainsString`, `assertSame`, `assertMatchesRegularExpression`. `RefreshDatabase` + `Cache::flush()` di `setUp()`.

**A. `tests/Feature/HomePageFrontendTest.php` (6 method existing diperbarui, jumlah method tetap 6)**
1. `test_home_page_loads_home_scoped_assets_after_storefront_css_and_other_pages_do_not` — tetap: urutan `base.css` < `storefront.css` < `home.css`; `js/home.js`/CDN/`@vite` tidak ada; `/products` dan `/login` tidak memuat `home.css` dan tidak memuat meta/JSON-LD beranda (`rel="canonical"`, `og:title`, `application/ld+json`).
2. `test_home_css_exists_and_follows_responsive_motion_contract` — ubah ekspektasi keyframe menjadi **5** nama terurut: `home-art-in`, `home-rise`, `home-showcase-in`, `home-stamp-in`, `home-tag-in`; properti keyframe tetap hanya `opacity`/`transform`; durasi ≤500ms; ukuran <20.000 byte; tetap cek seluruh string wajib existing + tambah string baru yang relevan (`hero-showcase`, `hero-showcase__frame`, `hero-showcase__kicker`, `home-showcase-in`, `home-stamp-in`, `grid-template-columns` existing, breakpoint existing); larangan CSS tetap sama; scope selector menerima `.home-page`/`.reveal-ready .home-page`; reduced motion terakhir dan datar, `animation: none;`/`transition: none;` ada, selektor baru yang wajib memuat `animation: none;` termasuk `.home-page .hero-showcase__frame`/`.home-page .hero-showcase__kicker`; transform statis `rotate(-1.5deg)`, `rotate(-2deg)`, `rotate(3deg)` ada.
3. `test_home_page_renders_existing_sections_copy_and_latest_eight_products` — perbarui assert copy sesuai §5.5 (`Katalog cetak edisi web`, H1 baru, lead baru, `Lihat katalog`, `Telusuri kategori`, `id="kategori"`, `Rak`, `Koleksi terbaru`, `Pilihan edisi ini`, `Semua produk`, `Produk lainnya`, `Masih di edisi ini`, `Buka katalog`, `Rak kategori`, `Pilih kategori untuk melihat produk yang tersedia.`, `Satu katalog, banyak pilihan.`, closing text, `Toko Baju Online`, `Mulai dari`, `Rp 79.000`, `Harga di katalog`, `Produk terbaru`, `Lihat detail produk`); `Produk Nonaktif` tidak tampil; tetap `class="retro-card"` = 4, `class="rack-card"` = 4, `class="hero-tag"` = 1, `data-reveal` ≥ 3, semua `Produk 01`..`Produk 08` tampil, `css/home.css` tampil.
4. `test_home_page_renders_empty_catalog_and_category_only_states` — tetap: tanpa produk/kategori → 200, notice empty, closing band, `css/home.css`, tidak ada featured/rack/rubric/cat-strip/hero-tag, tidak ada `Pilihan edisi ini`/`Masih di edisi ini`/`Mulai dari`; tambah: tampil `class="hero-showcase hero-showcase--empty"`, tidak ada `<a class="hero-showcase"`, tidak ada `Produk terbaru`; kondisi kategori saja tetap tidak merender hero-tag/featured/rack/rubric.
5. `test_home_page_escapes_dynamic_content_and_renders_image_fallback` — tetap skenario XSS; assert escaping sama; `substr_count($html, '<img') === 1` tetap valid karena produk terbaru `Produk Polos` tanpa gambar; tambah assert `Produk Polos` tampil di hero dan tidak ada `<a class="hero-showcase"` yang memuat gambar rusak.
6. `test_home_page_hero_tag_uses_lowest_active_price_and_links_categories` — tetap assert `Mulai dari`, `Rp 79.000`, `Harga di katalog`, tidak `Rp 1.000`, tautan kategori muncul ≥2 kali (strip + rak kategori) dan `jaket` ≥1; tambah assert `hero-showcase` memuat produk aktif terbaru (`Jaket Hemat`) dan tombol `Lihat detail produk`.

**B. `tests/Feature/HomeHeroSeoTest.php` [BARU] (4 method)**
1. `test_hero_shows_latest_active_product_with_primary_image_and_detail_link`
   - Buat kategori `Kaos`, produk lama `Kaos Lama`, produk terbaru `Kaos Baru` dengan `ProductImage` (`image_path => 'products/kaos-baru.jpg'`, `is_primary => true`, `sort_order => 1`), lalu produk nonaktif `Kaos Nonaktif` yang dibuat paling akhir (id terbesar, harus diabaikan `active()`). `Cache::flush()`.
   - GET `route('home')` → 200. Isolasi potongan hero dengan helper: cari `strpos($html, '<section class="hero"')` dan `strpos($html, '</section>', $start)`, ambil `substr`; jangan assert seluruh halaman untuk hal yang khusus hero karena produk lama bisa muncul di kartu featured/rack.
   - Dalam hero: assert `Produk terbaru`, `Kaos Baru`, `Kaos`, `Lihat detail produk`, `href="'.route('products.show', 'kaos-baru').'"` (pakai `assertStringContainsString`), `src="'.Storage::url('products/kaos-baru.jpg').'"`, `loading="eager"`, `fetchpriority="high"`, `decoding="async"`, `width="480"`, `height="480"`, `alt="Kaos Baru (Kaos)"`; tidak ada `Kaos Lama`, tidak ada `Kaos Nonaktif`.
2. `test_hero_uses_svg_fallback_when_no_products_or_no_primary_image`
   - Tanpa produk/kategori: GET `/` → 200; isolasi hero; ada `hero-showcase hero-showcase--empty`, ada `class="hero__tee"`, tidak ada `<img` di hero, tidak ada `<a class="hero-showcase"` dan `Produk terbaru`, tidak ada `hero-tag`.
   - Buat kategori + satu produk aktif `Produk Tanpa Gambar` tanpa `ProductImage`; `Cache::flush()`; GET `/` → 200; hero punya `<a class="hero-showcase"` ke `route('products.show', slug)`, `hero__tee` fallback, nama produk + harga tampil, tidak ada `<img` di hero, `hero-tag` tetap ada dengan harga minimum.
3. `test_home_renders_home_only_seo_meta_canonical_open_graph_and_json_ld`
   - Buat kategori `Kaos` dan 2 produk aktif (`Kaos Satu` dengan `ProductImage` `products/kaos-satu.jpg` harga 99000, `Kaos Dua` harga 149000), `Cache::flush()`; GET `/` → 200.
   - Assert `<title>Toko Baju Online | Kaos, Kemeja, dan Jaket Retro</title>` (false), meta description persis dengan `e($metaDescription)` di dalam `<meta name="description" content="...">`, `<link rel="canonical" href="'.route('home').'">`, `og:type`/`og:site_name`/`og:locale`/`og:title`/`og:description`/`og:url` = nilai kontrak, `twitter:card` = `summary_large_image` (karena produk terbaru punya gambar), `twitter:title`/`twitter:description`, `og:image` absolut `url(Storage::url('products/kaos-satu.jpg'))`, `og:image:alt` = `Kaos Satu (Kaos)`, `twitter:image`.
   - Ambil blok `<script type="application/ld+json">...</script>` via regex non-greedy; `json_decode($json, true)` tidak null; assert `@context` `https://schema.org`; cari node `@type` `WebSite` (url = `route('home')`, name `Toko Baju Online`, `inLanguage` `id-ID`, `potentialAction.target` mengandung `route('products.index').'?q={search_term_string}'` dan `query-input` `required name=search_term_string`); cari node `ItemList` dengan 2 `ListItem` posisi 1/2, nama/url sesuai urutan produk (Kaos Dua posisi 1, Kaos Satu posisi 2);
   - Assert `substr_count($html, '<h1') === 1`; GET `route('products.index')` → 200, `assertDontSee('<meta name="description"', false)`, `assertDontSee('rel="canonical"', false)`, `assertDontSee('og:title', false)`, `assertDontSee('application/ld+json', false)`.
4. `test_hero_and_json_ld_escape_untrusted_product_and_category_text`
   - Kategori nama `'</script><script>alert("cat")</script> & "Kaos"'`, slug `kaos-xss`; produk terbaru nama `'</script><script>alert("hero")</script> & "Kaos"'`, slug `kaos-xss`, harga `129000`, `ProductImage` `products/kaos-xss.jpg`; `Cache::flush()`; GET `/` → 200.
   - Assert raw `<script>alert("hero")</script>`, `<script>alert("cat")</script>`, `</script><script>` tidak muncul di HTML; versi ter-escape `e($name)`/`e($categoryName)` muncul di hero/response; blok JSON-LD hasil regex tidak mengandung `</script>` kedua/mentah (hanya penutup blok), `json_decode` berhasil, `ItemList` name sama persis dengan nama asli setelah decode; `og:image:alt` ter-escape (tanpa tag mentah).
   - `substr_count($html, '<h1') === 1`; tidak ada tautan rusak/error 500.

## 6. Daftar Task

### T1 — Preflight dan backup file target
- **Prasyarat**: tidak ada.
- **File**: tidak ada perubahan.
- **Langkah**:
  1. Baca `AGENTS.md`, `CHECKPOINT.md`, dokumen ini, `resources/views/home.blade.php`, `resources/views/home/_hero-art.blade.php`, `resources/views/layouts/shop.blade.php`, `public/css/home.css`, `public/css/storefront.css` baris 440–610, `public/css/base.css` baris 1–120, `resources/views/products/_price.blade.php`, `_retro-card.blade.php`, `home/_rack-card.blade.php`, `resources/views/products/_tee.blade.php`, `public/js/retro.js`, `tests/Feature/HomePageFrontendTest.php`, `tests/Feature/CatalogTest.php`, `tests/Feature/FrontendAssetsTest.php`, `plans/design-spec-retro-merch-store.md` §11/§13/§16/§17.
  2. Backup file yang akan diubah karena working tree sudah kotor dan sebagian file belum di-commit: buat folder `C:\Users\Aji\AppData\Local\Temp\opencode\plan17-backup\` lalu salin `resources\views\home.blade.php`, `resources\views\layouts\shop.blade.php`, `public\css\home.css`, `tests\Feature\HomePageFrontendTest.php` ke folder itu (jangan pakai `git reset`, `git stash`, atau `git checkout -- .`).
  3. Konfirmasi file baru belum ada dan baseline tes.
- **Edge case**: jangan menimpa backup jika sudah ada dari percobaan sebelumnya; catat ukuran `home.css` (9.430 byte) sebelum edit.
- **Kriteria selesai**: backup berisi 4 file; `Test-Path resources\views\home\_hero-showcase.blade.php` = `False`; `Test-Path tests\Feature\HomeHeroSeoTest.php` = `False`; baseline tes diketahui.
- **Verifikasi**:
  - `php artisan test 2>&1 | Select-Object -Last 4` → `Tests: 237 passed` (jika berbeda, catat baseline aktual; target akhir = baseline + 4).
  - `Test-Path resources\views\home\_hero-showcase.blade.php` → `False`.
  - `Test-Path tests\Feature\HomeHeroSeoTest.php` → `False`.
  - `git status --short` → perubahan PLAN-01–PLAN-16 tetap ada; jangan commit/reset/stash.
- **Risiko**: rendah.

### T2 — Tambah `@stack('meta')` dan SEO head beranda
- **Prasyarat**: T1.
- **File**: `resources/views/layouts/shop.blade.php`, `resources/views/home.blade.php`.
- **Langkah**:
  1. Di `resources/views/layouts/shop.blade.php` dalam `<head>`, tepat setelah `<title>...</title>`, tambahkan `@stack('meta')`. Jangan mengubah baris lain.
  2. Di `resources/views/home.blade.php`: ubah `@section('title', ...)` menjadi `Toko Baju Online | Kaos, Kemeja, dan Jaket Retro`; tambahkan `@php` level atas (setelah title, sebelum `@push('styles')`/`@push('meta')`) untuk `$heroProduct`, `$heroCategoryName`, `$minPrice`, `$featured`, `$rest` (rumus existing dipertahankan; hapus `@php` lama di dalam `@section('content')` agar tidak duplikat); hitung juga `$metaTitle`/`$metaDescription`/`$schemaJson` sesuai §5.3–§5.4.
  3. Tambahkan `@push('meta')` sesuai §5.4 sebelum `@section('content')`.
- **Edge case**: `$products` selalu Collection dari controller (bukan null); bila kosong `$products->min('price')` = null; jangan memanggil `$heroProduct->...` tanpa guard `@if ($heroProduct && $heroProduct->primaryImage)`. Jangan memakai `{!! !!}` untuk meta selain `$schemaJson`; jangan mengubah `@stack('styles')`; pastikan `@push('meta')` tidak dirender di halaman lain (stack hanya diisi view home).
- **Kriteria selesai**: `/` memuat title, meta description, canonical, OG/Twitter, JSON-LD valid; `/products` dan `/login` tidak memuat tag meta beranda; `@stack('meta')` kosong di halaman lain; tidak ada error 500.
- **Verifikasi**:
  - `php artisan view:cache` → sukses, lalu `php artisan view:clear` → sukses.
  - `php artisan test --filter=FrontendAssetsTest` → `Tests: 2 passed`.
  - `php artisan test --filter=CatalogTest` → `Tests: 17 passed`.
  - `git diff --check` → exit 0.
- **Risiko**: sedang.

### T3 — Hero showcase dinamis, markup hero, dan copy seluruh section
- **Prasyarat**: T2.
- **File**: `resources/views/home.blade.php`, `resources/views/home/_hero-showcase.blade.php` [BARU].
- **Langkah**:
  1. Buat `resources/views/home/_hero-showcase.blade.php` sesuai kontrak §5.5 (variabel `$product`, fallback `_hero-art`, gambar eager/fetchpriority/decoding/width/height/alt/onerror, `_price`, kicker, CTA `Lihat detail produk`, empty div `aria-hidden="true"`).
  2. Ganti markup hero di `home.blade.php` sesuai §5.5: include showcase dengan `['product' => $heroProduct]`; `hero-tag` dirender bila `$minPrice !== null`.
  3. Terapkan copy baru §5.5 pada hero, featured small, rubrik H3/lead, rack small, dan pertahankan semua section/loop/partial/atribut/`data-reveal` existing; jangan mengubah `@include` kartu, `@php` `$featured`/`$rest`, atau closing/empty text.
- **Edge case**: produk tanpa gambar → fallback SVG; tanpa produk → div empty; kategori null → `Katalog`; nama/deskripsi panjang/XSS harus di-escape Blade; jangan membuat `<a>` di dalam `<a>`; `hero-showcase` hanya satu tautan; `hero-tag` tidak boleh tampil tanpa produk.
- **Kriteria selesai**: markup sesuai §5.5; 8 produk tetap tampil (hero + 4 kartu featured + 4 kartu rack); tidak ada heading ganda `<h1>`; `php artisan view:cache`/`view:clear` sukses; `CatalogTest` dan `FrontendAssetsTest` tetap hijau (tes HomePageFrontendTest akan diperbarui di T5).
- **Verifikasi**:
  - `php artisan view:cache` → sukses; `php artisan view:clear` → sukses.
  - `php artisan test --filter=CatalogTest` → `Tests: 17 passed`.
  - `php artisan test --filter=FrontendAssetsTest` → `Tests: 2 passed`.
  - `git diff --check` → exit 0.
- **Risiko**: sedang.

### T4 — CSS hero/showcase, motion, dan reduced motion
- **Prasyarat**: T3.
- **File**: `public/css/home.css`.
- **Langkah**:
  1. Pertahankan seluruh aturan existing (responsive kartu, strip kategori, rubrik, rack, stagger reveal, 3 keyframe lama).
  2. Tambahkan aturan hero/showcase sesuai §5.6: tipografi hero, layout `.hero__art` grid, `.hero-showcase` card, frame/gradient, gambar/tee, kicker, body, cat, name, price, CTA, tag hero static flow, `::before` disembunyikan, breakpoint 479/359, hover/active, fokus global.
  3. Tambahkan keyframe `home-showcase-in` dan `home-stamp-in` sesuai §5.6; total tepat 5.
  4. Perbarui blok `@media (prefers-reduced-motion: reduce)` paling akhir dan datar agar mencakup semua elemen hero/showcase baru + transform statis; pastikan tidak ada aturan setelah blok reduce.
- **Edge case**: `animation: ... both` pada `.hero-showcase__frame`/`kicker`/`body` jangan dipasang pada `.hero-showcase` yang punya hover transform; animasi kicker/body tidak boleh menimpa `transform` hover; jangan gunakan hex/rgb/hsl; jangan menambah `infinite`/loop; total file <20.000 byte; mobile jangan overflow; jangan memakai `overflow-x`; jangan menghapus selector existing yang diuji PLAN-15.
- **Kriteria selesai**: semua kelas §5.6 ada, 5 keyframe, tidak ada pelanggaran larangan, ukuran <20.000 byte, reduced motion blok terakhir, selector ber-scope semua.
- **Verifikasi**:
  - `(Select-String -Path public\css\home.css -Pattern '@keyframes' -AllMatches).Matches.Count` → `5`.
  - `Select-String -Path public\css\home.css -Pattern '!important|overflow-x|backdrop-filter|infinite|@import|url\(|@font-face|@media print|transition:\s*all|animation-iteration-count'` → tidak ada output.
  - `Select-String -Path public\css\home.css -Pattern '#[0-9a-fA-F]{3,8}|rgba?\(|hsla?\('` → tidak ada output.
  - `(Get-Item public\css\home.css).Length` → `< 20000`.
  - `Select-String -Path public\css\home.css -Pattern '@media \(max-width|@media \(min-width|prefers-reduced-motion|@keyframes'` → breakpoint & keyframe sesuai §5.6, blok reduce terakhir.
- **Risiko**: sedang.

### T5 — Perbarui `tests/Feature/HomePageFrontendTest.php` untuk kontrak baru
- **Prasyarat**: T2, T3, T4.
- **File**: `tests/Feature/HomePageFrontendTest.php`.
- **Langkah**: terapkan perubahan §5.7A pada 6 method (jangan tambah/kurangi jumlah method): keyframe 5 nama, string CSS baru, scope selector, reduced motion, copy baru, empty state showcase, escaping tetap, harga minimum + showcase terbaru; sesuaikan assertion yang lama (`Pakaian baru, cetakan lama.`, `Halaman depan`, `Rubrik`, `Jelajahi katalog per rak.`) ke copy §5.5. Jangan mengubah tes existing lain.
- **Edge case**: parser CSS existing menghitung `@keyframes` via regex; pastikan keyframe baru hanya `opacity`/`transform` dan `from`/`to`; test reduced motion regex mengharuskan blok reduce paling akhir dan datar; jumlah `class="retro-card"`/`class="rack-card"` tetap 4/4; `substr_count($html, '<img')` pada tes escaping tetap 1; `Produk Polos` adalah produk terbaru (tanpa gambar), jadi showcase tidak menambah `<img>`; jangan melemahkan larangan CSS.
- **Kriteria selesai**: 6 method hijau; tes lain tidak berubah.
- **Verifikasi**:
  - `php artisan test --filter=HomePageFrontendTest` → `Tests: 6 passed`.
  - `php artisan test --filter=CatalogTest` → `Tests: 17 passed`.
  - `git diff --check` → exit 0.
- **Risiko**: sedang.

### T6 — Tulis `tests/Feature/HomeHeroSeoTest.php` [BARU]
- **Prasyarat**: T2, T3, T4, T5.
- **File**: `tests/Feature/HomeHeroSeoTest.php` [BARU].
- **Langkah**: buat kelas `HomeHeroSeoTest` (`RefreshDatabase`, `Cache::flush()` di `setUp()`), helper `heroSection(string $html): string` (cari `<section class="hero"` dan `</section>` pertama setelahnya, `assertNotFalse`, return substr), lalu tulis 4 method persis §5.7B. Data uji deterministik; tidak memakai Faker untuk teks yang di-assert; jangan menambah method di luar 4 ini.
- **Edge case**: `Storage::url('products/kaos-baru.jpg')` mengembalikan path `/storage/...` tanpa file fisik; `url(...)` dipakai untuk `og:image`; JSON-LD `ListItem` urut berdasarkan `latest('id')` (produk yang dibuat terakhir = posisi 1); untuk tes XSS, `json_decode` harus sukses dan isi `name` tetap utuh setelah decode; `heroSection` harus mengambil section hero saja karena produk lama tetap muncul di kartu featured/rack; `Cache::flush()` setelah membuat kategori/produk di tengah method.
- **Kriteria selesai**: 4 method hijau; total suite baseline + 4 = 241 passed.
- **Verifikasi**:
  - `php artisan test --filter=HomeHeroSeoTest` → `Tests: 4 passed`.
  - `php artisan test --filter=HomePageFrontendTest` → `Tests: 6 passed`.
  - `git diff --check` → exit 0.
- **Risiko**: sedang.

### T7 — QA manual responsif, motion, aksesibilitas, SEO, dan performa
- **Prasyarat**: T2–T6.
- **File**: tidak ada perubahan.
- **Langkah**: jalankan server lokal (Laragon atau `php artisan serve`) buka `/` di Chrome DevTools responsive; uji lebar `320, 359, 360, 375, 479, 480, 519, 520, 899, 900, 1024, 1440` px. Cek hero: copy tidak terpotong, showcase proporsional, gambar/tee tidak overflow, tag hero tidak menimpa teks, CTA ≥44px, tidak ada scroll horizontal; urutan section & kartu tetap rapi; fokus keyboard jelas. Uji motion: reload → copy rise → art in → frame settle → kicker stamp → body rise → tag tilt in, tanpa loop; hover/focus/tap kartu showcase & tombol; aktifkan `prefers-reduced-motion: reduce` → semua animasi/transisi mati, transform statis tetap benar; matikan JavaScript → semua konten & section tampil (guard `.reveal-ready`). Uji data: tanpa produk, produk tanpa gambar, produk dengan gambar, nama/kategori panjang, harga besar (`999.999.999.999`), produk nonaktif; cek view-source: title/meta/canonical/OG/Twitter/JSON-LD hanya di `/`; validasi JSON-LD (Rich Results Test/`JSON.parse`); cek Lighthouse/DevTools performance: tidak ada request JS/CSS baru selain existing + `home.css`, gambar hero eager/high priority, CLS rendah, tidak ada N+1/query tambahan di Network/query log.
- **Edge case**: jika browser/Lighthouse tidak tersedia, catat bagian yang tidak bisa diuji dan jangan klaim lolos; uji juga halaman `/products` dan `/login` untuk memastikan stack meta kosong dan tampilan tidak berubah.
- **Kriteria selesai**: seluruh checklist lolos di 320–1440 px; tidak ada error console; hanya `css/home.css` satu-satunya aset tambahan; tidak ada meta beranda bocor ke halaman lain; motion & reduced motion sesuai; hasil dicatat di laporan akhir.
- **Verifikasi**: screenshot/catatan manual + cek view-source/DevTools; tidak ada file berubah.
- **Risiko**: rendah.

### T8 — Pengujian penuh, pemeriksaan scope, laporan
- **Prasyarat**: T1–T7.
- **File**: tidak ada file baru; hanya verifikasi.
- **Langkah**: jalankan seluruh suite; cek whitespace; tinjau `git status --short` dan `git diff --stat` untuk memastikan hanya target PLAN-17 yang berubah di luar pekerjaan lama PLAN-01–PLAN-16: `resources/views/home.blade.php` (modified), `resources/views/home/_hero-showcase.blade.php` (baru), `resources/views/layouts/shop.blade.php` (modified, hanya `@stack('meta')`), `public/css/home.css` (modified), `tests/Feature/HomePageFrontendTest.php` (modified), `tests/Feature/HomeHeroSeoTest.php` (baru), dan `plans/PLAN-17-HOME-HERO-DYNAMIC-SEO-RETRO.md` (baru). Pastikan `HomeController`, `storefront.css`, `base.css`, `retro.js`, partial bersama, controller/route/migration, dan tes existing lain tidak berubah oleh pekerjaan ini. Jangan commit/reset/stash.
- **Kriteria selesai**: `php artisan test` → `Tests: 241 passed`, 0 failed; `HomePageFrontendTest` 6 passed; `HomeHeroSeoTest` 4 passed; `git diff --check` exit 0; tidak ada aset/berkas di luar scope.
- **Verifikasi**:
  - `php artisan test` → `Tests: 241 passed`.
  - `php artisan test --filter=HomePageFrontendTest` → `Tests: 6 passed`.
  - `php artisan test --filter=HomeHeroSeoTest` → `Tests: 4 passed`.
  - `git diff --check` → exit 0.
  - `git status --short` → hanya target PLAN-17 bertambah di atas perubahan lama PLAN-01–PLAN-16.
- **Risiko**: rendah.

## 7. Pengujian Akhir

**Normal (harus hijau)**
- `php artisan test` → `241 passed` (237 existing + 4 baru; jika baseline T1 berbeda, target = baseline + 4).
- `php artisan test --filter=HomePageFrontendTest` → `6 passed`; `--filter=HomeHeroSeoTest` → `4 passed`; `--filter=CatalogTest` → `17 passed`; `--filter=FrontendAssetsTest` → `2 passed`.
- `php artisan view:cache` → sukses, lalu `php artisan view:clear` → sukses.
- `git diff --check` → exit 0.
- CSS: `@keyframes` = 5 (`home-art-in`, `home-rise`, `home-showcase-in`, `home-stamp-in`, `home-tag-in`); semua properti keyframe `opacity`/`transform`; durasi ≤500ms; ukuran file <20.000 byte; larangan §5.6 tidak ada; seluruh selector ber-scope; blok `prefers-reduced-motion` terakhir & datar.
- SEO: `/` punya title 48 karakter, meta description 151 karakter, canonical, OG/Twitter, JSON-LD valid (`WebSite` + `SearchAction` + `ItemList`); `/products` dan `/login` tidak punya meta/JSON-LD beranda; tepat satu `<h1>`.
- Hero: produk aktif terbaru dari DB tampil dengan nama, kategori, harga, gambar `eager`/`fetchpriority="high"`/`decoding="async"`/width/height/alt, tautan detail; tanpa gambar → SVG fallback; tanpa produk → showcase empty + notice; tag minimum tetap benar; 8 produk 4+4 tetap tampil.
- QA T7: 320–1440 px tanpa scroll horizontal; motion masuk halus tanpa loop; hover/tap/focus rapi; reduced motion mematikan animasi; tanpa JS konten tampil; hanya `css/home.css` request tambahan; tidak ada error console.

**Gagal (harus tertolak/tertangani)**
- Produk nonaktif/soft-deleted muncul di hero atau `ItemList` → tes hero/SEO gagal.
- Produk terbaru tanpa gambar merender `<img>` rusak atau tautan mati; tanpa produk merender `hero-tag`/`hero-showcase` bertautan → tes fallback gagal.
- Nama/kategori/deskripsi XSS tampil mentah di hero/alt/meta/JSON-LD atau `</script>` memutus blok JSON-LD → tes escaping gagal; `json_decode` null → gagal.
- Meta/canonical/OG/JSON-LD muncul di `/products`/`/login`, atau `@stack('meta')` bocor ke halaman lain → tes isolasi gagal.
- CSS melanggar scope/prefix/selector global, memuat hex/rgb/hsl, `!important`, `overflow-x`, `infinite`, `transition: all`, >5 keyframe, properti keyframe selain opacity/transform, durasi >500ms, atau >20.000 byte → tes kontrak CSS gagal.
- `prefers-reduced-motion` hilang/bukan blok terakhir/tidak datar/tidak menonaktifkan animasi hero/showcase → tes gagal.
- Jumlah `<h1>` ≠ 1, nested `<a>` dalam showcase, atau `hero-tag` menimpa teks di mobile → QA/tes gagal.
- Ada file JS baru, package baru, `@vite`, CDN, atau query tambahan di `HomeController` → pemeriksaan scope/performa gagal.

**Batas**
- Lebar `320, 359, 360, 375, 479, 480, 519, 520, 899, 900, 1024, 1440` px; harga sangat besar `999.999.999.999`; nama/kategori sangat panjang; 0, 1, 4, 8, 9 produk aktif; produk tanpa gambar; kategori null; gambar primary 404; JavaScript nonaktif; `prefers-reduced-motion: reduce`; viewport landscape pendek.

## 8. Risiko dan Cara Rollback

| Risiko | Level | Mitigasi | Rollback |
|---|---|---|---|
| Copy baru mematahkan `HomePageFrontendTest` (assert copy lama) | Sedang | T5 memperbarui seluruh assert ke tabel copy §5.5; jalankan tes sebelum lanjut | Kembalikan backup `tests\Feature\HomePageFrontendTest.php` dari folder backup T1, atau edit balik string copy yang menyebabkan gagal (jangan reset seluruh working tree karena PLAN-01–PLAN-16 belum di-commit) |
| `home.css` melebihi 20.000 byte / melanggar kontrak tes | Sedang | Tambah aturan ringkas, cek ukuran setelah T4; jangan duplikasi aturan existing | Kembalikan backup `public\css\home.css` dari T1 (jangan `git checkout` karena file berisi pekerjaan PLAN-15 yang belum di-commit) |
| Animasi `both` menimpa transform hover / posisi SVG rusak saat reduced motion | Sedang | Animasi masuk pada `.hero-showcase__frame`/`.hero-showcase__kicker`/`.hero-showcase__body`, hover pada `.hero-showcase`/gambar; uji reduced motion T7 | Hapus/perbaiki aturan animasi/transform di blok hero; verifikasi ulang T4/T7 |
| JSON-LD/XSS injection dari nama produk/kategori | Tinggi | Semua output `{{ }}`; `$schemaJson` dengan `JSON_HEX_TAG` dkk; tes T6 method 4 | Perbaiki encoding/escape di `home.blade.php`; jangan menampilkan `{!! !!}` untuk data lain |
| Meta/OG bocor ke halaman lain atau canonical salah | Sedang | Stack hanya diisi home; tes T6 method 3 memeriksa `/products`; canonical `route('home')` | Hapus `@push('meta')` dari home atau perbaiki stack; layout hanya `@stack('meta')` |
| Regresi visual mobile (judul panjang, showcase/tag menimpa teks, overflow) | Sedang | Breakpoint 479/359 dan `overflow-wrap: anywhere`; QA T7 320–1440 px; tag static di flow | Kembalikan backup `home.css` dan `home.blade.php`; sesuaikan ukuran/clamp |
| `storage/app/public/products` kosong / gambar 404 | Sedang | `onerror="this.remove()"` + fallback SVG di belakang; `og:image` hanya bila `primaryImage` ada | Hapus `onerror`? Jangan; kembali ke fallback SVG murni bila perlu; pastikan alt tetap ada |
| Query/DB bertambah atau performa turun | Rendah | Tidak mengubah `HomeController`; `$products->first()` dari koleksi eager-loaded; tanpa JS/font/gambar baru; animasi opacity/transform | Kembalikan perubahan view/CSS ke backup; pastikan controller tidak berubah |
| Konflik dengan pekerjaan belum di-commit (PLAN-01–PLAN-16) | Sedang | T1 backup file target ke folder temp; jangan `git reset --hard`, `git stash`, atau `git checkout -- .`; edit hanya file scope | Restore file yang diubah dari folder backup T1; file baru PLAN-17 cukup dihapus (`home/_hero-showcase.blade.php`, `HomeHeroSeoTest.php`); pertahankan pekerjaan lama |

## 9. Asumsi dan Pertanyaan yang Masih Terbuka

**Sudah dikonfirmasi user**
1. Target halaman adalah beranda `/` (bukan edit varian admin).
2. Hero menampilkan 1 produk aktif terbaru dari database.
3. Copywriting semua section beranda boleh diubah; struktur/urutan section tetap.
4. Motion CSS-only + `retro.js` existing, tanpa file JS baru.
5. `@stack('meta')` di `layouts/shop.blade.php` diizinkan; hanya beranda yang mengisi.

**Asumsi yang dipakai planning (tidak bertanya lagi)**
1. "Produk terbaru" = produk aktif dengan `id` terbesar, sama dengan urutan `latest('id')` existing; `$heroProduct = $products->first()`.
2. Kontrak 8 produk (4 kartu `Pilihan edisi ini` + 4 kartu `Masih di edisi ini`) dipertahankan; produk hero juga muncul sebagai kartu pertama `Pilihan edisi ini`. Jika nanti ingin menghilangkan duplikasi visual, ubah `$featured`/`$rest` di task terpisah dan perbarui tesnya.
3. `$minPrice` pada tag hero tetap harga minimum dari 8 produk aktif terbaru (bukan harga produk hero saja), sesuai perilaku existing.
4. Teks copy di §5.5 adalah final untuk PLAN-17; perubahan kata di luar tabel dianggap perubahan kontrak dan harus memperbarui tes.
5. `config/app.php` locale tetap `en`; `<html lang>` tidak diubah di PLAN-17 karena menyentuh layout global di luar izin `@stack('meta')` (lihat usulan di bawah).
6. `storage/app/public/products` bisa kosong; `og:image`/`twitter:image` opsional dan hanya muncul bila `primaryImage` ada.
7. Tidak ada sitemap.xml/robots.txt atau tool analytics yang ditambahkan; fokus hanya head beranda.
8. Baseline tes 237 passed (CHECKPOINT 2026-12-27) harus diverifikasi T1; target akhir = baseline + 4 tes baru.

**Pertanyaan terbuka (tidak menghambat implementasi)**
1. Apakah nanti `<html lang>` perlu diubah menjadi `id` untuk seluruh halaman toko (butuh perubahan layout/config global di luar scope PLAN-17)?
2. Apakah `sitemap.xml`/`robots.txt` perlu ditambahkan sebagai task SEO terpisah?
3. Apakah duplikasi visual produk hero di kartu pertama `Pilihan edisi ini` ingin dihilangkan di iterasi berikutnya (mengubah komposisi 4+4 menjadi 1+4+3 atau menambah query produk ke-9)?

**Usulan di luar cakupan (jangan dikerjakan di PLAN-17)**
- Tambahkan `public/sitemap.xml`/route sitemap dan `robots.txt` untuk SEO teknis.
- Setel locale aplikasi/`lang` Indonesia dan pesan validasi Indonesia.
- Optimasi aset produk nyata (WebP/AVIF + `srcset`) dan perbaikan path gambar seeder yang 404.
- Menambah `Organization`/`Product` JSON-LD lengkap setelah data identitas toko dan ketersediaan stok terverifikasi.
- Menghilangkan duplikasi produk hero di grid featured jika diinginkan lewat plan terpisah.
