# PLAN-05 — Redesign Halaman Checkout (Retro Merch Store)

> Dokumen eksekusi untuk junior programmer / model AI kecil.
> Kerjakan task berurutan. Jangan improvisasi di luar dokumen.
> Jangan mengubah kode saat membaca rencana ini; task di bawah adalah pekerjaan implementasi terpisah.

## 1. Tujuan dan Hasil Akhir

Halaman `GET /checkout` menjadi halaman **"Meja kasir"** retro dua kolom: pemilihan alamat dan ringkasan keranjang di kiri, nota total sticky di kanan, dengan stepper tiga langkah (Keranjang → Alamat → Checkout). Tampilan konsisten dengan beranda, katalog, detail produk, keranjang, dan alamat; responsif 320–1440 px; fokus keyboard terlihat; motion masuk halus yang menghormati `prefers-reduced-motion`; render cepat tanpa library, gambar, atau build tool baru. Perilaku backend checkout (route, form POST, validasi `address_id`, harga dari database, redirect, pesan error/sukses) tidak berubah. Tidak ada perubahan controller, service, model, migration, atau layout.

## 2. Cakupan dan Non-Cakupan

**Termasuk**
- Tampilan dan struktur `resources/views/checkout/index.blade.php` (markup Tailwind lama diganti markup retro).
- CSS statis khusus checkout `public/css/checkout.css` [BARU].
- JS statis progressive enhancement `public/js/checkout.js` [BARU]: ringkasan alamat terkirim, micro-interaction, guard submit ganda.
- Tes fitur baru `tests/Feature/CheckoutPageFrontendTest.php` [BARU].
- Motion masuk halaman, micro-interaction kartu alamat/tiket, state item bermasalah, state tombol mengirim, fallback thumbnail, dan dukungan `prefers-reduced-motion`.

**TIDAK termasuk**
- Halaman login, register, lupa/reset password, katalog, beranda, detail produk, keranjang, alamat, pesanan, admin. (Kalimat "login page" pada brief adalah salah tulis; cakupan dan batasan brief menyebut hanya `/checkout` — lihat bagian 9.)
- Perubahan pada `routes/web.php`, `CheckoutController`, `StoreCheckoutRequest`, `CheckoutService`, `CartService`, `OrderService`, model, migration, seeder, factory, `config/shop.php`.
- Perubahan pada `resources/views/layouts/shop.blade.php` (stack `styles` dan `scripts` sudah ada), `resources/views/partials/flash.blade.php`, `resources/views/partials/errors.blade.php`, `resources/views/layouts/_shop-links.blade.php`.
- Mengubah `public/css/base.css`, `public/css/storefront.css`, `public/css/cart.css`, `public/js/retro.js`, `public/js/cart.js`, atau aset halaman lain.
- Pilihan metode pembayaran, Midtrans Snap, pilihan kurir/ongkir selain flat, kupon, catatan pesanan, atau perubahan status pesanan.
- Pemasangan package baru, Vite, Tailwind build, Alpine, build tool, AJAX/fetch JSON, endpoint baru, atau perubahan respons server.
- Mengubah `tests/Feature/CheckoutTest.php` atau tes lain yang sudah ada.
- Mengubah halaman kosong/redirect: keranjang kosong tetap redirect `/cart`, tanpa alamat tetap redirect `/addresses/create` (perilaku controller tidak disentuh).

## 3. Kondisi Kode Saat Ini

- `routes/web.php` baris 39–40: dalam middleware `auth`, `GET /checkout` (`checkout.index`) dan `POST /checkout` (`checkout.store`). Guest diarahkan ke `/login`.
- `app/Http/Controllers/CheckoutController.php`:
  - `index(Request $request, CartService $cart)`: ambil `$items = $cart->itemsFor($request->user()->id)`; jika kosong redirect `cart.index` flash error `Keranjang masih kosong.`; ambil `$addresses = $request->user()->addresses()->orderByDesc('is_default')->orderBy('id')->get()`; jika kosong redirect `addresses.create` flash error `Tambahkan alamat pengiriman terlebih dahulu.`; hitung `$subtotal = $cart->total($items)`, `$shippingCost = (int) config('shop.flat_shipping_cost')`, `$total = $subtotal + $shippingCost`; `$selectedAddressId = resolveSelectedAddressId()` (`?address=ID` milik user → default → pertama); `return view('checkout.index', compact('items','addresses','subtotal','shippingCost','total','selectedAddressId'))`.
  - `store(StoreCheckoutRequest $request, CheckoutService $checkout)`: `findOrFail` alamat milik user; `checkout()`; `EmptyCartException` → redirect `cart.index` flash error; `OutOfStockException` → redirect `checkout.index` flash error; sukses → redirect `orders.show` flash success `Pesanan berhasil dibuat.`.
- `app/Http/Requests/StoreCheckoutRequest.php`: `authorize()` user tidak null; `rules()` hanya `address_id` required, integer, `Rule::exists('addresses','id')->where(user_id = user id)`.
- `app/Services/CheckoutService.php`: transaksi tunggal; menolak (`OutOfStockException`) bila `variant`/`product` null, `! variant->is_active`, `! product->is_active`, atau stok kurang (`UPDATE` atomik); membuat order, order_items, payment pending, menghapus cart_items. Snapshot alamat disalin dari model `Address`.
- `app/Services/CartService.php` baris 15–22: `itemsFor()` sudah `->with(['variant.product.primaryImage'])->orderBy('id')->get()`, jadi relasi untuk item checkout sudah eager-loaded (tidak ada N+1). `total()` menjumlahkan `product->price * quantity` dari DB, melewati item tanpa produk.
- `app/Models/Address.php`: kolom `label`, `recipient_name`, `phone`, `province`, `city`, `district` (nullable), `postal_code`, `address_line`, `is_default` (cast boolean), `user_id`.
- `resources/views/checkout/index.blade.php` (118 baris): masih memakai utility Tailwind (`rounded-lg bg-white`, `text-gray-*`, `min-w-full`, grid) yang tidak punya CSS karena `layouts.shop` tidak memuat Tailwind, sehingga tampil polos. View sudah memuat form `POST route('checkout.store')` + `@csrf`, radio `name="address_id"` dengan `old('address_id', $selectedAddressId)`, tabel item, ringkasan `$subtotal`/`$shippingCost`/`$total`, tombol `Buat Pesanan`, tautan `Kembali ke Keranjang`.
- `resources/views/layouts/shop.blade.php`: memuat Google Fonts (Barlow Condensed 400–800 + Roboto Slab 700), `css/base.css`, `css/storefront.css`, `@stack('styles')` (baris 16), `<main class="shop-main">` dengan `partials.flash` + `partials.errors`, `js/retro.js`, `@stack('scripts')` (baris 74). **Tidak perlu diubah.**
- `public/css/base.css`: token `--color-paper`, `--color-paper-light`, `--color-ink`, `--color-ink-soft`, `--color-label-dark`, `--color-label-text`, `--color-indigo-*`, `--color-accent-red/green/orange/yellow`, `--color-silver`, `--gradient-card`, `--font-display`, `--font-body`, `--font-slab`, `--font-ui`, `--space-*`, `--radius-label`, `--radius-pill`, `--ease-out`, `--dur-fast`, `--dur-mid`; utilitas `.visually-hidden`, `.skip-link`, `.grain`, `.shop-wrap`, `.price*`, fokus global `:focus-visible` outline oranye 3 px. Jangan ubah file ini.
- `resources/views/products/_price.blade.php`: partial harga resmi; parameter `$price` (int Rupiah) dan `$class`; menghasilkan `<p class="price ...">` dengan `aria-label="Rp N"` (literal `Rp ...` ada di HTML) dan pecahan visual `aria-hidden`.
- `resources/views/products/_tee.blade.php`: partial SVG kaos; parameter `$tone` (`red|green|indigo|orange|yellow|silver`) dan `$class`; dipakai sebagai fallback thumbnail.
- `public/css/cart.css` + `public/js/cart.js` (PLAN-02): pola "Nota belanja", panel berbingkai tinta 2 px, bar gelap, tiket total kuning, motion CSS-only, `@media (prefers-reduced-motion: reduce)` di akhir file, ES5 IIFE, data-attribute hooks.
- `public/css/address-book.css` + `resources/views/addresses/index.blade.php` (PLAN-04): pola stepper 3 langkah (`.address-book-step*`), panel `.address-book-panel*`, kartu alamat, target sentuh 44 px, `style="--address-book-index: ..."` untuk stagger.
- `public/js/address-create.js`: pola guard submit ganda ES5: `submitting`, `form.classList.add("is-submitting")`, `aria-busy`, label `Menyimpan...`, disable via `setTimeout(..., 0)`, reset di `pageshow` (`event.persisted`).
- `resources/views/partials/flash.blade.php` + `partials/errors.blade.php`: dirender layout di atas `@yield('content')`; error validasi/`OutOfStockException` otomatis tampil; view checkout tidak boleh menduplikasi partial ini.
- `config/shop.php`: `flat_shipping_cost` default 20000; `payment_expiry_hours` 24.
- `Model::preventLazyLoading` aktif di non-production: semua relasi yang diakses view wajib sudah di-eager-load (sudah terpenuhi lewat `CartService::itemsFor`).
- Baseline tes **terverifikasi 2026-12-20: `php artisan test` = 155 passed**; `CheckoutTest` = 10 passed. `CheckoutTest` mengunci antara lain: guest redirect login, redirect keranjang kosong, redirect tanpa alamat, `Kemeja Checkout`, `Rp 200.000`, `Rp 15.000`, `Rp 215.000`, nilai view `subtotal`/`shippingCost`/`total`/`selectedAddressId`, dan seluruh perilaku `POST /checkout`.
- Working tree kotor (jangan di-reset/di-revert/diubah): `app/Services/CartService.php`, `public/css/storefront.css`, `resources/views/addresses/{create,edit,index}.blade.php`, `resources/views/auth/login.blade.php`, `resources/views/cart/index.blade.php`, `resources/views/layouts/shop.blade.php`, `resources/views/products/show.blade.php`, serta file untracked `AGENTS.md`, `CHECKPOINT.md`, `docs/`, `plans/PLAN-01..04`, `plans/RENCANA-*`, CSS/JS/tests PLAN-01..04. Jangan menyentuh file tersebut.
- PHP 7.4: dilarang `match`, `?->`, native enum, named arguments, `str_contains`; gunakan `Str::contains` di tes. JS ES5 IIFE tanpa library.

