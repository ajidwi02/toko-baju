# PLAN-01 — Redesign Halaman Login (Retro Merch Store)

> Dokumen eksekusi untuk junior programmer / model AI kecil.
> Kerjakan task berurutan. Jangan improvisasi di luar dokumen.
> Jangan mengubah kode saat membaca rencana ini; task di bawah adalah pekerjaan implementasi terpisah.

## 1. Tujuan dan Hasil Akhir

Halaman `GET /login` menjadi halaman cetak retro dua panel: poster katalog di kiri dan "nota masuk" berisi form di kanan, konsisten dengan beranda, katalog, dan detail produk. Halaman harus terbaca dan rapi dari 320 px sampai 1440 px, fokus keyboard terlihat, serta animasi masuk yang halus dan hormat pada `prefers-reduced-motion`. Tidak ada perubahan pada logika autentikasi, route, database, atau halaman auth lain.

## 2. Cakupan dan Non-Cakupan

**Termasuk**
- Tampilan dan tata letak `resources/views/auth/login.blade.php`.
- Layout khusus login yang baru.
- CSS statis dan JS statis khusus login.
- Motion masuk halaman, micro-interaction, dan state error/loading.
- Tes fitur baru yang mengunci struktur halaman login.

**TIDAK termasuk**
- Register, lupa kata sandi, reset kata sandi, verifikasi email, dashboard, katalog, keranjang, checkout, admin.
- Perubahan pada `routes/auth.php`, `AuthenticatedSessionController`, `LoginRequest`, model, migration, seeder.
- Perubahan locale/terjemahan global (`config/app.php`, `resources/lang`).
- Pemasangan package baru, Vite, Tailwind build, atau perubahan `package.json`.
- Mengubah `public/css/base.css`, `public/js/retro.js`, `public/css/storefront.css`, dan `public/css/admin.css`.
- Password reveal dan submit state adalah enhancement UI halaman login; tidak mengubah request/response autentikasi.

## 3. Kondisi Kode Saat Ini

- `routes/auth.php`: `GET /login` dan `POST /login` berada di middleware `guest`, nama route `login`, ditangani `App\Http\Controllers\Auth\AuthenticatedSessionController@create` dan `@store`.
- `app/Http/Requests/Auth/LoginRequest.php`: aturan `email` = `required|string|email`, `password` = `required|string`; `authenticate()` memakai `Auth::attempt()` dan `remember`; throttle 5 percobaan per email+IP.
- `resources/views/auth/login.blade.php`: memakai `x-guest-layout`, `x-auth-card`, `x-input`, `x-label`, `x-button` Breeze dan class Tailwind. Form sudah benar: `POST route('login')`, `@csrf`, `email`, `password`, `remember`, link `password.request`, tombol submit.
- `resources/views/layouts/guest.blade.php`: memakai `@vite(['resources/css/app.css', 'resources/js/app.js'])`; Laravel 8.83 tidak punya direktif Vite, `vite`/`laravel-vite-plugin` tidak ada di `package.json`, dan `public/build` tidak ada. Halaman login saat ini tidak mendapat CSS terkompilasi.
- `public/css/base.css`: token warna/font/spasi, `.visually-hidden`, `.skip-link`, `.grain`, `.notice`, focus global `:focus-visible` (outline oranye 3 px). Pakai token ini; jangan ubah file.
- `public/css/storefront.css`: berisi `.retro-btn`, tetapi jangan dimuat di login (terlalu besar untuk satu halaman). Gaya tombol minimal diduplikasi di `auth.css`.
- `resources/views/products/_tee.blade.php`: partial SVG kaos, menerima `$tone` (`red|green|indigo|orange|yellow|silver`) dan `$class`. Pakai ulang untuk ilustrasi poster; jangan menambah file gambar.
- `tests/Feature/Auth/AuthenticationTest.php`: mengunci `GET /login` = 200, login sukses redirect `/`, password salah tetap guest. Tes ini tidak boleh diubah.
- Working tree saat ini berisi pekerjaan detail produk yang belum di-commit. Jangan menyentuh, me-reset, atau menghapus file tersebut.
- Locale aplikasi `en` (`config/app.php`); pesan validasi/`auth.failed` tetap berbahasa Inggris. Terjemahan penuh di luar cakupan.

