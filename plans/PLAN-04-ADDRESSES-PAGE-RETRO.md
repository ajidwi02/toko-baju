# PLAN-04 — Redesign Halaman Alamat Pengiriman: Daftar & Edit (Retro Merch Store)

> Dokumen eksekusi untuk junior programmer / model AI kecil.
> Kerjakan task berurutan. Jangan improvisasi di luar dokumen.
> Jangan mengubah kode saat membaca rencana ini; task di bawah adalah pekerjaan implementasi terpisah.

## 1. Tujuan dan Hasil Akhir

Halaman `GET /addresses` menjadi **"Buku alamat"** retro berisi daftar alamat tersimpan dalam kartu "lembar resi" dan panel panduan di samping. Halaman `GET /addresses/{address}/edit` menjadi **"Label kirim"** retro dengan formulir alamat yang sudah terisi data lama. Tampilan rapi dari 320 px sampai 1440 px, fokus keyboard terlihat, motion masuk terukur yang menghormati `prefers-reduced-motion`, dan render cepat tanpa library atau build tool baru. Seluruh kontrak backend (route, method, nama field, validasi, redirect, flash, hak milik) tidak berubah.

## 2. Cakupan dan Non-Cakupan

**Termasuk**
- Penulisan ulang markup dan layout `resources/views/addresses/index.blade.php`.
- Penulisan ulang markup dan layout `resources/views/addresses/edit.blade.php`.
- CSS statis bersama untuk kedua halaman `public/css/address-book.css` [BARU].
- JS statis progressive enhancement untuk halaman edit `public/js/address-edit.js` [BARU].
- Tes fitur baru `tests/Feature/AddressPagesFrontendTest.php` [BARU].
- State kosong daftar alamat, kartu alamat + badge default, aksi Edit/Hapus, stepper checkout, panel panduan, stempel dekoratif, dan motion CSS-only.

**TIDAK termasuk**
- Halaman `addresses.create`, `resources/views/addresses/_form.blade.php`, `public/css/address-create.css`, `public/js/address-create.js`, dan `tests/Feature/AddressCreatePageFrontendTest.php` — **wajib tidak disentuh**.
- Mengubah `test_edit_address_page_does_not_load_create_page_assets` (tes lama) — edit baru harus tetap lolos: tampil teks `Edit Alamat`, **tidak** memuat `css/address-create.css`, `js/address-create.js`, dan **tidak** mengandung atribut `data-address-page`.
- Halaman checkout, keranjang, pesanan, katalog, beranda, detail produk, login, register, admin.
- Mengubah `app/Http/Controllers/AddressController.php`, `app/Http/Requests/AddressRequest.php`, `routes/web.php`, model, migration, seeder, factory.
- Mengubah `resources/views/layouts/shop.blade.php` — `@stack('styles')` dan `@stack('scripts')` **sudah ada**; jangan edit layout.
- Mengubah `public/css/base.css`, `public/css/storefront.css`, `public/css/cart.css`, `public/css/address-create.css`, `public/js/retro.js`, `public/js/cart.js`, `public/js/address-create.js`, `public/js/product-detail.js`, `public/js/auth.js`.
- Mengubah `resources/views/partials/flash.blade.php` atau `resources/views/partials/errors.blade.php`.
- Tombol cepat "Jadikan default" di daftar (keputusan pengguna: tetap lewat halaman Edit).
- Dialog konfirmasi hapus kustom (keputusan pengguna: tetap `confirm()` native).
- Pemasangan package baru, Vite, Tailwind build, Alpine, gambar/font baru, perubahan `package.json`/`composer.json`.
- AJAX, endpoint/route baru, JSON, dropdown provinsi/kota, formatter telepon, terjemahan pesan validasi, perubahan redirect setelah simpan/hapus.

## 3. Kondisi Kode Saat Ini

- `routes/web.php` baris 28–44: semua route alamat berada dalam middleware `auth`. `Route::resource('addresses', AddressController::class)->except(['show'])` (baris 36) menghasilkan `addresses.index` (`GET /addresses`), `addresses.create`, `addresses.store`, `addresses.edit` (`GET /addresses/{address}/edit`), `addresses.update` (`PUT/PATCH`), `addresses.destroy` (`DELETE`). Guest diarahkan ke `/login`.
- `app/Http/Controllers/AddressController.php`:
  - `index()` (baris 11–19) mengambil `$request->user()->addresses()->orderByDesc('is_default')->orderBy('id')->get()` lalu `view('addresses.index', compact('addresses'))`.
  - `edit()` (baris 49–54) memakai `$request->user()->addresses()->findOrFail($address)` (alamat user lain → 404) lalu `view('addresses.edit', ['address' => $model])`.
  - `store()`/`update()`/`destroy()` redirect ke `addresses.index` dengan flash `success` (`Alamat berhasil ditambahkan.` / `Alamat berhasil diperbarui.` / `Alamat berhasil dihapus.`). Saat default dihapus, alamat terbaru (`latest('id')`) dipromosikan jadi default.
  - `update()` dengan `is_default` tidak dikirim/`false` akan menyetel alamat itu non-default tanpa mempromosikan alamat lain (perilaku lama; jangan diubah).
  - **Jangan ubah controller.**
- `app/Http/Requests/AddressRequest.php` aturan validasi (sumber kebenaran): `label` required string max 50; `recipient_name` required string max 255; `phone` required string regex `/^08[0-9]{8,13}$/`; `province` required string max 100; `city` required string max 100; `district` nullable string max 100; `postal_code` required digits:5; `address_line` required string; `is_default` nullable boolean.
- `database/migrations/2026_12_13_000001_create_addresses_table.php`: kolom `id`, `user_id`, `label(50)`, `recipient_name`, `phone(20)`, `province(100)`, `city(100)`, `district(100) nullable`, `postal_code(10)`, `address_line` text, `is_default` boolean default false, timestamps; index `user_id`; FK `user_id` cascade.
- `resources/views/addresses/index.blade.php` (66 baris): masih memakai class Tailwind (`flex`, `rounded-lg bg-white`, `text-gray-*`, `text-indigo-*`) yang tidak punya CSS karena `layouts.shop` hanya memuat `base.css` + `storefront.css` → halaman tidak terender. Isi lama: judul `Alamat Pengiriman`, tombol `Tambah Alamat` → `route('addresses.create')`, state kosong `Belum ada alamat tersimpan.` + `Tambah Alamat Pertama`, daftar kartu berisi label, badge `Default`, penerima · telepon, alamat, tautan `Edit` → `route('addresses.edit', $address)`, form hapus `POST route('addresses.destroy', $address)` + `@csrf` + `@method('DELETE')` + `onsubmit="return confirm('Hapus alamat ini?');"`, dan tautan `Kembali ke Checkout` → `route('checkout.index')`.
- `resources/views/addresses/edit.blade.php` (21 baris): `@extends('layouts.shop')`, `<title>Edit Alamat — Toko Baju Online</title>`, `H1 Edit Alamat`, form `POST route('addresses.update', $address)` + `@csrf` + `@method('PUT')` + `@include('addresses._form')`, tombol `Simpan Perubahan`, tautan `Batal` → `route('addresses.index')`; juga masih Tailwind. `_form.blade.php` memakai `old('field', $address->field ?? '')` dan checkbox `@if (old('is_default', $address->is_default ?? false)) checked @endif`.
- `resources/views/addresses/create.blade.php` + `public/css/address-create.css` + `public/js/address-create.js` (PLAN-03): sudah retro "Label kirim" dengan prefix class `address-*`; tidak dimuat di halaman lain. `address-create.css` menjadi acuan nilai CSS untuk chrome stepper, sheet, field, checkbox, submit, guide, stempel, dan motion.
- `resources/views/layouts/shop.blade.php`: memuat Google Fonts (Barlow Condensed + Roboto Slab), `css/base.css`, `css/storefront.css`, `@stack('styles')` di `<head>` (baris 16); `<main class="shop-main">` sudah menyertakan `partials.flash` + `partials.errors`; di akhir body ada `js/retro.js` + `@stack('scripts')` (baris 74). **Jangan edit layout.**
- `public/css/base.css`: token `--color-paper #EDE6D2`, `--color-paper-light #F6F0DF`, `--color-ink #1B1B1B`, `--color-ink-soft #4A463A`, `--color-label-dark #2B2A1E`, `--color-label-text #F4EFE0`, `--color-indigo-*`, `--color-accent-red #D3262B`, `--color-accent-green #1E8A4A`, `--color-accent-orange #F29A1F`, `--color-accent-yellow #F7C531`, `--gradient-card`, `--font-display`/`--font-body` (Barlow Condensed), `--font-slab` (Roboto Slab), `--font-ui` (system UI), `--ease-out`, `--dur-fast 180ms`, `--dur-mid 320ms`, `.visually-hidden`, `.skip-link`, `.grain`, `.notice*`, dan fokus global `:focus-visible` outline oranye 3 px offset 3 px.
- `public/css/storefront.css`: `.shop-main` = `max-width: var(--container)` (1180 px), `padding: 26px 16px 72px`. Halaman tidak perlu `.shop-wrap` tambahan.
- `public/css/cart.css` + `resources/views/cart/index.blade.php`: pola kartu/panel berbingkai tinta, bar gelap, stagger `--cart-index` (cap 5), `animation-fill-mode: both`, hover kartu hanya background (bukan transform), dan `@media (prefers-reduced-motion: reduce)` di akhir file. `public/css/address-create.css`: pola sheet/field/checkbox/tombol/guide/stempel dengan prefix `address-*`.
- `tests/Feature/AddressTest.php` (10 tes, terverifikasi lulus): mengunci redirect, kepemilikan (404 untuk alamat user lain), default otomatis, promosi default saat hapus, validasi, dan `assertSee('Rumah Sendiri')` pada `addresses.index`. Jangan ubah tes ini.
- `tests/Feature/AddressCreatePageFrontendTest.php` (5 tes, terverifikasi lulus): tes terakhir `test_edit_address_page_does_not_load_create_page_assets` menuntut edit menampilkan `Edit Alamat` dan **tidak** memuat `css/address-create.css`, `js/address-create.js`, `data-address-page`.
- `app/Providers/AppServiceProvider.php`: `Model::preventLazyLoading(! app()->isProduction())` aktif; view tidak boleh mengakses relasi tanpa eager load (view alamat hanya membaca atribut model).
- PHP 7.4: dilarang `match`, `?->`, native enum, named arguments, `str_contains`. JS ES5 IIFE tanpa library.
- Locale `en`: pesan validasi bawaan Laravel berbahasa Inggris; tampilkan `{{ $message }}` apa adanya.
- Working tree saat ini kotor (belum di-commit): `app/Services/CartService.php`, `public/css/storefront.css`, `resources/views/addresses/create.blade.php`, `resources/views/auth/login.blade.php`, `resources/views/cart/index.blade.php`, `resources/views/layouts/shop.blade.php`, `resources/views/products/show.blade.php` (modified); file untracked antara lain `public/css/address-create.css`, `public/js/address-create.js`, `public/css/cart.css`, `public/js/cart.js`, `public/css/auth.css`, `public/js/auth.js`, `public/js/product-detail.js`, `resources/views/layouts/auth-login.blade.php`, `tests/Feature/AddressCreatePageFrontendTest.php`, `tests/Feature/CartPageFrontendTest.php`, `tests/Feature/Auth/LoginPageFrontendTest.php`, `tests/Feature/ProductDetailFrontendTest.php`, `AGENTS.md`, `CHECKPOINT.md`, `plans/PLAN-01..03*`. **Jangan** reset, hapus, atau ubah file tersebut.
- Baseline `php artisan test` per 2026-12-18: **147 passed**.

