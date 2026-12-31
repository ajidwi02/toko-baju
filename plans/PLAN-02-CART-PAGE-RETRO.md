# PLAN-02 — Redesign Halaman Keranjang (Retro Merch Store)

> Dokumen eksekusi untuk junior programmer / model AI kecil.
> Kerjakan task berurutan. Jangan improvisasi di luar dokumen.
> Jangan mengubah kode saat membaca rencana ini; task di bawah adalah pekerjaan implementasi terpisah.

## 1. Tujuan dan Hasil Akhir

Halaman `GET /cart` menjadi halaman **"Nota belanja"** retro dua kolom: daftar item bergaya struk di kiri dan ringkasan pesanan sticky di kanan, konsisten dengan beranda, katalog, dan detail produk. Tampilan rapi dari 320 px sampai 1440 px, fokus keyboard terlihat, animasi masuk halus yang menghormati `prefers-reduced-motion`, dan render cepat tanpa library atau build tool baru. Perilaku backend keranjang (route, form POST/PATCH/DELETE, validasi, harga dari database, pesan error/sukses) tidak berubah. Satu-satunya perubahan backend adalah eager loading `primaryImage` untuk thumbnail agar tidak terjadi N+1.

## 2. Cakupan dan Non-Cakupan

**Termasuk**
- Tampilan dan struktur `resources/views/cart/index.blade.php` (tabel Tailwind lama diganti markup retro).
- CSS statis khusus keranjang `public/css/cart.css` [BARU].
- JS statis progressive enhancement `public/js/cart.js` [BARU] untuk tombol tambah/kurang jumlah dengan auto-submit.
- Satu baris `@stack('styles')` di `resources/views/layouts/shop.blade.php` agar CSS keranjang dapat dimuat hanya di halaman keranjang.
- Eager loading `variant.product.primaryImage` di `app/Services/CartService.php`.
- Tes fitur baru `tests/Feature/CartPageFrontendTest.php` [BARU].
- Motion masuk, micro-interaction tombol/stepper, state kosong, state produk tidak tersedia, dan state stok kurang/habis.

**TIDAK termasuk**
- Halaman login, register, forgot/reset password, katalog, beranda, detail produk, checkout, pesanan, alamat, admin.
- Perubahan pada `routes/web.php`, `CartController`, `UpdateCartItemRequest`, `StoreCartItemRequest`, `CheckoutController`, `CheckoutService`, model, migration, seeder.
- Mengubah `public/css/base.css`, `public/css/storefront.css`, `public/js/retro.js`, `public/js/product-detail.js`, `public/js/auth.js`, `public/css/auth.css`.
- Mengubah `resources/views/partials/flash.blade.php`, `resources/views/partials/errors.blade.php`, `resources/views/layouts/_shop-links.blade.php`.
- Pemasangan package baru, Vite, Tailwind build, Alpine, atau perubahan `package.json`/`composer.json`.
- AJAX/fetch JSON, endpoint baru, atau perubahan respons server.
- Redesign halaman checkout/pesanan (usulan terpisah di bagian 9).

## 3. Kondisi Kode Saat Ini

- `routes/web.php` baris 30–33: empat route keranjang dalam middleware `auth`: `GET /cart` (`cart.index`), `POST /cart/items` (`cart.store`), `PATCH /cart/items/{item}` (`cart.update`), `DELETE /cart/items/{item}` (`cart.destroy`). Checkout: `GET /checkout` (`checkout.index`).
- `app/Http/Controllers/CartController.php`: `index()` memanggil `CartService::itemsFor($user->id)` dan `total($items)`, lalu `return view('cart.index', compact('items', 'total'))`. `store`, `update`, `destroy` tidak diubah. Error stok dari service di-redirect dengan flash `error`/`success`; layout sudah menampilkan `partials.flash` dan `partials.errors`.
- `app/Services/CartService.php`: `itemsFor()` saat ini memakai `with(['variant.product'])->orderBy('id')->get()`. `total()` menjumlahkan `product->price * quantity` dan melewati item yang `variant`/`product`-nya null. `add()`/`updateQuantity()` memvalidasi stok dan melempar `OutOfStockException`.
- `app/Models/CartItem.php`: relasi alias `variant()` → `ProductVariant` dengan FK `product_variant_id`; `ProductVariant` punya `stock` (int) dan `is_active` (bool); `Product` memakai `SoftDeletes`, punya `primaryImage()` (`hasOne(ProductImage::class)->where('is_primary', true)->orderBy('sort_order')`) dan relasi `images()`. `Model::preventLazyLoading` aktif di non-production, jadi semua relasi yang diakses view wajib di-eager-load.
- `resources/views/cart/index.blade.php`: masih memakai tabel Tailwind (`min-w-full`, `rounded-lg bg-white`, `text-gray-*`). Pipeline Tailwind tidak aktif dan `layouts.shop` hanya memuat `base.css` + `storefront.css`, sehingga halaman tampil tanpa desain. View sudah memakai guard `$product === null`, form `cart.update` (PATCH + input number `quantity` min 1 max stok) dan `cart.destroy` (DELETE + `onsubmit="return confirm('Hapus item ini dari keranjang?');"`), serta menampilkan `Keranjang masih kosong.` saat kosong.
- `resources/views/layouts/shop.blade.php`: memuat Google Fonts (Barlow Condensed + Roboto Slab), `css/base.css`, `css/storefront.css`; `<main>` menyertakan `partials.flash` + `partials.errors`; di akhir body ada `js/retro.js` dan `@stack('scripts')` (baris ini berasal dari pekerjaan detail produk yang belum di-commit). Belum ada `@stack('styles')`.
- `public/css/base.css`: token warna `--color-*`, font `--font-display`/`--font-body`/`--font-slab`/`--font-ui`, spasi `--space-*`, motion `--ease-out`/`--dur-fast`/`--dur-mid`, `.visually-hidden`, `.skip-link`, `.grain`, `.notice`, `.shop-wrap`, `.price*`, focus global `:focus-visible` outline oranye 3 px. Jangan ubah file ini.
- `public/css/storefront.css`: sudah memuat `.qty`, `.qty__step`, `.qty__input`, `.retro-btn`, `.retro-btn--solid`, `.product-slip*`, dan keyframe motion. Halaman keranjang sudah memuat file ini lewat `layouts.shop`, jadi class `.qty*` boleh dipakai ulang; jangan edit `storefront.css`.
- `resources/views/products/_price.blade.php`: partial harga resmi; parameter `$price` (int Rupiah) dan `$class`; menghasilkan elemen `.price` dengan `aria-label="Rp N"` (literal `Rp ...` tetap ada di HTML, memenuhi assertion tes lama) dan pecahan visual `aria-hidden`.
- `resources/views/products/_tee.blade.php`: partial SVG kaos; parameter `$tone` (`red|green|indigo|orange|yellow|silver`) dan `$class`. Dipakai untuk fallback thumbnail/ilustrasi kosong.
- `resources/views/products/show.blade.php` + `public/js/product-detail.js`: pola retro "Nota pesanan", stepper `.qty` dengan `data-qty`, `data-qty-input`, `data-qty-step`, IIFE ES5, `prefers-reduced-motion`, animasi `is-bumped`/`is-printing`. Ikuti pola ini.
- `tests/Feature/CartTest.php` (17 tes, terverifikasi lulus): mengunci teks `Kemeja Uji`, `M / Hitam`, `Rp 200.000`/`Rp 125.000`/`Rp 250.000`, `Keranjang masih kosong.`, dan jumlah query `product_variants`/`products` = 1. Tes ini tidak boleh diubah dan tidak boleh ada assertion yang pecah.
- `tests/Feature/ProductDetailFrontendTest.php`: contoh pola tes frontend (`RefreshDatabase`, assert class/asset/atribut/data-*).
- Working tree saat ini kotor karena pekerjaan detail produk + login yang belum di-commit (`storefront.css`, `login.blade.php`, `shop.blade.php`, `products/show.blade.php`, `AGENTS.md`, `CHECKPOINT.md`, `plans/PLAN-01-*`, `plans/RENCANA-FRONTEND-DETAIL-PRODUK.md`, serta file baru detail/login). **Jangan** me-reset, menghapus, atau mengubah file tersebut. `shop.blade.php` hanya boleh ditambah satu baris `@stack('styles')`.
- PHP 7.4: dilarang `match`, `?->`, native enum, named arguments, `str_contains`. JS ES5 IIFE tanpa library.