## 4. Keputusan Teknis dan Alasan

| Keputusan | Alasan |
|---|---|
| CSS/JS statis baru di `public/` | Vite tidak berfungsi; storefront sudah memakai aset statis; tanpa build/package baru; cache browser langsung. |
| Layout khusus `layouts/auth-login.blade.php` | Hanya login yang berubah; register/forgot/reset tidak terkena efek. |
| Split poster + form | Mengikuti pilihan pengguna dan bahasa visual katalog/nota; di mobile bertumpuk vertikal. |
| Field tetap email | Sesuai `LoginRequest` dan kolom `users.email`; tidak perlu migration/backend. |
| Motion halus, satu orkestrasi masuk | Sesuai pilihan pengguna; tidak ada animasi loop; biaya render rendah. |
| Reuse `_tee` + token `base.css` | Tanpa aset gambar baru, konsisten dengan identitas retro, mengurangi byte. |
| Tidak memuat `storefront.css` | Menghindari ±1.500 baris CSS yang tidak dipakai; cukup duplikasi gaya tombol di `auth.css`. |
| Prefix class `auth-` | Mencegah tabrakan dengan CSS storefront/admin yang dimuat di halaman lain. |
| JS progressive enhancement | Password reveal dan state "Memeriksa..." hanya membantu login; form tetap berfungsi tanpa JS. |
| Font Google yang sama dengan toko | Barlow Condensed + Roboto Slab sudah menjadi identitas; `preconnect` + `display=swap`. Self-host tidak dilakukan karena file WOFF2 tidak ada di repo. |

**Konsep visual:** "Kembali ke etalase". Poster memakai `--gradient-card`, stiker gelap `TOKO BAJU`, stiker `KATALOG CETAK`, kaos SVG, dan satu tiket kuning besar sebagai headline. Panel kanan adalah nota pesanan krem dengan bar gelap `Nota masuk`, field bergaris tinta, dan satu tombol oranye.

**Copy final (jangan diganti tanpa alasan):**

| Elemen | Teks |
|---|---|
| `<title>` | `Masuk — Toko Baju Online` |
| Stiker poster | `TOKO BAJU`, `KATALOG CETAK` |
| Headline tiket kuning | `Kembali ke etalase.` |
| Paragraf poster | `Masuk untuk melanjutkan belanja, memeriksa pesanan, dan menyimpan isi keranjang.` |
| Kaki poster | `Katalog cetak edisi web` |
| Bar nota | `Nota masuk` / `Toko Baju` |
| H1 form | `Masuk ke akun` |
| Subjudul form | `Gunakan email dan kata sandi akun Anda.` |
| Label field | `Email`, `Kata sandi` |
| Checkbox | `Ingat saya` |
| Tombol submit | `Masuk` → saat submit `Memeriksa...` |
| Link lupa | `Lupa kata sandi?` |
| Link daftar | `Belum punya akun? Daftar` |
| Link kembali | `Kembali ke beranda` |
| Judul error | `Periksa kembali isian Anda.` |
| Tombol reveal | `Lihat` / `Tutup` |
| `aria-label` reveal | `Tampilkan kata sandi` / `Sembunyikan kata sandi` |

**Spesifikasi layout (nilai wajib):**