## 4. Keputusan Teknis dan Alasan

| Keputusan | Alasan |
|---|---|
| Target `GET /addresses` **dan** `GET /addresses/{address}/edit` | Keputusan pengguna: daftar alamat dan halaman edit sama-sama belum terender; edit harus konsisten agar alur kelola alamat tidak putus. |
| Tanpa aksi cepat "Jadikan default" | Keputusan pengguna: default tetap diubah lewat checkbox di halaman Edit; kontrak backend tidak berubah. |
| Konfirmasi hapus tetap `confirm()` native | Keputusan pengguna: perilaku sama seperti keranjang, tanpa JS/modal tambahan. |
| Motion terukur CSS-only | Keputusan pengguna: animasi masuk, badge/stempel "mendarat", micro-interaction hover/fokus; tanpa loop/parallax/library. |
| CSS statis baru `public/css/address-book.css` dengan prefix `address-book-` | Dimuat hanya di index + edit via `@push('styles')`; tidak menyentuh CSS lain; prefix mencegah tabrakan dengan `address-*` milik create. |
| JS statis baru `public/js/address-edit.js` hanya untuk edit | Halaman daftar tidak butuh JS (hapus memakai confirm native); edit butuh state submit + fokus error + reset bfcache; tanpa build tool. |
| Halaman edit memakai markup field sendiri, tanpa `@include('addresses._form')` | `_form.blade.php` tetap utuh; tes lama melarang edit memuat aset create; markup field mengikuti pola create dengan `old('field', $address->field)`. |
| Seluruh class/selector baru berprefix `address-book` | Isolasi penuh dari `base.css`, `storefront.css`, `cart.css`, `address-create.css`; halaman lain tidak memuat file ini. |
| Reuse `layouts.shop`, `partials.flash`, `partials.errors`, token `base.css` | Navbar, flash/error, palet, font, dan fokus global sudah konsisten; tidak ada komponen baru duplikatif. |
| Konsep visual "Buku alamat / Lembar resi" untuk daftar, "Label kirim" untuk edit | Berakar pada subjek (alamat pengiriman): daftar = buku alamat berisi lembar resi dengan badge default seperti stiker enamel; edit = formulir label kirim yang sama dengan create. Konsisten dengan "Nota belanja" (keranjang) dan "Label kirim" (tambah alamat). |
| Tanpa gambar/font/ikon raster baru; stempel dan art state kosong CSS | Menjaga render cepat; tidak ada request aset tambahan selain 1 CSS (dan 1 JS kecil di edit). |
| Stagger kartu dibatasi `min($loop->index, 5)` | Banyak alamat tidak membuat delay animasi memanjang tanpa batas. |
| Hover kartu hanya background (tanpa transform) | Menghindari konflik dengan `animation-fill-mode: both` seperti pola `cart.css`; lift transform hanya pada tombol/CTA. |
| Tidak mengubah query/controller | `$addresses` sudah terurut default dulu lalu `id`; `$address` sudah dimuat pemiliknya; tidak ada relasi yang diakses view sehingga aman dari lazy-loading guard. |

**Rencana desain ringkas (dari skill frontend-design):**
- **Palet (token `base.css`, tanpa hex baru):** `--color-paper` (latar halaman), `--color-paper-light` (panel/kartu/sheet), `--color-ink` (tinta/teks/bingkai), `--color-ink-soft` (teks sekunder), `--color-label-dark` (bar gelap/tombol utama), `--color-label-text` (teks di gelap), `--color-accent-yellow` (kicker bar, nomor step aktif, isi badge), `--color-accent-orange` (bullet catatan, aksen badge), `--color-accent-red` (garis default/badge ring/stempel/error), `--gradient-card` (art state kosong). Alpha hanya memakai `rgba(27, 27, 27, ...)` dan `rgba(237, 230, 210, ...)` seperti create/cart.
- **Tipografi:** Barlow Condensed 700/800 untuk judul, label kartu, tombol, angka stat, dan badge; Roboto Slab 700 untuk kicker, label field kecil, dan sub-stempel; system UI (`--font-ui`) untuk isi data alamat, input, hint, dan pesan error.
- **Layout & perataan:** rata kiri; konten `.address-book` `max-width: 1060px; margin: 0 auto`. Urutan: breadcrumb → header (kicker + H1 + copy, di daftar ada CTA "Tambah alamat" di kanan) → stepper 3 langkah → daftar: 2 kolom (panel daftar `1.45fr` kiri, panduan `0.72fr` kanan sticky ≥1000 px), atau state kosong 2 panel; edit: 2 kolom (sheet formulir kiri, panduan kanan sticky ≥1000 px). Mobile: satu kolom, stepper tetap 3 kolom (angka di atas label <480 px), panel panduan di bawah.
- **Prinsip:** (1) terasa seperti buku alamat/lembar resi cetak, bukan daftar kartu SaaS; (2) sudut tajam, bingkai tinta 2 px, offset shadow solid hitam; (3) badge default adalah satu-satunya elemen paling "bold" di kartu; (4) keterbacaan data (nama, telepon, alamat) di atas estetika; (5) motion satu orkestrasi masuk + respons tombol/field; (6) semua target sentuh ≥44 px, fokus keyboard jelas, `prefers-reduced-motion` dihormati.
- **Review terhadap brief:** tidak memakai default cream+terracotta/serif atau card rounded berbayang lembut; bingkai tinta, bar gelap, badge enamel, stepper, dan stempel adalah keputusan khusus alur pengiriman. Gradient hanya dipakai sebagai art state kosong (bukan di area data/form).

**Wireframe daftar (desktop ≥1000 px):**
```
┌─ Beranda / Keranjang / Alamat pengiriman ─────────────────────────────────┐
│ BUKU ALAMAT                                                               │
│ ALAMAT PENGIRIMAN                               [ TAMBAH ALAMAT ]         │
│ Kelola alamat penerima untuk checkout. Alamat default dipakai lebih dulu. │
│                                                                           │
│ ┌ [1 Keranjang] ─── [2 ALAMAT] ─── [3 Checkout] ───────────────────────┐  │
│ └───────────────────────────────────────────────────────────────────────┘  │
│                                                                           │
│ ┌─ DAFTAR ALAMAT ─────────────────────────┐  ┌─ PANDUAN ALAMAT ─────────┐  │
│ │ ALAMAT                       2 alamat    │  │ SEBELUM CHECKOUT         │  │
│ │ ┌ Rumah ─────────────────── [DEFAULT] ┐ │  │ Alamat tersimpan     2   │  │
│ │ │ PENERIMA                            │ │  │ ▪ Alamat default ...     │  │
│ │ │ Budi Santoso · 081234567890         │ │  │ ▪ Ubah isi alamat ...    │  │
│ │ │ ALAMAT KIRIM                        │ │  │ ▪ Menghapus alamat ...   │  │
│ │ │ Jl. Setiabudi No. 10                │ │  │                          │  │
│ │ │ Banyumanik, Semarang, Jateng 50263  │ │  │   ┌───────────────┐      │  │
│ │ │ - - - - - - - - - - - - - - - - - - │ │  │   │    ALAMAT     │      │  │
│ │ │ [ EDIT ]                    [ HAPUS ]│ │  │   │   TOKO BAJU   │      │  │
│ │ └─────────────────────────────────────┘ │  │   └───────────────┘      │  │
│ │ ┌ Kantor ─────────────────────────────┐ │  │                          │  │
│ │ └─────────────────────────────────────┘ │  │ [ KEMBALI KE CHECKOUT ]  │  │
│ └─────────────────────────────────────────┘  └──────────────────────────┘  │
└───────────────────────────────────────────────────────────────────────────┘
```
Mobile (<1000 px): header + CTA menumpuk (CTA penuh <640 px), stepper 3 kolom, panel daftar lalu panduan; kartu satu kolom; tombol Edit/Hapus tetap inline dan wrap bila sempit; badge default di kanan label atau turun baris.

