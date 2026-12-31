# PLAN-07 — Redesign Halaman Daftar Pesanan (Retro Merch Store)

> Dokumen eksekusi untuk junior programmer / model AI kecil.
> Kerjakan task berurutan. Jangan improvisasi di luar dokumen.
> Jangan mengubah kode saat membaca rencana ini; task di bawah adalah pekerjaan implementasi terpisah.

## 1. Tujuan dan Hasil Akhir

Halaman `GET /orders` menjadi **"Buku arsip struk"** retro: sampul arsip dengan hitungan pesanan, lalu setiap pesanan berupa kartu struk yang seluruhnya bisa diklik menuju halaman invoice. Setiap kartu menampilkan nomor pesanan, tanggal, cap status, batas bayar (bila menunggu pembayaran), daftar lengkap item (thumbnail dengan fallback kaos, nama, ukuran/warna, SKU, harga satuan, jumlah, subtotal), ringkasan (jumlah item, subtotal, ongkir), tiket total kuning, dan ajakan "Lihat invoice". Halaman responsif 320–1440 px, memakai pagination retro `.pager` yang sudah ada, punya empty state terdesain, dan motion CSS-only satu rangkaian (≤ ±0,60 dtk, menghormati `prefers-reduced-motion`) tanpa JS baru. Route, data, aksi, dan halaman lain tidak berubah.

## 2. Cakupan dan Non-Cakupan

**Termasuk**
- Tulis ulang `resources/views/orders/index.blade.php` (markup retro, hapus utility Tailwind).
- Partial pagination `resources/views/orders/_pagination.blade.php` [BARU] memakai class `.pager` yang sudah ada di `public/css/storefront.css`.
- CSS statis `public/css/orders.css` [BARU] berprefix `.orders-`, dimuat lewat `@push('styles')`.
- `app/Http/Controllers/OrderController.php` **hanya method `index()`**: eager load `items.product.primaryImage`, urutan stabil `latest()->latest('id')`, `paginate(10)`.
- Tes fitur `tests/Feature/OrdersPageFrontendTest.php` [BARU].
- Motion CSS-only, hover/focus, `prefers-reduced-motion`, empty state, pagination, out-of-range page.

**TIDAK termasuk**
- Halaman lain: `orders.show` (invoice), cart, checkout, addresses, katalog, beranda, auth, admin.
- Mengubah `resources/views/layouts/shop.blade.php`, `public/css/base.css`, `public/css/storefront.css`, `public/css/checkout.css`, `public/css/order-invoice.css`, `public/js/retro.js`, `public/js/order-invoice.js`, `resources/views/pagination/retro.blade.php`, `resources/views/partials/*`.
- Mengubah `routes/web.php`, model, service, migration, factory, seeder, config, atau tes lama (`OrderTest`, `OrderInvoicePageFrontendTest`, dll.).
- JS baru, library animasi, package composer/npm, build tool, `@vite`, Alpine, AJAX, endpoint baru.
- Filter/pencarian status, tab status, accordion, timeline riwayat status, tombol batal/bayar di daftar, cetak/PDF, ubah jumlah per halaman (`10` tetap), atau ubah perilaku pembatalan.

**Keputusan user yang sudah dikunci (jangan ditanyakan lagi)**
1. Detail item **tampil lengkap langsung di kartu** (nama, varian, SKU, harga satuan, jumlah, subtotal).
2. **Thumbnail produk dipakai** dengan fallback `products._tee`, lazy load; eager load `items.product.primaryImage`.
3. Konsep visual **"Buku arsip struk"**.
4. Aksi kartu **hanya tautan ke invoice** (`orders.show`); tidak ada tombol batal/bayar di daftar.
5. Animasi **CSS-only satu rangkaian**, tanpa JS/library.

## 3. Kondisi Kode Saat Ini

- `routes/web.php` (grup `middleware('auth')`): `GET /orders` → `OrderController@index` (`orders.index`), `GET /orders/{order_number}` → `OrderController@show` (`orders.show`), `POST /orders/{order_number}/cancel` → `OrderController@cancel` (`orders.cancel`). Guest dialihkan ke `/login`. Jangan ubah route.
- `app/Http/Controllers/OrderController.php` baris 11–19: `index()` saat ini `$request->user()->orders()->with(['items'])->latest()->paginate(10)` lalu `view('orders.index', compact('orders'))`. `show()` (baris 21–29) sudah memakai `with(['items.product.primaryImage'])` dari PLAN-06 dan **tidak boleh diubah**. `cancel()` tidak diubah.
- `resources/views/orders/index.blade.php` (48 baris) masih memakai utility Tailwind (`text-2xl font-bold`, `rounded-lg bg-white`, `text-gray-*`, `shadow-sm`, `space-y-3`, `flex`, `sm:*`, `min-w-full`) padahal `layouts.shop` tidak memuat Tailwind CSS, sehingga tampil polos. Isinya hanya: judul `Pesanan Saya`, nomor order (tautan ke detail), tanggal `d M Y H:i`, `{{ $order->items->sum('quantity') }} item`, `$order->status_label`, total `Rp ...`, empty state `Belum ada pesanan.` + tautan `Mulai Belanja`, dan `{{ $orders->links() }}` (view pagination default Laravel berutility Tailwind → juga polos). **Daftar item belum ditampilkan sama sekali.**
- `resources/views/layouts/shop.blade.php`: memuat Google Fonts (Barlow Condensed 400–800, Roboto Slab 700), `css/base.css`, `css/storefront.css`, `@stack('styles')`; `<main id="konten" class="shop-main">` dengan `partials.flash` + `partials.errors`; `js/retro.js` dan `@stack('scripts')`. **Jangan diubah.**
- `public/css/base.css`: token yang boleh dipakai `--color-paper`, `--color-paper-light`, `--color-ink`, `--color-ink-soft`, `--color-label-dark`, `--color-label-text`, `--color-indigo-900/700/500`, `--color-mist`, `--color-accent-red/green/orange/yellow`, `--color-silver`, `--gradient-card`, `--font-display`, `--font-body`, `--font-slab`, `--font-ui`, `--container`, `--radius-label`, `--radius-pill`, `--ease-out`, `--dur-fast`, `--dur-mid`; class `.price` (flex, `white-space: nowrap`, font display 800), `.grain::after`, `.visually-hidden`, `:focus-visible` outline oranye 3 px offset 3 px; reset `a { color: inherit; text-decoration: none; }`, `ol/ul` tanpa list-style, `h1..h6/dt/dd/dd` margin 0. Jangan ubah file ini.
- `public/css/storefront.css` sudah memuat: `.shop-main` (`max-width: var(--container)`, padding `26px 16px 72px`), `.retro-btn` + `.retro-btn--solid` (hover translate + shadow), `.pager`, `.pager__summary`, `.pager__summary strong`, `.pager__list`, `.pager__link`, `.pager__link.is-current`, `.pager__link[aria-disabled="true"]`, `.pager__ellipsis` (min 44 px, border tinta 2 px). `.pager` dipakai ulang lewat markup tanpa mengubah file ini.
- `resources/views/pagination/retro.blade.php` (dipakai katalog) adalah acuan markup `.pager`; **jangan diubah** karena teksnya khusus katalog.
- Partial resmi: `resources/views/products/_price.blade.php` (parameter `$price` int dan `$class`; output `<p class="price {{ $class }}">` dengan `aria-label="Rp ..."`), `resources/views/products/_tee.blade.php` (parameter `$tone` `red|green|indigo|orange|yellow|silver`, `$class`; SVG `aria-hidden="true"`).
- `app/Models/Order.php`: `order_number`, `status` (string, nilai dari `App\Enums\OrderStatus`), `subtotal`, `shipping_cost`, `total_amount`, `expires_at` (cast `datetime`, nullable), `created_at`; relasi `items()` hasMany `OrderItem`; accessor `status_label`; `isPendingPayment()`.
- `app/Enums/OrderStatus.php`: `pending_payment`, `paid`, `processing`, `shipped`, `completed`, `cancelled`, `expired`; label: `Menunggu Pembayaran`, `Dibayar`, `Diproses`, `Dikirim`, `Selesai`, `Dibatalkan`, `Kedaluwarsa`.
- `app/Models/OrderItem.php`: snapshot `product_name`, `sku`, `size`, `color`, `price` (int), `quantity` (int), `subtotal` (int); relasi `product()` belongsTo `Product` (nullable bila produk soft-deleted).
- `app/Models/Product.php`: memakai `SoftDeletes`; `primaryImage()` hasOne `ProductImage` dengan `is_primary = true` lalu `orderBy('sort_order')`; `ProductImage` punya `image_path`.
- Pola yang harus diikuti: `resources/views/orders/show.blade.php` + `public/css/order-invoice.css` (cap status, kotak putus-putus, tiket total kuning, strip gelap, thumb + fallback `_tee`), `resources/views/products/_retro-card.blade.php` (kartu = satu `<a>`), `resources/views/addresses/index.blade.php` + `tests/Feature/AddressPagesFrontendTest.php` (index stagger `--*-index`), `tests/Feature/OrderInvoicePageFrontendTest.php` (tes query count, aturan CSS statis, helper checkout).
- `tests/Feature/OrderTest.php` (10 tes, **jangan diubah**) mengunci: guest redirect login; customer hanya melihat order sendiri (`assertSee` nomor order & `Menunggu Pembayaran`); `orders.index` eager-load `items` → tepat 1 query `from "order_items"`; detail order; cancel/restore stok. `OrderInvoicePageFrontendTest` juga mengunci `orders.index` tidak memuat `order-invoice.css`/`js/order-invoice.js`.
- Baseline terverifikasi 2026-12-21: `php artisan test` = **169 passed**; `OrderTest` = 10 passed; `OrderInvoicePageFrontendTest` = 7 passed.
- Working tree kotor (pekerjaan PLAN-01..06 belum di-commit): `OrderController.php` (perubahan `show()`), `resources/views/orders/show.blade.php`, `public/css/*.css`/`public/js/*.js` baru, `tests/Feature/*FrontendTest.php` baru, `plans/`, `docs/`, `AGENTS.md`, `CHECKPOINT.md`, dll. Jangan revert/stash file di luar cakupan.
- Belum ada `public/css/orders.css`, `public/js/orders.js`, `resources/views/orders/_pagination.blade.php`, `tests/Feature/OrdersPageFrontendTest.php`; belum ada selector `.orders-` di CSS/JS existing.
- Runtime: PHP 7.4.33 (dilarang `match`, `?->`, native enum, named arguments, `str_contains`; di tes pakai `Str::contains`), Laravel 8.83, PHPUnit 9.5, MySQL via `.env`, tes SQLite in-memory, Node 24 tersedia (tidak dipakai karena tanpa JS).

