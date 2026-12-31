# PLAN-06 — Redesign Halaman Detail Pesanan / Invoice (Retro Merch Store)

> Dokumen eksekusi untuk junior programmer / model AI kecil.
> Kerjakan task berurutan. Jangan improvisasi di luar dokumen.
> Jangan mengubah kode saat membaca rencana ini; task di bawah adalah pekerjaan implementasi terpisah.

## 1. Tujuan dan Hasil Akhir

Halaman `GET /orders/{order_number}` menjadi **"Lembar invoice / arsip cetak"** retro satu lembar: nomor invoice besar, cap status pesanan, daftar item dari snapshot pesanan lengkap dengan thumbnail, alamat pengiriman, dan ringkasan tagihan dengan tiket total kuning. Tampilan konsisten dengan beranda, katalog, keranjang, alamat, dan checkout; responsif 320–1440 px; fokus keyboard terlihat; motion masuk terarah yang menghormati `prefers-reduced-motion`; tombol **Cetak Invoice** memanggil `window.print()` dengan aturan cetak A4. Performa dijaga: gambar item di-eager-load tanpa N+1, `payments` yang tidak dipakai tidak di-query, dan hanya CSS/JS statis kecil yang dimuat di halaman ini. Route, data pesanan, aksi pembatalan, dan tes lama tidak berubah.

## 2. Cakupan dan Non-Cakupan

**Termasuk**
- Tampilan `resources/views/orders/show.blade.php` (markup Tailwind lama diganti markup retro).
- Eager load `items.product.primaryImage` di `OrderController@show`; hapus eager load `payments` yang tidak ditampilkan.
- CSS statis `public/css/order-invoice.css` [BARU] dengan prefix `.invoice-` dan aturan `@media print` A4.
- JS statis progressive enhancement `public/js/order-invoice.js` [BARU]: menampilkan tombol cetak dan memanggil `window.print()`.
- Tes fitur `tests/Feature/OrderInvoicePageFrontendTest.php` [BARU].
- Motion masuk lembar invoice + cap status + tiket total, micro-interaction tombol, `prefers-reduced-motion`.

**TIDAK termasuk**
- Halaman daftar pesanan (`orders.index`), checkout, keranjang, alamat, katalog, auth, admin, atau halaman lain mana pun.
- Mengubah `routes/web.php`, `OrderService`, model, migration, seeder, factory, `config/shop.php`, `resources/views/layouts/shop.blade.php`, partial `flash`/`errors`, atau aset halaman lain.
- Mengubah `tests/Feature/OrderTest.php` atau tes lain yang sudah ada.
- Blok detail payment gateway, tombol bayar Midtrans, pilihan kurir, atau perubahan status pesanan; Midtrans belum terpasang.
- Menampilkan `courier`, `tracking_number`, atau `notes` (kolom ada, tetapi di luar data yang diminta; lihat bagian 9).
- Package baru, Vite, Tailwind build, Alpine, library animasi/cetak, endpoint baru, AJAX, atau perubahan respons server.

**Keputusan yang sudah dikonfirmasi user:** (1) halaman web dengan tombol cetak nyata + `@media print` A4; (2) daftar item memakai thumbnail produk (`items.product.primaryImage` boleh di-eager-load); (3) pertahankan aksi existing: status, batas bayar, dan tombol `Batalkan Pesanan` untuk `pending_payment`, tanpa blok detail payment.

## 3. Kondisi Kode Saat Ini

- `routes/web.php` (grup middleware `auth`): `GET /orders/{order_number}` → `OrderController@show` (`orders.show`), `POST /orders/{order_number}/cancel` → `OrderController@cancel` (`orders.cancel`); guest diarahkan ke `/login`. Host LAN `192.168.1.5:8000` memakai route yang sama; jangan hardcode host.
- `app/Http/Controllers/OrderController.php` baris 21–29: `show(Request $request, $orderNumber)` mengambil `$request->user()->orders()->with(['items', 'payments'])->where('order_number', $orderNumber)->firstOrFail()` lalu `view('orders.show', compact('order'))`. Pesanan user lain atau nomor tidak ada → 404. `payments` saat ini di-eager-load tetapi tidak pernah dipakai view.
- `resources/views/orders/show.blade.php` (107 baris): masih memakai utility Tailwind (`flex`, `rounded-lg bg-white`, `text-gray-*`, `min-w-full`, `shadow-sm`) yang tidak punya CSS karena `layouts.shop` tidak memuat Tailwind, sehingga tampil polos. View sudah menampilkan nomor order, tanggal `d M Y H:i`, `$order->status_label`, batas bayar `$order->expires_at` untuk `pending_payment`, form cancel dengan `onsubmit="return confirm('Batalkan pesanan ini? Stok akan dikembalikan.');"`, tabel item (`product_name`, `size / color · sku`, `price`, `quantity`, `subtotal`), alamat snapshot, dan ringkasan `subtotal`, `shipping_cost`, `total_amount`.
- `app/Models/Order.php`: field yang dipakai: `order_number`, `status`, `subtotal`, `shipping_cost`, `total_amount`, `recipient_name`, `phone`, `province`, `city`, `district` (nullable), `postal_code`, `address_line`, `expires_at` (cast datetime), `created_at`; relasi `items()` hasMany `OrderItem`; accessor `status_label`; method `isPendingPayment()` (`status === OrderStatus::PENDING_PAYMENT`).
- `app/Models/OrderItem.php`: snapshot `product_id`, `product_variant_id`, `product_name`, `sku`, `size`, `color`, `price` (int), `quantity` (int), `subtotal` (int); relasi `product()` belongsTo `Product`.
- `app/Models/Product.php`: memakai `SoftDeletes`; `primaryImage()` hasOne `ProductImage` dengan `is_primary = true` lalu `orderBy('sort_order')`. `ProductImage` memiliki `image_path`.
- `app/Enums/OrderStatus.php`: `pending_payment`, `paid`, `processing`, `shipped`, `completed`, `cancelled`, `expired`; label Indonesia lewat `OrderStatus::label($status)` (mis. `Menunggu Pembayaran`, `Dibatalkan`).
- `resources/views/layouts/shop.blade.php`: sudah memuat Google Fonts (Barlow Condensed 400–800 + Roboto Slab 700), `css/base.css`, `css/storefront.css`, `@stack('styles')`, `<main class="shop-main">` dengan `partials.flash` + `partials.errors`, `js/retro.js`, `@stack('scripts')`. **Jangan diubah.**
- Token `public/css/base.css`: `--color-paper`, `--color-paper-light`, `--color-ink`, `--color-ink-soft`, `--color-label-dark`, `--color-label-text`, `--color-indigo-700`, `--color-accent-red/green/orange/yellow`, `--color-silver`, `--gradient-card`, `--font-display`, `--font-body`, `--font-slab`, `--font-ui`, `--radius-label`, `--ease-out`, `--dur-fast`; fokus global `:focus-visible` outline oranye 3 px. Jangan ubah file ini.
- Partial resmi: `resources/views/products/_price.blade.php` (parameter `$price` int dan `$class`, menghasilkan `aria-label="Rp ..."`), `resources/views/products/_tee.blade.php` (parameter `$tone` `red|green|indigo|orange|yellow|silver` dan `$class`, SVG `aria-hidden`).
- Pola yang harus diikuti: `public/css/checkout.css` + `public/js/checkout.js` (prefix class, panel berbingkai tinta 2 px, bar gelap, tiket total kuning, motion CSS-only, reduced-motion di akhir); `public/js/address-create.js` (ES5 IIFE); `tests/Feature/CheckoutPageFrontendTest.php` (tes query count, aturan CSS/JS statis, harness Node `vm` via `Symfony\Component\Process\Process`).
- `tests/Feature/OrderTest.php` (10 tes, jangan diubah) mengunci: guest redirect login untuk index/show/cancel; customer hanya melihat order sendiri; index eager-load items; detail memuat nomor order, `Hoodie Snapshot`, `Siti Penerima`, `Rp 400.000`, `Rp 420.000`, `Batalkan Pesanan`; user lain 404; cancel pending mengembalikan stok; cancel ganda hanya restore sekali; order `paid` tidak bisa cancel; cancel order user lain 404; detail `cancelled` menampilkan `Dibatalkan` dan tidak menampilkan `Batalkan Pesanan`.
- Baseline terverifikasi 2026-12-20: `php artisan test` = **162 passed**. Working tree kotor existing (jangan disentuh): file PLAN-01..05, `AGENTS.md`, `CHECKPOINT.md`, `docs/`, `plans/`, `public/css/{storefront,address-book,address-create,auth,cart,checkout}.css`, `public/js/{auth,cart,address-create,address-edit,checkout,product-detail}.js`, `resources/views/...` terkait, dan tes frontend lain.
- Diverifikasi: belum ada selector `.invoice-` atau `.order-` di `public/css/*.css`.
- PHP 7.4: dilarang `match`, `?->`, native enum, named arguments, `str_contains`; gunakan `Str::contains` di tes. JS ES5 IIFE tanpa `const`/`let`/`=>`/`fetch(`/`XMLHttpRequest`/`console.`.