**Wireframe state kosong (tanpa aside):**
```
┌─ Beranda / Keranjang / Alamat pengiriman ─────────────────────────────┐
│ BUKU ALAMAT                                                            │
│ ALAMAT PENGIRIMAN                              [ TAMBAH ALAMAT ]       │
│ ...                                                                    │
│ ┌─ BUKU ALAMAT KOSONG ───────────────┐ ┌─────────────────────────────┐ │
│ │ (gradient indigo→krem)             │ │ BUKU ALAMAT KOSONG          │ │
│ │    ┌──────────────┐                │ │ BELUM ADA ALAMAT TERSIMPAN. │ │
│ │    │    ALAMAT    │  (stempel)     │ │ Tambahkan alamat penerima…  │ │
│ │    │  TOKO BAJU   │                │ │ [ TAMBAH ALAMAT PERTAMA ]   │ │
│ │    └──────────────┘                │ │                             │ │
│ └────────────────────────────────────┘ └─────────────────────────────┘ │
└────────────────────────────────────────────────────────────────────────┘
```

**Wireframe edit (desktop ≥1000 px, mengikuti pola create):**
```
┌─ Beranda / Keranjang / Alamat pengiriman / Edit alamat ───────────────────┐
│ LABEL KIRIM                                                               │
│ EDIT ALAMAT                                                               │
│ Perbarui data penerima dan alamat tujuan, lalu simpan perubahan.          │
│                                                                           │
│ ┌ [1 Keranjang] ─── [2 ALAMAT] ─── [3 Checkout] ───────────────────────┐  │
│ └───────────────────────────────────────────────────────────────────────┘  │
│                                                                           │
│ ┌─ LABEL KIRIM ────────────────────────┐   ┌─ CATATAN KIRIM ───────────┐  │
│ │ Penerima / Lokasi / Alamat lengkap   │   │ SEBELUM SIMPAN            │  │
│ │ [ field terisi data $address ]       │   │ ▪ Centang default ...     │  │
│ │ [x] Jadikan alamat default           │   │ ▪ Menjadikan default ...  │  │
│ │ [ SIMPAN PERUBAHAN ]  Batal          │   │ ▪ Data lama tetap ...     │  │
│ │                                      │   │   ┌───────────────┐       │  │
│ │                                      │   │   │    SIMPAN     │       │  │
│ │                                      │   │   │   TOKO BAJU   │       │  │
│ └──────────────────────────────────────┘   └───────────────────────────┘  │
└───────────────────────────────────────────────────────────────────────────┘
```

**Copy final (jangan diganti tanpa alasan):**

Daftar alamat (`index`):

| Elemen | Teks |
|---|---|
| `<title>` | `Alamat Pengiriman — Toko Baju Online` |
| Breadcrumb | `Beranda` / `Keranjang` / `Alamat pengiriman` (aktif `aria-current="page"`) |
| Kicker | `Buku alamat` |
| H1 (`id="address-book-title"`) | `Alamat pengiriman` |
| Subjudul | `Kelola alamat penerima untuk checkout. Alamat default dipakai lebih dulu saat membuat pesanan.` |
| Tombol atas | `Tambah alamat` → `route('addresses.create')` |
| `aria-label` stepper | `Langkah checkout` |
| Step 1 (tautan selesai) | `Keranjang` → `route('cart.index')` |
| Step 2 (aktif) | `Alamat` dengan `aria-current="step"` |
| Step 3 | `Checkout` (teks, bukan tautan) |
| Head panel daftar | `Daftar alamat` / `{{ $addresses->count() }} alamat` |
| Label kartu | `{{ $address->label }}` |
| Badge default | `Default` |
| Label blok penerima | `Penerima` |
| Label blok alamat | `Alamat kirim` |
| Tombol kartu | `Edit` → `route('addresses.edit', $address)`; `Hapus` (submit form DELETE) |
| Konfirmasi hapus | `Hapus alamat ini?` (native `confirm`) |
| Empty kicker | `Buku alamat kosong` |
| Empty H2 (`id="address-book-empty-title"`) | `Belum ada alamat tersimpan.` |
| Empty copy | `Tambahkan alamat penerima agar pesanan bisa dikirim saat checkout.` |
| Empty CTA | `Tambah alamat pertama` → `route('addresses.create')` |
| Panel samping head | `Panduan alamat` / `Toko Baju` |
| Panel samping H2 (`id="address-book-guide-title"`) | `Sebelum checkout` |
| Statistik | `Alamat tersimpan` / `{{ $addresses->count() }}` |
| Catatan 1 | `Alamat default dipilih lebih dulu saat checkout.` |
| Catatan 2 | `Ubah isi alamat lewat tombol Edit.` |
| Catatan 3 | `Menghapus alamat default memindahkan default ke alamat terbaru.` |
| Panel samping CTA | `Kembali ke Checkout` → `route('checkout.index')` |
| Stempel panel samping (dekoratif) | `ALAMAT` / `TOKO BAJU` |
| Stempel state kosong (dekoratif) | `ALAMAT` / `TOKO BAJU` |

Edit alamat (`edit`):

| Elemen | Teks |
|---|---|
| `<title>` | `Edit Alamat — Toko Baju Online` (wajib memuat substring `Edit Alamat` untuk tes lama) |
| Breadcrumb | `Beranda` → `route('home')` / `Keranjang` → `route('cart.index')` / `Alamat pengiriman` → `route('addresses.index')` / `Edit alamat` (aktif `aria-current="page"`) |
| Kicker | `Label kirim` |
| H1 (`id="address-edit-heading"`) | `Edit alamat` |
| Subjudul | `Perbarui data penerima dan alamat tujuan, lalu simpan perubahan.` |
| Stepper | sama dengan daftar (`Keranjang` selesai, `Alamat` aktif, `Checkout` teks) |
| Sheet head | `Label kirim` / `Toko Baju` |
| `h2.visually-hidden` (`id="address-edit-title"`) | `Formulir edit alamat` |
| Seksi 1 | judul `Penerima`; catatan `Nama dan nomor yang bisa dihubungi kurir.` |
| Field seksi 1 | `Label alamat` (placeholder `Rumah / Kantor`), `Nama penerima` (`Nama lengkap penerima`), `Telepon` (`081234567890`, hint `Diawali 08, 10–15 digit.`) |
| Seksi 2 | judul `Lokasi`; catatan `Wilayah tujuan pengiriman.` |
| Field seksi 2 | `Provinsi` (`Jawa Tengah`), `Kota / Kabupaten` (`Semarang`), `Kecamatan (opsional)` (`Banyumanik`), `Kode pos` (`50263`, hint `5 digit angka.`) |
| Seksi 3 | judul `Alamat lengkap`; catatan `Tulis jalan, nomor rumah, dan patokan bila ada.` |
| Field seksi 3 | `Alamat lengkap` (placeholder `Nama jalan, nomor rumah, RT/RW, patokan`); checkbox `Jadikan alamat default` + hint `Alamat pertama otomatis menjadi default. Alamat default dipilih lebih dulu saat checkout.` |
| Tombol submit | `Simpan Perubahan` → saat submit `Menyimpan...` |
| Tautan batal | `Batal` → `route('addresses.index')` |
| Panel samping head | `Catatan kirim` / `Toko Baju` |
| Panel samping H2 (`id="address-edit-guide-title"`) | `Sebelum simpan` |
| Catatan 1 | `Centang Jadikan alamat default agar alamat ini dipilih lebih dulu saat checkout.` |
| Catatan 2 | `Menjadikan alamat ini default akan menurunkan default alamat lain.` |
| Catatan 3 | `Data lama tetap tersimpan sampai kamu menekan Simpan Perubahan.` |
| Stempel panel samping (dekoratif) | `SIMPAN` / `TOKO BAJU` |

**Spesifikasi CSS daftar (semua warna dari token `base.css` + rgba tinta/paper):**

