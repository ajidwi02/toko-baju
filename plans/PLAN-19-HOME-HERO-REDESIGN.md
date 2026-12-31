# PLAN-19 — Redesign Hero Banner Beranda "Etalase Sampul"

> Dokumen eksekusi untuk junior programmer / model AI kecil.
> Kerjakan task berurutan (T1 → T8). Jangan improvisasi di luar dokumen.
> Dokumen ini hanya rencana; jangan mengubah kode sebelum task dikerjakan terpisah.
> Target tunggal: hero banner di halaman utama `GET /`. Section lain, halaman lain, backend, dan aset bersama tidak disentuh.

## 1. Tujuan dan Hasil Akhir

Hero banner beranda yang sekarang (slider 4 kartu berputar dengan `hero-slider__deck` bertumpuk, stiker kuning miring, tag harga menggantung, tab "Indeks", panah, dan tombol Jeda) disederhanakan menjadi **satu piring produk (plate) di atas sampul indigo**:

- Layout lebih tenang dan terstruktur: kolom copy di kiri (H1, lead, 2 CTA, catatan harga) dan satu plate produk di kanan; tidak ada kartu miring, tidak ada tumpukan kartu palsu, tidak ada stiker.
- Slider tetap otomatis (6 detik) dengan 4 produk aktif terbaru (`$products->take(4)` existing), transisi crossfade + geser halus 320 ms, kontrol minimal dua baris rapi (4 penanda halaman bernomor, sebelumnya/berikutnya, Jeda/Putar), swipe sentuh, jeda saat hover/fokus keyboard/tab tidak terlihat/di luar viewport, dan `prefers-reduced-motion`.
- Responsif 320–1440 px tanpa overflow horizontal; target sentuh ≥ 44 px; fokus keyboard terlihat.
- Performa: tanpa package/font/gambar/file baru; hanya slide pertama yang `loading="eager"` + `fetchpriority="high"`, sisanya `loading="lazy"`; rasio frame tetap `5 / 4` (mencegah CLS); hanya `opacity`/`transform` yang dianimasikan; `home.css` tetap < 20.000 byte dan `home-hero.js` < 12.000 byte.
- Kontrak SEO (`@push('meta')`, JSON-LD, title, meta description, OG/Twitter) **tidak berubah**. Copy H1, lead, CTA, harga, dan section lain **tidak berubah**; hanya eyebrow `Katalog cetak edisi web` yang dihapus dari markup hero.
- Baseline tes terverifikasi 2026-12-31: **245 passed**. Target akhir: 245 + 2 tes baru = **247 passed**.

## 2. Cakupan dan Non-Cakupan

**Termasuk**
- `resources/views/home.blade.php` — hanya blok `<section class="hero">` (hapus eyebrow, pindahkan catatan harga ke `.hero__copy` dengan class baru `hero-price`, include slider).
- `resources/views/home/_hero-slider.blade.php` — tulis ulang markup slider (stage, slide, controls: segmen + transport).
- `resources/views/home/_hero-showcase.blade.php` — tulis ulang markup plate produk (frame, fallback SVG, caption).
- `public/css/home.css` — ganti seluruh blok CSS hero/showcase/slider lama dengan blok baru; aturan non-hero (kartu, strip kategori, rubrik, rack, reveal, breakpoint kartu) dipertahankan.
- `public/js/home-hero.js` — tulis ulang lebih sederhana; perilaku autoplay/kontrol/swipe/reduced-motion dipertahankan.
- `tests/Feature/HomePageFrontendTest.php` — perbarui kontrak CSS/markup/copy (jumlah method tetap 6).
- `tests/Feature/HomeHeroSeoTest.php` — perbarui assertion struktur hero (jumlah method tetap 4).
- `tests/Feature/HomeHeroSliderTest.php` — perbarui 4 method + tambah 2 method baru (total 6).
- `plans/PLAN-19-HOME-HERO-REDESIGN.md` — dokumen ini.

**TIDAK termasuk**
- `app/Http/Controllers/HomeController.php`, `routes/web.php`, model, migration, factory, seeder, query database (tetap 8 produk aktif terbaru, `take(4)` untuk hero).
- `public/css/base.css`, `public/css/storefront.css`, `public/js/retro.js`, `resources/views/layouts/shop.blade.php`, header/footer, partial `home/_hero-art.blade.php`, `products/_price.blade.php`, `products/_retro-card.blade.php`, `home/_rack-card.blade.php`.
- Copy section lain (strip kategori, `Pilihan edisi ini`, `Masih di edisi ini`, `closing-band`, empty state) dan blok SEO `@push('meta')`.
- Halaman lain (`/products`, `/cart`, `/checkout`, `/orders`, `/admin/*`, auth) dan asetnya.
- Package/library/CDN/`@vite`/build tool/font/gambar baru; file CSS/JS baru; `@media print`; Alpine.
- Commit, reset, stash, checkout massal, atau mengubah dokumen `plans/PLAN-01..PLAN-18`.

**Catatan aturan AGENTS.md**: larangan "jangan ubah CSS katalog/beranda" dimaknai `base.css`, `storefront.css` (katalog), dan aset bersama tidak disentuh. `public/css/home.css` adalah satu-satunya stylesheet khusus beranda yang memang menjadi target redesign ini (preseden PLAN-15/17/18).

**Keputusan yang sudah dikunci**
1. Target hanya hero beranda `GET /`.
2. Konsep visual: "Etalase Sampul" — sampul indigo rata, satu plate kertas, aksen kuning hanya untuk status aktif dan garis harga.
3. Slider tetap otomatis 6 detik untuk 4 produk terbaru; 1 produk = tanpa kontrol; 0 produk = fallback SVG.
4. Tanpa file JS/CSS baru; `home-hero.js` dan `home.css` tetap satu-satunya aset tambahan beranda.
5. Eyebrow dihapus; class `hero-tag` diganti `hero-price` (dipindah ke kolom copy). Copy lain dan SEO tidak berubah.

## 3. Kondisi Kode Saat Ini (terverifikasi 2026-12-31)

- **Route**: `routes/web.php:23` `GET /` name `home` (publik, middleware `web`).
- **Controller** `app/Http/Controllers/HomeController.php`: `Category::cached()`, `Product::query()->active()->with(['primaryImage', 'category'])->latest('id')->take(8)->get()`. Tidak diubah.
- **`resources/views/home.blade.php`** (196 baris): `@php` atas menghitung `$heroProduct`, `$heroProducts = $products->take(4)`, `$heroCategoryName`, `$featured`, `$rest`, `$minPrice`, SEO; `@push('scripts')` memuat `js/home-hero.js` setelah `retro.js`; hero baris 92–116 berisi `.hero__eyebrow` ("Katalog cetak edisi web"), H1, lead, actions, `.hero__art` → `@include('home._hero-slider', ['products' => $heroProducts])` + `<figure class="hero-tag">`.
- **`resources/views/home/_hero-slider.blade.php`** (63 baris): 0 produk → `.hero-showcase.hero-showcase--empty`; >0 → `.hero-slider` (`data-hero-slider`, `data-hero-interval="6000"`, `role="group"`, `aria-roledescription="carousel"`, `aria-label="Produk terbaru"`), `.hero-slider__deck` (`id="hero-slider-deck"`, `data-hero-deck`), loop `_hero-showcase`, kontrol `.hero-slider__controls[hidden]` berisi `.hero-slider__index` ("Indeks") + `.hero-slider__tabs` (`data-hero-goto`, label `01..04`) + `.hero-slider__nav` (prev/next/toggle, `data-hero-toggle-label`).
- **`resources/views/home/_hero-showcase.blade.php`** (41 baris): `.hero-slider__slide` (grid-area, `aria-roledescription="slide"`, `aria-label="N dari M: Nama"`, non-first `aria-hidden="true" inert`), `<a class="hero-showcase">` berisi kicker "Produk terbaru", frame (SVG `home._hero-art` selalu dirender di belakang `<img>`), body (cat, name, `products._price` class `hero-showcase__price`, cta "Lihat detail produk"). `<img>` first: `loading="eager"` + `fetchpriority="high"`; others: `loading="lazy"`; semua `width="480" height="480" decoding="async" onerror="this.remove()"`.
- **`public/css/home.css`** (901 baris, **19.750 byte**): 5 keyframe (`home-rise`, `home-art-in`, `home-showcase-in`, `home-stamp-in`, `home-tag-in`), selector ber-scope `.home-page`/`.reveal-ready .home-page`, blok reduce terakhir. Aturan non-hero yang diuji PLAN-15 ada di baris 452–791 (section, cat-strip, featured-grid, retro-card, closing-band, rubric, rack-card, reveal).
- **`public/js/home-hero.js`** (356 baris, **9.878 byte**): ES5 IIFE, selector `[data-hero-slider]`, `SWAP_MS = 440`, state `userPaused/hovered/focused/inView/pageVisible`, `setTimeout`, `IntersectionObserver`, `visibilitychange`, pointer swipe, `inert`, `aria-current`, `data-hero-direction`; tanpa `setInterval`/`fetch`/`innerHTML`/`eval`/`console.log`.
- **Storefront CSS terkait** (`public/css/storefront.css:440-607`, tidak boleh diubah, hanya di-override lewat `home.css`): `.hero` border 2px ink + gradient indigo→krem; `.hero__grid` 1 kolom < 900 px, 2 kolom ≥ 900 px (`min-height: 460px`); `.hero__title` `clamp(44px, 8.4vw, 104px)`; `.hero__lead` `#E3DECF`; `.hero__art` `min-height: 260px`; `.hero-tag` absolute + kuning + `tag-swing 4.5s infinite alternate`; animasi `cover-rise` pada copy/art.
- **Token** `public/css/base.css:6-64`: `--color-paper #EDE6D2`, `--color-paper-light #F6F0DF`, `--color-ink #1B1B1B`, `--color-ink-soft #4A463A`, `--color-label-dark #2B2A1E`, `--color-label-text #F4EFE0`, `--color-indigo-900 #23226B`, `--color-indigo-700 #2F2E85`, `--color-indigo-500 #4B4A9A`, `--color-mist #B9B6C6`, `--color-accent-red #D3262B`, `--color-accent-yellow #F7C531`, `--gradient-card`, `--font-display`/`--font-body` = Barlow Condensed (400–800), `--font-slab` = Roboto Slab (hanya weight 700 dimuat), `--font-ui`, `--container 1180px`, `--shadow-product`, `--shadow-product-flat`, `--ease-out`, `--dur-fast 180ms`, `--dur-mid 320ms`.
- **Font dimuat** `resources/views/layouts/shop.blade.php:13`: Barlow Condensed 400/500/600/700/800 + Roboto Slab 700. Jangan pakai weight slab selain 700.
- **Tes terkait**: `HomePageFrontendTest` (6 method, mengunci 5 keyframe + string CSS + copy + markup slider), `HomeHeroSeoTest` (4 method), `HomeHeroSliderTest` (4 method, script < 12.000 byte). `php artisan test` terverifikasi **245 passed** (36.61 dtk, 2026-12-31). Working tree kotor dari PLAN-01–PLAN-18; **jangan reset/stash**.