| Area | Aturan |
|---|---|
| `.auth-page` | `min-height: 100vh`, grid center, padding `clamp(16px, 4vw, 48px) 16px`, latar `--color-paper`. |
| `.auth-frame` | `width: 100%`, `max-width: 1120px`, grid 1 kolom; `border: 2px solid var(--color-ink)`; `box-shadow: 8px 8px 0 var(--color-ink)`; latar `--color-paper-light`. |
| Desktop | `@media (min-width: 900px)`: kolom `minmax(0, 1.06fr) minmax(0, 0.94fr)`; slip diberi `border-left: 2px solid var(--color-ink)`. |
| Mobile | Di bawah 900 px satu kolom; slip diberi `border-top: 2px solid var(--color-ink)`; poster `min-height: 300px`; tidak boleh horizontal scroll. |
| `.auth-poster` | `background: var(--gradient-card)`, `position: relative`, `overflow: hidden`, padding `clamp(24px, 4vw, 44px)`, flex column. Pasang class `grain` di Blade; isi poster `position: relative; z-index: 2`. |
| `.auth-poster__tee` | lebar `min(66%, 320px)`, `transform: rotate(-6deg)`, `filter: drop-shadow(0 14px 18px rgba(0, 0, 0, 0.28))`; mobile `min(48%, 190px)`. |
| `.auth-poster__ticket` | latar `--color-accent-yellow`, border 2 px tinta, `box-shadow: 5px 5px 0 var(--color-ink)`, padding `14px 16px`, teks tinta, `font: 800 clamp(38px, 5vw, 64px)/0.9 var(--font-display)`, uppercase, `overflow-wrap: anywhere`. |
| `.auth-slip` | flex column; latar `--color-paper-light`; `min-width: 0`. |
| `.auth-slip__head` | bar gelap `--color-label-dark`, teks `--color-label-text`, padding `10px 16px`; kicker kuning `--font-slab` 10 px uppercase; brand `--font-display` 11 px uppercase. |
| `.auth-slip__body` | padding `clamp(24px, 4vw, 44px)`. |
| Field | input `min-height: 50px`, `border: 2px solid var(--color-ink)`, radius 0, latar `--color-paper`, font UI 16 px (mencegah zoom iOS), padding `12px 14px`; label `--font-slab` 10–11 px uppercase tracking `.16em` warna `--color-ink-soft`. |
| Focus input | `border-color: var(--color-ink)` + `box-shadow: 4px 4px 0 var(--color-accent-yellow)`; tanpa transform. |
| Error input | `border-color: var(--color-accent-red)`; pesan error `--font-ui` 13 px, warna merah. |
| Tombol submit | lebar 100%, `min-height: 52px`, latar `--color-accent-orange`, border 2 px tinta, `box-shadow: 4px 4px 0 var(--color-ink)`, `font: 700 16px/1 var(--font-display)`, uppercase, tracking `.1em`; hover `translate(-1px, -1px)` + shadow 6 px; active `translate(1px, 1px)` + shadow 2 px. |
| Link | font UI 13–14 px; underline dengan `text-underline-offset: 3px`; hover warna tinta penuh. |
| Fokus keyboard | Ikut `:focus-visible` global dari `base.css`; jangan menghapus outline. |

**Motion (wajib, total maksimum ±0.9 detik, tanpa loop):**

| Elemen | Animasi | Durasi/delay |
|---|---|---|
| `.auth-frame` | naik 10 px + fade | 320 ms / 0 |
| `.auth-poster__head` | fade | 260 ms / 80 ms |
| `.auth-poster__tee` | turun dari -16 px, rotate -10° → -6°, fade | 520 ms / 140 ms |
| `.auth-poster__ticket` | naik 8 px + rotate -2° → 0, fade | 420 ms / 240 ms |
| `.auth-slip__head` | `scaleX(0)` → 1, origin kiri | 360 ms / 300 ms |
| `.auth-slip__body` | naik 12 px + fade | 420 ms / 360 ms |
| `.auth-field__input` focus / `.auth-submit` hover | transisi warna/bayangan | 180 ms |