| Selector | Aturan wajib |
|---|---|
| `.address-book` | `max-width: 1060px; margin: 0 auto;`; anak-anak grid `min-width: 0`. |
| `.address-book-crumbs` (+ `__sep`, `__current`, `a`) | Sama dengan `.address-crumbs` di `address-create.css` (flex wrap, gap 8px, margin-bottom `clamp(16px, 2.4vw, 24px)`, font 500 13px/1.4 `--font-ui`, warna `--color-ink-soft`; `a` border-bottom transparan, hover merah + ink; `a::after` area klik 44px; `__sep` opacity .55; `__current` ink weight 700). |
| `.address-book-intro` | `display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 16px 24px; margin-bottom: clamp(18px, 3vw, 28px);` |
| `.address-book-head` (+ `__kicker`, `__title`, `__copy`) | Sama dengan `.address-head` create; `.address-book-intro .address-book-head { margin-bottom: 0; }`. |
| `.address-book-cta` | `display: inline-flex; align-items: center; justify-content: center; width: 100%; min-height: 48px; padding: 12px 20px; border: 2px solid var(--color-ink); background: var(--color-label-dark); color: var(--color-label-text); font: 700 15px/1 var(--font-display); text-transform: uppercase; letter-spacing: 0.08em; text-align: center; box-shadow: 4px 4px 0 var(--color-ink); transition: transform var(--dur-fast) var(--ease-out), box-shadow var(--dur-fast) var(--ease-out), background-color var(--dur-fast) var(--ease-out);`. `@media (min-width: 640px)`: `width: auto; min-width: 200px;`. Hover (hover-capable): bg `--color-ink`, `translate(-1px, -1px)`, shadow `6px 6px 0 ink`. Active: `translate(1px, 1px)`, shadow `2px 2px 0 ink`. `.address-book-guide .address-book-cta { width: 100%; }`. |
| `.address-book-steps`, `.address-book-step` (+ `__num`, `--done`, `--current`) | Salin nilai `.address-steps`/`.address-step` create dengan prefix baru; pertahankan `::after` hit area 44px pada tautan step selesai dan `min-width: 0`. |
| `.address-book-layout` | Sama dengan `.address-layout` create: 1 kolom gap 20px; `@media (min-width: 1000px)`: `minmax(0, 1.45fr) minmax(260px, 0.72fr)`, gap 24px; anak `min-width: 0`. |
| `.address-book-panel` | `min-width: 0; border: 2px solid var(--color-ink); background: var(--color-paper-light); box-shadow: 4px 4px 0 var(--color-ink);` |
| `.address-book-panel__head` (+ `__title`, `__count`) | Flex space-between align-center gap 12px; padding `10px 16px`; bg `--color-label-dark`; warna `--color-label-text`. `__title`: 700 13px/1 display uppercase letter-spacing .14em. `__count`: `--color-accent-yellow`, 700 10px/1 slab uppercase letter-spacing .14em, `white-space: nowrap`. |
| `.address-book-list` | `margin: 0; padding: 0; list-style: none;` |
| `.address-book-card` | `position: relative; display: grid; gap: 12px; padding: clamp(16px, 2.4vw, 22px); border-bottom: 2px dashed rgba(27, 27, 27, 0.35); background: var(--color-paper-light);`; `:last-child { border-bottom: 0; }`; hover-capable: `background: rgba(237, 230, 210, 0.55);` (tanpa transform). |
| `.address-book-card--default` | `box-shadow: inset 4px 0 0 var(--color-accent-red);` (penanda tambahan selain badge teks). |
| `.address-book-card__top` | Flex wrap align-center justify-between gap `8px 12px`. |
| `.address-book-card__label` | `margin: 0; color: var(--color-ink); font: 800 clamp(22px, 2.8vw, 30px)/0.95 var(--font-display); text-transform: uppercase; letter-spacing: 0.01em; overflow-wrap: anywhere;` |
| `.address-book-card__badge` | `display: inline-flex; align-items: center; justify-content: center; min-height: 24px; padding: 4px 10px; border: 3px solid var(--color-accent-red); border-radius: var(--radius-pill); background: linear-gradient(180deg, var(--color-accent-yellow) 0%, var(--color-accent-orange) 100%); color: var(--color-ink); font: 700 11px/1 var(--font-display); text-transform: uppercase; letter-spacing: 0.08em; white-space: nowrap; box-shadow: inset 0 0 0 1px var(--color-label-dark);` |
| `.address-book-card__body` | `display: grid; gap: 10px;`; `@media (min-width: 720px)`: `grid-template-columns: minmax(0, 0.9fr) minmax(0, 1.1fr); gap: 12px 20px;`; anak `min-width: 0`. |
| `.address-book-card__field-label` | `margin: 0 0 4px; color: var(--color-ink-soft); font: 700 10px/1 var(--font-slab); text-transform: uppercase; letter-spacing: 0.16em;` |
| `.address-book-card__recipient` | `margin: 0; color: var(--color-ink); font: 600 15px/1.35 var(--font-ui); overflow-wrap: anywhere;` |
| `.address-book-card__phone` | `margin: 2px 0 0; color: var(--color-ink-soft); font: 500 14px/1.4 var(--font-ui); font-variant-numeric: tabular-nums; overflow-wrap: anywhere;` |
| `.address-book-card__address` (+ `__line`) | `margin: 0; font: 500 14px/1.45 var(--font-ui); font-style: normal; color: var(--color-ink); overflow-wrap: anywhere;`; `__line { display: block; }` |
| `.address-book-card__actions` | `display: flex; flex-wrap: wrap; align-items: center; gap: 10px 12px; padding-top: 12px; border-top: 2px dashed rgba(27, 27, 27, 0.35);` |
| `.address-book-card__form` | `display: inline-flex; margin: 0;` |
| `.address-book-card__edit`, `.address-book-card__delete` | `display: inline-flex; align-items: center; justify-content: center; min-width: 88px; min-height: 44px; padding: 10px 18px; border: 2px solid var(--color-ink); border-radius: 0; font: 700 14px/1 var(--font-display); text-transform: uppercase; letter-spacing: 0.08em; text-align: center; cursor: pointer; transition: transform var(--dur-fast) var(--ease-out), box-shadow var(--dur-fast) var(--ease-out), background-color var(--dur-fast) var(--ease-out), color var(--dur-fast) var(--ease-out);`. `__edit`: bg `--color-label-dark`, warna `--color-label-text`, `box-shadow: 3px 3px 0 var(--color-ink)`. `__delete`: bg transparan, warna `--color-ink`, `border-color: var(--color-accent-red)`. Hover-capable keduanya: bg `--color-ink`, warna `--color-label-text`, `border-color: var(--color-ink)`, `translate(-1px, -1px)`, `box-shadow: 4px 4px 0 var(--color-ink)`. Active: `translate(1px, 1px)`, `box-shadow: 1px 1px 0 var(--color-ink)`. |
| `.address-book-empty` | `display: grid; grid-template-columns: minmax(0, 1fr); overflow: hidden; border: 2px solid var(--color-ink); background: var(--color-paper-light); box-shadow: 8px 8px 0 var(--color-ink);`; `@media (min-width: 820px) { grid-template-columns: minmax(0, 0.8fr) minmax(0, 1.2fr); }` |
| `.address-book-empty__art` | `position: relative; display: grid; place-items: center; padding: clamp(24px, 4vw, 40px); overflow: hidden; border-bottom: 2px solid var(--color-ink); background: var(--gradient-card);`; ≥820px: `border-right: 2px solid ink; border-bottom: 0;`. |
| `.address-book-empty__stamp` | `display: grid; place-items: center; gap: 2px; width: 124px; min-height: 92px; padding: 8px; border: 3px double var(--color-label-text); color: var(--color-label-text); text-align: center; transform: rotate(-4deg);`; `__stamp-main`: `800 26px/0.9 var(--font-display)`, uppercase; `__stamp-sub`: `700 9px/1.2 var(--font-slab)`, uppercase, letter-spacing .16em. |
| `.address-book-empty__body` | Flex column align-start gap 12px; padding `clamp(24px, 4vw, 44px)`. `__kicker`: ink-soft, 700 10px/1 slab uppercase letter-spacing .18em. `__title`: ink, 800 `clamp(30px, 4.4vw, 48px)/0.95` display uppercase `overflow-wrap: anywhere`. `__copy`: max-width 44ch, 500 15px/1.45 body, ink-soft. |
| `.address-book-guide` (+ `__head`, `__kicker`, `__brand`, `__body`, `__title`, `__notes`, `__stamp`, `__stamp-main`, `__stamp-sub`) | Salin nilai `.address-guide` create (border 2px ink, bg paper-light, shadow 4px 4px 0 ink, sticky ≥1000 px top 20px, head bar, notes bullet orange, stamp 116px double red rotate -4deg, main 28px, sub 9px slab). Tambahan: `.address-book-guide .address-book-cta { width: 100%; }`. |
| `.address-book-stats` (+ `__row`, `dt`, `dd`) | `display: grid; gap: 6px; margin: 0;`; `__row`: flex space-between align-baseline gap 12px, `padding-bottom: 8px; border-bottom: 2px dashed rgba(27, 27, 27, 0.35);`; `dt`: 500 13px/1.3 `--font-ui`, ink-soft; `dd`: `margin: 0; color: var(--color-ink); font: 700 20px/1 var(--font-display);` |

**Pemetaan CSS edit (nilai disalin dari `public/css/address-create.css`, ganti selector):**

| Fungsi | Selector acuan di `address-create.css` | Selector baru di `address-book.css` |
|---|---|---|
| Sheet | `.address-sheet`, `__head`, `__kicker`, `__brand` | `.address-book-sheet`, `.address-book-sheet__head`, `__kicker`, `__brand` |
| Form | `.address-form__body`, `__section`, `__section-head`, `__section-title`, `__section-note`, `__actions`, `.address-form.is-submitting` | `.address-book-form__body`, `__section`, `__section-head`, `__section-title`, `__section-note`, `__actions`, `.address-book-form.is-submitting` |
| Grid & field | `.address-grid`, `.address-field`, `--wide`, `__label`, `__input`, `__hint`, `__error`, `.is-invalid`, `textarea.address-field__input`, `::placeholder`, `:focus` | `.address-book-grid`, `.address-book-field`, `--wide`, `__label`, `__input`, `__hint`, `__error`, `.is-invalid`, `textarea.address-book-field__input`, `::placeholder`, `:focus` |
| Checkbox | `.address-check`, `__input`, `__body`, `__label`, `__label::before`, `.is-invalid`, hover | `.address-book-check`, `__input`, `__body`, `__label`, `__label::before`, `.is-invalid`, hover |
| Tombol | `.address-submit`, `.address-cancel`, `:disabled`, hover/active | `.address-book-submit`, `.address-book-cancel`, `:disabled`, hover/active |
| Guide | `.address-guide` dst. | sudah dibuat di T2 dengan nama `.address-book-guide` dst. |

Nilai kunci yang wajib sama dengan acuan: input/textarea `min-height: 48px`, padding `10px 12px`, border 2px ink, radius 0, bg paper, font 500 16px/1.4 `--font-ui`, focus `box-shadow: 4px 4px 0 var(--color-accent-yellow)` tanpa `outline: none`; checkbox `22×22`, `accent-color: var(--color-accent-red)`, label `min-height: 44px` + `::before` area klik 44px; submit `min-height: 52px`, `min-width: 220px` ≥520 px, lebar 100% di mobile, bg label-dark, teks label-text, shadow 4px 4px 0 ink, hover/active lift, disabled opacity .75 `cursor: progress`; cancel `min-width: 44px; min-height: 44px`; guide sticky hanya ≥1000 px.

**Spesifikasi motion (CSS-only, total terasa ±0.7 detik, tanpa loop):**