## 4. Rencana Desain (Pass 1)

### 4.1 Subjek, Audiens, dan Tugas Utama
- **Subjek**: Toko Baju Online — toko kaos/kemeja/jaket dengan identitas "katalog cetak retro" (kertas, tinta, sampul indigo, tipografi kondensat).
- **Audiens**: pembeli kasual Indonesia yang membuka beranda dari ponsel/desktop untuk melihat koleksi terbaru dan memutuskan membuka katalog/detail produk.
- **Tugas utama hero**: menunjukkan produk terbaru dengan jelas, meyakinkan bahwa katalognya nyata dan mudah ditelusuri, lalu mengarahkan ke detail produk atau katalog tanpa terasa ramai.

### 4.2 Prinsip
1. **Satu objek fokus**: plate produk adalah satu-satunya elemen dekoratif; sisanya tipografi dan ruang kosong.
2. **Sedikit permukaan**: sampul indigo rata, satu plate kertas, satu aksen kuning untuk status aktif/garis harga; tanpa stiker, tanpa rotasi, tanpa tumpukan kartu.
3. **Gerak menjelaskan perubahan**: satu rangkaian masuk saat load, transisi slide yang mengikuti arah, tanpa loop dekoratif; reduced motion setara.
4. **Struktur terlihat**: hierarki caption (meta → nama → harga + tautan) dan bar kontrol sejajar dengan lebar plate.
5. **Performa adalah bagian desain**: tanpa aset baru, hanya slide pertama yang eager, rasio frame tetap, animasi `opacity`/`transform` saja.

### 4.3 Palet (token existing, tanpa hex baru di `home.css`)
| Peran | Token | Nilai |
|---|---|---|
| Sampul hero | `--color-indigo-900` | `#23226B` |
| Plate kertas | `--color-paper-light` | `#F6F0DF` |
| Bidang gambar | `--color-paper` | `#EDE6D2` |
| Tinta teks/garis | `--color-ink` | `#1B1B1B` |
| Teks di atas indigo | `--color-label-text` | `#F4EFE0` |
| Aksen aktif/garis harga | `--color-accent-yellow` | `#F7C531` |
| Sekunder di indigo | `--color-mist` | `#B9B6C6` |

### 4.4 Tipografi
- **Barlow Condensed** (`--font-display`/`--font-body`): H1 uppercase 800, line-height 0.95, max-width 15ch; lead 500 sentence case 15–17px/1.5 max 42ch; nama produk 700 sentence case `clamp(22px, 4.4vw, 34px)/1.05`; harga 800; angka segmen 700 15px.
- **Roboto Slab** (`--font-slab`, hanya weight 700): label caption (kategori, "Produk terbaru") 12px sentence case tanpa uppercase/tracking lebar; CTA teks 13px; kicker harga 12px.
- **System UI** (`--font-ui`): catatan "Harga di katalog" 12px dan teks tombol kecil.
- Skala H1: < 640 px `clamp(34px, 9vw, 44px)`; ≥ 640 px `clamp(44px, 7vw, 58px)`; ≥ 1024 px `clamp(48px, 4.8vw, 72px)`. Tanpa font baru.

### 4.5 Layout
**Desktop ≥ 900 px** (rata kiri untuk copy, plate rata kanan kolomnya, kontrol sejajar plate):

```
┌──────────────────────────────────────────────────────────────┐
│ (sampul indigo #23226B, border 2px ink)                      │
│                                                              │
│ KAOS, KEMEJA, DAN           ┌─────────────────────────────┐  │
│ JAKET DENGAN RASA           │ [gambar produk, rasio 5:4]  │  │
│ KATALOG CETAK LAMA.         │ (SVG fallback di belakang)  │  │
│                             ├─────────────────────────────┤  │
│ Toko baju online untuk      │ Produk terbaru       Kaos   │  │
│ potongan sehari-hari...     │ Kaos Polos                  │  │
│                             │ Rp 79.000   Lihat detail    │  │
│ [Lihat katalog] [Telusuri]  └─────────────────────────────┘  │
│ │ Mulai dari                ┌─────────────────────────────┐  │
│ │ Rp 79.000                 │ 01   02   03   04           │  │
│ │ Harga di katalog          │ [<]   [ Jeda ]   [>]        │  │
│                             └─────────────────────────────┘  │
└──────────────────────────────────────────────────────────────┘
```

**Mobile < 900 px** (satu kolom; copy lalu plate; kontrol selebar plate):

```
┌────────────────────────────┐
│ KAOS, KEMEJA, DAN JAKET   │
│ DENGAN RASA KATALOG...    │
│ lead...                    │
│ [Lihat katalog]            │
│ [Telusuri kategori]        │
│ │ Mulai dari               │
│ │ Rp 79.000                │
│ │ Harga di katalog         │
│ ┌────────────────────────┐ │
│ │ [gambar 5:4]           │ │
│ ├────────────────────────┤ │
│ │ Produk terbaru    Kaos │ │
│ │ Kaos Polos             │ │
│ │ Rp 79.000  Lihat detail│ │
│ └────────────────────────┘ │
│ 01   02   03   04          │
│ [<]    [ Jeda ]    [>]     │
└────────────────────────────┘
```

## 5. Review Rencana Desain terhadap Brief (Pass 2)

| Bagian pass 1 | Masalah bila dibiarkan | Revisi yang dikunci |
|---|---|---|
| Kartu miring + tumpukan kartu + stiker kuning + tag menggantung | Ramai, terasa retro berlebihan; user minta "simple, elegan, terstruktur" | Hapus rotasi, tumpukan `.hero-slider__deck::before/::after`, stiker kicker kuning, dan `hero-tag` menggantung. Satu plate kertas datar, border 2px ink, tanpa bayangan. |
| Gradien hero 6-stop | Terlalu banyak permukaan warna | Override `.home-page .hero { background: var(--color-indigo-900); }` — sampul rata; aksen kuning hanya garis harga & status aktif. |
| Kontrol: label "Indeks" + tab 01–04 + panah + Jeda + progress fill beranimasi | Terlalu banyak kontrol dan animasi; progres beranimasi menambah state JS/CSS yang rapuh | Hapus label "Indeks" dan progress fill. Dua baris rapi: segmen bernomor `01–04` (urutannya nyata) lalu transport `[<] [Jeda] [>]`. |
| Eyebrow "Katalog cetak edisi web" (all-caps, tracking lebar) | Label dekoratif di atas H1; salah satu pola template | Hapus eyebrow dari markup; H1 langsung memimpin. |
| Seluruh kartu bergeser 12% + scale saat ganti slide | Gerakan besar, mudah memicu CLS/kesan ramai | Plate tetap di tempat (semua slide `grid-area: 1 / 1`), transisi `opacity` + geser horizontal 18 px, 320 ms; nama produk `min-height: 2.1em` + clamp 2 baris agar tinggi plate stabil. |
| Label uppercase + tracking lebar di caption | Generik dan sulit dibaca di plate kecil | Caption sentence case, Roboto Slab 700 12px, tanpa `text-transform: uppercase` dan tanpa tracking lebar. |

## 6. Keputusan Teknis dan Alasan

