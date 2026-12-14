# Rencana Frontend Retro: Halaman Katalog (Indeks Cetak)

> Dokumen eksekusi untuk junior programmer atau model AI murah.
> Ikuti task berurutan. Jangan lompat task. Jangan improvisasi di luar yang tertulis.
> Semua kode di dokumen ini ditulis lengkap: salin apa adanya, lalu cek checkpoint.

**Tujuan fase:** mengubah halaman KATALOG (`/products`) dari markup Tailwind lama menjadi **lembar indeks katalog cetak** yang konsisten dengan beranda retro, mempertahankan pencarian, filter kategori, dan paginasi yang sudah berfungsi, tanpa build tool, dengan motion yang halus dan aksesibel.

**Target akhir:** **130 tes hijau** (126 tes lama + 4 tes baru), halaman katalog baru tampil rapi di desktop dan mobile.

---

## 0. Cara Memakai Dokumen Ini

1. Baca bagian 1–6 sampai paham konteks, batasan, dan arah desain.
2. Kerjakan Task 0 → Task 5 berurutan.
3. Di akhir setiap task ada **Checkpoint**. Jalankan perintahnya dan pastikan hasilnya sesuai sebelum lanjut.
4. Kode CSS/Blade/PHP harus **persis** seperti di dokumen (boleh menambah komentar kode jika perlu).
5. Jika ada yang tidak cocok dengan kondisi repo, berhenti dan laporkan; jangan menebak.
6. Setelah semua task selesai, jalankan `php artisan test`; hasil wajib **130 passed**.
7. Commit hanya jika manusia secara eksplisit menyuruh "commit".

---

## 1. Ringkasan & Ruang Lingkup

### 1.1 Yang dikerjakan

| Area | File | Hasil |
|---|---|---|
| Gaya katalog | `public/css/storefront.css` | Blok CSS baru: masthead indeks, coupon pencarian, chip rak, grid 1/2/3 kolom, empty state, pager, motion |
| Paginasi | `resources/views/pagination/retro.blade.php` (baru) | Paginasi gaya kotak cetak, teks Indonesia, URL tetap membawa `q` dan `category` |
| Halaman katalog | `resources/views/products/index.blade.php` | Rewrite total menjadi masthead + form saring + hasil + grid kartu retro + pager |
| Tes | `tests/Feature/CatalogFrontendTest.php` (baru) | 4 tes baru untuk struktur, filter aktif, pager, dan empty state |

### 1.2 Di luar scope (JANGAN dikerjakan di fase ini)

- Beranda, detail produk, keranjang, checkout, alamat, pesanan, dan auth **tidak diubah**.
- Header/footer toko (`layouts/shop.blade.php`) dan menu toko **tidak diubah**; menu Katalog sudah otomatis aktif karena `routeIs('products.*')`.
- Tidak ada perubahan controller, service, request, model, migration, seeder, atau route.
- Tidak ada build tool: jangan jalankan `npm`, jangan sentuh `package.json`, `vite.config.js`, `webpack.mix.js`, `tailwind.config.js`, `resources/css/app.css`, `resources/js/app.js`.
- Tidak ada JavaScript baru dan tidak mengubah `public/js/retro.js`. Semua motion memakai CSS.
- Tidak ada gambar produk baru. Foto yang tidak ada tetap ditangani fallback SVG kaos dari partial yang sudah ada.
- Tidak menambah sorting, filter harga, filter ukuran, pencarian live, atau fitur baru lain.
- Tidak menghapus `resources/views/products/_card.blade.php` meskipun setelah fase ini tidak dipakai lagi.

### 1.3 Definisi selesai (DoD)

- `/products` menampilkan masthead "Katalog edisi lengkap.", coupon "Cari di katalog", chip rak, strip hasil, grid kartu retro 1 kolom (ponsel) / 2 kolom (≥ 560 px) / 3 kolom (≥ 900 px), dan pager cetak.
- Pencarian (`q`), filter kategori (`category`), dan paginasi (12 per halaman) tetap berfungsi; URL pager tetap membawa `q` dan `category`.
- Empty state menampilkan "Tidak ada produk yang cocok." dan tombol "Tampilkan semua".
- `php artisan test` → **130 passed**, tanpa warning baru.
- Navbar tetap merender teks literal `Keranjang (N)` untuk user login dan `Keluar` untuk user login.
- Layout responsif 360 px sampai 1440 px tanpa horizontal scroll tak sengaja.
- `prefers-reduced-motion: reduce` mematikan animasi/transisi dekoratif.
- Semua fokus keyboard terlihat; harga kartu dibacakan sebagai nilai rupiah penuh.

---

## 2. Konteks & Temuan Audit (fakta repo)

| # | Temuan | Konsekuensi untuk pekerjaan |
|---|---|---|
| 1 | `resources/views/products/index.blade.php` masih memakai class Tailwind (`rounded-md`, `grid-cols-4`, dll). Tailwind tidak dimuat, jadi halaman tampil hampir polos di dalam shell retro. | Rewrite total memakai class CSS retro yang sudah ada + blok CSS baru. |
| 2 | `layouts/shop.blade.php` sudah memuat `base.css`, `storefront.css`, Google Fonts, dan `retro.js`. | Jangan ubah layout; cukup tambah CSS dan markup. |
| 3 | Partial `products/_retro-card.blade.php`, `products/_tee.blade.php`, `products/_price.blade.php` sudah ada dan dipakai beranda. | Pakai ulang partial ini di katalog; jangan menduplikasi kartu. |
| 4 | `products/_card.blade.php` hanya dipakai oleh katalog lama. | Setelah rewrite, file ini tidak dipakai; biarkan ada, jangan dihapus. |
| 5 | `ProductController@index` memakai `active()`, eager load `primaryImage` + `category`, `paginate(12)->withQueryString()`, dan mengirim `$products`, `$categories`, `$search`, `$categorySlug`. | Jangan ubah controller. View hanya boleh memakai data yang sudah dikirim. `withQueryString` sudah menjamin URL pager membawa filter. |
| 6 | `Model::preventLazyLoading` aktif di non-production. | Jangan query model di Blade. `$product->category` dan `$product->primaryImage` aman karena sudah eager load. Jangan memanggil `Category::cached()` di view. |
| 7 | `tests/Feature/CatalogTest.php` (17 tes) mengharuskan teks `Katalog`, nama produk, `Rp 129.000`, `Keluar` untuk user login, 12 produk per halaman, maksimal 5 query, dan filter kategori. | Pertahankan teks `Katalog` (judul dokumen + H1), jangan ubah partial harga, jangan tambah query, jangan ubah controller. |
| 8 | Paginasi saat ini memakai view default Laravel berbahasa Inggris dengan class Tailwind yang mati. | Buat view paginasi khusus `pagination.retro` dan panggil lewat `$products->links('pagination.retro')`. |
| 9 | Folder `resources/views/pagination` dan `resources/views/vendor` belum ada. | Buat folder `pagination` saja; jangan menyentuh folder vendor. |
| 10 | Baseline tes saat dokumen ini ditulis: **126 passed**. `CatalogTest` = **17 passed**. | Tambah 4 tes baru; jangan mengubah tes lama. Target akhir 130. |
| 11 | PHP 7.4.33. | Dilarang `match`, `?->`, named arguments, enum native, `str_contains`. Gunakan `optional()` dan `intdiv()`. |
| 12 | Tidak ada file gambar di `storage/app/public/products`; seluruh path seeder 404. | Jangan menghapus fallback SVG `.tee` atau atribut `onerror="this.remove()"`. |
| 13 | `retro.js` menambahkan class `reveal-ready` ke `<html>` lalu mengamati `[data-reveal]`. | Katalog tidak memakai `data-reveal`; motion katalog murni CSS. Tanpa JS halaman tetap tampil penuh. |
| 14 | Kartu retro memakai `aspect-ratio: 1 / 0.96`, `min-height: 250px`, dan container query. Kombinasi ini membuat lebar kartu tidak pernah di bawah ±260 px meski kolom grid lebih sempit; pada 390 px, grid 2 kolom membuat kartu melebar keluar kolom dan halaman scroll horizontal. | Jangan menimpa tinggi kartu. Di grid katalog, paksa `width: 100%` pada `.retro-card` lewat selector ber-scope, lalu pakai 1 kolom di bawah 560 px. Dua kolom baru aman di ≥ 560 px (kolom ±257 px). |
| 15 | Seeder kategori: kaos, kemeja, celana, jaket, aksesoris; tone kartu dipetakan dari slug. | Chip kategori memakai peta tone yang sama agar titik warna konsisten dengan kartu. |
| 16 | Shell toko dan beranda sudah retro: krem, tinta, indigo, Barlow Condensed, Roboto Slab. | Katalog wajib terasa satu keluarga, bukan gaya baru. |