## 4. Keputusan Teknis dan Alasan

| Keputusan | Alasan |
|---|---|
| Target hanya `orders.index` (`/orders`) | Batasan brief; halaman lain tidak boleh berubah. |
| Konsep **"Buku arsip struk"** | Melanjutkan bahasa visual invoice "Lembar tagihan" dan spec retro print circular: sampul arsip + tumpukan struk dengan cap status dan tiket total. |
| CSS statis `public/css/orders.css` via `@push('styles')` berprefix `.orders-` | `@stack('styles')` sudah ada di layout; hanya halaman ini memuat CSS; tidak menyentuh `base.css`/`storefront.css`/`order-invoice.css`. |
| **Tanpa JS baru** untuk halaman ini | Motion cukup CSS keyframes + transisi; kartu = satu `<a>`; pagination = link server-side; `retro.js` layout tidak dipakai untuk halaman ini. Paling ringan dan tetap berfungsi saat JS mati. |
| `OrderController@index`: `with(['items.product.primaryImage'])` + `latest()->latest('id')` | Thumbnail butuh relasi tsb; eager load mencegah N+1 (3 query konstan); `id desc` hanya tie-breaker agar urutan stabil saat `created_at` sama (SQLite tes). Query `order_items` tetap 1 sehingga `OrderTest` hijau. |
| Kartu = satu `<a class="orders-struk">` dengan `aria-label` | Mengikuti design spec §10 ("seluruh kartu area klik, satu `<a>`, tanpa tautan bersarang"); hover/focus natural; tanpa JS overlay. Tidak ada `<a>`/`<button>` lain di dalamnya. |
| Detail item lengkap + thumbnail fallback `_tee` | Keputusan user; konsisten dengan invoice; produk soft-deleted/gambar 404 tetap aman. Harga selalu lewat `products._price` agar `aria-label` nominal utuh. |
| Partial `orders._pagination` memakai ulang class `.pager` existing | `.pager` sudah dimuat global lewat `storefront.css`; tidak mengubah `pagination/retro.blade.php` (katalog) dan tidak menduplikasi CSS. |
| Status: `$order->status_label` + `orders-stamp--{status}` + aksen `border-left` kartu | Label teks selalu ada (tidak bergantung warna); peta warna sama dengan invoice; kelas status memakai underscore (mis. `--pending_payment`). |
| Empty state terdesain, copy lama dipertahankan (`Belum ada pesanan.`, `Mulai Belanja`) | Kontinuitas UX; empty state menjadi ajakan bertindak, bukan kotak kosong. Halaman di luar jangkauan (`?page=99`) punya pesan sendiri agar tidak menampilkan "Belum ada pesanan." secara keliru. |
| Motion CSS-only 4 keyframe, animasi kartu di `<li>` | Animasi `fill-mode: both` pada `<a>` akan menimpa `transform` hover; animasi di wrapper `<li>` membebaskan hover kartu. Stagger dibatasi `min($loop->index, 3)` agar total ≤ 0,56 dtk. |
| Tanpa filter/tab status, tanpa tombol batal/bayar/timeline/cetak | Di luar permintaan & cakupan; usulan ditulis di bagian 9. |

**Konsep visual:** Latar krem halaman. Breadcrumb kecil `Beranda / Pesanan`. **Sampul arsip** (`.orders-masthead`): strip gelap `Toko Baju` / `Buku pesanan`, badan kertas terang bergrain dengan kicker slab `Arsip pembelian`, judul condensed raksasa `PESANAN SAYA`, satu kalimat pengantar, dan **kartu indeks kuning** (`.orders-count`) miring -2° berisi angka total pesanan + info halaman. Di bawahnya tumpukan **struk** (`.orders-struk`): tepi kiri tebal berwarna status, strip gelap berisi nomor pesanan (h2) + label kuning `Struk pesanan`, kepala struk berisi `Dibuat` + batas bayar (bila ada) di kiri dan **cap status** miring -3° di kanan, daftar item bergaya baris struk (thumbnail kotak gradient + kaos fallback, nama uppercase, varian/SKU, harga satuan + jumlah, subtotal di baris putus-putus), lalu kaki struk: ringkasan `Jumlah item`/`Subtotal`/`Ongkir` di kiri dan **tiket total kuning** + tombol visual `Lihat invoice` di kanan. Satu-satunya aksen kuat: cap status, tepi status, tiket total, dan kartu indeks kuning; sisanya kertas tenang.

```
[ .orders-page ]
  Beranda / Pesanan                                         (crumbs)
  ┌──────────────────────────────────────────────────────┐
  │ TOKO BAJU                           BUKU PESANAN     │  bar gelap
  ├──────────────────────────────────────────────────────┤
  │ ARSIP PEMBELIAN                                      │
  │ PESANAN SAYA                          ┌────────────┐ │
  │ Semua struk belanja yang ...          │ PESANAN    │ │  kartu indeks
  │                                       │ TERCATAT 12│ │  kuning, -2°
  │                                       │ Halaman 1/2│ │
  │                                       └────────────┘ │
  └──────────────────────────────────────────────────────┘
  ┌──────────────────────────────────────────────────────┐
  │▌INV-20261220-ABC123                 STRUK PESANAN    │  strip gelap, tepi kiri status
  ├──────────────────────────────────────────────────────┤
  │ Dibuat 20 Dec 2026 10:00             ╔════════════╗   │
  │ Bayar sebelum 21 Dec 2026 10:00      ║ STATUS     ║   │  cap miring -3°
  │                                      ║ MENUNGGU   ║   │
  │                                      ╚════════════╝   │
  │ ┌────┐ Hoodie Snapshot                                │
  │ │foto│ M / Hitam   [SKU: ...]                        │
  │ └────┘ Harga satuan Rp 200.000          Jumlah 2     │
  │        ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─    │
  │        Subtotal                    Rp 400.000        │
  │                                                      │
  │ Jumlah item  2 item                    ┌──────────┐  │
  │ Subtotal     Rp 400.000                │ TOTAL    │  │
  │ Ongkir       Rp 20.000                 │Rp 420.000│  │  tiket kuning
  │                                        └──────────┘  │
  │                                        LIHAT INVOICE │
  └──────────────────────────────────────────────────────┘
  ... struk berikutnya (masuk berurutan, stagger)
  [ Sebelumnya ] 1 2 [ Berikutnya ]      (pager existing)
```

**Copy final (jangan diganti tanpa alasan):**

| Elemen | Teks |
|---|---|
| `<title>` | `Pesanan Saya — Toko Baju Online` |
| Breadcrumb | `Beranda` / `Pesanan` (aktif `aria-current="page"`) |
| Strip sampul | `Toko Baju` / `Buku pesanan` |
| Kicker | `Arsip pembelian` |
| H1 | `Pesanan Saya` |
| Lead | `Semua struk belanja yang pernah kamu buat, tersimpan rapi di buku arsip ini.` |
| Kartu indeks | label `Pesanan tercatat`; angka `{{ $orders->total() }}`; catatan `Halaman {{ $orders->currentPage() }} dari {{ $orders->lastPage() }}` (hanya bila `$orders->hasPages() && ! $isOutOfRange`) |
| Strip struk | nomor `{{ $order->order_number }}`; tag `Struk pesanan` |
| Meta | label `Dibuat`, nilai `{{ $order->created_at->format('d M Y H:i') }}` |
| Batas bayar | `Bayar sebelum {{ $order->expires_at->format('d M Y H:i') }}` (hanya `$order->isPendingPayment() && $order->expires_at`) |
| Cap status | label `Status pesanan`, nilai `{{ $order->status_label }}` |
| Item | nama `{{ $item->product_name }}`; varian `{{ $item->size }} / {{ $item->color }}`; `SKU: {{ $item->sku }}`; label `Harga satuan`, `Jumlah`, `Subtotal` |
| Item kosong | `Tidak ada item pada pesanan ini.` |
| Ringkasan | `Jumlah item` → `{{ $itemCount }} item`; `Subtotal`; `Ongkir` |
| Tiket total | label `Total` |
| Ajakan kartu | `Lihat invoice` |
| `aria-label` tautan kartu | `Lihat invoice pesanan {{ $order->order_number }}` |
| Empty state (total 0) | stamp `Arsip kosong`; judul `Belum ada pesanan.`; teks `Struk belanja yang kamu selesaikan akan tersimpan di buku arsip ini.`; CTA `Mulai Belanja` → `route('products.index')` |
| Halaman di luar jangkauan | judul `Tidak ada pesanan di halaman ini.`; teks `Pilih halaman lain untuk melihat daftar pesananmu.`; CTA `Ke halaman pertama` → `{{ $orders->url(1) }}` |
| Pager | nav `aria-label="Halaman pesanan"`; ringkasan `Menampilkan <strong>first</strong> sampai <strong>last</strong> dari <strong>total</strong> pesanan`; tombol `Sebelumnya` (`aria-label="Halaman sebelumnya"`), `Berikutnya` (`aria-label="Halaman berikutnya"`), nomor halaman `aria-label="Halaman {{ $page }}"` |

## 5. Kontrak