Semua keyframe memakai `var(--ease-out)`. Tidak boleh memakai animasi infinite, parallax, `backdrop-filter`, atau animasi pada `box-shadow` besar berulang. Di `@media (prefers-reduced-motion: reduce)`: semua `animation: none`, transisi transform `none`, sisakan perubahan warna/opasitas.

## 5. Kontrak

### 5.1 Database
Tidak ada perubahan skema/migration/seeder.

### 5.2 Endpoint (tidak berubah)
| Method | URI | Nama route | Handler | Hasil |
|---|---|---|---|---|
| GET | `/login` | `login` | `AuthenticatedSessionController@create` | 200 HTML halaman login |
| POST | `/login` | `login` | `AuthenticatedSessionController@store` | 302 ke `/` (customer) atau `/admin` (admin) |

Request `POST /login` (form-urlencoded):
- `_token` (CSRF, wajib).
- `email`: string, required, format email.
- `password`: string, required.
- `remember`: opsional (checkbox).

Error:
- Kredensial salah / throttle: redirect balik ke `/login` dengan error bag `email` (bukan JSON/422).
- CSRF gagal: 419 (perilaku framework, tidak diubah).
- Tidak ada response API baru; tidak ada JSON.

### 5.3 Kontrak UI
- Layout: `resources/views/layouts/auth-login.blade.php` [BARU], memuat `css/base.css`, `css/auth.css`, dan `js/auth.js` (defer).
- Form wajib: `method="POST"`, `action="{{ route('login') }}"`, `@csrf`, `id="auth-form"`, `data-auth-form`.
- Field wajib: `id/name="email"` (`type="email"`, `autocomplete="email"`, `required`, `autofocus`, nilai `old('email')`), `id/name="password"` (`type="password"`, `autocomplete="current-password"`, `required`).
- Checkbox: `id/name="remember"`, label `for="remember"`.
- Reveal: `<button type="button" data-password-toggle aria-controls="password" aria-pressed="false" aria-label="Tampilkan kata sandi">Lihat</button>`.
- Submit: `<button type="submit" data-submit>` dengan label `Masuk`; JS mengubah ke `Memeriksa...` dan menonaktifkan tombol setelah submit.
- Error: ringkasan `role="alert"` + daftar `$errors->all()`; field error memakai `aria-invalid="true"` dan `aria-describedby` bila ada error.
- Tidak memakai `@vite`, tidak memakai komponen `x-guest-layout`/`x-auth-card`/`x-input`/`x-button` di halaman login.

## 6. Daftar Task

### T1 — Preflight (prasyarat: tidak ada)
**File:** tidak ada perubahan.

**Langkah**
1. `git status --short`; catat file milik pekerjaan detail produk yang belum di-commit. Jangan menyentuhnya.
2. `php artisan test`; catat baseline. Harus **134 passed**.
3. Baca ulang `resources/views/auth/login.blade.php`, `resources/views/layouts/guest.blade.php`, `public/css/base.css`, `resources/views/products/_tee.blade.php`.

**Edge case:** jika baseline tes tidak 134 passed, berhenti dan laporkan; jangan lanjut.

**Kriteria selesai:** baseline tes cocok; tidak ada file berubah.
**Verifikasi:** `php artisan test` → `Tests: 134 passed`. **Risiko:** rendah.

### T2 — Layout khusus login (prasyarat: T1)
**File:** `resources/views/layouts/auth-login.blade.php` [BARU].

**Langkah**
1. Buat layout HTML mandiri: `lang="{{ str_replace('_', '-', app()->getLocale()) }}"`, meta charset/viewport/CSRF, `<title>@yield('title', 'Masuk — Toko Baju Online')</title>`.
2. Muat font: `preconnect` ke `fonts.googleapis.com` dan `fonts.gstatic.com` (`crossorigin`), lalu satu stylesheet Barlow Condensed 500;600;700;800 + Roboto Slab 700 dengan `display=swap`.
3. Muat `{{ asset('css/base.css') }}` dan `{{ asset('css/auth.css') }}`.
4. Body class `auth-body`; skip link `Lompat ke formulir masuk` menuju `#auth-form`; `<main class="auth-page">@yield('content')</main>`.
5. Jangan muat `storefront.css`, `admin.css`, `retro.js`, `product-detail.js`, atau `@vite`. Jangan tambahkan script di task ini (script ditambahkan di T6).

