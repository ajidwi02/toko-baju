# PLAN-08 — Redesign Halaman Daftar / Register (Retro Merch Store)

> Dokumen eksekusi untuk junior programmer / model AI kecil.
> Kerjakan task berurutan. Jangan improvisasi di luar dokumen.
> Jangan mengubah kode saat membaca rencana ini; task di bawah adalah pekerjaan implementasi terpisah.

## 1. Tujuan dan Hasil Akhir

Halaman `GET /register` menjadi halaman retro **"Kartu anggota"**: poster katalog berisi kartu anggota (kaos + kartu kertas + tiket kuning) di kiri dan slip **"Formulir pendaftaran"** di kanan, konsisten dengan identitas visual login (PLAN-01) namun memakai aset terpisah. Halaman responsif 320–1440 px, cepat dirender tanpa build tool/library, punya motion masuk satu rangkaian (CSS-only, total ±0,72 dtk, menghormati `prefers-reduced-motion`), serta enhancement JS progressive (dua tombol lihat/sembunyikan kata sandi, indikator kecocokan langsung, dan state submit) tanpa mengubah logika registrasi backend. Route, controller, validasi, database, halaman login, dan halaman auth lain tidak berubah.

## 2. Cakupan dan Non-Cakupan

**Termasuk**
- Tulis ulang `resources/views/auth/register.blade.php` (tanpa komponen Breeze/Tailwind/`@vite`).
- Layout khusus `resources/views/layouts/auth-register.blade.php` [BARU].
- CSS statis `public/css/register.css` [BARU].
- JS statis `public/js/register.js` [BARU] (ES5, progressive enhancement).
- Tes fitur `tests/Feature/Auth/RegisterPageFrontendTest.php` [BARU] (5 tes, termasuk harness Node untuk perilaku JS).
- Motion CSS, hover/focus, error/old input, reduced-motion, responsif 320–1440 px.

**TIDAK termasuk**
- Halaman lain: `/login` (PLAN-01), `/orders` (PLAN-07), forgot/reset/confirm/verify email, dashboard, katalog, keranjang, checkout, admin.
- Mengubah `resources/views/layouts/guest.blade.php`, `resources/views/layouts/auth-login.blade.php`, `public/css/auth.css`, `public/js/auth.js`, `public/css/base.css`, `public/css/storefront.css`, `public/js/retro.js`.
- Mengubah `routes/auth.php`, `app/Http/Controllers/Auth/RegisteredUserController.php`, `app/Models/User.php`, validasi backend, event/auto-login, migration, factory, seeder.
- Package baru (composer/npm), build tool, `@vite`, Alpine, AJAX, endpoint baru, captcha, verifikasi email, checkbox syarat & ketentuan, atau field form baru.
- Mengubah terjemahan/locale global; pesan validasi server tetap mengikuti locale aplikasi.

**Keputusan user yang sudah dikunci (jangan ditanyakan lagi)**
1. Target hanya `/register` (GET) dan `POST /register` tetap; sebutan `/orders` di brief adalah salah tulis.
2. Konsep visual **"Kartu anggota retro"**: split panel seperti login (poster kiri, slip formulir kanan; mobile bertumpuk).
3. **Aset khusus register** (`layouts/auth-register.blade.php`, `register.css`, `register.js`); login dan halaman auth lain tidak disentuh.
4. Copy UI **bahasa Indonesia**: `Nama`, `Email`, `Kata sandi`, `Ulangi kata sandi`, `Sudah punya akun? Masuk`, `Daftar`.
5. Enhancement JS: **dua tombol Lihat/Tutup** (password & konfirmasi), **indikator live** `Kata sandi cocok.` / `Kata sandi belum cocok.`, dan state submit `Mendaftarkan...`; form tetap berfungsi tanpa JS.

## 3. Kondisi Kode Saat Ini

- `routes/auth.php` (grup `middleware('guest')`): `GET /register` → `RegisteredUserController@create` (`register`), `POST /register` → `RegisteredUserController@store`. Guest middleware tidak diubah.
- `app/Http/Controllers/Auth/RegisteredUserController.php`:
  - `create()` mengembalikan `view('auth.register')`.
  - `store()` memvalidasi inline: `name` = `required|string|max:255`; `email` = `required|string|email|max:255|unique:users`; `password` = `required|confirmed|Rules\Password::defaults()` (tanpa konfigurasi khusus di repo → minimal 8 karakter). Lalu `User::create([... 'role' => UserRole::CUSTOMER])`, `event(new Registered($user))`, `Auth::login($user)`, `redirect('/')`.
- `resources/views/auth/register.blade.php` (59 baris) masih memakai `<x-guest-layout>`, `<x-auth-card>`, `<x-label>`, `<x-input>`, `<x-button>` Breeze dan utility Tailwind (`w-20 h-20`, `mb-4`, `block mt-1 w-full`, `flex items-center justify-end`, dll). Label masih Inggris (`Name`, `Email`, `Password`, `Confirm Password`, `Already registered?`, `Register`). Form sudah benar: `POST route('register')`, `@csrf`, field `name`, `email`, `password`, `password_confirmation`, link `route('login')`.
- `resources/views/layouts/guest.blade.php`: memakai `@vite(['resources/css/app.css', 'resources/js/app.js'])` yang tidak didukung Laravel 8.83 dan `public/build` tidak ada → halaman register polos/tak terdesign. **Jangan ubah file ini** (masih dipakai view auth lain).
- `resources/views/layouts/auth-login.blade.php`: layout khusus login (title default `Masuk — Toko Baju Online`, skip-link `Lompat ke formulir masuk`, memuat `css/base.css`, `css/auth.css`, `js/auth.js`). **Jangan pakai ulang/diubah**; register wajib punya layout sendiri.
- `public/css/auth.css` + `public/js/auth.js`: pola acuan (frame + poster + slip, field, alert, submit, keyframes, reduced-motion; JS IIFE ES5 password reveal + submit state). Semua selector login berprefix `.auth-`; **jangan disalin classnya** — register memakai prefix `.register-` dan file sendiri.
- `resources/views/auth/login.blade.php`: acuan struktur poster + slip; jangan diubah.
- `resources/views/products/_tee.blade.php`: partial SVG kaos; parameter `$tone` (`red|green|indigo|orange|yellow|silver`) dan `$class`; `aria-hidden="true"`. Dipakai untuk ilustrasi kartu anggota (`tone => 'red'`).
- `public/css/base.css`: token `--color-paper`, `--color-paper-light`, `--color-ink`, `--color-ink-soft`, `--color-label-dark`, `--color-label-text`, `--color-indigo-700`, `--color-accent-red/green/orange/yellow`, `--gradient-card`, `--font-display`, `--font-slab`, `--font-ui`, `--radius-label`, `--ease-out`, `--dur-fast`; `.skip-link`, `.grain` (`::after` z-index 1), `:focus-visible` outline oranye 3 px. Jangan ubah file ini.
- `tests/Feature/Auth/RegistrationTest.php` (2 tes, **jangan diubah**): `GET /register` 200; `POST /register` valid → user terautentikasi, redirect `/`, baris `users` dengan `role = customer`.
- `tests/Feature/Auth/LoginPageFrontendTest.php` (3 tes, **jangan diubah**): mengunci login memuat `css/auth.css`/`js/auth.js`; tes baru wajib memastikan login tidak memuat aset register.
- Baseline terverifikasi 2026-12-21: `php artisan test` = **176 passed**. Working tree kotor berisi pekerjaan PLAN-01..07 yang belum di-commit; `resources/views/auth/register.blade.php` bersih di git (aman di-rollback). Jangan reset/stash file di luar cakupan.
- Belum ada `public/css/register.css`, `public/js/register.js`, `resources/views/layouts/auth-register.blade.php`, `tests/Feature/Auth/RegisterPageFrontendTest.php`; belum ada class/selector `register-` di CSS/JS/view existing.
- Runtime: PHP 7.4.33 (tanpa `match`, `?->`, `str_contains`; di tes pakai `Str::contains`), Laravel 8.83, PHPUnit 9.5; Node 24 tersedia untuk `node --check` dan harness JS.

## 4. Keputusan Teknis dan Alasan