## 4. Keputusan Teknis dan Alasan

| Keputusan | Alasan |
|---|---|
| Target hanya `orders.show` (`/orders/{order_number}`) | Brief menyebut URL invoice; halaman lain tidak boleh berubah. |
| Konsep "Lembar invoice / arsip cetak" | Melanjutkan bahasa visual "Meja kasir"/"Nota belanja" dan design spec retro print circular; dokumen terasa seperti kertas invoice dengan cap status dan tiket total. |
| CSS statis `public/css/order-invoice.css` via `@push('styles')`, prefix `.invoice-` | `@stack('styles')` sudah ada di layout; hanya halaman ini memuat CSS; tidak mengubah `base.css`/`storefront.css`/`checkout.css`. |
| JS statis `public/js/order-invoice.js` ES5 via `@push('scripts')` (`defer`) | Tanpa build tool/package; tombol cetak dirender `hidden` dan baru ditampilkan JS agar tidak ada tombol mati saat JS off; cetak = `window.print()`, tanpa endpoint baru. |
| `OrderController@show` diubah ke `with(['items.product.primaryImage'])` dan menghapus `payments` | Thumbnail butuh relasi tersebut; nested eager load mencegah N+1 dan error `preventLazyLoading`; `payments` tidak ditampilkan sehingga query-nya dibuang. Total query tetap konstan terhadap jumlah item. |
| Daftar item berupa list grid, bukan `<table>` lebar | Semua ukuran layar 320–1440 px harus membaca tanpa horizontal scroll; setiap nominal punya label `Harga satuan`, `Jumlah`, `Subtotal`. |
| Thumbnail memakai `_tee` sebagai fallback + `img` opsional dari `primaryImage` | Konsisten dengan keranjang/checkout; aman untuk produk soft-deleted, gambar null, atau file 404. |
| Status memakai `$order->status_label`, kelas `invoice-stamp--{status}` | Tidak hardcode label; teks status selalu ada sehingga tidak bergantung warna saja. Warna hanya aksen border/isi. |
| Form cancel existing dipertahankan (POST + `@csrf` + `confirm`) | Perilaku dan `OrderTest` tetap utuh; tidak ada dialog modal baru. |
| Tombol cetak + `@media print` A4 | Keputusan user; print menyembunyikan chrome situs, aksi, breadcrumb, dan notice; konten invoice tetap terbaca di kertas. |
| Motion CSS-only: 1 rangkaian masuk (sheet -> strip -> cap -> tiket) + transisi tombol | Ringan untuk render; total ≤ ±0,60 detik; tanpa loop/parallax/`backdrop-filter`; `prefers-reduced-motion` mematikan animasi/transform. |
| Tanpa blok payment/courier/resi/notes | Keputusan user dan batas cakupan; data tersebut tidak diminta dan Midtrans/Fase 8 belum ada. |

**Konsep visual:** Latar krem kertas. Breadcrumb kecil di atas. Sebuah **lembar invoice** (`invoice-sheet`) berbingkai tinta 2 px dengan bayangan offset keras 8 px dan strip atas gelap `Toko Baju` / `Lembar tagihan`. Di dalam lembar: header dengan kicker slab `Lembar tagihan`, judul condensed raksasa `INVOICE`, nomor invoice slab, tanggal `Dibuat`, lalu di sisi kanan **cap status** miring -3° (kuning untuk menunggu pembayaran, border hijau/indigo/merah untuk status lain), batas bayar, tombol cetak gelap solid, tautan kembali, dan tombol batal bergaris merah. Bagian kiri memuat **Item pesanan** (baris struk dengan thumbnail pelat gradient + fallback kaos, nama uppercase, varian/SKU, tiga kolom nominal) dan **Alamat pengiriman** dalam kotak putus-putus. Bagian kanan adalah **Ringkasan tagihan** seperti nota tempel: bar gelap, baris `Jumlah item`/`Subtotal`/`Ongkir`, garis putus-putus, dan tiket kuning `Total` sebagai fokus visual. Aksen bold hanya di judul + cap + tiket total; sisanya tenang.

**Copy final (jangan diganti tanpa alasan):**

| Elemen | Teks |
|---|---|
| `<title>` | `Invoice {{ $order->order_number }} — Toko Baju Online` |
| Breadcrumb | `Beranda` / `Pesanan` / `{{ $order->order_number }}` (aktif `aria-current="page"`) |
| Strip atas | `Toko Baju` / `Lembar tagihan` |
| Kicker | `Lembar tagihan` |
| H1 | `Invoice` |
| Nomor invoice | `{{ $order->order_number }}` |
| Subjudul | `Rincian item, alamat kirim, dan total pesanan.` |
| Meta tanggal | label `Dibuat`, nilai `{{ $order->created_at->format('d M Y H:i') }}` |
| Cap status | label `Status pesanan`, nilai `{{ $order->status_label }}` |
| Batas bayar | `Bayar sebelum {{ $order->expires_at->format('d M Y H:i') }}` (hanya `isPendingPayment()` dan `expires_at` tidak null) |
| Tombol cetak | `Cetak Invoice` |
| Tautan kembali | `Kembali ke Pesanan` → `route('orders.index')` |
| Tombol batal | `Batalkan Pesanan`; konfirmasi `Batalkan pesanan ini? Stok akan dikembalikan.` |
| Judul item | `Item pesanan`; jumlah `{{ $itemCount }} item` |
| Item kosong | `Tidak ada item pada pesanan ini.` |
| Varian / SKU | `{{ $item->size }} / {{ $item->color }}`, `SKU: {{ $item->sku }}` |
| Label item | `Harga satuan`, `Jumlah`, `Subtotal` |
| Judul alamat | `Alamat pengiriman` |
| Judul ringkasan | `Ringkasan tagihan`; brand `Toko Baju` |
| Baris ringkasan | `Jumlah item` → `{{ $itemCount }} item`; `Subtotal`; `Ongkir` |
| Tiket total | label `Total` |
| Hint total | `Total yang tercatat saat pesanan dibuat.` |