| Keputusan | Alasan |
|---|---|
| Backend, query, dan SEO tidak diubah; hero tetap memakai `$heroProducts = $products->take(4)` | Nol query tambahan, `CatalogTest` dan `HomeHeroSeoTest` bagian SEO tetap hijau. |
| Markup hero memakai `<div>` untuk frame/body/meta/foot di dalam `<a>` | HTML5 mengizinkan flow content di `<a>`; `products/_price` merender `<p>` sehingga nesting `<span><p>` yang lama tidak valid. |
| Class `hero-tag` diganti `hero-price` dan dipindah ke `.hero__copy` | Menghindari override berat `.hero-tag` dari `storefront.css` (absolute, kuning, `tag-swing infinite`); harga jadi catatan terstruktur di kolom copy. |
| Eyebrow dihapus | Mengurangi label dekoratif; H1 sudah memuat kata kunci SEO. |
| `home.css` meng-override `.home-page .hero` (background) dan animasi copy/art | `storefront.css` tidak boleh diubah; specificity 2 class menang atas 1 class storefront. |
| Keyframe disederhanakan menjadi tepat 2: `home-rise`, `home-art-in` | Hanya ada satu rangkaian masuk; transisi slide memakai `transition`, bukan keyframe. Mengurangi ukuran CSS. |
| Segmen `01–04` tetap bernomor | Produk dalam slider adalah urutan nyata; nomor membantu orientasi tanpa label "Indeks". |
| Transisi slide memakai `is-active` / `is-leaving` / `is-entering` + `data-hero-direction` di root | Pola yang sudah teruji di PLAN-18; JS dan CSS cukup dirampingkan. |
| `SWAP_MS = 320` di JS = `320ms` di CSS | Kelas transien harus dilepas tepat setelah transisi selesai. |
| Kontrol memakai `hidden` di markup dan baru ditampilkan JS | Tanpa JS, hanya slide pertama yang terlihat dan dapat difokuskan (slide lain `inert` + `tabindex="-1"`). |
| `aspect-ratio: 5 / 4` pada frame + `width/height="480"` + hanya slide pertama eager | Ruang gambar sudah dipesan sebelum gambar dimuat; CLS rendah; gambar slide lain tidak berebut bandwidth. |
| Tanpa `aria-live` pada slider | Autoplay tidak boleh mengumumkan setiap pergantian slide ke pembaca layar. |
| Tes hero diperbarui di 3 file + 2 method baru di `HomeHeroSliderTest` | Mengunci kontrak baru; target 245 + 2 = 247 passed. |

## 7. Kontrak

### 7.1 Endpoint, Data, dan Variabel (tidak berubah)
| Halaman | Method | URL | Name | Middleware |
|---|---|---|---|---|
| Beranda | GET | `/` | `home` | `web` |

- Response 200, view `home`, variabel `$categories`, `$products` (maks. 8 produk aktif terbaru, eager load `primaryImage`, `category`).
- Data hero: `$heroProduct = $products->first()`, `$heroProducts = $products->take(4)`, `$minPrice = $products->min('price')`. Tidak ada variabel baru.
- Kondisi: 0 produk → `hero-showcase--empty` + SVG, tanpa harga/kontrol; 1 produk → `hero-slider hero-slider--single`, tanpa `data-hero-slider`/kontrol; 2–4 produk → slider + kontrol; produk tanpa `primaryImage` → SVG fallback; kategori null → label `Katalog`.

### 7.2 Kontrak Markup dan Copy

Copy yang **tidak berubah**: H1 `Kaos, kemeja, dan jaket dengan rasa katalog cetak lama.`, lead `Toko baju online untuk potongan sehari-hari. Lihat koleksi terbaru, cek harga dan stok, lalu pesan langsung dari halaman produk.`, CTA `Lihat katalog` / `Telusuri kategori`, `Mulai dari` / `Rp {{ number_format($minPrice, 0, ',', '.') }}` / `Harga di katalog`, `Produk terbaru`, `Lihat detail produk`, dan seluruh copy section lain.

**Dihapus**: `<p class="hero__eyebrow">Katalog cetak edisi web</p>` dan `<figure class="hero-tag">…</figure>`.

**`resources/views/home.blade.php` — blok hero wajib** (ganti baris 92–116; sisanya jangan disentuh):

```blade
<section class="hero" aria-labelledby="hero-title">
    <div class="hero__grid">
        <div class="hero__copy">
            <h1 class="hero__title" id="hero-title">Kaos, kemeja, dan jaket dengan rasa katalog cetak lama.</h1>
            <p class="hero__lead">Toko baju online untuk potongan sehari-hari. Lihat koleksi terbaru, cek harga dan stok, lalu pesan langsung dari halaman produk.</p>
            <div class="hero__actions">
                <a class="retro-btn retro-btn--solid" href="{{ route('products.index') }}">Lihat katalog</a>
                <a class="retro-btn retro-btn--ghost" href="#kategori">Telusuri kategori</a>
            </div>
            @if ($minPrice !== null)
                <p class="hero-price">
                    <span class="hero-price__kicker">Mulai dari</span>
                    <span class="hero-price__amount">Rp {{ number_format($minPrice, 0, ',', '.') }}</span>
                    <span class="hero-price__note">Harga di katalog</span>
                </p>
            @endif
        </div>

        <div class="hero__art">
            @include('home._hero-slider', ['products' => $heroProducts])
        </div>
    </div>
</section>
```

**`resources/views/home/_hero-slider.blade.php` — struktur wajib**:

```blade
@php
    $products = $products ?? collect();
    $slideCount = $products->count();
    $isSlider = $slideCount > 1;
@endphp

@if ($slideCount === 0)
    <div class="hero-showcase hero-showcase--empty" aria-hidden="true">
        @include('home._hero-art')
    </div>
@else
    <div class="hero-slider{{ $isSlider ? '' : ' hero-slider--single' }}"@if ($isSlider) data-hero-slider data-hero-interval="6000" role="group" aria-roledescription="carousel" aria-label="Produk terbaru"@endif>
        <div class="hero-slider__stage"@if ($isSlider) id="hero-slider-stage" data-hero-stage @endif>
            @foreach ($products as $index => $product)
                @include('home._hero-showcase', [
                    'product' => $product,
                    'index' => $index,
                    'total' => $slideCount,
                    'isFirst' => $index === 0,
                ])
            @endforeach
        </div>

        @if ($isSlider)
            <div class="hero-slider__controls" data-hero-controls hidden>
                <div class="hero-slider__segments" role="group" aria-label="Pilih produk">
                    @foreach ($products as $index => $product)
                        <button type="button"
                                class="hero-slider__segment{{ $index === 0 ? ' is-active' : '' }}"
                                data-hero-goto="{{ $index }}"
                                aria-controls="hero-slide-{{ $index }}"
                                aria-label="Tampilkan produk {{ $index + 1 }} dari {{ $slideCount }}: {{ $product->name }}"
                                @if ($index === 0) aria-current="true" @endif>{{ sprintf('%02d', $index + 1) }}</button>
                    @endforeach
                </div>
                <div class="hero-slider__transport">
                    <button type="button"
                            class="hero-slider__arrow"
                            data-hero-prev aria-controls="hero-slider-stage" aria-label="Produk sebelumnya">
                        <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false">
                            <path d="M15 5 L8 12 L15 19" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>
                    <button type="button"
                            class="hero-slider__toggle"
                            data-hero-toggle aria-label="Jeda putar otomatis">
                        <span data-hero-toggle-label>Jeda</span>
                    </button>
                    <button type="button"
                            class="hero-slider__arrow"
                            data-hero-next aria-controls="hero-slider-stage" aria-label="Produk berikutnya">
                        <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false">
                            <path d="M9 5 L16 12 L9 19" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>
                </div>
            </div>
        @endif
    </div>
@endif
```

**`resources/views/home/_hero-showcase.blade.php` — struktur wajib**:

```blade
@php
    $product = $product ?? null;
    $categoryName = optional(optional($product)->category)->name ?: 'Katalog';
    $index = $index ?? 0;
    $total = $total ?? 1;
    $isFirst = $isFirst ?? ($index === 0);
@endphp

@if ($product)
    <div class="hero-slider__slide{{ $isFirst ? ' is-active' : '' }}"
         id="hero-slide-{{ $index }}"
         data-hero-slide="{{ $index }}"
         role="group"
         aria-roledescription="slide"
         aria-label="{{ $index + 1 }} dari {{ $total }}: {{ $product->name }}"
         @if (! $isFirst) aria-hidden="true" inert @endif>
        <a class="hero-showcase" href="{{ route('products.show', $product->slug) }}"@if (! $isFirst) tabindex="-1"@endif>
            <div class="hero-showcase__frame">
                @include('home._hero-art')
                @if ($product->primaryImage)
                    <img class="hero-showcase__img"
                         src="{{ Storage::url($product->primaryImage->image_path) }}"
                         alt="{{ $product->name }} ({{ $categoryName }})"
                         width="480"
                         height="480"
                         loading="{{ $isFirst ? 'eager' : 'lazy' }}"
                         @if ($isFirst) fetchpriority="high" @endif
                         decoding="async"
                         onerror="this.remove()">
                @endif
            </div>
            <div class="hero-showcase__body">
                <div class="hero-showcase__meta">
                    <span class="hero-showcase__kicker">Produk terbaru</span>
                    <span class="hero-showcase__cat">{{ $categoryName }}</span>
                </div>
                <span class="hero-showcase__name">{{ $product->name }}</span>
                <div class="hero-showcase__foot">
                    @include('products._price', ['price' => $product->price, 'class' => 'hero-showcase__price'])
                    <span class="hero-showcase__cta">Lihat detail produk</span>
                </div>
            </div>
        </a>
    </div>
@endif
```