| Keputusan | Alasan |
|---|---|
| Target hanya `auth/register.blade.php` | Batasan scope; halaman auth lain punya masalah `@vite` masing-masing dan ditangani terpisah. |
| Konsep **"Kartu anggota"** dengan split poster + slip | Melanjutkan bahasa visual login/katalog; register terasa seperti pembuatan kartu anggota toko; mobile bertumpuk agar form mudah dijangkau. |
| Layout `auth-register` + `register.css` + `register.js` terpisah | Scope melarang perubahan halaman login; tidak ada risiko regresi `LoginPageFrontendTest`; prefiks `.register-` mencegah tabrakan. |
| Tanpa Vite/Tailwind/komponen Breeze | `@vite` rusak di Laravel 8.83; storefront sudah memakai CSS statis; tidak menambah package/build. |
| Grid 2 kolom di `min-width: 920px` dengan porsi slip lebih lebar (`0.92fr / 1.08fr`) | Form register punya 4 field + tombol; slip butuh ruang lebih dari poster agar tidak sempit di 920–1024 px. |
| Form hanya 4 field existing; tanpa checkbox syarat/ketentuan | Backend tidak memvalidasinya; menambah field/aturan di luar scope. |
| Label Indonesia + pesan validasi server tetap locale `en` | Konsisten dengan login retro berbahasa Indonesia; terjemahan validasi global di luar scope (lihat bagian 9). |
| Dua tombol reveal + indikator live kecocokan + state submit via JS ES5 | Meningkatkan UX tanpa mengubah kontrak POST; progressive enhancement: tombol reveal disembunyikan CSS sampai `.is-enhanced`, indikator lahir `hidden`, form tetap POST normal tanpa JS. |
| Tanpa JS untuk motion | Animasi cukup CSS keyframes satu rangkaian; hemat eksekusi, tidak ada loop, reduce-motion mudah dijamin. |
| Reuse partial `products._tee` + token `base.css` | Tanpa aset gambar baru (render cepat), konsisten dengan identitas retro. |
| Font Google sama dengan login (satu request stylesheet, `display=swap`) | Konsisten tipografi; browser dapat memakai cache yang sama jika pengguna berpindah login ↔ register. |

**Konsep visual:** Latar krem `--color-paper`, frame kertas terang bergaris tinta dengan bayangan offset. Poster kiri memakai `--gradient-card` + grain: stiker gelap `TOKO BAJU` dan stiker kertas `KARTU ANGGOTA`, sebuah **kartu anggota kertas** miring -3° berisi label `Kartu anggota`, nama contoh `Nama kamu di sini`, catatan `Berlaku selamanya`, kaos merah canted di sisi kanan, dan strip barcode CSS di bawah; di bawahnya tiket kuning `Daftar jadi anggota.`, paragraf ajakan di pita kertas, dan kaki poster dengan tautan kembali ke beranda. Slip kanan berbar gelap `Formulir pendaftaran` / `Toko Baju`, judul condensed besar `Buat akun baru`, form 4 field bergaris tinta dengan label slab uppercase, tombol oranye penuh `Daftar`, dan tautan `Sudah punya akun? Masuk`.

```
[ .register-page ]
  [ .register-frame (2 kolom >=920px) ]
  ┌───────────────────────────────┬──────────────────────────────────┐
  │ [TOKO BAJU]     [KARTU ANGGOTA]│ FORMULIR PENDAFTARAN  TOKO BAJU │ bar gelap
  ├───────────────────────────────┼──────────────────────────────────┤
  │        (gradient + grain)     │ Buat akun baru                   │
  │   ┌───────────────────────┐   │ Isi data diri dan kata sandi ... │
  │   │ KARTU ANGGOTA         │   │ [ringkasan error bila ada]       │
  │   │ Nama kamu di sini     │ 👕│ NAMA                             │
  │   │ Berlaku selamanya     │   │ [ input nama                 ]   │
  │   │ ▮▮▮▮▮▮▮▮▮▮▮▮▮▮▮▮   │   │ EMAIL                            │
  │   └───────────────────────┘   │ [ input email                ]   │
  │   ┌───────────────────────┐   │ KATA SANDI                       │
  │   │ Daftar jadi anggota.  │   │ [ input sandi        ][Lihat]    │
  │   └───────────────────────┘   │ Minimal 8 karakter.              │
  │  Simpan alamat, riwayat ...   │ ULANGI KATA SANDI                │
  │  Kartu anggota edisi web      │ [ input ulangi       ][Lihat]    │
  │  Kembali ke beranda           │ (Kata sandi belum cocok.)        │
  │                               │ [           DAFTAR           ]   │
  │                               │ Sudah punya akun? Masuk          │
  └───────────────────────────────┴──────────────────────────────────┘
```

**Copy final (jangan diganti tanpa alasan):**

| Elemen | Teks |
|---|---|
| `<title>` | `Daftar — Toko Baju Online` |
| Skip link | `Lompat ke formulir pendaftaran` |
| Stiker poster | `Toko Baju` / `Kartu anggota` |
| Kartu anggota | label `Kartu anggota`; nama `Nama kamu di sini`; catatan `Berlaku selamanya` |
| Tiket kuning | `Daftar jadi anggota.` |
| Paragraf poster | `Simpan alamat, riwayat pesanan, dan struk belanja kamu di satu kartu anggota.` |
| Kaki poster | `Kartu anggota edisi web` / `Kembali ke beranda` |
| Bar slip | `Formulir pendaftaran` / `Toko Baju` |
| H1 slip | `Buat akun baru` |
| Subjudul | `Isi data diri dan kata sandi untuk mulai belanja.` |
| Label field | `Nama`, `Email`, `Kata sandi`, `Ulangi kata sandi` |
| Hint password | `Minimal 8 karakter.` |
| Tombol reveal | `Lihat` / `Tutup`; `aria-label` `Tampilkan kata sandi` / `Sembunyikan kata sandi` |
| Indikator cocok | `Kata sandi cocok.` / `Kata sandi belum cocok.` |
| Tombol submit | `Daftar` → saat submit `Mendaftarkan...` |
| Link bawah | `Sudah punya akun?` + tautan `Masuk` → `route('login')` |
| Judul ringkasan error | `Periksa kembali isian Anda.` |

## 5. Kontrak

### 5.1 Database
Tidak ada perubahan skema/migration/seeder/factory. Registrasi tetap menulis `users` (`name`, `email`, `password` hash, `role = customer`) lewat controller existing.

### 5.2 Endpoint (tidak berubah)
| Method | URI | Nama route | Handler | Hasil |
|---|---|---|---|---|
| GET | `/register` | `register` | `RegisteredUserController@create` | 200 HTML (middleware `guest`; user login dialihkan framework seperti sebelumnya) |
| POST | `/register` | — | `RegisteredUserController@store` | 302 ke `/`; user baru terautentikasi |

Request `POST /register` (form-urlencoded): `_token` (CSRF), `name` (string, required, max 255), `email` (string, email, max 255, unique), `password` (string, required, confirmed, minimal 8), `password_confirmation` (string, harus sama dengan `password`).
Error: validasi gagal → redirect balik dengan error bag + old input (bukan JSON/422); CSRF gagal → 419 framework; tidak ada response/error baru.

### 5.3 Kontrak Aset & Isolasi
- `resources/views/layouts/auth-register.blade.php` memuat: Google Fonts (Barlow Condensed 500;600;700;800 + Roboto Slab 700, `display=swap`), `css/base.css`, `css/register.css`, dan `js/register.js` (`defer`).
- Halaman register **tidak boleh** memuat `css/auth.css`, `js/auth.js`, `css/storefront.css`, `js/retro.js`, `css/orders.css`, `@vite`, atau komponen Breeze.
- Halaman lain (khususnya `/login`) **tidak boleh** memuat `css/register.css` atau `js/register.js`; tidak ada file existing selain `resources/views/auth/register.blade.php` yang diubah.

### 5.4 Kontrak UI, Data Attribute, & Struktur Blade

**Aturan markup:** tanpa utility Tailwind/Breeze (`rounded-*`, `bg-white`, `text-gray-*`, `shadow-sm`, `min-w-full`, `space-y-*`, `w-20`, `min-h-screen`, `@vite`); tanpa inline CSS; tanpa `<x-guest-layout>`/`<x-auth-card>`/`<x-input>`/`<x-button>`; inline event JS tidak ada.

`resources/views/auth/register.blade.php` wajib mengikuti struktur berikut:

```blade
@extends('layouts.auth-register')

@section('title', 'Daftar — Toko Baju Online')

@section('content')
    @php
        $nameInvalid = $errors->has('name');
        $emailInvalid = $errors->has('email');
        $passwordInvalid = $errors->has('password');
        $confirmationInvalid = $errors->has('password_confirmation') || $passwordInvalid;
        $confirmationOwnError = $errors->has('password_confirmation');
    @endphp

    <section class="register-frame" aria-labelledby="register-title">
        <div class="register-poster grain">
            <div class="register-poster__head">
                <span class="register-poster__brand">Toko Baju</span>
                <span class="register-poster__edition">Kartu anggota</span>
            </div>

            <div class="register-poster__art">
                <div class="register-pass">
                    <div class="register-pass__copy">
                        <p class="register-pass__label">Kartu anggota</p>
                        <p class="register-pass__name">Nama kamu di sini</p>
                        <p class="register-pass__note">Berlaku selamanya</p>
                    </div>
                    @include('products._tee', ['tone' => 'red', 'class' => 'register-pass__tee'])
                    <span class="register-pass__stripe" aria-hidden="true"></span>
                </div>
            </div>

            <div class="register-poster__ticket">
                <p class="register-poster__title">Daftar jadi anggota.</p>
            </div>

            <p class="register-poster__copy">
                Simpan alamat, riwayat pesanan, dan struk belanja kamu di satu kartu anggota.
            </p>

            <div class="register-poster__foot">
                <span>Kartu anggota edisi web</span>
                <a class="register-back" href="{{ route('home') }}">Kembali ke beranda</a>
            </div>
        </div>

        <div class="register-slip">
            <div class="register-slip__head">
                <span class="register-slip__kicker">Formulir pendaftaran</span>
                <span class="register-slip__brand">Toko Baju</span>
            </div>

            <div class="register-slip__body">
                <h1 id="register-title" class="register-title">Buat akun baru</h1>
                <p class="register-subtitle">Isi data diri dan kata sandi untuk mulai belanja.</p>

                @if ($errors->any())
                    <div class="register-alert" role="alert">
                        <p class="register-alert__title">Periksa kembali isian Anda.</p>
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form id="register-form" class="register-form" method="POST" action="{{ route('register') }}" data-register-form>
                    @csrf

                    <div class="register-field">
                        <label class="register-field__label" for="name">Nama</label>
                        <input class="register-field__input"
                               id="name"
                               name="name"
                               type="text"
                               value="{{ old('name') }}"
                               required
                               autofocus
                               autocomplete="name"
                               @if ($nameInvalid) aria-invalid="true" aria-describedby="name-error" @endif>
                        @error('name')
                            <p class="register-field__error" id="name-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="register-field">
                        <label class="register-field__label" for="email">Email</label>
                        <input class="register-field__input"
                               id="email"
                               name="email"
                               type="email"
                               value="{{ old('email') }}"
                               required
                               autocomplete="email"
                               @if ($emailInvalid) aria-invalid="true" aria-describedby="email-error" @endif>
                        @error('email')
                            <p class="register-field__error" id="email-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="register-field">
                        <label class="register-field__label" for="password">Kata sandi</label>
                        <div class="register-field__control">
                            <input class="register-field__input"
                                   id="password"
                                   name="password"
                                   type="password"
                                   required
                                   autocomplete="new-password"
                                   aria-describedby="password-hint{{ $passwordInvalid ? ' password-error' : '' }}"
                                   @if ($passwordInvalid) aria-invalid="true" @endif>
                            <button class="register-field__reveal"
                                    type="button"
                                    data-password-toggle
                                    aria-controls="password"
                                    aria-pressed="false"
                                    aria-label="Tampilkan kata sandi">Lihat</button>
                        </div>
                        <p class="register-field__hint" id="password-hint">Minimal 8 karakter.</p>
                        @error('password')
                            <p class="register-field__error" id="password-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="register-field">
                        <label class="register-field__label" for="password_confirmation">Ulangi kata sandi</label>
                        <div class="register-field__control">
                            <input class="register-field__input"
                                   id="password_confirmation"
                                   name="password_confirmation"
                                   type="password"
                                   required
                                   autocomplete="new-password"
                                   @if ($confirmationInvalid) aria-invalid="true" @endif
                                   @if ($confirmationOwnError) aria-describedby="password_confirmation-error" @endif>
                            <button class="register-field__reveal"
                                    type="button"
                                    data-password-toggle
                                    aria-controls="password_confirmation"
                                    aria-pressed="false"
                                    aria-label="Tampilkan kata sandi">Lihat</button>
                        </div>
                        <p class="register-match" data-password-match role="status" aria-live="polite" hidden></p>
                        @error('password_confirmation')
                            <p class="register-field__error" id="password_confirmation-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="register-actions">
                        <button class="register-submit" type="submit" data-submit>Daftar</button>
                    </div>
                </form>

                <div class="register-links">
                    <span>Sudah punya akun?</span>
                    <a href="{{ route('login') }}">Masuk</a>
                </div>
            </div>
        </div>
    </section>
@endsection
```

**Kontrak layout (`resources/views/layouts/auth-register.blade.php`):**
- HTML mandiri: `lang="{{ str_replace('_', '-', app()->getLocale()) }}"`, meta charset/viewport/CSRF, `<title>@yield('title', 'Daftar — Toko Baju Online')</title>`.
- Google Fonts: `preconnect` ke `fonts.googleapis.com` dan `fonts.gstatic.com` (`crossorigin`), lalu `https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@500;600;700;800&family=Roboto+Slab:wght@700&display=swap`.
- Muat `css/base.css` lalu `css/register.css`.
- `<body class="register-body">`; skip link `<a class="skip-link" href="#register-form">Lompat ke formulir pendaftaran</a>`; `<main class="register-page">@yield('content')</main>`; `<script src="{{ asset('js/register.js') }}" defer></script>` sebelum `</body>`. Tanpa `@stack`/`@vite`.

**Spesifikasi CSS (`public/css/register.css`) — nilai wajib:**
Semua selector diawali `.register-`; hanya token `base.css`, `rgba(27, 27, 27, ...)`, `rgba(0, 0, 0, ...)`, dan `transparent`; tanpa hex mentah, `@import`, `overflow-x`, `!important`, `@media print`, `infinite`, `backdrop-filter`, `parallax`, atau `white` (kata mandiri; `white-space` boleh). Semua anak grid/flex `min-width: 0`; teks panjang `overflow-wrap: anywhere`.