**Spesifikasi layout & CSS (nilai wajib):**

Semua selector layar diawali `.invoice-`; hanya token `base.css` + `rgba(27, 27, 27, ...)`; tanpa hex mentah, tanpa `@import`, tanpa `overflow-x`, tanpa `!important`. Satu-satunya pengecualian prefix adalah chip layout `body`, `.shop-head`, `.shop-foot`, `.skip-link`, `.notice` di dalam `@media print` untuk menyembunyikan chrome situs; kata warna `white` hanya boleh di blok print. Semua anak grid `min-width: 0`; teks panjang `overflow-wrap: anywhere`.

| Area / selector | Aturan |
|---|---|
| `.invoice-page` | `max-width: 1080px; margin: 0 auto;`; anak langsung `min-width: 0`. |
| `.invoice-crumbs` | Flex wrap gap 8px; font `500 13px/1.4 var(--font-ui)`; color `--color-ink-soft`; margin-bottom `clamp(16px, 2.4vw, 24px)`. `a`: relative, padding-bottom 2px, border-bottom 1px transparent; `::after` area sentuh 44×44 terpusat; hover border-bottom `--color-accent-red`, color `--color-ink`. `__sep` opacity .55; `__current` color ink, weight 700. |
| `.invoice-sheet` | `min-width: 0; border: 2px solid var(--color-ink); background: var(--color-paper-light); box-shadow: 8px 8px 0 var(--color-ink);`. Jangan `overflow: hidden` (agar outline fokus tidak terpotong). |
| `.invoice-sheet__strip` | Flex space-between align center gap 12px; min-height 44px; padding `10px clamp(16px, 2.5vw, 28px)`; background `--color-label-dark`, color `--color-label-text`; transform-origin left center. `__brand`: `700 14px/1 var(--font-display)`, uppercase, tracking `.14em`. `__tag`: `700 10px/1 var(--font-slab)`, uppercase, tracking `.18em`, color `--color-accent-yellow`. |
| `.invoice-sheet__body` | Grid gap `clamp(20px, 3vw, 28px)`; padding `clamp(18px, 3vw, 32px)`; min-width 0. |
| `.invoice-head` | Grid 1 kolom gap 18px; `@media (min-width: 760px)`: `grid-template-columns: minmax(0, 1fr) auto; gap: 24px; align-items: start;`. `__main`, `__aside` min-width 0. `__aside`: flex column gap 12px; align-items flex-start; ≥760px align-items flex-end. `__kicker`: `700 10px/1 var(--font-slab)`, uppercase, tracking `.18em`, ink-soft, margin-bottom 8px. `__title`: `800 clamp(44px, 6.4vw, 78px)/0.88 var(--font-display)`, uppercase, tracking `.005em`, ink, overflow-wrap anywhere. `__number`: block, margin-top 8px, `700 clamp(18px, 2.4vw, 24px)/1.2 var(--font-slab)`, tracking `.02em`, ink, overflow-wrap anywhere. `__copy`: `500 15.5px/1.45 var(--font-body)`, ink-soft, max-width 56ch, margin-top 10px. `__meta`: margin-top 12px; flex wrap gap 4px 8px; align baseline; `dt` `700 9.5px/1 var(--font-slab)` uppercase tracking `.14em` ink-soft; `dd` margin 0, `600 13px/1.3 var(--font-ui)` ink. |
| `.invoice-stamp` | Inline-flex column align center gap 4px; padding `8px 14px`; border `3px double var(--color-ink)`; border-radius `var(--radius-label)`; background `--color-paper-light`; color ink; transform `rotate(-3deg)`; text-align center; max-width 100%. `__label`: `700 9.5px/1 var(--font-slab)`, uppercase, tracking `.14em`. `__value`: `800 20px/1.05 var(--font-display)`, uppercase, tracking `.04em`, overflow-wrap anywhere. Variasi: `--pending_payment` background `--color-accent-yellow`; `--paid`, `--completed` border-color `--color-accent-green`; `--processing`, `--shipped` border-color `--color-indigo-700`; `--cancelled`, `--expired` border-color `--color-accent-red`; teks selalu ink. |
| `.invoice-deadline` | Margin 0; padding `8px 12px`; border `2px solid var(--color-ink)`; border-left `8px solid var(--color-accent-orange)`; background `--color-paper`; color ink; font `500 13px/1.45 var(--font-ui)`; max-width 100%; `strong` weight 700. |
| `.invoice-actions` | Flex wrap align center gap 8px; margin 0; `form { margin: 0; }`; ≥760px justify-content flex-end. Tombol/tautan min-height 44px. |
| `.invoice-print` | Inline-flex center; min-height 44px; padding `10px 16px`; border `2px solid var(--color-ink)`; background `--color-label-dark`; color `--color-label-text`; font `700 14px/1 var(--font-display)` uppercase tracking `.08em`; box-shadow `3px 3px 0 var(--color-ink)`; transition transform/box-shadow/background-color 180ms. `@media (hover: hover)`: hover background ink, `translate(-1px, -1px)`, shadow `5px 5px 0 var(--color-ink)`; active `translate(1px, 1px)`, shadow `1px 1px 0 var(--color-ink)`. `.invoice-print[hidden] { display: none; }`. |
| `.invoice-back` | Inline-flex center; min-height 44px; padding `0 6px`; color ink-soft; font `600 13px/1.3 var(--font-ui)`; underline offset 3px; hover color ink. |
| `.invoice-cancel` | Inline-flex center; min-height 44px; padding `8px 14px`; border `2px solid var(--color-accent-red)`; background `--color-paper-light`; color ink; font `700 13px/1 var(--font-display)` uppercase tracking `.08em`; transition border-color/background-color 180ms; hover `@media (hover: hover)`: border-color ink, background `--color-paper`. |
| `.invoice-layout` | Grid 1 kolom gap `clamp(20px, 3vw, 28px)`; align-items start; anak min-width 0; `@media (min-width: 1000px)`: `grid-template-columns: minmax(0, 1.55fr) minmax(280px, 0.82fr); gap: 28px;`. `.invoice-main`: grid gap `clamp(20px, 2.6vw, 26px)`; min-width 0. |
| `.invoice-section` | Min-width 0; padding-bottom `clamp(18px, 2.4vw, 24px)`; border-bottom `2px dashed rgba(27, 27, 27, 0.35)`; `:last-child` border-bottom 0, padding-bottom 0. `__head`: flex wrap baseline space-between gap 8px; margin-bottom 12px. `__title` (h2): `700 clamp(20px, 2.4vw, 26px)/1 var(--font-display)` uppercase tracking `.04em` ink. `__count`: `700 10px/1 var(--font-slab)` uppercase tracking `.12em` ink-soft; border `1px solid rgba(27, 27, 27, 0.35)`; padding `4px 8px`; white-space nowrap. `__empty`: `500 14px/1.5 var(--font-ui)` ink-soft; padding 14px 0. |
| `.invoice-lines`, `.invoice-item` | List reset; border-top `2px solid var(--color-ink)`. Item: padding `16px 0`; border-bottom `2px dashed rgba(27, 27, 27, 0.35)`; `:last-child` border-bottom 0; display grid; areas `"thumb info" "money money"`; columns `64px minmax(0, 1fr)`; gap `10px 12px`; align-items start; min-width 0. `@media (min-width: 720px)`: areas `"thumb info money"`; columns `80px minmax(0, 1.4fr) minmax(220px, 0.95fr)`; gap `8px 18px`. |
| `.invoice-thumb` | Grid-area thumb; relative; grid place-items center; width/height 64px (≥720px: 80px); border `2px solid var(--color-ink)`; overflow hidden; background `var(--gradient-card)`; `flex: none`. `__tee`: relative z-index 1; width 72%; height auto; pointer-events none. `__img`: absolute inset 0 z-index 2; width/height 100%; padding 6px; object-fit contain; `filter: drop-shadow(0 8px 10px rgba(0, 0, 0, 0.25))`. `.invoice-thumb__img[hidden] { display: none; }`. |
| `.invoice-item__info` | Grid-area info; flex column gap 4px; min-width 0. `__name`: `800 clamp(19px, 2.2vw, 26px)/0.95 var(--font-display)` uppercase tracking `.01em` ink; overflow-wrap anywhere. `__variant`: `500 13px/1.4 var(--font-ui)` ink-soft; overflow-wrap anywhere. `__sku`: inline-block align-self flex-start; margin-top 2px; padding `2px 6px`; border `1px solid rgba(27, 27, 27, 0.35)`; font `600 11px/1.3 var(--font-display)` uppercase tracking `.08em`; overflow-wrap anywhere. |
| `.invoice-item__money` | Grid-area money; display grid; grid-template-columns `repeat(2, minmax(0, 1fr))`; gap `10px 12px`; margin 0; min-width 0; `@media (min-width: 720px)`: `grid-template-columns: minmax(0, 1fr) 64px minmax(0, 1fr)`; gap 8px 12px; text-align right. `.invoice-item__cell`: flex column gap 3px; min-width 0; `dt`: `700 9.5px/1 var(--font-slab)` uppercase tracking `.12em` ink-soft; `dd`: margin 0; color ink; font `600 13px/1.4 var(--font-ui)`. `--subtotal`: mobile `grid-column: 1 / -1; flex-direction: row; justify-content: space-between; align-items: baseline; padding-top: 8px; border-top: 1px dashed rgba(27, 27, 27, 0.35);`; ≥720px kembali column, align-items flex-end, border 0, padding 0. `.invoice-item__price { font-size: 16px; }`; `.invoice-item__subtotal { font-size: clamp(22px, 2.6vw, 30px); }`. |
| `.invoice-address` | Kotak alamat: padding `14px 16px`; border `2px dashed rgba(27, 27, 27, 0.35)`; background `--color-paper`; min-width 0. `__recipient`: display block; `800 clamp(20px, 2.4vw, 26px)/1 var(--font-display)` uppercase tracking `.01em` ink; overflow-wrap anywhere. `__phone`: `600 13px/1.4 var(--font-ui)` ink-soft; margin-top 2px. `__line`: `500 14px/1.5 var(--font-ui)` ink-soft; margin-top 6px; overflow-wrap anywhere. |
| `.invoice-summary` | `min-width: 0; border: 2px solid var(--color-ink); background: var(--color-paper); box-shadow: 5px 5px 0 var(--color-ink);`; `@media (min-width: 1000px)`: `position: sticky; top: 20px;`. `__head`: flex space-between align center gap 12px; padding `10px 14px`; background `--color-label-dark`; color `--color-label-text`. `__title`: `700 13px/1 var(--font-display)` uppercase tracking `.14em`. `__brand`: `700 10px/1 var(--font-slab)` uppercase tracking `.14em` color `--color-accent-yellow`. `__body`: flex column gap 14px; padding `clamp(16px, 2.4vw, 22px)`. `__rule`: height 0; border-top `2px dashed rgba(27, 27, 27, 0.35)`; margin 0. `__hint`: `400 12px/1.45 var(--font-ui)` ink-soft; margin 0. |
| `.invoice-totals` | `dl` grid gap 9px; margin 0. `__row`: flex baseline space-between gap 12px; font `500 13.5px/1.4 var(--font-ui)` ink-soft; `dd`: margin 0; color ink; font-weight 700; text-align right. `.invoice-totals__amount { font-size: 17px; }`. |
| `.invoice-summary__ticket` | Padding `14px 14px 16px`; border `2px solid var(--color-ink)`; background `--color-accent-yellow`; box-shadow `4px 4px 0 var(--color-ink)`. `__label`: block; `700 10px/1 var(--font-slab)` uppercase tracking `.16em` ink. `__price`: margin-top 6px; color ink; font-size `clamp(30px, 4.2vw, 46px)`. |
| Fokus & sentuh | Ikut `:focus-visible` global; jangan hapus outline. Semua link/tombol area sentuh ≥44 px. Jangan `overflow-x: hidden` untuk menutupi bug. |

