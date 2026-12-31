# PLAN-03 — Redesign Halaman Tambah Alamat (Retro Merch Store)

> Dokumen eksekusi untuk junior programmer / model AI kecil.
> Kerjakan task berurutan. Jangan improvisasi di luar dokumen.
> Jangan mengubah kode saat membaca rencana ini; task di bawah adalah pekerjaan implementasi terpisah.

## 1. Tujuan dan Hasil Akhir

Halaman `GET /addresses/create` menjadi formulir **"Label kirim"** bergaya cetak retro: stepper checkout di atas, lembar formulir beralas krem dengan bingkai tinta di kiri, dan panel catatan pengiriman dengan stempel "KIRIM" di kanan. Tampilan rapi dari 320 px sampai 1440 px, fokus keyboard terlihat, motion masuk halus yang menghormati `prefers-reduced-motion`, dan render cepat tanpa library atau build tool baru. Kontrak backend alamat (route, method POST, nama field, validasi, redirect ke `/addresses`) tidak berubah, dan halaman Edit Alamat tidak tersentuh.

## 2. Cakupan dan Non-Cakupan

**Termasuk**
- Penulisan ulang markup dan layout `resources/views/addresses/create.blade.php` (class Tailwind lama diganti markup retro).
- CSS statis khusus halaman ini `public/css/address-create.css` [BARU].
- JS statis progressive enhancement `public/js/address-create.js` [BARU] untuk state submit, reset bfcache, dan fokus field error.
- Stepper checkout (Keranjang → Alamat → Checkout), panel catatan pengiriman, stempel dekoratif, state error inline, dan motion masuk terkurasi.
- Tes fitur baru `tests/Feature/AddressCreatePageFrontendTest.php` [BARU].

**TIDAK termasuk**
- Halaman `addresses/index`, `addresses/edit`, checkout, keranjang, katalog, beranda, detail produk, login, admin.
- Mengubah `resources/views/addresses/_form.blade.php` (dipakai halaman edit) — **wajib tidak disentuh**.
- Mengubah `app/Http/Controllers/AddressController.php`, `app/Http/Requests/AddressRequest.php`, `routes/web.php`, model, migration, seeder, factory.
- Mengubah `resources/views/layouts/shop.blade.php` — `@stack('styles')` dan `@stack('scripts')` **sudah ada** dari pekerjaan keranjang; jangan edit layout sama sekali.
- Mengubah `public/css/base.css`, `public/css/storefront.css`, `public/css/auth.css`, `public/css/cart.css`, `public/js/retro.js`, `public/js/auth.js`, `public/js/cart.js`, `public/js/product-detail.js`.
- Mengubah `resources/views/partials/flash.blade.php` atau `resources/views/partials/errors.blade.php`.
- Pemasangan package baru, Vite, Tailwind build, Alpine, gambar baru, atau perubahan `package.json`/`composer.json`.
- Mengubah redirect setelah simpan (tetap ke `addresses.index`) atau menambah ringkasan keranjang/ambil data cart di controller.
- Formatter nomor telepon otomatis, dropdown provinsi/kota, AJAX, endpoint baru, atau JSON.

## 3. Kondisi Kode Saat Ini

- `routes/web.php` baris 28–44: semua route alamat berada dalam middleware `auth`. `Route::resource('addresses', AddressController::class)->except(['show'])` baris 36 menghasilkan `addresses.index` (`GET /addresses`), `addresses.create` (`GET /addresses/create`), `addresses.store` (`POST /addresses`), `addresses.edit`, `addresses.update`, `addresses.destroy`.
- `app/Http/Controllers/AddressController.php`: `create()` hanya `return view('addresses.create');`. `store(AddressRequest $request)` memvalidasi, dalam `DB::transaction` memaksa alamat pertama jadi default (`if (! $user->addresses()->exists()) $isDefault = true`), meng-unset default lama bila perlu, membuat alamat, lalu **`return redirect()->route('addresses.index')->with('success', 'Alamat berhasil ditambahkan.');`**. Jangan ubah controller.
- `app/Http/Requests/AddressRequest.php` aturan validasi (sumber kebenaran):
  - `label`: `required`, `string`, `max:50`
  - `recipient_name`: `required`, `string`, `max:255`
  - `phone`: `required`, `string`, `regex:/^08[0-9]{8,13}$/` (awal `08`, total 10–15 digit)
  - `province`: `required`, `string`, `max:100`
  - `city`: `required`, `string`, `max:100`
  - `district`: `nullable`, `string`, `max:100`
  - `postal_code`: `required`, `digits:5`
  - `address_line`: `required`, `string` (tanpa max)
  - `is_default`: `nullable`, `boolean`
- `resources/views/addresses/create.blade.php`: saat ini `@extends('layouts.shop')`, `<title>` `Tambah Alamat — Toko Baju Online`, `<h1>Tambah Alamat</h1>`, form `POST route('addresses.store')` + `@csrf` + `@include('addresses._form')`, tombol `Simpan Alamat`, tautan `Batal` ke `route('addresses.index')`. **Semua class Tailwind (`grid`, `rounded-lg bg-white`, `text-gray-*`) tidak punya CSS karena `layouts.shop` tidak memuat Tailwind** — inilah penyebab halaman tidak terender.
- `resources/views/addresses/_form.blade.php`: partial bersama create + edit, memakai Tailwind dan `old('field', $address->field ?? '')`. Jangan diubah; halaman create harus punya markup field sendiri.
- `resources/views/addresses/edit.blade.php`: memakai partial `_form`; tidak boleh mendapat CSS/JS baru.
- `resources/views/layouts/shop.blade.php`: memuat Google Fonts (Barlow Condensed + Roboto Slab), `css/base.css`, `css/storefront.css`, lalu `@stack('styles')` di `<head>`; `<main class="shop-main">` sudah menyertakan `partials.flash` + `partials.errors`; di akhir body ada `js/retro.js` + `@stack('scripts')`. **Kedua stack sudah ada; tidak perlu mengubah layout.**
- `public/css/base.css`: token `--color-paper` `#EDE6D2`, `--color-paper-light` `#F6F0DF`, `--color-ink` `#1B1B1B`, `--color-ink-soft` `#4A463A`, `--color-label-dark` `#2B2A1E`, `--color-label-text` `#F4EFE0`, `--color-indigo-*`, `--color-accent-red` `#D3262B`, `--color-accent-orange` `#F29A1F`, `--color-accent-yellow` `#F7C531`; font `--font-display`/`--font-body` (Barlow Condensed), `--font-slab` (Roboto Slab), `--font-ui` (system UI); `--ease-out`, `--dur-fast` `180ms`, `--dur-mid` `320ms`; `.visually-hidden`, `.skip-link`, `.grain`, `.notice*`, fokus global `:focus-visible` outline oranye 3 px offset 3 px. Jangan ubah file ini.
- `public/css/storefront.css` baris 255: `.shop-main` = `max-width: var(--container)` (1180 px), `padding: 26px 16px 72px`. Halaman create tidak perlu membungkus ulang dengan `.shop-wrap`.
- `public/css/cart.css` + `public/js/cart.js` + `tests/Feature/CartPageFrontendTest.php`: pola terdekat untuk halaman retro berbingkai tinta, bar gelap, motion `transform`/`opacity`, `prefers-reduced-motion`, IIFE ES5, dan tes frontend. Ikuti pola ini; jangan edit file tersebut.
- `resources/views/partials/errors.blade.php` menampilkan ringkasan `Periksa kembali input Anda` + daftar error; `layouts.shop` sudah merendernya. Jangan duplikasi partial ini di create.
- `tests/Feature/AddressTest.php` (10 tes): mengunci redirect `addresses.store`/`addresses.update`/`addresses.destroy` ke `addresses.index`, validasi field wajib, default otomatis, dan kepemilikan. Jangan ubah tes ini.
- Working tree saat ini kotor dari pekerjaan detail produk, login, dan keranjang yang belum di-commit (`app/Services/CartService.php`, `public/css/storefront.css`, `resources/views/auth/login.blade.php`, `resources/views/cart/index.blade.php`, `resources/views/layouts/shop.blade.php`, `resources/views/products/show.blade.php`, plus file untracked). **Jangan** reset, hapus, atau mengubah file-file tersebut.
- PHP 7.4: dilarang `match`, `?->`, native enum, named arguments, `str_contains`. JS ES5 IIFE tanpa library.
- Locale aplikasi `en`: pesan validasi bawaan Laravel berbahasa Inggris. Jangan menerjemahkan/mengubah pesan di server; tampilkan `{{ $message }}` apa adanya.