| Area / selector | Aturan |
|---|---|
| `.register-body` | `min-height: 100vh; background: var(--color-paper);` |
| `.register-page` | `display: grid; place-items: center; min-height: 100vh; padding: clamp(16px, 4vw, 48px) 16px;` |
| `.register-frame` | `display: grid; grid-template-columns: minmax(0, 1fr); width: 100%; max-width: 1120px; border: 2px solid var(--color-ink); background: var(--color-paper-light); box-shadow: 8px 8px 0 var(--color-ink);` `@media (min-width: 920px)`: `grid-template-columns: minmax(0, 0.92fr) minmax(0, 1.08fr);` |
| `.register-poster` | `--register-poster-pad: clamp(24px, 4vw, 44px); position: relative; display: flex; flex-direction: column; min-width: 0; min-height: 300px; padding: var(--register-poster-pad); overflow: hidden; background: var(--gradient-card);` `.register-poster > * { position: relative; z-index: 2; }` `@media (min-width: 920px)`: `min-height: 100%;` `@media (max-width: 919px)`: `min-height: 280px;` |
| `__head`, `__brand`, `__edition` | head: flex wrap align center gap 8px. brand & edition: `display: inline-flex; align-items: center; padding: 6px 9px; border-radius: var(--radius-label); font: 700 11px/1 var(--font-display); text-transform: uppercase; letter-spacing: 0.12em;`. brand: bg label-dark, color label-text. edition: `margin-left: auto; background: var(--color-paper-light); color: var(--color-ink); font-size: 10px; letter-spacing: 0.16em;`. |
| `__art` | `flex: 1 1 auto; display: grid; place-items: center; min-width: 0; padding: clamp(16px, 3vw, 28px) 0;}` |
| `.register-pass` | `display: grid; grid-template-columns: minmax(0, 1fr) auto; align-items: center; gap: 10px; width: 100%; max-width: 380px; min-width: 0; padding: clamp(12px, 2vw, 18px); border: 2px solid var(--color-ink); background: var(--color-paper-light); box-shadow: 6px 6px 0 var(--color-ink); transform: rotate(-3deg); overflow-wrap: anywhere;` `__copy`: `min-width: 0;` `__label`: `color: var(--color-ink-soft); font: 700 10px/1 var(--font-slab); text-transform: uppercase; letter-spacing: 0.16em;` `__name`: `margin-top: 5px; color: var(--color-ink); font: 800 clamp(22px, 3vw, 32px)/0.95 var(--font-display); text-transform: uppercase; letter-spacing: 0.01em; overflow-wrap: anywhere;` `__note`: `margin-top: 5px; color: var(--color-ink-soft); font: 600 11px/1.35 var(--font-ui);` `__tee`: `width: clamp(64px, 28%, 112px); height: auto; flex: none; transform: rotate(4deg); pointer-events: none; filter: drop-shadow(0 8px 10px rgba(0, 0, 0, 0.24));` `__stripe`: `grid-column: 1 / -1; height: 10px; border-top: 2px solid var(--color-ink); background: repeating-linear-gradient(90deg, var(--color-ink) 0 2px, transparent 2px 6px);` |
| `__ticket`, `__title` | ticket: `align-self: flex-start; width: fit-content; max-width: 100%; margin-top: 18px; padding: 14px 16px; border: 2px solid var(--color-ink); background: var(--color-accent-yellow); box-shadow: 5px 5px 0 var(--color-ink);`. title: `color: var(--color-ink); font: 800 clamp(36px, 4.8vw, 60px)/0.9 var(--font-display); text-transform: uppercase; letter-spacing: 0.005em; overflow-wrap: anywhere;` mobile (`max-width: 919px`): `font-size: clamp(32px, 8.5vw, 50px);` |
| `__copy`, `__foot`, `.register-back` | copy: `margin: 18px calc(var(--register-poster-pad) * -1) 0; padding: 16px var(--register-poster-pad) 0; background: var(--color-paper); color: var(--color-ink-soft); font: 500 14.5px/1.45 var(--font-ui); overflow-wrap: anywhere;`. foot: `display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px 16px; margin: 0 calc(var(--register-poster-pad) * -1); padding: 10px var(--register-poster-pad) 16px; background: var(--color-paper); color: var(--color-ink-soft); font: 500 12px/1.4 var(--font-ui);`. `.register-back`: `display: inline-flex; align-items: center; min-height: 44px; color: var(--color-ink); font: 700 12px/1 var(--font-display); text-transform: uppercase; letter-spacing: 0.08em; text-decoration: underline; text-underline-offset: 3px;` hover color `--color-accent-red`. |
| `.register-slip` | `display: flex; flex-direction: column; min-width: 0; border-top: 2px solid var(--color-ink); background: var(--color-paper-light);` `@media (min-width: 920px)`: `border-top: 0; border-left: 2px solid var(--color-ink);` |
| `__head`, `__kicker`, `__brand` | head: flex align center space-between gap 12px; padding 10px 16px; background label-dark; color label-text; `transform-origin: left center;`. kicker: color accent-yellow; font 700 10px/1 slab; uppercase; tracking .18em. brand: font 700 11px/1 display; uppercase; tracking .16em. |
| `__body`, `.register-title`, `.register-subtitle` | body: `padding: clamp(24px, 4vw, 44px);` title: `color: var(--color-ink); font: 800 clamp(34px, 4vw, 52px)/0.95 var(--font-display); text-transform: uppercase; letter-spacing: 0.005em; overflow-wrap: anywhere;` subtitle: `margin-top: 8px; color: var(--color-ink-soft); font: 500 14.5px/1.45 var(--font-ui);` |
| `.register-alert` | `margin-top: 18px; padding: 12px 14px; border: 2px solid var(--color-ink); border-left: 8px solid var(--color-accent-red); background: var(--color-paper); font: 500 14px/1.45 var(--font-ui); overflow-wrap: anywhere;` `__title`: font 700 13px/1.2 display; uppercase; tracking .08em; `ul`: margin-top 6px; padding-left 18px; list-style disc. |
| `.register-form`, `.register-field` | form: `margin-top: 22px;` field: `min-width: 0;` `.register-form .register-field { margin-top: 16px; }` `.register-form .register-field:first-of-type { margin-top: 18px; }` `__label`: `display: block; margin-bottom: 6px; color: var(--color-ink-soft); font: 700 10px/1 var(--font-slab); text-transform: uppercase; letter-spacing: 0.16em;` `__control`: `position: relative;` |
| `.register-field__input` | `display: block; width: 100%; min-height: 50px; padding: 12px 14px; border: 2px solid var(--color-ink); border-radius: 0; background: var(--color-paper); color: var(--color-ink); font: 500 16px/1.4 var(--font-ui); transition: box-shadow var(--dur-fast) var(--ease-out);` focus: `border-color: var(--color-ink); box-shadow: 4px 4px 0 var(--color-accent-yellow);` invalid: `border-color: var(--color-accent-red);` `.register-form.is-enhanced .register-field__control .register-field__input { padding-right: 86px; }` |
| `.register-field__reveal` | `position: absolute; top: 50%; right: 6px; display: none; align-items: center; justify-content: center; min-width: 64px; min-height: 36px; padding: 0 8px; border: 2px solid var(--color-ink); border-radius: 0; background: var(--color-paper-light); color: var(--color-ink); font: 700 11px/1 var(--font-display); text-transform: uppercase; letter-spacing: 0.08em; transform: translateY(-50%); transition: background-color var(--dur-fast) var(--ease-out);` hover: background accent-yellow; `.register-form.is-enhanced .register-field__reveal { display: inline-flex; }` |
| `__hint`, `__error`, `.register-match` | hint: `margin-top: 6px; color: var(--color-ink-soft); font: 500 12.5px/1.4 var(--font-ui);` error: `margin-top: 6px; color: var(--color-accent-red); font: 500 13px/1.35 var(--font-ui); overflow-wrap: anywhere;` match: `margin-top: 6px; padding-left: 10px; border-left: 4px solid var(--color-ink-soft); font: 600 12.5px/1.4 var(--font-ui); overflow-wrap: anywhere;` `.register-match[hidden] { display: none; }` `.register-match[data-state="match"] { color: var(--color-accent-green); border-left-color: var(--color-accent-green); }` `.register-match[data-state="mismatch"] { color: var(--color-accent-red); border-left-color: var(--color-accent-red); }` |
| `.register-actions`, `.register-submit` | actions: `margin-top: 18px;` submit: `display: inline-flex; align-items: center; justify-content: center; width: 100%; min-height: 52px; padding: 13px 20px; border: 2px solid var(--color-ink); border-radius: 0; background: var(--color-accent-orange); color: var(--color-ink); box-shadow: 4px 4px 0 var(--color-ink); font: 700 16px/1 var(--font-display); text-transform: uppercase; letter-spacing: 0.1em; transition: transform var(--dur-fast) var(--ease-out), box-shadow var(--dur-fast) var(--ease-out);` `@media (hover: hover)`: hover `transform: translate(-1px, -1px); box-shadow: 6px 6px 0 var(--color-ink);`; active `transform: translate(1px, 1px); box-shadow: 2px 2px 0 var(--color-ink);`; disabled & `.is-submitting`: `opacity: 0.75; cursor: progress;` |
| `.register-links` | `display: flex; flex-wrap: wrap; align-items: center; gap: 6px 8px; margin-top: 18px; padding-top: 10px; border-top: 2px dashed rgba(27, 27, 27, 0.35); color: var(--color-ink-soft); font: 500 13px/1.4 var(--font-ui);` `a`: `display: inline-flex; align-items: center; min-height: 44px; color: var(--color-ink); font-weight: 700; text-decoration: underline; text-underline-offset: 3px;` hover color accent-red. |

**Spesifikasi motion (wajib; CSS-only; total selesai ±0,72 dtk; tanpa loop):** tepat **6 keyframe**; hanya `transform`/`opacity`; memakai `var(--ease-out)`.