## 4. Keputusan Teknis dan Alasan

| Keputusan | Alasan |
|---|---|
| Target hanya `/checkout` | Brief menyebut URL checkout dan membatasi perubahan hanya halaman checkout; halaman lain tidak disentuh. |
| CSS statis baru `public/css/checkout.css` via `@push('styles')` | `@stack('styles')` sudah ada di layout; hanya halaman checkout memuat CSS ini; tidak mengubah `base.css`/`storefront.css`/`cart.css` yang dipakai halaman lain. |
| JS statis baru `public/js/checkout.js` ES5 via `@push('scripts')` (`defer`) | `@stack('scripts')` sudah ada; tanpa build tool/package; progressive enhancement; form tetap berfungsi tanpa JS. |
| Konsep "Meja kasir / Nota pesanan" 2 kolom | Melanjutkan bahasa visual "Nota belanja" (keranjang) dan "Nota pesanan" (detail produk); alamat + item di kiri, nota total sticky di kanan; mobile menumpuk vertikal. |
| Reuse `layouts.shop`, `products._price`, `products._tee`, token `base.css` | Menjaga navbar, flash/errors, format harga, token warna, dan fallback tetap konsisten; tidak duplikasi partial/CSS. |
| Tidak mengubah controller/service/model | Semua kontrak data/validasi/harga/error sudah benar dan diuji; data yang dibutuhkan view sudah tersedia dan eager-loaded. |
| Thumbnail dari `$product->primaryImage` + fallback `_tee` + `@include('products._price')` | Satu-satunya query gambar sudah eager-loaded (`product_images` = 1 query); fallback file 404; harga tetap dari DB. |
| Pilihan alamat tetap radio native `name="address_id"`; styling terpilih CSS-only (`.checkout-address__input:checked + .checkout-address__body`) | Tanpa JavaScript pun kartu terpilih terlihat; aksesibel keyboard/screen reader; JS hanya memperbarui ringkasan "Dikirim ke". |
| Prasyarat tampilan: `old('address_id', $selectedAddressId)` di-clamp ke alamat milik user | Setelah validasi gagal, `old('address_id')` bisa berisi ID alamat user lain; tampilan harus tetap memilih tepat satu alamat valid (default/pertama). |
| Peringatan item bermasalah bersifat tampilan saja | Mencerminkan aturan `CheckoutService` (varian/produk null/nonaktif, qty > stok) agar user tahu sebelum submit; server tetap sumber kebenaran; tombol tidak dinonaktifkan. |
| JS memperbarui `[data-checkout-recipient]` + `[data-checkout-city]` via `textContent` | Tanpa `innerHTML` (aman XSS); data diambil dari atribut `data-*` yang sudah di-escape Blade; perubahan alamat langsung terlihat di nota. |
| Guard submit ganda + label `Memproses pesanan...` + reset `pageshow` | Meniru pola `address-create.js`; mencegah klik ganda; tombol pulih saat back/forward cache. |
| Motion CSS-only (transform/opacity) + satu animasi tick dipicu JS | Ringan untuk render; total ≤ ±0,62 detik; tanpa loop/parallax/`backdrop-filter`; `prefers-reduced-motion` mematikan semua animasi/transform. |
| Prefix class `checkout-` untuk semua selector | Tidak ada selector `.checkout-` di CSS existing (terverifikasi); mencegah tabrakan; CSS hanya dimuat di `/checkout`. |
| Tidak ada pemilih metode pembayaran | Midtrans belum terpasang (Fase 7); alur berhenti di `Buat Pesanan` → order `pending_payment` → halaman detail pesanan. |
| Performa: tanpa gambar/aset baru selain CSS+JS kecil; thumbnail `loading="lazy"`/`decoding="async"` + `width`/`height`; tinggi thumbnail tetap | Hemat request; cegah CLS; tanpa query tambahan (dikunci tes); DOM ringan. |

**Konsep visual:** "Meja kasir toko". Latar krem kertas, tanpa gradient di area formulir (sesuai design spec bagian 11). Kepala halaman: kicker slab `Meja kasir` + judul condensed raksasa `CHECKOUT` + subjudul. Di bawahnya stepper 3 langkah berbingkai tinta 2 px dengan langkah aktif berlatar gelap dan nomor kuning. Kolom kiri berisi dua panel krem berbingkai tinta dengan bar gelap: **Alamat pengiriman** (kartu radio 2 px, kartu terpilih terangkat dengan bayangan offset keras + titik oranye; badge kuning `Default`) dan **Ringkasan keranjang** (baris item seperti struk dengan thumbnail pelat gradient + fallback kaos SVG, harga satuan kecil, subtotal besar). Kolom kanan adalah **nota** krem: bar gelap `Ringkasan nota`, blok `Dikirim ke`, baris subtotal + ongkir, garis putus-putus, **tiket kuning Total** sebagai fokus visual utama, hint ongkir, tombol gelap solid `Buat Pesanan`, dan tautan kembali. Aksen bold hanya di tiket total + judul; sisanya tenang dan disiplin.

**Copy final (jangan diganti tanpa alasan):**

| Elemen | Teks |
|---|---|
| `<title>` | `Checkout — Toko Baju Online` |
| Breadcrumb | `Beranda` / `Keranjang` / `Checkout` (aktif `aria-current="page"`) |
| Kicker halaman | `Meja kasir` |
| H1 | `Checkout` |
| Subjudul | `Periksa alamat pengiriman dan item sebelum pesanan dibuat.` |
| `aria-label` nav langkah | `Langkah checkout` |
| Langkah 1 | `Keranjang` (tautan `route('cart.index')`, class `checkout-step--done`) |
| Langkah 2 | `Alamat` (tautan `route('addresses.index')`, class `checkout-step--done`) |
| Langkah 3 | `Checkout` (aktif `aria-current="step"`, class `checkout-step--current`) |
| Judul panel alamat | `Alamat pengiriman` |
| Tautan panel alamat | `Kelola alamat` → `route('addresses.index')` |
| Legend radio (visually hidden) | `Pilih alamat pengiriman` |
| Badge alamat default | `Default` |
| Judul panel item | `Ringkasan keranjang` |
| Jumlah item panel | `{{ $itemCount }} item` |
| Peringatan item | `Ada item yang perlu diperbaiki di keranjang.` + tautan `Perbaiki di keranjang` → `route('cart.index')` |
| Nama produk tidak tersedia | `Produk tidak tersedia` |
| Varian | `{{ $variant->size }} / {{ $variant->color }}` (satu substring utuh) lalu SKU di elemen terpisah |
| Jumlah item | `Jumlah: {{ $item->quantity }}` |
| Stok | `Stok: {{ $stock }}` |
| Peringatan stok | `Stok kurang` (bila `quantity > stock`) / `Stok habis` (bila `stock === 0`) |
| Label harga item | `Harga satuan`, `Subtotal` |
| Placeholder harga tidak tersedia | `—` |
| Kicker nota | `Ringkasan nota` |
| Brand nota | `Toko Baju` |
| H2 tersembunyi nota | `Ringkasan pesanan` |
| Label blok alamat tujuan | `Dikirim ke` |
| Baris total | `Subtotal`, `Ongkir` |
| Label tiket total | `Total` |
| Hint nota | `Ongkir flat sudah termasuk dalam total.` |
| Tombol submit | `Buat Pesanan` |
| Label tombol saat mengirim (JS) | `Memproses pesanan...` |
| Tautan kembali | `Kembali ke Keranjang` → `route('cart.index')` |

**Spesifikasi layout & CSS (nilai wajib):**

Semua selector diawali `.checkout`; hanya token `base.css` + `rgba(27, 27, 27, ...)` / `rgba(0, 0, 0, ...)`; tanpa hex mentah, tanpa `@import`, tanpa `overflow-x`, tanpa `!important` sebelum blok reduced motion; semua anak grid `min-width: 0`; nama/alamat panjang `overflow-wrap: anywhere`.