**Motion (wajib; total ≤ ±0,60 detik; tanpa loop):**

| Elemen | Animasi | Durasi / delay |
|---|---|---|
| `.invoice-sheet` | `invoice-sheet-in`: opacity 0 + translateY(12px) → opacity 1, transform none | 360 ms / 0 |
| `.invoice-sheet__strip` | `invoice-strip-in`: scaleX(0) → 1, origin kiri | 300 ms / 60 ms |
| `.invoice-stamp` | `invoice-stamp-in`: opacity 0 + scale(1.22) rotate(-8deg) → opacity 1 + scale(1) rotate(-3deg) | 300 ms / 220 ms |
| `.invoice-summary__ticket` | `invoice-total-in`: opacity 0 + translateY(6px) rotate(-2deg) → opacity 1, transform none | 320 ms / 280 ms |
| Tombol cetak/batal | hover/active transform + bayangan atau border/warna | 180 ms |

Tepat 4 keyframe `invoice-sheet-in`, `invoice-strip-in`, `invoice-stamp-in`, `invoice-total-in`, hanya `transform`/`opacity`, memakai `var(--ease-out)`. Tidak ada animasi infinite/parallax/`backdrop-filter`/animasi `height`/`top`/`filter`. Blok **terakhir** file adalah satu `@media (prefers-reduced-motion: reduce)`: `animation: none;` untuk 4 elemen di atas, transisi tombol direduksi ke warna/latar, dan `transform: none;` untuk `.invoice-stamp`, `.invoice-summary__ticket`, `.invoice-print`, `.invoice-cancel`; outline fokus tetap.

**Print (letakkan sebelum blok reduced-motion):**
- Top-level `@page { size: A4; margin: 14mm; }`.
- Di `@media print`: sembunyikan `.shop-head`, `.shop-foot`, `.skip-link`, `.notice`, `.invoice-crumbs`, `.invoice-actions` dengan `display: none;`; `body { background: white; color: var(--color-ink); }`; `.shop-main { padding: 0; }`; `.invoice-page { max-width: none; margin: 0; -webkit-print-color-adjust: exact; print-color-adjust: exact; }`; `.invoice-sheet { border: 1px solid var(--color-ink); background: white; box-shadow: none; animation: none; }`; `.invoice-sheet__strip { background: white; color: var(--color-ink); border-bottom: 2px solid var(--color-ink); }`; `.invoice-sheet__tag { color: var(--color-ink-soft); }`; `.invoice-sheet__body { padding: 0; }`; `.invoice-layout { display: block; }`; `.invoice-summary { position: static; margin-top: 16px; background: white; box-shadow: none; }`; `.invoice-summary__head { background: white; color: var(--color-ink); border-bottom: 2px solid var(--color-ink); }`; `.invoice-summary__brand { color: var(--color-ink); }`; `.invoice-thumb { background: var(--color-paper); }`; `.invoice-item, .invoice-address, .invoice-summary { break-inside: avoid; }`; `.invoice-section__head { break-after: avoid; }`. Tidak ada `!important`.

## 5. Kontrak