| Elemen | Animasi | Durasi / delay (fill `both`) |
|---|---|---|
| `.register-frame` | `register-frame-in`: opacity 0 + translateY(10px) → opacity 1, transform none | 320 ms / 0 |
| `.register-poster__head` | `register-fade-in`: opacity 0 → 1 | 240 ms / 70 ms |
| `.register-poster__art` | `register-drop-in`: opacity 0 + translateY(-12px) → opacity 1, transform none | 420 ms / 120 ms |
| `.register-poster__ticket` | `register-tag-in`: opacity 0 + translateY(8px) rotate(-2deg) → opacity 1, transform none | 380 ms / 220 ms |
| `.register-slip__head` | `register-bar-in`: scaleX(0) → scaleX(1), origin kiri | 340 ms / 260 ms |
| `.register-slip__body` | `register-rise-in`: opacity 0 + translateY(12px) → opacity 1, transform none | 400 ms / 320 ms |

Blok **terakhir** file adalah satu `@media (prefers-reduced-motion: reduce)`:

```css
@media (prefers-reduced-motion: reduce) {
  .register-frame,
  .register-poster__head,
  .register-poster__art,
  .register-poster__ticket,
  .register-slip__head,
  .register-slip__body {
    animation: none;
  }

  .register-field__input,
  .register-field__reveal,
  .register-submit {
    transition: none;
  }

  .register-pass,
  .register-pass__tee,
  .register-field__reveal,
  .register-submit:hover,
  .register-submit:active {
    transform: none;
  }
}
```

> Catatan: selector kaos adalah `.register-pass__tee`. Jangan menambah selector lain di luar prefix `.register-`.

### 5.5 Kontrak JS (`public/js/register.js`)
- IIFE ES5 `(function () { "use strict"; ... })();`; tanpa `=>`, `const`, `let`, `fetch(`, `XMLHttpRequest`, `console.`, `innerHTML`, library, atau AJAX. `defer` di layout.
- Cari `document.querySelector("[data-register-form]")`; jika tidak ada → `return` tanpa error.
- Tambah class `is-enhanced` pada form (membuka tampilan tombol reveal via CSS).
- Ambil semua `[data-password-toggle]` dengan `form.querySelectorAll`; iterasi wajib memakai `Array.prototype.forEach.call(toggles, function (toggle) { ... })` (hindari bug closure `var` di loop `for`).
  - Saat klik: target = `document.getElementById(toggle.getAttribute("aria-controls"))`; jika tidak ada → return. Flip `target.type` antara `"password"` dan `"text"`; set `aria-pressed` `"true"`/`"false"`; set `aria-label` `"Sembunyikan kata sandi"`/`"Tampilkan kata sandi"`; set `textContent` `"Tutup"`/`"Lihat"`. Jangan mengubah value/fokus.
- Live match: ambil `document.getElementById("password")`, `document.getElementById("password_confirmation")`, dan `form.querySelector("[data-password-match]")`; pasang listener `input` di kedua input bila ketiganya ada.
  - Jika `confirmation.value === ""` → `match.hidden = true; match.textContent = ""; match.removeAttribute("data-state");`
  - Selain itu → `match.hidden = false`; `data-state` = `"match"` jika `password.value === confirmation.value`, selain itu `"mismatch"`; teks `"Kata sandi cocok."` / `"Kata sandi belum cocok."`.
- Submit: `form.querySelector("[data-submit]")`; simpan `submitLabel = submit.textContent`. Pada `submit` form: jika sudah `.is-submitting` → `event.preventDefault(); return;`; jika belum → tambah `is-submitting`, set `aria-busy="true"`, `submit.disabled = true`, `submit.textContent = "Mendaftarkan..."`. Tidak memblokir submit pertama; server tetap memvalidasi (termasuk ketidakcocokan password).
- `window.addEventListener("pageshow", ...)`: hanya bila `event.persisted` → hapus `is-submitting`, hapus `aria-busy`, `submit.disabled = false`, kembalikan `submit.textContent = submitLabel`.

```js
(function () {
  "use strict";

  var form = document.querySelector("[data-register-form]");
  if (!form) {
    return;
  }

  form.classList.add("is-enhanced");

  var toggles = form.querySelectorAll("[data-password-toggle]");
  Array.prototype.forEach.call(toggles, function (toggle) {
    toggle.addEventListener("click", function () {
      var inputId = toggle.getAttribute("aria-controls");
      var input = inputId ? document.getElementById(inputId) : null;
      if (!input) {
        return;
      }

      var isVisible = input.type === "text";
      input.type = isVisible ? "password" : "text";
      toggle.setAttribute("aria-pressed", isVisible ? "false" : "true");
      toggle.setAttribute("aria-label", isVisible ? "Tampilkan kata sandi" : "Sembunyikan kata sandi");
      toggle.textContent = isVisible ? "Lihat" : "Tutup";
    });
  });

  var password = document.getElementById("password");
  var confirmation = document.getElementById("password_confirmation");
  var match = form.querySelector("[data-password-match]");

  function updateMatch() {
    if (!match || !password || !confirmation) {
      return;
    }

    if (confirmation.value === "") {
      match.hidden = true;
      match.textContent = "";
      match.removeAttribute("data-state");
      return;
    }

    var matches = password.value === confirmation.value;
    match.hidden = false;
    match.setAttribute("data-state", matches ? "match" : "mismatch");
    match.textContent = matches ? "Kata sandi cocok." : "Kata sandi belum cocok.";
  }

  if (password && confirmation && match) {
    password.addEventListener("input", updateMatch);
    confirmation.addEventListener("input", updateMatch);
  }

  var submit = form.querySelector("[data-submit]");
  var submitLabel = submit ? submit.textContent : "";

  form.addEventListener("submit", function (event) {
    if (!submit) {
      return;
    }

    if (form.classList.contains("is-submitting")) {
      event.preventDefault();
      return;
    }

    form.classList.add("is-submitting");
    form.setAttribute("aria-busy", "true");
    submit.disabled = true;
    submit.textContent = "Mendaftarkan...";
  });

  window.addEventListener("pageshow", function (event) {
    if (!event.persisted) {
      return;
    }

    form.classList.remove("is-submitting");
    form.removeAttribute("aria-busy");

    if (submit) {
      submit.disabled = false;
      submit.textContent = submitLabel;
    }
  });
})();
```

## 6. Daftar Task

### T1 — Preflight (prasyarat: tidak ada)
**File:** tidak ada perubahan.

**Langkah**
1. `git status --short`; catat file kotor existing (PLAN-01..07). Jangan menyentuh, stash, atau reset.
2. `php artisan test`; catat baseline. Harapkan **176 passed**; jika merah/berbeda, catat angka aktual dan berhenti bila ada tes merah.
3. Baca ulang `routes/auth.php`, `app/Http/Controllers/Auth/RegisteredUserController.php`, `resources/views/auth/register.blade.php`, `resources/views/auth/login.blade.php`, `resources/views/layouts/auth-login.blade.php`, `public/css/auth.css`, `public/js/auth.js`, `resources/views/layouts/guest.blade.php`, `public/css/base.css`, `resources/views/products/_tee.blade.php`, `tests/Feature/Auth/RegistrationTest.php`, `tests/Feature/Auth/LoginPageFrontendTest.php`, `plans/design-spec-retro-merch-store.md` bagian 9–13.
4. Pastikan `public/css/register.css`, `public/js/register.js`, `resources/views/layouts/auth-register.blade.php`, `tests/Feature/Auth/RegisterPageFrontendTest.php` belum ada dan tidak ada selector `.register-` di aset existing.

**Edge case:** baseline berbeda → pakai angka aktual; jangan mengubah tes lama.
**Kriteria selesai:** baseline tercatat; tidak ada file berubah.
**Verifikasi:** `php artisan test` → `Tests: 176 passed`.
**Risiko:** rendah.

### T2 — Layout khusus register (prasyarat: T1)
**File:** `resources/views/layouts/auth-register.blade.php` [BARU].

**Langkah**
1. Tulis layout sesuai Kontrak layout (§5.4): title default `Daftar — Toko Baju Online`, meta, Google Fonts, `css/base.css`, `css/register.css`.
2. Body `register-body`; skip link ke `#register-form`; `<main class="register-page">@yield('content')</main>`; script `js/register.js` defer.
3. Jangan muat `auth.css`, `auth.js`, `storefront.css`, `retro.js`, `@vite`, atau `@stack`.