## 4. Keputusan Teknis dan Alasan

| Keputusan | Alasan |
|---|---|
| Halaman target `/cart` | Konteks masalah adalah menu KERANJANG; halaman login sudah dikerjakan di PLAN-01. |
| CSS statis baru `public/css/cart.css` dimuat via `@stack('styles')` | Tidak mengubah `storefront.css`/`base.css` yang dipakai halaman lain dan sedang ada perubahan belum di-commit; hanya halaman keranjang memuat CSS ini. |
| JS statis baru `public/js/cart.js` ES5 via `@stack('scripts')` | `@stack('scripts')` sudah ada di layout; tanpa build tool/package; progressive enhancement, form tetap jalan tanpa JS. |
| Konsep "Nota belanja" 2 kolom | Konsisten dengan "Nota pesanan" di detail produk; daftar item seperti struk di kiri, ringkasan sticky di kanan; di mobile menumpuk vertikal. |
| Reuse `layouts.shop`, `products._price`, `products._tee`, class `.qty` | Menjaga navbar badge, flash/errors, harga, dan fallback tetap konsisten; tidak duplikasi partial/CSS yang sudah ada. |
| Eager load `variant.product.primaryImage` | Thumbnail tanpa N+1 (total satu query `product_images` untuk semua item); memenuhi aturan eager loading model. |
| Thumbnail `loading="lazy"` + `decoding="async"` + `width`/`height` + `onerror` fallback `_tee` | Hemat render, cegah CLS, file gambar yang hilang tidak menampilkan ikon rusak. |
| Tombol `+`/`-` auto-submit PATCH (debounce 300 ms) + tombol `Ubah` tetap ada | Mempercepat edit jumlah; tanpa AJAX/endpoint baru; input + `Ubah` tetap berfungsi tanpa JS. |
| Prefix class `cart-` untuk semua selector baru | Mencegah tabrakan dengan CSS storefront/admin/auth yang sudah ada. |
| Warna hanya token `base.css` + alpha tinta | Konsisten dengan design spec; tidak menambah warna baru. |
| Tombol utama keranjang gelap solid (`--color-label-dark` + teks krem) | Mengikuti design spec bagian 11 untuk keranjang/checkout; hierarki berbeda dari tombol oranye detail produk. |
| Motion CSS-only `transform`/`opacity`, tanpa loop | Ringan untuk render; menjaga performa; `prefers-reduced-motion` mematikan animasi/transform. |
| Tidak menyentuh backend kecuali `CartService::itemsFor` | Semua kontrak route/validasi/harga/error sudah benar dan diuji. |

**Konsep visual:** "Struk belanja toko". Kepala halaman memakai kicker slab `Nota belanja` + judul condensed raksasa `KERANJANG BELANJA`. Panel kiri berbingkai tinta 2 px: bar gelap `Daftar belanja` + jumlah item, lalu baris-baris item terpisah garis putus-putus seperti struk. Setiap baris punya pelat thumbnail bergradasi indigo→krem (atau kaos SVG fallback), info produk, harga, stepper jumlah, dan tombol hapus. Panel kanan adalah nota krem dengan bar gelap `Ringkasan nota`, baris jumlah item + subtotal, dan **tiket kuning besar berisi total belanja** (fokus visual utama), diikuti tombol gelap solid `Lanjut ke Checkout`. State kosong memakai "tiket kosong" dua panel: poster kaos kuning di kiri dan pesan + CTA di kanan. Copy UI bahasa Indonesia, kalimat aktif, tanpa filler.

**Copy final (jangan diganti tanpa alasan):**

| Elemen | Teks |
|---|---|
| `<title>` | `Keranjang — Toko Baju Online` |
| Breadcrumb | `Beranda` / `Katalog` / `Keranjang` (halaman aktif `aria-current="page"`) |
| Kicker halaman | `Nota belanja` |
| H1 | `Keranjang belanja` |
| Subjudul | `Periksa jumlah dan varian sebelum lanjut ke checkout.` |
| Judul daftar | `Daftar belanja` |
| Jumlah item daftar | `{{ $itemCount }} item` |
| Label harga satuan | `Harga satuan` |
| Label subtotal baris | `Subtotal` |
| Varian | `{{ size }} / {{ color }}` (harus satu substring utuh, lalu SKU di elemen terpisah) |
| Stok | `Stok: {{ stock }}` |
| Peringatan stok | `Stok kurang` (bila `quantity > stock`) / `Stok habis` (bila `stock === 0`) |
| Produk tidak tersedia | `Produk tidak tersedia` |
| `aria-label` tombol kurang | `Kurangi jumlah` |
| `aria-label` tombol tambah | `Tambah jumlah` |
| `aria-label` input jumlah | `Jumlah {{ nama produk }}` (atau `Jumlah item` bila produk null) |
| Tombol simpan jumlah | `Ubah` |
| Tombol hapus | `Hapus` |
| Konfirmasi hapus (tetap) | `Hapus item ini dari keranjang?` |
| Kicker ringkasan | `Ringkasan nota` |
| Brand ringkasan | `Toko Baju` |
| Baris ringkasan | `Jumlah item`, `Subtotal` |
| Label tiket total | `Total belanja` |
| Hint ongkir | `Ongkir flat dihitung di halaman checkout.` |
| CTA utama | `Lanjut ke Checkout` |
| Tautan sekunder | `Tambah item lain` |
| Kicker kosong | `Struk masih kosong` |
| H2 kosong | `Keranjang masih kosong.` (wajib persis, dikunci `CartTest`) |
| Copy kosong | `Pilih kaos atau item lain dari katalog, lalu tambahkan ke keranjang.` |
| CTA kosong | `Lihat Katalog` (wajib dipertahankan) |

**Spesifikasi layout (nilai wajib):**