**Edge case:** jika font Google gagal dimuat, fallback `Arial Narrow`/`Georgia` dari token harus tetap terbaca; jangan menambah font lokal baru.
**Kriteria selesai:** login view dapat memakai layout ini tanpa error; hanya dua CSS yang dimuat.
**Verifikasi:** setelah T5, `GET /login` 200 dan HTML memuat `css/base.css`, `css/auth.css`, serta tidak memuat `@vite` literal. **Risiko:** rendah.

### T3 — CSS kerangka + poster (prasyarat: T2)
**File:** `public/css/auth.css` [BARU].

**Langkah**
1. Tulis komentar blok `/* Halaman login - kerangka + poster */`.
2. Implementasikan `.auth-body`, `.auth-page`, `.auth-frame`, `.auth-poster`, `.auth-poster__head`, `.auth-poster__brand`, `.auth-poster__edition`, `.auth-poster__art`, `.auth-poster__tee`, `.auth-poster__ticket`, `.auth-poster__title`, `.auth-poster__copy`, `.auth-poster__foot`.
3. Terapkan nilai layout/tipografi/warna persis pada tabel Spesifikasi layout. Jangan menambah warna baru; hanya token `base.css` dan alpha tinta/hitam.
4. Di bawah 900 px: satu kolom; poster ringkas; title `clamp(32px, 9vw, 52px)`; tee lebih kecil; slip border atas.
5. Pastikan `min-width: 0` pada anak grid dan `overflow-wrap: anywhere` pada judul/teks panjang. Jangan memakai `overflow-x: hidden` untuk menyembunyikan bug.
6. Isi poster harus `position: relative; z-index: 2` agar `.grain::after` dari `base.css` tidak menutupi konten.

**Edge case:** layar 320 px; email panjang di poster tidak ada, tetapi judul/paragraph panjang harus wrap; jangan memakai tinggi tetap yang memotong konten.
**Kriteria selesai:** poster tampil penuh di 320/360/390/768/1440 px tanpa horizontal scroll; konten tidak tertutup grain.
**Verifikasi:** `Select-String -Path public\css\auth.css -Pattern '^\.auth-frame \{','^\.auth-poster \{','@media \(min-width: 900px\)'` → tiga pola ditemukan; buka `/login` setelah T5 dan cek lebar. **Risiko:** sedang.

### T4 — CSS nota, form, state, dan motion (prasyarat: T3)
**File:** `public/css/auth.css` (lanjutan).

**Langkah**
1. Tambahkan komentar `/* Nota + form */`; implementasikan `.auth-slip`, `__head`, `__kicker`, `__brand`, `__body`, `.auth-form`, `.auth-alert`, `.auth-alert__title`, `.auth-field`, `__label`, `__control`, `__input`, `__error`, `__reveal`, `.auth-check`, `.auth-actions`, `.auth-submit`, `.auth-links`, `.auth-back`.
2. Gunakan nilai field/fokus/error/tombol/link dari tabel Spesifikasi layout.
3. Tambahkan state `[aria-invalid="true"]`, `.auth-alert--success`, `.auth-submit.is-submitting` (opacity 0.75, cursor progress), dan `input[type="checkbox"]` dengan `accent-color: var(--color-accent-orange)`.
4. Tambahkan keyframe + delay sesuai tabel Motion. Letakkan blok `@media (prefers-reduced-motion: reduce)` di paling akhir file dan matikan semua animasi/transform.
5. Pastikan semua animasi hanya `transform`/`opacity`; jangan animasikan `height`, `top`, atau `filter` berulang.