---

## 3. Brief Desain

### 3.1 Konsep

**"Lembar indeks katalog cetak."**

Beranda adalah sampul depan edisi. Katalog adalah lembar indeks di belakangnya: satu band indigo padat dengan cap karet "KATALOG", formulir pesanan bergaya kupon sobek, deretan tab rak, lalu lembaran kartu produk yang tercetak masuk satu per satu. Pengguna datang untuk menyaring dan membuka produk, jadi grid produk adalah bintang halaman; masthead hanya sampul tipis yang memberi identitas.

Kata kunci: **indeks, cap karet, kupon, tab rak, lembar cetak, harga raksasa**.

### 3.2 Token warna (semua sudah ada di `public/css/base.css`)

| Token | Hex | Pemakaian di katalog |
|---|---|---|
| `--color-paper` | `#EDE6D2` | Latar halaman, latar input, chip nonaktif |
| `--color-paper-light` | `#F6F0DF` | Panel coupon, pager, empty state |
| `--color-ink` | `#1B1B1B` | Teks utama, border 2 px, garis hasil |
| `--color-ink-soft` | `#4A463A` | Teks sekunder, label form, ringkasan pager |
| `--color-label-dark` | `#2B2A1E` | Chip aktif, halaman pager aktif, teks stempel? (tidak; stempel kuning) |
| `--color-label-text` | `#F4EFE0` | Teks di atas label gelap, judul masthead |
| `--color-indigo-900` | `#23226B` | Latar padat masthead |
| `--color-accent-red` | `#D3262B` | Garis bawah link reset, titik tone kaos |
| `--color-accent-green` | `#1E8A4A` | Titik tone kemeja |
| `--color-accent-orange` | `#F29A1F` | Tombol Cari, garis cetak bawah masthead, border kiri empty state |
| `--color-accent-yellow` | `#F7C531` | Stempel, titik tone aksesoris, hover chip |
| `--color-silver` | `#B8B9BE` | Titik tone fallback |

Tidak ada token warna baru. Gradient kartu tetap `--gradient-card` dari `base.css`. Kontras teks krem di atas indigo dan tinta di atas krem sudah aman; jangan menaruh teks kecil di area transisi gradient kartu.

### 3.3 Tipografi

Tetap dua keluarga font yang sudah dimuat: **Barlow Condensed** (display + UI toko) dan **Roboto Slab** (label kecil). Tidak ada font baru.

| Peran | Font | Bobot | Ukuran |
|---|---|---|---|
| Eyebrow masthead | Roboto Slab | 700 | 11 px, tracking `0.22em`, kuning |
| Judul masthead | Barlow Condensed | 800 | `clamp(44px, 7.4vw, 88px)`, line-height `0.86`, uppercase |
| Lead masthead | Barlow Condensed | 500 | `clamp(15px, 1.6vw, 17px)`, line-height `1.5`, krem |
| Label form "Cari di katalog" | Roboto Slab | 700 | 10 px, tracking `0.16em` |
| Input pencarian | system-ui | 500 | 16 px (mencegah zoom iOS) |
| Tombol Cari / chip | Barlow Condensed | 700 | 13–14 px, uppercase, tracking `0.08–0.1em` |
| Ringkasan hasil | system-ui | 500 | 14 px; angka total Barlow 800 18 px |
| Nama/deskripsi/harga kartu | — | — | Ikut partial `_retro-card` (container query), jangan ditimpa |
| Pager | Barlow Condensed | 700 | 13 px, uppercase; ringkasan system-ui 13 px |

Aturan: line length lead maksimal 52ch, teks empty state maksimal 52ch. Jangan memakai all-caps untuk kalimat panjang; all-caps hanya untuk elemen UI pendek yang sudah menjadi bahasa desain ini.

### 3.4 Layout

**Perataan:** semua konten rata kiri. Stempel rata kanan di kolomnya. Strip hasil memakai baseline kiri/kanan. Pager menyebar kiri (ringkasan) dan kanan (tombol halaman). Tidak ada konten yang di-center.

Desktop (≥ 900 px):

```
┌────────────────────────────────────────────────────────────────────────────┐
│ INDEKS CETAK                                                               │
│ KATALOG EDISI LENGKAP.                              ( stempel bundar )      │
│ Semua rak dibuka. Saring per kategori atau cari ...  ( KATALOG / CETAK )   │
│ ═══════════════════════════════════════ garis oranye 6 px ════════════════ │
├────────────────────────────────────────────────────────────────────────────┤
│ CARI DI KATALOG                                                            │
│ [ Tulis nama barang...                    ] [ Cari ]   Tampilkan semua      │
│ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─   │
│ Rak   [Semua] [Kaos] [Kemeja] [Celana] [Jaket] [Aksesoris]                 │
├────────────────────────────────────────────────────────────────────────────┤
│ 12 produk di rak Kaos                              Halaman 1 dari 2         │
│ ┌──────────────┐ ┌──────────────┐ ┌──────────────┐                         │
│ │  retro card  │ │  retro card  │ │  retro card  │                         │
│ └──────────────┘ └──────────────┘ └──────────────┘                         │
│ ┌──────────────┐ ┌──────────────┐ ┌──────────────┐                         │
│ │      …       │ │      …       │ │      …       │                         │
│ └──────────────┘ └──────────────┘ └──────────────┘                         │
│            (total 12 kartu = 4 baris × 3 kolom)                            │
├────────────────────────────────────────────────────────────────────────────┤
│ Menampilkan 1 sampai 12 dari 24 produk    [Sebelumnya] [1] [2] [Berikutnya]│
└────────────────────────────────────────────────────────────────────────────┘
```

Mobile (360–559 px):

```
┌──────────────────────────────┐
│ INDEKS CETAK                 │
│ KATALOG EDISI                │
│ LENGKAP.                     │
│ Semua rak dibuka. Saring ... │
│                  [ stempel ] │
│ ═══════ garis oranye ═══════ │
├──────────────────────────────┤
│ CARI DI KATALOG              │
│ [ Tulis nama barang... ]     │
│ [ Cari ]   Tampilkan semua   │
│ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─  │
│ Rak  [Semua] [Kaos] [Kemeja] │
│ [Celana] [Jaket] [Aksesoris] │
├──────────────────────────────┤
│ 12 produk      Halaman 1/2   │
│ ┌──────────────────────────┐ │
│ │        retro card        │ │
│ └──────────────────────────┘ │
│            … 12 baris …      │
├──────────────────────────────┤
│ Menampilkan 1 sampai 12 ...  │
│ [Sebelumnya] [1] [Berikutnya]│
└──────────────────────────────┘
```

Tablet (560–899 px) memakai 2 kolom; desktop (≥ 900 px) memakai 3 kolom. Di bawah 420 px gap mengecil menjadi 10 px; jumlah kolom tetap 1 sampai 559 px.

Kartu retro punya lebar efektif minimum ±260 px karena `aspect-ratio` + `min-height: 250px`. Jangan memaksa 2 kolom di ponsel: kolom yang lebih sempit dari 260 px membuat kartu melebar keluar grid (harga terpotong dan halaman scroll horizontal). Itulah alasan 1 kolom di bawah 560 px.