| Area / selector | Aturan |
|---|---|
| `.checkout-page` | `max-width: 1060px; margin: 0 auto;`; anak langsung `min-width: 0`. |
| `.checkout-crumbs` | Flex wrap gap 8px; font `500 13px/1.4 var(--font-ui)`; color `--color-ink-soft`; margin-bottom `clamp(16px, 2.4vw, 24px)`. `a`: `position: relative; padding-bottom: 2px; border-bottom: 1px solid transparent`; `::after` area sentuh 44×44 terpusat (`min-width: 44px; height: 44px`); hover border-bottom `--color-accent-red`, color `--color-ink`. `__sep` opacity .55. `__current` color `--color-ink`, weight 700. |
| `.checkout-head` | Max-width 760px; margin-bottom `clamp(18px, 3vw, 28px)`. `__kicker`: `700 10px/1 var(--font-slab)`, uppercase, tracking `.18em`, `--color-ink-soft`, margin-bottom 8px. `__title`: `800 clamp(40px, 6.2vw, 74px)/0.9 var(--font-display)`, uppercase, tracking `.005em`, `--color-ink`, `overflow-wrap: anywhere`. `__copy`: `500 16px/1.45 var(--font-body)`, `--color-ink-soft`, max-width 56ch, margin-top 12px. |
| `.checkout-steps` | Grid 3 kolom `repeat(3, minmax(0, 1fr))`; margin `0 0 clamp(20px, 3vw, 28px)`; padding 0; list-style none; border `2px solid var(--color-ink)`; background `--color-paper-light`; box-shadow `4px 4px 0 var(--color-ink)`. Meniru `.address-book-steps` PLAN-04. |
| `.checkout-step` | `min-width: 0; display: flex; flex-direction: column; align-items: flex-start; gap: 6px; padding: 8px; border-right: 2px solid var(--color-ink); color: var(--color-ink-soft); font: 700 12px/1.1 var(--font-display); text-transform: uppercase; letter-spacing: .06em;` `:last-child` border-right 0. `@media (min-width: 480px)`: row, align-items center, gap 8px, padding `10px 12px`, font-size 13px, tracking `.08em`. |
| `.checkout-step__num` | `display: inline-grid; place-items: center; width: 24px; height: 24px; flex: none; border: 2px solid currentColor; background: var(--color-paper); font: 700 11px/1 var(--font-slab);`. |
| `.checkout-step--done` / `--current` | Done: color `--color-ink`; num background+border `--color-label-dark`, color `--color-label-text`; `a` underline offset 3px, `position: relative`, `::after` area 44px; hover `--color-accent-red`. Current: background `--color-label-dark`, color `--color-label-text`; num background+border `--color-accent-yellow`, color `--color-ink`. |
| `.checkout-layout` | `display: grid; grid-template-columns: minmax(0, 1fr); gap: 20px; align-items: start; margin: 0;` anak `min-width: 0`. `@media (min-width: 1000px)`: `grid-template-columns: minmax(0, 1.5fr) minmax(300px, 0.82fr); gap: 24px;`. `.checkout-main`: `display: grid; gap: 20px; min-width: 0;`. |
| `.checkout-panel` | `min-width: 0; border: 2px solid var(--color-ink); background: var(--color-paper-light); box-shadow: 4px 4px 0 var(--color-ink);`. `__head`: flex space-between align center gap 12px, padding `0 16px`, `min-height: 48px`, background `--color-label-dark`, color `--color-label-text`. `__title`: `700 13px/1 var(--font-display)`, uppercase, tracking `.14em`. `__count`: `700 10px/1 var(--font-slab)`, uppercase, tracking `.14em`, `--color-accent-yellow`, `white-space: nowrap`. `__link`: `display: inline-flex; align-items: center; min-height: 44px; color: var(--color-label-text); font: 600 12px/1 var(--font-ui); text-decoration: underline; text-underline-offset: 3px; white-space: nowrap;` hover `--color-accent-yellow`. |
| `.checkout-addresses` | `fieldset` reset: `margin: 0; padding: clamp(14px, 2.2vw, 20px); border: 0; display: grid; gap: 12px; min-width: 0;`. |
| `.checkout-address` | `position: relative; display: block; cursor: pointer;`. `__input`: `position: absolute; width: 1px; height: 1px; margin: 0; opacity: 0;` (jangan `display: none`; tetap bisa difokus). `__body`: `position: relative; display: flex; flex-direction: column; gap: 4px; padding: 14px 44px 14px 16px; border: 2px solid var(--color-ink); background: var(--color-paper); transition: transform var(--dur-fast) var(--ease-out), box-shadow var(--dur-fast) var(--ease-out), background-color var(--dur-fast) var(--ease-out);`. `@media (hover: hover)`: hover body `translate(-1px, -1px)`, shadow `3px 3px 0 var(--color-ink)`. `.checkout-address__input:checked + .checkout-address__body`: background `--color-paper-light`, `translate(-1px, -1px)`, shadow `4px 4px 0 var(--color-ink)`. `.checkout-address__input:focus-visible + .checkout-address__body`: outline `3px solid var(--color-accent-orange)`, offset 3px. |
| `.checkout-address__*` | `__top`: flex wrap align center gap 8px. `__label`: `800 18px/1 var(--font-display)`, uppercase, tracking `.01em`, `--color-ink`, `overflow-wrap: anywhere`. `__badge`: padding `2px 6px`, border `1px solid var(--color-ink)`, radius `var(--radius-label)`, background `--color-accent-yellow`, `--color-ink`, font `700 10px/1 var(--font-slab)`, uppercase, tracking `.1em`. `__pick`: absolute top 14px right 14px, inline-grid place-items center, 22×22px, border `2px solid var(--color-ink)`, radius pill, background `--color-paper-light`; saat checked background `--color-accent-orange`, dan `::after` titik 8×8px radius pill background `--color-ink`. `__recipient`: `700 14px/1.3 var(--font-ui)`, `--color-ink`, `overflow-wrap: anywhere`. `__phone`: `500 13px/1.3 var(--font-ui)`, `--color-ink-soft`. `__line`: `500 13.5px/1.4 var(--font-ui)`, `--color-ink-soft`, `overflow-wrap: anywhere`. |
| `.checkout-alert` | Ditampilkan di dalam panel item sebelum daftar item hanya bila `$hasItemIssue`. `display: flex; flex-wrap: wrap; align-items: center; gap: 4px 8px; margin: 12px 16px 0; padding: 10px 14px; border: 2px solid var(--color-ink); border-left-width: 8px; border-left-color: var(--color-accent-red); background: var(--color-paper); color: var(--color-ink); font: 500 13.5px/1.45 var(--font-ui);`. `a`: `color: var(--color-accent-red); font-weight: 700; text-decoration: underline; text-underline-offset: 3px;`. |
| `.checkout-items` / `.checkout-item` | List reset. Item: padding `clamp(14px, 2.2vw, 20px)`; background `--color-paper-light`; border-bottom `2px dashed rgba(27, 27, 27, 0.35)`; `:last-child` border 0. Base: grid `64px minmax(0, 1fr)`, areas `"thumb info" "money money"`, gap `10px 12px`, align-items start. `@media (min-width: 720px)`: grid `80px minmax(0, 1fr) auto`, areas `"thumb info money"`, gap `6px 16px`. `.checkout-item--unavailable`: background `--color-paper`, color `--color-ink-soft`; thumb `filter: grayscale(0.65); opacity: 0.85;`. |
| `.checkout-thumb` | Grid-area thumb; `position: relative; display: grid; place-items: center; width: 64px; height: 64px; overflow: hidden; border: 2px solid var(--color-ink); background: var(--gradient-card);`; `@media (min-width: 720px)` 80×80px. `__tee`: relative, z-index 1, width 72%, height auto, `pointer-events: none`. `__img`: absolute inset 0, z-index 2, width/height 100%, padding 6px, `object-fit: contain`, `filter: drop-shadow(0 8px 10px rgba(0, 0, 0, 0.25))`. `.checkout-thumb__img[hidden] { display: none; }`. |
| `.checkout-item__info` | Grid-area info; flex column gap 4px; `min-width: 0`. `__name`: `800 clamp(18px, 2.2vw, 26px)/0.95 var(--font-display)`, uppercase, tracking `.01em`, `--color-ink`, `overflow-wrap: anywhere`. `__variant`: `500 13px/1.4 var(--font-ui)`, `--color-ink-soft`, `overflow-wrap: anywhere`. `__sku`: inline-block, margin-left 6px, padding `2px 6px`, border `1px solid rgba(27, 27, 27, 0.35)`, font `600 11px/1.3 var(--font-display)`, uppercase, tracking `.08em`. `__qty`: `600 12.5px/1.4 var(--font-ui)`, `--color-ink`. `__stock`: `500 12.5px/1.4 var(--font-ui)`, `--color-ink-soft`; `.is-warning`/`.is-empty` color `--color-accent-red`. `__stock-flag`: inline-block, margin-left 6px, padding `2px 6px`, border `1px solid currentColor`, radius `--radius-label`, font `700 10px/1 var(--font-display)`, uppercase, tracking `.08em`. `__unavailable`: `700 14px/1.3 var(--font-display)`, uppercase, tracking `.06em`, `--color-accent-red`. |
| `.checkout-item__money` | Grid-area money; flex, align-items flex-end, justify-content space-between, gap 16px, `min-width: 0`. `__price-block`: flex column gap 4px, `min-width: 0`; first align start/text left; last align end/text right. `__price-label`: `700 9.5px/1 var(--font-slab)`, uppercase, tracking `.14em`, `--color-ink-soft`. `__unit .checkout-item__unit-amount`: font-size 16px. `__subtotal .checkout-item__subtotal-amount`: `clamp(24px, 2.8vw, 32px)`. `__dash`: `800 20px/1 var(--font-display)`, `--color-ink-soft`. `@media (min-width: 720px)`: money justify-content flex-end; price-block align end/text right. |
| `.checkout-note` | `min-width: 0; border: 2px solid var(--color-ink); background: var(--color-paper-light); box-shadow: 6px 6px 0 var(--color-ink);`. `@media (min-width: 1000px)`: `position: sticky; top: 20px;`. `__head`: flex space-between align center gap 12px, padding `10px 16px`, background `--color-label-dark`, color `--color-label-text`, `transform-origin: left center`. `__kicker`: `700 10px/1 var(--font-slab)`, uppercase, tracking `.18em`, `--color-accent-yellow`. `__brand`: `700 11px/1 var(--font-display)`, uppercase, tracking `.16em`. `__body`: flex column gap 16px, padding `clamp(20px, 3vw, 28px)`. |
| `.checkout-ship-to` | flex column gap 2px; padding `12px 14px`; border `2px dashed rgba(27, 27, 27, 0.35)`; background `--color-paper`. `__label`: `700 9.5px/1 var(--font-slab)`, uppercase, tracking `.14em`, `--color-ink-soft`. `__name`: `800 20px/1 var(--font-display)`, uppercase, tracking `.01em`, `--color-ink`, `overflow-wrap: anywhere`. `__city`: `500 13px/1.4 var(--font-ui)`, `--color-ink-soft`, `overflow-wrap: anywhere`. |
| `.checkout-totals` | `dl` grid gap 10px margin 0. `__row`: flex baseline space-between gap 12px, font `500 14px/1.4 var(--font-ui)`, `--color-ink-soft`; `dd` color `--color-ink`, weight 700, text-align right. `.checkout-totals .checkout-totals__amount`: font-size 18px. `__rule`: height 0, margin 0, `border-top: 2px dashed rgba(27, 27, 27, 0.35)`. |
| `.checkout-note__ticket` | Padding `14px 16px 16px`; border `2px solid var(--color-ink)`; background `--color-accent-yellow`; box-shadow `5px 5px 0 var(--color-ink)`; `transform-origin: center`. `__ticket-label`: block, `700 10px/1 var(--font-slab)`, uppercase, tracking `.16em`, `--color-ink`. `__price`: margin-top 8px, color `--color-ink`, font-size `clamp(32px, 4.4vw, 50px)`. `__hint`: `400 12.5px/1.45 var(--font-ui)`, `--color-ink-soft`. |
| `.checkout-cta` | Tombol submit. `display: flex; align-items: center; justify-content: center; width: 100%; min-height: 52px; padding: 14px 20px; border: 2px solid var(--color-ink); background: var(--color-label-dark); color: var(--color-label-text); font: 700 16px/1 var(--font-display); text-align: center; text-transform: uppercase; letter-spacing: .1em; box-shadow: 4px 4px 0 var(--color-ink); transition: transform var(--dur-fast) var(--ease-out), box-shadow var(--dur-fast) var(--ease-out), background-color var(--dur-fast) var(--ease-out);`. `@media (hover: hover)`: hover background `--color-ink`, `translate(-1px, -1px)`, shadow `6px 6px 0 var(--color-ink)`. Active: `translate(1px, 1px)`, shadow `2px 2px 0 var(--color-ink)`. `:disabled`/`[aria-busy="true"]`: `cursor: progress; opacity: 0.75; transform: none; box-shadow: 2px 2px 0 var(--color-ink);`. |
| `.checkout-note__back` | `display: flex; align-items: center; justify-content: center; min-height: 44px; color: var(--color-ink-soft); font: 600 13px/1.4 var(--font-ui); text-align: center; text-decoration: underline; text-underline-offset: 3px;`; hover `--color-ink`. |
| Fokus & sentuh | Ikut `:focus-visible` global `base.css`; jangan hapus outline. Untuk radio tersembunyi, outline digambar di `.checkout-address__body` via `:focus-visible +`. Semua tombol/tautan/radio area sentuh ≥ 44 px. Jangan pakai `overflow-x: hidden` untuk menutupi bug. |