**Edge case:** ringkasan error membuat halaman lebih tinggi; jangan memakai tinggi tetap pada `.auth-frame`. Checkbox harus tetap bisa difokus dan dicentang keyboard.
**Kriteria selesai:** form tampil rapi dengan/tanpa error; fokus keyboard terlihat; reduced motion mematikan animasi.
**Verifikasi:** `(Select-String -Path public\css\auth.css -Pattern '\{' -AllMatches).Matches.Count` dan pola `'\}'` menghasilkan jumlah sama; `Select-String -Path public\css\auth.css -Pattern 'prefers-reduced-motion'` → 1 hasil. **Risiko:** sedang.

### T5 — Tulis ulang halaman login (prasyarat: T2, T3, T4)
**File:** `resources/views/auth/login.blade.php` (ganti seluruh isi).

**Langkah**
1. `@extends('layouts.auth-login')`, `@section('title', 'Masuk — Toko Baju Online')`, `@section('content')`.
2. Poster: head berisi stiker `TOKO BAJU` + `KATALOG CETAK`, art berisi `@include('products._tee', ['tone' => 'yellow', 'class' => 'auth-poster__tee'])`, tiket kuning `Kembali ke etalase.`, paragraf dan kaki poster, serta link `Kembali ke beranda` ke `route('home')`.
3. Slip: head `Nota masuk` + `Toko Baju`; H1 `Masuk ke akun`; subjudul; session status (jika ada) sebagai `.auth-alert--success`; ringkasan error `role="alert"` bila `$errors->any()`.
4. Form sesuai Kontrak UI. Snippet wajib untuk atribut aksesibilitas:

```blade
@php $emailInvalid = $errors->has('email'); @endphp
<input id="email" name="email" type="email" value="{{ old('email') }}"
       required autofocus autocomplete="email"
       @if ($emailInvalid) aria-invalid="true" aria-describedby="email-error" @endif>
@error('email')
    <p id="email-error" class="auth-field__error">{{ $message }}</p>
@enderror
```

5. Password memakai pembungkus `.auth-field__control`, input `id/name="password"`, dan tombol reveal dari Kontrak UI. Jangan mengisi ulang nilai password.
6. Checkbox `remember`, submit `Masuk` dengan `data-submit`, link lupa (`route('password.request')`) dan daftar (`route('register')`).
7. Jangan memakai komponen Breeze/Tailwind, jangan menambah field baru, jangan mengubah action/method/CSRF.

**Edge case:** `old('email')` harus aman (Blade meng-escape); password salah tidak mengisi ulang password; error throttle juga tampil di ringkasan; user yang sudah login tidak melihat halaman ini (middleware `guest`, tidak diubah).
**Kriteria selesai:** HTML sesuai kontrak; login sukses/gagal tetap seperti sebelumnya.
**Verifikasi:** `php artisan test --filter=AuthenticationTest` → 3 passed. **Risiko:** sedang.

### T6 — JS progressive enhancement (prasyarat: T5)
**File:** `public/js/auth.js` [BARU]; `resources/views/layouts/auth-login.blade.php` (tambah satu baris script).

**Langkah**
1. IIFE ES5 `(function () { "use strict"; ... })();`, tanpa library/`console.log`.
2. Ambil `document.querySelector('[data-auth-form]')`; jika tidak ada, `return`.
3. Password reveal: tombol `[data-password-toggle]` mengubah `input#password.type` antara `password` dan `text`, `aria-pressed`, `aria-label`, dan teks `Lihat`/`Tutup`. Jangan mengubah value/fokus input.
4. Submit state: pada `submit` form, tambahkan class `is-submitting`, set `aria-busy="true"`, nonaktifkan tombol, dan ganti teks menjadi `Memeriksa...`. Tidak ada AJAX.
5. Tambahkan `<script src="{{ asset('js/auth.js') }}" defer></script>` sebelum `</body>` di layout. Jangan menambah script lain.