### 5.1 Database
Tidak ada perubahan skema/migration/seeder/factory. Data dibaca dari `orders` (milik user login: `order_number`, `status`, `subtotal`, `shipping_cost`, `total_amount`, `expires_at`, `created_at`) dan `order_items` (snapshot `product_name`, `sku`, `size`, `color`, `price`, `quantity`, `subtotal`); `products` + `product_images` (`is_primary = true`) dibaca lewat `items.product.primaryImage` hanya untuk thumbnail. Tampilan item memakai snapshot `order_items`, bukan harga/nama produk terkini.

### 5.2 Endpoint (tidak berubah)
| Method | URI | Nama route | Handler | Hasil |
|---|---|---|---|---|
| GET | `/orders` | `orders.index` | `OrderController@index` | 200 HTML milik user; guest → 302 `/login`; parameter opsional `page` (int); `page` di luar jangkauan tetap 200 dengan pesan halaman kosong |
| GET | `/orders/{order_number}` | `orders.show` | `OrderController@show` | 200 invoice (tidak diubah); target klik kartu |
| POST | `/orders/{order_number}/cancel` | `orders.cancel` | `OrderController@cancel` | Tidak diubah; tidak ada form di halaman daftar |

Tidak ada request body baru, tidak ada AJAX, tidak ada kode error baru. 419/404/403 tetap ditangani framework seperti sebelumnya. Flash/error tetap dirender layout (`partials.flash`, `partials.errors`); view halaman tidak menduplikasinya.

### 5.3 Kontrak Data View
- Controller mengirim `$orders` (instance `Illuminate\Pagination\LengthAwarePaginator` berisi `App\Models\Order`, 10 per halaman, urut `created_at desc, id desc`). Method yang dipakai view: `total()`, `isEmpty()`, `isNotEmpty()`, `hasPages()`, `currentPage()`, `lastPage()`, `url(1)`, `links('orders._pagination')`.
- Turunan di awal view: `$isOutOfRange = $orders->total() > 0 && $orders->isEmpty();`.
- Per `$order` di loop: `order_number`, `status`, `status_label`, `isPendingPayment()`, `created_at` (Carbon), `expires_at` (Carbon|null), `subtotal`, `shipping_cost`, `total_amount`, `items`; `$itemCount = (int) $order->items->sum('quantity')`.
- Per `$item` di `$order->items`: `product_name`, `sku`, `size`, `color`, `price`, `quantity`, `subtotal`; `$product = $item->product` (boleh null); `$image = $product ? $product->primaryImage : null` (boleh null; **jangan** pakai `?->`).
- Gambar: `Storage::url($image->image_path)`, `alt="Foto {{ $item->product_name }}"`, `width="64" height="64"`, `loading="lazy"`, `decoding="async"`, `onerror="this.hidden = true"`.

### 5.4 Kontrak UI, Aset, dan Data Attribute

**Aset & isolasi**
- Satu aset baru: `public/css/orders.css` via `@push('styles')` hanya di `resources/views/orders/index.blade.php`. Tidak ada file JS baru; halaman tidak boleh memuat `js/order-invoice.js`, `css/order-invoice.css`, atau `css/checkout.css`.
- Halaman lain tidak boleh memuat `css/orders.css`. `@push('scripts')` tidak dipakai.

**Struktur Blade (`resources/views/orders/index.blade.php`) — wajib mengikuti kontrak ini:**

```blade
@extends('layouts.shop')

@section('title', 'Pesanan Saya — Toko Baju Online')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/orders.css') }}">
@endpush

@section('content')
    @php
        $isOutOfRange = $orders->total() > 0 && $orders->isEmpty();
    @endphp

    <div class="orders-page" data-orders-page>
        <nav class="orders-crumbs" aria-label="Jejak halaman">
            <a href="{{ route('home') }}">Beranda</a>
            <span class="orders-crumbs__sep" aria-hidden="true">/</span>
            <span class="orders-crumbs__current" aria-current="page">Pesanan</span>
        </nav>

        <section class="orders-masthead grain" aria-labelledby="orders-title">
            <div class="orders-masthead__bar" aria-hidden="true">
                <span class="orders-masthead__brand">Toko Baju</span>
                <span class="orders-masthead__tag">Buku pesanan</span>
            </div>

            <div class="orders-masthead__body">
                <div class="orders-masthead__copy">
                    <p class="orders-masthead__kicker">Arsip pembelian</p>
                    <h1 class="orders-masthead__title" id="orders-title">Pesanan Saya</h1>
                    <p class="orders-masthead__lead">Semua struk belanja yang pernah kamu buat, tersimpan rapi di buku arsip ini.</p>
                </div>

                <div class="orders-count">
                    <span class="orders-count__label">Pesanan tercatat</span>
                    <span class="orders-count__value">{{ $orders->total() }}</span>
                    @if ($orders->hasPages() && ! $isOutOfRange)
                        <span class="orders-count__note">Halaman {{ $orders->currentPage() }} dari {{ $orders->lastPage() }}</span>
                    @endif
                </div>
            </div>
        </section>

        @if ($orders->total() === 0)
            <div class="orders-empty">
                <span class="orders-empty__stamp" aria-hidden="true">Arsip kosong</span>
                <h2 class="orders-empty__title">Belum ada pesanan.</h2>
                <p class="orders-empty__text">Struk belanja yang kamu selesaikan akan tersimpan di buku arsip ini.</p>
                <a class="retro-btn retro-btn--solid orders-empty__cta" href="{{ route('products.index') }}">Mulai Belanja</a>
            </div>
        @elseif ($orders->isEmpty())
            <div class="orders-empty">
                <h2 class="orders-empty__title">Tidak ada pesanan di halaman ini.</h2>
                <p class="orders-empty__text">Pilih halaman lain untuk melihat daftar pesananmu.</p>
                <a class="retro-btn retro-btn--solid orders-empty__cta" href="{{ $orders->url(1) }}">Ke halaman pertama</a>
            </div>
        @else
            <ol class="orders-list" aria-label="Daftar pesanan">
                @foreach ($orders as $order)
                    @php
                        $itemCount = (int) $order->items->sum('quantity');
                    @endphp
                    <li class="orders-list__item" style="--orders-index: {{ min($loop->index, 3) }}">
                        <a class="orders-struk orders-struk--{{ $order->status }}"
                           href="{{ route('orders.show', $order->order_number) }}"
                           aria-label="Lihat invoice pesanan {{ $order->order_number }}">
                            <div class="orders-struk__strip">
                                <h2 class="orders-struk__number">{{ $order->order_number }}</h2>
                                <span class="orders-struk__kind" aria-hidden="true">Struk pesanan</span>
                            </div>

                            <div class="orders-struk__body">
                                <div class="orders-struk__head">
                                    <div class="orders-struk__meta">
                                        <p class="orders-struk__date">
                                            <span class="orders-struk__meta-label">Dibuat</span>
                                            {{ $order->created_at->format('d M Y H:i') }}
                                        </p>
                                        @if ($order->isPendingPayment() && $order->expires_at)
                                            <p class="orders-deadline">Bayar sebelum <strong>{{ $order->expires_at->format('d M Y H:i') }}</strong></p>
                                        @endif
                                    </div>

                                    <div class="orders-stamp orders-stamp--{{ $order->status }}">
                                        <span class="orders-stamp__label">Status pesanan</span>
                                        <span class="orders-stamp__value">{{ $order->status_label }}</span>
                                    </div>
                                </div>

                                <ul class="orders-lines">
                                    @forelse ($order->items as $item)
                                        @php
                                            $product = $item->product;
                                            $image = $product ? $product->primaryImage : null;
                                        @endphp
                                        <li class="orders-line">
                                            <div class="orders-thumb">
                                                @include('products._tee', ['tone' => 'silver', 'class' => 'orders-thumb__tee'])
                                                @if ($image)
                                                    <img class="orders-thumb__img"
                                                         src="{{ Storage::url($image->image_path) }}"
                                                         alt="Foto {{ $item->product_name }}"
                                                         width="64"
                                                         height="64"
                                                         loading="lazy"
                                                         decoding="async"
                                                         onerror="this.hidden = true">
                                                @endif
                                            </div>

                                            <div class="orders-line__info">
                                                <p class="orders-line__name">{{ $item->product_name }}</p>
                                                <p class="orders-line__variant">{{ $item->size }} / {{ $item->color }}</p>
                                                <span class="orders-line__sku">SKU: {{ $item->sku }}</span>
                                            </div>

                                            <dl class="orders-line__money">
                                                <div class="orders-line__cell orders-line__cell--price">
                                                    <dt>Harga satuan</dt>
                                                    <dd>@include('products._price', ['price' => $item->price, 'class' => 'orders-line__price'])</dd>
                                                </div>
                                                <div class="orders-line__cell orders-line__cell--qty">
                                                    <dt>Jumlah</dt>
                                                    <dd>{{ $item->quantity }}</dd>
                                                </div>
                                                <div class="orders-line__cell orders-line__cell--subtotal">
                                                    <dt>Subtotal</dt>
                                                    <dd>@include('products._price', ['price' => $item->subtotal, 'class' => 'orders-line__subtotal'])</dd>
                                                </div>
                                            </dl>
                                        </li>
                                    @empty
                                        <li class="orders-line orders-line--empty">
                                            <p class="orders-struk__empty">Tidak ada item pada pesanan ini.</p>
                                        </li>
                                    @endforelse
                                </ul>

                                <div class="orders-struk__foot">
                                    <dl class="orders-sum">
                                        <div class="orders-sum__row">
                                            <dt>Jumlah item</dt>
                                            <dd>{{ $itemCount }} item</dd>
                                        </div>
                                        <div class="orders-sum__row">
                                            <dt>Subtotal</dt>
                                            <dd>@include('products._price', ['price' => $order->subtotal, 'class' => 'orders-sum__amount'])</dd>
                                        </div>
                                        <div class="orders-sum__row">
                                            <dt>Ongkir</dt>
                                            <dd>@include('products._price', ['price' => $order->shipping_cost, 'class' => 'orders-sum__amount'])</dd>
                                        </div>
                                    </dl>

                                    <div class="orders-aside">
                                        <div class="orders-total">
                                            <span class="orders-total__label">Total</span>
                                            @include('products._price', ['price' => $order->total_amount, 'class' => 'orders-total__price'])
                                        </div>
                                        <span class="orders-struk__cta" aria-hidden="true">Lihat invoice</span>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ol>

            {{ $orders->links('orders._pagination') }}
        @endif
    </div>
@endsection
```