## 4. Keputusan Teknis dan Alasan

| Keputusan | Alasan |
|---|---|
| Target hanya `GET /addresses/create` | Keputusan pengguna; brief yang menyebut "login page" sudah dikonfirmasi sebagai salah ketik. |
| Markup form ditulis langsung di `create.blade.php`; `_form.blade.php` tidak diubah | Keputusan pengguna: halaman edit tidak boleh berubah. Jangan refactor partial bersama. |
| CSS statis baru `public/css/address-create.css` via `@push('styles')` | `@stack('styles')` sudah ada di layout; hanya halaman create yang memuat CSS ini; tidak menyentuh CSS lain. |
| JS statis baru `public/js/address-create.js` ES5 via `@push('scripts')` | `@stack('scripts')` sudah ada; tanpa build/package; progressive enhancement (form tetap jalan tanpa JS). |
| Konsep visual "Label kirim" | Berakar pada subjek (formulir alamat pengiriman): kepala halaman formulir, stepper langkah checkout, lembar label kirim, panel catatan kirim + stempel pos. Konsisten dengan bahasa visual retro toko, bukan kartu SaaS generik. |
| Dua kolom di desktop, satu kolom di mobile | Form utama lebar di kiri; catatan + stempel ringkas di kanan (sticky ≥1000 px); stepper selalu di atas agar terlihat sebelum form. |
| Reuse `layouts.shop`, `partials.flash`, `partials.errors`, token `base.css` | Navbar, flash/error, palet, font, focus sudah konsisten; tidak ada aset/komponen baru yang duplikatif. |
| Tidak mengubah controller/request/routes | Semua kontrak backend sudah benar dan diuji; redirect tetap `addresses.index`; tidak ada data tambahan yang perlu dikirim ke view. |
| Tombol utama gelap solid (`--color-label-dark`) | Mengikuti design spec bagian 11: hindari gradient di area formulir demi keterbacaan; tombol utama gelap solid, aksen kuning/oranye/merah hanya untuk penanda. |
| Input data memakai `--font-ui` 16 px | Data alamat harus mudah dibaca dan 16 px mencegah zoom otomatis iOS; label/kicker tetap memakai slab/condensed untuk identitas retro. |
| HTML5 constraint + validasi server tetap sumber kebenaran | Atribut `required`/`pattern`/`maxlength`/`inputmode`/`autocomplete` membantu pengguna; server tetap memvalidasi `AddressRequest` dan dirender ulang lewat Blade. |
| Motion CSS-only + JS kecil untuk state submit | Ringan untuk render; tidak ada animasi loop/parallax/`backdrop-filter`; `prefers-reduced-motion` mematikan animasi/transform. |
| Prefix class `address-` | Mencegah tabrakan dengan CSS storefront/auth/cart/admin yang sudah ada. |

**Rencana desain ringkas (dari skill frontend-design):**
- **Palet (token `base.css`):** `--color-paper` `#EDE6D2` (latar halaman), `--color-paper-light` `#F6F0DF` (lembar & panel), `--color-ink` `#1B1B1B` (tinta/bingkai/teks), `--color-ink-soft` `#4A463A` (teks sekunder), `--color-label-dark` `#2B2A1E` (bar & tombol utama), `--color-label-text` `#F4EFE0` (teks di bar gelap), `--color-accent-yellow` `#F7C531` (kicker & langkah aktif), `--color-accent-red` `#D3262B` (stempel & error), `--color-accent-orange` `#F29A1F` (bullet catatan & focus global). Tidak ada hex baru selain rgba tinta untuk garis putus-putus.
- **Tipografi:** Barlow Condensed untuk judul, nama seksi, tombol, stepper; Roboto Slab untuk kicker/label kecil/stempel; system UI untuk isi input, hint, pesan error.
- **Layout & perataan:** rata kiri; konten dibungkus `.address-page` `max-width: 1060px; margin: 0 auto`. Kepala halaman → stepper → grid 2 kolom (lembar label 1.45fr, catatan 0.72fr) pada ≥1000 px; di bawahnya menumpuk satu kolom. Stepper 3 kolom penuh di atas form. Satu momen bold: stempel "KIRIM" merah yang "mendarat" saat halaman masuk; sisanya tenang.
- **Prinsip:** (1) terasa seperti label kirim cetak, bukan form SaaS; (2) sudut tajam, bingkai tinta 2 px, offset shadow solid; (3) keterbacaan input di atas estetika; (4) motion satu orkestrasi masuk + respons fokus/tombol; (5) semua target sentuh ≥44 px, fokus keyboard jelas, hargai `prefers-reduced-motion`.
- **Review terhadap brief:** desain tidak memakai default cream+terracotta/serif atau kartu rounded berbayang lembut; bingkai tinta, label bar gelap, stempel pos, dan stepper berangka adalah keputusan khusus untuk alur checkout pengiriman. Gradient tidak dipakai di area form.

**Wireframe (desktop ≥1000 px):**
```
┌─ Beranda / Keranjang / Alamat pengiriman ─────────────────────────────┐
│ FORMULIR PENGIRIMAN                                                    │
│ TAMBAH ALAMAT                                                          │
│ Lengkapi data penerima dan alamat tujuan agar pesanan bisa dikirim.    │
│                                                                        │
│ ┌ [1 Keranjang] ─── [2 ALAMAT] ─── [3 Checkout] ────────────────────┐  │
│ └───────────────────────────────────────────────────────────────────┘  │
│                                                                        │
│ ┌─ LABEL KIRIM ───────────────────┐   ┌─ CATATAN KIRIM ─────────────┐  │
│ │ Penerima                        │   │ Sebelum kirim               │  │
│ │ [ Label alamat ] [ Nama penerima]│   │ ▪ Tulis alamat selengkap…   │  │
│ │ [ Telepon                    ]  │   │ ▪ Alamat pertama otomatis…  │  │
│ │ Lokasi                          │   │ ▪ Alamat default dipilih…   │  │
│ │ [ Provinsi ] [ Kota / Kabupaten]│   │                             │  │
│ │ [ Kecamatan ] [ Kode pos ]      │   │   ┌───────────────┐         │  │
│ │ Alamat lengkap                  │   │   │    KIRIM      │         │  │
│ │ [ textarea                    ] │   │   │   TOKO BAJU   │         │  │
│ │ [x] Jadikan alamat default      │   │   └───────────────┘         │  │
│ │ [ SIMPAN ALAMAT ]  Batal        │   │     (stempel merah)         │  │
│ └─────────────────────────────────┘   └─────────────────────────────┘  │
└────────────────────────────────────────────────────────────────────────┘
```
Mobile (<1000 px): semua menumpuk satu kolom; stepper tetap 3 kolom (angka di atas label pada <480 px); panel catatan pindah ke bawah form; stempel tetap tampil lebih kecil.