### 3.5 Prinsip

1. **Grid adalah halaman.** Masthead hanya strip sampul; jangan membuat hero kedua yang lebih besar dari produk.
2. **Satu aksesori keras.** Stempel bundar adalah satu-satunya elemen yang berani. Sisanya tenang: border tinta, krem, tipografi.
3. **Coupon terasa seperti formulir pesanan cetak.** Label nyata, input bergaris tinta, pemisah putus-putus, bukan pill SaaS.
4. **Harga tetap elemen terbesar di kartu.** Karena itu desktop hanya 3 kolom, bukan 4; kartu tetap sekitar 360–373 px seperti referensi.
5. **Struktur = informasi.** Titik tone di chip menyandikan kategori; jumlah produk dan nomor halaman adalah data nyata. Tidak ada penomoran dekoratif 01/02/03.
6. **Motion satu momen.** Judul masuk, stempel ditekan, garis oranye tercetak; kartu menyusul seperti lembaran dicetak. Tidak ada loop, marquee, parallax, atau fade-up di setiap section.
7. **Tanpa JS tambahan.** Semua gerak memakai CSS dan dimatikan oleh `prefers-reduced-motion`.

### 3.6 Review keunikan (hindari default AI)

| Pola default yang ditolak | Pengganti di desain ini |
|---|---|
| Hero gradient indigo → krem seperti beranda, lalu judul + CTA + statistik | Masthead indigo **padat** dengan cap karet; grid produk langsung menjadi pusat halaman |
| Filter bar berbentuk kartu rounded dengan pill gradient | Coupon kertas dengan border tinta 2 px, pemisah putus-putus, tombol kotak oranye |
| Dinding kartu 4 kolom seragam ala marketplace | 3 kolom desktop (~373 px/kartu) agar proporsi referensi 360 px dan harga raksasa bertahan |
| Baris "Showing 1–12 of 24 results" abu-abu | Strip hasil bergaris tinta dengan konteks rak/pencarian dan folio halaman |
| Fade-and-slide-up di setiap section dan hover di semua kartu | Satu urutan muat (judul → stempel → garis) + stagger cetak 9 kartu pertama; hover hanya di perangkat hover |
| Paginasi Tailwind default berbahasa Inggris | Pager kotak cetak, halaman aktif gelap, teks "Sebelumnya"/"Berikutnya" |
| Meta "A · B · C", panah `→`, label ALL-CAPS di atas semua hal | Kalimat biasa berbahasa Indonesia; label hanya pada form dan chip yang memang butuh label |
| Terracotta + cream + shadow lembut ala SaaS | Krem kertas + indigo + kuning + border tinta tajam, milik sistem desain toko ini |

### 3.7 Catatan review desain sebelum menulis kode

Rencana awal: grid 4 kolom penuh dan masthead memakai gradient indigo → krem seperti beranda. Tiga hal direvisi:

1. **4 kolom → 3 kolom.** Pada container 1180 px, kartu 4 kolom hanya ±276 px, sehingga harga turun ke batas minimum 30 px dan tidak lagi dominan. Tiga kolom menghasilkan ±373 px, mendekati kartu referensi 360 px; 12 produk per halaman pas menjadi lembar 3×4.
2. **Gradient hero → indigo padat + stempel.** Gradient besar akan mengulang beranda dan bersaing dengan gradient di setiap kartu. Indigo padat membaca sebagai "halaman indeks" dan membuat kartu tetap menjadi fokus.
3. **2 kolom mobile → 1 kolom di bawah 560 px.** QA screenshot 390 px menemukan kartu melebar keluar kolom: `aspect-ratio` + `min-height: 250px` membuat lebar efektif kartu ±260 px, sedangkan 2 kolom di 390 px hanya ±174 px. Solusinya 1 kolom di ponsel, 2 kolom dari 560 px, plus `width: 100%` ber-scope pada `.catalog-grid .retro-card`.

Yang dipertahankan dari referensi: palet, Barlow Condensed + Roboto Slab, kartu dua zona (gradient + krem datar), sudut tajam, label stiker, harga raksasa, grain, dan fallback kaos SVG.

---

## 4. Motion Plan

| Elemen | Trigger | Properti | Durasi | Delay | Reduced motion |
|---|---|---|---|---|---|
| Eyebrow masthead | page load | opacity 0→1, translateY 14px→0 | 450 ms | 50 ms | dimatikan |
| Judul masthead | page load | opacity + translateY | 500 ms | 100 ms | dimatikan |
| Lead masthead | page load | opacity + translateY | 500 ms | 180 ms | dimatikan |
| Stempel katalog | page load | opacity 0→1, rotate -14°→-7°, scale 1.25→1 | 550 ms | 240 ms | dimatikan, tetap miring -7° |
| Garis oranye bawah masthead | page load | `scaleX(0)` → `scaleX(1)` (origin kiri) | 650 ms | 300 ms | dimatikan, lebar penuh |
| Item grid (kartu) | page load | opacity 0→1, translateY 12px→0, stagger per indeks | 420 ms | `min(index,8) × 40 ms` | dimatikan |
| Hover kartu | hover desktop | naik 4 px + gambar skala 1.03 | 180 ms | — | dimatikan (sudah diatur CSS lama) |
| Hover chip / pager | hover desktop | geser -1 px + hard shadow 3 px | 180 ms | — | dimatikan |
| Form submit | klik Cari | navigasi halaman biasa (GET) | instan | — | instan |

Alasan: motion dipakai untuk orientasi (urutan cetak = urutan baca), bukan dekorasi. Tidak ada animasi berulang di halaman ini. `retro.js` tidak diubah; katalog tidak memakai `[data-reveal]`, sehingga tanpa JavaScript seluruh konten tetap terlihat.

---

## 5. Peta File

### 5.1 Dibuat

| File | Isi |
|---|---|
| `resources/views/pagination/retro.blade.php` | Paginasi katalog gaya cetak |
| `tests/Feature/CatalogFrontendTest.php` | 4 tes regresi tampilan katalog |

### 5.2 Diubah

| File | Perubahan |
|---|---|
| `public/css/storefront.css` | Tambah blok CSS katalog di akhir file |
| `resources/views/products/index.blade.php` | Rewrite total |

### 5.3 Tidak disentuh

`app/**`, `routes/**`, `database/**`, `resources/views/products/show.blade.php`, `resources/views/products/_card.blade.php`, `resources/views/products/_retro-card.blade.php`, `resources/views/products/_tee.blade.php`, `resources/views/products/_price.blade.php`, `resources/views/layouts/**`, `resources/views/partials/**`, `resources/views/home/**`, `resources/views/home.blade.php`, `resources/views/admin/**`, `resources/views/auth/**`, `resources/views/cart/**`, `resources/views/checkout/**`, `resources/views/addresses/**`, `resources/views/orders/**`, `public/js/retro.js`, `public/css/base.css`, `public/css/admin.css`, seluruh tes lama, `package.json`, `vite.config.js`, `webpack.mix.js`, `tailwind.config.js`, `resources/css/**`, `resources/js/**`.

---

## 6. Task 0 — Preflight

**Tujuan:** memastikan baseline repo sesuai sebelum menyentuh file.

### 6.1 Langkah

1. Baca ulang file berikut sampai paham:
   - `resources/views/products/index.blade.php`
   - `resources/views/products/_retro-card.blade.php`
   - `resources/views/products/_price.blade.php`
   - `resources/views/layouts/shop.blade.php`
   - `public/css/storefront.css` (bagian kartu dan reduced motion)
2. Jalankan perintah checkpoint.

### 6.2 Checkpoint

```powershell
php artisan test
Test-Path resources\views\products\index.blade.php
Test-Path resources\views\products\_retro-card.blade.php
Test-Path public\css\storefront.css
Test-Path resources\views\pagination
Test-Path resources\views\vendor
```

Hasil yang diharapkan:

- `php artisan test` → **126 passed**.
- Tiga `Test-Path` pertama → `True`.
- `pagination` dan `vendor` → `False`.

Jika hasil berbeda, berhenti dan laporkan; jangan lanjut.

---

## 7. Task 1 — CSS Katalog (`public/css/storefront.css`)

**Tujuan:** menyediakan seluruh gaya halaman katalog tanpa mengubah gaya beranda. Blok ini memakai class baru berawalan `catalog-` dan `pager`, ditambah satu override ber-scope `.catalog-grid .retro-card` untuk lebar kartu. Aturan global `.retro-card`, `.section`, `.hero`, dan `.cat-strip` tidak diubah.

### 7.1 Langkah

1. Buka `public/css/storefront.css`.
2. **Tambahkan blok di bawah ini persis di akhir file** (setelah blok `@media (prefers-reduced-motion: reduce)` yang sudah ada). Jangan menghapus atau mengubah CSS lama.
3. Jangan memindahkan blok ke file baru; stylesheet katalog harus tetap satu file agar tidak ada link tambahan di layout.

### 7.2 Kode lengkap (tempel di akhir file)

```css
/* ============================================================
   Katalog - lembar indeks cetak
   Blok ini hanya dipakai halaman /products.
   ============================================================ */

/* ---------- Masthead ---------- */

.catalog-masthead {
  position: relative;
  overflow: hidden;
  border: 2px solid var(--color-ink);
  background: var(--color-indigo-900);
  color: var(--color-label-text);
}

.catalog-masthead__grid {
  position: relative;
  z-index: 2;
  display: grid;
  gap: 18px;
  padding: clamp(22px, 4.4vw, 44px);
}

@media (min-width: 900px) {
  .catalog-masthead__grid {
    grid-template-columns: minmax(0, 1fr) 180px;
    align-items: end;
    min-height: 300px;
  }
}

.catalog-masthead__eyebrow {
  color: var(--color-accent-yellow);
  font: 700 11px/1 var(--font-slab);
  text-transform: uppercase;
  letter-spacing: 0.22em;
}

.catalog-masthead__title {
  max-width: 13ch;
  margin-top: 12px;
  color: var(--color-label-text);
  font: 800 clamp(44px, 7.4vw, 88px)/0.86 var(--font-display);
  text-transform: uppercase;
  letter-spacing: 0.005em;
}

.catalog-masthead__lead {
  max-width: 52ch;
  margin-top: 14px;
  color: #DDD7C6;
  font: 500 clamp(15px, 1.6vw, 17px)/1.5 var(--font-body);
}

.catalog-masthead__stamp {
  width: 128px;
  justify-self: end;
  color: var(--color-accent-yellow);
  transform: rotate(-7deg);
}

@media (min-width: 900px) {
  .catalog-masthead__stamp {
    width: 180px;
  }
}

.catalog-masthead__stamp svg {
  width: 100%;
  height: auto;
}

.catalog-masthead::before {
  content: "";
  position: absolute;
  left: 0;
  right: 0;
  bottom: 0;
  z-index: 3;
  height: 6px;
  background: var(--color-accent-orange);
  transform-origin: left center;
  pointer-events: none;
}

/* ---------- Coupon pencarian & chip rak ---------- */

.catalog-tools {
  margin-top: 20px;
  border: 2px solid var(--color-ink);
  background: var(--color-paper-light);
}

.catalog-search {
  padding: 16px;
  border-bottom: 1px dashed rgba(27, 27, 27, 0.4);
}

.catalog-search__label {
  display: block;
  margin-bottom: 8px;
  color: var(--color-ink-soft);
  font: 700 10px/1 var(--font-slab);
  text-transform: uppercase;
  letter-spacing: 0.16em;
}

.catalog-search__row {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 10px;
}

.catalog-search__input {
  flex: 1 1 220px;
  min-width: 0;
  padding: 11px 14px;
  border: 2px solid var(--color-ink);
  border-radius: 0;
  background: var(--color-paper);
  color: var(--color-ink);
  font: 500 16px/1.2 var(--font-ui);
  -webkit-appearance: none;
  appearance: none;
}

.catalog-search__input::placeholder {
  color: var(--color-ink-soft);
  opacity: 0.75;
}

.catalog-search__submit {
  flex: 0 0 auto;
  min-height: 46px;
}

.catalog-search__reset {
  display: inline-flex;
  align-items: center;
  min-height: 44px;
  padding: 0 4px;
  border-bottom: 2px solid var(--color-accent-red);
  font: 700 12px/1 var(--font-display);
  text-transform: uppercase;
  letter-spacing: 0.1em;
}

.catalog-search__reset:hover {
  color: var(--color-accent-red);
}

.catalog-chips {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  padding: 12px 16px;
}

.catalog-chips__label {
  margin-right: 4px;
  color: var(--color-ink-soft);
  font: 700 10px/1 var(--font-slab);
  text-transform: uppercase;
  letter-spacing: 0.16em;
}

.catalog-chip {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  min-height: 44px;
  padding: 8px 13px;
  border: 2px solid var(--color-ink);
  background: var(--color-paper);
  font: 700 13px/1 var(--font-display);
  text-transform: uppercase;
  letter-spacing: 0.08em;
  transition: background var(--dur-fast) var(--ease-out),
    transform var(--dur-fast) var(--ease-out),
    box-shadow var(--dur-fast) var(--ease-out);
}

.catalog-chip::before {
  content: "";
  width: 7px;
  height: 7px;
  background: var(--tone, var(--color-ink));
}

@media (hover: hover) {
  .catalog-chip:hover {
    transform: translate(-1px, -1px);
    box-shadow: 3px 3px 0 var(--color-ink);
    background: var(--color-accent-yellow);
  }
}

.catalog-chip.is-active {
  border-color: var(--color-label-dark);
  background: var(--color-label-dark);
  color: var(--color-label-text);
}

.catalog-chip.is-active::before {
  background: var(--tone, var(--color-accent-yellow));
}

/* ---------- Strip hasil ---------- */

.catalog-results {
  display: flex;
  flex-wrap: wrap;
  align-items: baseline;
  justify-content: space-between;
  gap: 6px 18px;
  margin-top: 26px;
  padding-bottom: 10px;
  border-bottom: 2px solid var(--color-ink);
}

.catalog-results__count {
  color: var(--color-ink-soft);
  font: 500 14px/1.4 var(--font-ui);
}

.catalog-results__count strong {
  margin-right: 2px;
  color: var(--color-ink);
  font: 800 18px/1 var(--font-display);
  letter-spacing: 0.02em;
}

.catalog-results__count span {
  margin-left: 6px;
}

.catalog-results__pages {
  color: var(--color-ink-soft);
  font: 600 12px/1 var(--font-ui);
  letter-spacing: 0.02em;
}

/* ---------- Grid kartu ---------- */

.catalog-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: 14px;
  margin-top: 18px;
}

@media (min-width: 560px) {
  .catalog-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (min-width: 900px) {
  .catalog-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}

@media (max-width: 420px) {
  .catalog-grid {
    gap: 10px;
  }
}

.catalog-grid__item {
  min-width: 0;
  animation: catalog-print 0.42s var(--ease-out) backwards;
  animation-delay: calc(var(--i, 0) * 40ms);
}

/* Kartu retro menghitung lebarnya dari aspect-ratio + min-height (efektif
   sekitar 260 px). Tanpa override ini, kartu melebar keluar kolom saat grid
   sempit dan menimbulkan horizontal scroll. Selector dibatasi ke grid katalog. */
.catalog-grid .retro-card {
  width: 100%;
}

@keyframes catalog-print {
  from {
    opacity: 0;
    transform: translateY(12px);
  }
  to {
    opacity: 1;
    transform: none;
  }
}

/* ---------- Empty state ---------- */

.catalog-empty {
  margin-top: 22px;
  padding: clamp(24px, 5vw, 48px);
  border: 2px solid var(--color-ink);
  border-left: 10px solid var(--color-accent-orange);
  background: var(--color-paper-light);
}

.catalog-empty__title {
  font: 800 clamp(26px, 4vw, 40px)/1 var(--font-display);
  text-transform: uppercase;
}

.catalog-empty__text {
  max-width: 52ch;
  margin-top: 8px;
  color: var(--color-ink-soft);
  font: 500 15px/1.5 var(--font-ui);
}

.catalog-empty .retro-btn {
  margin-top: 18px;
}

/* ---------- Pager ---------- */

.pager {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 12px 18px;
  margin-top: 30px;
  padding-top: 18px;
  border-top: 2px solid var(--color-ink);
}

.pager__summary {
  color: var(--color-ink-soft);
  font: 500 13px/1.4 var(--font-ui);
}

.pager__summary strong {
  color: var(--color-ink);
  font-weight: 700;
}

.pager__list {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
}

.pager__link {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 44px;
  min-height: 44px;
  padding: 0 12px;
  border: 2px solid var(--color-ink);
  background: var(--color-paper-light);
  font: 700 13px/1 var(--font-display);
  text-transform: uppercase;
  letter-spacing: 0.07em;
  transition: transform var(--dur-fast) var(--ease-out),
    box-shadow var(--dur-fast) var(--ease-out);
}

@media (hover: hover) {
  a.pager__link:hover {
    transform: translate(-1px, -1px);
    box-shadow: 3px 3px 0 var(--color-ink);
  }
}

.pager__link.is-current {
  border-color: var(--color-label-dark);
  background: var(--color-label-dark);
  color: var(--color-label-text);
}

.pager__link[aria-disabled="true"] {
  opacity: 0.45;
  cursor: default;
}

.pager__ellipsis {
  display: inline-flex;
  align-items: flex-end;
  justify-content: center;
  min-width: 24px;
  min-height: 44px;
  color: var(--color-ink-soft);
  font: 700 15px/1 var(--font-display);
}

/* ---------- Motion ---------- */

@keyframes catalog-rise {
  from {
    opacity: 0;
    transform: translateY(14px);
  }
  to {
    opacity: 1;
    transform: none;
  }
}

@keyframes catalog-rule {
  from {
    transform: scaleX(0);
  }
  to {
    transform: scaleX(1);
  }
}

@keyframes catalog-stamp {
  from {
    opacity: 0;
    transform: rotate(-14deg) scale(1.25);
  }
  to {
    opacity: 1;
    transform: rotate(-7deg) scale(1);
  }
}

.catalog-masthead__eyebrow {
  animation: catalog-rise 0.45s var(--ease-out) 0.05s both;
}

.catalog-masthead__title {
  animation: catalog-rise 0.5s var(--ease-out) 0.1s both;
}

.catalog-masthead__lead {
  animation: catalog-rise 0.5s var(--ease-out) 0.18s both;
}

.catalog-masthead__stamp {
  animation: catalog-stamp 0.55s var(--ease-out) 0.24s both;
}

.catalog-masthead::before {
  animation: catalog-rule 0.65s var(--ease-out) 0.3s both;
}

@media (prefers-reduced-motion: reduce) {
  .catalog-masthead__eyebrow,
  .catalog-masthead__title,
  .catalog-masthead__lead,
  .catalog-masthead__stamp,
  .catalog-masthead::before,
  .catalog-grid__item {
    animation: none;
  }
}
```