### 5.1 Database
Tidak ada perubahan skema/migration/seeder/factory. Data dibaca dari `orders` (snapshot alamat, nominal, status, `expires_at`, timestamp) dan `order_items` (snapshot nama/SKU/ukuran/warna/harga/qty/subtotal); `product_images` dibaca lewat relasi `items.product.primaryImage` hanya untuk thumbnail.

### 5.2 Endpoint (tidak berubah)
| Method | URI | Nama route | Handler | Hasil |
|---|---|---|---|---|
| GET | `/orders/{order_number}` | `orders.show` | `OrderController@show` | 200 HTML milik user; guest → 302 `/login`; user lain / nomor tidak ada → 404 |
| POST | `/orders/{order_number}/cancel` | `orders.cancel` | `OrderController@cancel` | 302 ke `orders.show` flash `success` `Pesanan dibatalkan.` atau flash `error` bila status bukan `pending_payment`; guest → `/login`; user lain → 404 |

Tidak ada request body baru. Tombol cetak tidak memanggil server; ia memanggil `window.print()`. CSRF cancel tetap `@csrf`; token kedaluwarsa → 419 framework. Error validasi/status tetap dari `partials.flash`/`partials.errors` di layout (jangan diduplikasi di view).

### 5.3 Kontrak Data View
Controller tetap mengirim `$order` (Order milik user). View hanya boleh mengakses: `$order->order_number`, `status`, `status_label`, `isPendingPayment()`, `created_at`, `expires_at`, `recipient_name`, `phone`, `address_line`, `district`, `city`, `province`, `postal_code`, `subtotal`, `shipping_cost`, `total_amount`, `items`; setiap `$item`: `product_name`, `sku`, `size`, `color`, `price`, `quantity`, `subtotal`, `product` (boleh null bila produk soft-deleted), `product->primaryImage` (boleh null). Turunan di Blade: `$itemCount = (int) $order->items->sum('quantity');`.

### 5.4 Kontrak UI, Aset, dan Data Attribute
- Aset: `public/css/order-invoice.css` via `@push('styles')`; `public/js/order-invoice.js` via `@push('scripts')` dengan `defer`. Halaman lain tidak boleh memuat keduanya.
- Root: `<div class="invoice-page" data-invoice-page>`.
- Lembar: `<article class="invoice-sheet" aria-labelledby="invoice-title">`; `<h1 id="invoice-title" class="invoice-head__title">Invoice <span class="invoice-head__number">{{ $order->order_number }}</span></h1>`.
- Cap: `<div class="invoice-stamp invoice-stamp--{{ $order->status }}">` dengan label + `{{ $order->status_label }}`.
- Tombol cetak: `<button type="button" class="invoice-print" data-invoice-print hidden>Cetak Invoice</button>`; JS mengubah `hidden = false` dan memasang listener `click` → `window.print()`.
- Cancel: `<form method="POST" action="{{ route('orders.cancel', $order->order_number) }}" onsubmit="return confirm('Batalkan pesanan ini? Stok akan dikembalikan.');">@csrf<button type="submit" class="invoice-cancel">Batalkan Pesanan</button></form>`, hanya bila `$order->isPendingPayment()`.
- Item: `<li class="invoice-item">` berisi `.invoice-thumb` (selalu `@include('products._tee', ['tone' => 'silver', 'class' => 'invoice-thumb__tee'])`, lalu `<img class="invoice-thumb__img" ...>` hanya bila `$item->product && $item->product->primaryImage`), info, dan `<dl class="invoice-item__money">` 3 sel. Harga wajib memakai `@include('products._price', ['price' => ..., 'class' => '...'])` agar literal `Rp ...` di `aria-label` tetap ada.
- Thumbnail img: `src="{{ Storage::url($image->image_path) }}"`, `alt="Foto {{ $item->product_name }}"`, `width="80" height="80"`, `loading="lazy"`, `decoding="async"`, `onerror="this.hidden = true"`; fallback `_tee` tetap terlihat.
- Tanpa utility Tailwind/Breeze (`rounded-lg`, `bg-white`, `text-gray-*`, `min-w-full`, `shadow-sm`, `@vite`), tanpa partial flash/errors di view, tanpa inline style.

## 6. Daftar Task

### T1 — Preflight (prasyarat: tidak ada)
**File:** tidak ada perubahan.

**Langkah**
1. `git status --short`; catat file kotor existing dan jangan disentuh.
2. `php artisan test`; catat baseline. Harapkan **162 passed**; bila berbeda, catat angka aktual dan hentikan bila ada tes merah.
3. Baca ulang `routes/web.php`, `app/Http/Controllers/OrderController.php`, `app/Models/Order.php`, `app/Models/OrderItem.php`, `app/Models/Product.php`, `app/Enums/OrderStatus.php`, `resources/views/orders/show.blade.php`, `resources/views/layouts/shop.blade.php`, `public/css/checkout.css` (bagian note/ticket/motion), `public/js/checkout.js`, `tests/Feature/OrderTest.php`, `tests/Feature/CheckoutPageFrontendTest.php` (bagian aset + harness Node).
4. Pastikan `layouts/shop.blade.php` memiliki `@stack('styles')` dan `@stack('scripts')`; jangan menambah/mengubah layout.
5. Konfirmasi belum ada `public/css/order-invoice.css`, `public/js/order-invoice.js`, `tests/Feature/OrderInvoicePageFrontendTest.php`, dan belum ada selector `.invoice-`/`.order-` di CSS existing.
**Edge case:** baseline berbeda → pakai angka aktual; jangan mengubah tes lama.
**Kriteria selesai:** baseline tercatat; tidak ada file berubah. **Verifikasi:** `php artisan test` → `Tests: 162 passed`. **Risiko:** rendah.

### T2 — Eager load thumbnail di controller (prasyarat: T1)
**File:** `app/Http/Controllers/OrderController.php`.

**Langkah**
1. Di `show()` ganti eager load menjadi:
```php
$order = $request->user()->orders()
    ->with(['items.product.primaryImage'])
    ->where('order_number', $orderNumber)
    ->firstOrFail();
```
2. Hapus `'payments'` karena tidak ditampilkan. Jangan ubah `index()` dan `cancel()`.
**Edge case:** produk soft-deleted → relasi `product` null (view wajib cek null); `primaryImage` null aman; `preventLazyLoading` non-production tetap lolos karena relasi sudah eager-loaded; `payments` tidak diakses view.
**Kriteria selesai:** hanya baris eager load berubah; `OrderTest` tetap hijau. **Verifikasi:** `php artisan test --filter=OrderTest` → `Tests: 10 passed`. **Risiko:** rendah.

### T3 — CSS kerangka, header, cap, item, alamat (prasyarat: T1)
**File:** `public/css/order-invoice.css` [BARU] (bagian 1).