Aturan markup: tanpa utility Tailwind (`rounded-lg`, `bg-white`, `text-gray-*`, `shadow-sm`, `min-w-full`, `space-y-*`, `@vite`); tanpa inline event selain `onerror="this.hidden = true"`; tanpa `<a>`/`<button>` kedua di dalam kartu. `<h2>`, `<ul>`, `<dl>`, `<div>` di dalam `<a>` sah (HTML5 transparent content model) karena tidak ada konten interaktif di dalamnya. `data-orders-page` hanya penanda; tidak ada JS yang membacanya.

**Struktur partial pagination (`resources/views/orders/_pagination.blade.php`) [BARU]:**

```blade
@if ($paginator->hasPages())
    <nav class="pager" aria-label="Halaman pesanan">
        <p class="pager__summary">
            Menampilkan <strong>{{ $paginator->firstItem() }}</strong> sampai
            <strong>{{ $paginator->lastItem() }}</strong> dari
            <strong>{{ $paginator->total() }}</strong> pesanan
        </p>

        <ul class="pager__list">
            <li>
                @if ($paginator->onFirstPage())
                    <span class="pager__link" aria-disabled="true">Sebelumnya</span>
                @else
                    <a class="pager__link"
                       href="{{ $paginator->previousPageUrl() }}"
                       rel="prev"
                       aria-label="Halaman sebelumnya">Sebelumnya</a>
                @endif
            </li>

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li>
                        <span class="pager__ellipsis" aria-hidden="true">{{ $element }}</span>
                    </li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li>
                            @if ($page == $paginator->currentPage())
                                <span class="pager__link is-current"
                                      aria-current="page"
                                      aria-label="Halaman {{ $page }}">{{ $page }}</span>
                            @else
                                <a class="pager__link"
                                   href="{{ $url }}"
                                   aria-label="Halaman {{ $page }}">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach

            <li>
                @if ($paginator->hasMorePages())
                    <a class="pager__link"
                       href="{{ $paginator->nextPageUrl() }}"
                       rel="next"
                       aria-label="Halaman berikutnya">Berikutnya</a>
                @else
                    <span class="pager__link" aria-disabled="true">Berikutnya</span>
                @endif
            </li>
        </ul>
    </nav>
@endif
```

**Spesifikasi CSS (`public/css/orders.css`) — nilai wajib:**

Semua selector layar diawali `.orders-`; hanya token `base.css` + `rgba(27, 27, 27, ...)` + `rgba(0, 0, 0, ...)`; tanpa hex mentah, `@import`, `overflow-x`, `!important`, `white`, atau selector elemen telanjang (`body`, `a`, dll.). Semua anak grid/flex `min-width: 0`; teks panjang `overflow-wrap: anywhere`. Tanpa `@media print`.