**Edge case:** tanpa JS form tetap POST normal dan reveal tidak muncul (atribut `hidden` jangan dipakai untuk menyembunyikan tombol berdasarkan JS); jika tombol/input tidak ditemukan, script berhenti tanpa error; submit ganda dicegah; validasi HTML5 tetap berjalan sebelum event submit.
**Kriteria selesai:** `node --check` lolos; toggle dan state submit bekerja; tidak ada error console.
**Verifikasi:** `node --check public\js\auth.js` → exit 0 tanpa output. **Risiko:** sedang.

### T7 — Tes fitur halaman login (prasyarat: T5, T6)
**File:** `tests/Feature/Auth/LoginPageFrontendTest.php` [BARU].

**Langkah**
1. `use RefreshDatabase;` dan 3 tes:
   - `test_login_page_uses_dedicated_retro_layout_and_assets`: `GET /login` 200; lihat `css/base.css`, `css/auth.css`, `js/auth.js`, `auth-poster`, `auth-slip`, `Nota masuk`; tidak melihat `@vite` (literal) dan `min-h-screen` (markup lama).
   - `test_login_form_keeps_auth_contract_and_accessibility_attributes`: lihat `action=".../login"`, `name="email"`, `name="password"`, `autocomplete="email"`, `autocomplete="current-password"`, `name="remember"`, `data-auth-form`, `data-password-toggle`, `aria-label="Tampilkan kata sandi"`, link `password.request` dan `register`.
   - `test_invalid_credentials_show_error_summary_and_invalid_field_state`: buat user factory, `$this->followingRedirects()->post(route('login'), ['email' => $user->email, 'password' => 'salah'])`; lihat `Periksa kembali isian Anda.`, `role="alert"`, `aria-invalid="true"`.
2. Jangan mengubah `AuthenticationTest` atau tes lain.

**Edge case:** throttle key memakai email+IP; satu percobaan di tes ini aman. Jangan assert teks pesan validasi bahasa Inggris (locale dapat berubah); assert hanya heading/atribut.
**Kriteria selesai:** 3 tes baru lulus; total suite 137 passed.
**Verifikasi:** `php artisan test --filter=LoginPageFrontendTest` → `Tests: 3 passed`; `php artisan test` → `Tests: 137 passed`. **Risiko:** rendah.

### T8 — QA manual dan pembersihan (prasyarat: T7)
**File:** tidak ada perubahan kode.

**Langkah**
1. Jalankan `php artisan serve`; buka `http://127.0.0.1:8000/login`.
2. Cek lebar 320, 360, 390, 768, 1024, 1440 px; di console jalankan `document.documentElement.scrollWidth <= window.innerWidth` → harus `true`.
3. Tab-only: urutan fokus masuk akal, outline oranye terlihat; reveal bisa diaktifkan Enter/Space; checkbox bisa dicentang.
4. Emulasi `prefers-reduced-motion: reduce` di DevTools; tidak ada animasi masuk/transform.
5. Nonaktifkan JavaScript; form tetap bisa dikirim; tombol reveal tidak ada (jangan sampai ada tombol mati).
6. Cek Network: `auth.css` dan `auth.js` 200, tidak ada 404 gambar/aset; tidak ada request Vite/Tailwind.
7. Uji login customer dan admin memakai akun seeder; redirect harus `/` dan `/admin`.
8. `git diff --name-only` hanya menampilkan file dalam cakupan di T2–T7 (file detail produk yang sudah ada sebelumnya tidak boleh berubah).

**Edge case:** browser lama tanpa `clamp()`/grid tidak didukung; proyek storefront sudah memakai fitur modern, jadi target evergreen. Jika font Google diblokir, cek fallback tetap rapi.
**Kriteria selesai:** semua pemeriksaan lolos; tidak ada file di luar cakupan berubah.
**Verifikasi:** `git status --short` dan `git diff --name-only`. **Risiko:** rendah.