**Copy final (jangan diganti tanpa alasan):**

| Elemen | Teks |
|---|---|
| `<title>` | `Tambah Alamat — Toko Baju Online` |
| Breadcrumb | `Beranda` / `Keranjang` / `Alamat pengiriman` (halaman aktif `aria-current="page"`) |
| Kicker halaman | `Formulir pengiriman` |
| H1 | `Tambah alamat` |
| Subjudul | `Lengkapi data penerima dan alamat tujuan agar pesanan bisa dikirim.` |
| `aria-label` stepper | `Langkah checkout` |
| Langkah 1 (tautan) | `Keranjang` → `route('cart.index')` |
| Langkah 2 (aktif) | `Alamat` dengan `aria-current="step"` |
| Langkah 3 | `Checkout` (teks, bukan tautan) |
| Bar lembar kiri | `Label kirim` / `Toko Baju` |
| Judul seksi 1 | `Penerima` |
| Catatan seksi 1 | `Nama dan nomor yang bisa dihubungi kurir.` |
| Label field | `Label alamat`, `Nama penerima`, `Telepon`, `Provinsi`, `Kota / Kabupaten`, `Kecamatan (opsional)`, `Kode pos`, `Alamat lengkap` |
| Placeholder | `Rumah / Kantor`, `Nama lengkap penerima`, `081234567890`, `Jawa Tengah`, `Semarang`, `Banyumanik`, `50263`, `Nama jalan, nomor rumah, RT/RW, patokan` |
| Hint telepon | `Diawali 08, 10–15 digit.` |
| Hint kode pos | `5 digit angka.` |
| Judul seksi 2 | `Lokasi` |
| Catatan seksi 2 | `Wilayah tujuan pengiriman.` |
| Judul seksi 3 | `Alamat lengkap` |
| Catatan seksi 3 | `Tulis jalan, nomor rumah, dan patokan bila ada.` |
| Checkbox | `Jadikan alamat default` |
| Hint default | `Alamat pertama otomatis menjadi default. Alamat default dipilih lebih dulu saat checkout.` |
| Tombol submit | `Simpan Alamat` → saat submit `Menyimpan...` |
| Tautan batal | `Batal` → `route('addresses.index')` |
| Bar panel kanan | `Catatan kirim` / `Toko Baju` |
| Judul panel kanan | `Sebelum kirim` |
| Catatan 1 | `Tulis alamat selengkap mungkin: jalan, nomor rumah, RT/RW, dan patokan.` |
| Catatan 2 | `Alamat pertama otomatis menjadi default.` |
| Catatan 3 | `Alamat default dipilih lebih dulu saat checkout.` |
| Stempel (dekoratif) | `KIRIM` / `TOKO BAJU` |

**Spesifikasi layout (nilai wajib):**

| Area / selector | Aturan |
|---|---|
| `.address-page` | `max-width: 1060px; margin: 0 auto;` (berada di dalam `.shop-main`; jangan ubah `.shop-main`). |
| `.address-crumbs` | Flex wrap, `align-items: center`, gap 8px; `margin-bottom: clamp(16px, 2.4vw, 24px)`; `font: 500 13px/1.4 var(--font-ui)`; warna `--color-ink-soft`. `a` border-bottom transparan; hover border-bottom `--color-accent-red` + warna `--color-ink`. `__sep` opacity .55. `__current` warna `--color-ink`, weight 700. |
| `.address-head` | `max-width: 760px; margin-bottom: clamp(18px, 3vw, 28px);`. `__kicker` `700 10px/1 var(--font-slab)`, uppercase, tracking `.18em`, `--color-ink-soft`, margin-bottom 8px. `__title` `800 clamp(38px, 6vw, 68px)/0.9 var(--font-display)`, uppercase, tracking `.005em`, `overflow-wrap: anywhere`. `__copy` `500 16px/1.45 var(--font-body)`, `--color-ink-soft`, max-width `56ch`, margin-top 12px. |
| `.address-steps` | `ol`; `display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); margin: 0 0 clamp(20px, 3vw, 28px); padding: 0; list-style: none; border: 2px solid var(--color-ink); background: var(--color-paper-light); box-shadow: 4px 4px 0 var(--color-ink);`. |
| `.address-step` | `min-width: 0; display: flex; flex-direction: column; align-items: flex-start; gap: 6px; padding: 8px; border-right: 2px solid var(--color-ink); color: var(--color-ink-soft); font: 700 12px/1.1 var(--font-display); text-transform: uppercase; letter-spacing: .06em;`. `:last-child` border-right 0. `@media (min-width: 480px)`: `flex-direction: row; align-items: center; gap: 8px; padding: 10px 12px; font-size: 13px; letter-spacing: .08em;`. `__num` `display: inline-grid; place-items: center; width: 24px; height: 24px; flex: none; border: 2px solid currentColor; background: var(--color-paper); font: 700 11px/1 var(--font-slab);`. `--done`: warna `--color-ink`; `__num` bg `--color-label-dark`, border `--color-label-dark`, warna `--color-label-text`; tautan underline offset 3px, hover `--color-accent-red`. `--current`: bg `--color-label-dark`, warna `--color-label-text`; `__num` bg `--color-accent-yellow`, border `--color-accent-yellow`, warna `--color-ink`. |
| `.address-layout` | `display: grid; grid-template-columns: minmax(0, 1fr); gap: 20px; align-items: start;`. Semua anak `min-width: 0`. `@media (min-width: 1000px)`: `grid-template-columns: minmax(0, 1.45fr) minmax(260px, 0.72fr); gap: 24px;`. |
| `.address-sheet` | `min-width: 0; border: 2px solid var(--color-ink); background: var(--color-paper-light); box-shadow: 6px 6px 0 var(--color-ink);`. |
| `.address-sheet__head`, `.address-guide__head` | Flex, `justify-content: space-between`, `align-items: center`, gap 12px; padding `10px 16px`; bg `--color-label-dark`; warna `--color-label-text`. `__kicker`: `700 10px/1 var(--font-slab)`, uppercase, tracking `.18em`, warna `--color-accent-yellow`. `__brand`: `700 11px/1 var(--font-display)`, uppercase, tracking `.16em`. |
| `.address-form__body` | `padding: clamp(18px, 3vw, 32px); display: grid; gap: clamp(20px, 3vw, 28px);`. |
| `.address-form__section` | `margin: 0; padding: 0; border: 0; display: grid; gap: 12px; min-width: 0;`. `__section-head` grid gap 4px, border-bottom `2px dashed rgba(27, 27, 27, 0.35)`, padding-bottom 8px. `__section-title` `800 clamp(20px, 2.4vw, 26px)/1 var(--font-display)`, uppercase, tracking `.02em`, warna `--color-ink`. `__section-note` `500 13px/1.45 var(--font-ui)`, `--color-ink-soft`. |
| `.address-grid` | `display: grid; grid-template-columns: minmax(0, 1fr); gap: 14px 16px;`. `@media (min-width: 640px)`: `grid-template-columns: repeat(2, minmax(0, 1fr));`. `.address-field--wide`: `grid-column: 1 / -1;`. |
| `.address-field` | `min-width: 0; display: flex; flex-direction: column; gap: 6px;`. `__label` `700 10.5px/1.2 var(--font-slab)`, uppercase, tracking `.16em`, `--color-ink-soft`. `__input` (berlaku untuk `input` dan `textarea`): `width: 100%; min-height: 48px; padding: 10px 12px; border: 2px solid var(--color-ink); border-radius: 0; background: var(--color-paper); color: var(--color-ink); font: 500 16px/1.4 var(--font-ui); transition: border-color var(--dur-fast) var(--ease-out), box-shadow var(--dur-fast) var(--ease-out), background-color var(--dur-fast) var(--ease-out);`. `textarea.address-field__input`: `min-height: 112px; resize: vertical; line-height: 1.45;`. `::placeholder`: `color: var(--color-ink-soft); opacity: .65;`. Focus: `border-color: var(--color-ink); box-shadow: 4px 4px 0 var(--color-accent-yellow);` (jangan `outline: none`; outline global tetap). `.is-invalid`: `border-color: var(--color-accent-red);` diletakkan setelah aturan focus agar border merah tidak tertimpa. `__hint`: `400 12.5px/1.4 var(--font-ui)`, `--color-ink-soft`. `__error`: `600 13px/1.4 var(--font-ui)`, `--color-accent-red`. |
| `.address-check` | `display: flex; align-items: flex-start; gap: 12px; min-height: 44px; padding: 12px 14px; border: 2px solid var(--color-ink); background: var(--color-paper);`. `__input`: `width: 22px; height: 22px; margin: 2px 0 0; flex: none; accent-color: var(--color-accent-red); cursor: pointer;`. `__label`: `display: block; font: 700 15px/1.2 var(--font-display); text-transform: uppercase; letter-spacing: .04em; color: var(--color-ink); cursor: pointer;`. Hover (hover-capable): background `rgba(237, 230, 210, 0.55)`. Hint memakai `.address-field__hint`. Bila error `is_default`, `.address-check.is-invalid` border `--color-accent-red`. |
| `.address-form__actions` | `display: flex; flex-wrap: wrap; align-items: center; gap: 12px 16px; padding-top: clamp(16px, 2vw, 20px); border-top: 2px dashed rgba(27, 27, 27, 0.35);`. |
| `.address-submit` | `display: inline-flex; align-items: center; justify-content: center; width: 100%; min-height: 52px; padding: 14px 22px; border: 2px solid var(--color-ink); border-radius: 0; background: var(--color-label-dark); color: var(--color-label-text); font: 700 16px/1 var(--font-display); text-transform: uppercase; letter-spacing: .1em; text-align: center; box-shadow: 4px 4px 0 var(--color-ink); transition: transform var(--dur-fast) var(--ease-out), box-shadow var(--dur-fast) var(--ease-out), background-color var(--dur-fast) var(--ease-out);`. `@media (min-width: 520px)`: `width: auto; min-width: 220px;`. Hover (hover-capable): bg `--color-ink`, `transform: translate(-1px, -1px)`, shadow `6px 6px 0 var(--color-ink)`. Active: `translate(1px, 1px)`, shadow `2px 2px 0 var(--color-ink)`. `:disabled`/`.address-form.is-submitting`: `opacity: .75; cursor: progress; transform: none; box-shadow: 4px 4px 0 var(--color-ink);`. |
| `.address-cancel` | `display: inline-flex; align-items: center; min-height: 44px; padding: 0 4px; font: 600 14px/1.4 var(--font-ui); color: var(--color-ink-soft); text-decoration: underline; text-underline-offset: 3px;`. Hover: warna `--color-ink`. |
| `.address-guide` | `min-width: 0; border: 2px solid var(--color-ink); background: var(--color-paper-light); box-shadow: 4px 4px 0 var(--color-ink);`. `@media (min-width: 1000px)`: `position: sticky; top: 20px;`. `__body`: `padding: clamp(18px, 3vw, 24px); display: grid; gap: 14px;`. `__title`: `800 clamp(22px, 2.6vw, 30px)/1 var(--font-display); text-transform: uppercase; overflow-wrap: anywhere;`. `__notes`: `display: grid; gap: 8px; font: 500 13px/1.45 var(--font-ui); color: var(--color-ink-soft);`. Tiap `li`: `position: relative; padding-left: 18px;`. `li::before`: `content: ""; position: absolute; left: 0; top: .55em; width: 8px; height: 8px; background: var(--color-accent-orange);`. |
| `.address-guide__stamp` | `justify-self: center; display: grid; place-items: center; gap: 2px; width: 116px; min-height: 84px; padding: 8px; border: 3px double var(--color-accent-red); color: var(--color-accent-red); text-align: center; transform: rotate(-4deg);`. `__stamp-main`: `800 28px/0.9 var(--font-display); text-transform: uppercase;`. `__stamp-sub`: `700 9px/1.2 var(--font-slab); text-transform: uppercase; letter-spacing: .16em;`. |
| Fokus & sentuh | Ikut `:focus-visible` global `base.css` (outline oranye 3 px, offset 3 px); jangan hapus outline. Semua input/tombol/tautan target sentuh minimal 44×44 px. Jangan memakai `overflow-x: hidden` untuk menutupi bug. |