Aturan markup keras:
- Tepat satu `<h1>` (H1 hero); nama produk `<span>`, bukan heading.
- Tidak ada `<a>` bersarang; hanya satu tautan per slide (`a.hero-showcase`); CTA adalah `<span>`.
- Semua data dinamis lewat `{{ }}`/partial existing; tidak ada `{!! !!}` baru.
- `@include('home._hero-art')` selalu dirender di dalam frame (fallback di belakang gambar, `grid-area: 1 / 1`).
- Slide non-first: `aria-hidden="true" inert` + `tabindex="-1"` pada tautan.
- `data-hero-slider` hanya saat `$isSlider`; atribut harus berurutan `data-hero-slider data-hero-interval="6000"` (tes lama menghitung `data-hero-slider ` dengan spasi).
- Tidak ada `aria-live` di hero.
- Jangan menambah `hero__eyebrow` atau `hero-tag`.

### 7.3 Kontrak CSS dan Motion (`public/css/home.css`)

Semua selector baru wajib berawalan `.home-page` atau `.reveal-ready .home-page`. Pertahankan aturan non-hero existing (`.retro-btn`, `.retro-link`, `.section`, `.section-head`, `.cat-strip*`, `.featured-grid`, `.retro-card*`, `.rubric*`, `.rack-card*`, `.closing-band`, `.reveal-ready`, breakpoint 360/479/519/639, stagger `--card-delay`, `translate: 0 12px`). Hapus aturan lama yang tidak terpakai: `.hero__eyebrow`, `.hero-tag*`, `.hero-slider__deck*`, `.hero-slider__index*`, `.hero-slider__tabs`, `.hero-slider__tab`, `.hero-slider__nav`, `home-showcase-in`, `home-stamp-in`, `home-tag-in`, `.hero-showcase` rotasi/bayangan, `.hero-showcase__kicker` stiker.

**Keyframe: tepat 2** (hanya `opacity`/`transform`, frame `from`/`to`, durasi `ms` ≤ 500):

| Nama | Isi wajib |
|---|---|
| `home-rise` | `from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); }` |
| `home-art-in` | `from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); }` |

**Kelas dan deklarasi kunci**:

| Selector | Deklarasi wajib |
|---|---|
| `.home-page .hero` | `background: var(--color-indigo-900);` (override gradient storefront) |
| `.home-page .hero__grid` | `gap: clamp(24px, 4vw, 48px); padding: clamp(20px, 4.5vw, 52px);` |
| `@media (min-width: 900px) .home-page .hero__grid` | `grid-template-columns: minmax(0, 1.05fr) minmax(0, 0.95fr); align-items: center;` |
| `.home-page .hero__copy` | `min-width: 0;` |
| `.home-page .hero__title` | `max-width: 15ch; font-size: clamp(34px, 9vw, 44px); line-height: 0.95; animation: home-rise 420ms var(--ease-out) 0ms both;` |
| `.home-page .hero__lead` | `max-width: 42ch; margin-top: 14px; color: var(--color-paper); font-size: clamp(15px, 1.6vw, 17px); line-height: 1.5; animation: home-rise 420ms var(--ease-out) 60ms both;` |
| `.home-page .hero__actions` | `margin-top: 20px; gap: 10px; animation: home-rise 420ms var(--ease-out) 120ms both;` |
| `.home-page .hero-price` | `display: grid; gap: 2px; justify-items: start; margin: 20px 0 0; padding-left: 12px; border-left: 3px solid var(--color-accent-yellow); color: var(--color-label-text); animation: home-rise 420ms var(--ease-out) 160ms both;` |
| `.home-page .hero-price__kicker` | `font: 700 12px/1.2 var(--font-slab); color: var(--color-paper);` |
| `.home-page .hero-price__amount` | `font: 800 clamp(24px, 3.4vw, 32px)/1 var(--font-display);` |
| `.home-page .hero-price__note` | `font: 500 12px/1.3 var(--font-ui); color: var(--color-mist);` |
| `.home-page .hero__art` | `display: grid; grid-template-columns: minmax(0, 1fr); justify-items: center; align-content: center; width: 100%; min-width: 0; min-height: 0; padding: 0; animation: home-art-in 420ms var(--ease-out) 100ms both;` |
| `.home-page .hero-slider` | `width: min(100%, 420px); min-width: 0;` |
| `.home-page .hero-slider__stage` | `position: relative; display: grid; isolation: isolate; touch-action: pan-y;` |
| `.home-page .hero-slider__slide` | `position: relative; z-index: 1; grid-area: 1 / 1; opacity: 0; visibility: hidden; pointer-events: none; transform: translateX(18px); transition: opacity 320ms var(--ease-out), transform 320ms var(--ease-out);` |
| `.home-page .hero-slider[data-hero-direction="prev"] .hero-slider__slide` | `transform: translateX(-18px);` |
| `.home-page .hero-slider__slide.is-active, .home-page .hero-slider__slide.is-entering` | `z-index: 2; opacity: 1; visibility: visible; pointer-events: auto; transform: translateX(0);` |
| `.home-page .hero-slider[data-hero-direction="next"] .hero-slider__slide.is-leaving` | `z-index: 1; opacity: 0; visibility: visible; pointer-events: none; transform: translateX(-18px);` |
| `.home-page .hero-slider[data-hero-direction="prev"] .hero-slider__slide.is-leaving` | `z-index: 1; opacity: 0; visibility: visible; pointer-events: none; transform: translateX(18px);` |
| `.home-page .hero-slider__controls` | `display: grid; gap: 8px; width: 100%; margin-top: 12px;` |
| `.home-page .hero-slider__controls[hidden]` | `display: none;` |
| `.home-page .hero-slider__segments` | `display: grid; grid-auto-flow: column; grid-auto-columns: 1fr; gap: 4px;` |
| `.home-page .hero-slider__segment` | `min-height: 44px; min-width: 0; padding: 0 4px; border: 0; border-bottom: 3px solid var(--color-mist); background: transparent; color: var(--color-label-text); font: 700 15px/1 var(--font-display); letter-spacing: 0.06em; cursor: pointer; transition: color var(--dur-fast) var(--ease-out), border-color var(--dur-fast) var(--ease-out);` |
| `.home-page .hero-slider__segment.is-active` | `border-bottom-color: var(--color-accent-yellow); color: var(--color-accent-yellow);` |
| `.home-page .hero-slider__transport` | `display: grid; grid-template-columns: 44px minmax(0, 1fr) 44px; gap: 6px;` |
| `.home-page .hero-slider__arrow, .home-page .hero-slider__toggle` | `min-height: 44px; border: 2px solid var(--color-label-text); background: transparent; color: var(--color-label-text); font-family: var(--font-display); cursor: pointer; transition: background-color var(--dur-fast) var(--ease-out), color var(--dur-fast) var(--ease-out);` |
| `.home-page .hero-slider__arrow` | `display: grid; place-items: center; width: 44px; padding: 0;` |
| `.home-page .hero-slider__toggle` | `padding: 0 10px; font-size: 13px; font-weight: 700; line-height: 1; letter-spacing: 0.04em;` |
| `.home-page .hero-showcase` | `display: grid; width: 100%; min-width: 0; border: 2px solid var(--color-ink); background: var(--color-paper-light); color: var(--color-ink); text-decoration: none;` (tanpa rotasi, tanpa bayangan) |
| `.home-page .hero-showcase--empty` | `place-items: center; aspect-ratio: 5 / 4; padding: 16px; background: var(--color-paper);` |
| `.home-page .hero-showcase__frame` | `position: relative; display: grid; place-items: center; aspect-ratio: 5 / 4; padding: 14px; overflow: hidden; background: var(--color-paper); border-bottom: 2px solid var(--color-ink);` |
| `.home-page .hero-showcase__frame .hero__tee` | `grid-area: 1 / 1; width: min(100%, 220px); transition: transform var(--dur-fast) var(--ease-out);` |
| `.home-page .hero-showcase__img` | `grid-area: 1 / 1; width: 100%; height: 100%; max-width: 100%; max-height: 100%; object-fit: contain; filter: var(--shadow-product-flat); transition: transform var(--dur-fast) var(--ease-out);` |
| `.home-page .hero-showcase__body` | `display: grid; gap: 8px; min-width: 0; padding: 14px 16px 16px;` |
| `.home-page .hero-showcase__meta` | `display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: 4px 12px;` |
| `.home-page .hero-showcase__kicker, .home-page .hero-showcase__cat` | `color: var(--color-ink-soft); font: 700 12px/1.2 var(--font-slab); letter-spacing: 0; text-transform: none;` |
| `.home-page .hero-showcase__name` | `display: -webkit-box; min-height: 2.1em; overflow: hidden; overflow-wrap: anywhere; font: 700 clamp(22px, 4.4vw, 34px)/1.05 var(--font-display); text-transform: none; -webkit-box-orient: vertical; -webkit-line-clamp: 2;` |
| `.home-page .hero-showcase__foot` | `display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px 14px;` |
| `.home-page .hero-showcase__price` | `margin: 0; font-size: clamp(26px, 5.4vw, 34px);` |
| `.home-page .hero-showcase__cta` | `display: inline-flex; align-items: center; color: var(--color-ink); font: 700 13px/1.1 var(--font-slab); text-decoration: underline; text-decoration-thickness: 2px; text-underline-offset: 4px; text-decoration-color: var(--color-accent-red);` |