## 7. Pengujian Akhir

- **Normal:** `GET /login` 200; aset 200; login customer → `/`; login admin → `/admin`; tampilan dua kolom di ≥900 px dan satu kolom di bawahnya.
- **Gagal:** password salah → ringkasan error + field email `aria-invalid`; 5 percobaan salah → pesan throttle tetap tampil di ringkasan (teks server bahasa Inggris); CSRF kedaluwarsa → 419 framework (tidak diubah).
- **Batas:** 320 px dan 1440 px; zoom browser 200%; email 120 karakter; JS mati; `prefers-reduced-motion`; keyboard-only.
- **Regresi:** `php artisan test` → 137 passed; `AuthenticationTest` tetap lulus; halaman auth lain tidak berubah markup/layoutnya.
- **Performa:** hanya `base.css` + `auth.css` + `auth.js` baru; tanpa gambar baru; tanpa animasi loop; font satu stylesheet; JS `defer`. Angka Lighthouse BELUM DIVERIFIKASI dan bukan kriteria blokir.

## 8. Risiko dan Rollback

| Risiko | Dampak | Mitigasi |
|---|---|---|
| CSS `auth-` bertabrakan dengan CSS lain | Tampilan rusak | Semua class baru berprefix `auth-`; login tidak memuat CSS storefront/admin. |
| Layout baru tidak sengaja dipakai halaman lain | Halaman auth lain berubah | Hanya `auth/login.blade.php` yang `@extends('layouts.auth-login')`; `layouts/guest.blade.php` tidak disentuh. |
| JS mengganggu submit/password manager | Login gagal | Tanpa AJAX; field standar; tanpa JS form tetap berfungsi; reveal hanya mengubah `type`. |
| Pesan error tetap bahasa Inggris | Inkonsistensi copy | Diketahui; terjemahan global di luar cakupan (lihat bagian 9). |
| Animasi mengganggu aksesibilitas | Distraksi | Tanpa loop; `prefers-reduced-motion` mematikan semua animasi/transform. |
| Konflik dengan pekerjaan detail produk yang belum di-commit | Kehilangan pekerjaan | Jangan `git reset --hard`/`git checkout .`; rollback hanya file login secara spesifik. |

**Rollback:** hapus `resources/views/layouts/auth-login.blade.php`, `public/css/auth.css`, `public/js/auth.js`, `tests/Feature/Auth/LoginPageFrontendTest.php`; pulihkan hanya `resources/views/auth/login.blade.php` dengan `git checkout -- resources/views/auth/login.blade.php`. Tidak ada migration/DB yang perlu dibatalkan. Jangan commit kecuali diminta.

## 9. Asumsi dan Pertanyaan Terbuka

- Keputusan pengguna yang sudah dikunci: CSS/JS statis; split poster + form; layout khusus login; field email; motion halus.
- Pesan validasi/`auth.failed`/throttle tetap dari `resources/lang/en` dan `config/app.php` (`locale = en`). Jika ingin seluruh pesan Indonesia, buat plan terpisah untuk locale/terjemahan.
- Font dimuat dari Google Fonts (butuh jaringan). Self-host WOFF2 belum tersedia di repo; fallback font tetap dipakai.
- Target browser: evergreen (Chrome/Edge/Firefox/Safari modern). IE11 tidak didukung karena `clamp()`, custom properties, dan grid sudah dipakai storefront.
- Visual QA akhir dilakukan manual di browser; screenshot otomatis tidak tersedia — status "BELUM DIVERIFIKASI" sampai T8 dijalankan.
- `autofocus` pada email dipertahankan seperti perilaku saat ini; di mobile keyboard dapat langsung terbuka.
- Usulan di luar cakupan (jangan dikerjakan di plan ini): terapkan gaya yang sama ke register/forgot/reset/verify; terjemahan pesan auth; self-host font; tombol kembali ke halaman sebelumnya alih-alih beranda.