### 7.3 Checkpoint

```powershell
Select-String -Path public\css\storefront.css -Pattern "catalog-masthead" -SimpleMatch
Select-String -Path public\css\storefront.css -Pattern "catalog-grid__item" -SimpleMatch
```

Hasil harus menemukan baris-baris tersebut. Buka file dan pastikan blok baru berada setelah blok reduced-motion lama, tidak menghapus CSS lama, dan tidak ada kurung kurawal yang tidak tertutup.

---

## 8. Task 2 — Paginasi Cetak (`resources/views/pagination/retro.blade.php`)

**Tujuan:** mengganti paginasi Tailwind default dengan pager kotak cetak. Pager hanya dipakai halaman katalog; halaman lain tetap memakai paginasi default mereka.

### 8.1 Langkah

1. Buat folder `resources/views/pagination`.
2. Buat file `resources/views/pagination/retro.blade.php` dengan isi di bawah.
3. Jangan mengubah `resources/views/layouts/**` atau `resources/views/vendor/**`.

### 8.2 Kode lengkap

```blade
@if ($paginator->hasPages())
    <nav class="pager" aria-label="Halaman katalog">
        <p class="pager__summary">
            Menampilkan <strong>{{ $paginator->firstItem() }}</strong> sampai
            <strong>{{ $paginator->lastItem() }}</strong> dari
            <strong>{{ $paginator->total() }}</strong> produk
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

Catatan: variabel `$paginator` dan `$elements` disediakan otomatis oleh Laravel saat `links('pagination.retro')` dipanggil. Jangan mendeklarasikan ulang. Jangan mengganti `is_string`/`is_array`; keduanya aman di PHP 7.4.

### 8.3 Checkpoint

```powershell
Test-Path resources\views\pagination\retro.blade.php
php artisan view:cache
```

- `Test-Path` → `True`.
- `view:cache` sukses tanpa error Blade.

---

## 9. Task 3 — Halaman Katalog (`resources/views/products/index.blade.php`)

**Tujuan:** rewrite total halaman katalog. Semua fungsi lama dipertahankan: pencarian `q`, filter `category`, tombol reset, empty state, dan paginasi 12 per halaman.

### 9.1 Langkah

1. Timpa total `resources/views/products/index.blade.php` dengan kode di bawah.
2. Simpan file sebagai **UTF-8 (tanpa BOM)**. Jangan menyalin kode lewat perintah shell yang mengubah encoding; judul sengaja memakai hyphen ASCII agar aman.
3. Jangan mengubah controller, route, partial kartu, partial harga, atau layout.
4. Jangan menambah `@vite`, class Tailwind, `<style>` inline, atau script baru.

### 9.2 Kode lengkap

```blade
@extends('layouts.shop')

@section('title', 'Katalog - Toko Baju Online')