| Area / selector | Aturan |
|---|---|
| `.orders-page` | `max-width: 1080px; margin: 0 auto; min-width: 0;`; `.orders-page > * { min-width: 0; }` |
| `.orders-crumbs` | Flex wrap align center gap 8px; margin-bottom `clamp(16px, 2.4vw, 24px)`; color ink-soft; font `500 13px/1.4 var(--font-ui)`. `a`: relative, inline-flex center, min-height 44px, padding-bottom 2px, border-bottom 1px solid transparent, color ink-soft; `a::after`: area sentuh 44×44 terpusat (`position:absolute; top:50%; left:50%; width:44px; height:44px; transform:translate(-50%,-50%)`); `a:hover`: border-bottom-color accent-red, color ink. `__sep`: opacity .55. `__current`: color ink, weight 700. |
| `.orders-masthead` | `position: relative; min-width: 0; margin-bottom: clamp(20px, 3vw, 28px); border: 2px solid var(--color-ink); background: var(--color-paper-light); box-shadow: 8px 8px 0 var(--color-ink); overflow: hidden;` (kelas `grain` dari markup memberi tekstur). |
| `.orders-masthead__bar` | `position: relative; z-index: 2; display: flex; align-items: center; justify-content: space-between; gap: 12px; min-height: 44px; padding: 10px clamp(16px, 2.5vw, 28px); background: var(--color-label-dark); color: var(--color-label-text); transform-origin: left center;` |
| `.orders-masthead__brand` | `font: 700 14px/1 var(--font-display); text-transform: uppercase; letter-spacing: 0.14em;` |
| `.orders-masthead__tag` | `color: var(--color-accent-yellow); font: 700 10px/1 var(--font-slab); text-transform: uppercase; letter-spacing: 0.18em; white-space: nowrap;` |
| `.orders-masthead__body` | `position: relative; z-index: 2; display: grid; grid-template-columns: minmax(0, 1fr); gap: 18px; min-width: 0; padding: clamp(18px, 3vw, 32px);` `@media (min-width: 760px)`: `grid-template-columns: minmax(0, 1fr) auto; align-items: center; gap: 24px;` |
| `.orders-masthead__copy` | `min-width: 0;` |
| `.orders-masthead__kicker` | `margin-bottom: 8px; color: var(--color-ink-soft); font: 700 10px/1 var(--font-slab); text-transform: uppercase; letter-spacing: 0.18em;` |
| `.orders-masthead__title` | `color: var(--color-ink); font: 800 clamp(42px, 7vw, 82px)/0.88 var(--font-display); text-transform: uppercase; letter-spacing: 0.005em; overflow-wrap: anywhere;` |
| `.orders-masthead__lead` | `max-width: 48ch; margin-top: 10px; color: var(--color-ink-soft); font: 500 clamp(15px, 1.6vw, 17px)/1.45 var(--font-body);` |
| `.orders-count` | `justify-self: start; display: inline-flex; flex-direction: column; gap: 3px; min-width: 160px; max-width: 100%; padding: 12px 18px 14px; border: 2px solid var(--color-ink); background: var(--color-accent-yellow); color: var(--color-ink); box-shadow: 5px 5px 0 var(--color-ink); transform: rotate(-2deg); overflow-wrap: anywhere;` `@media (min-width: 760px)`: `justify-self: end;`. `__label`: `700 9.5px/1 var(--font-slab)`, uppercase, tracking `.16em`. `__value`: `800 clamp(36px, 5vw, 54px)/0.9 var(--font-display)`, tracking `.01em`, `font-variant-numeric: tabular-nums`. `__note`: `600 11px/1.35 var(--font-ui)`. |
| `.orders-empty` | `min-width: 0; padding: clamp(22px, 4vw, 40px); border: 2px solid var(--color-ink); background: var(--color-paper-light); box-shadow: 6px 6px 0 var(--color-ink);` `__stamp`: inline-flex center, margin-bottom 14px, padding `6px 10px`, border `2px solid var(--color-ink)`, background accent-yellow, color ink, box-shadow `3px 3px 0 var(--color-ink)`, font `700 10px/1 var(--font-slab)`, uppercase, tracking `.16em`, `transform: rotate(-2deg)`. `__title`: `font: 800 clamp(28px, 4vw, 40px)/1 var(--font-display); text-transform: uppercase; letter-spacing: 0.01em; color: var(--color-ink);`. `__text`: `max-width: 48ch; margin-top: 8px; color: var(--color-ink-soft); font: 500 15px/1.5 var(--font-ui);`. `__cta`: `margin-top: 16px; min-height: 44px;` (gaya dasar dari `.retro-btn retro-btn--solid` di `storefront.css`). |
| `.orders-list`, `.orders-list__item` | `.orders-list`: `display: grid; gap: clamp(16px, 2.4vw, 22px); min-width: 0; margin: 0; padding: 0; list-style: none;` `.orders-list__item`: `min-width: 0;` (animasi dipasang di T5). |
| `.orders-struk` | `position: relative; display: block; min-width: 0; border: 2px solid var(--color-ink); border-left: 8px solid var(--color-label-dark); background: var(--color-paper-light); color: var(--color-ink); box-shadow: 6px 6px 0 var(--color-ink); overflow-wrap: anywhere; transition: transform 200ms var(--ease-out), box-shadow 200ms var(--ease-out);` Varian border kiri: `--pending_payment` accent-yellow; `--paid`, `--completed` accent-green; `--processing`, `--shipped` indigo-700; `--cancelled`, `--expired` accent-red. `@media (hover: hover)`: `.orders-struk:hover { transform: translateY(-3px); box-shadow: 9px 10px 0 var(--color-ink); }`; `.orders-struk:hover .orders-thumb__img { transform: scale(1.05); }`; `.orders-struk:hover .orders-struk__cta { background: var(--color-ink); color: var(--color-accent-yellow); }` |
| `.orders-struk__strip` | Flex wrap align center space-between gap `4px 12px`; min-height 44px; padding `10px clamp(14px, 2.4vw, 24px)`; background label-dark; color label-text; border-bottom `2px solid var(--color-ink)`. `__number` (h2): `margin: 0; min-width: 0; color: var(--color-label-text); font: 700 clamp(14px, 1.8vw, 18px)/1.2 var(--font-slab); letter-spacing: 0.02em; overflow-wrap: anywhere;`. `__kind`: `color: var(--color-accent-yellow); font: 700 9.5px/1 var(--font-slab); text-transform: uppercase; letter-spacing: 0.16em; white-space: nowrap;` |
| `.orders-struk__body`, `__head`, `__meta`, `__date`, `__meta-label` | `__body`: grid gap `clamp(14px, 2vw, 18px)`, min-width 0, padding `clamp(14px, 2.6vw, 24px)`. `__head`: flex wrap align flex-start space-between gap 12px; min-width 0. `__meta`: grid gap 8px; min-width 0. `__date`: flex wrap align baseline gap `4px 8px`; color ink-soft; font `600 13px/1.4 var(--font-ui)`. `__meta-label`: color ink-soft; font `700 9.5px/1 var(--font-slab)`; uppercase; tracking `.14em`. |
| `.orders-deadline` | `max-width: 100%; margin: 0; padding: 7px 10px; border: 2px solid var(--color-ink); border-left: 8px solid var(--color-accent-orange); background: var(--color-paper); color: var(--color-ink); font: 500 12.5px/1.4 var(--font-ui);` `strong { font-weight: 700; }` |
| `.orders-stamp` | `display: inline-flex; flex-direction: column; align-items: center; gap: 3px; max-width: 100%; padding: 7px 12px; border: 3px double var(--color-ink); border-radius: var(--radius-label); background: var(--color-paper-light); color: var(--color-ink); text-align: center; transform: rotate(-3deg);` `__label`: `700 9px/1 var(--font-slab)`, uppercase, tracking `.14em`. `__value`: `800 clamp(16px, 2vw, 20px)/1.05 var(--font-display)`, uppercase, tracking `.04em`, `overflow-wrap: anywhere`. Varian: `--pending_payment` background accent-yellow; `--paid`/`--completed` border-color accent-green; `--processing`/`--shipped` border-color indigo-700; `--cancelled`/`--expired` border-color accent-red; teks selalu ink. |
| `.orders-lines`, `.orders-line` | `.orders-lines`: `margin: 0; padding: 0; list-style: none; border-top: 2px solid var(--color-ink); min-width: 0;`. `.orders-line`: grid areas `"thumb info"` `"money money"`; columns `56px minmax(0, 1fr)`; gap `10px 12px`; align-items start; min-width 0; padding `12px 0`; border-bottom `2px dashed rgba(27, 27, 27, 0.35)`; `:last-child` border-bottom 0. `@media (min-width: 720px)`: areas `"thumb info money"`; columns `64px minmax(0, 1.25fr) minmax(220px, 0.95fr)`; gap `8px 16px`. Setelah media query: `.orders-line.orders-line--empty { display: block; }` (spesifisitas 0,2,0 agar tidak tertimpa grid). `.orders-struk__empty`: `margin: 0; color: var(--color-ink-soft); font: 500 13.5px/1.5 var(--font-ui);` |
| `.orders-thumb` | `grid-area: thumb; position: relative; display: grid; place-items: center; width: 56px; height: 56px; flex: none; overflow: hidden; border: 2px solid var(--color-ink); background: var(--gradient-card);` `@media (min-width: 720px)`: `width: 64px; height: 64px;`. `__tee`: `position: relative; z-index: 1; width: 74%; height: auto; pointer-events: none;`. `__img`: `position: absolute; inset: 0; z-index: 2; width: 100%; height: 100%; padding: 4px; object-fit: contain; filter: drop-shadow(0 6px 8px rgba(0, 0, 0, 0.24)); transition: transform 200ms var(--ease-out);`. `__img[hidden] { display: none; }` |
| `.orders-line__info` | `grid-area: info; display: flex; flex-direction: column; gap: 3px; min-width: 0;` `__name`: `color: var(--color-ink); font: 800 clamp(17px, 2vw, 22px)/0.98 var(--font-display); text-transform: uppercase; letter-spacing: 0.01em; overflow-wrap: anywhere;`. `__variant`: `color: var(--color-ink-soft); font: 500 12.5px/1.4 var(--font-ui); overflow-wrap: anywhere;`. `__sku`: `display: inline-block; align-self: flex-start; margin-top: 2px; padding: 2px 6px; border: 1px solid rgba(27, 27, 27, 0.35); color: var(--color-ink); font: 600 10px/1.3 var(--font-display); text-transform: uppercase; letter-spacing: 0.08em; overflow-wrap: anywhere;` |
| `.orders-line__money` | `grid-area: money; display: grid; grid-template-columns: minmax(0, 1fr) auto; grid-template-areas: "price qty" "subtotal subtotal"; gap: 6px 12px; margin: 0; min-width: 0;`. `__cell`: `display: flex; flex-direction: column; gap: 2px; min-width: 0;` `dt`: `color: var(--color-ink-soft); font: 700 9px/1 var(--font-slab); text-transform: uppercase; letter-spacing: 0.12em;` `dd`: `margin: 0; color: var(--color-ink); font: 600 12.5px/1.4 var(--font-ui);`. `--price { grid-area: price; }`; `--qty { grid-area: qty; text-align: right; }`; `--subtotal`: `grid-area: subtotal; display: flex; flex-direction: row; align-items: baseline; justify-content: space-between; gap: 12px; padding-top: 6px; border-top: 1px dashed rgba(27, 27, 27, 0.35); text-align: left;`. `.orders-line__price { font-size: 14px; }`; `.orders-line__subtotal { font-size: clamp(20px, 2.2vw, 26px); }` |
| `.orders-struk__foot` | `display: grid; grid-template-columns: minmax(0, 1fr); gap: 14px; min-width: 0; padding-top: clamp(12px, 2vw, 16px); border-top: 2px solid var(--color-ink);` `@media (min-width: 640px)`: `grid-template-columns: minmax(0, 1fr) auto; align-items: end; gap: 18px;` |
| `.orders-sum` | `display: grid; gap: 5px; max-width: 320px; margin: 0; min-width: 0;` `__row`: `display: flex; align-items: baseline; justify-content: space-between; gap: 12px; color: var(--color-ink-soft); font: 500 13px/1.4 var(--font-ui);`; `dd`: `margin: 0; color: var(--color-ink); font-weight: 700; text-align: right;`; `.orders-sum__amount { font-size: 15px; }` |
| `.orders-aside`, `.orders-total`, `.orders-struk__cta` | `.orders-aside`: `display: flex; flex-direction: column; align-items: flex-start; gap: 8px; min-width: 0;`; `@media (min-width: 640px)`: `align-items: flex-end;`. `.orders-total`: `display: inline-flex; flex-direction: column; gap: 4px; max-width: 100%; padding: 10px 14px 12px; border: 2px solid var(--color-ink); background: var(--color-accent-yellow); color: var(--color-ink); box-shadow: 4px 4px 0 var(--color-ink);` `__label`: `700 9.5px/1 var(--font-slab)`, uppercase, tracking `.16em`; `.orders-total__price { font-size: clamp(26px, 3.4vw, 38px); }`. `.orders-struk__cta`: `display: inline-flex; align-items: center; justify-content: center; min-height: 44px; padding: 8px 14px; border: 2px solid var(--color-ink); background: var(--color-label-dark); color: var(--color-label-text); font: 700 12px/1 var(--font-display); text-transform: uppercase; letter-spacing: 0.08em; box-shadow: 3px 3px 0 var(--color-ink); transition: background-color 180ms var(--ease-out), color 180ms var(--ease-out);` |

**Spesifikasi motion (wajib; CSS-only; total ≤ ±0,60 dtk; tanpa loop):**

| Elemen | Animasi | Durasi / delay |
|---|---|---|
| `.orders-masthead` | `orders-rise`: opacity 0 + translateY(10px) → opacity 1, transform none | 320 ms / 0 |
| `.orders-masthead__bar` | `orders-bar-in`: scaleX(0) → scaleX(1), origin kiri | 280 ms / 60 ms |
| `.orders-count` | `orders-tag-in`: opacity 0 + translateY(10px) rotate(-5deg) → opacity 1 + rotate(-2deg) | 300 ms / 140 ms |
| `.orders-list__item` | `orders-slip-in`: opacity 0 + translateY(12px) → opacity 1, transform none; delay `calc(140ms + var(--orders-index, 0) * 40ms)` | 300 ms / maks 260 ms |
| `.orders-empty` | `orders-rise` (keyframe yang sama) | 320 ms / 80 ms |

Tepat 4 keyframe: `orders-rise`, `orders-bar-in`, `orders-tag-in`, `orders-slip-in`; hanya `transform`/`opacity`; memakai `var(--ease-out)`; tanpa `infinite`, `backdrop-filter`, parallax, animasi `height`/`top`/`filter`. Animasi kartu dipasang di `.orders-list__item`, **bukan** `.orders-struk`, agar `fill-mode: both` tidak menimpa `transform` hover anchor. Blok **terakhir** file adalah satu `@media (prefers-reduced-motion: reduce)`:

```css
@media (prefers-reduced-motion: reduce) {
  .orders-masthead,
  .orders-masthead__bar,
  .orders-count,
  .orders-list__item,
  .orders-empty {
    animation: none;
  }

  .orders-struk,
  .orders-struk__cta,
  .orders-thumb__img,
  .orders-empty__cta {
    transition: background-color var(--dur-fast) var(--ease-out),
      color var(--dur-fast) var(--ease-out),
      border-color var(--dur-fast) var(--ease-out);
  }

  .orders-count,
  .orders-stamp,
  .orders-empty__stamp,
  .orders-list__item,
  .orders-struk,
  .orders-struk:hover,
  .orders-thumb__img,
  .orders-struk:hover .orders-thumb__img,
  .orders-struk__cta,
  .orders-empty__cta,
  .orders-empty__cta:hover {
    transform: none;
  }
}
```

## 6. Daftar Task

### T1 — Preflight (prasyarat: tidak ada)
**File:** tidak ada perubahan.