| Elemen | Animasi | Durasi / delay |
|---|---|---|
| `.address-book-intro` / `.address-book-head` (edit) | naik 8 px + fade (`address-book-rise`) | 280 ms / 0 |
| `.address-book-steps` | naik 8 px + fade | 280 ms / 60 ms |
| `.address-book-step--current .address-book-step__num` | scale .8 → 1 (`address-book-pop`) | 220 ms / 140 ms |
| `.address-book-panel`, `.address-book-sheet` | naik 10 px + fade (`--address-book-rise: 10px`) | 320 ms / 100 ms |
| `.address-book-panel__head`, `.address-book-sheet__head` | `scaleX(0)` → 1, origin kiri (`address-book-bar-in`) | 300 ms / 140 ms |
| `.address-book-card` | naik 10 px + fade; `animation-delay: calc(140ms + var(--address-book-index, 0) * 55ms)` | 300 ms / cap index 5 |
| `.address-book-card--default .address-book-card__badge` | opacity 0, scale 1.25, rotate -8° → opacity 1, none (`address-book-land`) | 260 ms / 320 ms |
| `.address-book-guide` | naik 10 px + fade | 320 ms / 180 ms |
| `.address-book-guide__stamp` | opacity 0, scale 1.2, rotate -10° → rotate -4° (`address-book-stamp-in`) | 280 ms / 300 ms |
| `.address-book-empty` | naik 10 px + fade | 320 ms / 100 ms |
| `.address-book-empty__stamp` | `address-book-stamp-in` (berakhir rotate -4°) | 280 ms / 260 ms |
| Tombol/field | transisi warna/border/shadow/transform | 180 ms `--ease-out` |

Semua keyframe hanya `transform`/`opacity`; tanpa infinite/parallax/`backdrop-filter`. Di akhir `address-book.css` wajib ada `@media (prefers-reduced-motion: reduce)` yang mematikan semua `animation` di atas, membatasi transisi tombol ke warna/opasitas, dan membuat hover/active CTA/submit `transform: none`; stempel tetap statis miring -4°.

## 5. Kontrak

### 5.1 Database
Tidak ada perubahan skema, migration, seeder, atau factory. Kolom `addresses` tetap: `id`, `user_id`, `label`, `recipient_name`, `phone`, `province`, `city`, `district` (nullable), `postal_code`, `address_line`, `is_default` (boolean, default false), `created_at`, `updated_at`.

### 5.2 Endpoint (tidak berubah)

| Method | URI | Nama route | Handler | Hasil |
|---|---|---|---|---|
| GET | `/addresses` | `addresses.index` | `AddressController@index` | 200 HTML daftar alamat milik user (guest → redirect `/login`). |
| GET | `/addresses/create` | `addresses.create` | `AddressController@create` | 200 HTML tambah alamat (tidak diubah di plan ini). |
| GET | `/addresses/{address}/edit` | `addresses.edit` | `AddressController@edit` | 200 HTML edit alamat milik user; alamat user lain → 404; guest → redirect `/login`. |
| POST | `/addresses` | `addresses.store` | `AddressController@store` | 302 ke `/addresses` + flash `success` `Alamat berhasil ditambahkan.`; validasi gagal → redirect balik + error. |
| PUT/PATCH | `/addresses/{address}` | `addresses.update` | `AddressController@update` | 302 ke `/addresses` + flash `success` `Alamat berhasil diperbarui.`; validasi gagal → redirect balik ke edit + error + old input; alamat user lain → 404. |
| DELETE | `/addresses/{address}` | `addresses.destroy` | `AddressController@destroy` | 302 ke `/addresses` + flash `success` `Alamat berhasil dihapus.`; default dihapus → alamat `latest('id')` jadi default; alamat user lain → 404. |

Request `PUT /addresses/{address}` dari form edit (form-urlencoded):
- `_token` (CSRF, wajib), `_method=PUT` (hidden), `label` required string max 50, `recipient_name` required string max 255, `phone` required regex `/^08[0-9]{8,13}$/`, `province` required string max 100, `city` required string max 100, `district` nullable string max 100, `postal_code` required 5 digit, `address_line` required string, `is_default` opsional boolean (`value="1"`; tidak dikirim bila tidak dicentang).
- Validasi gagal: redirect balik ke `/addresses/{address}/edit` dengan `$errors` (ditampilkan `partials.errors` + error inline per field) dan input lama via `old()`.
- CSRF gagal: 419 framework. Tidak ada respons JSON/API baru.

### 5.3 Kontrak UI — Daftar (`GET /addresses`)
- Asset: `public/css/address-book.css` dimuat via `@push('styles')`; **tidak ada** `@push('scripts')` di halaman daftar.
- Root: `<div class="address-book" data-address-book>`; tanpa `@include('addresses._form')`; tanpa Tailwind (`rounded-lg bg-white`, `shadow-sm`, `text-gray-*`, `text-indigo-*`, `min-w-full`, `sm:*`).
- Breadcrumb: `<nav class="address-book-crumbs" aria-label="Jejak halaman">`; `Beranda` → `route('home')`; `Keranjang` → `route('cart.index')`; `Alamat pengiriman` current `aria-current="page"`.
- Header: `.address-book-intro` berisi `<header class="address-book-head">` (kicker, `h1.address-book-head__title#address-book-title`, copy) + `<a href="{{ route('addresses.create') }}" class="address-book-cta">Tambah alamat</a>`.
- Stepper: `<ol class="address-book-steps" aria-label="Langkah checkout">`; 3 `<li class="address-book-step ...">`; item 1 `address-book-step--done` berisi `<a href="{{ route('cart.index') }}">Keranjang</a>`; item 2 `address-book-step--current` dengan `aria-current="step"` teks `Alamat`; item 3 teks `Checkout`. Setiap item punya `<span class="address-book-step__num" aria-hidden="true">1|2|3</span>`.
- Kondisi `@if ($addresses->isEmpty())`: render `<section class="address-book-empty" data-address-empty aria-labelledby="address-book-empty-title">` berisi art stempel dekoratif `aria-hidden="true"` + body (kicker, `h2#address-book-empty-title` `Belum ada alamat tersimpan.`, copy, CTA `Tambah alamat pertama` → `route('addresses.create')`). Jangan render layout 2 kolom/aside saat kosong.
- Kondisi non-kosong: `.address-book-layout` berisi panel daftar (kiri) + `<aside class="address-book-guide" aria-labelledby="address-book-guide-title">` (kanan).
- Panel daftar: `<section class="address-book-panel" aria-labelledby="address-book-list-title">`; head `.address-book-panel__head` berisi `<h2 id="address-book-list-title" class="address-book-panel__title">Daftar alamat</h2>` + `<p class="address-book-panel__count">{{ $addresses->count() }} alamat</p>`; `<ul class="address-book-list">`.
- Kartu (`@foreach ($addresses as $address)`): `<li class="address-book-card {{ $address->is_default ? 'address-book-card--default' : '' }}" data-address-card style="--address-book-index: {{ min($loop->index, 5) }}">`; top: `<h2 class="address-book-card__label">{{ $address->label }}</h2>` + badge `<span class="address-book-card__badge">Default</span>` hanya jika `is_default`; body: label `Penerima` + `recipient_name` + `phone`, label `Alamat kirim` + `<address class="address-book-card__address">` berisi dua `span.address-book-card__line` (baris 1 `address_line`; baris 2 `{{ $address->district ? $address->district.', ' : '' }}{{ $address->city }}, {{ $address->province }} {{ $address->postal_code }}`); actions: tautan `Edit` (`class="address-book-card__edit"`, `href="{{ route('addresses.edit', $address) }}"`) dan form hapus persis:
  ```blade
  <form method="POST" action="{{ route('addresses.destroy', $address) }}"
        class="address-book-card__form"
        onsubmit="return confirm('Hapus alamat ini?');">
      @csrf
      @method('DELETE')
      <button type="submit" class="address-book-card__delete">Hapus</button>
  </form>
  ```
- Panel panduan: head `Panduan alamat` / `Toko Baju`; body: `h2#address-book-guide-title` `Sebelum checkout`; `<dl class="address-book-stats">` baris `Alamat tersimpan` / `{{ $addresses->count() }}`; `<ul class="address-book-guide__notes">` 3 catatan; stempel `<div class="address-book-guide__stamp" aria-hidden="true">` (`ALAMAT` / `TOKO BAJU`); `<a href="{{ route('checkout.index') }}" class="address-book-cta">Kembali ke Checkout</a>`.
- Tidak mengakses relasi model; hanya atribut `$address`.

### 5.4 Kontrak UI — Edit (`GET /addresses/{address}/edit`)
- Asset: `@push('styles')` `css/address-book.css`; `@push('scripts')` `js/address-edit.js` defer. **Tidak** memuat `css/address-create.css`/`js/address-create.js`; **tidak** ada string `data-address-page`; root `<div class="address-book" data-address-edit-page>`.
- Title `Edit Alamat — Toko Baju Online`; breadcrumb: `Beranda` → home, `Keranjang` → cart.index, `Alamat pengiriman` → `route('addresses.index')`, `Edit alamat` current.
- Header: kicker `Label kirim`; `h1.address-book-head__title#address-edit-heading` `Edit alamat`; copy; tanpa CTA tambah.
- Stepper sama dengan daftar.
- Sheet: `<section class="address-book-sheet" aria-labelledby="address-edit-title">`; head `Label kirim` / `Toko Baju`; `<h2 class="visually-hidden" id="address-edit-title">Formulir edit alamat</h2>`; form:
  ```blade
  <form method="POST" action="{{ route('addresses.update', $address) }}"
        class="address-book-form" id="address-edit-form" data-address-edit-form>
      @csrf
      @method('PUT')
      ...
  </form>
  ```