**Motion (wajib; total ≤ ±0,62 detik; tanpa loop):**

| Elemen | Animasi | Durasi/delay |
|---|---|---|
| `.checkout-head` | naik 10 px + fade (`checkout-rise`) | 300 ms / 0 |
| `.checkout-steps` | `scaleX(0)` → 1, origin kiri (`checkout-bar-in`) | 300 ms / 60 ms |
| `.checkout-panel` | naik 10 px + fade (`checkout-rise`) | 300 ms / 100 ms |
| `.checkout-panel + .checkout-panel` | delay tambahan | 300 ms / 140 ms |
| `.checkout-item` | naik 10 px + fade (`checkout-rise`) | 300 ms / `calc(160ms + var(--checkout-index, 0) * 40ms)` |
| `.checkout-note` | naik 10 px + fade (`checkout-rise`) | 320 ms / 160 ms |
| `.checkout-note__head` | `scaleX(0)` → 1, origin kiri (`checkout-bar-in`) | 320 ms / 200 ms |
| `.checkout-note__ticket` | naik 8 px + rotate(-2° → 0) + fade (`checkout-tag-in`) | 360 ms / 240 ms |
| `.checkout-ship-to.is-updated .checkout-ship-to__name` | fade + naik 3 px (`checkout-tick`, dipicu JS saat alamat berubah) | 200 ms / 0 |
| Tombol & kartu alamat | hover/active transform + bayangan | 180 ms |

`--checkout-index` diisi Blade dengan `{{ min($loop->index, 5) }}`. Semua keyframe memakai `var(--ease-out)` dan hanya `transform`/`opacity`. Keyframe yang dipakai: `checkout-rise`, `checkout-bar-in`, `checkout-tag-in`, `checkout-tick` (tepat 4). Tidak boleh ada animasi infinite/parallax/`backdrop-filter`/animasi `height`/`top`/`filter` berulang. Di paling akhir `checkout.css` tambahkan satu blok `@media (prefers-reduced-motion: reduce)` yang mematikan semua `animation: none`, mereduksi transisi ke warna/latar, dan `transform: none` untuk tombol/kartu alamat; sisakan perubahan warna/opasitas.

## 5. Kontrak

### 5.1 Database
Tidak ada perubahan skema, migration, seeder, atau factory.

### 5.2 Endpoint (tidak berubah)
| Method | URI | Nama route | Handler | Hasil |
|---|---|---|---|---|
| GET | `/checkout` | `checkout.index` | `CheckoutController@index` | 200 HTML halaman checkout; guest → redirect `/login`; keranjang kosong → redirect `/cart` flash error; tanpa alamat → redirect `/addresses/create` flash error |
| POST | `/checkout` | `checkout.store` | `CheckoutController@store` | 302 ke `/orders/{order_number}` flash `success` `Pesanan berhasil dibuat.`; validasi gagal → 302 balik dengan error `address_id`; `EmptyCartException` → 302 `/cart` flash error; `OutOfStockException` → 302 `/checkout` flash error |

Request `POST /checkout` (form-urlencoded, dari halaman checkout):
- `_token` (CSRF, wajib, `@csrf`), `address_id`: integer, required, harus milik user yang login (divalidasi `StoreCheckoutRequest`). Tidak ada field lain yang dikirim.

Error:
- Validasi gagal / `OutOfStockException`: redirect balik dengan error bag/flash; ditampilkan `partials.errors`/`partials.flash` di `layouts.shop` (jangan duplikasi di view).
- Alamat milik user lain: error validasi `address_id` (bukan 404, karena Rule exists user-scoped).
- CSRF gagal: 419 framework.
- Tidak ada respons JSON/API baru.

### 5.3 Kontrak Data View
Variabel dari controller (tidak berubah): `$items` (Collection `CartItem` dengan `variant.product.primaryImage` eager-loaded, urut `id`), `$addresses` (Collection `Address` urut default desc lalu id asc, dijamin tidak kosong), `$subtotal` (int), `$shippingCost` (int), `$total` (int), `$selectedAddressId` (int).

Turunan yang dihitung di Blade (jangan di controller):
```php
$itemCount = (int) $items->sum('quantity');

$activeAddressId = (int) old('address_id', $selectedAddressId);
$activeAddress = $addresses->firstWhere('id', $activeAddressId);
if ($activeAddress === null) {
    $activeAddress = $addresses->first();
    $activeAddressId = (int) $activeAddress->id;
}

$hasItemIssue = false;
foreach ($items as $checkItem) {
    $checkVariant = $checkItem->variant;
    $checkProduct = $checkVariant ? $checkVariant->product : null;

    if (
        $checkVariant === null ||
        $checkProduct === null ||
        ! $checkVariant->is_active ||
        ! $checkProduct->is_active ||
        $checkItem->quantity > $checkVariant->stock
    ) {
        $hasItemIssue = true;
        break;
    }
}
```

