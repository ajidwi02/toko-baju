# FASE 0: Setup Project — Toko Baju Online (Laravel)

Sumber: `PLANNING.md` (versi 2), bagian 7 Roadmap Pengerjaan, Fase 0.

Dokumen ini adalah panduan eksekusi bertahap untuk **junior programmer** dan **model agent AI**. Kerjakan satu task per satu waktu. Jangan menambah fitur di luar Fase 0 tanpa konfirmasi.

---

## Tujuan Fase 0

Menyiapkan proyek Laravel toko baju online dari nol hingga halaman login/register Breeze (Blade) bisa dibuka, dengan Git diinisialisasi dan commit awal tersimpan.

## Definisi Selesai (DoD)

- [ ] Halaman login dan register Breeze (Blade) bisa diakses di browser.
- [ ] Database `toko_baju` terbuat dan terhubung melalui `.env`.
- [ ] Git terinitasi dengan commit awal yang berisi semua file setup.
- [ ] `php artisan storage:link` telah dijalankan.
- [ ] `Model::preventLazyLoading(! app()->isProduction());` aktif di `AppServiceProvider::boot()`.

---

## Prasyarat

Pastikan terpasang di mesin sebelum memulai:

- PHP 8.2+
- Composer
- Node.js + npm
- MySQL 8 / MariaDB 10.6+
- Git

---

## Langkah Eksekusi (Bertahap)

### Task 1 — Buat project Laravel

Jalankan perintah berikut di folder tempat ingin menaruh proyek (contoh: `C:\laragon\www\dargent-str`):

```bash
composer create-project laravel/laravel toko-baju
```

Tunggu hingga selesai. Masuk ke folder proyek:

```bash
cd toko-baju
```

**Catatan:** Semua perintah berikutnya dijalankan di dalam folder `toko-baju`.

---

### Task 2 — Buat database dan atur `.env`

1. Buka phpMyAdmin atau MySQL CLI.
2. Buat database baru bernama `toko_baju` dengan charset `utf8mb4` dan collation `utf8mb4_unicode_ci`.
3. Buka file `.env` di root proyek dan sesuaikan baris berikut:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=toko_baju
DB_USERNAME=root
DB_PASSWORD=
```

Sesuaikan `DB_USERNAME` dan `DB_PASSWORD` dengan kredensial MySQL lokal Anda.

4. Uji koneksi:

```bash
php artisan migrate:status
```

Jika muncul daftar migrasi bawaan Laravel tanpa error, koneksi database sudah benar.

---

### Task 3 — Install Laravel Breeze (Blade)

```bash
composer require laravel/breeze --dev
php artisan breeze:install blade
```

Setelah selesai, lanjutkan build aset frontend:

```bash
npm install && npm run build
```

Jalankan storage link untuk akses file publik (gambar produk nantinya):

```bash
php artisan storage:link
```

---

### Task 4 — Aktifkan pencegahan N+1 query di development

Buka file `app/Providers/AppServiceProvider.php`. Tambahkan kode berikut di dalam metode `boot()`:

```php
use Illuminate\Database\Eloquent\Model;

// di dalam public function boot()
Model::preventLazyLoading(! app()->isProduction());
```

Pastikan import `Illuminate\Database\Eloquent\Model` sudah ada di atas class.

**Arti:** saat development (`APP_DEBUG=true`), Eloquent akan menolak lazy loading relasi sehingga masalah N+1 langsung terdeteksi saat menulis kode.

---

### Task 5 — Inisialisasi Git dan commit awal

```bash
git init
git add .
git commit -m "feat: initial Laravel setup with Breeze Blade"
```

Pastikan commit berhasil tanpa error. Jika ada file yang tidak ingin di-commit (mis. `vendor`, `node_modules`, `.env`), pastikan `.env` sudah dicoret di `.gitignore` atau tidak secara sengaja di-stage.

---

## Contoh Struktur File Setelah Fase 0 Selesai

```
toko-baju/
├── .env
├── artisan
├── composer.json
├── package.json
├── vite.config.js
├── app/
│   └── Providers/
│       └── AppServiceProvider.php   <- preventLazyLoading ditambahkan di sini
├── public/
│   └── storage                      <- symlink dari storage/app/public
├── resources/
│   └── views/
│       └── auth/                    <- view login & register Breeze
├── routes/
│   └── web.php                      <- route auth Breeze
└── storage/
```

---

## Aturan Kerja untuk Junior Programmer & AI Agent

1. Kerjakan satu task per satu waktu. Centang checklist setelah selesai.
2. Setelah setiap task selesai: jalankan aplikasi / test, lalu commit dengan pesan jelas.
3. Jangan mengubah struktur database atau menambah fitur di luar Fase 0 tanpa konfirmasi.
4. Ikuti penamaan Laravel: model singular, tabel plural snake_case.
5. Jika ragu atau menemukan ketidaksesuaian dengan `PLANNING.md`, berhenti dan tanyakan. Jangan menebak.

---

## Checklist Eksekusi Fase 0

- [ ] Task 1: `composer create-project laravel/laravel toko-baju` selesai
- [ ] Task 2: Database `toko_baju` dibuat, `.env` disesuaikan, `php artisan migrate:status` berhasil
- [ ] Task 3: Breeze Blade terinstal, `npm install && npm run build` selesai, `php artisan storage:link` dijalankan
- [ ] Task 4: `Model::preventLazyLoading(! app()->isProduction());` ditambahkan di `AppServiceProvider::boot()`
- [ ] Task 5: Git diinisialisasi, commit awal berhasil
- [ ] DoD: Halaman login/register Breeze bisa dibuka di browser

---

**Lokasi dokumen:** `/plans/FASE-0-SETUP-PROJECT.md`

Setelah DoD terpenuhi, lanjut ke **Fase 1: Database (Migration, Model, Seeder)** sesuai `PLANNING.md`.