| Area / selector | Aturan |
|---|---|
| `.cart-crumbs` | Flex wrap gap 8px; font `500 13px/1.4 var(--font-ui)`; warna `--color-ink-soft`; margin-bottom `clamp(16px, 2.4vw, 24px)`; link hover underline `--color-accent-red`; item aktif `--color-ink`. |
| `.cart-head` | Margin-bottom `clamp(20px, 3vw, 32px)`; max-width 760px. Kicker `700 10px/1 var(--font-slab)`, uppercase, tracking `.18em`, `--color-ink-soft`. Title `800 clamp(40px, 6.2vw, 74px)/0.9 var(--font-display)`, uppercase, `overflow-wrap: anywhere`. Copy `500 16px/1.45 var(--font-body)`, `--color-ink-soft`, max-width `56ch`. |
| `.cart-layout` | Base: grid 1 kolom, gap 20px. `@media (min-width: 1000px)`: `grid-template-columns: minmax(0, 1.5fr) minmax(280px, 0.82fr)`; gap 24px; `align-items: start`. Semua anak `min-width: 0`. |
| `.cart-list-wrap` | Border `2px solid var(--color-ink)`; background `--color-paper-light`; `min-width: 0`. |
| `.cart-list-head` | Flex, justify-content space-between, align-items center, gap 12px; padding `10px 16px`; background `--color-label-dark`; color `--color-label-text`. `h2` `700 13px/1 var(--font-display)` uppercase tracking `.14em`. Count `700 10px/1 var(--font-slab)` uppercase tracking `.14em`, color `--color-accent-yellow`. |
| `.cart-list` | List-style none; margin 0; padding 0. |
| `.cart-item` | Padding `clamp(14px, 2.2vw, 20px)`; background `--color-paper-light`; border-bottom `2px dashed rgba(27, 27, 27, 0.35)`; `:last-child` border-bottom 0. Base (< 720px): grid 2 kolom `72px minmax(0, 1fr)`, areas `"thumb info" "money money" "actions actions"`, gap `10px 12px`, align-items start. `@media (min-width: 720px)`: `grid-template-columns: 96px minmax(0, 1fr) auto`; areas `"thumb info info" "thumb money actions"`; gap `6px 16px`; align-items start. Hover (hover-capable): background `rgba(237, 230, 210, 0.55)`; tanpa transform pada baris. `.cart-item--unavailable`: background `--color-paper`, color `--color-ink-soft`. |
| `.cart-thumb` | Grid-area thumb; `position: relative`; width/height 72px (base) dan 96px (≥720px); border `2px solid var(--color-ink)`; background `var(--gradient-card)`; overflow hidden; display grid; place-items center; flex none. `.cart-thumb__tee`: width 72%, height auto, `pointer-events: none`. `.cart-thumb__img`: `position: absolute; inset: 0; width: 100%; height: 100%; padding: 6px; object-fit: contain; filter: drop-shadow(0 8px 10px rgba(0, 0, 0, 0.25))`. |
| `.cart-item__info` | Grid-area info; `min-width: 0`; display flex column gap 4px. `.cart-item__name`: `800 clamp(20px, 2.4vw, 28px)/0.95 var(--font-display)`, uppercase, tracking `.01em`, `overflow-wrap: anywhere`; hover `--color-accent-red`. `.cart-item__variant`: `500 13px/1.4 var(--font-ui)`, `--color-ink-soft`. `.cart-item__sku`: display inline-block, margin-left 6px, `600 11px/1.3 var(--font-display)`, uppercase tracking `.08em`, padding `2px 6px`, border `1px solid rgba(27, 27, 27, 0.35)`. `.cart-item__stock`: `500 12.5px/1.4 var(--font-ui)`, `--color-ink-soft`; `.is-warning`/`.is-empty` color `--color-accent-red` dan tampilkan teks peringatan (bukan warna saja). `.cart-item__unavailable`: `700 14px/1.3 var(--font-display)` uppercase, color `--color-accent-red`. |
| `.cart-item__money` | Grid-area money; display flex; gap 16px; justify-content space-between (base) / justify-content flex-end (≥720px); align-items flex-end; text-align right. Label kecil: `700 9.5px/1 var(--font-slab)` uppercase tracking `.14em`, `--color-ink-soft`. `.cart-item__unit .price`: font-size 18px; `.cart-item__subtotal .price`: font-size `clamp(26px, 3vw, 34px)`. Di base kedua blok harga berjajar kiri–kanan; di ≥720px tetap rapat di kanan. |
| `.cart-item__actions` | Grid-area actions; display flex; flex-wrap wrap; align-items center; gap 8px; justify-content flex-start (base) / justify-content flex-end (≥720px). |
| `.cart-qty-form` | Display flex; flex-wrap wrap; align-items center; gap 6px 8px. `.cart-qty` memakai `.qty` dari storefront; override aman hanya di dalam `.cart-qty`: `min-height: 44px`; `grid-template-columns: repeat(3, 44px)` (input 44px agar ringkas di mobile; tetap ≥44px area sentuh). `.cart-qty .qty__input` font-size 18px. `.cart-qty:not(.is-enhanced) .qty__step`: `display: none` (tombol +/- hanya tampil bila JS aktif; input + `Ubah` tetap jalan tanpa JS). `.cart-qty.is-enhanced .qty__step`: `display: inline-flex`. `.cart-qty.is-bumped .qty__input`: animasi `cart-qty-bump`. |
| `.cart-qty__submit` | Tombol fallback `Ubah`: `min-height: 44px`, padding `0 12px`, border `2px solid var(--color-ink)`, background `--color-paper`, font `700 12px/1 var(--font-display)`, uppercase, tracking `.1em`; hover background `--color-accent-yellow`; active translate(1px, 1px). |
| `.cart-remove` | `min-height: 44px`, padding `0 14px`, border `2px solid var(--color-ink)`, background transparent, color `--color-accent-red`, font `700 12px/1 var(--font-display)`, uppercase, tracking `.1em`; hover background `--color-accent-red`, color `--color-label-text`, translate(-1px, -1px), box-shadow `3px 3px 0 var(--color-ink)`; active translate(1px, 1px), box-shadow `1px 1px 0 var(--color-ink)`. |
| `.cart-note` | Elemen `aside`; `min-width: 0`; border `2px solid var(--color-ink)`; background `--color-paper-light`; box-shadow `6px 6px 0 var(--color-ink)`. `@media (min-width: 1000px)`: `position: sticky; top: 20px`. |
| `.cart-note__head` | Flex, justify-content space-between, align-items center, gap 12px; padding `10px 16px`; background `--color-label-dark`; color `--color-label-text`; transform-origin left center. Kicker `700 10px/1 var(--font-slab)` uppercase tracking `.18em`, `--color-accent-yellow`; brand `700 11px/1 var(--font-display)` uppercase tracking `.16em`. |
| `.cart-note__body` | Padding `clamp(20px, 3vw, 28px)`; display flex column; gap 16px. |
| `.cart-totals` | `dl` margin 0; `display:grid; gap:10px`. `.cart-totals__row`: flex justify-between gap 12px; font `500 14px/1.4 var(--font-ui)`; warna `--color-ink-soft`; `dd` color `--color-ink`, font-weight 700. `.cart-totals__rule`: dashed line `border-top: 2px dashed rgba(27, 27, 27, 0.35)`; height 0. |
| `.cart-note__ticket` | Padding `14px 16px 16px`; border `2px solid var(--color-ink)`; background `--color-accent-yellow`; box-shadow `5px 5px 0 var(--color-ink)`; transform-origin center; label `700 10px/1 var(--font-slab)` uppercase tracking `.16em`; `.cart-note__price`: font-size `clamp(32px, 4.4vw, 50px)`; margin-top 8px; color `--color-ink`. |
| `.cart-note__hint` | `400 12.5px/1.45 var(--font-ui)`, `--color-ink-soft`. |
| `.cart-cta` | Dipakai tombol `Lanjut ke Checkout` dan `Lihat Katalog`. `display:flex; align-items:center; justify-content:center; width:100%; min-height:52px; padding:14px 20px; border:2px solid var(--color-ink); background:var(--color-label-dark); color:var(--color-label-text); font:700 16px/1 var(--font-display); text-transform:uppercase; letter-spacing:.1em; text-align:center; box-shadow:4px 4px 0 var(--color-ink); transition: transform 180ms var(--ease-out), box-shadow 180ms var(--ease-out), background 180ms`. Hover: `background: #1B1B1B` setara `--color-ink`; translate(-1px, -1px); shadow `6px 6px 0 var(--color-ink)`. Active: translate(1px, 1px); shadow `2px 2px 0 var(--color-ink)`. |
| `.cart-note__continue` | `display:block; text-align:center; font:600 13px/1.4 var(--font-ui); color:var(--color-ink-soft); text-decoration:underline; text-underline-offset:3px`; hover color `--color-ink`. |
| `.cart-empty` | Border `2px solid var(--color-ink)`; background `--color-paper-light`; box-shadow `8px 8px 0 var(--color-ink)`; display grid; grid-template-columns 1fr; `@media (min-width: 820px)`: `grid-template-columns: minmax(0, 0.8fr) minmax(0, 1.2fr)`. `.cart-empty__art`: `background: var(--gradient-card)`; `position: relative`; overflow hidden; display grid; place-items center; padding `clamp(24px, 4vw, 40px)`; border-bottom `2px solid var(--color-ink)`; di ≥820px border-bottom 0 + border-right `2px solid var(--color-ink)`. `.cart-empty__tee`: width `min(58%, 200px)`, transform `rotate(-5deg)`, filter `drop-shadow(0 12px 16px rgba(0, 0, 0, 0.28))`. `.cart-empty__body`: padding `clamp(24px, 4vw, 44px)`; display flex column; gap 12px; align-items flex-start. Kicker `700 10px/1 var(--font-slab)` uppercase tracking `.18em`, `--color-ink-soft`. `h2` `800 clamp(30px, 4.4vw, 48px)/0.95 var(--font-display)`, uppercase. Copy `500 15px/1.45 var(--font-body)`, `--color-ink-soft`, max-width 44ch. `.cart-empty__art` isi dibungkus `position:relative; z-index:2`; jangan pasang `.grain` bila tidak perlu. `.cart-empty .cart-cta`: width auto, min-width 200px. |
| Fokus & sentuh | Ikut `:focus-visible` global `base.css` (outline oranye 3 px, offset 3 px); jangan hapus outline. Semua tombol/input target sentuh minimal 44×44 px. Jangan pakai `overflow-x: hidden` untuk menutupi bug. |