### 5.4 Kontrak UI & Data Attribute
- Aset: `public/css/checkout.css` via `@push('styles')`; `public/js/checkout.js` via `@push('scripts')` dengan `defer`. Halaman lain tidak memuat keduanya.
- Root: `<div class="checkout-page" data-checkout-page>`.
- Form: `<form method="POST" action="{{ route('checkout.store') }}" class="checkout-layout" data-checkout-form>` + `@csrf`; wajib membungkus kolom kiri dan aside agar tombol submit di aside mengirim form.
- Radio alamat: `<input class="checkout-address__input" type="radio" name="address_id" value="{{ $address->id }}" data-checkout-address-input data-recipient="{{ $address->recipient_name }}" data-city="{{ $address->city }}" @if ($activeAddressId === (int) $address->id) checked @endif>`; input berada langsung sebelum `<span class="checkout-address__body">` di dalam `<label class="checkout-address">`; tepat satu radio `checked`.
- Ringkasan alamat di nota: container `[data-checkout-ship-to]` dengan `aria-live="polite"`; nama `[data-checkout-recipient]` berisi `{{ $activeAddress->recipient_name }}`; kota `[data-checkout-city]` berisi `{{ $activeAddress->city }}`.
- Submit: `<button type="submit" class="checkout-cta" data-checkout-submit><span data-checkout-submit-label>Buat Pesanan</span></button>`.
- Item: `<li class="checkout-item ..." data-checkout-item style="--checkout-index: {{ min($loop->index, 5) }}">`; thumbnail: selalu `@include('products._tee', ['tone' => 'silver', 'class' => 'checkout-thumb__tee'])`; bila `$product && $product->primaryImage` tambah `<img class="checkout-thumb__img" src="{{ Storage::url($product->primaryImage->image_path) }}" alt="Foto {{ $product->name }}" width="80" height="80" loading="lazy" decoding="async" onerror="this.hidden = true">`.
- Harga: semua nominal tampil memakai `@include('products._price', ['price' => ..., 'class' => '...'])`; item tanpa produk/nonaktif menampilkan `—` dan tidak menambah nominal. Varian wajib memuat substring utuh `{{ $variant->size }} / {{ $variant->color }}`.
- Tidak memakai `@vite`, Tailwind utility lama (`min-w-full`, `rounded-lg bg-white`, `text-gray-*`, `grid-cols-*`, `space-y-*`, `rounded-md`, `shadow-sm`), atau komponen Breeze.
- Aksesibilitas: `<fieldset class="checkout-addresses">` + `<legend class="visually-hidden">Pilih alamat pengiriman</legend>`; `<ol class="checkout-steps" aria-label="Langkah checkout">`; langkah aktif `aria-current="step"`; breadcrumb aktif `aria-current="page"`; radio tersembunyi tidak `display: none`; `:focus-visible` tidak dihapus.

## 6. Daftar Task

### T1 — Preflight (prasyarat: tidak ada)
**File:** tidak ada perubahan.

**Langkah**
1. `git status --short`; catat file kotor sebelumnya (PLAN-01..04 + AGENTS/CHECKPOINT/docs) dan jangan menyentuhnya.
2. `php artisan test`; catat baseline. Harapkan **155 passed**; bila berbeda, catat angka aktual dan hentikan bila ada tes merah.
3. Baca ulang: `app/Http/Controllers/CheckoutController.php`, `app/Services/CheckoutService.php`, `app/Http/Requests/StoreCheckoutRequest.php`, `resources/views/checkout/index.blade.php`, `resources/views/layouts/shop.blade.php`, `resources/views/products/_price.blade.php`, `resources/views/products/_tee.blade.php`, `public/css/base.css`, `public/css/cart.css`, `public/css/address-book.css` (bagian stepper/panel/kartu/motion), `public/js/address-create.js`, `tests/Feature/CheckoutTest.php`, `tests/Feature/CartPageFrontendTest.php`, `tests/Feature/AddressPagesFrontendTest.php`.
4. Pastikan `layouts/shop.blade.php` sudah punya `@stack('styles')` (baris 16) dan `@stack('scripts')` (baris 74); jangan menambah/mengubah layout.
5. Konfirmasi tidak ada selector `.checkout-` di `public/css/*.css` dan `resources/views/checkout/index.blade.php` belum dimodifikasi (tidak ada di `git status`).

**Edge case:** bila baseline bukan 155, gunakan angka aktual sebagai acuan; jangan mengubah tes lama.
**Kriteria selesai:** baseline tercatat; tidak ada file berubah.
**Verifikasi:** `php artisan test` → `Tests: 155 passed` (atau baseline aktual yang dicatat). **Risiko:** rendah.

### T2 — CSS kerangka, header, stepper, layout, panel, kartu alamat (prasyarat: T1)
**File:** `public/css/checkout.css` [BARU] (bagian 1).

**Langkah**
1. Buat `public/css/checkout.css` dengan komentar pembuka `/* Halaman checkout - kerangka, header, langkah, panel, alamat */`.
2. Implementasikan selector: `.checkout-page`, `.checkout-crumbs` (+ `__sep`, `__current`, area sentuh `a::after`), `.checkout-head` (+ `__kicker`, `__title`, `__copy`), `.checkout-steps`, `.checkout-step` (+ `--done`, `--current`, `__num`, media 480px), `.checkout-layout`, `.checkout-main`, `.checkout-panel` (+ `__head`, `__title`, `__count`, `__link`), `.checkout-addresses`, `.checkout-address` (+ `__input`, `__body`, `__top`, `__label`, `__badge`, `__pick`, `__recipient`, `__phone`, `__line`).
3. Terapkan nilai persis tabel Spesifikasi layout & CSS. Hanya token `base.css` + `rgba(...)`; tanpa hex mentah; tanpa `overflow-x`; tanpa `!important`.
4. Pastikan state terpilih memakai sibling selector `.checkout-address__input:checked + .checkout-address__body` dan fokus memakai `.checkout-address__input:focus-visible + .checkout-address__body`; input radio tidak `display: none`.
5. Jangan sentuh `base.css`, `storefront.css`, `cart.css`, atau `address-book.css`.

**Edge case:** 320 px: label alamat panjang wrap; badge + label boleh turun baris; kartu tetap di dalam panel; radio 1×1 px tetap bisa difokus keyboard; `@media (hover: hover)` mencegah hover menempel di layar sentuh; `fieldset` tidak menambah border default.
**Kriteria selesai:** CSS bagian 1 valid dan ter-scope `.checkout-`; tanpa hex/overflow-x.
**Verifikasi:** `(Select-String -Path public\css\checkout.css -Pattern '\{' -AllMatches).Matches.Count` dan `'\}'` menghasilkan jumlah sama; `Select-String -Path public\css\checkout.css -Pattern '#[0-9A-Fa-f]{3,8}\b|overflow-x|@import'` → tidak ada hasil; `Select-String -Path public\css\checkout.css -Pattern 'checkout-address__input:focus-visible'` → ≥1 hasil. **Risiko:** sedang.

### T3 — CSS item, alert, nota, tiket, tombol, motion, reduced-motion (prasyarat: T2)
**File:** `public/css/checkout.css` (lanjutan).

**Langkah**
1. Tambahkan komentar `/* Item keranjang + peringatan */` lalu implementasikan `.checkout-alert`, `.checkout-items`, `.checkout-item` (+ `--unavailable`), `.checkout-thumb` (+ `__tee`, `__img`, `[hidden]`), `.checkout-item__info` (+ `__name`, `__variant`, `__sku`, `__qty`, `__stock`, `is-warning`, `is-empty`, `__stock-flag`, `__unavailable`), `.checkout-item__money` (+ `__price-block`, `__price-label`, `__unit-amount`, `__subtotal-amount`, `__dash`), media 720px.
2. Tambahkan komentar `/* Nota pesanan + tiket + tombol + motion */` lalu implementasikan `.checkout-note` (+ sticky ≥1000px, `__head`, `__kicker`, `__brand`, `__body`), `.checkout-ship-to` (+ `__label`, `__name`, `__city`), `.checkout-totals` (+ `__row`, `.checkout-totals .checkout-totals__amount`, `__rule`), `.checkout-note__ticket` (+ `__ticket-label`, `__price`, `__hint`), `.checkout-cta` (+ hover dalam `@media (hover: hover)`, `:active`, `:disabled`/`[aria-busy="true"]`), `.checkout-note__back`.
3. Tambahkan keyframe `@keyframes checkout-rise`, `checkout-bar-in`, `checkout-tag-in`, `checkout-tick` dan pasang animasi sesuai tabel Motion. `--checkout-index` dibaca dari style inline Blade.
4. Tambahkan satu blok `@media (prefers-reduced-motion: reduce)` di paling akhir file: matikan semua animasi (`animation: none`), reduksi transisi tombol/kartu ke warna/latar, dan `transform: none` untuk `.checkout-cta` hover/active, `.checkout-address:hover .checkout-address__body`, `.checkout-address__input:checked + .checkout-address__body`.
5. Pastikan tidak ada `!important`, hex mentah, `overflow-x`, animasi infinite, atau selector di luar prefix `.checkout` (kecuali `from`/`to`/persen di keyframes dan `@media`/`@keyframes`).

**Edge case:** total jutaan tetap di dalam tiket (font clamp, jangan overflow); daftar item banyak tidak memotong aside sticky (parent `align-items: start`); box-shadow tiket tidak membuat overflow horizontal di 320 px (beri ruang padding halaman dari layout existing); state `is-updated` hanya menganimasikan nama penerima; `prefers-reduced-motion` tidak menghapus outline fokus.
**Kriteria selesai:** CSS lengkap; 4 keyframe; reduced motion di akhir; selector ter-scope.
**Verifikasi:** `Select-String -Path public\css\checkout.css -Pattern '@keyframes\s+checkout-'` → 4 hasil; `Select-String -Path public\css\checkout.css -Pattern 'prefers-reduced-motion'` → 1 hasil dan berada di akhir file; jumlah `{` = `}`; `Select-String -Path public\css\checkout.css -Pattern '!important|#[0-9A-Fa-f]{3,8}\b|overflow-x'` → tidak ada hasil. **Risiko:** sedang.

### T4 — Tulis ulang halaman checkout (prasyarat: T3)
**File:** `resources/views/checkout/index.blade.php` (ganti seluruh isi).