**Edge case:** font Google gagal dimuat → fallback `Arial Narrow`/`Georgia`/system UI dari token tetap rapi; jangan menambah font lokal.
**Kriteria selesai:** file ada; hanya dua CSS dan satu JS yang dirujuk; tidak ada `@vite`.
**Verifikasi:** `Test-Path resources\views\layouts\auth-register.blade.php` → `True`; `Select-String -Path resources\views\layouts\auth-register.blade.php -Pattern 'css/register\.css|js/register\.js|@vite'` → menemukan `register.css` dan `register.js`, tidak menemukan `@vite`.
**Risiko:** rendah.

### T3 — CSS kerangka + poster kartu anggota (prasyarat: T2)
**File:** `public/css/register.css` [BARU] (bagian 1).

**Langkah**
1. Buat file dengan komentar pembuka `/* Halaman daftar - kerangka + poster kartu anggota */`.
2. Implementasikan persis tabel CSS §5.4 untuk `.register-body`, `.register-page`, `.register-frame` (+ media 920px), `.register-poster` (+ anak langsung), `__head`, `__brand`, `__edition`, `__art`, `.register-pass` (+ `__copy`, `__label`, `__name`, `__note`, `__tee`, `__stripe`), `.register-poster__ticket`, `__title` (+ media 919px), `__copy`, `__foot`, `.register-back`.
3. Jangan menulis slip/form/motion di task ini.

**Edge case:** 320 px: kartu anggota muat (grid `minmax(0, 1fr) auto`, tee min 64 px, teks wrap); tiket kuning tidak melebar keluar poster; `.grain` (z-index 1) di bawah konten poster (z-index 2); tanpa `overflow-x: hidden`; jangan memakai hex mentah.
**Kriteria selesai:** CSS bagian 1 valid; semua selector berprefix `.register-`.
**Verifikasi:** `Select-String -Path public\css\register.css -Pattern '#[0-9A-Fa-f]{3,8}\b|overflow-x|@import|!important'` → tidak ada hasil; jumlah `{` = jumlah `}`; `Select-String -Path public\css\register.css -Pattern '^\.register-frame \{|^\.register-poster \{|^\.register-pass \{'` → tiga hasil; `Select-String ... 'min-width: 920px'` → ditemukan.
**Risiko:** sedang.

### T4 — CSS slip form, field, state, tombol (prasyarat: T3)
**File:** `public/css/register.css` (lanjutan).

**Langkah**
1. Tambahkan komentar `/* Slip formulir, field, state, tombol */`.
2. Implementasikan persis tabel CSS §5.4 untuk `.register-slip` (+ `__head`, `__kicker`, `__brand`, `__body`, media 920px), `.register-title`, `.register-subtitle`, `.register-alert` (+ `__title`, `ul`), `.register-form`, `.register-field` (+ `__label`, `__control`, `__input`, `__reveal`, `__hint`, `__error`), `.register-match` (+ `[hidden]`, `[data-state]`), `.register-actions`, `.register-submit` (+ hover/active/disabled/is-submitting), `.register-links` (+ `a`).
3. Pastikan `.register-field__reveal` default `display: none` dan hanya tampil dengan `.register-form.is-enhanced`; input di dalam `.register-field__control` mendapat `padding-right: 86px` saat `.is-enhanced`; `.register-match[hidden] { display: none; }` ada.
4. Jangan menulis keyframe/animasi/reduced-motion di task ini.

**Edge case:** 320 px: dua tombol reveal tidak menimpa teks (padding kanan 86 px); label/error panjang wrap; ringkasan error panjang tidak overflow; checkbox tidak ada; tombol submit tetap 100% dan min 52 px; fokus keyboard memakai outline global `base.css`.
**Kriteria selesai:** seluruh selector slip/form/state ada; tanpa hex/`overflow-x`/`@import`/`!important`; warna state tidak menjadi satu-satunya penanda (teks match/error selalu ada).
**Verifikasi:** `Select-String -Path public\css\register.css -Pattern '#[0-9A-Fa-f]{3,8}\b|overflow-x|@import|!important'` → tidak ada hasil; jumlah `{` = `}`; `Select-String ... 'register-field__reveal|register-match\[hidden\]|is-enhanced|register-submit'` → ditemukan.
**Risiko:** sedang.

### T5 — Motion CSS + `prefers-reduced-motion` (prasyarat: T4)
**File:** `public/css/register.css` (akhir file).

**Langkah**
1. Tambahkan komentar `/* Motion + reduced-motion */`.
2. Pasang 6 animasi sesuai tabel Motion §5.4 dan tulis 6 keyframe: `register-frame-in`, `register-fade-in`, `register-drop-in`, `register-tag-in`, `register-bar-in`, `register-rise-in`.
3. Jadikan blok `@media (prefers-reduced-motion: reduce)` §5.4 (dengan selector kaos yang benar `.register-pass__tee`) sebagai blok **terakhir** file.

**Edge case:** animasi kartu anggota dipasang di wrapper `.register-poster__art` (bukan `.register-pass`) agar `transform: rotate(-3deg)` statis kartu tidak tertimpa `fill-mode: both`; reduced motion menghapus animasi + transform statis kartu/kaos/tombol; focus outline tetap; tanpa `infinite`/`backdrop-filter`/parallax.
**Kriteria selesai:** tepat 6 keyframe `register-*`; tepat 1 blok reduced-motion di akhir; hanya transform/opacity dianimasikan.
**Verifikasi:** `Select-String -Path public\css\register.css -Pattern '@keyframes\s+register-'` → 6 hasil; `Select-String ... 'prefers-reduced-motion'` → 1 hasil dan berada di akhir file; `Select-String ... 'infinite|backdrop-filter|parallax'` → tidak ada hasil; regex terlarang hex/overflow-x/@import/!important → tidak ada hasil.
**Risiko:** sedang.

### T6 — Tulis ulang view register (prasyarat: T2–T5)
**File:** `resources/views/auth/register.blade.php` (ganti seluruh isi).

**Langkah**
1. Ganti seluruh isi dengan struktur Blade §5.4 (copy final persis; tanpa komponen Breeze/Tailwind/`@vite`; tanpa `@push`).
2. Pastikan form memiliki `id="register-form"`, `data-register-form`, `method="POST"`, `action="{{ route('register') }}"`, `@csrf`; dua tombol `data-password-toggle` dengan `aria-controls` masing-masing; `[data-password-match]` `hidden`; tombol `data-submit`.
3. Pastikan `old('name')`, `old('email')` terisi ulang saat error; input password tidak pernah mengisi value; error summary `role="alert"` + semua `$errors->all()`; `aria-invalid` dan `aria-describedby` sesuai skeleton.

**Edge case:** `password` error dari aturan `confirmed` masuk ke error bag `password` (bukan `password_confirmation`) → tanda invalid dipasang di kedua input password via `$confirmationInvalid`; error-nya tampil di bawah field Kata sandi. Email duplikat + password mismatch tampil di ringkasan error; pesan validasi tetap bahasa Inggris (jangan diterjemahkan di view).
**Kriteria selesai:** halaman register merender struktur kartu anggota; tidak ada markup Breeze/Tailwind; kontrak atribut lengkap; `RegistrationTest` dan `LoginPageFrontendTest` tetap hijau.
**Verifikasi:** `php artisan test --filter=RegistrationTest` → `Tests: 2 passed`; `php artisan test --filter=LoginPageFrontendTest` → `Tests: 3 passed`; `Select-String -Path resources\views\auth\register.blade.php -Pattern 'x-guest-layout|x-auth-card|x-input|x-label|x-button|@vite|rounded-|bg-white|text-gray-|shadow-sm|min-w-full|min-h-screen|auth-poster|auth-slip|Already registered'` → tidak ada hasil; `Select-String ... 'register-pass__tee|data-register-form|data-password-toggle|data-password-match|css/register\.css'` → ditemukan.
**Risiko:** sedang.

### T7 — JS progressive enhancement register (prasyarat: T6)
**File:** `public/js/register.js` [BARU].

**Langkah**
1. Tulis IIFE ES5 sesuai §5.5 (tanpa `=>`/`const`/`let`/library/`console`/AJAX).
2. Pastikan iterasi toggle memakai `Array.prototype.forEach.call(toggles, ...)`; reveal per target `aria-controls`; live match hanya tampil bila konfirmasi tidak kosong; submit pertama tidak diblokir, submit kedua dicegah; reset state saat `pageshow` dengan `event.persisted`.