**Motion (wajib, total ±0.6 detik, tanpa loop):**

| Elemen | Animasi | Durasi/delay |
|---|---|---|
| `.address-head` | naik 8 px + fade (`address-rise`) | 280 ms / 0 |
| `.address-steps` | naik 8 px + fade (`address-rise`) | 280 ms / 60 ms |
| `.address-step--current .address-step__num` | scale .8 → 1 (`address-pop`) | 220 ms / 140 ms |
| `.address-sheet` | naik 10 px + fade (`address-rise`) | 320 ms / 100 ms |
| `.address-sheet__head` | `scaleX(0)` → 1, origin kiri (`address-bar-in`) | 300 ms / 140 ms |
| `.address-guide` | naik 10 px + fade (`address-rise`) | 320 ms / 180 ms |
| `.address-guide__stamp` | opacity 0 → 1, scale 1.2 → 1, rotate -10° → -4° (`address-stamp-in`) | 280 ms / 300 ms |
| Tombol & field | transisi warna/border/box-shadow/transform | 180 ms |

Semua keyframe memakai `var(--ease-out)` dan hanya `transform`/`opacity`. Tidak boleh ada animasi infinite, parallax, `backdrop-filter`, atau animasi `height`/`top`/`filter` berulang. Di akhir `address-create.css` tambahkan `@media (prefers-reduced-motion: reduce)` yang mematikan semua `animation: none` dan transisi transform; tombol hover/active `transform: none`; sisakan perubahan warna/opasitas/border. Stempel boleh tetap statis miring -4° (tanpa animasi).

## 5. Kontrak

### 5.1 Database
Tidak ada perubahan skema, migration, seeder, atau factory.

### 5.2 Endpoint (tidak berubah)
| Method | URI | Nama route | Handler | Hasil |
|---|---|---|---|---|
| GET | `/addresses/create` | `addresses.create` | `AddressController@create` | 200 HTML halaman Tambah Alamat (guest → redirect `/login`) |
| POST | `/addresses` | `addresses.store` | `AddressController@store` | 302 ke `/addresses` + flash `success` `Alamat berhasil ditambahkan.`; validasi gagal → redirect balik dengan error bag; guest → redirect `/login` |

Request `POST /addresses` (form-urlencoded, dari halaman create):
- `_token` (CSRF, wajib)
- `label`: string, required, max 50
- `recipient_name`: string, required, max 255
- `phone`: string, required, regex `/^08[0-9]{8,13}$/`
- `province`: string, required, max 100
- `city`: string, required, max 100
- `district`: string, nullable, max 100
- `postal_code`: string, required, 5 digit
- `address_line`: string, required
- `is_default`: opsional, boolean (`value="1"` dari checkbox; tidak dikirim bila tidak dicentang)

Error:
- Validasi gagal: redirect balik ke `/addresses/create` dengan `$errors` (ditampilkan oleh `partials.errors` + error inline per field); input lama diisi ulang via `old()`.
- Alamat pertama: server tetap memaksa `is_default = true` walau checkbox tidak dicentang (perilaku `AddressController@store`, tidak diubah).
- CSRF gagal: 419 framework.
- Tidak ada respons JSON/API baru.