**Motion (wajib, total ≤ ±0.7 detik, tanpa loop):**

| Elemen | Animasi | Durasi/delay |
|---|---|---|
| `.cart-head` | naik 8 px + fade (`cart-rise`) | 300 ms / 0 |
| `.cart-list-head` | `scaleX(0)` → 1, origin kiri (`cart-bar-in`) | 300 ms / 80 ms |
| `.cart-item` | naik 10 px + fade (`cart-rise`) | 300 ms / `calc(120ms + var(--cart-index, 0) * 45ms)` |
| `.cart-note` | naik 10 px + fade (`cart-rise`) | 320 ms / 160 ms |
| `.cart-note__head` | `scaleX(0)` → 1, origin kiri (`cart-bar-in`) | 320 ms / 200 ms |
| `.cart-note__ticket` | naik 8 px + rotate(-2° → 0) + fade (`cart-tag-in`) | 360 ms / 240 ms |
| `.cart-empty` | naik 10 px + fade (`cart-rise`) | 320 ms / 0 |
| `.cart-qty.is-bumped .qty__input` | scale 1 → 1.06 → 1 (`cart-qty-bump`, dipicu JS) | 160 ms / 0 |
| Tombol `.cart-cta`, `.cart-remove`, `.cart-qty__submit` | hover/active transform + bayangan | 180 ms |

Semua keyframe memakai `var(--ease-out)` dan hanya `transform`/`opacity`. `--cart-index` diisi Blade dengan `{{ min($loop->index, 5) }}` (stagger maksimal 5 item pertama, item berikutnya memakai delay yang sama). Tidak boleh ada animasi infinite, parallax, `backdrop-filter`, atau animasi `height`/`top`/`filter` berulang. Di akhir `cart.css` tambahkan `@media (prefers-reduced-motion: reduce)` yang mematikan semua `animation: none` dan transisi transform; sisakan perubahan warna/opasitas.

## 5. Kontrak

### 5.1 Database
Tidak ada perubahan skema, migration, seeder, atau factory.

### 5.2 Endpoint (tidak berubah)
| Method | URI | Nama route | Handler | Hasil |
|---|---|---|---|---|
| GET | `/cart` | `cart.index` | `CartController@index` | 200 HTML halaman keranjang (guest → redirect `/login`) |
| POST | `/cart/items` | `cart.store` | `CartController@store` | 302 balik dengan flash sukses/error (dipakai detail produk) |
| PATCH | `/cart/items/{item}` | `cart.update` | `CartController@update` | 302 ke `/cart` dengan flash `Jumlah item diperbarui.` atau error stok/validasi |
| DELETE | `/cart/items/{item}` | `cart.destroy` | `CartController@destroy` | 302 ke `/cart` dengan flash `Item dihapus dari keranjang.` |

Request `PATCH /cart/items/{item}` (form-urlencoded, dari halaman keranjang):
- `_token` (CSRF, wajib), `_method=PATCH`, `quantity`: integer, required, min 1 (divalidasi `UpdateCartItemRequest`), maksimal stok (divalidasi `CartService::updateQuantity`/`OutOfStockException`).

Error:
- Validasi gagal / stok kurang: redirect balik `/cart` dengan error bag/flash; ditampilkan oleh `partials.errors`/`partials.flash` di `layouts.shop` (jangan duplikasi partial di view keranjang).
- Item milik user lain: 404 (`ensureOwnedByCurrentUser`, tidak diubah).
- CSRF gagal: 419 framework.
- Tidak ada respons JSON/API baru.

### 5.3 Kontrak UI
- Aset: `public/css/cart.css` dimuat via `@push('styles')` + `@stack('styles')` di `<head>` layout; `public/js/cart.js` dimuat via `@push('scripts')` + `@stack('scripts')` di akhir body (defer). Halaman lain tidak memuat keduanya.
- View root (saat ada item): `data-cart-page`; daftar: `data-cart-list`; tiap item: `data-cart-item`; form ubah: `data-cart-qty-form`; stepper: `data-qty`; input: `data-qty-input`; tombol: `data-qty-step="-1"` dan `data-qty-step="1"`; tombol hapus: `data-cart-remove`.
- Form ubah wajib: `method="POST"`, `action="{{ route('cart.update', $item) }}"`, `@csrf`, `@method('PATCH')`; input `type="number" name="quantity" value="{{ $item->quantity }}" min="1" max="{{ $variant->stock }}" step="1" inputmode="numeric"` dengan `aria-label`; tombol submit `Ubah` (fallback tanpa JS).
- Form hapus wajib: `method="POST"`, `action="{{ route('cart.destroy', $item) }}"`, `@csrf`, `@method('DELETE')`, `onsubmit="return confirm('Hapus item ini dari keranjang?');"`, tombol `Hapus`.
- Thumbnail: bila `$product && $product->primaryImage`, render `_tee` fallback tone `silver` lalu `<img class="cart-thumb__img" src="{{ Storage::url($product->primaryImage->image_path) }}" alt="Foto {{ $product->name }}" width="96" height="96" loading="lazy" decoding="async" onerror="this.hidden = true">`; bila tidak ada gambar, render `_tee` tone `silver` saja.
- Harga: semua nominal memakai `@include('products._price', ['price' => ..., 'class' => '...'])`; jangan `number_format` manual untuk harga tampil. Total memakai `$total` dari controller; subtotal baris memakai `$product->price * $item->quantity`; item tanpa produk menampilkan `—` dan tidak dihitung (perilaku `CartService::total` sudah begitu).
- Varian wajib memuat substring utuh `{{ $variant->size }} / {{ $variant->color }}` (dikunci `CartTest`); SKU diletakkan di elemen terpisah setelahnya.
- Empty state wajib memuat teks persis `Keranjang masih kosong.` dan tautan `route('products.index')`; tidak menampilkan `data-cart-page`, ringkasan, atau tautan checkout.
- Tidak memakai `@vite`, Tailwind utility lama (`min-w-full`, `rounded-lg bg-white`, `text-gray-*`), atau komponen Breeze.