**Edge case:** form/elemen tidak ditemukan → berhenti tanpa error; `confirmation` kosong → indikator tersembunyi; password manager/autofill memicu event `input` → indikator ikut menyesuaikan; tanpa JS form tetap POST normal dan tombol reveal/indikator tidak tampil; validasi HTML5 tetap berjalan sebelum `submit`.
**Kriteria selesai:** `node --check` lolos; perilaku reveal, match, submit, pageshow sesuai kontrak; tidak ada error console.
**Verifikasi:** `node --check public\js\register.js` → exit 0 tanpa output; `Select-String -Path public\js\register.js -Pattern '=>|const |let |fetch\(|XMLHttpRequest|console\.|innerHTML'` → tidak ada hasil; `Select-String ... 'data-register-form|data-password-toggle|data-password-match|Mendaftarkan|pageshow|is-submitting'` → ditemukan.
**Risiko:** sedang.

### T8 — Tes fitur halaman register (prasyarat: T6, T7)
**File:** `tests/Feature/Auth/RegisterPageFrontendTest.php` [BARU].

**Langkah**
1. Namespace `Tests\Feature\Auth`; `use RefreshDatabase;`; import `App\Models\User`, `Symfony\Component\Process\Process`.
2. Tulis **5 tes**:
   - `test_register_page_uses_dedicated_retro_layout_and_assets`: `GET /register` 200; lihat `css/base.css`, `css/register.css`, `js/register.js`, `register-frame`, `register-poster`, `register-slip`, `register-pass`, `register-pass__tee`, `Kartu anggota`, `Formulir pendaftaran`, `Daftar jadi anggota.`, `Buat akun baru`; tidak lihat `@vite` (literal), `min-h-screen`, `css/auth.css`, `js/auth.js`, `css/orders.css`, `Already registered?`. Lalu `GET /login` → `assertOk`, `assertDontSee('css/register.css')`, `assertDontSee('js/register.js')`, `assertSee('Nota masuk')` (login tetap utuh).
   - `test_register_form_keeps_auth_contract_and_accessibility_attributes`: `GET /register`; lihat `method="POST"`, `action="'.e(route('register')).'"`, `name="_token"`, `name="name"`, `name="email"`, `name="password"`, `name="password_confirmation"`, `autocomplete="name"`, `autocomplete="email"`, `autocomplete="new-password"`, `id="register-form"`, `data-register-form`, `data-submit`, `data-password-match`, `href="'.e(route('login')).'"`, `href="'.e(route('home')).'"`, label teks `Nama`, `Email`, `Kata sandi`, `Ulangi kata sandi`, `Sudah punya akun?`, `Masuk`, `Daftar`; `assertSame(2, substr_count($html, 'data-password-toggle'))`, `assertSame(2, substr_count($html, 'aria-label="Tampilkan kata sandi"'))`, lihat `aria-controls="password"` dan `aria-controls="password_confirmation"`; `assertDontSee('Periksa kembali isian Anda.')` pada GET bersih.
   - `test_register_validation_errors_show_summary_old_input_and_invalid_state`: buat `User::factory()->create(['email' => 'terdaftar@example.com'])`; `from(route('register'))->followingRedirects()->post(route('register'), ['name' => 'Calon Anggota', 'email' => 'terdaftar@example.com', 'password' => 'rahasia123', 'password_confirmation' => 'beda12345'])`; `assertOk()`, lihat `Periksa kembali isian Anda.`, `role="alert"`, `value="Calon Anggota"` (raw), `value="terdaftar@example.com"` (raw), `id="email-error"`, `id="password-error"`; `assertSee('aria-invalid="true"', false)`; `assertDontSee('rahasia123')` dan `assertDontSee('beda12345')`. Jangan assert teks pesan validasi bahasa Inggris.
   - `test_register_assets_follow_static_retro_rules`: baca `public/css/register.css` dan `public/js/register.js`; hapus komentar CSS; assert tanpa hex `/#[0-9A-Fa-f]{3,8}\b/`, `@import`, `overflow-x`, `!important`, `white` mandiri via `/(?<![\w-])white(?![\w-])/`, `@media print`, `infinite`, `backdrop-filter`, `parallax`; jumlah `{` = `}`; tepat 6 `@keyframes register-` dengan nama `register-frame-in`, `register-fade-in`, `register-drop-in`, `register-tag-in`, `register-bar-in`, `register-rise-in`; tepat 1 `prefers-reduced-motion` dan regex `/@media \(prefers-reduced-motion: reduce\)\s*\{.*\}\s*$/s` cocok; blok reduced memuat `animation: none;`, `transition:`, `transform: none;`; semua selector dari `preg_match_all('/([^{}]+)\{/', $css, ...)` (lewati prelude `@...` dan `from`/`to`) diawali `.register-`; jumlah selector > 60; CSS memuat `[data-state="match"]`, `is-enhanced`, `min-width: 920px`; JS memuat `(function () {`, `"use strict";`, `Array.prototype.forEach.call`, `data-register-form`, `data-password-toggle`, `data-password-match`, `Kata sandi cocok.`, `Kata sandi belum cocok.`, `Mendaftarkan...`, `pageshow`, `event.preventDefault()`; JS tidak memuat `=>`, `const `, `let `, `fetch(`, `XMLHttpRequest`, `console.`, `innerHTML`.
   - `test_register_script_toggles_passwords_shows_match_and_guards_submit`: harness Node via `Symfony\Component\Process\Process` (ikuti pola `tests/Feature/OrderInvoicePageFrontendTest.php` baris 406–497). Buat fake DOM dengan: `document.querySelector("[data-register-form]")` → form; `document.getElementById("password")` & `"password_confirmation"` → input; form punya `classList` (add/remove/contains), `setAttribute/removeAttribute/getAttribute`, `addEventListener/dispatch`, `querySelector` (`[data-password-match]`, `[data-submit]`), `querySelectorAll("[data-password-toggle]")` → 2 toggle dengan `aria-controls` `"password"` dan `"password_confirmation"`; `window.addEventListener` untuk `pageshow`. Assert: (a) `form.classList.contains("is-enhanced") === true`; (b) klik toggle pertama → `password.type === "text"`, `aria-pressed === "true"`, `aria-label === "Sembunyikan kata sandi"`, teks `Tutup`; klik lagi kembali `password`/`false`/`Tampilkan kata sandi`/`Lihat`; toggle kedua hanya mengubah konfirmasi (tidak mengubah password); (c) match: konfirmasi kosong → `hidden === true`; isi keduanya sama → `hidden === false`, `data-state === "match"`, teks `Kata sandi cocok.`; ubah konfirmasi beda → `"mismatch"` + `Kata sandi belum cocok.`; kosongkan konfirmasi → hidden lagi; (d) submit pertama tidak `preventDefault`, form `.is-submitting`, `aria-busy="true"`, tombol `disabled === true`, teks `Mendaftarkan...`; submit kedua → `preventDefault` dipanggil; `pageshow` `{persisted:false}` tidak reset; `pageshow` `{persisted:true}` mereset class/aria-busy/disabled/teks `Daftar`; (e) konteks tanpa form tidak melempar error. Cetak `register-js-ok`; assert exit code 0 dan output `register-js-ok`.
3. Jangan mengubah tes lama (`RegistrationTest`, `LoginPageFrontendTest`, dll).

**Edge case:** SQLite/redirect old input: `assertSee('value="Calon Anggota"', false)`; `assertSee('role="alert"', false)`; `assertSee('aria-invalid="true"', false)` karena atribut tanpa nilai ter-escape bila default. `substr_count($html, 'data-password-toggle')` menghitung atribut tombol (2). Harness Node: `assert`/`fs`/`vm`/`require`; selalu `process.exit`/error output diperiksa.
**Kriteria selesai:** 5 tes baru lulus; `RegistrationTest` 2 lulus; total suite **181 passed**.
**Verifikasi:** `php artisan test --filter=RegisterPageFrontendTest` → `Tests: 5 passed`; `php artisan test --filter=RegistrationTest` → `Tests: 2 passed`; `php artisan test` → `Tests: 181 passed`.
**Risiko:** rendah.