**Langkah**
1. `git status --short`; catat file kotor existing (PLAN-01..06) dan jangan disentuh.
2. `php artisan test`; catat baseline. Harapkan **169 passed**; bila berbeda, catat angka aktual dan hentikan bila ada tes merah.
3. Baca ulang `routes/web.php`, `app/Http/Controllers/OrderController.php`, `app/Models/Order.php`, `app/Models/OrderItem.php`, `app/Models/Product.php`, `app/Enums/OrderStatus.php`, `resources/views/orders/index.blade.php`, `resources/views/orders/show.blade.php`, `resources/views/layouts/shop.blade.php`, `public/css/base.css`, bagian `.pager`/`.retro-btn`/`.grain` di `public/css/storefront.css`, `public/css/order-invoice.css` (cap/thumb/tiket), `resources/views/pagination/retro.blade.php`, `products/_price.blade.php`, `products/_tee.blade.php`, `tests/Feature/OrderTest.php`, `tests/Feature/OrderInvoicePageFrontendTest.php`.
4. Pastikan `layouts/shop.blade.php` punya `@stack('styles')` dan `@stack('scripts')`; `storefront.css` punya `.pager`; jangan menambah/mengubah layout.
5. Konfirmasi `public/css/orders.css`, `public/js/orders.js`, `resources/views/orders/_pagination.blade.php`, `tests/Feature/OrdersPageFrontendTest.php` belum ada, dan belum ada selector `.orders-` di CSS/JS existing.

**Edge case:** baseline berbeda → pakai angka aktual; jangan mengubah tes lama.
**Kriteria selesai:** baseline tercatat; tidak ada file berubah.
**Verifikasi:** `php artisan test` → `Tests: 169 passed`.
**Risiko:** rendah.

### T2 — Eager load thumbnail + urutan stabil di `OrderController@index` (prasyarat: T1)
**File:** `app/Http/Controllers/OrderController.php`.

**Langkah**
1. Di `index()` ganti query menjadi:
```php
$orders = $request->user()->orders()
    ->with(['items.product.primaryImage'])
    ->latest()
    ->latest('id')
    ->paginate(10);
```
2. Jangan ubah `show()` (masih `with(['items.product.primaryImage'])` dari PLAN-06) dan `cancel()`. Jangan ubah `paginate(10)`.

**Edge case:** produk soft-deleted → `$item->product` null (view wajib cek null); `primaryImage` null aman; `preventLazyLoading` non-production lolos karena relasi sudah eager-loaded; `latest('id')` hanya tie-breaker setelah `created_at desc`, tidak mengubah urutan utama; query `payments` tidak pernah dijalankan. `OrderTest::test_orders_index_eager_loads_items` tetap melihat 1 query `from "order_items"`.

**Kriteria selesai:** hanya method `index()` berubah; `OrderTest` tetap hijau; query gambar konstan (tidak per item).
**Verifikasi:** `php artisan test --filter=OrderTest` → `Tests: 10 passed`.
**Risiko:** rendah.

### T3 — CSS dasar, breadcrumb, sampul arsip, empty state (prasyarat: T1)
**File:** `public/css/orders.css` [BARU] (bagian 1).

**Langkah**
1. Buat file dengan komentar pembuka `/* Halaman daftar pesanan - dasar, sampul arsip, empty state */`.
2. Implementasikan persis tabel spesifikasi CSS untuk `.orders-page` (+ anak langsung), `.orders-crumbs` (+ `a`, `a::after`, `a:hover`, `__sep`, `__current`), `.orders-masthead` (+ `__bar`, `__brand`, `__tag`, `__body`, `__copy`, `__kicker`, `__title`, `__lead`, `@media (min-width: 760px)`), `.orders-count` (+ `__label`, `__value`, `__note`, `@media (min-width: 760px)`), `.orders-empty` (+ `__stamp`, `__title`, `__text`, `__cta`).
3. Jangan menulis blok daftar/kartu/item/footer/motion di task ini.

**Edge case:** 320 px: judul tidak overflow (`overflow-wrap: anywhere`); kartu indeks kuning tidak terpotong `overflow: hidden` masthead (padding 18 px > offset rotasi/shadow); grain (`z-index: 1`) berada di bawah bar/body (`z-index: 2`); tanpa `overflow-x: hidden`; tanpa hex mentah (pakai token/`rgba`).
**Kriteria selesai:** CSS bagian 1 valid; semua selector berprefix `.orders-`; tanpa `@import`/`!important`/hex/`overflow-x`/`white`.
**Verifikasi:** `Select-String -Path public\css\orders.css -Pattern '#[0-9A-Fa-f]{3,8}\b|overflow-x|@import|!important'` → tidak ada hasil; jumlah `{` = jumlah `}`; `orders-masthead__title` dan `orders-empty__stamp` ditemukan.
**Risiko:** sedang.

### T4 — CSS daftar struk, baris item, ringkasan, tiket total (prasyarat: T3)
**File:** `public/css/orders.css` (lanjutan).

**Langkah**
1. Tambahkan komentar `/* Daftar struk, baris item, ringkasan, tiket total */`.
2. Implementasikan persis tabel spesifikasi CSS untuk `.orders-list`, `.orders-list__item`, `.orders-struk` (+ 7 varian status, hover `@media (hover: hover)`), `.orders-struk__strip` (+ `__number`, `__kind`), `.orders-struk__body`, `__head`, `__meta`, `__date`, `__meta-label`, `.orders-deadline`, `.orders-stamp` (+ varian status, `__label`, `__value`), `.orders-lines`, `.orders-line` (+ `@media (min-width: 720px)`), `.orders-line.orders-line--empty`, `.orders-struk__empty`, `.orders-thumb` (+ `__tee`, `__img`, `[hidden]`, `@media (min-width: 720px)`), `.orders-line__info` (+ `__name`, `__variant`, `__sku`), `.orders-line__money` (+ `__cell`, `--price`, `--qty`, `--subtotal`, `.orders-line__price`, `.orders-line__subtotal`), `.orders-struk__foot` (+ `@media (min-width: 640px)`), `.orders-sum` (+ `__row`, `__amount`), `.orders-aside` (+ `@media (min-width: 640px)`), `.orders-total` (+ `__label`, `.orders-total__price`), `.orders-struk__cta`.
3. Pastikan `.orders-line.orders-line--empty` ditulis setelah `@media (min-width: 720px)` agar `display: block` tidak tertimpa grid.
4. Jangan menulis keyframe/animasi/reduced-motion di task ini.

**Edge case:** 320 px: baris item menumpuk `"thumb info"` + `"money money"`; nominal jutaan di `Subtotal` memakai baris penuh (grid area `subtotal subtotal`) sehingga tidak overflow; nama/SKU panjang wrap; `orders-struk` tanpa `overflow: hidden` agar outline fokus tidak terpotong; area klik ≥ 44 px (kartu + CTA + crumbs); harga `_price` tetap `white-space: nowrap` dan muat di kolom `minmax(220px, 0.95fr)` pada ≥720 px.
**Kriteria selesai:** seluruh selector kartu/item/footer ada dan sesuai spesifikasi; tanpa hex/`overflow-x`/`@import`/`!important`; `border-left` ketujuh varian status benar; tidak ada ketergantungan warna saja (cap selalu berteks).
**Verifikasi:** `Select-String -Path public\css\orders.css -Pattern '#[0-9A-Fa-f]{3,8}\b|overflow-x|@import|!important'` → tidak ada hasil; jumlah `{` = `}`; `orders-stamp--pending_payment`, `orders-struk--cancelled`, `orders-line__cell--subtotal`, `orders-total__price` ditemukan.
**Risiko:** sedang.

### T5 — Motion CSS + `prefers-reduced-motion` (prasyarat: T4)
**File:** `public/css/orders.css` (akhir file).

**Langkah**
1. Tambahkan komentar `/* Motion + reduced-motion */`.
2. Pasang animasi persis tabel Motion: `.orders-masthead`, `.orders-masthead__bar`, `.orders-count`, `.orders-list__item` (`animation: orders-slip-in 300ms var(--ease-out) calc(140ms + var(--orders-index, 0) * 40ms) both;`), `.orders-empty`.
3. Tulis 4 keyframe persis: `orders-rise`, `orders-bar-in`, `orders-tag-in`, `orders-slip-in`.
4. Jadikan blok `@media (prefers-reduced-motion: reduce)` dari bagian 5.4 sebagai blok **terakhir** file.

**Edge case:** animasi pada `<li>`, bukan `<a>` (hover translate tetap bekerja setelah animasi selesai); `prefers-reduced-motion` mematikan animasi dan semua transform (termasuk rotasi statis cap/kartu/tombol) tetapi outline fokus oranye tetap; tanpa `infinite`/loop/`backdrop-filter`; total maks `140 + 3×40 + 300 = 560 ms`.
**Kriteria selesai:** tepat 4 keyframe `orders-*`; tepat 1 blok reduced-motion di akhir; hanya transform/opacity yang dianimasikan.
**Verifikasi:** `Select-String -Path public\css\orders.css -Pattern '@keyframes\s+orders-'` → 4 hasil (`orders-rise`, `orders-bar-in`, `orders-tag-in`, `orders-slip-in`); `@media (prefers-reduced-motion: reduce)` → 1 hasil dan berada di akhir file; `infinite|backdrop-filter|parallax` → tidak ada hasil; `Select-String ... '#[0-9A-Fa-f]{3,8}\b|overflow-x|@import|!important'` → tidak ada hasil.
**Risiko:** sedang.

### T6 — Tulis ulang view daftar pesanan + partial pagination (prasyarat: T2, T5)
**File:** `resources/views/orders/index.blade.php`, `resources/views/orders/_pagination.blade.php` [BARU].

**Langkah**
1. Ganti seluruh isi `resources/views/orders/index.blade.php` dengan struktur Blade di bagian 5.4 (copy final persis; `@push('styles')` memuat `css/orders.css`; tanpa `@push('scripts')`).
2. Buat `resources/views/orders/_pagination.blade.php` persis struktur di bagian 5.4.
3. Pastikan `_price` dipanggil dengan class `orders-line__price`, `orders-line__subtotal`, `orders-sum__amount`, `orders-total__price`; thumbnail memakai `_tee` dengan class `orders-thumb__tee` lalu `img.orders-thumb__img` hanya bila `$image`.
4. Jangan memakai utility Tailwind/Breeze, `@vite`, partial flash/errors, atau inline style selain `--orders-index` dan `onerror="this.hidden = true"`.