## 6. Daftar Task

### T1 — Preflight (prasyarat: tidak ada)
**File:** tidak ada perubahan.

**Langkah**
1. `git status --short`; catat daftar file yang sudah kotor sebelumnya (detail produk + login) dan jangan menyentuhnya.
2. `php artisan test`; catat baseline. Harapkan **137 passed** (sesuai `CHECKPOINT.md`); bila berbeda, catat angka aktual dan hentikan bila ada tes merah.
3. Baca ulang file: `app/Services/CartService.php`, `resources/views/cart/index.blade.php`, `resources/views/layouts/shop.blade.php`, `public/css/base.css`, `public/css/storefront.css` bagian `.qty`/`.retro-btn`/`.product-slip`/motion, `resources/views/products/_price.blade.php`, `resources/views/products/_tee.blade.php`, `tests/Feature/CartTest.php`, `tests/Feature/ProductDetailFrontendTest.php`.
4. Pastikan `@stack('scripts')` ada di `layouts/shop.blade.php` dan `@stack('styles')` belum ada.

**Edge case:** bila baseline bukan 137, gunakan angka aktual sebagai acuan; jangan mengubah tes lama untuk menyesuaikan.
**Kriteria selesai:** baseline tercatat; tidak ada file berubah.
**Verifikasi:** `php artisan test` → `Tests: 137 passed` (atau baseline aktual yang dicatat). **Risiko:** rendah.

### T2 — Eager load gambar utama keranjang (prasyarat: T1)
**File:** `app/Services/CartService.php` (ubah satu baris di `itemsFor`).

**Langkah**
1. Ganti `->with(['variant.product'])` menjadi:
```php
->with(['variant.product.primaryImage'])
```
2. Jangan mengubah `total()`, `itemCount()`, `add()`, `updateQuantity()`, atau signature method.
3. Jangan menambah eager load `category` atau relasi lain; fallback `_tee` memakai tone `silver`.

**Edge case:** produk soft-deleted → relasi `product` bernilai `null`, `primaryImage` tidak dimuat untuk produk itu, tidak error; produk tanpa gambar → `primaryImage` null; dua item dengan produk berbeda → tepat satu query `product_images` (eager load), bukan per item. Jangan pakai `?->` (PHP 7.4).
**Kriteria selesai:** `itemsFor()` memuat `primaryImage`; `CartTest` tetap hijau.
**Verifikasi:** `php artisan test --filter=CartTest` → `Tests: 17 passed`. **Risiko:** rendah.

### T3 — Style stack + CSS kerangka, daftar item, thumbnail, kontrol (prasyarat: T2)
**File:** `resources/views/layouts/shop.blade.php` (tambah 1 baris); `public/css/cart.css` [BARU] (bagian kerangka + daftar).

**Langkah**
1. Di `layouts/shop.blade.php`, setelah `<link rel="stylesheet" href="{{ asset('css/storefront.css') }}">`, tambahkan `@stack('styles')`. Jangan menyentuh baris `@stack('scripts')` atau bagian lain.
2. Buat `public/css/cart.css` dengan komentar blok `/* Halaman keranjang - kerangka + daftar item */`.
3. Implementasikan selector: `.cart-crumbs`, `.cart-head` (+ `__kicker`, `__title`, `__copy`), `.cart-layout`, `.cart-list-wrap`, `.cart-list-head`, `.cart-list`, `.cart-item` (+ `--unavailable`), `.cart-thumb` (+ `__tee`, `__img`), `.cart-item__info`, `__name`, `__variant`, `__sku`, `__stock` (+ `is-warning`, `is-empty`), `__unavailable`, `__money`, `__unit`, `__subtotal`, `__actions`, `.cart-qty-form`, `.cart-qty` (override scoped untuk `.qty`), `.cart-qty__submit`, `.cart-remove`.
4. Terapkan nilai persis tabel Spesifikasi layout untuk area tersebut. Hanya pakai token `base.css` dan rgba tinta/hitam; jangan menambah hex warna baru.
5. Pastikan semua anak grid `min-width: 0`, nama/varian panjang `overflow-wrap: anywhere`, dan tidak ada lebar tetap yang membuat horizontal scroll di 320 px.
6. Jangan menambahkan style global untuk `.qty` di luar `.cart-qty`; jangan mengedit `storefront.css`.

**Edge case:** 320 px: areas menumpuk `thumb/info` lalu `money` lalu `actions`, tombol boleh wrap ke baris berikutnya; nama produk 80 karakter harus wrap; angka jutaan di subtotal tidak memotong layout (gunakan `clamp`, `white-space: nowrap` hanya pada `.price` yang sudah ada, pastikan kolom cukup atau izinkan `min-width:0`).
**Kriteria selesai:** CSS valid dan ter-scope; hanya halaman keranjang memuat `cart.css`; 320 px tanpa horizontal scroll.
**Verifikasi:** `(Select-String -Path public\css\cart.css -Pattern '\{' -AllMatches).Matches.Count` dan `'\}'` menghasilkan jumlah sama; `Select-String -Path resources\views\layouts\shop.blade.php -Pattern "@stack\('styles'\)"` → 1 hasil. **Risiko:** sedang.

### T4 — CSS ringkasan nota, tiket total, tombol, empty state, motion (prasyarat: T3)
**File:** `public/css/cart.css` (lanjutan).

**Langkah**
1. Tambahkan komentar `/* Ringkasan nota + tombol + kosong + motion */`.
2. Implementasikan selector: `.cart-note` (+ `__head`, `__kicker`, `__brand`, `__body`), `.cart-totals` (+ `__row`, `__rule`), `.cart-note__ticket`, `.cart-note__price`, `.cart-note__hint`, `.cart-cta`, `.cart-note__continue`, `.cart-empty` (+ `__art`, `__tee`, `__body`, `__kicker`, `__cta`).
3. Terapkan nilai persis tabel Spesifikasi layout (termasuk sticky hanya ≥1000 px, tombol utama gelap solid, tiket kuning total, empty state dua panel).
4. Tambahkan keyframe `@keyframes cart-rise`, `cart-bar-in`, `cart-tag-in`, `cart-qty-bump` dan pasang animasi sesuai tabel Motion; `--cart-index` dibaca dari style inline yang diisi Blade.
5. Pastikan semua animasi hanya `transform`/`opacity`; tidak ada animasi infinite/loop/parallax/`backdrop-filter`.
6. Letakkan `@media (prefers-reduced-motion: reduce)` di paling akhir file; di dalamnya matikan semua `animation: none`, transisi transform, dan bump; sisakan perubahan warna/opasitas.
7. Pastikan `:focus-visible` tidak ditimpa/dihapus.