### 5.3 Kontrak UI
- Aset: `public/css/address-create.css` dimuat via `@push('styles')` (layout sudah punya `@stack('styles')`); `public/js/address-create.js` via `@push('scripts')` (layout sudah punya `@stack('scripts')`). Halaman lain, terutama `addresses.edit`, tidak memuat keduanya.
- Root halaman: `data-address-page`; form: `method="POST"`, `action="{{ route('addresses.store') }}"`, `@csrf`, `id="address-form"`, `data-address-form`.
- Field wajib (id = name; gunakan `old('name')`; tambahkan `class="address-field__input @error('name') is-invalid @enderror"` dan atribut error):
  - `label`: `type="text"`, `maxlength="50"`, `required`, `autocomplete="off"`, `placeholder="Rumah / Kantor"`.
  - `recipient_name`: `type="text"`, `maxlength="255"`, `required`, `autocomplete="name"`, `placeholder="Nama lengkap penerima"`.
  - `phone`: `type="tel"`, `inputmode="numeric"`, `pattern="08[0-9]{8,13}"`, `minlength="10"`, `maxlength="15"`, `required`, `autocomplete="tel"`, `placeholder="081234567890"`, `aria-describedby="phone-hint @error('phone') phone-error @enderror"`; ada `<p class="address-field__hint" id="phone-hint">Diawali 08, 10–15 digit.</p>`.
  - `province`: `type="text"`, `maxlength="100"`, `required`, `autocomplete="address-level1"`, `placeholder="Jawa Tengah"`.
  - `city`: `type="text"`, `maxlength="100"`, `required`, `autocomplete="address-level2"`, `placeholder="Semarang"`.
  - `district`: `type="text"`, `maxlength="100"`, `autocomplete="address-level3"`, `placeholder="Banyumanik"` (tanpa `required`).
  - `postal_code`: `type="text"`, `inputmode="numeric"`, `pattern="[0-9]{5}"`, `minlength="5"`, `maxlength="5"`, `required`, `autocomplete="postal-code"`, `placeholder="50263"`, `aria-describedby="postal_code-hint @error('postal_code') postal_code-error @enderror"`; ada `<p class="address-field__hint" id="postal_code-hint">5 digit angka.</p>`.
  - `address_line`: `<textarea rows="4" required autocomplete="street-address" placeholder="Nama jalan, nomor rumah, RT/RW, patokan">{{ old('address_line') }}</textarea>` (tanpa `maxlength`).
  - `is_default`: `<input type="checkbox" id="is_default" name="is_default" value="1" @if (old('is_default')) checked @endif>` + `<label for="is_default">Jadikan alamat default</label>` + hint default persis Copy final.
- Penanganan error per field: wrapper field menambahkan `@error('field') aria-invalid="true" aria-describedby="field-error" @enderror` (untuk field ber-hint, sertakan id hint di `aria-describedby`); error dirender `<p class="address-field__error" id="field-error" role="alert">{{ $message }}</p>` di dalam field. Jangan memakai `$address` di view create (tidak dikirim controller); cukup `old()`.
- Tombol submit: `<button type="submit" class="address-submit" data-address-submit><span data-address-submit-label>Simpan Alamat</span></button>`. Tautan batal: `<a href="{{ route('addresses.index') }}" class="address-cancel">Batal</a>`.
- Stepper: `<ol class="address-steps" aria-label="Langkah checkout">` berisi 3 `<li class="address-step ...">`; item 1 `address-step--done` berisi tautan `route('cart.index')` teks `Keranjang`; item 2 `address-step--current` dengan `aria-current="step"` teks `Alamat`; item 3 teks `Checkout`. Setiap item punya `<span class="address-step__num" aria-hidden="true">1|2|3</span>` dan label.
- Breadcrumb: `<nav class="address-crumbs" aria-label="Jejak halaman">`; `Beranda` → `route('home')`; `Keranjang` → `route('cart.index')`; `Alamat pengiriman` dengan `aria-current="page"`.
- Panel kanan: `<aside class="address-guide" aria-labelledby="address-guide-title">` dengan head (`Catatan kirim` / `Toko Baju`), `h2 id="address-guide-title"` teks `Sebelum kirim`, `ul.address-guide__notes` berisi 3 catatan, dan stempel `<div class="address-guide__stamp" aria-hidden="true">` berisi `KIRIM` dan `TOKO BAJU`.
- JS behavior: fokus otomatis ke `[aria-invalid="true"]` pertama saat halaman tampil (bila ada); saat submit pertama, set flag `submitting`, tambah class `is-submitting` pada form, set `aria-busy="true"` pada tombol, ganti label jadi `Menyimpan...`, dan nonaktifkan tombol setelah tick (`setTimeout(..., 0)`); submit kedua dicegah dengan `event.preventDefault()`; pada `pageshow` dengan `event.persisted`, reset state (hapus `is-submitting`, `disabled`, `aria-busy`, kembalikan label `Simpan Alamat`). Tanpa JS, form tetap submit normal (validasi server tetap bekerja).
- Tidak memakai `@vite`, Tailwind utility lama (`rounded-lg bg-white`, `grid-cols-*`, `text-gray-*`, `sm:col-span-2`, dll.), komponen Breeze, atau `@include('addresses._form')` di halaman create.

## 6. Daftar Task

### T1 — Preflight (prasyarat: tidak ada)
**File:** tidak ada perubahan.

**Langkah**
1. Jalankan `git status --short`; catat file yang sudah kotor sebelumnya (detail produk, login, keranjang) dan jangan menyentuhnya.
2. Jalankan `php artisan test`; catat baseline. Harapkan **142 passed** sesuai `CHECKPOINT.md`; bila berbeda, catat angka aktual dan hentikan bila ada tes merah.
3. Baca ulang: `resources/views/addresses/create.blade.php`, `resources/views/addresses/_form.blade.php`, `resources/views/layouts/shop.blade.php`, `app/Http/Controllers/AddressController.php`, `app/Http/Requests/AddressRequest.php`, `tests/Feature/AddressTest.php`, `public/css/base.css`, `public/css/cart.css` (bagian head/crumb/panel/tombol/motion), `public/js/cart.js`.
4. Pastikan `@stack('styles')` dan `@stack('scripts')` sudah ada di `layouts/shop.blade.php`; rencanakan **tidak menyentuh** layout.

**Edge case:** bila baseline bukan 142, gunakan angka aktual sebagai acuan; jangan mengubah tes lama untuk menyesuaikan.
**Kriteria selesai:** baseline tercatat; tidak ada file berubah.
**Verifikasi:** `php artisan test` → `Tests: 142 passed` (atau baseline aktual yang dicatat). **Risiko:** rendah.

### T2 — CSS kerangka halaman, stepper, lembar form, field, tombol (prasyarat: T1)
**File:** `public/css/address-create.css` [BARU].

**Langkah**
1. Buat file dengan komentar pembuka `/* Halaman tambah alamat - kerangka, stepper, form */`.
2. Implementasikan selector: `.address-page`, `.address-crumbs` (+ `__sep`, `__current`), `.address-head` (+ `__kicker`, `__title`, `__copy`), `.address-steps`, `.address-step` (+ `--done`, `--current`, `__num`), `.address-layout`, `.address-sheet` (+ `__head`, `__kicker`, `__brand`), `.address-form__body`, `.address-form__section` (+ `__section-head`, `__section-title`, `__section-note`), `.address-grid`, `.address-field` (+ `--wide`, `__label`, `__input`, `__hint`, `__error`, `.is-invalid`), `.address-check` (+ `__input`, `__label`, `.is-invalid`), `.address-form__actions`, `.address-submit`, `.address-cancel`.
3. Terapkan nilai persis tabel Spesifikasi layout. Hanya pakai token `base.css` dan rgba tinta untuk garis; jangan menambah hex warna baru.
4. Pastikan `min-width: 0` pada anak grid, `overflow-wrap: anywhere` pada judul, input/textarea `width: 100%`, dan tidak ada lebar tetap yang membuat horizontal scroll di 320 px.
5. Jangan menambah style global untuk elemen `input`/`textarea`/`button`/`a`; semua selector diawali `.address-`. Jangan mengedit `base.css`/`storefront.css`/`cart.css`.