@section('content')
    @php
        $toneMap = [
            'kaos' => 'red',
            'kemeja' => 'green',
            'celana' => 'indigo',
            'jaket' => 'orange',
            'aksesoris' => 'yellow',
        ];
        $toneHexMap = [
            'red' => '#D3262B',
            'green' => '#1E8A4A',
            'indigo' => '#2F2E85',
            'orange' => '#F29A1F',
            'yellow' => '#F7C531',
            'silver' => '#B8B9BE',
        ];

        $activeCategory = $categorySlug !== '' ? $categories->firstWhere('slug', $categorySlug) : null;
        $hasFilter = $search !== '' || $categorySlug !== '';
    @endphp

    <section class="catalog-masthead grain" aria-labelledby="catalog-title">
        <div class="catalog-masthead__grid">
            <div class="catalog-masthead__copy">
                <p class="catalog-masthead__eyebrow">Indeks cetak</p>
                <h1 class="catalog-masthead__title" id="catalog-title">Katalog edisi lengkap.</h1>
                <p class="catalog-masthead__lead">Semua rak dibuka. Saring per kategori atau cari langsung nama barangnya, lalu buka potongan yang cocok.</p>
            </div>

            <div class="catalog-masthead__stamp" aria-hidden="true">
                <svg viewBox="0 0 160 160" focusable="false">
                    <circle cx="80" cy="80" r="74" fill="none" stroke="currentColor" stroke-width="4"/>
                    <circle cx="80" cy="80" r="60" fill="none" stroke="currentColor" stroke-width="1.5" stroke-dasharray="3 5"/>
                    <text x="80" y="54" text-anchor="middle" font-family="Roboto Slab, Georgia, serif" font-size="10" font-weight="700" letter-spacing="2.4" fill="currentColor">TOKO BAJU</text>
                    <text x="80" y="93" text-anchor="middle" font-family="Barlow Condensed, Arial Narrow, sans-serif" font-size="27" font-weight="800" letter-spacing="1.5" fill="currentColor">KATALOG</text>
                    <text x="80" y="114" text-anchor="middle" font-family="Roboto Slab, Georgia, serif" font-size="8.5" font-weight="700" letter-spacing="1.6" fill="currentColor">CETAK {{ date('Y') }}</text>
                </svg>
            </div>
        </div>
    </section>

    <section class="catalog-tools" aria-label="Cari dan saring katalog">
        <form class="catalog-search" method="GET" action="{{ route('products.index') }}" role="search">
            @if ($categorySlug !== '')
                <input type="hidden" name="category" value="{{ $categorySlug }}">
            @endif

            <label class="catalog-search__label" for="catalog-q">Cari di katalog</label>

            <div class="catalog-search__row">
                <input class="catalog-search__input"
                       id="catalog-q"
                       type="search"
                       name="q"
                       value="{{ $search }}"
                       placeholder="Tulis nama barang..."
                       autocomplete="off">

                <button class="retro-btn retro-btn--solid catalog-search__submit" type="submit">Cari</button>

                @if ($hasFilter)
                    <a class="catalog-search__reset" href="{{ route('products.index') }}">Tampilkan semua</a>
                @endif
            </div>
        </form>

        <nav class="catalog-chips" aria-label="Saring per rak">
            <span class="catalog-chips__label">Rak</span>

            <a class="catalog-chip {{ $categorySlug === '' ? 'is-active' : '' }}"
               href="{{ route('products.index', $search !== '' ? ['q' => $search] : []) }}"
               @if ($categorySlug === '') aria-current="page" @endif>
                Semua
            </a>

            @foreach ($categories as $category)
                @php
                    $tone = $toneMap[$category->slug] ?? 'silver';
                    $isActive = $categorySlug === $category->slug;
                @endphp

                <a class="catalog-chip {{ $isActive ? 'is-active' : '' }}"
                   href="{{ route('products.index', array_filter(['category' => $category->slug, 'q' => $search])) }}"
                   style="--tone: {{ $toneHexMap[$tone] }}"
                   @if ($isActive) aria-current="page" @endif>
                    {{ $category->name }}
                </a>
            @endforeach
        </nav>
    </section>

    <h2 class="visually-hidden">Hasil produk</h2>

    <div class="catalog-results">
        <p class="catalog-results__count">
            <strong>{{ $products->total() }}</strong> produk
            @if ($activeCategory)
                <span>di rak {{ $activeCategory->name }}</span>
            @endif
            @if ($search !== '')
                <span>untuk "{{ $search }}"</span>
            @endif
        </p>

        @if ($products->hasPages())
            <p class="catalog-results__pages">Halaman {{ $products->currentPage() }} dari {{ $products->lastPage() }}</p>
        @endif
    </div>

    @if ($products->isNotEmpty())
        <div class="catalog-grid">
            @foreach ($products as $product)
                <div class="catalog-grid__item" style="--i: {{ min($loop->index, 8) }}">
                    @include('products._retro-card', ['product' => $product])
                </div>
            @endforeach
        </div>

        {{ $products->links('pagination.retro') }}
    @else
        <div class="catalog-empty">
            <p class="catalog-empty__title">Tidak ada produk yang cocok.</p>
            <p class="catalog-empty__text">Coba kata kunci lain, pilih rak berbeda, atau tampilkan semua produk untuk melihat edisi lengkap.</p>
            <a class="retro-btn retro-btn--solid" href="{{ route('products.index') }}">Tampilkan semua</a>
        </div>
    @endif
@endsection
```

### 9.3 Aturan copy (jangan diganti tanpa alasan)

- Eyebrow: `Indeks cetak`
- Judul: `Katalog edisi lengkap.`
- Lead: `Semua rak dibuka. Saring per kategori atau cari langsung nama barangnya, lalu buka potongan yang cocok.`
- Label form: `Cari di katalog`
- Placeholder: `Tulis nama barang...`
- Tombol: `Cari`
- Reset: `Tampilkan semua`
- Label chip: `Rak`; chip pertama `Semua`
- Heading tersembunyi: `Hasil produk`
- Ringkasan: `{total} produk`, `di rak {nama}`, `untuk "{pencarian}"`, `Halaman {current} dari {last}`
- Empty title: `Tidak ada produk yang cocok.`
- Empty text: `Coba kata kunci lain, pilih rak berbeda, atau tampilkan semua produk untuk melihat edisi lengkap.`
- Empty CTA: `Tampilkan semua`
- Pager: `Menampilkan {awal} sampai {akhir} dari {total} produk`, `Sebelumnya`, `Berikutnya`

Teks yang diassert tes lama dan **wajib tetap ada**: `Katalog` (judul dokumen + H1), nama produk, `Rp 129.000` (dari `aria-label` partial harga), `Keluar` (dari layout). Jangan mengubah partial harga/kartu/layout.

### 9.4 Checkpoint

```powershell
php artisan view:clear
php artisan view:cache
php artisan test --filter=CatalogTest
```

Hasil yang diharapkan:

- `view:cache` sukses.
- `CatalogTest` → **17 passed**.
- Manual dengan `php artisan serve`, buka `http://127.0.0.1:8000/products`:
  - Masthead indigo + stempel kuning + garis oranye.
  - Form pencarian, chip rak, strip hasil, dan kartu tampil.
  - Cari `kaos`, filter `Kaos`, klik halaman 2 bila ada lebih dari 12 produk.
  - Empty state muncul untuk pencarian yang tidak ada.
  - Lebar 360 px dan 390 px tidak menimbulkan scroll horizontal (`document.documentElement.scrollWidth === window.innerWidth`).

Jika ada error Blade, baca pesan baris, jalankan `php artisan view:clear`, lalu perbaiki; jangan menebak.

---

## 10. Task 4 — Tes Baru (`tests/Feature/CatalogFrontendTest.php`)

**Tujuan:** mengunci struktur dan perilaku baru tanpa mengubah tes lama.

### 10.1 Langkah

1. Buat file `tests/Feature/CatalogFrontendTest.php` dengan isi di bawah.
2. Jangan mengubah `tests/Feature/CatalogTest.php`, `CartTest`, `AdminAccessTest`, `FrontendAssetsTest`, atau tes lain.

### 10.2 Kode lengkap

```php
<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class CatalogFrontendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Cache kategori bertahan antar tes dalam satu proses; pastikan bersih.
        Cache::flush();
    }

    public function test_catalog_renders_retro_index_masthead_and_product_cards()
    {
        $category = Category::factory()->create(['name' => 'Kaos', 'slug' => 'kaos']);

        Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Kaos Indeks',
            'slug' => 'kaos-indeks',
            'price' => 129000,
        ]);

        $this->get(route('products.index'))
            ->assertOk()
            ->assertSee('catalog-masthead', false)
            ->assertSee('Indeks cetak')
            ->assertSee('catalog-grid', false)
            ->assertSee('retro-card', false)
            ->assertSee('Kaos Indeks')
            ->assertSee('Rp 129.000');
    }

    public function test_catalog_filter_marks_active_chip_and_keeps_state_in_search_form()
    {
        $category = Category::factory()->create(['name' => 'Kaos', 'slug' => 'kaos']);

        Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Kaos Saring',
            'slug' => 'kaos-saring',
        ]);

        $this->get(route('products.index', ['category' => 'kaos', 'q' => 'Saring']))
            ->assertOk()
            ->assertSee('aria-current="page"', false)
            ->assertSee('name="category" value="kaos"', false)
            ->assertSee('value="Saring"', false);
    }

    public function test_catalog_pagination_uses_retro_pager_with_query_string()
    {
        $category = Category::factory()->create(['name' => 'Kaos', 'slug' => 'kaos']);

        foreach (range(1, 13) as $i) {
            Product::factory()->create([
                'category_id' => $category->id,
                'name' => 'Katalog '.str_pad($i, 2, '0', STR_PAD_LEFT),
                'slug' => 'katalog-'.$i,
            ]);
        }

        $this->get(route('products.index', ['q' => 'Katalog']))
            ->assertOk()
            ->assertSee('pager', false)
            ->assertSee('Sebelumnya')
            ->assertSee('Berikutnya')
            ->assertSee('q=Katalog', false);
    }

    public function test_catalog_empty_search_offers_show_all_action()
    {
        $this->get(route('products.index', ['q' => 'tidak-ada-barang-ini']))
            ->assertOk()
            ->assertSee('Tidak ada produk yang cocok.')
            ->assertSee('Tampilkan semua')
            ->assertDontSee('catalog-grid', false);
    }
}
```