**Edge case:** `$item->product` null (soft-deleted) → jangan akses `primaryImage`; `$image` null → hanya `_tee`; `expires_at` null → tidak ada `Bayar sebelum`; order tanpa item → pesan `Tidak ada item pada pesanan ini.`; `total() === 0` → empty state; `total() > 0` tapi halaman kosong → pesan halaman kosong + tautan `Ke halaman pertama` tanpa pager; hanya 1 halaman → tanpa pager & tanpa catatan halaman di kartu indeks; `order->created_at` wajib Carbon (sudah).
**Kriteria selesai:** halaman merender struktur retro; tidak ada utility Tailwind; copy/atribut/data-* sesuai kontrak; `$orders->links('orders._pagination')` hanya dipanggil saat daftar berisi; `OrderTest` dan `OrderInvoicePageFrontendTest` tetap hijau.
**Verifikasi:** `php artisan test --filter=OrderTest` → `Tests: 10 passed`; `php artisan test --filter=OrderInvoicePageFrontendTest` → `Tests: 7 passed`; `Select-String -Path resources\views\orders\index.blade.php -Pattern 'rounded-lg|bg-white|text-gray-|shadow-sm|@vite|order-invoice|js/orders'` → tidak ada hasil; `Select-String -Path resources\views\orders\index.blade.php -Pattern 'css/orders\.css|orders-struk|orders-stamp--|--orders-index'` → ditemukan.
**Risiko:** sedang.

### T7 — Tes fitur halaman daftar pesanan (prasyarat: T6)
**File:** `tests/Feature/OrdersPageFrontendTest.php` [BARU].

**Langkah**
1. `use RefreshDatabase;`; `setUp()` memanggil `parent::setUp()`, `Cache::flush()`, `DB::flushQueryLog()`. Salin helper `customer()`, `makeVariant()`, `addCartItem()`, `addressFor()`, `placeOrder()` dari `tests/Feature/OrderInvoicePageFrontendTest.php` (PHP 7.4-safe, tanpa `str_contains`).
2. Tulis **7 tes**:
   - `test_orders_index_renders_retro_archive_layout_and_contract`: buat 1 order; GET `orders.index` → 200; assert `data-orders-page`, `orders-page`, `orders-masthead`, `Buku pesanan`, `Arsip pembelian`, `Pesanan Saya`, `Pesanan tercatat`, `orders-list`, `orders-struk`, `Struk pesanan`, `Dibuat`, `Status pesanan`, `Menunggu Pembayaran`, `Harga satuan`, `Jumlah`, `Subtotal`, `Jumlah item`, `Ongkir`, `Total`, `Lihat invoice`, `css/orders.css`, `href="'.e(route('orders.show', $order->order_number)).'"`, `aria-label="Lihat invoice pesanan '.e($order->order_number).'"`; assertDontSee `rounded-lg`, `bg-white`, `text-gray-`, `shadow-sm`, `space-y-3`, `min-w-full`, `@vite`, `order-invoice.css`, `js/order-invoice.js`, `js/orders.js`, `Batalkan Pesanan`; GET `orders.show` & `home` → `assertDontSee('css/orders.css')`.
   - `test_orders_index_shows_full_item_details_status_and_thumbnail_fallbacks`: `config(['shop.flat_shipping_cost' => 20000])`; 3 item: produk A ber-`ProductImage` primary `products/orders-a.jpg`, produk B tanpa gambar, produk C di-soft-delete setelah order; GET → assert nama ketiga produk (termasuk snapshot produk C), varian `M / Hitam`, `SKU: ...`, qty, `Rp 200.000`, `Rp 400.000`, `Rp 20.000`, `Rp 420.000`, `products/orders-a.jpg`, `onerror="this.hidden = true"`, `orders-thumb__tee`, `Harga satuan`, `Jumlah`, `Subtotal`, `2 item`; `assertSame(1, substr_count($response->getContent(), 'class="orders-thumb__img"'))`; pastikan `loading="lazy"` dan `width="64"` ada.
   - `test_orders_index_eager_loads_items_products_and_images_without_payments`: 2 order masing-masing 2 item dari 2 produk berbeda ber-primary image; flush/enable query log; GET 200; hitung query mengandung `from "order_items"`, `from "products"`, `from "product_images"`, `from "payments"` → masing-masing `1`, `1`, `1`, `0` (pakai `Str::contains`). Jangan mengunci jumlah query `orders` (ada query count pagination + select).
   - `test_orders_index_shows_status_stamp_deadline_and_border_accent_for_every_status`: order pending dengan `expires_at` → assert `orders-stamp--pending_payment`, `orders-struk--pending_payment`, `Bayar sebelum`; set `expires_at => null` → GET tanpa `Bayar sebelum`; loop `OrderStatus::PAID`, `PROCESSING`, `SHIPPED`, `COMPLETED`, `CANCELLED`, `EXPIRED` (update `status`, `expires_at => null`) → assert label `OrderStatus::label($status)`, `orders-stamp--'.$status`, `orders-struk--'.$status`, dan `assertDontSee('Bayar sebelum')`; semua response `assertDontSee('Batalkan Pesanan')`.
   - `test_orders_index_paginates_ten_per_page_with_retro_pager`: buat 11 order (satu varian stok cukup, mis. 100); GET `/orders` → assert 10 kartu (`substr_count($content, 'class="orders-struk ') === 10`), nomor order terbaru (id 11) terlihat, nomor order tertua (id 1) tidak terlihat, `class="pager"`, `Halaman pesanan`, `Menampilkan`, `sampai`, `dari`, `pesanan`, `rel="next"`, `?page=2`, `Halaman 1 dari 2`; GET `route('orders.index', ['page' => 2])` → nomor tertua terlihat, nomor terbaru tidak, `pager__link is-current`, `aria-current="page"`, `Halaman 2 dari 2`, tanpa `rel="next"`; GET `route('orders.index', ['page' => 99])` → 200, `Tidak ada pesanan di halaman ini.`, `Ke halaman pertama`, `assertDontSee('Belum ada pesanan.')`, `assertDontSee('class="pager"', false)`, `assertDontSee('Halaman 99')`.
   - `test_orders_index_empty_state_is_designed_and_links_to_catalog`: customer tanpa order; GET → assert `orders-empty`, `Arsip kosong`, `Belum ada pesanan.`, `Struk belanja yang kamu selesaikan akan tersimpan di buku arsip ini.`, `Mulai Belanja`, `href="'.e(route('products.index')).'"`, `Pesanan tercatat`, `css/orders.css`; assertDontSee `orders-struk`, `class="pager"`.
   - `test_orders_index_assets_follow_static_retro_rules`: baca `public/css/orders.css` via `file_get_contents(public_path(...))`; hapus komentar; assert tanpa hex mentah `/#[0-9A-Fa-f]{3,8}\b/`, `@import`, `overflow-x`, `!important`, `white`, `@media print`, `infinite`, `backdrop-filter`; jumlah `{` = `}`; tepat 4 `@keyframes orders-` (nama `orders-rise`, `orders-bar-in`, `orders-tag-in`, `orders-slip-in`); tepat 1 `prefers-reduced-motion` dan regex `@media \(prefers-reduced-motion: reduce\)\s*\{.*\}\s*$` cocok; blok reduced memuat `animation: none;`, `transition:`, `transform: none;`; semua selector (di luar `@...` prelude & `from`/`to`) diawali `.orders-` (pakai regex selector `([^{}]+)\{` seperti tes invoice, assert jumlah selector > 50); assert `--orders-index`, `@media (hover: hover)`, `orders-stamp--pending_payment`, `grid-template-areas`, `prefers-reduced-motion` hanya 1; `assertFileDoesNotExist(public_path('js/orders.js'))`.
3. Jangan mengubah `OrderTest`, `OrderInvoicePageFrontendTest`, atau tes lain. Jangan assert pesan validasi bahasa Inggris.

**Edge case:** query log SQLite memakai `from "order_items"`; `Storage::url` tidak butuh file fisik; `assertSee('Rp 400.000')` cocok lewat `aria-label` `_price`; nama class img harus tepat `class="orders-thumb__img"` (satu baris atribut) agar `substr_count` benar; `assertSee('class="orders-struk ')` menghitung kartu (class `orders-struk orders-struk--...`); `Halaman 99` tidak boleh muncul di luar jangkauan; `?page=2` URL mungkin ter-escape `&amp;` — cukup assert substring `page=2`.

**Kriteria selesai:** 7 tes baru lulus; `OrderTest` 10 lulus; total suite 176 passed.
**Verifikasi:** `php artisan test --filter=OrdersPageFrontendTest` → `Tests: 7 passed`; `php artisan test --filter=OrderTest` → `Tests: 10 passed`; `php artisan test` → `Tests: 176 passed`.
**Risiko:** rendah.

### T8 — QA browser, responsif, keyboard, reduced-motion, regresi (prasyarat: T7)
**File:** tidak ada perubahan kode (kecuali perbaikan bug yang ditemukan, hanya di file cakupan T2–T7).