- Field memakai pola create (class prefix `address-book-`), nilai `old('field', $address->field)`; urutan name dalam form: `_token`, `_method`, `label`, `recipient_name`, `phone`, `province`, `city`, `district`, `postal_code`, `address_line`, `is_default`.
  - `label`: text, maxlength 50, required, autocomplete off, placeholder `Rumah / Kantor`.
  - `recipient_name`: text, maxlength 255, required, autocomplete `name`.
  - `phone`: tel, inputmode numeric, pattern `08[0-9]{8,13}`, minlength 10, maxlength 15, required, autocomplete `tel`, `aria-describedby="phone-hint @error('phone') phone-error @enderror"`, hint `p#phone-hint`.
  - `province`/`city`: text, maxlength 100, required, autocomplete `address-level1`/`address-level2`.
  - `district`: text, maxlength 100, autocomplete `address-level3`, tanpa required.
  - `postal_code`: text, inputmode numeric, pattern `[0-9]{5}`, minlength 5, maxlength 5, required, autocomplete `postal-code`, `aria-describedby="postal_code-hint @error('postal_code') postal_code-error @enderror"`, hint `p#postal_code-hint`.
  - `address_line`: textarea rows 4, required, autocomplete `street-address`, tanpa maxlength; isi `{{ old('address_line', $address->address_line) }}`.
  - `is_default`: checkbox `value="1"`, `aria-describedby="is_default-hint @error('is_default') is_default-error @enderror"`, kondisi checked `@if (old('is_default', $address->is_default)) checked @endif`, hint `p#is_default-hint`.
- Error per field: input `class="address-book-field__input @error('field') is-invalid @enderror"`; `@error('field') aria-invalid="true" aria-describedby="field-error" @enderror` (field ber-hint memakai gabungan hint + `field-error`); error `<p class="address-book-field__error" id="field-error" role="alert">{{ $message }}</p>`. Checkbox wrapper `.address-book-check` + `is-invalid`; input `aria-invalid="true"` saat error.
- Actions: `<button type="submit" class="address-book-submit" data-address-edit-submit><span data-address-edit-submit-label>Simpan Perubahan</span></button>` dan `<a href="{{ route('addresses.index') }}" class="address-book-cancel">Batal</a>`.
- Panel panduan: `<aside class="address-book-guide" aria-labelledby="address-edit-guide-title">`; head `Catatan kirim` / `Toko Baju`; `h2#address-edit-guide-title` `Sebelum simpan`; 3 catatan; stempel `SIMPAN` / `TOKO BAJU` `aria-hidden="true"`.
- Tanpa `@include('addresses._form')`, tanpa Tailwind, tanpa `$address` undefined (controller mengirim `address`).

### 5.5 Kontrak aset statis
- `public/css/address-book.css`: semua selector diawali class berprefix `address-book` (boleh berqualifier elemen seperti `textarea.address-book-field__input`); keyframe `address-book-*`; tanpa selector global (`body`, `a`, `input`, `button` polos); tanpa `@import`; tanpa hex warna baru; tanpa `overflow-x: hidden`; `@media (prefers-reduced-motion: reduce)` ada di akhir.
- `public/js/address-edit.js`: IIFE ES5 `(function () { "use strict"; ... })();`; tanpa `=>`, `const `, `let `, `fetch(`, `XMLHttpRequest`, `console.log`. Perilaku:
  1. Ambil `document.querySelector("[data-address-edit-form]")`; jika tidak ada, `return`.
  2. Ambil `[data-address-edit-submit]` dan `[data-address-edit-submit-label]`; simpan teks awal label (`Simpan Perubahan`) dan flag `submitting = false`.
  3. Jika ada `form.querySelector('[aria-invalid="true"]')`, panggil `.focus()` saat halaman tampil.
  4. Listener `submit` pada form: bila `submitting` true → `event.preventDefault(); return;`; selain itu set `submitting = true`, `form.classList.add("is-submitting")`, `submit.setAttribute("aria-busy", "true")`, `submitLabel.textContent = "Menyimpan..."`, lalu `window.setTimeout(function () { if (submit) { submit.disabled = true; } }, 0);`.
  5. Listener `pageshow` pada `window`: bila `event.persisted`, reset `submitting = false`, hapus `is-submitting`, `submit.disabled = false`, `submit.removeAttribute("aria-busy")`, kembalikan teks label ke teks awal.
- Tanpa JS: form edit tetap submit normal; validasi server tetap bekerja.

## 6. Daftar Task

> Urutan wajib: T1 → T2 → T3 → T4 → T5 → T6 → T7 → T8. Jangan mulai task berikut sebelum kriteria verifikasi task sebelumnya terpenuhi. Jika ada yang tidak cocok dengan kode aktual, **berhenti dan laporkan**; jangan berimprovisasi.

### T1 — Cek baseline & pastikan file aset belum ada
- **ID:** T1
- **Prasyarat:** tidak ada.
- **File disentuh:** tidak ada (hanya verifikasi).
- **Langkah:**
  1. Jalankan `php artisan test --filter=AddressTest` → harus 10 passed.
  2. Jalankan `php artisan test --filter=AddressCreatePageFrontendTest` → harus 5 passed.
  3. Pastikan `public/css/address-book.css`, `public/js/address-edit.js`, `tests/Feature/AddressPagesFrontendTest.php` **belum ada** (glob).
  4. Baca ulang `resources/views/addresses/index.blade.php`, `resources/views/addresses/edit.blade.php`, `resources/views/layouts/shop.blade.php` (hanya baca).
- **Edge case:** jika salah satu file target sudah ada (mis. dari sesi lain), **berhenti** dan tanyakan; jangan timpa.
- **Kriteria selesai:** baseline tes dan status file terkonfirmasi.
- **Verifikasi:** output tes + glob.
- **Risiko:** rendah.

### T2 — Tulis `public/css/address-book.css` [BARU]
- **ID:** T2
- **Prasyarat:** T1.
- **File disentuh:** `public/css/address-book.css` (baru).
- **Langkah:**
  1. Buat file dengan urutan: (a) komentar header singkat; (b) blok layout: `.address-book`, `.address-book-crumbs*`, `.address-book-intro`, `.address-book-head*`, `.address-book-cta`, `.address-book-steps`/`.address-book-step*`, `.address-book-layout`, `.address-book-panel*`, `.address-book-list`, `.address-book-card*`, `.address-book-empty*`, `.address-book-guide*`, `.address-book-stats*`; (c) blok edit: `.address-book-sheet*`, `.address-book-form*`, `.address-book-grid`, `.address-book-field*`, `.address-book-check*`, `.address-book-submit`, `.address-book-cancel`, state `is-invalid`/`is-submitting`/`:disabled`; (d) `@keyframes address-book-rise`, `address-book-land`, `address-book-bar-in`, `address-book-pop`, `address-book-stamp-in`; (e) aturan `animation` per elemen sesuai tabel motion; (f) `@media (prefers-reduced-motion: reduce)` paling akhir.
  2. Salin nilai dari `public/css/address-create.css` (sheet/form/field/checkbox/submit/guide/stamp) dan `public/css/cart.css` (stagger, hover, reduced-motion) lalu ganti selector sesuai tabel pemetaan §4.
  3. Semua warna hanya token `base.css` atau `rgba(27, 27, 27, α)`/`rgba(237, 230, 210, α)`; tidak ada hex literal baru.
  4. Pastikan tidak ada `overflow-x: hidden`, `outline: none` tanpa pengganti, `!important` (kecuali di blok reduced-motion bila perlu), atau selector global polos.
- **Edge case:** `min-width: 0` pada semua anak grid; `overflow-wrap: anywhere` pada label/judul/isi alamat; tombol tetap bisa wrap di 320 px; checkbox `::before` tidak menutupi input (pakai `pointer-events: none` atau area klik label).
- **Kriteria selesai:** file terbentuk; semua selector berprefix `address-book`; keyframe lengkap; reduced-motion di akhir; tidak ada hex baru.
- **Verifikasi:** cek dengan grep: `#[0-9A-Fa-f]{3,8}` tidak menghasilkan hex baru (kecuali di token? tidak ada), `prefers-reduced-motion` ada 1, `overflow-x` tidak ada, `@keyframes` 5.
- **Risiko:** rendah–sedang (nilai salinan bisa keliru; cocokkan dengan create/cart).

### T3 — Tulis `resources/views/addresses/index.blade.php` ulang
- **ID:** T3
- **Prasyarat:** T2 (CSS tersedia untuk dicek).
- **File disentuh:** `resources/views/addresses/index.blade.php` (rewrite penuh).
- **Langkah:**
  1. `@extends('layouts.shop')`.
  2. `@section('title', 'Alamat Pengiriman — Toko Baju Online')` — cek bagaimana `layouts.shop` merender title (apakah `@yield('title')` sudah dipakai); jika layout memakai `@yield('title')` dengan format `— Toko Baju Online`, ikuti pola `create.blade.php`/`edit` lama supaya tidak dobel. (Baca `layouts/shop.blade.php` baris title dulu.)
  3. `@push('styles') <link rel="stylesheet" href="{{ asset('css/address-book.css') }}"> @endpush`.
  4. Tulis markup sesuai §4 & §5.3: breadcrumb, intro + CTA `Tambah alamat`, stepper, `@if ($addresses->isEmpty())` state kosong `@else` layout 2 kolom (`panel daftar` + `aside panduan` berisi CTA `Kembali ke Checkout`) `@endif`.
  5. Kartu: label + badge `Default` hanya jika `$address->is_default`; blok `Penerima` (recipient_name, phone), blok `Alamat kirim` (dua baris: `address_line`, lalu `district (opsional) + city + province + postal_code`); aksi `Edit` (tautan) dan form hapus (`POST`, `@csrf`, `@method('DELETE')`, `onsubmit="return confirm('Hapus alamat ini?');"`, tombol `Hapus`).
  6. Style stagger: `style="--address-book-index: {{ min($loop->index, 5) }}"`.
  7. Hapus seluruh class Tailwind lama; jangan panggil relasi; jangan ubah teks flash.