Breakpoint dan interaksi:
- `@media (min-width: 640px)`: `.home-page .hero__title { font-size: clamp(44px, 7vw, 58px); }`.
- `@media (min-width: 900px)`: grid 2 kolom (lihat tabel), `.home-page .hero__art { justify-items: end; }`, `.home-page .hero-slider { width: min(100%, 440px); }`.
- `@media (min-width: 1024px)`: `.home-page .hero__title { font-size: clamp(48px, 4.8vw, 72px); }`.
- `@media (max-width: 479px)`: `.home-page .hero-slider { width: 100%; }`, `.home-page .hero-showcase__frame { padding: 10px; }`, `.home-page .hero-showcase__body { padding: 12px 12px 14px; }`, `.home-page .hero-showcase__name { font-size: clamp(22px, 7vw, 28px); }`, `.home-page .hero-showcase__price { font-size: 28px; }`; aturan kartu existing (retro-card desc/retailer/media) tetap.
- `@media (max-width: 359px)`: `.home-page .hero__title { font-size: 32px; }`, `.home-page .hero-showcase__name { font-size: 22px; }`, `.home-page .hero-showcase__price { font-size: 26px; }`; aturan kartu existing tetap.
- `@media (hover: hover)`: `.home-page .hero-showcase:hover .hero-showcase__img { transform: scale(1.02); }`; `.home-page .hero-showcase:hover .hero-showcase__frame .hero__tee { transform: scale(1.02); }`; `.home-page .hero-slider__segment:hover { color: var(--color-paper); border-bottom-color: var(--color-paper); }`; `.home-page .hero-slider__segment.is-active:hover { color: var(--color-accent-yellow); border-bottom-color: var(--color-accent-yellow); }`; `.home-page .hero-slider__arrow:hover, .home-page .hero-slider__toggle:hover { background: var(--color-label-text); color: var(--color-indigo-900); }`.
- Active: `.home-page .hero-slider__arrow:active, .home-page .hero-slider__toggle:active { transform: translateY(1px); }`. Jangan memberi `outline: none`; fokus memakai `:focus-visible` global.
- **Reduced motion** (blok terakhir, datar, tanpa aturan setelahnya): matikan animasi untuk `.home-page .hero__title`, `.hero__lead`, `.hero__actions`, `.hero-price`, `.hero__art` (`animation: none; opacity: 1; transform: none;`); matikan transisi/transform untuk `.home-page .hero-slider__slide`, `.hero-slider__slide.is-active`, `.hero-slider__slide.is-leaving`, `.hero-slider__slide.is-entering`, `.hero-slider[data-hero-direction] .hero-slider__slide...`, `.hero-showcase__img`, `.hero-showcase:hover .hero-showcase__img`, `.hero-showcase__frame .hero__tee`, `.hero-showcase:hover .hero-showcase__frame .hero__tee`, `.hero-slider__segment`, `.hero-slider__arrow`, `.hero-slider__toggle`; pertahankan aturan reduce non-hero existing (termasuk `transform: translate(-50%, -50%);` untuk tee kartu). Jangan set `opacity: 1` untuk semua `.hero-slider__slide` (slide non-aktif harus tetap tersembunyi).
- **Larangan keras CSS**: `!important`, `overflow-x`, `backdrop-filter`, `infinite`, `@import`, `url(`, `@font-face`, `@media print`, `transition: all`, `animation-iteration-count`; tanpa hex `#...`, `rgb(`/`rgba(`/`hsl(`/`hsla(`; semua durasi `ms` ≤ 500; total file < 20.000 byte (target ≤ 18.500 byte); tanpa nested `@media`; blok reduce harus paling akhir.

### 7.4 Kontrak JS (`public/js/home-hero.js`)

Tulis ulang dalam ES5 IIFE (`var`, `function`), target ≤ 8.500 byte (hard < 12.000), tanpa library.

| Bagian | Kontrak |
|---|---|
| Selector | `[data-hero-slider]`, `[data-hero-slide]`, `[data-hero-stage]`, `[data-hero-controls]`, `[data-hero-goto]`, `[data-hero-prev]`, `[data-hero-next]`, `[data-hero-toggle]`, `[data-hero-toggle-label]` |
| Konstanta | `SWAP_MS = 320` (harus sama dengan durasi transisi CSS 320ms); interval dari `data-hero-interval` (fallback 6000, minimum 1000) |
| Guard | Jika slide < 2 → return (tanpa error). Markup single/empty tidak punya `data-hero-slider`. |
| State | `activeIndex`, `userPaused`, `hovered`, `focused`, `inView`, `pageVisible`, `timer`, `swapTimer`, `suppressClick`, `pointer` |
| Autoplay | `canAutoplay() = !reduced && !userPaused && !hovered && !focused && inView && pageVisible`; `syncAutoplay()` memakai `setTimeout` (bukan `setInterval`), reset setiap navigasi |
| `goTo(index, direction)` | Normalisasi modulo; jika index sama → `syncAutoplay()`; set `data-hero-direction` (`prev`/`next`) di root; slide keluar: hapus `is-active`, tambah `is-leaving`, `aria-hidden="true"`, `inert`, `tabindex="-1"`; slide masuk: tambah `is-active` + `is-entering`, hapus `aria-hidden`/`inert`, hapus `tabindex`; update segmen (`is-active`, `aria-current="true"`); jika reduced → bersihkan kelas transien + atribut arah segera; selain itu `setTimeout(SWAP_MS)` membersihkan `is-leaving`/`is-entering` + arah; lalu `syncAutoplay()` |
| Reduced motion | `matchMedia("(prefers-reduced-motion: reduce)")`; autoplay off; toggle `hidden = true`; transisi instan; listener `change` (dukung `addEventListener`/`addListener`) |
| Hover | Hanya jika `matchMedia("(hover: hover)").matches`; `mouseenter`/`mouseleave` set `hovered` + `syncAutoplay()` |
| Fokus | `focusin`: cek `event.target.matches(":focus-visible")` dalam `try/catch`; `focused = keyboardFocus`; `focusout`: jika `relatedTarget` masih di dalam root → return, else `focused = false`; `syncAutoplay()` |
| Visibilitas | `visibilitychange` → `pageVisible = !document.hidden`; `IntersectionObserver` threshold 0.2 → `inView` |
| Toggle | Klik → `userPaused = !userPaused`; jika unpause → `focused = false`; label `Jeda`/`Putar`; `aria-label` `Jeda putar otomatis`/`Lanjutkan putar otomatis`; `syncAutoplay()` |
| Segmen/panah | Klik segmen → `goTo(index, index < activeIndex ? "prev" : "next")`; prev → `goTo(activeIndex - 1, "prev")`; next → `goTo(activeIndex + 1, "next")` |
| Swipe | `pointerdown/up/cancel` di stage; hanya `touch`/`pen`, `isPrimary !== false`; `setPointerCapture` dalam `try/catch`; ambang `Math.max(36, stage.clientWidth * 0.12)`; hanya jika `|dx| > |dy|`; `suppressClick` 80 ms mencegah navigasi; `goTo(±1)` |
| Init | Set state semua slide; update segmen; update toggle; `controls.hidden = false`; `syncAutoplay()` |
| Larangan | Tidak boleh memuat `setInterval`, `fetch(`, `XMLHttpRequest`, `innerHTML`, `eval(`, `console.log`; tanpa loop `requestAnimationFrame` |

### 7.5 Aksesibilitas
- Region slider: `role="group"`, `aria-roledescription="carousel"`, `aria-label="Produk terbaru"` (hanya saat > 1 produk).
- Slide: `role="group"`, `aria-roledescription="slide"`, `aria-label="N dari M: Nama"`; non-aktif `aria-hidden="true" inert`, tautan `tabindex="-1"`.
- Kontrol: `<button type="button">`, `aria-controls` ke `hero-slider-stage`/`hero-slide-N`, segmen aktif `aria-current="true"`, label segmen menyebut nomor + nama produk, toggle punya teks terlihat + `aria-label` yang sinkron.
- Target sentuh semua tombol ≥ 44 px; fokus keyboard terlihat (outline global 3 px oranye); jangan `outline: none`.
- Tanpa `aria-live`; autoplay tidak mengumumkan tiap slide.
- Reduced motion: autoplay mati, toggle disembunyikan, transisi/animasi mati, slide tetap bisa diganti manual.

### 7.6 Anggaran Performa
- `home.css` < 20.000 byte setelah komentar dihapus (target ≤ 18.500 byte); `home-hero.js` < 12.000 byte (target ≤ 8.500 byte).
- Tidak ada request baru (font/gambar/CSS/JS/package); tidak ada `@vite`/CDN.
- Hanya 1 gambar `loading="eager"` + `fetchpriority="high"` (slide pertama); slide lain `loading="lazy"`; semua `width="480" height="480" decoding="async"`; frame `aspect-ratio: 5 / 4` memesan ruang; fallback SVG selalu ada di belakang gambar.
- Animasi hanya `opacity`/`transform`; tanpa loop; tanpa scroll listener; `setTimeout` + observer saja.
- Tinggi plate stabil antar-slide: `.hero-showcase__name` `min-height: 2.1em` + clamp 2 baris; semua slide `grid-area: 1 / 1`.