### 10.3 Checkpoint

```powershell
php artisan test --filter=CatalogFrontendTest
```

Hasil yang diharapkan: **4 passed**.

Jika `assertSee('q=Katalog', false)` gagal, periksa bahwa `$products->links('pagination.retro')` dipakai dan controller tetap memakai `withQueryString()`. Jangan mengubah controller.

---

## 11. Task 5 — QA Manual, Verifikasi, dan Regresi

Tidak ada file baru di task ini; hanya verifikasi. Jika ada yang gagal, perbaiki **hanya** di dua file yang diizinkan (`products/index.blade.php` dan blok CSS katalog) atau laporkan.

### 11.1 Matriks responsif

| Lebar | Yang diperiksa |
|---|---|
| 360 px | Header menu toko jalan; masthead satu kolom dengan stempel 128 px; grid **1 kolom**; kartu ±328 px; chip membungkus; pager membungkus; tidak ada horizontal scroll |
| 390 px | Grid 1 kolom; kartu ±358 px; harga dan nama produk tidak terpotong; input dan tombol Cari tetap satu baris |
| 480 px | Grid 1 kolom; kartu ±448 px; coupon lega; tidak ada horizontal scroll |
| 560 px | Grid **menjadi 2 kolom**; kartu ±257 px dan tetap di dalam kolom; harga tidak terpotong |
| 768 px | Grid 2 kolom; kartu ±361 px; coupon dan chip lega; footer layout lama tidak berubah |
| 900 px | Grid menjadi 3 kolom; kartu ±280 px; masthead menjadi 2 kolom (copy + stempel 180 px); nav toko desktop muncul |
| 1024 px | Kartu ±321 px; strip hasil dan pager sejajar kiri/kanan |
| 1440 px | Kartu ±373 px; konten berhenti di max-width 1180 px, tidak melar penuh |

Cara cepat: DevTools → Toggle device toolbar → pilih lebar di atas. **Jangan** hanya mengecilkan jendela Chrome desktop: Chrome punya lebar minimum ±500 px, sehingga uji "mobile" bisa menipu. Setelah tiap lebar, jalankan di Console:

```js
document.documentElement.scrollWidth === window.innerWidth
```

Hasil harus `true`. Jika `false`, cari elemen dengan `getBoundingClientRect().right > window.innerWidth`; biasanya kartu yang melebar karena kolom terlalu sempit.

### 11.2 Pemeriksaan motion

1. Reload `/products`: eyebrow → judul → lead → stempel → garis oranye masuk berurutan; kartu menyusul dengan stagger halus.
2. Arahkan kursor ke kartu di desktop: kartu naik 4 px dan gambar membesar sedikit; di perangkat sentuh tidak ada efek aneh.
3. Hover chip dan tombol pager: geser 1 px + hard shadow, bukan shadow lembut.
4. DevTools → Rendering → Emulate `prefers-reduced-motion: reduce` → reload: tidak ada animasi, semua konten langsung terlihat, stempel tetap miring -7°.
5. DevTools → Settings → Disable JavaScript → reload: halaman tetap tampil penuh (motion CSS tetap ada; tidak ada konten yang bergantung pada JS katalog).

### 11.3 Pemeriksaan aksesibilitas

- Tab dari awal: skip link, logo, nav, input, tombol Cari, chip, kartu, pager; outline oranye terlihat di atas krem maupun indigo.
- Chip aktif punya `aria-current="page"`.
- Halaman pager aktif punya `aria-current="page"`; tombol nonaktif punya `aria-disabled="true"`.
- Harga kartu dibacakan sebagai "Rp 129.000" (aria-label), bukan angka terpecah.
- Stempel masthead `aria-hidden="true"` (dekoratif).
- Empty state menjelaskan langkah berikutnya dan menyediakan tombol keluar dari kondisi kosong.
- Target sentuh chip, tombol, dan pager minimal 44×44 px.

### 11.4 Regresi fungsional

| Aksi | Harapan |
|---|---|
| Buka `/products` | 12 produk terbaru tampil; urutan sama seperti sebelumnya |
| Isi pencarian lalu klik Cari | URL berisi `q`; hasil terfilter; kata kunci tetap di input |
| Klik chip kategori | URL berisi `category`; hanya produk kategori itu tampil; chip aktif gelap |
| Dari filter kategori, lakukan pencarian | Filter kategori tetap aktif (hidden input) dan pencarian menambah `q` |
| Klik `Tampilkan semua` | Kembali ke katalog tanpa filter/pencarian |
| Klik halaman 2 | Halaman 2 tampil; `q`/`category` tetap terbawa di URL |
| Pencarian tanpa hasil | Empty state tampil; `Tampilkan semua` mengembalikan seluruh katalog |
| Halaman > 1, lalu klik chip | Filter baru kembali ke halaman 1 |
| Login sebagai customer lalu buka `/products` | Header menampilkan `Keranjang (N)` dan `Keluar` |

### 11.5 Perintah verifikasi akhir

```powershell
php artisan view:clear
php artisan view:cache
php artisan test
php artisan view:clear
```

Hasil wajib:

- `view:cache` sukses.
- `php artisan test` → **130 passed**.
- Tidak ada warning baru.
- Tidak ada perubahan file di luar daftar bagian 5.

---

## 12. Checklist Akhir

- [ ] Blok CSS katalog ditambahkan di akhir `public/css/storefront.css`; CSS lama tidak berubah.
- [ ] `resources/views/pagination/retro.blade.php` dibuat dan dipakai lewat `links('pagination.retro')`.
- [ ] `resources/views/products/index.blade.php` di-rewrite sesuai kode; tidak ada class Tailwind atau `@vite`.
- [ ] Masthead memuat "Indeks cetak", "Katalog edisi lengkap.", dan stempel SVG.
- [ ] Coupon memuat label "Cari di katalog", input `name="q"`, tombol "Cari", link "Tampilkan semua" saat filter aktif.
- [ ] Chip rak memuat "Semua" + seluruh kategori; chip aktif punya `aria-current="page"` dan `--tone` yang benar.
- [ ] Strip hasil menampilkan jumlah produk dan konteks rak/pencarian; folio halaman muncul saat lebih dari satu halaman.
- [ ] Grid memakai partial `_retro-card`; 1 kolom < 560 px, 2 kolom 560–899 px, 3 kolom ≥ 900 px; `.catalog-grid .retro-card { width: 100%; }` ada sehingga kartu tidak melebar keluar kolom.
- [ ] Empty state memuat "Tidak ada produk yang cocok." dan CTA "Tampilkan semua".
- [ ] Pager berbahasa Indonesia, URL membawa `q`/`category`, target sentuh 44 px.
- [ ] Motion berurutan saat load dan stagger kartu; `prefers-reduced-motion` mematikan semuanya.
- [ ] `php artisan test` → 130 passed (17 CatalogTest lama tetap hijau).
- [ ] Tidak menyentuh controller, route, layout, partial kartu/harga, tes lama, atau aset build.
- [ ] Commit hanya berisi file yang diizinkan dan hanya jika diminta.

---

## 13. Troubleshooting