**Langkah**
1. `@extends('layouts.shop')`; `@section('title', 'Checkout — Toko Baju Online')`; `@push('styles')` berisi `<link rel="stylesheet" href="{{ asset('css/checkout.css') }}">`; `@section('content')`; di akhir `@push('scripts')` berisi `<script src="{{ asset('js/checkout.js') }}" defer></script>`.
2. Di awal section hitung `$itemCount`, `$activeAddressId`, `$activeAddress`, `$hasItemIssue` persis blok Kontrak Data View. Jangan pakai `?->` atau `match`.
3. Render `<div class="checkout-page" data-checkout-page>` berisi:
   - `<nav class="checkout-crumbs" aria-label="Jejak halaman">`: Beranda (`home`), sep, Keranjang (`cart.index`), sep, `Checkout` aktif `aria-current="page"` class `checkout-crumbs__current`.
   - `<header class="checkout-head">`: kicker `Meja kasir`, `<h1 class="checkout-head__title" id="checkout-title">Checkout</h1>`, copy.
   - `<ol class="checkout-steps" aria-label="Langkah checkout">`: 3 `<li class="checkout-step">`; langkah 1 & 2 class `checkout-step--done` dengan `<span class="checkout-step__num" aria-hidden="true">1/2</span><a href="...">Keranjang/Alamat</a>`; langkah 3 class `checkout-step--current" aria-current="step"` dengan nomor 3 dan `<span>Checkout</span>`.
4. Form:
```blade
<form method="POST" action="{{ route('checkout.store') }}" class="checkout-layout" data-checkout-form>
    @csrf

    <div class="checkout-main">
        {{-- panel alamat, lalu panel item --}}
    </div>

    <aside class="checkout-note" aria-labelledby="checkout-note-title">
        {{-- nota --}}
    </aside>
</form>
```
5. Panel alamat: `.checkout-panel` dengan `.checkout-panel__head` (h2 id `checkout-address-title` teks `Alamat pengiriman`, tautan `.checkout-panel__link` ke `addresses.index` teks `Kelola alamat`), lalu `<fieldset class="checkout-addresses"><legend class="visually-hidden">Pilih alamat pengiriman</legend>`. Loop `@foreach ($addresses as $address)` render `<label class="checkout-address">` + radio persis Kontrak UI (`data-*`, `checked` memakai `$activeAddressId`) + `<span class="checkout-address__body">` berisi `__top` (`__label` + `__badge Default` bila `$address->is_default`), `__pick` (`aria-hidden="true"`), `__recipient`, `__phone`, dua `__line` (alamat jalan; lalu `{{ $address->district ? $address->district.', ' : '' }}{{ $address->city }}, {{ $address->province }} {{ $address->postal_code }}`).
6. Panel item: `.checkout-panel` dengan head h2 id `checkout-items-title` teks `Ringkasan keranjang` + `<p class="checkout-panel__count">{{ $itemCount }} item</p>`. Bila `$hasItemIssue`, render `<p class="checkout-alert" role="status">Ada item yang perlu diperbaiki di keranjang. <a href="{{ route('cart.index') }}">Perbaiki di keranjang</a></p>`. Lalu `<ul class="checkout-items">`:
   - Di awal loop:
```blade
@php
    $variant = $item->variant;
    $product = $variant ? $variant->product : null;
    $isUnavailable = $product === null || ! $product->is_active || ($variant !== null && ! $variant->is_active);
    $price = $product ? $product->price : 0;
    $lineTotal = $product ? $price * $item->quantity : 0;
    $stock = $variant ? $variant->stock : 0;
    $outOfStock = $variant !== null && $stock === 0;
    $lowStock = $variant !== null && $stock > 0 && $item->quantity > $stock;
@endphp
```
   - `<li class="checkout-item {{ $isUnavailable ? 'checkout-item--unavailable' : '' }}" data-checkout-item style="--checkout-index: {{ min($loop->index, 5) }}">`.
   - Thumbnail `.checkout-thumb` selalu `_tee` tone `silver` + `img` opsional persis Kontrak UI.
   - Info: bila `$isUnavailable`, `<p class="checkout-item__unavailable">Produk tidak tersedia</p>`; selain itu `<p class="checkout-item__name">{{ $product->name }}</p>`. Bila `$variant`: varian + SKU, `Jumlah: {{ $item->quantity }}`, dan stok + flag (`is-empty`/`Stok habis` bila `$outOfStock`, `is-warning`/`Stok kurang` bila `$lowStock`).
   - Money: bila `$isUnavailable`, dua blok label `Harga satuan`/`Subtotal` dengan `<span class="checkout-item__dash" aria-hidden="true">—</span>`; selain itu `_price` unit (class `checkout-item__unit-amount`) + `_price` baris (`$lineTotal`, class `checkout-item__subtotal-amount`).
7. Aside `.checkout-note`: head (kicker `Ringkasan nota`, brand `Toko Baju`); body: `<h2 id="checkout-note-title" class="visually-hidden">Ringkasan pesanan</h2>`, blok `[data-checkout-ship-to]` dengan `aria-live="polite"` (label `Dikirim ke`, nama `[data-checkout-recipient]` = `$activeAddress->recipient_name`, kota `[data-checkout-city]` = `$activeAddress->city`), `<dl class="checkout-totals">` baris `Subtotal` dan `Ongkir` memakai `_price` class `checkout-totals__amount`, `.checkout-totals__rule`, tiket `.checkout-note__ticket` (label `Total` + `_price` `$total` class `checkout-note__price`), hint, tombol `Buat Pesanan` persis Kontrak UI, tautan `.checkout-note__back` ke `cart.index`.
8. Jangan memakai utility Tailwind/Breeze, jangan menambah partial flash/errors, jangan mengubah action/method/nama field, jangan menyentuh file di luar cakupan.

**Edge case:** `$product` null (soft-deleted) → tidak akses `primaryImage`/`name`; `$variant` null → tidak render baris varian/stok, item unavailable; `old('address_id')` berisi ID alamat user lain → fallback ke default/pertama dan tepat satu radio checked; `old('address_id')` valid → alamat itu yang checked dan tampil di `Dikirim ke`; `$addresses` kosong tidak mungkin karena controller redirect; `$primaryImage` null aman; `district` null tidak menghasilkan koma di depan; harga/test lama `Rp 200.000`, `Rp 15.000`, `Rp 215.000` tetap ada lewat `aria-label` `_price`; nama `Kemeja Checkout` tetap tampil; `CheckoutTest` tetap hijau.
**Kriteria selesai:** halaman merender struktur retro; seluruh kontrak form/radio/harga/tautan sesuai; teks copy final tampil; tidak ada utility Tailwind lama.
**Verifikasi:** `php artisan test --filter=CheckoutTest` → `Tests: 10 passed`; `Select-String -Path resources\views\checkout\index.blade.php -Pattern 'rounded-lg|text-gray-|min-w-full|bg-white|@vite'` → tidak ada hasil. **Risiko:** sedang.

### T5 — JS progressive enhancement (prasyarat: T4)
**File:** `public/js/checkout.js` [BARU].

**Langkah**
1. Tulis IIFE ES5 `(function () { "use strict"; ... })();` tanpa library, tanpa `console.log`, tanpa `fetch`/`XMLHttpRequest`, tanpa `=>`/`const`/`let`.
2. Ambil `var page = document.querySelector("[data-checkout-page]"); if (!page) { return; }`. Deteksi `var reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;`.
3. Perubahan alamat: ambil `recipientEl = page.querySelector("[data-checkout-recipient]")`, `cityEl = page.querySelector("[data-checkout-city]")`, `shipTo = page.querySelector("[data-checkout-ship-to]")`, `radios = page.querySelectorAll("[data-checkout-address-input]")`. Untuk setiap radio, pasang listener `change`; bila `this.checked`, set `recipientEl.textContent = this.getAttribute("data-recipient") || ""`, `cityEl.textContent = this.getAttribute("data-city") || ""`; bila `shipTo && !reduceMotion`, reset dan pasang class `is-updated` (hapus → baca `void shipTo.offsetWidth` → tambah). Jangan gunakan `innerHTML`. Jangan memicu animasi saat halaman pertama dimuat (listener hanya di event `change`).
4. Submit guard: ambil `form = page.querySelector("[data-checkout-form]")`; bila ada, ikuti pola `address-create.js`:
```js
var submit = form.querySelector("[data-checkout-submit]");
var submitLabel = form.querySelector("[data-checkout-submit-label]");
var defaultLabel = submitLabel ? submitLabel.textContent : "";
var submitting = false;

form.addEventListener("submit", function (event) {
  if (submitting) {
    event.preventDefault();
    return;
  }
  submitting = true;
  form.classList.add("is-submitting");
  if (submit) {
    submit.setAttribute("aria-busy", "true");
  }
  if (submitLabel) {
    submitLabel.textContent = "Memproses pesanan...";
  }
  window.setTimeout(function () {
    if (submit) {
      submit.disabled = true;
    }
  }, 0);
});

window.addEventListener("pageshow", function (event) {
  if (!event.persisted) {
    return;
  }
  submitting = false;
  form.classList.remove("is-submitting");
  if (submit) {
    submit.disabled = false;
    submit.removeAttribute("aria-busy");
  }
  if (submitLabel) {
    submitLabel.textContent = defaultLabel;
  }
});
```
5. Jangan mengubah perilaku radio native (tidak `preventDefault` pada `change`); tanpa JS kartu terpilih tetap terlihat lewat CSS dan form tetap bisa disubmit; jangan mengikat event ke halaman lain.
6. Pastikan atribut `data-checkout-*` yang dibaca JS sama persis dengan Kontrak UI/T4.

**Edge case:** halaman tanpa root `[data-checkout-page]` → script berhenti; alamat diganti cepat berkali-kali → `textContent` mengikuti pilihan terakhir dan animasi tick diputar ulang; `data-recipient`/`data-city` kosong → string kosong; klik submit dua kali → hanya satu submit; back/forward cache → tombol aktif kembali; JS mati → semua tetap jalan; `prefers-reduced-motion` → tidak ada class/animasi tick.
**Kriteria selesai:** `node --check` lolos; ringkasan alamat berubah saat radio diganti; submit guard bekerja; ES5.
**Verifikasi:** `node --check public\js\checkout.js` → exit 0 tanpa output. **Risiko:** sedang.