### 7.7 Kontrak Tes

PHP 7.4: jangan pakai `str_contains`/`str_starts_with`; gunakan `strpos`, `assertStringContainsString`, `assertStringNotContainsString`, `assertSame`, `assertMatchesRegularExpression`. `RefreshDatabase` + `Cache::flush()` di `setUp()`.

**A. `tests/Feature/HomePageFrontendTest.php` (6 method, jumlah tetap)**
1. `test_home_page_loads_home_scoped_assets_after_storefront_css_and_other_pages_do_not` — tidak berubah.
2. `test_home_css_exists_and_follows_responsive_motion_contract` — ubah ekspektasi:
   - Keyframe tepat **2** nama terurut: `home-art-in`, `home-rise`; properti hanya `opacity`/`transform`; frame `from|to|0%|100%`; semua `ms` ≤ 500; ukuran < 20.000; larangan CSS dan larangan warna tetap.
   - String wajib: pertahankan string non-hero (`min-width: 360px`, `max-width: 359px/479px/519px/639px`, `min-width: 480px`, `grid-template-columns: 1fr;`, `grid-template-columns: repeat(2, minmax(0, 1fr));`, `aspect-ratio: auto;`, `flex-direction: column;`, `min-height: 44px;`, `overflow-wrap: anywhere;`, `position: sticky;`, `scroll-snap-type: x proximity;`, `text-decoration-thickness: 2px;`, `.home-page .section-head::after`, `--card-delay`, `translate: 0 12px;`, `@media (hover: hover)`, `@media (prefers-reduced-motion: reduce)`, `prefers-reduced-motion`); hapus string lama (`hero-showcase` versi rotasi/stiker, `home-showcase-in`, `home-stamp-in`, `hero-showcase__kicker` stiker, `transform: rotate(-1.5deg);`, `.hero-slider__deck`, `.hero-slider__tabs`, `.hero-slider__tab`, `.hero-slider__nav`); tambahkan string baru: `.home-page .hero-slider`, `hero-slider--single`, `.home-page .hero-slider__stage`, `.home-page .hero-slider__slide`, `.home-page .hero-slider__slide.is-active`, `.home-page .hero-slider__slide.is-leaving`, `.home-page .hero-slider__slide.is-entering`, `.home-page .hero-slider[data-hero-direction="next"] .hero-slider__slide.is-leaving`, `.home-page .hero-slider[data-hero-direction="prev"] .hero-slider__slide.is-leaving`, `.home-page .hero-slider__controls`, `hero-slider__controls[hidden]`, `.home-page .hero-slider__segments`, `.home-page .hero-slider__segment`, `.home-page .hero-slider__transport`, `.home-page .hero-slider__arrow`, `.home-page .hero-slider__toggle`, `touch-action: pan-y;`, `aspect-ratio: 5 / 4;`, `hero-showcase--empty`, `hero-showcase__frame`, `hero-showcase__img`, `hero-showcase__body`, `hero-showcase__meta`, `hero-showcase__name`, `hero-showcase__price`, `hero-showcase__cta`, `hero-price`, `animation: home-rise`, `animation: home-art-in`, `grid-area: 1 / 1;`.
   - Scope selector, blok reduce terakhir & datar, `animation: none;`, `transition: none;` tetap diuji. Selector animation-off wajib berisi `.home-page .hero__title`, `.hero__lead`, `.hero__actions`, `.hero-price`, `.hero__art`; transition-off wajib berisi `.home-page .hero-showcase__img`, `.home-page .hero-slider__slide`, `.home-page .hero-slider__slide.is-active`, `.home-page .hero-slider__segment`, `.home-page .hero-slider__arrow`, `.home-page .hero-slider__toggle`, `.reveal-ready .home-page [data-reveal] .retro-card`. Transform statis wajib di blok reduce: `transform: translate(-50%, -50%);` (untuk tee kartu). Hapus kewajiban `rotate(-1.5deg)`, `rotate(-2deg)`, `rotate(3deg)`.
3. `test_home_page_renders_existing_sections_copy_and_latest_eight_products` — hapus assert `Katalog cetak edisi web` (ganti `assertDontSee('Katalog cetak edisi web')` dan `assertDontSee('hero__eyebrow', false)`); pertahankan semua copy lain; ganti `class="hero-tag"` count 1 → `class="hero-price"` count 1; tambah `assertDontSee('class="hero-tag"', false)`; pertahankan 4 `data-hero-slide=`, 4 `class="hero-slider__slide`, 4 `data-hero-goto=`, 4 `<a class="hero-showcase"`, 1 `data-hero-slider `, `data-hero-controls`, `data-hero-prev`, `data-hero-next`, `data-hero-toggle`, 4 retro-card, 4 rack-card, ≥3 `data-reveal`, 8 produk.
4. `test_home_page_renders_empty_catalog_and_category_only_states` — ganti assert `class="hero-tag"` → `class="hero-price"`; pertahankan empty showcase, tanpa `<a class="hero-showcase"`, tanpa `data-hero-slider`/`data-hero-controls`/`Produk terbaru`/`Pilihan edisi ini`/`Masih di edisi ini`/`Mulai dari`.
5. `test_home_page_escapes_dynamic_content_and_renders_image_fallback` — pertahankan skenario; assert hero tetap memuat `Produk Polos`, `<a class="hero-showcase"`, `hero__tee`, 2 `data-hero-slide=`, `aria-label="1 dari 2: Produk Polos"`, alt ter-escape, 1 `<img` di hero, `<img` setelah label slide pertama; total `<img` halaman tetap 2.
6. `test_home_page_hero_tag_uses_lowest_active_price_and_links_categories` — ganti nama/assert class ke `hero-price`; pertahankan `Mulai dari`, `Rp 79.000`, `Harga di katalog`, `assertDontSee('Rp 1.000')`, tautan kategori; hero memuat `Jaket Hemat`, `Kaos Mahal`, `Lihat detail produk`, route detail, `aria-label="1 dari 2: Jaket Hemat"`, `aria-label="2 dari 2: Kaos Mahal"`, urutan.

**B. `tests/Feature/HomeHeroSeoTest.php` (4 method)**
1. `test_hero_shows_latest_active_product_with_primary_image_and_detail_link` — pertahankan; pastikan tetap memeriksa 2 slide, 1 eager, 1 `fetchpriority="high"`, 0 lazy, `hero__tee` sebelum `<img`, `Produk terbaru`, `Lihat detail produk`, `alt="Kaos Baru (Kaos)"`, dan `Kaos Nonaktif` tidak ada.
2. `test_hero_uses_svg_fallback_when_no_products_or_no_primary_image` — ganti assert `hero-tag` → `hero-price`; pertahankan empty state (tanpa `<a class="hero-showcase"`, tanpa `Produk terbaru`, tanpa `<img`, tanpa kontrol) dan single product (`hero-slider hero-slider--single`, tanpa `data-hero-slider`/kontrol, `hero__tee`, nama, harga, `Mulai dari`).
3. `test_home_renders_home_only_seo_meta_canonical_open_graph_and_json_ld` — tidak berubah.
4. `test_hero_and_json_ld_escape_untrusted_product_and_category_text` — tidak berubah (pastikan tetap lolos dengan markup baru).

**C. `tests/Feature/HomeHeroSliderTest.php` (4 method diperbarui + 2 baru = 6)**
1. `test_hero_slider_renders_four_latest_active_products_with_accessible_controls` — update ke markup baru: `class="hero-slider"`, `data-hero-slider`, `data-hero-interval="6000"`, `aria-roledescription="carousel"`, `aria-label="Produk terbaru"`; 4 slide, 4 `<a class="hero-showcase"`, 1 `hero-slider__slide is-active`, 4 `data-hero-goto=`, 1 `aria-current="true"`; urutan Produk 05..02; slide pertama eager/fetchpriority/src/route/label; slide kedua `aria-hidden="true" inert`, `tabindex="-1"`, lazy; 1 eager/1 high/3 lazy; kontrol `data-hero-controls hidden`; prev/next/toggle + label `Jeda`; label segmen `Tampilkan produk N dari 4: ...`; 1 `<h1>`; 6 `<a ` di hero (2 CTA + 4 slide); `class="hero-price"` ada.
2. `test_hero_slider_adapts_to_one_two_and_three_active_products` — pertahankan logika; pastikan single: `hero-slider hero-slider--single`, 1 slide, tanpa `data-hero-slider`/`data-hero-controls`/`data-hero-goto=`; 2/3 produk: `class="hero-slider"`, jumlah slide/segmen sesuai, urutan dan label `1 dari N: ...`.
3. `test_hero_slider_keeps_svg_fallback_and_escapes_all_slide_text` — pertahankan; `hero__tee` di kedua slide (fallback selalu dirender), slide aktif tanpa `<img`, slide kedua `<img` + `alt` ter-escape, `hero__tee` sebelum `<img`, `loading="lazy"`, 2 `class="hero__tee"`.
4. `test_home_loads_hero_slider_script_only_on_home_with_reduced_motion_safe_contract` — pertahankan: hanya home, setelah `retro.js`, bukan di `/products` & `/login`, file ada, < 12.000 byte; string wajib: `[data-hero-slider]`, `[data-hero-slide]`, `[data-hero-stage]`, `[data-hero-prev]`, `[data-hero-next]`, `[data-hero-goto]`, `[data-hero-toggle]`, `prefers-reduced-motion: reduce`, `visibilitychange`, `mouseenter`, `focusin`, `IntersectionObserver`, `setTimeout`, `clearTimeout`, `inert`, `aria-current`, `data-hero-direction`, `pointerdown`, `pointerup`; larangan: `setInterval`, `fetch(`, `XMLHttpRequest`, `innerHTML`, `eval(`, `console.log`.
5. `test_hero_price_note_lives_in_copy_column_and_eyebrow_is_removed` [BARU] — buat 1 kategori + 2 produk; GET `/`; isolasi hero; ambil potongan `.hero__copy` dan `.hero__art` via `strpos`/`substr`; `hero-price` + `Mulai dari` + `Rp ...` + `Harga di katalog` ada di `.hero__copy`, tidak ada di `.hero__art`; `hero-tag` dan `hero__eyebrow` tidak ada di hero; `Katalog cetak edisi web` tidak ada; tanpa produk: `hero-price` tidak ada.
6. `test_hero_slider_controls_meet_touch_target_and_no_js_fallback_contract` [BARU] — dengan 2 produk: kontrol punya atribut `hidden`, jumlah segmen = jumlah slide = 2, tombol punya `type="button"`, `aria-controls` mengarah ke `hero-slider-stage`/`hero-slide-N`; tanpa `aria-live` di hero; CSS `home.css` memuat `min-height: 44px;` dan `aspect-ratio: 5 / 4;`; single product tidak punya `data-hero-controls`; empty state tidak punya `data-hero-controls`.