**Langkah**
1. Buat file dengan komentar pembuka `/* Halaman invoice pesanan - kerangka, header, cap, item, alamat */`.
2. Implementasikan `.invoice-page`, `.invoice-crumbs`, `.invoice-sheet`, `.invoice-sheet__strip`, `.invoice-sheet__body`, `.invoice-head` (+ `__main`, `__aside`, `__kicker`, `__title`, `__number`, `__copy`, `__meta`), `.invoice-stamp` (+ varian status, `__label`, `__value`), `.invoice-deadline`, `.invoice-actions`, `.invoice-print`, `.invoice-back`, `.invoice-cancel`, `.invoice-layout`, `.invoice-main`, `.invoice-section` (+ `__head`, `__title`, `__count`, `__empty`), `.invoice-lines`, `.invoice-item`, `.invoice-thumb` (+ `__tee`, `__img`), `.invoice-item__info` (+ `__name`, `__variant`, `__sku`), `.invoice-item__money` (+ `__cell`, `__price`, `__subtotal`), `.invoice-address` (+ `__recipient`, `__phone`, `__line`).
3. Terapkan nilai persis tabel Spesifikasi layout & CSS; jangan menulis blok summary/print/motion di task ini.
**Edge case:** 320 px: nama/SKU/alamat panjang wrap; grid item menumpuk `"thumb info" "money money"`; tombol aksi wrap; minimal 44 px; jangan `overflow-x: hidden`.
**Kriteria selesai:** CSS bagian 1 valid, semua selector layar berprefix `.invoice-`, tanpa hex/`@import`/`overflow-x`/`!important`.
**Verifikasi:** jumlah `{` = `}`; `Select-String -Path public\css\order-invoice.css -Pattern '#[0-9A-Fa-f]{3,8}\b|overflow-x|@import|!important'` → tidak ada hasil; `invoice-stamp--pending_payment` ditemukan. **Risiko:** sedang.

### T4 — CSS ringkasan, tiket, print A4, motion, reduced-motion (prasyarat: T3)
**File:** `public/css/order-invoice.css` (lanjutan).

**Langkah**
1. Tambahkan komentar `/* Ringkasan tagihan + tiket + print + motion */` lalu `.invoice-summary` (+ `__head`, `__title`, `__brand`, `__body`, `__rule`, `__hint`), `.invoice-totals` (+ `__row`, `.invoice-totals__amount`), `.invoice-summary__ticket` (+ `__label`, `__price`).
2. Tambahkan `@page` dan `@media print` persis spesifikasi print; pastikan hanya chrome di daftar pengecualian yang memakai selector non-`.invoice-`.
3. Tambahkan 4 keyframe + pemasangan animasi persis tabel Motion; tombol pakai transisi 180 ms; `.invoice-print[hidden] { display: none; }`.
4. Tambahkan satu blok `@media (prefers-reduced-motion: reduce)` sebagai blok terakhir file.
**Edge case:** total jutaan tetap dalam tiket (clamp, `min-width: 0`); banyak item tidak memotong aside sticky (`align-items: start`); box-shadow tidak membuat overflow 320 px; `@page` tidak mengganggu tampilan layar; print tidak memakai `!important`; reduksi motion tidak menghapus outline fokus.
**Kriteria selesai:** ringkasan + print + motion lengkap; tepat 4 keyframe; tanpa hex/`overflow-x`/`!important`; reduced-motion di akhir.
**Verifikasi:** `Select-String -Path public\css\order-invoice.css -Pattern '@keyframes\s+invoice-'` → 4 hasil; `@media print` → 1; `@page` → 1; `prefers-reduced-motion` → 1 dan berada di akhir; `!important|#[0-9A-Fa-f]{3,8}\b|overflow-x` → tidak ada hasil; `{` = `}`. **Risiko:** sedang.

### T5 — Tulis ulang view invoice (prasyarat: T2, T4)
**File:** `resources/views/orders/show.blade.php`.

**Langkah**
1. `@extends('layouts.shop')`; title sesuai copy final; `@push('styles')` memuat `css/order-invoice.css`; `@section('content')`; `@push('scripts')` memuat `js/order-invoice.js` dengan `defer`.
2. Di awal section hitung `$itemCount = (int) $order->items->sum('quantity');`.
3. Render root `.invoice-page[data-invoice-page]` berisi: breadcrumb; `<article class="invoice-sheet">` dengan strip dekoratif `aria-hidden="true"`; `.invoice-sheet__body`; header (main + aside cap/deadline/actions); `.invoice-layout` (main + aside summary).
4. Header: kiri kicker + `<h1 id="invoice-title">Invoice <span class="invoice-head__number">{{ $order->order_number }}</span></h1>` + copy + meta `Dibuat`; kanan cap status, deadline (conditional), actions: tombol cetak `hidden`, tautan kembali, form cancel (conditional pending) persis Kontrak UI.
5. Main kiri: section item dengan `@forelse ($order->items as $item)`; di loop `@php $product = $item->product; $image = $product ? $product->primaryImage : null; @endphp`; thumbnail, info, money 3 sel dengan `_price`; `@empty` pesan kosong. Lalu section alamat dengan `recipient_name`, `phone`, `address_line`, baris wilayah: `{{ $order->district ? $order->district.', ' : '' }}{{ $order->city }}, {{ $order->province }} {{ $order->postal_code }}` (tanpa koma di depan bila `district` null).
6. Aside ringkasan: head `Ringkasan tagihan` + `Toko Baju`; `dl.invoice-totals` baris `Jumlah item` (`{{ $itemCount }} item`), `Subtotal` `_price`, `Ongkir` `_price`; `.invoice-summary__rule`; `.invoice-summary__ticket` label `Total` + `_price` `total_amount`; hint `Total yang tercatat saat pesanan dibuat.` Semua nominal dari properti `$order`/`$item` (jangan hitung ulang total).
7. Jangan memakai utility Tailwind/Breeze, `@vite`, partial flash/errors, atau mengubah action/method/field cancel. Jangan menampilkan payment/courier/resi/notes.
**Edge case:** `$product` null (soft-deleted) → jangan akses `primaryImage`; `$image` null → hanya `_tee`; `district` null → format wilayah tanpa koma awal; `expires_at` null → tidak ada teks `Bayar sebelum`; order `cancelled`/`paid` → tidak ada form cancel; order kosong → pesan empty; `OrderTest` tetap melihat `Rp 400.000`, `Rp 420.000`, `Batalkan Pesanan`.
**Kriteria selesai:** halaman merender seluruh struktur retro; tidak ada utility Tailwind lama; kontrak harga/cancel/tautan sesuai.
**Verifikasi:** `php artisan test --filter=OrderTest` → `Tests: 10 passed`; `Select-String -Path resources\views\orders\show.blade.php -Pattern 'rounded-lg|text-gray-|min-w-full|bg-white|@vite|shadow-sm'` → tidak ada hasil. **Risiko:** sedang.

### T6 — JS progressive enhancement tombol cetak (prasyarat: T5)
**File:** `public/js/order-invoice.js` [BARU].

**Langkah**
1. Tulis ES5 IIFE tanpa library/console:
```js
(function () {
  "use strict";

  var page = document.querySelector("[data-invoice-page]");
  if (!page) {
    return;
  }

  var printButton = page.querySelector("[data-invoice-print]");
  if (!printButton) {
    return;
  }

  printButton.hidden = false;
  printButton.addEventListener("click", function () {
    window.print();
  });
})();
```
2. Pastikan atribut `data-invoice-page` dan `data-invoice-print` sama dengan view T5.
**Edge case:** halaman tanpa root/tombol → berhenti tanpa error; JS mati → tombol tetap tersembunyi oleh atribut `hidden` + CSS `[hidden]`, konten tetap terbaca; klik berulang memanggil `window.print()` setiap klik; tidak memakai `innerHTML`.
**Kriteria selesai:** `node --check` lolos; tombol muncul dan memanggil print saat diklik. **Verifikasi:** `node --check public\js\order-invoice.js` → exit 0 tanpa output. **Risiko:** rendah.

### T7 — Tes fitur halaman invoice (prasyarat: T5, T6)
**File:** `tests/Feature/OrderInvoicePageFrontendTest.php` [BARU].