### T6 — Tes fitur halaman checkout (prasyarat: T4, T5)
**File:** `tests/Feature/CheckoutPageFrontendTest.php` [BARU].

**Langkah**
1. Siapkan `use RefreshDatabase;`; `setUp()` memanggil `parent::setUp()`, `Cache::flush()`, `DB::flushQueryLog()`. Salin helper `customer()`, `makeVariant(array $variantAttributes = [], array $productAttributes = [])`, `addCartItem(User $user, ProductVariant $variant, int $quantity)` dari `tests/Feature/CartPageFrontendTest.php`; tambah helper `addressFor(User $user, array $overrides = [])` memakai `Address::factory()->create(array_merge(['user_id' => $user->id], $overrides))`. Pastikan `variant` default `stock => 10`, `is_active => true`.
2. Buat 6 tes:
   - `test_checkout_page_renders_retro_cashier_layout_and_assets`: customer + alamat default + item qty 2 (`Kemeja Checkout`, harga 100000), `config(['shop.flat_shipping_cost' => 15000])`; `GET checkout.index` 200; lihat `checkout-page`, `data-checkout-page`, `checkout-layout`, `checkout-panel`, `checkout-note`, `checkout-steps`, `Meja kasir`, `Alamat pengiriman`, `Ringkasan keranjang`, `Ringkasan nota`, `Dikirim ke`, `Buat Pesanan`, `Kembali ke Keranjang`, `Kelola alamat`, `Default`, `aria-current="step"`, `data-checkout-form`, `data-checkout-address-input`, `data-checkout-recipient`, `data-checkout-city`, `data-checkout-submit`, `data-checkout-submit-label`, `css/checkout.css`, `js/checkout.js`, `action="'.e(route('checkout.store')).'"`, `href="'.e(route('addresses.index')).'"`, `href="'.e(route('cart.index')).'"`; `assertDontSee('rounded-lg bg-white')`, `assertDontSee('text-gray-')`, `assertDontSee('min-w-full')`.
   - `test_checkout_page_form_contract_and_address_selection`: customer + dua alamat (`Rumah` default, `Kantor`); item; `GET checkout.index` → lihat `name="_token"`, `name="address_id"`, `value="{$default->id}"`; regex input checked untuk default: `assertMatchesRegularExpression('/<input[^>]*value="'.$default->id.'"[^>]*checked[^>]*>/', $response->getContent())`; lihat nama penerima default di `[data-checkout-recipient]` area. `GET checkout.index?address={$second->id}` → `assertViewHas('selectedAddressId', $second->id)`, regex checked untuk second, lihat nama penerima second. Lalu `from(route('checkout.index'))->post(route('checkout.store'), ['address_id' => $otherAddress->id])` (alamat user lain) → `assertSessionHasErrors('address_id')`; `GET checkout.index` (membawa old input invalid) → tetap 200, nama penerima default kembali tampil, regex checked untuk default (old input invalid di-clamp ke alamat valid pertama/default).
   - `test_checkout_page_shows_item_totals_and_address_formatting`: `config(['shop.flat_shipping_cost' => 15000])`; alamat `district => null`, `city => 'Semarang'`, `province => 'Jawa Tengah'`, `postal_code => '50263'`, `address_line => 'Jl. Setiabudi No. 10'`; variant `size => 'M'`, `color => 'Hitam'`, `sku => 'CHK-TEST-1'`, `stock => 10`; product `name => 'Kemeja Checkout'`, `price => 100000`; cart qty 2; `GET checkout.index` 200; lihat `Kemeja Checkout`, `M / Hitam`, `CHK-TEST-1`, `Jumlah: 2`, `Stok: 10`, `2 item`, `Rp 100.000`, `Rp 200.000`, `Rp 15.000`, `Rp 215.000`, `Jl. Setiabudi No. 10`, `Semarang, Jawa Tengah 50263`; `assertDontSee(', Semarang, Jawa Tengah 50263')`.
   - `test_checkout_page_renders_thumbnail_fallback_unavailable_item_and_stock_alert`: produk A + `ProductImage` primary `products/kaos-a.jpg` (`is_primary => true`, `sort_order => 0`), qty 1; produk B tanpa gambar qty 1; produk C di-soft-delete setelah item dibuat qty 1; produk D `stock => 1`, cart qty 2; `GET checkout.index` 200; lihat `checkout-thumb__img`, `kaos-a.jpg`, `onerror="this.hidden = true"`, `checkout-thumb__tee`, `Produk tidak tersedia`, `checkout-item--unavailable`, `checkout-alert`, `Ada item yang perlu diperbaiki di keranjang.`, `Perbaiki di keranjang`, `Stok kurang`.
   - `test_checkout_page_eager_loads_primary_images_without_n_plus_one`: 2 item dari 2 produk berbeda, masing-masing punya primary image; `DB::flushQueryLog(); DB::enableQueryLog();`; `GET checkout.index` 200; hitung query yang mengandung `from "product_images"`, `from "product_variants"`, `from "products"` → masing-masing tepat 1.
   - `test_checkout_assets_follow_static_retro_rules`: baca `public/css/checkout.css` dan `public/js/checkout.js` via `file_get_contents(public_path(...))`; CSS: hapus komentar lalu `assertDoesNotMatchRegularExpression('/#[0-9A-Fa-f]{3,8}\b/', $css)`, `assertStringNotContainsString('@import', $css)`, `assertStringNotContainsString('overflow-x', $css)`, `assertStringNotContainsString('!important', substr($css, 0, $motionStart))`, tepat 1 `prefers-reduced-motion` dan blok terakhir (`/@media \(prefers-reduced-motion: reduce\)\s*\{.*\}\s*$/s`), 4 keyframe `checkout-*` (`rise`, `bar-in`, `tag-in`, `tick`), semua selector diawali `.checkout` (lewati `@...` dan `from|to|\d+(\.\d+)?%`); reduced block memuat `animation: none;`, `transition:`, `transform: none;`. JS: `(function () {`, `"use strict";`, tidak ada `=>`, `const `, `let `, `fetch(`, `XMLHttpRequest`, `console.`; memuat `data-checkout-page`, `data-checkout-address-input`, `data-checkout-recipient`, `data-checkout-city`, `data-checkout-submit`, `data-checkout-submit-label`, `form.addEventListener("submit"`, `event.preventDefault()`, `pageshow`, `is-updated`.
3. Jangan mengubah `CheckoutTest` atau tes lain. Jangan assert pesan validasi bahasa Inggris.
4. Perhatikan `preventLazyLoading`: jangan akses relasi di tes tanpa eager load; `Storage::url` tidak butuh file fisik.

**Edge case:** `old('address_id')` invalid dari POST dengan alamat user lain → fallback ke alamat valid; data alamat factory `district` default terisi (set null eksplisit untuk tes format); produk soft-delete dilakukan setelah `addCartItem`; query log SQLite memakai `from "product_images"`; `ProductImage::factory()` tersedia (dipakai `CartPageFrontendTest`); regex checked hanya cocok pada tag `<input>` (tidak ada `>` di atribut).
**Kriteria selesai:** 6 tes baru lulus; `CheckoutTest` tetap 10 lulus; total suite 161 passed (bila baseline 155).
**Verifikasi:** `php artisan test --filter=CheckoutPageFrontendTest` → `Tests: 6 passed`; `php artisan test --filter=CheckoutTest` → `Tests: 10 passed`; `php artisan test` → `Tests: 161 passed`. **Risiko:** rendah.

### T7 — QA manual dan pemeriksaan regresi (prasyarat: T6)
**File:** tidak ada perubahan kode (kecuali perbaikan bug yang ditemukan, tetap dalam file cakupan T2–T6).

**Langkah**
1. `php artisan serve`; login `customer@example.com` / `password`; pastikan punya alamat; tambah item ke keranjang; buka `http://127.0.0.1:8000/checkout`.
2. Cek lebar 320, 360, 390, 768, 1024, 1440 px; di console: `document.documentElement.scrollWidth <= window.innerWidth` → `true` di semua lebar; kolom kiri/kanan berdampingan di ≥1000 px, menumpuk di bawahnya; aside sticky dan tidak terpotong saat daftar item panjang.
3. Cek kartu alamat: default terpilih + badge `Default`; klik kartu lain → radio berpindah, kartu terpilih terangkat/bayangan, blok `Dikirim ke` di nota berubah nama + kota dengan animasi tick halus; `Kelola alamat` membuka halaman alamat (tidak diubah).
4. Cek item: thumbnail tampil/fallback kaos SVG saat file gambar hilang (tidak ada ikon rusak); nama/alamat panjang wrap; `Jumlah`, `Stok`, harga satuan, subtotal, subtotal nota, ongkir, total tiket terbaca benar dan konsisten dengan DB.
5. Cek state bermasalah: buat qty > stok atau produk nonaktif/soft-delete di keranjang → halaman checkout menampilkan alert + flag `Stok kurang`/`Stok habis`/`Produk tidak tersedia`; submit tetap ditolak server dengan flash error dan stok/order tidak berubah.
6. Cek submit: klik `Buat Pesanan` → tombol `aria-busy="true"`, label `Memproses pesanan...`, klik ganda tidak mengirim dua order; sukses → redirect detail pesanan dengan flash sukses; keranjang kosong; stok berkurang. Uji validasi gagal (hapus alamat di tab lain sebelum submit) → kembali ke checkout dengan error, radio tetap memilih tepat satu alamat valid.
7. Cek keyboard-only: Tab melewati breadcrumb, langkah yang ditautkan, kartu alamat (radio fokus terlihat di body kartu), `Kelola alamat`, `Buat Pesanan`, `Kembali ke Keranjang`; panah atas/bawah mengubah radio; outline oranye terlihat; Enter/Space mengaktifkan tombol/tautan.
8. Nonaktifkan JavaScript: kartu alamat tetap bisa dipilih dan terlihat terpilih; ringkasan `Dikirim ke` tidak berubah saat ganti alamat (tetap alamat awal) tetapi form tetap mengirim `address_id` benar; submit normal; tidak ada error.
9. Emulasi `prefers-reduced-motion: reduce`: tidak ada animasi masuk/tick/transform kartu/tombol; perubahan warna tetap ada.
10. Cek Network: `css/checkout.css`, `js/checkout.js`, `css/base.css`, `css/storefront.css` 200; tidak ada request Vite/Tailwind; tidak ada 404 aset baru.
11. Regresi: guest buka `/checkout` → redirect `/login`; keranjang kosong → redirect `/cart`; tanpa alamat → redirect `/addresses/create`; halaman lain tidak memuat `checkout.css`/`checkout.js`.
12. `git status --short` dan `git diff --name-only`: perubahan hanya pada `resources/views/checkout/index.blade.php`, `public/css/checkout.css`, `public/js/checkout.js`, `tests/Feature/CheckoutPageFrontendTest.php`, dan file rencana ini; file kotor sebelumnya tidak berubah.