- **Edge case:** `district` null → jangan menghasilkan koma di awal baris kedua; alamat tanpa default → tidak ada kartu `--default`; jumlah alamat 0 → hanya state kosong; 1 alamat → layout tetap 2 kolom (panel + panduan); `label` panjang → wrap via CSS.
- **Kriteria selesai:** halaman terender; semua elemen §5.3 ada; form hapus benar; tidak ada `bg-white`/`text-gray`/`text-indigo`/`min-w-full`.
- **Verifikasi:** `php artisan test --filter=AddressTest` tetap 10 passed (assertSee `Rumah Sendiri` dll.); jalankan tes baru nanti di T7; cek visual manual via `php artisan serve` bila memungkinkan.
- **Risiko:** sedang (salah struktur form/route bisa memutus hapus; jangan ubah `@method('DELETE')`).

### T4 — Tulis `resources/views/addresses/edit.blade.php` ulang
- **ID:** T4
- **Prasyarat:** T2, T3 (pola konsisten).
- **File disentuh:** `resources/views/addresses/edit.blade.php` (rewrite penuh).
- **Langkah:**
  1. `@extends('layouts.shop')`; `@section('title', 'Edit Alamat — Toko Baju Online')` (pastikan teks `Edit Alamat` muncul; tes lama `assertSee('Edit Alamat')`).
  2. `@push('styles')` `css/address-book.css`; `@push('scripts')` `<script src="{{ asset('js/address-edit.js') }}" defer></script>`.
  3. Root `<div class="address-book" data-address-edit-page>`; **jangan** menyertakan string `data-address-page`.
  4. Breadcrumb dengan tautan `Alamat pengiriman` → `route('addresses.index')`, current `Edit alamat`; header; stepper; layout 2 kolom (sheet + aside panduan).
  5. Tulis field manual sesuai §5.4 (label, recipient_name, phone, province, city, district, postal_code, address_line, is_default) dengan `old()` + error inline + `aria-invalid`/`aria-describedby` + hint; `_form` tidak di-include.
  6. Form: `method="POST"`, `action="{{ route('addresses.update', $address) }}"`, `@csrf`, `@method('PUT')`, class `address-book-form`, id `address-edit-form`, `data-address-edit-form`.
  7. Submit `<button type="submit" class="address-book-submit" data-address-edit-submit><span data-address-edit-submit-label>Simpan Perubahan</span></button>`; batal `<a href="{{ route('addresses.index') }}" class="address-book-cancel">Batal</a>`.
  8. Aside panduan: `Catatan kirim` / `Toko Baju`; H2 `Sebelum simpan`; 3 catatan; stempel `SIMPAN` / `TOKO BAJU` `aria-hidden="true"`; tanpa CTA checkout.
- **Edge case:** checkbox `is_default`: `@if (old('is_default', $address->is_default)) checked @endif` — saat validasi gagal dan checkbox tidak dicentang, `old('is_default')` null → unchecked (perilaku benar); field `district` null → `old('district', $address->district)` → string kosong; error validasi harus tetap menampilkan seluruh input lama.
- **Kriteria selesai:** halaman edit terender; teks `Edit Alamat` ada; tidak ada aset create; tidak ada `data-address-page`; semua field & atribut ada.
- **Verifikasi:** `php artisan test --filter=AddressCreatePageFrontendTest` → 5 passed (terutama tes aset edit); jalankan `php artisan test --filter=AddressTest` → 10 passed.
- **Risiko:** tinggi bila salah nama route/method/field — cocokkan dengan §5.4 dan `AddressRequest`.

### T5 — Tulis `public/js/address-edit.js` [BARU]
- **ID:** T5
- **Prasyarat:** T4 (atribut data sudah ada).
- **File disentuh:** `public/js/address-edit.js` (baru).
- **Langkah:**
  1. Tulis IIFE ES5 sesuai §5.5 (tanpa panah, const/let, fetch/XHR, console.log).
  2. Behavior: fokus field error saat load; submit state (`is-submitting`, `aria-busy`, teks `Menyimpan...`, disabled di `setTimeout 0`); double submit guard; `pageshow persisted` reset.
  3. Simpan teks awal label dari DOM (bukan hardcode saja) agar mudah diubah.
- **Edge case:** submit tanpa tombol label (elemen null) → guard dengan `if (submitLabel)`; `event.persisted` undefined → falsy; halaman tanpa form → langsung return; validasi HTML5 gagal (form tidak submit) → listener submit tidak terpanggil, label tetap normal.
- **Kriteria selesai:** file ada; lolos `node --check public/js/address-edit.js`; perilaku sesuai §5.5.
- **Verifikasi:** `node --check public/js/address-edit.js`; grep `=>`, `const `, `let `, `fetch`, `XMLHttpRequest` → kosong.
- **Risiko:** rendah.

### T6 — Tulis `tests/Feature/AddressPagesFrontendTest.php` [BARU]
- **ID:** T6
- **Prasyarat:** T2–T5.
- **File disentuh:** `tests/Feature/AddressPagesFrontendTest.php` (baru).
- **Langkah:**
  1. Ikuti konvensi `tests/Feature/AddressCreatePageFrontendTest.php`: namespace `Tests\Feature`, `RefreshDatabase`, factory `Address::factory()` / `User::factory()`, method snake_case `test_...`.
  2. Buat **6 tes** berikut (judul & isi sesuai §7):
     - `test_addresses_index_renders_retro_address_book_layout` — user + 2 alamat (satu default, satu tidak, salah satunya `district` null); `actingAs($user)->get(route('addresses.index'))->assertOk()`; `assertSee('Alamat pengiriman')`, `assertSee('Buku alamat')`, `assertSee('Daftar alamat')`, `assertSee('Panduan alamat')`, `assertSee('Kembali ke Checkout')`, `assertSee('css/address-book.css')`, `assertSee('--address-book-index: 0', false)`, `assertSee('--address-book-index: 1', false)`, `assertSee('address-book-card--default', false)`, `assertSee('Default')`, `assertSee('Tambah alamat')`; `assertDontSee('bg-white', false)`, `assertDontSee('text-indigo-', false)`, `assertDontSee('js/address-edit.js', false)`; pastikan link edit & form hapus: `assertSee(route('addresses.edit', $first), false)`, `assertSee('name="_method" value="DELETE"', false)`, `assertSee("onsubmit=\"return confirm('Hapus alamat ini?');\"", false)`.
     - `test_addresses_index_shows_empty_state_without_guide_panel` — user tanpa alamat; `assertSee('Belum ada alamat tersimpan.')`, `assertSee('Tambah alamat pertama')`, `assertSee(route('addresses.create'), false)`, `assertDontSee('address-book-guide', false)`, `assertDontSee('Kembali ke Checkout')`, `assertDontSee('address-book-card', false)`.
     - `test_addresses_index_formats_address_lines_and_skips_empty_district` — alamat `district => null`; `assertSee('Kota Uji, Provinsi Uji 50263')` (sesuaikan factory) — lebih tepat: buat alamat dengan atribut eksplisit `district => null`, `city => 'Semarang'`, `province => 'Jawa Tengah'`, `postal_code => '50263'`; `assertSee('Semarang, Jawa Tengah 50263')` dan `assertDontSee(', Semarang, Jawa Tengah 50263')`.
     - `test_edit_address_page_renders_prefilled_form_and_book_assets` — alamat milik user; `get(route('addresses.edit', $address))->assertOk()`; `assertSee('data-address-edit-page', false)`, `assertSee('Edit Alamat')` (teks title), `assertSee('Label kirim')`, `assertSee('Simpan Perubahan')`, `assertSee('Batal')`, `assertSee(route('addresses.update', $address), false)`, `assertSee('name="_method" value="PUT"', false)`, `assertSee('value="'.e($address->label).'"', false)` (atau `assertSee($address->label)`), `assertSee('js/address-edit.js', false)`, `assertSee('css/address-book.css', false)`, `assertDontSee('css/address-create.css', false)`, `assertDontSee('js/address-create.js', false)`, `assertDontSee('data-address-page', false)`, `assertDontSee('bg-white', false)`.
     - `test_edit_address_page_shows_validation_errors_and_old_input` — `from(route('addresses.edit', $address))->put(route('addresses.update', $address), ['label' => '', ...tidak valid...])`; assert redirect; ikuti halaman; `assertSee('The label field is required.')` (locale `en`), `assertSee('old value', false)` untuk field yang diisi, `aria-invalid="true"` ada, `address-book-field__error` ada; `assertSee('checked', false)` untuk checkbox `is_default` bila dikirim.
     - `test_addresses_index_requires_authentication_and_scopes_addresses` — guest `get(route('addresses.index'))` → redirect `/login`; guest edit → redirect `/login`; user lain `get(route('addresses.edit', $address))` → 404 (jangan bocorkan label). Pastikan `Address::factory()->create()` milik user pertama tidak tampil di index user kedua: `assertDontSee($otherLabel)`.
  3. Hindari `assertSee` untuk teks yang memang di-escape Blade; gunakan `assertSee(..., false)` hanya untuk raw markup.
- **Edge case:** factory `AddressFactory` mungkin punya `label`/`district` default; buat atribut eksplisit agar assert deterministik. Flash/partials membutuhkan session — `get()` dengan `actingAs` cukup. Jangan gunakan `withoutExceptionHandling` kecuali perlu (404 scoping butuh exception handling default).
- **Kriteria selesai:** 6 tes ditulis, semua lulus.
- **Verifikasi:** `php artisan test --filter=AddressPagesFrontendTest` → 6 passed.
- **Risiko:** sedang (assert markup bisa rapuh; ikuti persis copy/class §5).