Target total: **247 passed** (245 baseline + 2 method baru).

## 8. Daftar Task

### T1 — Preflight dan backup
- **Prasyarat**: tidak ada.
- **File**: tidak ada perubahan.
- **Langkah**:
  1. Baca `AGENTS.md`, `CHECKPOINT.md`, dokumen ini, `resources/views/home.blade.php`, `resources/views/home/_hero-slider.blade.php`, `resources/views/home/_hero-showcase.blade.php`, `resources/views/home/_hero-art.blade.php`, `public/css/home.css`, `public/js/home-hero.js`, `tests/Feature/HomePageFrontendTest.php`, `tests/Feature/HomeHeroSeoTest.php`, `tests/Feature/HomeHeroSliderTest.php`.
  2. Backup ke `C:\Users\Aji\AppData\Local\Temp\opencode\plan19-backup\`: `home.blade.php`, `_hero-slider.blade.php`, `_hero-showcase.blade.php`, `home.css`, `home-hero.js`, `HomePageFrontendTest.php`, `HomeHeroSeoTest.php`, `HomeHeroSliderTest.php` (jangan menimpa backup yang sudah ada; jangan `git reset`/`git stash`/`git checkout -- .`).
  3. Catat baseline tes dan ukuran file.
- **Kriteria selesai**: backup lengkap 8 file; baseline diketahui; tidak ada file proyek berubah.
- **Verifikasi**:
  - `php artisan test 2>&1 | Select-Object -Last 4` → `Tests: 245 passed`.
  - `(Get-Item public\css\home.css).Length` → `19750`; `(Get-Item public\js\home-hero.js).Length` → `9878`.
  - `git status --short` → perubahan PLAN-01–PLAN-18 tetap ada.
- **Risiko**: rendah.

### T2 — Markup hero baru
- **Prasyarat**: T1.
- **File**: `resources/views/home.blade.php`, `resources/views/home/_hero-slider.blade.php`, `resources/views/home/_hero-showcase.blade.php`.
- **Langkah**:
  1. Ganti blok hero di `home.blade.php` sesuai §7.2 (hapus eyebrow; `hero-price` di `.hero__copy`; include slider). Jangan ubah `@php` atas, `@push('meta')`, `@push('scripts')`, atau section lain.
  2. Tulis ulang `_hero-slider.blade.php` sesuai §7.2 (empty state, stage, loop, segmen, transport prev/toggle/next).
  3. Tulis ulang `_hero-showcase.blade.php` sesuai §7.2 (slide wrapper, `<a class="hero-showcase">`, frame + SVG + img, body/meta/name/foot/price/cta).
- **Edge case**: 0 produk → empty; 1 produk → single tanpa `data-hero-slider`; produk tanpa gambar → SVG fallback; kategori null → `Katalog`; nama XSS → Blade escape; jangan buat `<a>` bersarang; `data-hero-slider data-hero-interval="6000"` harus berurutan dengan spasi.
- **Kriteria selesai**: markup sesuai §7.2; `view:cache`/`view:clear` sukses; `CatalogTest` dan `FrontendAssetsTest` tetap hijau (tes hero diperbarui di T5–T6).
- **Verifikasi**:
  - `php artisan view:cache; php artisan view:clear` → sukses.
  - `php artisan test --filter=CatalogTest` → lulus semua.
  - `php artisan test --filter=FrontendAssetsTest` → `2 passed`.
  - `git diff --check` → exit 0.
- **Risiko**: sedang.

### T3 — CSS hero baru dan pembersihan CSS lama
- **Prasyarat**: T2.
- **File**: `public/css/home.css`.
- **Langkah**:
  1. Hapus blok hero/showcase/slider lama dan keyframe `home-showcase-in`, `home-stamp-in`, `home-tag-in` (termasuk aturan hover, breakpoint, reduced-motion yang hanya untuk elemen lama).
  2. Tambahkan blok hero baru sesuai §7.3; pertahankan seluruh aturan non-hero existing apa adanya.
  3. Pastikan tepat 2 keyframe (`home-rise`, `home-art-in`), blok `@media (prefers-reduced-motion: reduce)` terakhir dan datar, ukuran target ≤ 18.500 byte.
- **Edge case**: `.hero` storefront punya gradient + `.hero__art` animasi `cover-rise`; override dengan specificity `.home-page ...`. Jangan menyisakan `.hero-tag` atau `.hero-slider__deck` di CSS. Jangan menambah hex/rgb/hsl; jangan pakai `!important`/`overflow-x`/`infinite`; jangan mengubah aturan kartu/strip/rubrik/reveal yang diuji PLAN-15. Jangan set `opacity: 1` untuk semua slide di blok reduce.
- **Kriteria selesai**: semua kelas §7.3 ada; 2 keyframe; tanpa pelanggaran; ukuran < 20.000 byte; reduced motion terakhir.
- **Verifikasi**:
  - `(Select-String -Path public\css\home.css -Pattern '@keyframes' -AllMatches).Matches.Count` → `2`.
  - `Select-String -Path public\css\home.css -Pattern '!important|overflow-x|backdrop-filter|infinite|@import|url\(|@font-face|@media print|transition:\s*all|animation-iteration-count'` → tidak ada output.
  - `Select-String -Path public\css\home.css -Pattern '#[0-9a-fA-F]{3,8}|rgba?\(|hsla?\('` → tidak ada output.
  - `(Get-Item public\css\home.css).Length` → `< 20000`.
  - `git diff --check` → exit 0.
- **Risiko**: sedang-tinggi (ukuran file dan blok reduce).

### T4 — Tulis ulang `home-hero.js`
- **Prasyarat**: T2, T3.
- **File**: `public/js/home-hero.js`.
- **Langkah**: tulis ulang sesuai §7.4; `SWAP_MS = 320`; stage selector `[data-hero-stage]`; kontrol segmen + prev/toggle/next; pertahankan perilaku pause hover/fokus keyboard/visibility/IntersectionObserver/reduced-motion/swipe; init menampilkan kontrol (`controls.hidden = false`).
- **Edge case**: single/empty tidak punya `data-hero-slider` → tidak ada error; `:focus-visible` tidak didukung → fallback `true` dalam `try/catch`; `setPointerCapture` bisa throw → `try/catch`; jangan pakai `setInterval`/`fetch(`/`XMLHttpRequest`/`innerHTML`/`eval(`/`console.log`; ukuran < 12.000 byte.
- **Kriteria selesai**: sintaks valid; semua selector §7.4 ada; kontrol muncul setelah init; tidak ada error konsol.
- **Verifikasi**:
  - `node --check public\js\home-hero.js` → exit 0.
  - `(Get-Item public\js\home-hero.js).Length` → `< 12000` (target ≤ 8500).
  - `Select-String -Path public\js\home-hero.js -Pattern 'setInterval|fetch\(|XMLHttpRequest|innerHTML|eval\(|console\.log'` → tidak ada output.
- **Risiko**: sedang.

### T5 — Perbarui `HomePageFrontendTest` dan `HomeHeroSeoTest`
- **Prasyarat**: T2, T3.
- **File**: `tests/Feature/HomePageFrontendTest.php`, `tests/Feature/HomeHeroSeoTest.php`.
- **Langkah**: terapkan §7.7A dan §7.7B; jangan ubah jumlah method; jangan melemahkan larangan CSS/scope/reduced motion.
- **Edge case**: parser tes menghitung `@keyframes` via regex; durasi `ms` semua ≤ 500; blok reduce harus match regex akhir file; scope selector harus lolos untuk semua selector baru; `substr_count($html, '<img')` skenario escaping tetap 2.
- **Kriteria selesai**: kedua file lulus.
- **Verifikasi**:
  - `php artisan test --filter=HomePageFrontendTest` → `6 passed`.
  - `php artisan test --filter=HomeHeroSeoTest` → `4 passed`.
- **Risiko**: sedang.

### T6 — Perbarui dan tambah tes `HomeHeroSliderTest`
- **Prasyarat**: T2, T3, T4.
- **File**: `tests/Feature/HomeHeroSliderTest.php`.
- **Langkah**: terapkan §7.7C: perbarui 4 method + tambah 2 method baru; helper `heroSection()`/`slideMarkup()`/`slideOpenTag()` disesuaikan bila perlu.
- **Edge case**: PHP 7.4 (tanpa `str_contains`); hitungan `data-hero-slide=`, `<a `, `hero__tee`, `loading="eager"`, `fetchpriority="high"`, `loading="lazy"` harus sesuai markup baru; single product tidak punya atribut `data-hero-slider` sama sekali.
- **Kriteria selesai**: 6 method lulus.
- **Verifikasi**:
  - `php artisan test --filter=HomeHeroSliderTest` → `6 passed`.
- **Risiko**: sedang.

### T7 — Verifikasi penuh dan pemeriksaan statis
- **Prasyarat**: T2–T6.
- **File**: tidak ada perubahan (kecuali perbaikan bila verifikasi gagal).
- **Langkah**:
  1. Jalankan seluruh tes.
  2. Jalankan `view:cache`/`view:clear`, `node --check`, `git diff --check`.
  3. Jalankan pemeriksaan statis CSS/JS/ukuran.
  4. Pastikan hanya file dalam cakupan yang berubah (`git status --short`).
- **Kriteria selesai**: 247 passed; tidak ada pelanggaran statis; ukuran sesuai anggaran.
- **Verifikasi**:
  - `php artisan test 2>&1 | Select-Object -Last 4` → `Tests: 247 passed`.
  - `php artisan view:cache; php artisan view:clear` → sukses.
  - `node --check public\js\home-hero.js` → exit 0.
  - `git diff --check` → exit 0.
  - Pemeriksaan statis T3 dan T4 diulang → bersih.
- **Risiko**: rendah.

### T8 — QA browser, responsif, reduced motion, performa
- **Prasyarat**: T7.
- **File**: catat hasil di `CHECKPOINT.md` (hanya setelah implementasi; jangan commit).
- **Langkah**:
  1. Jalankan server lokal (`php artisan serve`) dan buka `/` di Chrome headless/manual.
  2. Uji viewport: 320, 360, 390, 480, 640, 768, 900, 1024, 1280, 1440 px: tidak ada scroll horizontal; plate dan kontrol sejajar; teks tidak terpotong/tumpang tindih; target sentuh ≥ 44 px.
  3. Uji interaksi: autoplay berpindah tiap 6 detik; segmen/panah/toggle bekerja; hover menjeda; fokus keyboard menjeda dan fokus terlihat; klik mouse tidak memutus autoplay permanen; swipe sentuh (emulasi) berpindah slide tanpa membuka tautan.
  4. Uji reduced motion (`prefers-reduced-motion: reduce`): tanpa autoplay, toggle tersembunyi, transisi instan, semua konten terlihat.
  5. Uji data: 0 produk (empty SVG), 1 produk (tanpa kontrol), 2–4 produk, produk tanpa gambar, gambar 404 (fallback SVG), nama panjang/XSS, kategori null.
  6. Cek performa: hanya 1 gambar eager + `fetchpriority="high"`, sisanya lazy; tidak ada layout shift saat slide berganti; LCP adalah gambar slide pertama; tidak ada error konsol/404 lokal.
  7. Catat hasil (viewport, issue, ukuran CSS/JS, jumlah tes) di `CHECKPOINT.md`.
- **Kriteria selesai**: 0 issue/error di semua viewport; reduced motion & interaksi lolos; performa sesuai §7.6; `CHECKPOINT.md` diperbarui.
- **Verifikasi**: catat tangkapan layar/log QA di `CHECKPOINT.md`; `php artisan test` tetap 247 passed.
- **Risiko**: rendah.

## 9. Checklist QA Ringkas (untuk T8)

| Area | Cek | Ekspektasi |
|---|---|---|
| Layout 320 px | Lebar dokumen | `scrollWidth <= clientWidth`; tombol tidak terpotong |
| Layout 900/1024/1440 px | Grid 2 kolom, plate rata kanan | Copy kiri, plate + kontrol sejajar lebar yang sama |
| Autoplay | Diam 6 dtk | Slide berpindah halus 320 ms; segmen aktif ikut pindah |
| Hover | Arahkan kursor ke slider | Autoplay berhenti sementara; lanjut setelah keluar |
| Keyboard | Tab ke dalam slider | Autoplay berhenti; fokus terlihat; toggle/segmen/panah bisa diaktifkan Enter/Space |
| Klik mouse | Klik segmen/panah | Tidak memicu pause permanen; `Jeda`/`Putar` sinkron |
| Swipe | Geser horizontal di stage | Pindah slide; tidak membuka tautan; scroll vertikal tetap normal |
| Reduced motion | Emulasi `prefers-reduced-motion: reduce` | Tanpa autoplay; toggle tersembunyi; transisi instan |
| Gambar | Slide tanpa gambar / gambar 404 | SVG `hero__tee` terlihat; tidak ada ikon gambar rusak |
| Data | 0 / 1 / 2–4 produk | Empty SVG / single tanpa kontrol / slider + kontrol |
| Aksesibilitas | `aria-hidden`, `inert`, `tabindex` slide non-aktif | Slide non-aktif tidak bisa difokus/dibaca; slide aktif bisa |
| Performa | Jaringan & CLS | 1 eager + high; lainnya lazy; tinggi plate stabil; tanpa error konsol |

## 10. Larangan dan Catatan Kerja

- **Jangan sentuh**: `base.css`, `storefront.css`, `retro.js`, `layouts/shop.blade.php`, `HomeController`, route, model, migration, seeder, factory, view/asset halaman lain, partial `_hero-art`, `_price`, `_retro-card`, `_rack-card`.
- **Jangan tambah** package, CDN, `@vite`, font, gambar, file CSS/JS baru, atau build tool.
- **Jangan** memakai `!important`, `overflow-x`, `backdrop-filter`, `infinite`, `@import`, `url(`, `@font-face`, `@media print`, `transition: all`, `animation-iteration-count`, atau hex/rgb/hsl di `home.css`.
- **Jangan** menambah `{!! !!}` baru; hanya `$schemaJson` existing di `@push('meta')`.
- **Jangan** `git reset`, `git stash`, `git checkout -- .`, atau commit; working tree sudah kotor dari PLAN-01–PLAN-18. Backup dulu (T1).
- **Jangan** mengubah `plans/PLAN-01..PLAN-18`; dokumen ini berdiri sendiri.
- Setelah implementasi, perbarui `CHECKPOINT.md` (posisi terakhir, tes, review/QA, langkah berikutnya) tanpa commit.

## 11. Risiko dan Hal yang Belum Diputuskan

- **Ukuran `home.css`** (sekarang 19.750 byte) nyaris penuh; T3 wajib menghapus blok lama agar di bawah 20.000 byte (target ≤ 18.500). Jika melebihi, ringkas deklarasi berulang, jangan menghapus aturan non-hero yang diuji PLAN-15.
- **Specificity storefront**: `.hero` (gradient), `.hero__art` (`cover-rise`), `.hero__title/lead/actions` (`cover-rise`), `.hero__grid` (media ≥ 900) harus di-override oleh selector `.home-page ...`; verifikasi di browser bahwa tidak ada animasi ganda.
- **`products/_price.blade.php` merender `<p>`**: jangan menaruhnya di dalam `<span>`; gunakan `<div>` untuk `.hero-showcase__foot` (sudah di kontrak).
- **Tinggi plate antar-slide**: nama produk 1 vs 2 baris; `min-height: 2.1em` + clamp 2 baris + semua slide `grid-area: 1 / 1` mencegah lompatan tinggi; cek di QA dengan nama panjang.
- **Tidak diuji otomatis**: urutan event JS di browser (autoplay/hover/fokus/swipe) dan CLS aktual; wajib QA T8. Tes PHP hanya mengunci markup/CSS/string JS.
- **Keputusan opsional (tidak wajib)**: menambah tes browser headless permanen; menambah `aria-live="polite"` (jangan, karena autoplay); mengganti label `Produk terbaru`; menambah animasi progress fill (jangan, menambah kompleksitas). Semua di luar scope kecuali disetujui terpisah.

## 12. Log Rencana

| Tanggal | ID | Perubahan | File utama | Keputusan & alasan |
|---|---|---|---|---|
| 2026-12-31 | PLAN-19 (rencana) | Dokumen rencana redesign hero "Etalase Sampul": sampul indigo rata, satu plate kertas 5:4, transisi crossfade + geser 320 ms, kontrol segmen 01–04 + prev/toggle/next, 2 keyframe, hapus eyebrow & `hero-tag`, target 247 passed | `plans/PLAN-19-HOME-HERO-REDESIGN.md` | Baseline 245 passed terverifikasi; backend/SEO/storefront.css/base.css/retro.js tidak diubah; `home.css` & `home-hero.js` dirampingkan; QA browser wajib di T8 |