| Masalah | Penyebab & solusi |
|---|---|
| `view:cache` gagal | Compile error Blade; baca pesan baris. Biasanya `@if` di dalam tag tidak ditutup atau `@php` tidak di-`@endphp`. Jalankan `php artisan view:clear` lalu perbaiki. |
| Semua kartu tidak terlihat saat load | Animasi `backwards` menahan state awal selama delay. Pastikan `animation-delay` memakai `--i` yang di-set di wrapper dan CSS tidak diubah. Untuk reduced motion, blok media query di akhir blok katalog harus ada. |
| Kartu tidak bisa di-hover setelah animasi | Jangan menaruh animasi pada `.retro-card`; animasi hanya di `.catalog-grid__item` (wrapper). Jangan mengganti wrapper menjadi `<a>`. |
| Harga terpotong di 360–480 px | Jangan memaksa grid 2 kolom. Kartu retro punya lebar efektif minimum ±260 px; di ponsel harus 1 kolom. Pastikan media query 2 kolom memakai `min-width: 560px`, bukan aturan 2 kolom default. |
| Ada horizontal scroll di 390 px | Penyebab tersering: `.retro-card` melebar karena `aspect-ratio` + `min-height: 250px`. Pastikan `.catalog-grid .retro-card { width: 100%; }` ada dan tidak dihapus. Cek juga `min-width: 0` pada `.catalog-grid__item` dan input pencarian. |
| Kartu lebih kecil dari kolom (ada celah kanan) | `width: 100%` pada `.catalog-grid .retro-card` hilang atau kalah specificity. Selector harus `.catalog-grid .retro-card`, bukan `.retro-card` global. |
| Chip aktif tidak berwarna | `$isActive` dihitung dari `$categorySlug === $category->slug`; pastikan `$categorySlug` dari controller tidak diubah dan class `is-active` tercetak. |
| Filter hilang saat mencari | Hidden input `name="category" value="{{ $categorySlug }}"` harus berada di dalam form dan hanya dirender saat `$categorySlug !== ''`. |
| Pager kehilangan `q`/`category` | Controller sudah memakai `withQueryString()`; jangan mengganti `$products->links('pagination.retro')` dengan `links()` default. |
| Pager tidak muncul | Pager hanya tampil bila `$paginator->hasPages()`; dengan ≤ 12 produk memang tidak muncul. Uji dengan 13 produk atau data seeder lebih dari 12. |
| Empty state tidak muncul | `$products->isNotEmpty()` harus false; pastikan filter `q` benar-benar tidak menemukan produk. Jangan menampilkan grid kosong. |
| Tes `Rp 129.000` gagal | Partial `_price` tidak boleh diubah; nilai penuh ada di `aria-label`. Pastikan kartu tetap memakai `@include('products._retro-card')`. |
| Tes `Katalog` gagal | H1 dan `<title>` harus tetap mengandung kata `Katalog` (huruf K besar). Jangan mengganti judul menjadi "Indeks" saja. |
| Tes `Keluar` gagal | Jangan mengubah `layouts/shop.blade.php`. Teks tombol logout tetap `Keluar`. |
| Tes query katalog gagal (> 5 query) | Jangan memanggil `Category::cached()` atau relasi model di view. Gunakan hanya `$categories`, `$products`, `$product->category`, `$product->primaryImage` yang sudah eager load. |
| Font terlihat seperti Arial Narrow | Google Fonts tidak termuat (offline). Fallback memang begitu; jangan menambah file font. |
| PowerShell error `&&` | Jalankan perintah satu per satu; shell ini PowerShell 5.1. |
| `Undefined variable: paginator` | View paginasi hanya dirender lewat `$products->links('pagination.retro')`; jangan memanggilnya sebagai partial biasa dengan `@include`. |

---

## 14. Larangan

1. Jangan menjalankan `npm install`, `npm run dev`, `npm run build`, atau menyentuh konfigurasi Vite/Mix/Tailwind.
2. Jangan mengubah controller, service, request, model, migration, seeder, route, atau tes lama.
3. Jangan mengubah `resources/views/layouts/**`, `resources/views/partials/**`, halaman auth, beranda, detail, keranjang, checkout, alamat, pesanan, atau admin.
4. Jangan mengubah partial `products/_retro-card.blade.php`, `products/_tee.blade.php`, `products/_price.blade.php`; katalog wajib memakainya apa adanya.
5. Jangan menghapus `products/_card.blade.php` atau file apa pun.
6. Jangan mengganti teks yang diassert tes: `Katalog`, `Rp 129.000` (via partial harga), `Keluar`, `Keranjang (N)`.
7. Jangan menambah dependency, CDN script, framework JS, atau Alpine.
8. Jangan menambah JavaScript baru atau mengubah `public/js/retro.js`.
9. Jangan memakai logo/artwork pihak ketiga (Sony, Urban Outfitters, The Voidz, dsb).
10. Jangan menambah emoji, numbering dekoratif 01/02/03, panah `→`/`‹`/`›` di teks link, atau meta kelas dengan titik tengah.
11. Jangan memakai `match`, `?->`, `str_contains`, atau sintaks PHP > 7.4.
12. Jangan menaruh `<style>` besar di Blade; semua CSS di `public/css/storefront.css`.
13. Jangan memakai `$products->links()` default untuk katalog; wajib `$products->links('pagination.retro')`.
14. Jangan menambahkan sticky filter, marquee, parallax, atau animasi berulang.
15. Jangan commit `plans/`, `.agents/`, `skills-lock.json`, `node_modules/`, `public/build/`, atau file di luar daftar bagian 5.

---

## 15. Commit (hanya setelah diminta)

Stage file eksplisit, jangan `git add .`:

```powershell
git add public/css/storefront.css
git add resources/views/products/index.blade.php
git add resources/views/pagination/retro.blade.php
git add tests/Feature/CatalogFrontendTest.php
git commit -m "feat: retro catalog index page with print-style pager"
```

Dokumen ini (`plans/RENCANA-FRONTEND-KATALOG.md`) tidak ikut di-stage kecuali manusia memintanya.

---

## 16. Struktur Akhir yang Diharapkan

```
public/
└─ css/
   └─ storefront.css                  (diubah: blok katalog ditambahkan di akhir)

resources/views/
├─ pagination/
│  └─ retro.blade.php                 (baru)
├─ products/
│  ├─ index.blade.php                 (diubah total)
│  ├─ _retro-card.blade.php           (tidak diubah, dipakai katalog)
│  ├─ _tee.blade.php                  (tidak diubah)
│  ├─ _price.blade.php                (tidak diubah)
│  └─ _card.blade.php                 (tidak diubah, tidak dipakai lagi)
└─ layouts/
   └─ shop.blade.php                  (tidak diubah)

tests/Feature/
└─ CatalogFrontendTest.php            (baru)
```

---

## 17. Catatan Validasi Dokumen

Kode di dokumen ini sudah diterapkan sementara ke repo saat dokumen ditulis, diuji, lalu repo dikembalikan ke kondisi semula:

- `php artisan view:cache` sukses.
- `php artisan test --filter=CatalogFrontendTest` → **4 passed**.
- `php artisan test --filter=CatalogTest` → **17 passed**.
- QA layout pada 390, 560, 900, dan 1440 px: `document.documentElement.scrollWidth === window.innerWidth` selalu `true`.
- Temuan QA: grid 2 kolom di 390 px membuat `.retro-card` melebar keluar kolom karena `aspect-ratio` + `min-height: 250px` (lebar efektif ±260 px). Dokumen ini sudah direvisi ke 1 kolom di bawah 560 px dan menambahkan `.catalog-grid .retro-card { width: 100%; }`.
- Filter kategori, state pencarian kosong, chip aktif, reset link, pager, dan footer juga dicek visual pada 390 px.

Implementasi tetap tugas pembaca dokumen; tidak ada perubahan kode yang ditinggalkan oleh validasi ini.

Selesai. Jalankan seluruh checkpoint, pastikan **130 tes hijau**, laporkan hasil ke manusia, lalu tunggu instruksi commit.