### T7 — Verifikasi menyeluruh
- **ID:** T7
- **Prasyarat:** T6.
- **File disentuh:** tidak ada (hanya verifikasi; perbaiki hanya jika ada tes gagal dan perbaikan sesuai plan).
- **Langkah:**
  1. `php artisan test --filter=AddressPagesFrontendTest` → 6 passed.
  2. `php artisan test --filter=AddressTest` → 10 passed.
  3. `php artisan test --filter=AddressCreatePageFrontendTest` → 5 passed.
  4. `php artisan test` → **153 passed** (147 baseline + 6 baru).
  5. `node --check public/js/address-edit.js`.
  6. `git status --short` → hanya file plan ini + 3 file baru/diubah sesuai scope: `plans/PLAN-04-ADDRESSES-PAGE-RETRO.md`, `public/css/address-book.css`, `public/js/address-edit.js`, `tests/Feature/AddressPagesFrontendTest.php`, `resources/views/addresses/index.blade.php`, `resources/views/addresses/edit.blade.php` (plus working tree lama yang sudah ada sebelumnya dan tidak boleh disentuh).
- **Edge case:** jika ada tes lain gagal karena partial/flash, jangan ubah partial; cek regresi dari view.
- **Kriteria selesai:** semua perintah di atas lulus.
- **Verifikasi:** output terminal.
- **Risiko:** rendah.

### T8 — Review akhir & laporan
- **ID:** T8
- **Prasyarat:** T7.
- **File disentuh:** tidak ada.
- **Langkah:**
  1. Jalankan grep cepat: `data-address-page` hanya ada di tes create (bukan di file baru), `address-create` tidak muncul di `edit.blade.php`, semua selector CSS baru berprefix `address-book-`, tidak ada hex di `address-book.css`, tidak ada `=>`/`const`/`let` di JS baru.
  2. Cocokkan tiap copy §4 dengan file.
  3. Laporkan: file berubah/baru, hasil tes (153 passed), catatan visual manual bila ada, dan file di luar scope yang **tidak** disentuh.
- **Edge case:** bila ada kebutuhan menyimpang (mis. tombol "Jadikan default" diminta), jangan tambahkan; catat sebagai pertanyaan terbuka.
- **Kriteria selesai:** laporan akhir sesuai format permintaan pengguna.
- **Verifikasi:** checklist grep + output tes.
- **Risiko:** rendah.

## 7. Pengujian Akhir

**Tes otomatis baru — `tests/Feature/AddressPagesFrontendTest.php` (6 tes):**

| # | Nama tes | Skenario | Assert kunci |
|---|---|---|---|
| 1 | `test_addresses_index_renders_retro_address_book_layout` | User login punya 2 alamat (1 default, 1 tidak) | 200; `Buku alamat`, `Alamat pengiriman`, `Daftar alamat`, `Panduan alamat`, `Kembali ke Checkout`, `Tambah alamat`; `css/address-book.css`; `address-book-card--default`; `--address-book-index: 0`/`1`; badge `Default`; `route('addresses.edit', ...)`; `name="_method" value="DELETE"`; `onsubmit="return confirm('Hapus alamat ini?');"`; tidak ada `bg-white`, `text-indigo-`, `js/address-edit.js`. |
| 2 | `test_addresses_index_shows_empty_state_without_guide_panel` | User login tanpa alamat | 200; `Belum ada alamat tersimpan.`, `Tambah alamat pertama`, `route('addresses.create')`; tidak ada `address-book-guide`, `Kembali ke Checkout`, `address-book-card`. |
| 3 | `test_addresses_index_formats_address_lines_and_skips_empty_district` | Alamat `district => null`, city/province/postal eksplisit | `Semarang, Jawa Tengah 50263` tampil; `, Semarang, Jawa Tengah 50263` tidak tampil; `address_line` tampil. |
| 4 | `test_edit_address_page_renders_prefilled_form_and_book_assets` | Alamat milik user | 200; `data-address-edit-page`; `Edit Alamat`; `Label kirim`, `Simpan Perubahan`, `Batal`; `route('addresses.update', $address)`; `name="_method" value="PUT"`; nilai field lama tampil; `css/address-book.css`, `js/address-edit.js`; **tidak ada** `css/address-create.css`, `js/address-create.js`, `data-address-page`, `bg-white`. |
| 5 | `test_edit_address_page_shows_validation_errors_and_old_input` | PUT invalid (label kosong, phone salah, postal salah) dengan old input lain | Redirect balik + `The label field is required.`; old input tampil; `aria-invalid="true"`; `address-book-field__error`; tidak ada crash. |
| 6 | `test_addresses_index_requires_authentication_and_scopes_addresses` | Guest akses index/edit; user kedua akses edit alamat user pertama | Guest → redirect `/login`; user kedua edit → 404; index user kedua tidak memuat label alamat user pertama. |

**Perintah akhir (urutan):**
1. `php artisan test --filter=AddressPagesFrontendTest` → 6 passed.
2. `php artisan test --filter=AddressTest` → 10 passed (tidak boleh turun).
3. `php artisan test --filter=AddressCreatePageFrontendTest` → 5 passed (tidak boleh turun; validasi constraint edit).
4. `php artisan test` → **153 passed** (147 baseline + 6 baru).
5. `node --check public/js/address-edit.js` → tanpa error.
6. Grep manual: `address-create` tidak ada di `edit.blade.php`; `bg-white|text-gray-|text-indigo-|min-w-full|sm:flex` tidak ada di kedua view; hex `#[0-9A-Fa-f]{3,6}` tidak ada di `address-book.css`; `=>|const |let |fetch\(|XMLHttpRequest` tidak ada di `address-edit.js`; `data-address-page` hanya ada di tes/route create lama.
7. `git status --short` → hanya tambahan plan + file scope (JANGAN ada perubahan lain di luar working tree yang sudah ada).

**Kriteria selesai keseluruhan:** keempat perintah tes lulus, sintaks JS lolos, tidak ada file di luar scope berubah, dan review visual/responsif (jika server dijalankan) menunjukkan daftar alamat, state kosong, edit terisi, error validasi, dan fokus keyboard berfungsi di 320/768/1280 px.

## 8. Risiko dan Rollback

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Tes lama `test_edit_address_page_does_not_load_create_page_assets` gagal | Blokir merge | Halaman edit memakai aset `address-book.css`/`address-edit.js`, tanpa `_form` include, tanpa string `data-address-page`; jalankan tes create di T4 & T7. |
| `_form.blade.php` atau aset create ikut termodifikasi | Regresi halaman create | Tidak menyentuh file tersebut; verifikasi `git status` T7. |
| Form hapus salah method/route | Hapus tidak berfungsi | `method="POST"` + `@csrf` + `@method('DELETE')` + `route('addresses.destroy', $address)` + `onsubmit` persis §5.3; diuji di tes 1. |
| Field edit salah nama/format `old()` | Data tidak tersimpan / validasi gagal | Cocokkan tiap field dengan `AddressRequest` dan §5.4; tes 4 & 5. |
| CSS mengubah halaman lain | Regresi storefront | Semua selector berprefix `address-book`, file hanya dimuat via `@push('styles')` di 2 halaman; tanpa edit `base.css`/`storefront.css`. |
| Motion mengganggu aksesibilitas | Pengguna `prefers-reduced-motion` diserang animasi | Blok `prefers-reduced-motion` di akhir CSS mematikan semua animasi dan transform hover CTA/submit. |
| Teks/angka di view memicu lazy loading | Exception di non-production | View hanya membaca atribut `$address`; tidak ada akses relasi (`$address->user` dll.). |
| Layout title dobel/missing | Title salah; tes `Edit Alamat` gagal | Cek pola `@section('title', ...)` pada `layouts.shop` sebelum T3/T4; ikuti create/edit lama. |
| Perubahan tanpa sengaja pada working tree kotor | Mencemari pekerjaan lain | Hanya edit 6 file scope; review `git status`/`git diff -- <file scope>` sebelum selesai; jangan reset/stash file lain. |
| Konflik nama class `address-*` create | Style bocor | Prefix baru `address-book-` di semua selector; create tidak memuat `address-book.css`. |

**Rollback:** karena tidak ada perubahan backend/database, rollback cukup mengembalikan kedua view ke isi lama (dari git atau cadangan), hapus `public/css/address-book.css`, `public/js/address-edit.js`, `tests/Feature/AddressPagesFrontendTest.php`. Tidak ada migration yang perlu di-rollback. Jangan gunakan `git checkout -- .` atau `git reset --hard` karena working tree berisi perubahan lain yang belum di-commit.

## 9. Asumsi dan Pertanyaan Terbuka

**Asumsi (jika salah, berhenti & tanya):**
1. Route `home`, `cart.index`, `checkout.index`, `addresses.index/create/edit/update/destroy` sudah ada dan nama route tidak berubah (terverifikasi di `routes/web.php`).
2. Layout `layouts.shop` memakai `@yield('title')` atau `@section('title')` yang kompatibel dengan teks `Edit Alamat — Toko Baju Online`; jika pola berbeda, ikuti pola `create.blade.php`.
3. `partials.flash` + `partials.errors` sudah dirender layout (tidak perlu ditambahkan di view).
4. `AddressFactory` menyediakan semua field yang dibutuhkan; tes baru boleh override atribut eksplisit.
5. Tidak ada halaman lain yang memuat `addresses.index`/`edit` sebagai partial; aman rewrite penuh.
6. `asset()` helper dipakai untuk `css/address-book.css` dan `js/address-edit.js` (pola sama dengan layout/create).
7. Perilaku "tanpa default otomatis saat checkbox default dikosongkan" memang perilaku lama yang dipertahankan; tidak ada perubahan controller/request.
8. Tidak ada toolbar debug yang mengubah output (APP_DEBUG false saat tes; test environment default).
9. Target browser modern (Chrome/Edge/Firefox/Safari terkini) untuk CSS custom properties, grid, `:focus-visible`, `clamp()`; tidak ada dukungan IE.

**Pertanyaan terbuka (default diambil bila tidak ada jawaban):**
- Apakah perlu tautan "Batal" pada halaman daftar? → Tidak; navigasi lewat breadcrumb/stepper/CTA checkout.
- Apakah perlu dropdown provinsi/kota? → Tidak; tetap input teks seperti create.
- Apakah perlu aset create (`address-create.css/js`) dimuat di halaman edit agar seragam? → Tidak; tes lama melarangnya.