**Edge case:** total sangat panjang tetap dalam tiket (font `clamp`); daftar item banyak membuat aside sticky tidak terpotong (sticky top 20px, parent align-items start); di <1000px aside tidak sticky; `.cart-note` box-shadow tidak menyebabkan overflow horizontal di 320px (beri margin/ruang yang cukup).
**Kriteria selesai:** ringkasan, tiket, tombol, empty state, dan motion sesuai spec; reduced motion mematikan animasi.
**Verifikasi:** `Select-String -Path public\css\cart.css -Pattern 'prefers-reduced-motion'` → 1 hasil; jumlah `{` dan `}` sama. **Risiko:** sedang.

### T5 — Tulis ulang halaman keranjang (prasyarat: T2, T3, T4)
**File:** `resources/views/cart/index.blade.php` (ganti seluruh isi).

**Langkah**
1. `@extends('layouts.shop')`; `@section('title', 'Keranjang — Toko Baju Online')`; `@push('styles')` berisi `<link rel="stylesheet" href="{{ asset('css/cart.css') }}">`; `@section('content')`; `@push('scripts')` berisi `<script src="{{ asset('js/cart.js') }}" defer></script>`.
2. Hitung `$itemCount = (int) $items->sum('quantity');` di `@php` sebelum cabang kosong/isi (hanya dipakai cabang isi).
3. Render breadcrumb, header (kicker, H1 `id="cart-title"`, copy) sesuai Copy final.
4. Cabang `$items->isEmpty()`: render `.cart-empty` dengan art `@include('products._tee', ['tone' => 'yellow', 'class' => 'cart-empty__tee'])`, kicker, H2 persis `Keranjang masih kosong.`, copy, CTA `Lihat Katalog` ke `route('products.index')`. Tidak render `data-cart-page`/ringkasan/checkout.
5. Cabang isi: wrapper `.cart-layout[data-cart-page]`; panel kiri `.cart-list-wrap` dengan `.cart-list-head` + `<ul class="cart-list" data-cart-list>`; looping `@foreach ($items as $item)`:
   - Di awal loop:
```blade
@php
    $variant = $item->variant;
    $product = $variant ? $variant->product : null;
    $isUnavailable = $product === null;
    $price = $product ? $product->price : 0;
    $lineTotal = $product ? $price * $item->quantity : 0;
    $stock = $variant ? $variant->stock : 0;
@endphp
```
   - `<li class="cart-item {{ $isUnavailable ? 'cart-item--unavailable' : '' }}" data-cart-item style="--cart-index: {{ min($loop->index, 5) }}">`
   - Thumbnail `.cart-thumb`: selalu `@include('products._tee', ['tone' => 'silver', 'class' => 'cart-thumb__tee'])`; bila `$product && $product->primaryImage`, tambah `<img ...>` sesuai Kontrak UI (atribut `onerror="this.hidden = true"`).
   - Info: bila `$product`, nama sebagai link `route('products.show', $product->slug)` dengan class `.cart-item__name`; baris varian satu baris `{{ $variant->size }} / {{ $variant->color }}` + `<span class="cart-item__sku">{{ $variant->sku }}</span>`; stok `<p class="cart-item__stock ...">Stok: {{ $stock }}</p>` dengan teks peringatan `Stok kurang` bila `$item->quantity > $stock` atau `Stok habis` bila `$stock === 0`. Bila `$isUnavailable`, tampilkan `<p class="cart-item__unavailable">Produk tidak tersedia</p>` dan tetap tampilkan varian/SKU bila `$variant` ada.
   - Harga: bila `$product`, unit price `@include('products._price', ['price' => $price, 'class' => 'cart-item__unit-amount'])` dengan label `Harga satuan`, dan subtotal `@include('products._price', ['price' => $lineTotal, 'class' => 'cart-item__subtotal-amount'])` dengan label `Subtotal`; bila tidak, `—`.
   - Actions: form PATCH dengan class `cart-qty-form` + `data-cart-qty-form`; stepper:
```blade
<div class="qty cart-qty" data-qty>
    <button type="button" class="qty__step" data-qty-step="-1" aria-label="Kurangi jumlah">&minus;</button>
    <input class="qty__input" type="number" name="quantity"
           value="{{ $item->quantity }}" min="1"
           max="{{ max(1, $stock) }}" step="1" inputmode="numeric"
           aria-label="Jumlah {{ $product ? $product->name : 'item' }}"
           data-qty-input>
    <button type="button" class="qty__step" data-qty-step="1" aria-label="Tambah jumlah">+</button>
</div>
```
     Bila `$variant === null`, jangan render form jumlah (hanya tombol hapus). Tombol submit `Ubah` class `.cart-qty__submit`; form hapus dengan class `cart-remove`, `data-cart-remove`, `onsubmit=...` persis Kontrak UI.
6. Panel kanan `.cart-note`: head (kicker `Ringkasan nota`, brand `Toko Baju`), body dengan H2 `.visually-hidden` `Ringkasan pesanan`, `dl.cart-totals` berisi `Jumlah item` (`$itemCount`) dan `Subtotal` (nominal total pakai `_price` atau `Rp {{ number_format($total, 0, ',', '.') }}`; pastikan literal `Rp ...` ada), garis putus-putus, tiket total kuning berisi label `Total belanja` + `@include('products._price', ['price' => $total, 'class' => 'cart-note__price'])`, hint ongkir, CTA `.cart-cta` ke `route('checkout.index')` teks `Lanjut ke Checkout`, dan tautan `.cart-note__continue` ke `route('products.index')` teks `Tambah item lain`.
7. Jangan memakai komponen Breeze/Tailwind, jangan memanggil `number_format` manual untuk harga (kecuali bila memilih teks ringkasan sederhana yang tetap memuat literal `Rp`), jangan mengubah action/method/CSRF, jangan menambah partial flash/errors (sudah di layout).
8. Jangan menyentuh file working tree lain.

**Edge case:** `$items->isEmpty()` tidak boleh mengakses `$itemCount` yang belum perlu; produk soft-deleted menampilkan `Produk tidak tersedia` dan `—` tanpa error; `primaryImage` null tidak mengakses properti; harga berubah di DB langsung tercermin; `assertSee('M / Hitam')` tetap lolos; `assertSee('Rp 200.000')`/`Rp 125.000`/`Rp 250.000` tetap lolos lewat `aria-label` `_price`; `assertSee('Keranjang masih kosong.')` tetap lolos.
**Kriteria selesai:** halaman merender struktur retro; semua form dan tautan sesuai kontrak; `CartTest` tetap hijau.
**Verifikasi:** `php artisan test --filter=CartTest` → `Tests: 17 passed`. **Risiko:** sedang.

### T6 — JS progressive enhancement stepper jumlah (prasyarat: T5)
**File:** `public/js/cart.js` [BARU].

**Langkah**
1. Tulis IIFE ES5 `(function () { "use strict"; ... })();` tanpa library, tanpa `console.log`, tanpa AJAX.
2. Ambil `document.querySelector('[data-cart-page]')`; jika tidak ada, `return`.
3. Deteksi `var reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;`.
4. Untuk setiap `form[data-cart-qty-form]`:
   - Ambil `[data-qty]`, `[data-qty-input]`, semua `[data-qty-step]`.
   - Tambahkan class `is-enhanced` pada wrapper `.cart-qty` agar tombol +/- tampil.
   - Helper `getMin` (default 1), `getMax` (parse `max`, fallback min), `normalize(raw)` clamp ke [min, max] dan fallback ke min bila NaN; `syncSteps(value)` menonaktifkan tombol minus saat `value <= min` dan plus saat `value >= max`.
   - Saat tombol step diklik: hitung `current = normalize(input.value)`, `next = normalize(current + delta)`; set `input.value = next`; `syncSteps(next)`; bila `!reduceMotion` toggle class `is-bumped` (paksa reflow dengan `void qtyRoot.offsetWidth` seperti `product-detail.js`); jadwalkan auto-submit PATCH.
   - Auto-submit memakai debounce 300 ms dan guard agar hanya satu submit:
```js
var scheduleSubmit = function (form) {
  if (timer) {
    window.clearTimeout(timer);
  }
  timer = window.setTimeout(function () {
    if (submitting) {
      return;
    }
    submitting = true;
    form.submit();
  }, 300);
};
```
   - `input` event: hanya `syncSteps(input.value)` (tidak auto-submit). `change` event: normalisasi nilai `input.value = normalize(input.value)` lalu `syncSteps` (tidak auto-submit; simpan manual lewat tombol `Ubah`).
   - Pada event `submit` form: `window.clearTimeout(timer)`; bila `submitting` sudah true, `event.preventDefault()`; jika belum, biarkan submit normal berjalan dan set `submitting = true` (mencegah klik ganda). Ingat `timer`/`submitting` harus per-form (closure di dalam loop/foreach, bukan variabel global bersama).
   - Panggil `syncSteps(input.value)` saat inisialisasi.
5. Pastikan tanpa JS: tombol +/- tersembunyi via CSS `.cart-qty:not(.is-enhanced) .qty__step`, input number + `Ubah` tetap POST/PATCH normal.
6. Jangan mengubah perilaku form hapus (tetap konfirmasi native inline). Jangan mengikat event ke halaman lain.

**Edge case:** klik +/- cepat berkali-kali → hanya satu submit dengan nilai akhir; `submitting` mencegah submit ganda; stok 0/`max=0` dinormalisasi aman (minimal 1, server tetap menolak dengan flash); input kosong/NaN → kembali ke min; JS dimatikan/galat → form tetap bisa dipakai; halaman kosong → script berhenti tanpa error; `is-bumped` tidak dijalankan saat reduced motion.
**Kriteria selesai:** `node --check` lolos; stepper mengubah nilai dan auto-submit sekali; tanpa JS fallback bekerja.
**Verifikasi:** `node --check public\js\cart.js` → exit 0 tanpa output. **Risiko:** sedang.

### T7 — Tes fitur halaman keranjang (prasyarat: T5, T6)
**File:** `tests/Feature/CartPageFrontendTest.php` [BARU].

**Langkah**
1. `use RefreshDatabase;`; helper privat `customer()`, `makeVariant(array $variantAttributes = [], array $productAttributes = [])`, `addCartItem(User $user, ProductVariant $variant, int $quantity)` mengikuti pola `CartTest` (buat produk, varian dengan `is_active => true`, stok default 10, `Cache::flush()` di `setUp()`).
2. Buat 5 tes:
   - `test_cart_page_uses_retro_notebook_layout_and_assets`: user + 1 item; `GET cart.index` 200; lihat `cart-layout`, `cart-list`, `cart-note`, `Nota belanja`, `Daftar belanja`, `Ringkasan nota`, `Lanjut ke Checkout`, `css/cart.css`, `js/cart.js`, URL `route('checkout.index')`; tidak melihat `min-w-full` dan `rounded-lg bg-white`.
   - `test_cart_page_keeps_form_contract_and_accessible_quantity_controls`: lihat `action="'.e(route('cart.update', $item)).'"'`, `name="_method" value="PATCH"`, `name="quantity"`, `action="'.e(route('cart.destroy', $item)).'"'`, `name="_method" value="DELETE"`, `data-cart-page`, `data-qty`, `data-qty-input`, `data-qty-step="-1"`, `data-qty-step="1"`, `aria-label="Kurangi jumlah"`, `aria-label="Tambah jumlah"`, `Hapus item ini dari keranjang?`, `M / Hitam`, `Stok: 10`.
   - `test_cart_page_renders_thumbnail_fallback_and_unavailable_state`: produk A dengan `ProductImage` `products/kaos-a.jpg` primary; produk B tanpa gambar; produk C di-soft-delete (`$product->delete()`) setelah item dibuat; lihat `cart-thumb__img`, `kaos-a.jpg`, `onerror="this.hidden = true"`, `cart-thumb__tee`, `Produk tidak tersedia`, `cart-item--unavailable`; total tidak error.
   - `test_cart_page_eager_loads_primary_images_with_one_query`: 2 item dari 2 produk berbeda yang masing-masing punya primary image; flush + enable query log; `GET cart.index` 200; filter query `from "product_images"` → count 1; filter `from "product_variants"` → 1; filter `from "products"` → 1.
   - `test_empty_cart_shows_retro_empty_state`: user tanpa item; 200; lihat `cart-empty`, `Keranjang masih kosong.`, `Lihat Katalog`, URL `route('products.index')`; tidak melihat `Lanjut ke Checkout`.
3. Jangan mengubah `CartTest` atau tes lain. Jangan assert pesan validasi bahasa Inggris; cukup struktur/atribut/teks yang ditetapkan.
4. Perhatikan `preventLazyLoading`: akses relasi di tes hanya lewat model yang sudah di-eager-load atau query baru; jangan akses `$variant->product` tanpa load.

**Edge case:** `Storage::url` tidak butuh file fisik; model `Product` factory `is_active` default true; `CartTest` memakai `DB::flushQueryLog()` + `DB::enableQueryLog()`; query tabel SQLite memakai `from "product_images"`. Bila tes baru mengubah state produk soft-delete, lakukan setelah `addCartItem` agar item tetap ada.
**Kriteria selesai:** 5 tes baru lulus; `CartTest` tetap 17 lulus; total suite 142 passed (bila baseline 137).
**Verifikasi:** `php artisan test --filter=CartPageFrontendTest` → `Tests: 5 passed`; `php artisan test --filter=CartTest` → `Tests: 17 passed`; `php artisan test` → `Tests: 142 passed`. **Risiko:** rendah.

### T8 — QA manual dan pemeriksaan regresi (prasyarat: T7)
**File:** tidak ada perubahan kode (kecuali perbaikan bug yang ditemukan, tetap dalam file cakupan T2–T7).

**Langkah**
1. Jalankan `php artisan serve`; login `customer@example.com` / `password`; buka `http://127.0.0.1:8000/cart`.
2. Cek lebar 320, 360, 390, 768, 1024, 1440 px; di console jalankan `document.documentElement.scrollWidth <= window.innerWidth` → `true` di semua lebar.
3. Uji item: thumbnail tampil; rusak/hapus file gambar sementara atau pakai produk tanpa gambar → fallback kaos SVG muncul tanpa ikon rusak; nama panjang wrap.
4. Uji stepper: klik `+`/`-` → nilai berubah, auto-submit sekali setelah ±300 ms, flash sukses, total berubah; coba cepat klik beberapa kali → satu request dengan nilai akhir; coba qty > stok (ubah manual lalu `Ubah`) → flash error dan data tidak berubah.
5. Uji hapus: klik `Hapus` → dialog konfirmasi teks benar; OK → item hilang; jika kosong tampil empty state dengan `Keranjang masih kosong.` dan CTA `Lihat Katalog`.
6. Uji keyboard-only: Tab melewati breadcrumb, nama produk, stepper, `Ubah`, `Hapus`, `Lanjut ke Checkout`, `Tambah item lain`; outline oranye terlihat; Enter/Space mengaktifkan tombol; checkbox/input native berfungsi.
7. Nonaktifkan JavaScript: tombol +/- tidak tampil; input angka + `Ubah` tetap bisa menyimpan; hapus tetap berfungsi; tidak ada error.
8. Emulasi `prefers-reduced-motion: reduce`: tidak ada animasi masuk/transform/bump; warna/opacity tetap berubah.
9. Cek Network: `css/cart.css`, `js/cart.js`, `css/base.css`, `css/storefront.css` 200; tidak ada request Vite/Tailwind; tidak ada 404 aset baru.
10. Uji guest buka `/cart` → diarahkan ke `/login`; login admin → `/cart` tetap bisa menampilkan keranjang miliknya; produk nonaktif/soft-delete menampilkan state yang benar.
11. `git status --short` dan `git diff --name-only`: perubahan hanya pada file cakupan T2–T7; file detail produk/login yang sudah ada sebelumnya tidak berubah.