**Langkah**
1. `php artisan serve`; login customer; siapkan order dengan beberapa item (satu bergambar, satu tanpa gambar, satu produk soft-deleted), status berbeda, dan >10 order untuk pagination; buka `http://127.0.0.1:8000/orders` (termasuk via host LAN bila diuji dari perangkat lain).
2. Lebar 320, 360, 390, 768, 1024, 1440 px: `document.documentElement.scrollWidth <= window.innerWidth` → `true` di semua lebar; kartu menumpuk rapi; baris item menjadi 3 kolom (thumb/info/money) di ≥720 px; footer 2 kolom di ≥640 px; sampul 2 kolom di ≥760 px; tanpa teks/tombol terpotong; zoom 200%.
3. Cek konten tiap kartu: nomor order, tanggal `Dibuat`, cap status + warna, batas bayar hanya untuk `pending_payment` dengan `expires_at`, semua item (thumbnail/fallback, nama, varian, SKU, qty, harga satuan, subtotal), `Jumlah item`, `Subtotal`, `Ongkir`, tiket `Total`, `Lihat invoice`; angka sesuai DB; kartu bisa diklik di area mana pun → halaman invoice `orders.show`; tidak ada tautan ganda/tombol batal/bayar.
4. Cek status: loop ketujuh status → label dan warna cap/tepi kiri benar, `Bayar sebelum` hanya pending + `expires_at`; order tanpa item menampilkan `Tidak ada item pada pesanan ini.`; produk soft-deleted tetap menampilkan nama snapshot + fallback kaos; hapus file gambar sementara → `img` tersembunyi, fallback kaos tampil (tidak ada broken image).
5. Cek pagination: >10 order → halaman 1 berisi 10 kartu terbaru, pager `.pager` tampil dengan ringkasan benar, nomor halaman aktif `aria-current="page"`, `Sebelumnya`/`Berikutnya` nonaktif di ujung; halaman 2 berisi sisanya; `?page=99` menampilkan `Tidak ada pesanan di halaman ini.` + `Ke halaman pertama` (klik kembali ke halaman 1); order 0 → empty state + `Mulai Belanja` ke katalog.
6. Cek motion & aksesibilitas: muat ulang halaman → sampul, bar, kartu indeks, lalu kartu struk masuk berurutan halus (total < 0,6 dtk, tanpa loop); hover desktop mengangkat kartu, gambar zoom halus; Tab melewati `Beranda`, kartu-kartu, tombol `Mulai Belanja`/pager; outline fokus oranye 3 px terlihat di seluruh kartu; Enter membuka invoice; emulasi `prefers-reduced-motion: reduce` → tidak ada animasi/ transform (cap/kartu/indeks/tombol diam), konten langsung terlihat; JS off → semua fitur tetap berfungsi.
7. Regresi: guest buka `/orders` → redirect `/login`; halaman lain (`home`, `products.index`, `orders.show`, `cart.index`, dll.) tidak memuat `css/orders.css`; halaman `/orders` tidak memuat `css/order-invoice.css`/`js/order-invoice.js` atau request Vite/Tailwind; flash setelah batal pesanan tetap tampil di halaman invoice; `git status --short` hanya menampilkan file cakupan + file kotor existing yang tidak berubah.

**Edge case:** font Google diblokir → fallback `Arial Narrow`/`Georgia`/system UI tetap rapi; dialog/print tidak relevan; query `?page=abc` → Laravel menganggap halaman 1; perangkat sentuh (hover tidak aktif) tidak menampilkan efek hover; browser evergreen (Chrome/Edge/Firefox).
**Kriteria selesai:** semua pemeriksaan lolos; tidak ada file di luar cakupan berubah; tes hijau.
**Verifikasi:** `git status --short`, `git diff --name-only`, `php artisan test` → `Tests: 176 passed`.
**Risiko:** rendah.

## 7. Pengujian Akhir

- **Normal:** customer dengan pesanan membuka `/orders` → sampul arsip + hitungan total + kartu struk terbaru dulu; tiap kartu menampilkan detail item lengkap (thumbnail/fallback, nama, varian, SKU, qty, harga satuan, subtotal), status, total, dan seluruh kartu mengarah ke invoice; >10 pesanan memakai pager `.pager`; customer tanpa pesanan melihat empty state + `Mulai Belanja`.
- **Gagal / edge:** guest → 302 `/login`; produk soft-deleted → fallback `_tee` tanpa error relasi, nama snapshot tetap ada; gambar 404 → `img` tersembunyi, fallback tampil; `expires_at` null → tidak ada `Bayar sebelum`; order tanpa item → pesan kosong; `?page=99` → pesan halaman kosong + tautan ke halaman pertama tanpa pager; JS off → halaman tetap berfungsi penuh; `prefers-reduced-motion` → tanpa animasi/transform.
- **Batas:** lebar 320/360/390/768/1024/1440 px; zoom 200%; nama produk/SKU/order number panjang; nominal jutaan; 10+ item dalam satu order; 11+ pesanan untuk pagination; seluruh 7 status `OrderStatus`; keyboard-only (Tab/Enter); font fallback saat Google Fonts diblokir.
- **Regresi:** `OrderTest` 10 passed; `OrderInvoicePageFrontendTest` 7 passed; total `php artisan test` **176 passed**; halaman lain tidak memuat `css/orders.css`; `/orders` tidak memuat aset invoice; route, controller `show()`/`cancel()`, service, migration, layout, `base.css`, `storefront.css`, dan halaman lain tidak berubah.
- **Performa:** tes query mengunci `order_items` = 1, `products` = 1, `product_images` = 1, `payments` = 0 untuk 2 order × 2 item; tidak ada JS baru; hanya 1 CSS baru ±600 baris; thumbnail `loading="lazy"`/`decoding="async"` dengan `width`/`height` 64 (minus CLS); animasi hanya `transform`/`opacity`, total maks 560 ms, tanpa loop; tanpa request gambar/ikon tambahan (tekstur grain & gradient dari CSS existing). Angka Lighthouse bukan kriteria blokir.

## 8. Risiko dan Rollback

| Risiko | Dampak | Mitigasi |
|---|---|---|
| CSS `.orders-` bertabrakan dengan halaman lain | Tampilan halaman lain rusak | Semua selector berprefix `.orders-`; file hanya dimuat via `@push('styles')` di view ini; tes statis memeriksa prefix & isolasi aset. |
| Eager load baru memicu lazy load/query regresi | Halaman 500 atau query membengkak | Tes query count mengunci 1 query per relasi & 0 `payments`; cek null `$item->product`; `OrderTest` dijalankan. |
| Animasi `fill-mode: both` pada `<a>` menimpa transform hover | Hover lift tidak berfungsi | Animasi `orders-slip-in` dipasang di `.orders-list__item` (`<li>`), hover di `.orders-struk` (`<a>`); diverifikasi QA. |
| `<a>` membungkus `<h2>`/`<ul>`/`<dl>` | Markup tidak valid / tautan bersarang | Tidak ada `<a>`/`<button>` di dalam kartu; struktur sesuai HTML5 transparent content model; `aria-label` deskriptif; tes memastikan tidak ada tautan ganda. |
| Overflow horizontal 320 px / teks & nominal panjang | UI rusak | `min-width: 0`, `overflow-wrap: anywhere`, grid item menumpuk, subtotal memakai baris penuh, tanpa `overflow-x: hidden`; QA semua lebar + zoom 200%. |
| Pagination default Tailwind masih dirender | Pager polos/tak ter-style | Pakai partial `orders._pagination` dengan class `.pager` existing; tes memeriksa `class="pager"` dan `Menampilkan ... pesanan`. |
| Thumbnail 404/produk soft-deleted | Broken image / error relasi | Cek `$item->product` dan `primaryImage`; `_tee` selalu dirender; `onerror="this.hidden = true"`; tes fallback. |
| `_price`/route berubah | Nominal/tautan salah | Wajib memakai `products._price` dan `route('orders.show', $order->order_number)`; tes kontrak. |
| Rollback tidak sengaja membuang perubahan PLAN-06 | `show()` di `OrderController` hilang | Rollback manual untuk `index()` saja; **jangan** `git checkout -- app/Http/Controllers/OrderController.php`. |
| File working tree lama tersentuh | Konflik/kehilangan pekerjaan | Hanya ubah 5 file cakupan; jangan `git stash`/`git checkout` massal. |

**Rollback:** hapus `public/css/orders.css`, `resources/views/orders/_pagination.blade.php`, `tests/Feature/OrdersPageFrontendTest.php`; kembalikan `resources/views/orders/index.blade.php` ke markup lama (file ini bersih di baseline sehingga `git checkout -- resources/views/orders/index.blade.php` aman); kembalikan **hanya** query `index()` di `app/Http/Controllers/OrderController.php` menjadi `$request->user()->orders()->with(['items'])->latest()->paginate(10)` tanpa menyentuh `show()`/`cancel()`. Tidak ada migration/aset layout yang perlu dibatalkan. Jalankan `php artisan view:clear` bila perlu. Jangan commit kecuali diminta.

## 9. Asumsi dan Pertanyaan yang Masih Terbuka

- Semua pertanyaan desain sudah dijawab user (detail item lengkap; thumbnail; "Buku arsip struk"; aksi hanya tautan invoice; motion CSS-only). Tidak ada pertanyaan terbuka yang menghalangi implementasi.
- Asumsi terverifikasi 2026-12-21: `layouts/shop.blade.php` punya `@stack('styles')`/`@stack('scripts')`; `storefront.css` punya `.pager`, `.retro-btn`, `.grain`; `orders.index` belum memakai `.orders-`; baseline `php artisan test` 169 passed. Bila stack/`.pager` hilang di branch lain, berhenti dan laporkan (jangan ubah layout/storefront di luar scope).
- "Detail daftar item" berarti snapshot `order_items` (bukan data produk terkini); thumbnail hanya `primaryImage` (bukan galeri); jumlah item = `sum(quantity)` seperti perilaku lama; `Pesanan tercatat` = `$orders->total()` seluruh pesanan user, bukan jumlah di halaman.
- Format tanggal tetap `d M Y H:i` dengan timezone aplikasi existing; tidak ada filter/pencarian/tab status, tombol batal/bayar, timeline status, cetak, atau ubah jumlah per halaman.
- `prefers-reduced-motion` menghapus rotasi statis cap/kartu/tombol sesuai preseden `order-invoice.css`; outline fokus global tetap tampil.
- Usulan di luar cakupan (jangan dikerjakan di plan ini): tab/chip filter status + pencarian nomor order (butuh query param/controller); tombol `Batalkan Pesanan`/`Bayar` di kartu daftar (butuh keputusan perilaku & Midtrans Fase 7); timeline riwayat status; cetak/ekspor daftar pesanan; ekstraksi partial pagination bersama untuk katalog dan pesanan; lazy-load komponen gambar.