### T9 — QA browser, responsif, aksesibilitas, regresi (prasyarat: T8)
**File:** tidak ada perubahan kode (kecuali perbaikan bug yang ditemukan, hanya di file cakupan T2–T7).

**Langkah**
1. `php artisan serve`; buka `http://127.0.0.1:8000/register` (guest).
2. Lebar 320, 360, 390, 768, 920, 1024, 1440 px: `document.documentElement.scrollWidth <= window.innerWidth` → `true` semua; poster/slip bertumpuk <920 px dan 2 kolom ≥920 px; kartu anggota, tiket, field, tombol reveal tidak bertabrakan/terpotong; zoom 200%.
3. Keyboard-only: Tab melewati skip link, `Kembali ke beranda`, input Nama, Email, Kata sandi, tombol `Lihat`, Ulangi kata sandi, tombol `Lihat`, `Daftar`, `Masuk`; outline oranye 3 px terlihat di semua elemen; Enter/Space mengaktifkan tombol reveal dan submit.
4. JS on: dua tombol reveal bekerja independen; indikator match berubah sesuai input (cocok/belum cocok, tersembunyi saat konfirmasi kosong); submit mengubah tombol `Mendaftarkan...` dan menonaktifkan tombol; Back setelah submit mengembalikan tombol `Daftar` (pageshow persisted).
5. Validasi: submit kosong → validasi HTML5; email duplikat + konfirmasi beda → redirect balik, ringkasan error, `aria-invalid`, nama/email lama terisi, password kosong; daftar email baru valid → redirect `/`, user terautentikasi dan tercatat sebagai customer.
6. Reduced motion (emulasi `prefers-reduced-motion: reduce`): tidak ada animasi masuk; kartu anggota/kaos/tombol tidak miring/bergeser; konten langsung terlihat. JS off: form tetap bisa dikirim; tombol reveal dan indikator match tidak tampil (tidak ada tombol mati); halaman tetap rapi.
7. Network: hanya `base.css`, `register.css`, `register.js`, font Google (200), tanpa `auth.css`/`auth.js`/`storefront.css`/Vite/Tailwind/404 gambar; cek `/login` tidak memuat `css/register.css`/`js/register.js` dan tetap menampilkan `auth-poster`/`Nota masuk`.
8. Regresi: guest `/register` 200; user terautentikasi membuka `/register` dialihkan framework seperti sebelumnya; `git status --short` hanya menampilkan file cakupan + file kotor existing yang tidak berubah.

**Edge case:** `?` query tidak relevan; browser evergreen (Chrome/Edge/Firefox); font Google diblokir → fallback token tetap rapi; input autofill browser memicu indikator match; tombol reveal tetap di dalam field pada 320 px.
**Kriteria selesai:** semua pemeriksaan lolos; tidak ada file di luar cakupan berubah; tes hijau.
**Verifikasi:** `git status --short`, `git diff --name-only`, `php artisan test` → `Tests: 181 passed`.
**Risiko:** rendah.

## 7. Pengujian Akhir

- **Normal:** `GET /register` 200; aset `register.css`/`register.js` 200; form tampil sesuai konsep kartu anggota; submit valid (`name`, `email` unik, `password` + konfirmasi sama minimal 8) → user dibuat role customer, terautentikasi, redirect `/`.
- **Gagal:** email duplikat, password < 8, konfirmasi berbeda → redirect balik dengan ringkasan error `role="alert"`, `aria-invalid`, old name/email terisi, password tidak diisi ulang; pesan validasi server tetap locale `en`; CSRF 419 framework (tidak diubah).
- **Batas:** lebar 320/360/390/768/920/1024/1440 px; zoom 200%; nama/email panjang; daftar pesan error panjang; JS off; `prefers-reduced-motion`; keyboard-only; autofill password manager.
- **Regresi:** `RegistrationTest` 2 passed; `LoginPageFrontendTest` 3 passed; `php artisan test` **181 passed**; login tidak memuat aset register; route, controller, model, layout guest/login, `base.css`, `auth.css`, `auth.js`, `storefront.css` tidak berubah.
- **Performa:** halaman hanya memuat `base.css` + `register.css` + `register.js` (`defer`) + satu request font; tanpa gambar raster (kaos SVG partial), tanpa library animasi, tanpa build tool, tanpa request AJAX; animasi hanya `transform`/`opacity`, total selesai ±0,72 dtk, tanpa loop; target LCP/CLS bukan angka blokir (Lighthouse BELUM DIVERIFIKASI).

## 8. Risiko dan Rollback

| Risiko | Dampak | Mitigasi |
|---|---|---|
| CSS `.register-` bertabrakan dengan halaman lain | Tampilan rusak | Semua selector berprefix `.register-`; file hanya dimuat via `layouts/auth-register.blade.php`; tes isolasi aset. |
| Login ikut berubah / tes login gagal | Regresi PLAN-01 | Tidak menyentuh `auth-login`/`auth.css`/`auth.js`/`login.blade.php`; tes memeriksa login tidak memuat aset register. |
| Tombol reveal semua merespons toggle terakhir | Toggle salah field | Wajib `Array.prototype.forEach.call(toggles, ...)`; harness menguji kedua toggle independen. |
| Indikator match mengganggu submit | Registrasi gagal | Indikator hanya informatif; submit tidak diblokir; server tetap memvalidasi. |
| State submit macet setelah Back | Tombol nonaktif permanen | Listener `pageshow` (`event.persisted`) reset class, `aria-busy`, disabled, teks; harness menguji. |
| Overflow horizontal di 320 px / teks panjang | UI rusak | `min-width: 0`, `overflow-wrap: anywhere`, grid bertumpuk, tanpa `overflow-x: hidden`; QA semua lebar. |
| `@vite`/komponen Breeze masih tersisa di register | Halaman tetap polos | Tulis ulang total view; `Select-String` pola terlarang; tes assertDontSee `@vite`. |
| Rollback menyentuh pekerjaan PLAN-01..07 | Kehilangan pekerjaan | Hanya rollback file cakupan; jangan `git reset --hard`/`git stash`. |
| `auth/register.blade.php` bersih di git tapi mungkin berubah saat kerja | Rollback aman | `git checkout -- resources/views/auth/register.blade.php` hanya file ini. |

**Rollback:** hapus `resources/views/layouts/auth-register.blade.php`, `public/css/register.css`, `public/js/register.js`, `tests/Feature/Auth/RegisterPageFrontendTest.php`; pulihkan `resources/views/auth/register.blade.php` dengan `git checkout -- resources/views/auth/register.blade.php` (bersih di baseline). Tidak ada migration/aset layout lain yang perlu dibatalkan. Jalankan `php artisan view:clear` bila perlu. Jangan commit kecuali diminta.

## 9. Asumsi dan Pertanyaan yang Masih Terbuka

- Semua pertanyaan desain sudah dijawab user (target hanya `/register`; konsep kartu anggota split; aset khusus register; copy Indonesia; dua reveal + indikator cocok + state submit). Tidak ada pertanyaan terbuka yang menghalangi implementasi.
- Backend registrasi tidak diubah: validasi inline di controller, pesan error mengikuti locale `en`; hint `Minimal 8 karakter.` mengikuti default `Rules\Password::defaults()` Laravel 8 tanpa kustomisasi di repo. Jika aturan password diubah kelak, perbarui copy hint dan tes terkait.
- Data kartu anggota di poster (`Nama kamu di sini`, `Berlaku selamanya`) bersifat ilustratif/dekoratif, bukan data user atau fitur membership; tidak ada penyimpanan tambahan.
- Tidak ada checkbox syarat/ketentuan, verifikasi email, captcha, atau field baru; `Registered` event dan auto-login tetap seperti sebelumnya.
- Visual QA akhir (T9) dilakukan manual di browser; screenshot otomatis tidak tersedia. Status visual "BELUM DIVERIFIKASI" sampai T9 dijalankan.
- Usulan di luar cakupan (jangan dikerjakan di plan ini): terapkan desain retro serupa ke `/login` versi baru/forgot/reset/verify dan perbaiki `layouts/guest.blade.php` `@vite` untuk view auth lain; ekstrak `RegisterRequest` (Form Request) dan pesan validasi Indonesia; self-host font; opsi persetujuan syarat & ketentuan; refactor layout/CSS auth bersama antara login dan register.