**Edge case:** font Google diblokir → fallback `Arial Narrow`/`Georgia` tetap rapi; storage gambar lama 404 → fallback tee tampil; zoom 200% → tidak ada horizontal scroll; browser target evergreen.
**Kriteria selesai:** semua pemeriksaan lolos; tidak ada file di luar cakupan berubah.
**Verifikasi:** `git status --short`, `git diff --name-only`, `php artisan test` → 142 passed. **Risiko:** rendah.

## 7. Pengujian Akhir

- **Normal:** login customer → tambah item → `/cart` 200; daftar item dengan thumbnail/fallback, varian, harga, subtotal, total tiket, CTA checkout; `+`/`-` auto-submit memperbarui total dan flash sukses; `Ubah` manual bekerja; hapus item bekerja; dua kolom di ≥1000 px dan satu kolom di bawahnya.
- **Gagal:** qty > stok via `Ubah` → redirect `/cart` + flash error, data tetap; qty 0 (bila dikirim langsung) → error validasi; item user lain → 404; guest → redirect login; CSRF kedaluwarsa → 419 framework (tidak diubah); produk soft-deleted → `Produk tidak tersedia`, harga `—`, tidak dihitung di total; file gambar hilang → fallback `_tee`.
- **Batas:** 320 px, 360 px, 390 px, 768 px, 1024 px, 1440 px; zoom 200%; nama produk/SKU panjang; total jutaan; stok 0; stok 1; daftar item banyak (sticky aside tidak terpotong); JS mati; `prefers-reduced-motion`; keyboard-only.
- **Regresi:** `php artisan test` → 142 passed (bila baseline 137); `CartTest` 17 passed tidak diubah; halaman lain tidak berubah karena `cart.css`/`cart.js` hanya dimuat di `/cart`; `shop.blade.php` hanya bertambah `@stack('styles')` tanpa mengubah `@stack('scripts')`.
- **Performa:** CSS/JS statis kecil, tanpa library/gambar baru; satu query tambahan `product_images` untuk semua item (dikunci tes); thumbnail `loading="lazy"`/`decoding="async"` + `width`/`height`; animasi hanya `transform`/`opacity`, tanpa loop; tidak memuat aset auth/produk detail. Angka Lighthouse BELUM DIVERIFIKASI dan bukan kriteria blokir.

## 8. Risiko dan Rollback

| Risiko | Dampak | Mitigasi |
|---|---|---|
| CSS `cart-` bertabrakan dengan CSS lain | Tampilan halaman lain rusak | Semua selector baru berprefix `cart-`; override `.qty` hanya di dalam `.cart-qty`; `cart.css` hanya dimuat di halaman keranjang lewat `@stack('styles')`. |
| Mengedit `shop.blade.php` mengganggu pekerjaan detail produk belum di-commit | Konflik/kehilangan perubahan | Hanya menambah satu baris `@stack('styles')` setelah `storefront.css`; jangan menyentuh `@stack('scripts')`; jangan `git checkout` file layout. |
| JS auto-submit memicu submit ganda/balapan | Data/flash ganda | Debounce 300 ms, flag `submitting` per form, `clearTimeout` saat submit, tombol `Ubah` tetap jadi fallback; server tetap sumber kebenaran validasi stok. |
| Thumbnail menambah query/N+1 | Render lambat | Eager load `variant.product.primaryImage` sekali; tes query mengunci 1 query `product_images`; tidak eager load relasi lain. |
| Gambar storage hilang/404 | Ikon rusak | `_tee` dirender di belakang gambar + `onerror="this.hidden = true"`. |
| Teks/format harga berubah dan memecahkan tes lama | Regresi | Pertahankan substring `M / Hitam`, `Keranjang masih kosong.`, dan literal `Rp ...` via `_price` `aria-label`; jalankan `CartTest` tiap task. |
| Animasi mengganggu aksesibilitas/performa | Distraksi/lambat | Hanya transform/opacity, total ≤±0.7 s, tanpa loop, `prefers-reduced-motion` mematikan animasi/transform. |
| Overflow di 320 px | UI rusak | `min-width: 0`, `overflow-wrap: anywhere`, area grid menumpuk, tombol wrap, uji `scrollWidth <= innerWidth`. |

**Rollback:** hapus `public/css/cart.css`, `public/js/cart.js`, `tests/Feature/CartPageFrontendTest.php`; kembalikan `resources/views/cart/index.blade.php` dengan `git checkout -- resources/views/cart/index.blade.php`; hapus manual baris `@stack('styles')` dari `resources/views/layouts/shop.blade.php` (jangan `git checkout` file ini karena ada perubahan `@stack('scripts')` milik detail produk); kembalikan `->with(['variant.product.primaryImage'])` menjadi `->with(['variant.product'])` di `app/Services/CartService.php`. Tidak ada migration/DB yang dibatalkan. Jangan commit kecuali diminta.

## 9. Asumsi dan Pertanyaan yang Masih Terbuka

- Keputusan pengguna yang sudah dikunci: target halaman `/cart`; konsep layout "Nota belanja" 2 kolom; thumbnail produk + fallback kaos; tombol +/- auto-submit PATCH dengan fallback `Ubah`; motion halus & terarah.
- Tidak ada keranjang guest; guest diarahkan ke login oleh middleware `auth` (tidak diubah).
- Auto-submit tetap melakukan reload halaman (bukan AJAX); waktu debounce 300 ms dipilih untuk keseimbangan antara klik cepat dan responsivitas.
- Thumbnail memakai `primaryImage` yang sudah ada; fallback selalu tone `silver` agar tidak perlu eager load `category`.
- Font Google tetap dimuat oleh `layouts.shop`; fallback `Arial Narrow`/`Georgia`/system UI dipakai bila gagal; self-host font di luar cakupan.
- Data gambar storage lama bisa 404; fallback SVG kaos menutupinya.
- Target browser evergreen; `clamp()`, custom properties, CSS grid, `loading="lazy"` didukung.
- Baseline tes penuh 137 passed mengacu `CHECKPOINT.md`; verifikasi T1 wajib dilakukan sebelum menilai total 142 passed.
- Usulan di luar cakupan (jangan dikerjakan di plan ini): redesign halaman checkout/pesanan/alamat dengan bahasa visual yang sama; AJAX update tanpa reload; ringkasan ongkir di halaman keranjang; refactor komponen retro bersama (sheet/slip/ticket) menjadi partial CSS terpisah; terjemahan pesan validasi bahasa Inggris.