**Edge case:** 320 px: field satu kolom, tombol submit penuh, label panjang wrap; zoom 200%: tidak overflow; `pattern`/`required` tidak mengubah tampilan; `textarea` panjang tetap scroll internal dan tidak melebar.
**Kriteria selesai:** CSS valid dan ter-scope; komponen utama sesuai spec; halaman lain tidak memuat file ini.
**Verifikasi:** `(Select-String -Path public\css\address-create.css -Pattern '\{' -AllMatches).Matches.Count` dan `'\}'` menghasilkan jumlah sama; `git status --short` menunjukkan hanya file baru ini bertambah. **Risiko:** sedang.

### T3 — CSS panel catatan, stempel, motion, reduced motion (prasyarat: T2)
**File:** `public/css/address-create.css` (lanjutan).

**Langkah**
1. Tambahkan komentar `/* Panel catatan + stempel + motion */`.
2. Implementasikan `.address-guide` (+ `__head`, `__kicker`, `__brand`, `__body`, `__title`, `__notes`, `__stamp`, `__stamp-main`, `__stamp-sub`) dan aturan sticky hanya `@media (min-width: 1000px)`.
3. Tambahkan keyframe `address-rise`, `address-pop`, `address-bar-in`, `address-stamp-in` dan pasang animasi persis tabel Motion.
4. Pastikan semua animasi hanya `transform`/`opacity`; tidak ada animasi loop/infinite, parallax, `backdrop-filter`, atau animasi `height`/`top`/`filter`.
5. Tambahkan `@media (prefers-reduced-motion: reduce)` di paling akhir file: semua animasi `none`; transisi transform `none`; hover/active tombol `transform: none`; sisakan perubahan warna/opasitas/border.
6. Jangan menghapus/menimpa `:focus-visible` global.

**Edge case:** daftar catatan panjang tetap wrap; stempel tidak menyebabkan overflow di 320 px (lebar 116 px + rotasi kecil masih dalam kolom); sticky tidak aktif di bawah 1000 px; `prefers-reduced-motion` tidak menyisakan transform animasi.
**Kriteria selesai:** panel, stempel, dan motion sesuai spec; reduced motion mematikan animasi.
**Verifikasi:** `Select-String -Path public\css\address-create.css -Pattern 'prefers-reduced-motion'` → 1 hasil; jumlah `{` dan `}` sama. **Risiko:** sedang.

### T4 — Tulis ulang view Tambah Alamat (prasyarat: T2, T3)
**File:** `resources/views/addresses/create.blade.php` (ganti seluruh isi).

**Langkah**
1. Tulis `@extends('layouts.shop')`; `@section('title', 'Tambah Alamat — Toko Baju Online')`; `@push('styles')` berisi `<link rel="stylesheet" href="{{ asset('css/address-create.css') }}">`; `@push('scripts')` berisi `<script src="{{ asset('js/address-create.js') }}" defer></script>`.
2. Di `@section('content')`, bungkus semua dengan `<div class="address-page" data-address-page>` berisi breadcrumb, header, stepper, dan `.address-layout`.
3. Render breadcrumb, header, dan stepper persis Copy final dan Kontrak UI. Item stepper pertama tautan `route('cart.index')`; item kedua `aria-current="step"`; item ketiga teks `Checkout`.
4. Buat `<section class="address-sheet" aria-labelledby="address-form-title">`: head `Label kirim` / `Toko Baju`; sertakan `<h2 class="visually-hidden" id="address-form-title">Formulir alamat pengiriman</h2>`; di dalamnya `<form method="POST" action="{{ route('addresses.store') }}" class="address-form" id="address-form" data-address-form>` + `@csrf`. Bungkus isi form dengan `.address-form__body`.
5. Tiga seksi:
   - `Penerima` (catatan seksi 1): `label`, `recipient_name`, `phone` (field telepon dengan hint).
   - `Lokasi` (catatan seksi 2): `province`, `city`, `district`, `postal_code` (field kode pos dengan hint).
   - `Alamat lengkap` (catatan seksi 3): `address_line` (`.address-field--wide`) dan `.address-check` untuk `is_default` (`.address-field--wide`).
   Untuk tiap field, ikuti pola markup dan atribut persis Kontrak UI (id/name, `old()`, `@error`, `aria-invalid`, `aria-describedby`, `required`/`maxlength`/`pattern`/`inputmode`/`autocomplete`, placeholder, label, hint, error).
6. Render `.address-form__actions`: tombol submit dengan `data-address-submit` + span `data-address-submit-label` teks `Simpan Alamat`; tautan `Batal` ke `route('addresses.index')`.
7. Render `<aside class="address-guide" aria-labelledby="address-guide-title">` sesuai Kontrak UI (head, judul `Sebelum kirim`, 3 catatan, stempel `aria-hidden="true"`).
8. Jangan menyertakan `@include('addresses._form')`, jangan pakai `$address`, jangan pakai class Tailwind, jangan menambah partial flash/errors (sudah di layout). Jangan mengubah `_form.blade.php`, `edit.blade.php`, atau layout.

**Edge case:** `old('is_default')` string `"1"` harus mencentang checkbox; semua `old()` untuk field teks/textarea wajib ada; error validasi dari server harus menambah `is-invalid`, `aria-invalid="true"`, dan id error yang dirujuk `aria-describedby`; field `district` tidak `required`; `address_line` tanpa `maxlength`; tidak ada `$address` undefined.
**Kriteria selesai:** halaman merender struktur retro; semua field/form/tautan sesuai kontrak; `AddressTest` tetap hijau.
**Verifikasi:** `php artisan test --filter=AddressTest` → `Tests: 10 passed`. **Risiko:** sedang.

### T5 — JS progressive enhancement state submit (prasyarat: T4)
**File:** `public/js/address-create.js` [BARU].

**Langkah**
1. Tulis IIFE ES5 `(function () { "use strict"; ... })();` tanpa library, tanpa `console.log`, tanpa `let`/`const`/arrow function.
2. Ambil `document.querySelector("[data-address-form]")`; jika tidak ada, `return`.
3. Ambil tombol `[data-address-submit]` dan span label `[data-address-submit-label]`; simpan teks awal label.
4. Jika ada elemen `[aria-invalid="true"]` pertama di dalam form, panggil `.focus()` saat halaman tampil.
5. Pasang listener `submit` pada form:
   - Bila `submitting` sudah true, `event.preventDefault(); return;`.
   - Set `submitting = true`; tambah class `is-submitting` pada form; set `aria-busy="true"` pada tombol; ubah teks label menjadi `Menyimpan...`; jadwalkan `window.setTimeout(function () { if (submit) { submit.disabled = true; } }, 0);` (jangan menonaktifkan tombol secara sinkron di dalam event submit).
6. Pasang listener `pageshow` pada `window`; bila `event.persisted`, reset: `submitting = false`, hapus `is-submitting`, aktifkan tombol (`disabled = false`), hapus `aria-busy`, kembalikan teks label ke teks awal.
7. Jangan memformat/mengubah nilai input, jangan mencegah submit pertama, jangan memakai AJAX.