**Langkah**
1. `use RefreshDatabase;`; `setUp()` memanggil `parent::setUp()`, `Cache::flush()`, `DB::flushQueryLog()`. Salin helper `customer()`, `makeVariant()`, `addCartItem()`, `placeOrder()` dari `tests/Feature/OrderTest.php`; tambah `addressFor()` dan `placeOrder` yang menerima `Address`/lines seperti `OrderTest`.
2. Tulis 7 tes:
   - `test_order_invoice_renders_retro_layout_and_contract`: order dengan alamat + item; GET `orders.show` 200; assert `invoice-page`, `data-invoice-page`, `invoice-sheet`, `invoice-stamp`, `invoice-summary`, `invoice-layout`, `invoice-lines`, `Lembar tagihan`, `Invoice`, `Item pesanan`, `Alamat pengiriman`, `Ringkasan tagihan`, `Cetak Invoice`, `Kembali ke Pesanan`, `Batalkan Pesanan`, `data-invoice-print`, `hidden`, `css/order-invoice.css`, `js/order-invoice.js`, `href="'.e(route('orders.index')).'"`, `action="'.e(route('orders.cancel', $order->order_number)).'"`; `assertDontSee` utility Tailwind lama; GET `orders.index` `assertDontSee('order-invoice.css')` dan `assertDontSee('js/order-invoice.js')`.
   - `test_order_invoice_shows_items_address_and_totals`: `config(['shop.flat_shipping_cost' => 20000])`; alamat `recipient_name => 'Siti Penerima'`, `district => null`, `city => 'Semarang'`, `province => 'Jawa Tengah'`, `postal_code => '50263'`, `address_line => 'Jl. Setiabudi No. 10'`; variant `size => 'M'`, `color => 'Hitam'`, `sku => 'INV-TEST-1'`; produk `Hoodie Snapshot`, harga 200000, qty 2; assert 200, nomor order, `Dibuat`, `Menunggu Pembayaran`, `Hoodie Snapshot`, `M / Hitam`, `SKU: INV-TEST-1`, `Harga satuan`, `Jumlah`, `Subtotal`, `2 item`, `Rp 200.000`, `Rp 400.000`, `Rp 420.000`, `Siti Penerima`, `Jl. Setiabudi No. 10`, `Semarang, Jawa Tengah 50263`, `Rp 420.000`, dan `assertDontSee(', Semarang, Jawa Tengah 50263')`.
   - `test_order_invoice_renders_thumbnail_image_and_fallback`: dua item; produk A `ProductImage::factory()->create(['product_id' => ..., 'image_path' => 'products/invoice-a.jpg', 'is_primary' => true, 'sort_order' => 0])`; produk B tanpa gambar; produk C dibuat lalu di-soft-delete setelah order; GET 200; assert `invoice-thumb__img`, `products/invoice-a.jpg`, `onerror="this.hidden = true"`, `invoice-thumb__tee`, dan nama snapshot produk C tetap tampil.
   - `test_order_invoice_eager_loads_images_and_skips_payments_query`: dua item dari dua produk berbeda masing-masing punya primary image; `DB::flushQueryLog(); DB::enableQueryLog();`; GET 200; hitung query yang mengandung `from "order_items"`, `from "products"`, `from "product_images"`, `from "payments"` → masing-masing `order_items`/`products`/`product_images` = 1 dan `payments` = 0.
   - `test_order_invoice_status_stamp_deadline_and_cancel_visibility`: order pending dengan `expires_at` diisi → assert `Bayar sebelum`, `Batalkan Pesanan`, kelas `invoice-stamp--pending_payment`; update `status => paid`, `expires_at => null` → GET: `Dibayar`, `invoice-stamp--paid`, `assertDontSee('Bayar sebelum')`, `assertDontSee('Batalkan Pesanan')`; loop status lain (`processing`, `shipped`, `completed`, `cancelled`, `expired`) assert label dan kelas stamp sesuai `OrderStatus::label($status)`.
   - `test_order_invoice_assets_follow_static_retro_rules`: baca CSS/JS via `file_get_contents(public_path(...))`; CSS: hapus komentar, tanpa hex mentah/`@import`/`overflow-x`/`!important`; `{` = `}`; tepat 4 keyframe `invoice-` (nama lengkap); tepat 1 `@media (prefers-reduced-motion: reduce)` di akhir dengan `animation: none;` dan `transform: none;`; tepat 1 `@media print`, `@page`, print memuat `display: none;` untuk `.shop-head`, `.shop-foot`, `.invoice-actions`; selector non-`.invoice-` hanya boleh `body`, `.shop-head`, `.shop-foot`, `.skip-link`, `.notice` dan hanya setelah posisi `@media print`. JS: pola ES5 yang sama dengan `CheckoutPageFrontendTest` (tanpa `=>`/`const `/`let `/`fetch(`/`XMLHttpRequest`/`console.`), memuat `data-invoice-page`, `data-invoice-print`, `hidden = false`, `window.print()`.
   - `test_order_invoice_script_reveals_print_button_and_calls_window_print`: harness Node `vm` via `new Process(['node', '-'], base_path(), null, $script, 30)` mengikuti pola `CheckoutPageFrontendTest` baris 367–616; stub `document.querySelector("[data-invoice-page]")`, `page.querySelector("[data-invoice-print]")` dengan `hidden: true` dan `addEventListener`, `window.print` penghitung; setelah script dijalankan assert `printButton.hidden === false`, dispatch `click` → hitungan print = 1; konteks tanpa page tidak melempar error; output harness `invoice-js-ok`.
3. Jangan mengubah `OrderTest` atau tes lain. Jangan assert pesan validasi bahasa Inggris.
**Edge case:** query log SQLite memakai `from "order_items"`; `Storage::url` tidak butuh file fisik; query `payments` tidak ada karena eager load dihapus; `assertSee('Rp 400.000')` cocok lewat `aria-label` `_price`; status class memakai underscore (`invoice-stamp--pending_payment`).
**Kriteria selesai:** 7 tes baru lulus; `OrderTest` 10 lulus; total suite 169 passed.
**Verifikasi:** `php artisan test --filter=OrderInvoicePageFrontendTest` → `Tests: 7 passed`; `php artisan test --filter=OrderTest` → `Tests: 10 passed`; `php artisan test` → `Tests: 169 passed`. **Risiko:** rendah.

### T8 — QA browser, print, dan regresi (prasyarat: T7)
**File:** tidak ada perubahan kode (kecuali perbaikan bug yang ditemukan, tetap dalam file cakupan T2–T7).