**Edge case:** font Google diblokir → fallback `Arial Narrow`/`Georgia`/system UI tetap rapi; zoom 200% → tanpa horizontal scroll; browser evergreen (clamp, grid, custom properties didukung); tombol disabled saat submit tidak memblokir pengiriman; `pageshow` memulihkan tombol saat back.
**Kriteria selesai:** semua pemeriksaan lolos; tidak ada file di luar cakupan berubah.
**Verifikasi:** `git status --short`, `git diff --name-only`, `php artisan test` → `Tests: 161 passed`. **Risiko:** rendah.

## 7. Pengujian Akhir

- **Normal:** login customer → keranjang berisi item → `/checkout` 200; stepper menandai Checkout aktif; kartu alamat default terpilih dan `Dikirim ke` menampilkan penerima default; ganti alamat → blok `Dikirim ke` berubah; daftar item menampilkan thumbnail/fallback, varian, jumlah, stok, harga satuan, subtotal; nota menampilkan subtotal, ongkir flat, tiket total kuning; `Buat Pesanan` membuat order, redirect detail pesanan, keranjang kosong, stok berkurang.
- **Gagal:** `POST /checkout` dengan `address_id` user lain → error validasi `address_id`, halaman kembali memilih tepat satu alamat valid (bukan old input invalid); item stok kurang/produk nonaktif/soft-delete → alert tampil dan submit ditolak `OutOfStockException` dengan flash error, tidak ada order/payment, stok tetap; keranjang kosong saat `GET /checkout` → redirect `/cart`; belum punya alamat → redirect `/addresses/create`; guest → `/login`; CSRF kedaluwarsa → 419 framework; file gambar hilang → fallback `_tee`.
- **Batas:** 320, 360, 390, 768, 1024, 1440 px; zoom 200%; nama produk/alamat/SKU panjang; total jutaan; stok 0; stok 1; banyak item (sticky aside tidak terpotong); alamat banyak (kartu menumpuk rapi); JS mati; `prefers-reduced-motion`; keyboard-only; tombol submit saat `aria-busy`.
- **Regresi:** `php artisan test` → 161 passed (bila baseline 155); `CheckoutTest` 10 passed tidak diubah; `CartTest`, `CartPageFrontendTest`, `AddressPagesFrontendTest`, dll tetap hijau; `layouts/shop.blade.php` tidak berubah; `checkout.css`/`checkout.js` hanya dimuat di `/checkout`.
- **Performa:** tidak ada query baru (`product_images`, `product_variants`, `products` masing-masing 1 query dikunci tes); hanya dua aset statis kecil baru tanpa library/gambar; thumbnail `loading="lazy"`/`decoding="async"` + `width`/`height` mencegah CLS; animasi hanya `transform`/`opacity`, tanpa loop; angka Lighthouse BELUM DIVERIFIKASI dan bukan kriteria blokir.

## 8. Risiko dan Rollback

| Risiko | Dampak | Mitigasi |
|---|---|---|
| CSS `checkout-` bertabrakan dengan CSS lain | Tampilan halaman lain rusak | Semua selector berprefix `.checkout`; `checkout.css` hanya dimuat lewat `@push('styles')` di view checkout; tes statis memeriksa prefix selector. |
| View baru memecah kontrak form/tes lama | Checkout gagal/regresi | Action, method POST, `@csrf`, `name="address_id"`, radio `value`, tombol submit dipertahankan; `_price` menjaga literal `Rp ...`; `CheckoutTest` dijalankan tiap task. |
| `old('address_id')` invalid setelah error validasi | Tidak ada radio terpilih / alamat salah | Clamp `$activeAddressId` ke `$addresses` (fallback alamat pertama/default) dipakai untuk checked dan ringkasan; tes khusus old input invalid. |
| Data relasi lazy-load memicu error di non-production | Halaman 500 | Hanya akses `variant.product.primaryImage` yang sudah eager-loaded; tes query count mengunci; tidak eager load relasi baru. |
| Thumbnail/gambar storage 404 | Ikon rusak | `_tee` dirender di belakang gambar + `onerror="this.hidden = true"`; aturan CSS `[hidden]`; tes fallback. |
| JS submit guard menonaktifkan tombol sebelum form terkirim | Pesanan tidak terkirim | Disable ditunda `window.setTimeout(..., 0)` seperti `address-create.js`; `submitting` per halaman; reset di `pageshow`; tanpa JS form tetap normal. |
| Animasi mengganggu aksesibilitas/performa | Distraksi/lambat | Hanya transform/opacity, total ≤±0,62 s, tanpa loop/backdrop-filter; `prefers-reduced-motion` mematikan animasi/transform; `checkout-tick` dilewati saat reduced motion. |
| Overflow horizontal di 320 px | UI rusak | `min-width: 0`, `overflow-wrap: anywhere`, grid menumpuk, tanpa `overflow-x: hidden`; QA `scrollWidth <= innerWidth` di semua lebar. |
| Mengedit file working tree lama (PLAN-01..04) | Konflik/kehilangan pekerjaan | Hanya sentuh 4 file cakupan (`checkout/index.blade.php`, `checkout.css`, `checkout.js`, `CheckoutPageFrontendTest.php`) + file plan ini; layout dan file kotor lain tidak disentuh; rollback memakai path eksplisit. |

**Rollback:** hapus `public/css/checkout.css`, `public/js/checkout.js`, `tests/Feature/CheckoutPageFrontendTest.php`; kembalikan view lama dengan `git checkout -- resources/views/checkout/index.blade.php` (hanya path ini; jangan `git checkout` file lain karena working tree berisi pekerjaan PLAN-01..04 yang belum di-commit). Tidak ada perubahan layout, backend, migration, atau DB yang perlu dibatalkan. Jangan commit kecuali diminta.

## 9. Asumsi dan Pertanyaan yang Masih Terbuka

- **Target halaman:** kalimat "design layout, tata letak untuk login page" pada brief bertentangan dengan URL (`/checkout`) dan batasan ("fokus hanya pada tampilan checkout page"). Diperlakukan sebagai salah tulis; seluruh plan hanya mengerjakan `/checkout`. Halaman login tidak disentuh.
- Tidak ada pertanyaan terbuka yang menghalangi implementasi; keputusan berikut dikunci di plan: konsep "Meja kasir / Nota pesanan" 2 kolom; stepper 3 langkah; radio alamat native + ringkasan `Dikirim ke` yang diperbarui JS; nota sticky dengan tiket total kuning; motion CSS-only + tick JS; peringatan item bermasalah bersifat tampilan; tombol submit tidak dinonaktifkan berdasarkan stok.
- Pembayaran: Midtrans belum terpasang; halaman berhenti di `Buat Pesanan` tanpa pemilih metode pembayaran; setelah sukses user diarahkan ke detail pesanan dengan status `pending_payment`.
- Ongkir: tetap flat dari `config('shop.flat_shipping_cost')`; tidak ada pilihan kurir.
- Validasi & error: seluruh pesan validasi/error tetap dari server melalui `partials.errors`/`partials.flash`; tidak ada validasi client-side baru; pesan default Inggris tetap known debt (tidak diterjemahkan di plan ini).
- `$addresses` dan `$items` dijamin tidak kosong oleh `CheckoutController@index`; view tidak menyediakan empty state sendiri.
- Font Google (Barlow Condensed + Roboto Slab) tetap dimuat `layouts.shop`; fallback font dipakai bila gagal; self-host font di luar cakupan.
- Motion "smooth" diartikan sebagai animasi masuk terarah + micro-interaction CSS/JS ringan (tanpa canvas/video/parallax/loop) demi performa; bila menginginkan motion lebih berat, itu permintaan terpisah.
- Target browser evergreen; `clamp()`, CSS grid, custom properties, `loading="lazy"` didukung.
- Usulan di luar cakupan (jangan dikerjakan di plan ini): pemilih metode pembayaran + tombol Snap Midtrans (Fase 7); edit/tambah alamat inline di checkout; ringkasan item collapsible di mobile; refactor komponen retro bersama menjadi partial CSS; `orders:expire`; terjemahan pesan validasi bahasa Inggris; redesign halaman pesanan dengan bahasa visual yang sama.