**Edge case:** klik ganda cepat → hanya satu submit; validasi HTML5 gagal → event submit tidak terpanggil sehingga tombol tidak macet; tombol disabled tidak menghalangi submit pertama; kembali via Back/bfcache → tombol aktif lagi dan teks `Simpan Alamat`; halaman edit tidak memuat script ini; JS mati → form tetap submit normal.
**Kriteria selesai:** `node --check` lolos; state submit dan reset bfcache bekerja; tanpa JS fallback tetap jalan.
**Verifikasi:** `node --check public\js\address-create.js` → exit 0 tanpa output. **Risiko:** rendah.

### T6 — Tes fitur halaman Tambah Alamat (prasyarat: T4, T5)
**File:** `tests/Feature/AddressCreatePageFrontendTest.php` [BARU].

**Langkah**
1. `use RefreshDatabase;`; helper privat `customer(): User` seperti `AddressTest` (`User::factory()->create(['role' => UserRole::CUSTOMER])`).
2. Buat 5 tes:
   - `test_create_address_page_uses_retro_label_layout_and_scoped_assets`: guest `GET addresses.create` → redirect `route('login')`; lalu actingAs customer `GET addresses.create` → 200; lihat `data-address-page`, `address-steps`, `address-sheet`, `address-guide`, `Formulir pengiriman`, `Tambah alamat`, `Sebelum kirim`, `KIRIM`, `Simpan Alamat`, `css/address-create.css`, `js/address-create.js`, `action="'.e(route('addresses.store')).'"`, `href="'.e(route('addresses.index')).'"`, `href="'.e(route('cart.index')).'"`; tidak melihat `rounded-lg bg-white`, `min-w-full`, `sm:col-span-2`.
   - `test_create_address_page_keeps_form_contract_and_accessible_fields`: actingAs customer, `withSession(['_old_input' => ['label' => 'Kantor', 'recipient_name' => 'Budi Lama', 'phone' => '081234567890', 'province' => 'Jawa Tengah', 'city' => 'Semarang', 'district' => 'Banyumanik', 'postal_code' => '50263', 'address_line' => 'Jl. Lama No. 1']])` lalu `GET addresses.create` 200; lihat `id="address-form"`, `data-address-form`, `data-address-submit`, `data-address-submit-label`, `name="_token"`, `name="label"`, `name="recipient_name"`, `name="phone"`, `name="province"`, `name="city"`, `name="district"`, `name="postal_code"`, `name="address_line"`, `name="is_default" value="1"`, `autocomplete="name"`, `autocomplete="tel"`, `inputmode="numeric"`, `pattern="08[0-9]{8,13}"`, `pattern="[0-9]{5}"`, `maxlength="50"`, `aria-describedby` untuk hint; lihat nilai lama `Kantor`, `Budi Lama`, `Jl. Lama No. 1`, `Jawa Tengah`, `Semarang`, `Banyumanik`, `50263`; tidak melihat `name="image"` atau field asing di luar kontrak.
   - `test_create_address_page_preserves_old_input_and_shows_validation_errors`: actingAs customer, `$this->from(route('addresses.create'))->post(route('addresses.store'), ['label' => 'Kantor'])` → `assertRedirect(route('addresses.create'))`, `assertSessionHasErrors(['recipient_name', 'phone', 'province', 'city', 'postal_code', 'address_line'])`; lalu `GET addresses.create` → 200; lihat `Periksa kembali input Anda`, `aria-invalid="true"`, `id="recipient_name-error"`, `id="phone-error"`, `id="postal_code-error"`, dan `value="Kantor"`; jangan harap `id="label-error"` muncul karena `label` valid; `assertDatabaseCount('addresses', 0)`.
   - `test_create_address_page_static_assets_respect_reduced_motion_and_es5`: baca `public_path('css/address-create.css')` dan `public_path('js/address-create.js')`; CSS string dan cocok regex `/@media \(prefers-reduced-motion: reduce\)/`, memuat `.address-sheet`, `.address-steps`, `.address-submit`; JS string, tidak memuat `=>`, `const `, `let `; memuat `data-address-form` dan `Menyimpan...`.
   - `test_edit_address_page_does_not_load_create_page_assets`: customer + `Address::factory()->create(['user_id' => $customer->id])`; `GET route('addresses.edit', $address)` → 200; lihat `Edit Alamat`; tidak melihat `css/address-create.css`, `js/address-create.js`, `data-address-page`.
3. Jangan mengubah `AddressTest` atau tes lain. Jangan bergantung pada pesan error berbahasa Inggris tertentu; cukup struktur/atribut/teks yang ditetapkan.
4. Perhatikan `Model::preventLazyLoading`: tes hanya memakai model yang baru dibuat; tidak perlu relasi tambahan.

**Edge case:** `withSession(['_old_input' => ...])` harus memakai key `_old_input` (format old input Laravel); error bag dari POST tetap tersedia di GET berikutnya dalam tes yang sama; `assertSee` untuk `pattern="08[0-9]{8,13}"` memakai argumen kedua `false` agar tidak di-escape.
**Kriteria selesai:** 5 tes baru lulus; `AddressTest` 10 lulus; total suite 147 passed (bila baseline 142).
**Verifikasi:** `php artisan test --filter=AddressCreatePageFrontendTest` → `Tests: 5 passed`; `php artisan test --filter=AddressTest` → `Tests: 10 passed`; `php artisan test` → `Tests: 147 passed`. **Risiko:** rendah.

### T7 — QA manual dan pemeriksaan regresi (prasyarat: T6)
**File:** tidak ada perubahan kode (kecuali perbaikan bug yang ditemukan, tetap dalam file cakupan T2–T6).

**Langkah**
1. Jalankan `php artisan serve`; login customer; buka `http://127.0.0.1:8000/addresses/create` (atau URL LAN yang dipakai: `http://10.174.64.1:8000/addresses/create`).
2. Cek lebar 320, 360, 390, 768, 1024, 1440 px; di console jalankan `document.documentElement.scrollWidth <= window.innerWidth` → `true` di semua lebar. Cek zoom 200%.
3. Uji layout desktop: stepper 3 langkah, lembar kiri, panel catatan kanan sticky saat scroll, stempel miring dan tidak menimpa teks; di mobile panel catatan pindah ke bawah form dan stepper tetap terbaca.
4. Uji form normal: isi valid (`label` Rumah, nama, telepon `081234567890`, provinsi, kota, kecamatan, kode pos `50263`, alamat) → klik `Simpan Alamat` → tombol berubah `Menyimpan...` dan nonaktif satu kali, redirect ke `/addresses` dengan flash sukses; data tersimpan; alamat pertama otomatis default; coba alamat kedua dengan checkbox default → default lama turun.
5. Uji validasi gagal: submit kosong / telepon `123` / kode pos `123` → halaman kembali ke `/addresses/create`, ringkasan error di atas tampil, tiap field error punya border merah + pesan `id="field-error"` + `aria-invalid="true"`, input valid lama tetap terisi, fokus otomatis ke field invalid pertama.
6. Uji keyboard-only: Tab melewati breadcrumb, tautan Keranjang, semua input, checkbox, tombol `Simpan Alamat`, tautan `Batal`; outline oranye terlihat; Enter/Space mengaktifkan tombol/checkbox; label mengarah ke input yang benar.
7. Uji JS mati: nonaktifkan JavaScript → isi dan submit form tetap berhasil; error validasi tetap tampil; tidak ada error console.
8. Emulasi `prefers-reduced-motion: reduce`: tidak ada animasi masuk/pop/stempel; transisi warna/border tetap ada; tombol hover tidak bergeser.
9. Uji navigasi: klik `Batal` → `/addresses`; klik `Keranjang` di stepper → `/cart`; guest buka `/addresses/create` → `/login`; buka `/addresses/{id}/edit` → halaman edit tampil seperti sebelumnya dan tidak memuat CSS/JS create.
10. Cek Network: `css/address-create.css`, `js/address-create.js`, `css/base.css`, `css/storefront.css` 200; tidak ada request Vite/Tailwind, tidak ada 404 aset baru, tidak ada library eksternal baru selain Google Fonts yang sudah ada.
11. `git status --short` dan `git diff --name-only`: perubahan hanya `resources/views/addresses/create.blade.php`, file baru `public/css/address-create.css`, `public/js/address-create.js`, `tests/Feature/AddressCreatePageFrontendTest.php`, dan dokumen plan ini; file detail produk/login/keranjang/layout/`_form.blade.php` tidak berubah.