**Langkah**
1. `php artisan serve`; login customer; pastikan punya order `INV-...` dengan beberapa item dan alamat; buka `/orders/{order_number}` (termasuk via host LAN bila diuji dari perangkat lain).
2. Lebar 320, 360, 390, 768, 1024, 1440 px: `document.documentElement.scrollWidth <= window.innerWidth` → `true` di semua lebar; ringkasan berdampingan di ≥1000 px dan menumpuk di bawahnya; ringkasan sticky di ≥1000 px saat scroll daftar panjang.
3. Cek konten: nomor invoice, tanggal, cap status, judul item, thumbnail tampil/fallback kaos saat file gambar dihapus, nama/varian/SKU/qty/harga satuan/subtotal, alamat lengkap, `Jumlah item`, `Subtotal`, `Ongkir`, tiket `Total` sesuai DB; `district` null tanpa koma awal; total jutaan tidak overflow.
4. Cek status: pending dengan `expires_at` menampilkan `Bayar sebelum` + `Batalkan Pesanan`; pending tanpa `expires_at` tidak menampilkan `Bayar sebelum`; paid/completed/cancelled/expired tidak menampilkan `Batalkan Pesanan`; klik batal → konfirmasi → redirect detail flash `Pesanan dibatalkan.` dan stok kembali (perilaku existing).
5. Cek cetak: tombol `Cetak Invoice` terlihat dan klik memanggil `window.print()` (di headless: stub `window.print` lewat CDP/evaluate lalu klik, hitung panggilan = 1); emulasi `@media print` atau `Page.printToPDF` → header/footer situs, breadcrumb, tombol cetak/kembali/batal, notice tersembunyi; judul, cap, item, alamat, ringkasan, total tetap tampil; tidak ada konten terpotong di A4.
6. Cek JS off: tombol cetak tidak tampil (tidak ada tombol mati), seluruh informasi tetap terbaca, cancel tetap berfungsi; cek `prefers-reduced-motion`: tidak ada animasi/transform pada lembar/cap/tiket, tombol tidak bergeser, outline fokus tetap oranye `solid 3px`.
7. Cek keyboard-only: Tab melewati breadcrumb, tautan kembali, tombol cetak, tombol batal; Enter/Space aktif; fokus terlihat. Cek gambar 404/soft-deleted, nama/alamat panjang.
8. Regresi: guest buka `/orders/{order_number}` → redirect `/login`; user lain / nomor acak → 404; halaman lain tidak memuat `order-invoice.css`/`order-invoice.js`; `css/order-invoice.css` + `js/order-invoice.js` + aset layout 200; tidak ada request Vite/Tailwind; `git status --short` hanya file cakupan + file kotor existing yang tidak berubah.
**Edge case:** dialog print tidak bisa diotomatiskan headless → verifikasi via stub + emulasi print/PDF; font Google diblokir → fallback `Arial Narrow`/`Georgia`/system UI tetap rapi; zoom 200% tanpa horizontal scroll; target browser evergreen.
**Kriteria selesai:** semua pemeriksaan lolos; tidak ada file di luar cakupan berubah. **Verifikasi:** `git status --short`, `git diff --name-only`, `php artisan test` → `Tests: 169 passed`. **Risiko:** rendah.

## 7. Pengujian Akhir

- **Normal:** customer membuka order miliknya → invoice 200; nomor, tanggal, cap status, item + thumbnail/fallback, alamat, ringkasan, total benar; tombol cetak memanggil print; print preview menyembunyikan chrome situs dan menampilkan invoice; cancel pending mengembalikan stok dan redirect dengan flash.
- **Gagal:** guest → `/login`; order user lain/tidak ada → 404; `POST cancel` order non-pending → redirect detail flash error dan status/stok tetap; produk soft-deleted/gambar 404 → fallback `_tee` tanpa broken image; JS mati → tombol cetak tersembunyi; CSRF kedaluwarsa → 419 framework.
- **Batas:** lebar 320/360/390/768/1024/1440 px; zoom 200%; nama produk/SKU/penerima/alamat panjang; `district` null; `expires_at` null; total jutaan; banyak item; seluruh status `OrderStatus`; A4 print; keyboard-only; `prefers-reduced-motion`; JS off.
- **Regresi:** `OrderTest` 10 passed; total suite **169 passed**; halaman lain tidak memuat aset invoice; layout, controller selain baris eager load, service, migration, dan tes lama tidak berubah; perilaku cancel existing tetap.
- **Performa:** tes query mengunci `order_items` = 1, `products` = 1, `product_images` = 1, `payments` = 0 untuk dua item; thumbnail `loading="lazy"`/`decoding="async"` + `width`/`height`; hanya dua aset statis baru tanpa library/gambar tambahan; animasi transform/opacity total ≤ ±0,60 detik tanpa loop. Angka Lighthouse tidak dijadikan kriteria blokir.

## 8. Risiko dan Rollback

| Risiko | Dampak | Mitigasi |
|---|---|---|
| CSS `.invoice-` bertabrakan dengan halaman lain | Tampilan halaman lain rusak | Semua selector layar berprefix `.invoice-`; file hanya dimuat via `@push('styles')` di view ini; tes statis memeriksa prefix; pengecualian hanya di `@media print`. |
| Eager load baru / hapus payments memicu lazy load atau query regresi | Halaman 500 atau query membengkak | Tes query count mengunci 1 query per relasi dan 0 payments; view tidak mengakses relasi lain; `OrderTest` dijalankan. |
| `hidden` pada tombol cetak tertimpa CSS `display` | Tombol tampil tanpa JS | Aturan `.invoice-print[hidden] { display: none; }`; JS mengubah `hidden = false`; QA JS off. |
| Print CSS menyembunyikan konten penting atau memakai `!important` | Invoice tercetak kosong/terpotong | Hanya chrome + aksi yang disembunyikan; QA emulasi print/PDF; tanpa `!important`; `@page` A4. |
| Thumbnail 404/produk soft-deleted | Broken image / error relasi | Cek `$item->product` dan `primaryImage`; `_tee` selalu dirender; `onerror="this.hidden = true"`; tes fallback. |
| `_price` / cancel berubah sehingga `OrderTest` merah | Regresi perilaku lama | Wajib memakai `_price` dan mempertahankan teks `Batalkan Pesanan`; jalankan `OrderTest` tiap task view. |
| Overflow horizontal di 320 px atau teks panjang | UI rusak | `min-width: 0`, `overflow-wrap: anywhere`, grid menumpuk, tombol wrap; QA semua lebar; tanpa `overflow-x: hidden`. |
| Mengedit file working tree lama | Konflik/kehilangan pekerjaan | Hanya sentuh file cakupan + plan ini; jangan `git checkout` massal. |

**Rollback:** hapus `public/css/order-invoice.css`, `public/js/order-invoice.js`, `tests/Feature/OrderInvoicePageFrontendTest.php`; kembalikan view dengan `git checkout -- resources/views/orders/show.blade.php` (hanya path ini); kembalikan baris eager load `OrderController@show` menjadi `->with(['items', 'payments'])`. Tidak ada perubahan database/migration/layout yang perlu dibatalkan. Jangan commit kecuali diminta.

## 9. Asumsi dan Pertanyaan yang Masih Terbuka

- Target tunggal adalah `GET /orders/{order_number}` (`orders.show`), termasuk URL LAN `192.168.1.5:8000/orders/INV-...`; halaman daftar pesanan tidak disentuh.
- Keputusan user sudah dikunci: cetak nyata A4 via tombol + `@media print`; thumbnail produk dengan eager load; status + batas bayar + tombol batal existing tanpa blok payment gateway.
- `layouts/shop.blade.php` sudah memiliki `@stack('styles')` dan `@stack('scripts')` di working tree; layout tidak diubah. Bila stack hilang, implementasi tidak bisa memuat aset tanpa mengubah layout — hentikan dan laporkan.
- `payments` tidak ditampilkan karena Midtrans belum terpasang dan tidak diminta; tidak ada tombol bayar. `courier`, `tracking_number`, `notes` juga tidak ditampilkan (di luar permintaan; dapat ditambah setelah Fase 8).
- Motion "smooth" diartikan sebagai satu rangkaian animasi masuk CSS-only + transisi tombol, bukan canvas/video/parallax/loop, demi performa dan aksesibilitas.
- Dialog cetak browser tidak dapat diotomatiskan penuh secara headless; bukti QA memakai stub `window.print()` + emulasi media print/PDF.
- Tidak ada pertanyaan terbuka yang menghalangi implementasi.
- Usulan di luar cakupan (jangan dikerjakan di plan ini): redesign halaman `orders.index` (masih Tailwind polos), blok status pembayaran setelah Midtrans, tampilan kurir/resi/catatan setelah Fase 8, ekstraksi komponen retro bersama ke partial CSS, penanda tangan/QR invoice, atau unduhan PDF server-side.