**Edge case:** font Google diblokir → fallback `Arial Narrow`/`Georgia`/system UI tetap rapi; tombol Back browser setelah submit (bfcache) → tombol aktif kembali berlabel `Simpan Alamat`; nama/alamat sangat panjang wrap atau scroll di dalam input tanpa merusak layout; `textarea` berisi banyak baris tidak membuat horizontal scroll; tombol submit di 320 px penuh dan tidak terpotong.
**Kriteria selesai:** semua pemeriksaan lolos; tidak ada file di luar cakupan berubah.
**Verifikasi:** `git status --short`, `git diff --name-only`, `php artisan test` → `Tests: 147 passed` (bila baseline 142). **Risiko:** rendah.

## 7. Pengujian Akhir

- **Normal:** login customer → `/addresses/create` 200; layout label kirim tampil; isi field valid → submit → tombol `Menyimpan...` sekali → redirect `/addresses` + flash `Alamat berhasil ditambahkan.`; alamat tersimpan; alamat pertama default; halaman edit tidak berubah.
- **Gagal:** submit kosong → redirect balik + ringkasan error + error inline per field + fokus ke field invalid pertama + input lama dipertahankan; telepon tidak diawali `08`/kurang dari 10 digit/lebih dari 15 digit → error `phone`; kode pos bukan 5 digit → error `postal_code`; guest → redirect `/login`; CSRF kedaluwarsa → 419 framework; JS dimatikan → form tetap berfungsi.
- **Batas:** 320, 360, 390, 768, 1024, 1440 px; zoom 200%; teks alamat panjang dan multi-baris; nama penerima panjang; checkbox default dicentang/tidak; `prefers-reduced-motion`; keyboard-only; bfcache setelah Back; font diblokir.
- **Regresi:** `php artisan test` → `147 passed` (bila baseline 142); `AddressTest` 10 passed tidak diubah; `addresses.edit` tidak memuat `address-create.css`/`address-create.js`; file working tree lama tidak berubah; layout tidak berubah.
- **Performa:** CSS/JS statis kecil tanpa library/gambar baru; aset hanya dimuat di `/addresses/create`; tidak ada query/controller baru; animasi hanya `transform`/`opacity`, total ±0.6 s, tanpa loop; input memakai font system UI; tidak ada `@vite`/Tailwind. Angka Lighthouse BELUM DIVERIFIKASI dan bukan kriteria blokir.

## 8. Risiko dan Rollback

| Risiko | Dampak | Mitigasi |
|---|---|---|
| CSS `address-` bertabrakan dengan CSS lain | Tampilan halaman lain rusak | Semua selector baru berprefix `address-`; `address-create.css` hanya dimuat di halaman create lewat `@push('styles')`. |
| Tanpa sengaja menyentuh `_form.blade.php`/layout | Halaman edit/pekerjaan lain berubah | `_form.blade.php`, `edit.blade.php`, `layouts/shop.blade.php` tidak diedit sama sekali; tes T6 mengunci edit tidak memuat aset create. |
| Atribut/name field berubah | Data tidak tersimpan/validasi rusak | Kontrak UI menyalin id/name/tipe persis `_form` lama dan `AddressRequest`; T4/T6 diverifikasi dengan `AddressTest` + tes baru. |
| Error validasi tidak tampil atau `old()` hilang | UX buruk, data hilang | Semua field memakai `old()`; `@error` menambah `is-invalid`, `aria-invalid`, `aria-describedby`, dan pesan error; dites di T6. |
| JS submit macet/double submit | Form tidak terkirim atau data ganda | Flag `submitting`, cegah submit kedua, nonaktifkan tombol via `setTimeout(..., 0)`, reset saat `pageshow` bfcache; tanpa JS form tetap normal. |
| Overflow di 320 px/zoom 200% | Layout rusak | `min-width: 0`, `overflow-wrap: anywhere`, grid 1 kolom, stepper fleksibel (angka di atas label <480 px), tombol penuh; tidak memakai `overflow-x: hidden`. |
| Motion mengganggu aksesibilitas/performa | Distraksi/lambat | Hanya `transform`/`opacity`, total ±0.6 s, tanpa loop/parallax/`backdrop-filter`; `prefers-reduced-motion` mematikan animasi/transform. |
| Mengubah file working tree lama | Konflik/pekerjaan hilang | Jangan reset/checkout file detail produk/login/keranjang; `git status` dicek tiap task; hanya 5 file cakupan yang berubah. |

**Rollback:** hapus `public/css/address-create.css`, `public/js/address-create.js`, `tests/Feature/AddressCreatePageFrontendTest.php`; kembalikan `resources/views/addresses/create.blade.php` dengan `git checkout -- resources/views/addresses/create.blade.php` (hanya file ini yang diubah di antara file yang sudah ada; jangan `git checkout` file working tree lain); hapus dokumen plan ini bila tidak diinginkan. Tidak ada perubahan pada `_form.blade.php`, layout, controller, route, atau database yang perlu dibatalkan. Jangan commit kecuali diminta.

## 9. Asumsi dan Pertanyaan yang Masih Terbuka

- Keputusan pengguna yang sudah dikunci: target hanya halaman `/addresses/create` (brief "login page" adalah salah ketik); markup form khusus create tanpa mengubah `_form.blade.php`; redirect setelah simpan tetap ke `/addresses`; halaman berisi form + stepper checkout tanpa ringkasan keranjang/data cart; motion halus bertema cetak.
- Stepper menampilkan `Keranjang` (tautan ke `/cart`), `Alamat` (aktif), `Checkout` (teks); tidak ada perubahan logika checkout.
- Tidak ada angka/ringkasan keranjang di halaman ini karena controller `create()` tidak mengirim data cart dan scope melarang perubahan backend.
- Provinsi/kota/kecamatan tetap input teks bebas mengikuti validasi `AddressRequest`; tidak ada dropdown/wilayah master.
- Pesan validasi bawaan Laravel berbahasa Inggris (locale `en`) ditampilkan apa adanya; terjemahan di luar cakupan.
- Font Google dimuat oleh `layouts.shop`; fallback `Arial Narrow`/`Georgia`/system UI dipakai bila gagal; self-host font di luar cakupan.
- Target browser evergreen; `clamp()`, CSS custom properties, grid, `loading`, `pattern`, `inputmode`, `autocomplete` didukung.
- Baseline tes 142 passed mengacu `CHECKPOINT.md`; verifikasi T1 wajib dilakukan sebelum menilai total 147 passed.
- Usulan di luar cakupan (jangan dikerjakan di plan ini): redesign halaman daftar/edit alamat dan checkout dengan bahasa visual yang sama; dropdown wilayah Indonesia; formatter telepon otomatis; redirect kembali ke checkout setelah simpan; komponen retro bersama untuk sheet/ticket/stamp; terjemahan pesan validasi.
