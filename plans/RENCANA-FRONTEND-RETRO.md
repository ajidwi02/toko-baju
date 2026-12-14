# Rencana Frontend Retro: Dashboard Admin + Beranda Toko

> Dokumen eksekusi untuk junior programmer atau model AI murah.
> Ikuti task berurutan. Jangan lompat task, jangan improvisasi di luar yang tertulis.
> Setiap kode di dokumen ini ditulis lengkap: salin apa adanya, lalu cek checkpoint.

**Tujuan fase:** memberi tampilan retro 80s–90s bergaya katalog cetak pada toko (beranda + shell toko) dan panel admin, tanpa build tool, dengan motion yang halus dan aksesibel.

**Urutan wajib:** dashboard admin dulu (Task 1), baru shell toko (Task 2), lalu beranda (Task 3).

**Target akhir:** 126 tes hijau (124 tes lama + 2 tes baru), beranda baru tampil di desktop & mobile tanpa merusak tes lama.

---

## 0. Cara Memakai Dokumen Ini

1. Baca bagian 1–6 sampai paham konteks dan batasan.
2. Kerjakan Task 0 → Task 5 berurutan.
3. Di akhir setiap task ada **Checkpoint**. Jalankan perintahnya dan pastikan hasilnya sesuai sebelum lanjut.
4. Kode CSS/Blade/SVG harus **persis** seperti di dokumen (boleh menambah komentar kode jika perlu).
5. Jika ada yang tidak cocok dengan kondisi repo, berhenti dan laporkan; jangan menebak.
6. Setelah semua task selesai, jalankan `php artisan test`; hasil wajib 126 passed.
7. Commit hanya jika manusia secara eksplisit menyuruh "commit".

---

## 1. Ringkasan & Ruang Lingkup

### 1.1 Yang dikerjakan

| Area | File | Hasil |
|---|---|---|
| Fondasi visual | `public/css/base.css` | Token warna, reset, tipografi dasar, notice, harga, grain |
| Panel admin | `public/css/admin.css`, `resources/views/layouts/app.blade.php`, `resources/views/layouts/navigation.blade.php`, `resources/views/admin/dashboard.blade.php`, `resources/views/admin/partials/flash.blade.php` | Shell admin gelap + dashboard "launcher" baru |
| Shell toko | `public/css/storefront.css`, `public/js/retro.js`, `resources/views/layouts/shop.blade.php`, `resources/views/layouts/_shop-links.blade.php`, `resources/views/partials/flash.blade.php`, `resources/views/partials/errors.blade.php` | Header/footer retro, menu mobile tanpa Alpine, notice baru |
| Beranda | `resources/views/home.blade.php`, `resources/views/home/_hero-art.blade.php`, `resources/views/home/_rack-card.blade.php`, `resources/views/products/_retro-card.blade.php`, `resources/views/products/_tee.blade.php`, `resources/views/products/_price.blade.php` | Hero cover, strip kategori, 4 kartu featured 2×2, sidebar rubrik, 4 kartu compact |
| Tes | `tests/Feature/FrontendAssetsTest.php` | 2 tes baru untuk CSS statis + dashboard |

### 1.2 Di luar scope (JANGAN dikerjakan di fase ini)

- Halaman katalog, detail produk, keranjang, checkout, alamat, pesanan, dan auth **tidak di-restyle**. Halaman itu tetap memakai markup lama (class Tailwind-nya mati). `base.css` + `admin.css` memberi gaya elemen dasar agar tetap terbaca, itu saja.
- `resources/views/layouts/guest.blade.php` tidak diubah (masih memuat `@vite` literal; diketahui, dibiarkan).
- Tidak ada perubahan controller, service, request, model, migration, seeder, atau route.
- Tidak ada build tool: jangan jalankan `npm`, jangan sentuh `package.json`, `vite.config.js`, `webpack.mix.js`, `tailwind.config.js`, `resources/css/app.css`, `resources/js/app.js`.
- Tidak ada gambar produk baru. Foto yang tidak ada ditangani fallback SVG kaos.
- Tidak ada statistik/grafik di dashboard (tidak ada controller baru).

### 1.3 Definisi selesai (DoD)

- `php artisan test` → **126 passed**, tanpa warning baru.
- Beranda menampilkan 8 produk aktif terbaru (4 featured 2×2 + 4 compact), "Toko Baju Online" tetap ada, "Produk 01"/nonaktif tidak tampil.
- Navbar tetap merender teks literal `Keranjang (N)` untuk user login dan `Keluar` untuk user login.
- Dashboard admin memuat `Kelola produk`, `Kelola kategori`, memakai `admin.css`, tanpa `@vite`.
- Layout responsif 360 px sampai 1440 px tanpa horizontal scroll tak sengaja.
- `prefers-reduced-motion: reduce` mematikan animasi/transisi dekoratif.
- Semua fokus keyboard terlihat.

---

## 2. Konteks & Temuan Audit (fakta repo)

| # | Temuan | Konsekuensi untuk pekerjaan |
|---|---|---|
| 1 | Tidak ada CSS yang dimuat di halaman mana pun. `layouts/app.blade.php` & `layouts/guest.blade.php` memakai `@vite(...)`, padahal Laravel 8.83 tidak punya Vite dan `public/build` tidak ada. Directive keluar sebagai teks literal. | Ganti dengan `<link rel="stylesheet" href="{{ asset('css/...') }}">`. Jangan coba memperbaiki Vite/Mix. |
| 2 | `layouts/shop.blade.php` hanya memuat Google Fonts Nunito; tidak ada stylesheet. | Tambahkan `base.css` + `storefront.css` + `retro.js` di layout ini. |
| 3 | Node v24.14.0 + Mix 6 berisiko gagal. `node_modules` ada tetapi tidak dipakai. | Semua CSS ditulis manual di `public/css`, tanpa kompilasi. |
| 4 | Tidak ada file gambar di `storage/app/public/products`; seluruh path seeder 404. | Setiap kartu produk wajib punya fallback SVG kaos di belakang `<img>`, plus `onerror` untuk menyembunyikan gambar rusak. |
| 5 | `tests/Feature/CatalogTest::test_guest_can_view_home_with_latest_active_products` mengharuskan beranda memuat "Toko Baju Online", "Produk 09" s/d "Produk 02", dan TIDAK memuat "Produk 01"/nonaktif. | Beranda wajib menampilkan seluruh 8 produk; copy "Toko Baju Online" wajib ada (footer). Jangan ubah urutan/limit di `HomeController`. |
| 6 | `tests/Feature/CartTest::test_navbar_badge_shows_total_quantity_with_single_query` mengharuskan teks literal `Keranjang (3)` untuk user login. | Di layout toko, teks cart harus tetap `Keranjang ({{ $cartItemCount }})` tanpa tag di tengah string. |
| 7 | `tests/Feature/CatalogTest::test_authenticated_customer_can_view_catalog` mengharuskan teks `Keluar`. | Tombol logout harus tetap berteks "Keluar" dan ada di DOM. |
| 8 | `layouts/app.blade.php` hanya dipakai halaman admin (auth memakai `layouts/guest.blade.php`; `resources/views/dashboard.blade.php` tidak terpakai). | Aman mengubah total layout app menjadi shell admin. |
| 9 | Semua view admin memakai `<x-app-layout>` dan class Tailwind mati; dashboard lama hanya berisi "Dashboard Admin" + 2 tombol. Tidak ada tes konten dashboard. | Rewrite dashboard bebas, tetapi pertahankan tautan ke `admin.products.index` & `admin.categories.index`. |
| 10 | `AppServiceProvider` meng-share `$cartItemCount` lewat view composer `layouts.shop` dengan tepat 1 query SUM. | Jangan pindahkan perhitungan cart ke view/partial; partial ikut menerima variabel dari layout. |
| 11 | `Model::preventLazyLoading` aktif di non-production. | Jangan query model di Blade. Kartu hanya memakai relasi yang sudah di-eager-load (`primaryImage`, `category`). |
| 12 | PHP 7.4.33. | Dilarang `match`, `?->`, named arguments, enum native, `str_contains`. Gunakan `optional()` dan `intdiv()`. |
| 13 | Seeder kategori: kaos, kemeja, celana, jaket, aksesoris; produk 79.000–299.000; deskripsi produk ada. | Pemetaan warna fallback kaos memakai slug kategori tersebut. |
| 14 | Baseline tes: 124 passed. | Tambah 2 tes baru; jangan mengubah tes lama. |

---

## 3. Brief Desain

### 3.1 Konsep

"Katalog cetak yang hidup." Toko terasa seperti lembar promo merch 80s–90s: kertas krem, tinta hitam pekat, gradient indigo, label stiker, harga raksasa, dan satu ilustrasi kaos tergantung. Admin terasa seperti ruang belakang toko: topbar stiker gelap, stamp ADMIN merah, konten krem padat dan fungsional.

Kata kunci: **paper, ink, sticker, condensed, giant price, cover, backstage**.

### 3.2 Prinsip yang dipertahankan dari `plans/design-spec-retro-merch-store.md`

1. Zona kartu: visual gradient indigo → krem di atas, informasi krem datar di bawah.
2. Harga selalu elemen terbesar di kartu.
3. Satu keluarga font condensed (Barlow Condensed) untuk teks informasi toko; Roboto Slab hanya untuk stamp/label kecil.
4. Fallback produk berupa cutout kaos dengan bayangan lembut.
5. Aksen warna berasal dari kategori produk (merah, hijau, oranye, kuning, indigo).
6. Sudut kartu tajam; label/pill sedikit membulat.
7. Grain halus di seluruh permukaan toko; admin tanpa grain agar teks tajam.

### 3.3 Uniqueness review (hindari default AI)

| Pola default yang ditolak | Pengganti di desain ini |
|---|---|
| Terracotta + cream + rounded-xl + soft shadow ala SaaS | Krem kertas + tinta hitam + sudut tajam + bingkai 2 px |
| Section bernomor 01/02/03 | Label rubrik: "Halaman depan", "Lanjutan halaman", "Rak" |
| Meta kelas "Design · Strategy · Motion" dengan titik tengah | Teks nyata berbahasa Indonesia, tanpa pemisah dekoratif |
| Panah `→` ditempel di setiap link | Link bergaris bawah tebal atau tombol berbingkai |
| Kardus gradient ungu-biru generik | Gradient indigo → mist → krem sesuai spec, selesai sebelum zona informasi |
| Foto stok besar + overlay gelap | Ilustrasi kaos SVG buatan sendiri + harga tag menggantung |
| Dashboard admin putih polos ala template | Topbar olive-hitam, stamp ADMIN merah, hero indigo, dua tile kontras |
| Marquee berjalan terus | Strip kategori statis yang bisa digeser horizontal di mobile |
| Animasi parallax di mana-mana | Satu gerakan masuk untuk cover, satu swing tag, reveal saat scroll |

### 3.4 Palet warna

| Token | Hex | Pemakaian |
|---|---|---|
| `--color-paper` | `#EDE6D2` | Latar toko, zona info kartu |
| `--color-paper-light` | `#F6F0DF` | Panel terangkat, tombol terang, admin panel |
| `--color-ink` | `#1B1B1B` | Teks utama, garis bingkai |
| `--color-ink-soft` | `#4A463A` | Teks sekunder |
| `--color-label-dark` | `#2B2A1E` | Label stiker, topbar admin, footer |
| `--color-label-text` | `#F4EFE0` | Teks di atas label gelap |
| `--color-indigo-900` | `#23226B` | Puncak gradient |
| `--color-indigo-700` | `#2F2E85` | Gradient atas |
| `--color-indigo-500` | `#4B4A9A` | Gradient tengah |
| `--color-mist` | `#B9B6C6` | Transisi ke krem |
| `--color-accent-red` | `#D3262B` | Aksen kaos, garis fokus link, stamp |
| `--color-accent-green` | `#1E8A4A` | Aksen kategori kemeja, notice sukses |
| `--color-accent-orange` | `#F29A1F` | CTA utama, fokus keyboard, border topbar |
| `--color-accent-yellow` | `#F7C531` | Tag harga, aksen admin |
| `--color-silver` | `#B8B9BE` | Fallback tone netral |

Catatan kontras: teks tinta di atas krem > 12:1; teks krem di atas label gelap > 10:1. Jangan menaruh teks kecil di area transisi gradient.

### 3.5 Tipografi

| Peran | Font | Bobot | Ukuran |
|---|---|---|---|
| Judul hero | Barlow Condensed | 800 | `clamp(44px, 8.4vw, 104px)` |
| Judul section | Barlow Condensed | 800 | `clamp(30px, 4vw, 46px)` |
| Nama produk kartu | Barlow Condensed | 800 | `clamp(14px, 4.4cqw, 21px)` |
| Deskripsi kartu | Barlow Condensed | 500 | `clamp(11px, 3.4cqw, 13px)` |
| Harga kartu | Barlow Condensed | 800 | `clamp(30px, 10.5cqw, 52px)` |
| Label/stamp | Roboto Slab | 700 | 8–11 px, tracking lebar |
| Body UI admin | system-ui | 400–600 | 13–16 px |

Font dimuat dari Google Fonts CDN: `Barlow+Condensed:wght@400;500;600;700;800` dan `Roboto+Slab:wght@700`, `display=swap`.

### 3.6 Spasi, bentuk, bayangan, motion

- Spasi: 4/8/12/16/24/32 px via `--space-1..8`; jarak section 56 px.
- Radius: label 3 px, pill 999 px, kartu 0.
- Bayangan: produk `drop-shadow(0 10px 14px rgba(0,0,0,.28))`; tag `6px 6px 0 rgba(27,27,27,.55)`; kartu hover lembut.
- Motion: `--ease-out: cubic-bezier(.2,.7,.2,1)`; cepat 180 ms, reveal 550 ms.
- Semua animasi dekoratif dimatikan saat `prefers-reduced-motion: reduce`.

### 3.7 Strategi aset

- Tanpa build. CSS statis di `public/css/`, JS di `public/js/retro.js`.
- Grain: data URI SVG `feTurbulence` di CSS, bukan file gambar.
- Ilustrasi kaos: SVG inline di partial Blade (bisa diwarnai per kategori).
- Foto produk: `<img>` dari `Storage::url(...)` bila ada, dengan SVG di belakang dan `onerror` menyembunyikan gambar rusak.
- Tidak memakai logo/artwork pihak ketiga. Wordmark toko ditulis teks.

---

## 4. Konsep Halaman

### 4.1 Dashboard admin (dikerjakan pertama)

Struktur: topbar stiker gelap → hero indigo "Katalog ada di tanganmu." → dua tile aksi (Produk gelap, Kategori terang) → strip kecil "Buka beranda".

Wireframe desktop:

```
┌──────────────────────────────────────────────────────────────────────┐
│ TOKO BAJU [ADMIN]   Dashboard  Produk  Kategori   Lihat toko  Ana [Keluar] │
├──────────────────────────────────────────────────────────────────────┤
│  ┌────────────────────────────────────────────────────────────────┐  │
│  │ PANEL PENGELOLA                                                │  │
│  │ KATALOG ADA DI TANGANMU.                                       │  │
│  │ Tambahkan barang baru, rapikan kategori, dan pastikan ...      │  │
│  │ ─────────────────────────────────────────────────────────      │  │
│  │ Masuk sebagai Ana · ana@example.com                            │  │
│  └────────────────────────────────────────────────────────────────┘  │
│  ┌──────────────────────────┐   ┌──────────────────────────┐         │
│  │ ETALASE                  │   │ RAK KATALOG              │         │
│  │ Produk                   │   │ Kategori                 │         │
│  │ Tambah barang baru...    │   │ Rapikan kelompok...      │         │
│  │ Kelola produk ──         │   │ Kelola kategori ──       │         │
│  └──────────────────────────┘   └──────────────────────────┘         │
│  ┌────────────────────────────────────────────────────────────────┐  │
│  │ Ingin melihat hasilnya dari sisi pembeli?        Buka beranda  │  │
│  └────────────────────────────────────────────────────────────────┘  │
└──────────────────────────────────────────────────────────────────────┘
```

Wireframe mobile (< 900 px): brand + tombol "Menu" di topbar; panel `<details>` berisi Dashboard/Produk/Kategori/Lihat toko/identitas user/Keluar; konten satu kolom.

Aturan:
- Topbar `position: sticky`, border bawah 4 px oranye.
- Stamp "Admin" miring -3°, border merah.
- Hero memakai `.grain` dan animasi masuk 450 ms.
- Tile Produk: latar `--color-label-dark`, teks krem, CTA kuning.
- Tile Kategori: latar `--color-paper-light`, border tinta, CTA merah.
- Teks tombol dashboard harus memuat literal "Kelola produk" dan "Kelola kategori".

### 4.2 Shell toko

Header sticky krem, border bawah 2 px tinta. Kiri wordmark "TOKO BAJU" + stamp "Katalog cetak"; kanan navigasi uppercase dan tombol Daftar/Masuk. Di bawah 820 px, nav diganti `<details>` "Menu" karena Alpine tidak dipakai.

Wireframe header:

```
TOKO BAJU            Beranda   Katalog   Keranjang (3)   Pesanan   Admin   Ana   Keluar
Katalog cetak
──────────────────────────────────── garis tinta 2px ────────────────────────────────────
```

Footer gelap: wordmark, kalimat singkat, tautan (Beranda/Katalog/Keranjang/Pesanan/Masuk), garis legal "© 2026 Toko Baju Online. Dicetak ulang untuk web." Teks "Toko Baju Online" wajib ada (tes).

Nav mobile:
- `<summary>` "Menu" dengan ikon tiga garis CSS.
- Panel krem border tinta + hard shadow, berisi tautan bertumpuk 44 px, identitas user (di dalam panel), dan tombol Keluar.
- Tidak butuh JavaScript.

### 4.3 Beranda

Urutan section:
1. **Hero cover** (indigo → krem): eyebrow, judul "Pakaian baru, cetakan lama.", lead 2 kalimat, dua tombol, ilustrasi kaos + tag harga menggantung (harga minimum produk).
2. **Strip kategori** (`id="kategori"`): label "Rak" + tautan kategori dipisah garis; overflow horizontal di mobile.
3. **Pilihan edisi ini**: heading + tautan "Semua produk"; grid kiri 2×2 kartu retro (4 produk pertama) dan sidebar "Rubrik" berisi kategori + deskripsi + "Lihat".
4. **Masih di edisi ini**: 4 produk sisa sebagai kartu compact horizontal (2 kolom desktop, 1 kolom mobile).
5. **Closing band** gelap: "Satu katalog, banyak pilihan." + CTA "Buka katalog".
6. Footer.

Copy final (jangan diganti tanpa alasan):
- Eyebrow hero: `Katalog cetak edisi web`
- Judul hero: `Pakaian baru, cetakan lama.`
- Lead hero: `Kaos, kemeja, dan jaket pilihan dengan rasa katalog merch lama. Telusuri edisinya, lalu pilih potongan yang cocok.`
- Tombol hero: `Lihat katalog`, `Telusuri kategori`
- Judul section 1: `Pilihan edisi ini` (small: `Halaman depan`)
- Judul section 2: `Masih di edisi ini` (small: `Lanjutan halaman`)
- Sidebar: `Rubrik`, `Jelajahi katalog per rak.`
- Closing: `Satu katalog, banyak pilihan.` / `Temukan potongan yang cocok, lalu lanjutkan ke keranjang saat sudah yakin.`
- Footer legal: `© {{ date('Y') }} Toko Baju Online. Dicetak ulang untuk web.`

Wireframe desktop:

```
┌ HERO gradient indigo → krem ─────────────────────────────────────────────┐
│ KATALOG CETAK EDISI WEB               [kaos SVG tergantung]              │
│ PAKAIAN BARU,                         ┌───────────────┐                  │
│ CETAKAN LAMA.                         │ MULAI DARI    │                  │
│ lead...                               │ Rp 79.000     │                  │
│ [Lihat katalog] [Telusuri kategori]   └───────────────┘                  │
└───────────────────────────────────────────────────────────────────────────┘
─ RAK │ KAOS │ KEMEJA │ CELANA │ JAKET │ AKSESORIS ─────────────────────────
┌ PILIHAN EDISI INI ─────────────────────────────┐  ┌ RUBRIK ────────────┐
│  [card 09]  [card 08]                          │  │ Kaos        Lihat  │
│  [card 07]  [card 06]                          │  │ Kemeja      Lihat  │
│                                                │  │ ...                │
└────────────────────────────────────────────────┘  └────────────────────┘
┌ MASIH DI EDISI INI ───────────────────────────────────────────────────────┐
│  [ tee | Produk 05 ]   [ tee | Produk 04 ]                               │
│  [ tee | Produk 03 ]   [ tee | Produk 02 ]                               │
└───────────────────────────────────────────────────────────────────────────┘
┌ closing band gelap ───────────────────────────────────────────────────────┐
│ SATU KATALOG, BANYAK PILIHAN.                        [Buka katalog]       │
└───────────────────────────────────────────────────────────────────────────┘
```

Wireframe mobile: semua section satu kolom; featured grid tetap 2 kolom (kartu mengecil); sidebar rubrik pindah ke bawah grid; rack 1 kolom; tag harga posisinya di kanan bawah area ilustrasi; tidak ada teks yang keluar layar.

Aturan kartu featured:
- Seluruh kartu satu `<a>` menuju detail.
- Header: label kategori stiker gelap + bar "Toko Baju".
- Media: gradient dari kartu, SVG kaos di belakang, foto di depan bila ada.
- Info: nama uppercase, deskripsi maksimal 2 baris, harga raksasa dengan `Rp` kecil dan `.000` superscript.
- Harga wajib punya `aria-label="Rp 149.000"` penuh; pecahan visual `aria-hidden`.
- Hover hanya di perangkat hover: naik 4 px + skala media 1.03.
- Focus keyboard outline oranye 3 px.

---

## 5. Motion Plan

| Elemen | Trigger | Properti | Durasi | Reduced motion |
|---|---|---|---|---|
| Hero eyebrow/judul/lead/tombol | page load | opacity 0→1, translateY 16px→0, stagger 70–80 ms | 500–550 ms | animasi dimatikan |
| Ilustrasi hero | page load | opacity + rise, delay 180 ms | 700 ms | dimatikan |
| Tag harga | looping | rotate 2.2° ↔ 4.4°, alternate | 4.5 s | dimatikan, tetap miring 3° |
| Section saat masuk viewport | IntersectionObserver | opacity + translateY 18px | 550 ms | langsung tampil |
| Kartu produk hover | hover desktop | translateY -4 px, media scale 1.03 | 180 ms | transisi ~0 |
| Tile dashboard hover | hover desktop | translateY -3 px + hard shadow | 180 ms | dimatikan |
| Dashboard masuk | page load | rise + stagger | 450 ms | dimatikan |
| Menu mobile | klik summary | buka/tutup native `<details>` | instan | instan |

Implementasi reveal:
- `retro.js` menambahkan class `reveal-ready` ke `<html>`, lalu mengamati `[data-reveal]`.
- CSS hanya menyembunyikan `[data-reveal]` bila `reveal-ready` sudah ada. Tanpa JS / JS gagal, konten tetap terlihat.
- Safety timeout 2500 ms menampilkan semua elemen jika observer tidak pernah terpicu.
- Elemen di atas lipatan (hero) tidak memakai `data-reveal`; memakai animasi CSS murni.

---

## 6. Peta File

### 6.1 Dibuat

| File | Isi |
|---|---|
| `public/css/base.css` | Token, reset, notice, harga, grain, skip link |
| `public/css/admin.css` | Shell admin, topbar, menu mobile, dashboard, fallback tabel/form |
| `public/css/storefront.css` | Header/footer toko, hero, strip kategori, kartu, rack, rubrik, closing, reveal |
| `public/js/retro.js` | Reveal on scroll, reduced motion, safety timeout |
| `resources/views/layouts/_shop-links.blade.php` | Daftar tautan nav toko (dipakai desktop & mobile) |
| `resources/views/home/_hero-art.blade.php` | SVG kaos + hanger |
| `resources/views/home/_rack-card.blade.php` | Kartu compact produk sisa |
| `resources/views/products/_retro-card.blade.php` | Kartu featured |
| `resources/views/products/_tee.blade.php` | SVG kaos berwarna per kategori |
| `resources/views/products/_price.blade.php` | Format harga retro |
| `tests/Feature/FrontendAssetsTest.php` | 2 tes aset statis + dashboard |

### 6.2 Diubah

| File | Perubahan |
|---|---|
| `resources/views/layouts/app.blade.php` | Ganti `@vite` + Nunito dengan font baru, `base.css`, `admin.css`; class body admin |
| `resources/views/layouts/navigation.blade.php` | Rewrite total menjadi topbar admin (tanpa Alpine) |
| `resources/views/admin/dashboard.blade.php` | Rewrite total menjadi hero + 2 tile + strip |
| `resources/views/admin/partials/flash.blade.php` | Class `.notice` |
| `resources/views/layouts/shop.blade.php` | Rewrite total shell toko + CSS/JS statis |
| `resources/views/partials/flash.blade.php` | Class `.notice` |
| `resources/views/partials/errors.blade.php` | Class `.notice` + list |
| `resources/views/home.blade.php` | Rewrite total beranda |

### 6.3 Tidak disentuh

`app/**`, `routes/**`, `database/**`, `resources/views/layouts/guest.blade.php`, `resources/views/products/index.blade.php`, `resources/views/products/show.blade.php`, `resources/views/cart/**`, `resources/views/checkout/**`, `resources/views/addresses/**`, `resources/views/orders/**`, `resources/views/admin/products/**`, `resources/views/admin/categories/**`, seluruh tes lama, `package.json`, `vite.config.js`, `webpack.mix.js`, `tailwind.config.js`, `resources/css/**`, `resources/js/**`.

---

## 7. Task 0 — `public/css/base.css`

**Tujuan:** menyediakan token, reset, utilitas, notice, dan format harga yang dipakai bersama oleh toko dan admin.

### 7.1 Langkah

1. Buat folder `public/css` (belum ada).
2. Buat file `public/css/base.css` dengan isi di bawah.
3. Jangan menambahkan stylesheet lain di file ini.

### 7.2 Kode lengkap

```css
/* ============================================================
   base.css — token, reset, utilitas dasar
   Dipakai oleh layout toko dan layout admin.
   ============================================================ */

:root {
  /* Warna */
  --color-paper: #EDE6D2;
  --color-paper-light: #F6F0DF;
  --color-ink: #1B1B1B;
  --color-ink-soft: #4A463A;
  --color-label-dark: #2B2A1E;
  --color-label-text: #F4EFE0;
  --color-indigo-900: #23226B;
  --color-indigo-700: #2F2E85;
  --color-indigo-500: #4B4A9A;
  --color-mist: #B9B6C6;
  --color-accent-red: #D3262B;
  --color-accent-green: #1E8A4A;
  --color-accent-orange: #F29A1F;
  --color-accent-yellow: #F7C531;
  --color-silver: #B8B9BE;

  /* Gradient */
  --gradient-card: linear-gradient(
    180deg,
    #23226B 0%,
    #2F2E85 28%,
    #4B4A9A 45%,
    #B9B6C6 58%,
    #EDE6D2 70%,
    #EDE6D2 100%
  );

  /* Font */
  --font-display: "Barlow Condensed", "Arial Narrow", sans-serif;
  --font-body: "Barlow Condensed", "Arial Narrow", sans-serif;
  --font-slab: "Roboto Slab", Georgia, serif;
  --font-ui: system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif;

  /* Layout */
  --container: 1180px;

  /* Spasi */
  --space-1: 4px;
  --space-2: 8px;
  --space-3: 12px;
  --space-4: 16px;
  --space-6: 24px;
  --space-8: 32px;

  /* Bentuk */
  --radius-label: 3px;
  --radius-pill: 999px;

  /* Bayangan */
  --shadow-product: drop-shadow(0 10px 14px rgba(0, 0, 0, 0.28));
  --shadow-product-flat: drop-shadow(0 6px 10px rgba(0, 0, 0, 0.2));

  /* Motion */
  --ease-out: cubic-bezier(0.2, 0.7, 0.2, 1);
  --dur-fast: 180ms;
  --dur-mid: 320ms;
}

*,
*::before,
*::after {
  box-sizing: border-box;
}

html {
  -webkit-text-size-adjust: 100%;
  scroll-behavior: smooth;
}

body {
  margin: 0;
  background: var(--color-paper);
  color: var(--color-ink);
  font-family: var(--font-ui);
  font-size: 16px;
  line-height: 1.5;
}

img,
svg,
video {
  display: block;
  max-width: 100%;
}

img {
  height: auto;
}

h1,
h2,
h3,
h4,
h5,
h6,
p,
figure,
blockquote,
dl,
dd {
  margin: 0;
}

ul,
ol {
  margin: 0;
  padding: 0;
  list-style: none;
}

table {
  width: 100%;
  border-collapse: collapse;
}

button,
input,
select,
textarea {
  font: inherit;
  color: inherit;
}

button {
  cursor: pointer;
}

a {
  color: inherit;
  text-decoration: none;
}

:focus-visible {
  outline: 3px solid var(--color-accent-orange);
  outline-offset: 3px;
}

::selection {
  background: var(--color-accent-orange);
  color: var(--color-ink);
}

/* ---------- Utilitas ---------- */

.visually-hidden {
  position: absolute !important;
  width: 1px;
  height: 1px;
  padding: 0;
  margin: -1px;
  overflow: hidden;
  clip: rect(0 0 0 0);
  white-space: nowrap;
  border: 0;
}

.skip-link {
  position: absolute;
  left: 12px;
  top: -100px;
  z-index: 200;
  padding: 10px 14px;
  background: var(--color-ink);
  color: var(--color-label-text);
  font: 700 14px/1 var(--font-display);
  text-transform: uppercase;
  letter-spacing: 0.08em;
}

.skip-link:focus {
  top: 12px;
}

.shop-wrap {
  width: 100%;
  max-width: var(--container);
  margin: 0 auto;
  padding-left: 16px;
  padding-right: 16px;
}

/* Grain: tempel class .grain pada elemen ber-position relative. */
.grain {
  position: relative;
}

.grain::after {
  content: "";
  position: absolute;
  inset: 0;
  z-index: 1;
  pointer-events: none;
  opacity: 0.06;
  mix-blend-mode: multiply;
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='160' height='160'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.8' numOctaves='2' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='160' height='160' filter='url(%23n)' opacity='1'/%3E%3C/svg%3E");
  background-size: 160px 160px;
}

/* ---------- Notice ---------- */

.notice {
  margin: 0 0 var(--space-4);
  padding: 12px 16px;
  background: var(--color-paper-light);
  border: 2px solid var(--color-ink);
  border-left-width: 8px;
  font: 500 14px/1.45 var(--font-ui);
}

.notice--success {
  border-left-color: var(--color-accent-green);
  background: #E9F0E2;
}

.notice--error {
  border-left-color: var(--color-accent-red);
  background: #F5E6E1;
}

.notice__title {
  margin: 0 0 4px;
  font: 700 12px/1.2 var(--font-display);
  text-transform: uppercase;
  letter-spacing: 0.12em;
}

.notice ul {
  margin-top: 6px;
  padding-left: 18px;
  list-style: disc;
}

/* ---------- Harga ---------- */

.price {
  display: flex;
  align-items: flex-start;
  margin: 0;
  font-family: var(--font-display);
  font-weight: 800;
  line-height: 0.85;
  letter-spacing: 0.01em;
  white-space: nowrap;
}

.price__currency {
  margin-top: 0.28em;
  margin-right: 3px;
  font-size: 0.38em;
}

.price__main {
  font-size: 1em;
}

.price__cents {
  margin-top: 0.1em;
  margin-left: 1px;
  font-size: 0.5em;
}

@media (prefers-reduced-motion: reduce) {
  html {
    scroll-behavior: auto;
  }
}
```

### 7.3 Checkpoint

```powershell
Test-Path public\css\base.css
```

Hasil harus `True`. Buka file dan pastikan tidak ada karakter aneh pada data URI grain (harus satu baris utuh).

---

## 8. Task 1 — Dashboard Admin (dikerjakan pertama)

**Tujuan:** mengubah panel admin menjadi shell retro "backstage" dan dashboard launcher. Halaman admin lain ikut memakai topbar baru; kontennya tidak di-restyle (hanya gaya elemen dasar).

### 8.1 `public/css/admin.css`

Buat file dengan isi lengkap berikut.

```css
/* ============================================================
   admin.css — shell panel admin
   ============================================================ */

.admin-body {
  min-height: 100vh;
  background: var(--color-paper);
  color: var(--color-ink);
  font-family: var(--font-ui);
}

.admin-shell {
  display: flex;
  flex-direction: column;
  min-height: 100vh;
}

/* ---------- Topbar ---------- */

.admin-topbar {
  position: sticky;
  top: 0;
  z-index: 50;
  background: var(--color-label-dark);
  color: var(--color-label-text);
  border-bottom: 4px solid var(--color-accent-orange);
}

.admin-topbar__inner {
  display: flex;
  align-items: center;
  gap: 18px;
  max-width: var(--container);
  margin: 0 auto;
  padding: 10px 16px;
}

.admin-brand {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  color: inherit;
}

.admin-brand__word {
  font: 800 24px/1 var(--font-display);
  text-transform: uppercase;
  letter-spacing: 0.03em;
}

.admin-brand__stamp {
  padding: 5px 6px;
  border: 2px solid var(--color-accent-red);
  color: var(--color-label-text);
  font: 700 9px/1 var(--font-slab);
  text-transform: uppercase;
  letter-spacing: 0.14em;
  transform: rotate(-3deg);
}

.admin-nav {
  display: none;
  align-items: center;
  gap: 2px;
  margin-left: 12px;
}

.admin-nav__link {
  padding: 12px 10px 10px;
  border-bottom: 3px solid transparent;
  color: #D5CEBB;
  font: 600 14px/1 var(--font-display);
  text-transform: uppercase;
  letter-spacing: 0.09em;
}

.admin-nav__link:hover {
  color: #FFFFFF;
}

.admin-nav__link.is-active {
  color: var(--color-accent-yellow);
  border-bottom-color: var(--color-accent-orange);
}

.admin-topbar__side {
  display: none;
  align-items: center;
  gap: 14px;
  margin-left: auto;
}

.admin-topbar__store {
  padding-bottom: 2px;
  border-bottom: 1px solid rgba(247, 197, 49, 0.5);
  color: var(--color-accent-yellow);
  font: 600 13px/1 var(--font-display);
  text-transform: uppercase;
  letter-spacing: 0.09em;
}

.admin-topbar__store:hover {
  color: #FFFFFF;
  border-color: #FFFFFF;
}

.admin-topbar__user {
  max-width: 160px;
  overflow: hidden;
  color: #C9C2AE;
  font: 500 13px/1 var(--font-ui);
  text-overflow: ellipsis;
  white-space: nowrap;
}

.admin-topbar__logout {
  padding: 7px 9px;
  border: 2px solid rgba(244, 239, 224, 0.35);
  background: none;
  color: var(--color-label-text);
  font: 700 11px/1 var(--font-display);
  text-transform: uppercase;
  letter-spacing: 0.1em;
}

.admin-topbar__logout:hover {
  border-color: var(--color-accent-orange);
  color: var(--color-accent-yellow);
}

/* ---------- Menu mobile (<details>) ---------- */

.admin-menu {
  position: relative;
  margin-left: auto;
}

.admin-menu__button {
  list-style: none;
  padding: 9px 12px;
  border: 2px solid rgba(244, 239, 224, 0.45);
  color: var(--color-label-text);
  font: 700 13px/1 var(--font-display);
  text-transform: uppercase;
  letter-spacing: 0.1em;
  cursor: pointer;
}

.admin-menu__button::-webkit-details-marker {
  display: none;
}

.admin-menu[open] .admin-menu__button {
  border-color: var(--color-accent-orange);
  color: var(--color-accent-yellow);
}

.admin-menu__panel {
  position: absolute;
  top: calc(100% + 10px);
  right: 0;
  display: grid;
  gap: 2px;
  width: min(78vw, 280px);
  padding: 8px;
  border: 2px solid var(--color-ink);
  background: var(--color-label-dark);
  box-shadow: 6px 6px 0 rgba(0, 0, 0, 0.35);
}

.admin-menu__panel a,
.admin-menu__panel button {
  display: block;
  width: 100%;
  padding: 11px 12px;
  border: 0;
  background: none;
  color: var(--color-label-text);
  font: 600 15px/1.2 var(--font-display);
  text-align: left;
  text-transform: uppercase;
  letter-spacing: 0.07em;
}

.admin-menu__panel a:hover,
.admin-menu__panel button:hover {
  background: rgba(255, 255, 255, 0.08);
  color: var(--color-accent-yellow);
}

.admin-menu__meta {
  margin-top: 4px;
  padding: 10px 12px 4px;
  border-top: 1px solid rgba(244, 239, 224, 0.2);
  color: #C9C2AE;
  font: 400 12px/1.45 var(--font-ui);
}

.admin-menu__meta strong {
  display: block;
  color: var(--color-label-text);
  font-weight: 600;
}

@media (min-width: 900px) {
  .admin-nav {
    display: flex;
  }

  .admin-topbar__side {
    display: flex;
  }

  .admin-menu {
    display: none;
  }
}

/* ---------- Header halaman (slot $header) ---------- */

.admin-pagehead {
  border-bottom: 2px solid var(--color-ink);
  background: var(--color-paper-light);
}

.admin-pagehead__inner {
  max-width: var(--container);
  margin: 0 auto;
  padding: 16px;
}

.admin-pagehead h2 {
  font: 800 32px/1 var(--font-display);
  text-transform: uppercase;
  letter-spacing: 0.01em;
}

/* ---------- Konten ---------- */

.admin-content {
  flex: 1;
  width: 100%;
  max-width: var(--container);
  margin: 0 auto;
  padding: 28px 16px 72px;
}

/* Fallback agar halaman admin lama (class Tailwind mati) tetap terbaca. */
.admin-content h2 {
  margin-bottom: 10px;
  font: 800 26px/1.1 var(--font-display);
  text-transform: uppercase;
}

.admin-content h3 {
  margin-bottom: 8px;
  font: 700 20px/1.2 var(--font-display);
  text-transform: uppercase;
}

.admin-content p {
  max-width: 72ch;
}

.admin-content table {
  border: 2px solid var(--color-ink);
  background: var(--color-paper-light);
}

.admin-content th,
.admin-content td {
  padding: 10px 12px;
  border-bottom: 1px solid rgba(27, 27, 27, 0.2);
  font-size: 14px;
  text-align: left;
  vertical-align: top;
}

.admin-content th {
  background: rgba(27, 27, 27, 0.06);
  font: 700 12px/1.2 var(--font-display);
  text-transform: uppercase;
  letter-spacing: 0.08em;
}

.admin-content input[type="text"],
.admin-content input[type="email"],
.admin-content input[type="password"],
.admin-content input[type="number"],
.admin-content input[type="url"],
.admin-content input[type="search"],
.admin-content input[type="file"],
.admin-content select,
.admin-content textarea {
  width: 100%;
  max-width: 460px;
  padding: 9px 10px;
  border: 2px solid rgba(27, 27, 27, 0.4);
  background: #FFFFFF;
}

.admin-content label {
  font-size: 13px;
  font-weight: 600;
}

.admin-content button[type="submit"] {
  padding: 9px 14px;
  border: 2px solid var(--color-ink);
  background: var(--color-label-dark);
  color: var(--color-label-text);
  font: 700 12px/1 var(--font-display);
  text-transform: uppercase;
  letter-spacing: 0.08em;
}

/* ---------- Dashboard ---------- */

.admin-hero {
  overflow: hidden;
  padding: clamp(24px, 5vw, 48px);
  border: 2px solid var(--color-ink);
  background: var(--color-indigo-900);
  color: var(--color-label-text);
}

.admin-hero > * {
  position: relative;
  z-index: 2;
}

.admin-hero__eyebrow {
  margin-bottom: 14px;
  color: var(--color-accent-yellow);
  font: 700 11px/1 var(--font-slab);
  text-transform: uppercase;
  letter-spacing: 0.18em;
}

.admin-hero h1 {
  max-width: 12ch;
  font: 800 clamp(40px, 7vw, 76px)/0.9 var(--font-display);
  text-transform: uppercase;
  letter-spacing: 0.005em;
}

.admin-hero p {
  max-width: 52ch;
  margin-top: 14px;
  color: #DDD7C6;
  font: 500 16px/1.45 var(--font-ui);
}

.admin-hero__meta {
  display: flex;
  flex-wrap: wrap;
  gap: 8px 20px;
  margin-top: 22px;
  padding-top: 16px;
  border-top: 1px solid rgba(244, 239, 224, 0.25);
  color: #C9C2AE;
  font: 500 12px/1.4 var(--font-ui);
}

.admin-hero__meta strong {
  color: var(--color-label-text);
  font-weight: 600;
}

.admin-launch {
  display: grid;
  grid-template-columns: 1fr;
  gap: 14px;
  margin-top: 20px;
}

@media (min-width: 720px) {
  .admin-launch {
    grid-template-columns: 1fr 1fr;
  }
}

.admin-tile {
  position: relative;
  display: flex;
  flex-direction: column;
  gap: 12px;
  min-height: 220px;
  padding: 22px;
  border: 2px solid var(--color-ink);
  background: var(--color-paper-light);
  color: var(--color-ink);
  transition: transform var(--dur-fast) var(--ease-out),
    box-shadow var(--dur-fast) var(--ease-out);
}

.admin-tile--dark {
  background: var(--color-label-dark);
  color: var(--color-label-text);
}

.admin-tile:hover {
  transform: translateY(-3px);
  box-shadow: 6px 6px 0 rgba(27, 27, 27, 0.25);
}

.admin-tile__icon {
  width: 40px;
  height: 40px;
  color: var(--color-accent-red);
}

.admin-tile--dark .admin-tile__icon {
  color: var(--color-accent-yellow);
}

.admin-tile__eyebrow {
  color: var(--color-accent-orange);
  font: 700 10px/1 var(--font-slab);
  text-transform: uppercase;
  letter-spacing: 0.16em;
}

.admin-tile h2 {
  margin: 0;
  font: 800 clamp(30px, 4vw, 44px)/1 var(--font-display);
  text-transform: uppercase;
}

.admin-tile p {
  max-width: 34ch;
  color: var(--color-ink-soft);
  font: 400 14px/1.5 var(--font-ui);
}

.admin-tile--dark p {
  color: #D5CEBB;
}

.admin-tile__cta {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  width: max-content;
  margin-top: auto;
  padding-bottom: 4px;
  border-bottom: 2px solid var(--color-accent-red);
  font: 700 13px/1 var(--font-display);
  text-transform: uppercase;
  letter-spacing: 0.1em;
}

.admin-tile--dark .admin-tile__cta {
  border-color: var(--color-accent-orange);
  color: var(--color-accent-yellow);
}

.admin-strip {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 10px 20px;
  margin-top: 14px;
  padding: 16px 20px;
  border: 2px solid var(--color-ink);
  background: var(--color-paper-light);
}

.admin-strip p {
  color: var(--color-ink-soft);
  font: 500 14px/1.4 var(--font-ui);
}

.admin-strip a {
  padding-bottom: 3px;
  border-bottom: 2px solid var(--color-accent-red);
  font: 700 12px/1 var(--font-display);
  text-transform: uppercase;
  letter-spacing: 0.1em;
}

/* ---------- Motion ---------- */

@keyframes admin-rise {
  from {
    opacity: 0;
    transform: translateY(12px);
  }
  to {
    opacity: 1;
    transform: none;
  }
}

.admin-hero,
.admin-tile,
.admin-strip {
  animation: admin-rise 0.45s var(--ease-out) both;
}

.admin-tile:nth-child(2) {
  animation-delay: 0.08s;
}

.admin-strip {
  animation-delay: 0.16s;
}

@media (prefers-reduced-motion: reduce) {
  .admin-hero,
  .admin-tile,
  .admin-strip {
    animation: none;
  }

  .admin-tile:hover {
    transform: none;
    box-shadow: none;
  }
}
```

### 8.2 `resources/views/layouts/app.blade.php` (timpa total)

```blade
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Admin — Toko Baju Online</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@400;500;600;700;800&family=Roboto+Slab:wght@700&display=swap" rel="stylesheet">

        <link rel="stylesheet" href="{{ asset('css/base.css') }}">
        <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    </head>
    <body class="admin-body">
        <div class="admin-shell">
            @include('layouts.navigation')

            @isset($header)
                <header class="admin-pagehead">
                    <div class="admin-pagehead__inner">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <main class="admin-content">
                {{ $slot }}
            </main>
        </div>
    </body>
</html>
```

Catatan: `@isset($header)` wajib karena dashboard baru tidak mengirim slot header. Jangan memakai `{{ $header }}` tanpa guard.

### 8.3 `resources/views/layouts/navigation.blade.php` (timpa total)

```blade
<header class="admin-topbar">
    <div class="admin-topbar__inner">
        <a class="admin-brand" href="{{ route('admin.dashboard') }}">
            <span class="admin-brand__word">Toko Baju</span>
            <span class="admin-brand__stamp">Admin</span>
        </a>

        <nav class="admin-nav" aria-label="Navigasi admin">
            <a href="{{ route('admin.dashboard') }}"
               class="admin-nav__link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}">
                Dashboard
            </a>
            <a href="{{ route('admin.products.index') }}"
               class="admin-nav__link {{ request()->routeIs('admin.products.*') ? 'is-active' : '' }}">
                Produk
            </a>
            <a href="{{ route('admin.categories.index') }}"
               class="admin-nav__link {{ request()->routeIs('admin.categories.*') ? 'is-active' : '' }}">
                Kategori
            </a>
        </nav>

        <div class="admin-topbar__side">
            <a class="admin-topbar__store" href="{{ route('home') }}">Lihat toko</a>
            <span class="admin-topbar__user">{{ Auth::user()->name }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="admin-topbar__logout">Keluar</button>
            </form>
        </div>

        <details class="admin-menu">
            <summary class="admin-menu__button">Menu</summary>
            <div class="admin-menu__panel">
                <a href="{{ route('admin.dashboard') }}">Dashboard</a>
                <a href="{{ route('admin.products.index') }}">Produk</a>
                <a href="{{ route('admin.categories.index') }}">Kategori</a>
                <a href="{{ route('home') }}">Lihat toko</a>
                <div class="admin-menu__meta">
                    <strong>{{ Auth::user()->name }}</strong>
                    {{ Auth::user()->email }}
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit">Keluar</button>
                </form>
            </div>
        </details>
    </div>
</header>
```

### 8.4 `resources/views/admin/dashboard.blade.php` (timpa total)

```blade
<x-app-layout>
    <section class="admin-hero grain">
        <p class="admin-hero__eyebrow">Panel pengelola</p>
        <h1>Katalog ada di tanganmu.</h1>
        <p>Tambahkan barang baru, rapikan kategori, dan pastikan etalase toko selalu siap dilihat pembeli.</p>
        <div class="admin-hero__meta">
            <span>Masuk sebagai <strong>{{ auth()->user()->name }}</strong></span>
            <span>{{ auth()->user()->email }}</span>
        </div>
    </section>

    <div class="admin-launch">
        <a class="admin-tile admin-tile--dark" href="{{ route('admin.products.index') }}">
            <svg class="admin-tile__icon" viewBox="0 0 40 40" fill="none" aria-hidden="true" focusable="false">
                <path d="M4 13 20 5l16 8v16l-16 8L4 29V13Z" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round"/>
                <path d="M4 13l16 8 16-8M20 21v16" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round"/>
            </svg>
            <span class="admin-tile__eyebrow">Etalase</span>
            <h2>Produk</h2>
            <p>Tambah barang baru, atur harga, dan perbarui stok sebelum masuk etalase.</p>
            <span class="admin-tile__cta">Kelola produk</span>
        </a>

        <a class="admin-tile" href="{{ route('admin.categories.index') }}">
            <svg class="admin-tile__icon" viewBox="0 0 40 40" fill="none" aria-hidden="true" focusable="false">
                <path d="M6 6h13l15 15-13 13L6 19V6Z" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round"/>
                <circle cx="14" cy="14" r="2.5" fill="currentColor"/>
            </svg>
            <span class="admin-tile__eyebrow">Rak katalog</span>
            <h2>Kategori</h2>
            <p>Rapikan kelompok barang agar pembeli mudah menjelajahi isi katalog.</p>
            <span class="admin-tile__cta">Kelola kategori</span>
        </a>
    </div>

    <div class="admin-strip">
        <p>Ingin melihat hasilnya dari sisi pembeli? Etalase selalu terbuka.</p>
        <a href="{{ route('home') }}">Buka beranda</a>
    </div>
</x-app-layout>
```

### 8.5 `resources/views/admin/partials/flash.blade.php` (timpa total)

```blade
@if (session('success'))
    <div class="notice notice--success" role="status">
        <p class="notice__title">Berhasil</p>
        <p>{{ session('success') }}</p>
    </div>
@endif

@if (session('error'))
    <div class="notice notice--error" role="alert">
        <p class="notice__title">Ada yang perlu dicek</p>
        <p>{{ session('error') }}</p>
    </div>
@endif
```

### 8.6 Checkpoint

```powershell
php artisan view:clear
php artisan view:cache
php artisan test --filter=AdminAccessTest
```

- `view:cache` harus sukses (tidak ada error Blade).
- AdminAccessTest harus 6 passed.
- Jalankan `php artisan serve`, login sebagai admin (dari seeder/user yang ada), buka `/admin`:
  - topbar gelap + stamp ADMIN miring,
  - hero "KATALOG ADA DI TANGANMU.",
  - dua tile tampil dan bisa diklik,
  - di lebar < 900 px tombol Menu membuka panel,
  - tombol Keluar berfungsi.

---

## 9. Task 2 — Shell Toko & Partial Notifikasi

**Tujuan:** memasang stylesheet/font/JS statis, mengganti header/footer toko menjadi gaya retro, menu mobile tanpa Alpine, dan merapikan notice.

### 9.1 `public/css/storefront.css`

Buat file dengan isi lengkap berikut (termasuk style beranda untuk Task 3; semuanya di file ini).

```css
/* ============================================================
   storefront.css — shell toko + beranda
   ============================================================ */

/* ---------- Dasar toko ---------- */

.shop-body {
  position: relative;
  display: flex;
  flex-direction: column;
  min-height: 100vh;
  background: var(--color-paper);
  color: var(--color-ink);
  font-family: var(--font-body);
}

/* Grain seluruh viewport. */
.shop-body::after {
  content: "";
  position: fixed;
  inset: 0;
  z-index: 90;
  pointer-events: none;
  opacity: 0.05;
  mix-blend-mode: multiply;
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='160' height='160'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.8' numOctaves='2' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='160' height='160' filter='url(%23n)' opacity='1'/%3E%3C/svg%3E");
  background-size: 160px 160px;
}

/* ---------- Header ---------- */

.shop-head {
  position: sticky;
  top: 0;
  z-index: 60;
  border-bottom: 2px solid var(--color-ink);
  background: var(--color-paper);
}

.shop-head__inner {
  display: flex;
  align-items: center;
  gap: 20px;
  min-height: 72px;
  padding-top: 10px;
  padding-bottom: 10px;
}

.shop-brand {
  display: inline-flex;
  flex-direction: column;
  gap: 3px;
}

.shop-brand__word {
  font: 800 26px/0.9 var(--font-display);
  text-transform: uppercase;
  letter-spacing: 0.04em;
}

.shop-brand__stamp {
  color: var(--color-ink-soft);
  font: 700 8px/1 var(--font-slab);
  text-transform: uppercase;
  letter-spacing: 0.22em;
}

.shop-nav {
  display: none;
  align-items: center;
  gap: 4px;
  margin-left: auto;
}

.shop-nav__link {
  padding: 12px 10px;
  border-bottom: 3px solid transparent;
  font: 600 15px/1 var(--font-display);
  text-transform: uppercase;
  letter-spacing: 0.08em;
}

.shop-nav__link:hover {
  border-bottom-color: var(--color-accent-orange);
}

.shop-nav__link.is-active {
  border-bottom-color: var(--color-accent-red);
  color: var(--color-ink);
}

.shop-nav__link--admin {
  color: var(--color-accent-red);
}

.shop-nav__link--cta {
  padding: 9px 12px;
  border: 2px solid var(--color-label-dark);
  background: var(--color-label-dark);
  color: var(--color-label-text);
}

.shop-nav__link--cta:hover {
  border-color: var(--color-ink);
  background: var(--color-accent-orange);
  color: var(--color-ink);
}

.shop-nav__user {
  max-width: 130px;
  padding-left: 6px;
  overflow: hidden;
  color: var(--color-ink-soft);
  font: 500 12px/1 var(--font-ui);
  text-overflow: ellipsis;
  white-space: nowrap;
}

.shop-nav__form {
  display: inline-flex;
  align-items: center;
  margin: 0;
}

.shop-nav__logout {
  padding: 10px 6px;
  border: 0;
  border-bottom: 2px solid transparent;
  background: none;
  font: 600 15px/1 var(--font-display);
  text-transform: uppercase;
  letter-spacing: 0.08em;
}

.shop-nav__logout:hover {
  border-bottom-color: var(--color-accent-red);
}

/* ---------- Menu mobile (<details>) ---------- */

.shop-menu {
  position: relative;
  margin-left: auto;
}

.shop-menu__button {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  list-style: none;
  padding: 9px 12px;
  border: 2px solid var(--color-ink);
  background: var(--color-paper-light);
  font: 700 14px/1 var(--font-display);
  text-transform: uppercase;
  letter-spacing: 0.1em;
  cursor: pointer;
}

.shop-menu__button::-webkit-details-marker {
  display: none;
}

.shop-menu__bars {
  position: relative;
  display: inline-block;
  width: 16px;
  height: 2px;
  background: var(--color-ink);
}

.shop-menu__bars::before,
.shop-menu__bars::after {
  content: "";
  position: absolute;
  left: 0;
  width: 16px;
  height: 2px;
  background: var(--color-ink);
}

.shop-menu__bars::before {
  top: -5px;
}

.shop-menu__bars::after {
  top: 5px;
}

.shop-menu[open] .shop-menu__button {
  border-color: var(--color-label-dark);
  background: var(--color-label-dark);
  color: var(--color-label-text);
}

.shop-menu[open] .shop-menu__bars,
.shop-menu[open] .shop-menu__bars::before,
.shop-menu[open] .shop-menu__bars::after {
  background: var(--color-label-text);
}

.shop-menu__panel {
  position: absolute;
  top: calc(100% + 10px);
  right: 0;
  z-index: 70;
  display: grid;
  gap: 2px;
  width: min(86vw, 320px);
  padding: 8px;
  border: 2px solid var(--color-ink);
  background: var(--color-paper-light);
  box-shadow: 6px 6px 0 var(--color-label-dark);
}

.shop-menu__panel .shop-nav__link {
  display: block;
  padding: 13px 12px;
  border-bottom: 1px solid rgba(27, 27, 27, 0.15);
}

.shop-menu__panel .shop-nav__link.is-active {
  background: var(--color-accent-orange);
}

.shop-menu__panel .shop-nav__link--cta {
  margin-top: 4px;
  border: 2px solid var(--color-label-dark);
  text-align: center;
}

.shop-menu__panel .shop-nav__form {
  display: block;
}

.shop-menu__panel .shop-nav__logout {
  width: 100%;
  padding: 13px 12px;
  border-top: 1px solid rgba(27, 27, 27, 0.15);
  text-align: left;
}

@media (min-width: 820px) {
  .shop-nav {
    display: flex;
  }

  .shop-menu {
    display: none;
  }
}

/* ---------- Main & footer ---------- */

.shop-main {
  flex: 1;
  width: 100%;
  max-width: var(--container);
  margin: 0 auto;
  padding: 26px 16px 72px;
}

.shop-foot {
  border-top: 4px solid var(--color-accent-orange);
  background: var(--color-label-dark);
  color: var(--color-label-text);
}

.shop-foot__inner {
  display: grid;
  gap: 18px;
  padding-top: 32px;
  padding-bottom: 28px;
}

.shop-foot__word {
  font: 800 30px/1 var(--font-display);
  text-transform: uppercase;
  letter-spacing: 0.03em;
}

.shop-foot__note {
  margin-top: 6px;
  color: #C9C2AE;
  font: 400 14px/1.4 var(--font-ui);
}

.shop-foot__links {
  display: flex;
  flex-wrap: wrap;
  gap: 6px 18px;
}

.shop-foot__links a {
  padding-bottom: 2px;
  border-bottom: 1px solid transparent;
  color: var(--color-label-text);
  font: 600 13px/1.4 var(--font-display);
  text-transform: uppercase;
  letter-spacing: 0.1em;
}

.shop-foot__links a:hover {
  border-bottom-color: var(--color-accent-orange);
  color: var(--color-accent-yellow);
}

.shop-foot__legal {
  padding-top: 14px;
  border-top: 1px solid rgba(244, 239, 224, 0.18);
  color: #A9A28D;
  font: 400 12px/1.5 var(--font-ui);
}

@media (min-width: 760px) {
  .shop-foot__inner {
    grid-template-columns: 1.4fr 1fr;
    align-items: start;
  }

  .shop-foot__legal {
    grid-column: 1 / -1;
  }
}

/* ---------- Tombol & tautan ---------- */

.retro-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 13px 20px;
  border: 2px solid var(--color-ink);
  background: var(--color-paper-light);
  color: var(--color-ink);
  font: 700 14px/1 var(--font-display);
  text-transform: uppercase;
  letter-spacing: 0.1em;
  transition: transform var(--dur-fast) var(--ease-out),
    box-shadow var(--dur-fast) var(--ease-out),
    background var(--dur-fast);
}

.retro-btn:hover {
  transform: translate(-1px, -1px);
  box-shadow: 4px 4px 0 var(--color-ink);
}

.retro-btn--solid {
  background: var(--color-accent-orange);
}

.retro-btn--ghost {
  border-color: var(--color-label-text);
  background: transparent;
  color: var(--color-label-text);
}

.retro-btn--ghost:hover {
  background: rgba(244, 239, 224, 0.08);
  box-shadow: 4px 4px 0 rgba(0, 0, 0, 0.45);
}

.retro-link {
  padding-bottom: 4px;
  border-bottom: 2px solid var(--color-accent-red);
  font: 700 13px/1 var(--font-display);
  text-transform: uppercase;
  letter-spacing: 0.1em;
}

.retro-link:hover {
  color: var(--color-accent-red);
}

.eyebrow {
  color: var(--color-ink-soft);
  font: 700 11px/1 var(--font-slab);
  text-transform: uppercase;
  letter-spacing: 0.2em;
}

/* ---------- Section ---------- */

.section {
  margin-top: 56px;
}

.section-head {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-end;
  justify-content: space-between;
  gap: 10px 20px;
  margin-bottom: 20px;
  padding-bottom: 12px;
  border-bottom: 2px solid var(--color-ink);
}

.section-title {
  font: 800 clamp(30px, 4vw, 46px)/0.95 var(--font-display);
  text-transform: uppercase;
  letter-spacing: 0.01em;
}

.section-title small {
  display: block;
  margin-bottom: 6px;
  color: var(--color-ink-soft);
  font: 700 11px/1 var(--font-slab);
  letter-spacing: 0.2em;
}

.home-empty {
  margin-top: 24px;
}

/* ---------- Reveal saat scroll ---------- */

.reveal-ready [data-reveal] {
  opacity: 0;
  transform: translateY(18px);
  transition: opacity 0.55s var(--ease-out), transform 0.55s var(--ease-out);
}

.reveal-ready [data-reveal].is-in {
  opacity: 1;
  transform: none;
}

@media (prefers-reduced-motion: reduce) {
  .reveal-ready [data-reveal] {
    opacity: 1;
    transform: none;
    transition: none;
  }
}
```

### 9.1 (lanjutan) Tambahkan ke bawah `public/css/storefront.css` yang sama

```css
/* ---------- Hero cover ---------- */

.hero {
  position: relative;
  overflow: hidden;
  border: 2px solid var(--color-ink);
  background: linear-gradient(
    180deg,
    #23226B 0%,
    #2F2E85 46%,
    #4B4A9A 78%,
    #4B4A9A 90%,
    #B9B6C6 97%,
    #EDE6D2 100%
  );
  color: var(--color-label-text);
}

.hero__grid {
  display: grid;
  gap: 10px;
  align-items: center;
  padding: clamp(20px, 4.5vw, 48px);
}

@media (min-width: 900px) {
  .hero__grid {
    grid-template-columns: minmax(0, 1.15fr) minmax(300px, 0.85fr);
    gap: 32px;
    min-height: 460px;
  }
}

.hero__copy {
  position: relative;
  z-index: 2;
}

.hero__eyebrow {
  color: var(--color-accent-yellow);
  font: 700 11px/1 var(--font-slab);
  text-transform: uppercase;
  letter-spacing: 0.22em;
}

.hero__title {
  max-width: 14ch;
  margin-top: 14px;
  color: var(--color-label-text);
  font: 800 clamp(44px, 8.4vw, 104px)/0.86 var(--font-display);
  text-transform: uppercase;
  letter-spacing: 0.005em;
}

.hero__lead {
  max-width: 46ch;
  margin-top: 16px;
  color: #E3DECF;
  font: 500 clamp(15px, 1.6vw, 18px)/1.45 var(--font-body);
}

.hero__actions {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  margin-top: 22px;
}

.hero__art {
  position: relative;
  z-index: 2;
  display: grid;
  place-items: center;
  min-height: 260px;
  padding: 12px 0 34px;
}

.hero__tee {
  width: min(100%, 380px);
  transform: rotate(-2deg);
  filter: drop-shadow(0 18px 22px rgba(0, 0, 0, 0.35));
}

.hero-tag {
  position: absolute;
  right: 4%;
  bottom: 6%;
  min-width: 150px;
  padding: 12px 16px 10px;
  border: 2px solid var(--color-ink);
  background: var(--color-accent-yellow);
  color: var(--color-ink);
  box-shadow: 6px 6px 0 rgba(27, 27, 27, 0.55);
  transform: rotate(3deg);
  transform-origin: top center;
  animation: tag-swing 4.5s ease-in-out infinite alternate;
}

.hero-tag::before {
  content: "";
  position: absolute;
  left: 26px;
  top: -42px;
  width: 2px;
  height: 42px;
  background: var(--color-ink);
}

.hero-tag__kicker {
  display: block;
  font: 700 9px/1 var(--font-slab);
  text-transform: uppercase;
  letter-spacing: 0.16em;
}

.hero-tag__amount {
  display: block;
  margin-top: 4px;
  font: 800 clamp(24px, 3vw, 32px)/0.9 var(--font-display);
  letter-spacing: 0.01em;
}

.hero-tag__note {
  display: block;
  margin-top: 4px;
  color: var(--color-ink-soft);
  font: 500 9px/1.2 var(--font-ui);
}

@keyframes tag-swing {
  from {
    transform: rotate(2.2deg);
  }
  to {
    transform: rotate(4.4deg);
  }
}

@keyframes cover-rise {
  from {
    opacity: 0;
    transform: translateY(16px);
  }
  to {
    opacity: 1;
    transform: none;
  }
}

.hero__eyebrow {
  animation: cover-rise 0.5s var(--ease-out) 0.05s both;
}

.hero__title {
  animation: cover-rise 0.55s var(--ease-out) 0.12s both;
}

.hero__lead {
  animation: cover-rise 0.55s var(--ease-out) 0.2s both;
}

.hero__actions {
  animation: cover-rise 0.55s var(--ease-out) 0.28s both;
}

.hero__art {
  animation: cover-rise 0.7s var(--ease-out) 0.18s both;
}

/* ---------- Strip kategori ---------- */

.cat-strip {
  margin-top: 18px;
  border-top: 2px solid var(--color-ink);
  border-bottom: 2px solid var(--color-ink);
  background: var(--color-paper-light);
}

.cat-strip__inner {
  display: flex;
  align-items: center;
  overflow-x: auto;
  padding: 10px 0;
  scrollbar-width: none;
}

.cat-strip__inner::-webkit-scrollbar {
  display: none;
}

.cat-strip__label {
  flex: 0 0 auto;
  margin-right: 14px;
  padding: 6px 14px 6px 0;
  border-right: 2px solid var(--color-ink);
  color: var(--color-ink-soft);
  font: 700 10px/1 var(--font-slab);
  text-transform: uppercase;
  letter-spacing: 0.16em;
}

.cat-strip a {
  flex: 0 0 auto;
  padding: 6px 16px;
  font: 700 16px/1 var(--font-display);
  text-transform: uppercase;
  letter-spacing: 0.08em;
  white-space: nowrap;
}

.cat-strip a + a {
  border-left: 1px solid rgba(27, 27, 27, 0.25);
}

.cat-strip a:hover {
  background: var(--color-accent-orange);
}

/* ---------- Layout featured + rubrik ---------- */

.featured-layout {
  display: grid;
  gap: 18px;
}

@media (min-width: 980px) {
  .featured-layout {
    grid-template-columns: minmax(0, 2.5fr) minmax(260px, 1fr);
    align-items: start;
  }
}

.featured-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14px;
}

@media (max-width: 420px) {
  .featured-grid {
    gap: 10px;
  }
}

/* ---------- Kartu featured ---------- */

.retro-card {
  position: relative;
  display: grid;
  grid-template-rows: auto minmax(0, 1fr) auto;
  aspect-ratio: 1 / 0.96;
  min-height: 250px;
  padding: 10px 12px 12px;
  border: 2px solid var(--color-ink);
  background: var(--gradient-card);
  overflow: hidden;
  isolation: isolate;
  container-type: inline-size;
  transition: transform var(--dur-fast) var(--ease-out),
    box-shadow var(--dur-fast) var(--ease-out);
}

.retro-card__head {
  display: flex;
  align-items: center;
  gap: 6px;
  position: relative;
  z-index: 2;
}

.retro-card__cat {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 5px 8px;
  border-radius: var(--radius-label);
  background: var(--color-label-dark);
  color: var(--color-label-text);
  font: 700 10px/1 var(--font-display);
  text-transform: uppercase;
  letter-spacing: 0.12em;
}

.retro-card__cat::before {
  content: "";
  width: 7px;
  height: 7px;
  background: var(--tone, var(--color-silver));
}

.retro-card__retailer {
  margin-left: auto;
  padding: 5px 8px;
  border-radius: var(--radius-label);
  background: var(--color-label-dark);
  color: var(--color-label-text);
  font: 700 9px/1 var(--font-display);
  text-transform: uppercase;
  letter-spacing: 0.16em;
}

@media (max-width: 379px) {
  .retro-card__retailer {
    display: none;
  }
}

.retro-card__media {
  position: relative;
  display: grid;
  place-items: center;
  min-height: 0;
  padding: 6px 0;
}

.retro-card__media .tee {
  position: absolute;
  top: 50%;
  left: 50%;
  width: auto;
  height: 80%;
  max-width: 88%;
  transform: translate(-50%, -50%);
  filter: var(--shadow-product);
  transition: transform var(--dur-fast) var(--ease-out);
}

.retro-card__img {
  position: absolute;
  inset: 0;
  z-index: 2;
  width: 100%;
  height: 100%;
  padding: 8px;
  object-fit: contain;
  transition: transform var(--dur-fast) var(--ease-out);
}

.retro-card__info {
  position: relative;
  z-index: 2;
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 8px;
  padding-top: 6px;
  color: var(--color-ink);
}

.retro-card__text {
  flex: 1 1 auto;
  min-width: 0;
}

.retro-card__name {
  display: block;
  font-size: clamp(14px, 2.2vw, 21px);
  font-family: var(--font-display);
  font-weight: 800;
  line-height: 1;
  text-transform: uppercase;
  letter-spacing: 0.01em;
}

.retro-card__desc {
  display: -webkit-box;
  margin-top: 3px;
  overflow: hidden;
  font-size: clamp(11px, 1.4vw, 13px);
  font-family: var(--font-body);
  font-weight: 500;
  line-height: 1.15;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
}

.retro-card .price {
  flex: 0 0 auto;
  font-size: clamp(30px, 4.4vw, 52px);
  color: var(--color-ink);
}

@supports (container-type: inline-size) {
  .retro-card__name {
    font-size: clamp(14px, 4.4cqw, 21px);
  }

  .retro-card__desc {
    font-size: clamp(11px, 3.4cqw, 13px);
  }

  .retro-card .price {
    font-size: clamp(30px, 10.5cqw, 52px);
  }
}

@media (hover: hover) {
  .retro-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 20px rgba(27, 27, 27, 0.18);
  }

  .retro-card:hover .retro-card__img {
    transform: scale(1.03);
  }

  .retro-card:hover .tee {
    transform: translate(-50%, -50%) scale(1.03);
  }
}

/* ---------- Rubrik ---------- */

.rubric {
  border: 2px solid var(--color-ink);
  background: var(--color-paper-light);
}

.rubric__head {
  padding: 12px 16px;
  background: var(--color-label-dark);
  color: var(--color-label-text);
  font: 800 22px/1 var(--font-display);
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

.rubric__lead {
  padding: 12px 16px;
  border-bottom: 1px solid rgba(27, 27, 27, 0.2);
  color: var(--color-ink-soft);
  font: 400 13px/1.5 var(--font-ui);
}

.rubric__list li + li {
  border-top: 1px solid rgba(27, 27, 27, 0.2);
}

.rubric__link {
  display: block;
  padding: 12px 16px;
}

.rubric__link:hover {
  background: var(--color-accent-yellow);
}

.rubric__name {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  font: 700 18px/1.1 var(--font-display);
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

.rubric__name span {
  color: var(--color-accent-red);
  font: 700 10px/1 var(--font-slab);
  letter-spacing: 0.12em;
}

.rubric__desc {
  display: -webkit-box;
  margin-top: 4px;
  overflow: hidden;
  color: var(--color-ink-soft);
  font: 400 12px/1.4 var(--font-ui);
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
}

/* ---------- Kartu compact (rack) ---------- */

.rack-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: 12px;
}

@media (min-width: 720px) {
  .rack-grid {
    grid-template-columns: 1fr 1fr;
  }
}

.rack-card {
  display: grid;
  grid-template-columns: 104px minmax(0, 1fr);
  align-items: stretch;
  min-height: 116px;
  border: 2px solid var(--color-ink);
  background: var(--color-paper-light);
  transition: transform var(--dur-fast) var(--ease-out),
    box-shadow var(--dur-fast) var(--ease-out);
}

@media (hover: hover) {
  .rack-card:hover {
    transform: translateX(3px);
    box-shadow: -4px 4px 0 var(--color-label-dark);
  }
}

.rack-card__media {
  position: relative;
  display: block;
  overflow: hidden;
  border-right: 2px solid var(--color-ink);
  background: linear-gradient(
    180deg,
    var(--color-indigo-700),
    var(--color-indigo-500) 55%,
    var(--color-mist)
  );
}

.rack-card__media .tee {
  position: absolute;
  top: 50%;
  left: 50%;
  width: 78%;
  height: auto;
  transform: translate(-50%, -50%);
  filter: var(--shadow-product-flat);
}

.rack-card__media img {
  position: absolute;
  inset: 0;
  z-index: 2;
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.rack-card__body {
  display: flex;
  flex-direction: column;
  justify-content: center;
  gap: 4px;
  padding: 12px 14px;
}

.rack-card__cat {
  color: var(--color-accent-red);
  font: 700 9px/1 var(--font-display);
  text-transform: uppercase;
  letter-spacing: 0.14em;
}

.rack-card__name {
  font: 800 19px/1.05 var(--font-display);
  text-transform: uppercase;
}

.rack-card .price {
  margin-top: 2px;
  font-size: 22px;
}

/* ---------- Closing band ---------- */

.closing-band {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 16px 24px;
  margin-top: 56px;
  padding: clamp(24px, 4vw, 44px);
  border: 2px solid var(--color-ink);
  background: var(--color-label-dark);
  color: var(--color-label-text);
}

.closing-band__title {
  font: 800 clamp(28px, 4vw, 44px)/0.95 var(--font-display);
  text-transform: uppercase;
}

.closing-band__text {
  max-width: 46ch;
  margin-top: 8px;
  color: #D5CEBB;
  font: 400 14px/1.5 var(--font-ui);
}

/* ---------- Reduced motion ---------- */

@media (prefers-reduced-motion: reduce) {
  *,
  *::before,
  *::after {
    animation-duration: 0.001ms !important;
    animation-iteration-count: 1 !important;
    transition-duration: 0.001ms !important;
  }

  .hero-tag {
    animation: none;
    transform: rotate(3deg);
  }
}
```

### 9.2 `public/js/retro.js`

```js
(function () {
  "use strict";

  document.documentElement.classList.add("reveal-ready");

  var reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  var items = document.querySelectorAll("[data-reveal]");

  function showAll() {
    for (var i = 0; i < items.length; i++) {
      items[i].classList.add("is-in");
    }
  }

  if (reduceMotion || !("IntersectionObserver" in window)) {
    showAll();
    return;
  }

  var observer = new IntersectionObserver(
    function (entries) {
      for (var i = 0; i < entries.length; i++) {
        if (entries[i].isIntersecting) {
          entries[i].target.classList.add("is-in");
          observer.unobserve(entries[i].target);
        }
      }
    },
    { threshold: 0.12, rootMargin: "0px 0px -40px 0px" }
  );

  for (var j = 0; j < items.length; j++) {
    observer.observe(items[j]);
  }

  // Jaring aman: jika observer tidak pernah terpicu, tampilkan semuanya.
  window.setTimeout(showAll, 2500);
})();
```

### 9.3 `resources/views/layouts/shop.blade.php` (timpa total)

```blade
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', config('app.name', 'Toko Baju Online'))</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@400;500;600;700;800&family=Roboto+Slab:wght@700&display=swap" rel="stylesheet">

        <link rel="stylesheet" href="{{ asset('css/base.css') }}">
        <link rel="stylesheet" href="{{ asset('css/storefront.css') }}">
    </head>
    <body class="shop-body">
        <a class="skip-link" href="#konten">Lompat ke konten</a>

        <header class="shop-head">
            <div class="shop-wrap shop-head__inner">
                <a class="shop-brand" href="{{ route('home') }}">
                    <span class="shop-brand__word">Toko Baju</span>
                    <span class="shop-brand__stamp">Katalog cetak</span>
                </a>

                <nav class="shop-nav" aria-label="Navigasi toko">
                    @include('layouts._shop-links', ['mobile' => false])
                </nav>

                <details class="shop-menu">
                    <summary class="shop-menu__button">
                        <span class="shop-menu__bars" aria-hidden="true"></span>
                        Menu
                    </summary>
                    <div class="shop-menu__panel">
                        @include('layouts._shop-links', ['mobile' => true])
                    </div>
                </details>
            </div>
        </header>

        <main id="konten" class="shop-main">
            @include('partials.flash')
            @include('partials.errors')

            @yield('content')
        </main>

        <footer class="shop-foot">
            <div class="shop-wrap shop-foot__inner">
                <div class="shop-foot__brand">
                    <p class="shop-foot__word">Toko Baju</p>
                    <p class="shop-foot__note">Pakaian dengan rasa katalog cetak lama.</p>
                </div>

                <nav class="shop-foot__links" aria-label="Navigasi kaki">
                    <a href="{{ route('home') }}">Beranda</a>
                    <a href="{{ route('products.index') }}">Katalog</a>
                    <a href="{{ route('cart.index') }}">Keranjang</a>
                    @auth
                        <a href="{{ route('orders.index') }}">Pesanan</a>
                    @else
                        <a href="{{ route('login') }}">Masuk</a>
                    @endauth
                </nav>

                <p class="shop-foot__legal">&copy; {{ date('Y') }} Toko Baju Online. Dicetak ulang untuk web.</p>
            </div>
        </footer>

        <script src="{{ asset('js/retro.js') }}" defer></script>
    </body>
</html>
```

Catatan penting: jangan mengubah teks `Keranjang ({{ $cartItemCount }})` di partial dan jangan menghapus teks `Keluar`; dua tes lama bergantung pada teks itu.

### 9.4 `resources/views/layouts/_shop-links.blade.php` (baru)

```blade
@php
    $mobile = $mobile ?? false;
@endphp

<a href="{{ route('home') }}"
   class="shop-nav__link {{ request()->routeIs('home') ? 'is-active' : '' }}">
    Beranda
</a>

<a href="{{ route('products.index') }}"
   class="shop-nav__link {{ request()->routeIs('products.*') ? 'is-active' : '' }}">
    Katalog
</a>

@auth
    <a href="{{ route('cart.index') }}"
       class="shop-nav__link {{ request()->routeIs('cart.*') ? 'is-active' : '' }}">
        Keranjang ({{ $cartItemCount }})
    </a>
@else
    <a href="{{ route('cart.index') }}"
       class="shop-nav__link {{ request()->routeIs('cart.*') ? 'is-active' : '' }}">
        Keranjang
    </a>
@endauth

@auth
    <a href="{{ route('orders.index') }}"
       class="shop-nav__link {{ request()->routeIs('orders.*') ? 'is-active' : '' }}">
        Pesanan
    </a>

    @if (auth()->user()->isAdmin())
        <a href="{{ route('admin.dashboard') }}" class="shop-nav__link shop-nav__link--admin">
            Admin
        </a>
    @endif

    @if (! $mobile)
        <span class="shop-nav__user">{{ auth()->user()->name }}</span>
    @endif

    <form method="POST" action="{{ route('logout') }}" class="shop-nav__form">
        @csrf
        <button type="submit" class="shop-nav__logout">Keluar</button>
    </form>
@else
    <a href="{{ route('login') }}" class="shop-nav__link">Masuk</a>
    <a href="{{ route('register') }}" class="shop-nav__link shop-nav__link--cta">Daftar</a>
@endauth
```

### 9.5 `resources/views/partials/flash.blade.php` (timpa total)

```blade
@if (session('success'))
    <div class="notice notice--success" role="status">
        <p class="notice__title">Berhasil</p>
        <p>{{ session('success') }}</p>
    </div>
@endif

@if (session('error'))
    <div class="notice notice--error" role="alert">
        <p class="notice__title">Ada yang perlu dicek</p>
        <p>{{ session('error') }}</p>
    </div>
@endif
```

### 9.6 `resources/views/partials/errors.blade.php` (timpa total)

```blade
@if ($errors->any())
    <div class="notice notice--error" role="alert">
        <p class="notice__title">Periksa kembali input Anda</p>
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
```

### 9.7 Checkpoint

```powershell
php artisan view:cache
php artisan test --filter=CatalogTest
php artisan test --filter=CartTest
```

- `view:cache` sukses.
- CatalogTest & CartTest tetap hijau (perhatikan `Keranjang (3)` dan `Keluar`).
- Manual di browser:
  - `/` dan `/products` memakai header krem sticky + footer gelap.
  - Perkecil lebar ke < 820 px, tombol Menu membuka panel dan tautan bisa diklik.
  - Badge cart user login berbunyi `Keranjang (N)`.

---

## 10. Task 3 — Beranda

**Tujuan:** mengganti beranda lama dengan cover retro, strip kategori, 4 kartu featured 2×2, sidebar rubrik, dan 4 kartu compact. Semua 8 produk dari controller tetap tampil.

### 10.1 `resources/views/products/_tee.blade.php` (baru)

SVG kaos untuk fallback gambar. Warna kategori: kaos merah, kemeja hijau, celana indigo, jaket oranye, aksesoris kuning, lainnya silver.

```blade
@php
    $palette = [
        'red' => ['#D3262B', '#F4EFE0'],
        'green' => ['#1E8A4A', '#F4EFE0'],
        'indigo' => ['#2F2E85', '#F4EFE0'],
        'orange' => ['#F29A1F', '#1B1B1B'],
        'yellow' => ['#F7C531', '#1B1B1B'],
        'silver' => ['#B8B9BE', '#1B1B1B'],
    ];
    $colors = $palette[$tone ?? 'silver'] ?? $palette['silver'];
@endphp

<svg class="tee {{ $class ?? '' }}" viewBox="0 0 240 220" aria-hidden="true" focusable="false">
    <ellipse cx="120" cy="206" rx="70" ry="8" fill="#1B1B1B" opacity="0.18"/>
    <path d="M84 28 L66 36 L30 64 L52 100 L72 88 L72 196 Q72 202 78 202 L162 202 Q168 202 168 196 L168 88 L188 100 L210 64 L174 36 L156 28 Q148 44 120 44 Q92 44 84 28 Z"
          fill="{{ $colors[0] }}" stroke="#1B1B1B" stroke-width="4" stroke-linejoin="round"/>
    <path d="M84 28 Q120 54 156 28" fill="none" stroke="#1B1B1B" stroke-width="4"/>
    <text x="120" y="130" text-anchor="middle" font-family="Barlow Condensed, Arial Narrow, sans-serif"
          font-size="26" font-weight="800" letter-spacing="2" fill="{{ $colors[1] }}">TOKO</text>
    <text x="120" y="158" text-anchor="middle" font-family="Barlow Condensed, Arial Narrow, sans-serif"
          font-size="26" font-weight="800" letter-spacing="2" fill="{{ $colors[1] }}">BAJU</text>
</svg>
```

### 10.2 `resources/views/products/_price.blade.php` (baru)

```blade
@php
    $price = (int) $price;

    if ($price >= 1000) {
        $main = number_format(intdiv($price, 1000), 0, ',', '.');
        $suffix = '.'.str_pad($price % 1000, 3, '0', STR_PAD_LEFT);
    } else {
        $main = number_format($price, 0, ',', '.');
        $suffix = '';
    }
@endphp

<p class="price {{ $class ?? '' }}" aria-label="Rp {{ number_format($price, 0, ',', '.') }}">
    <span class="price__currency" aria-hidden="true">Rp</span><span class="price__main" aria-hidden="true">{{ $main }}</span>@if ($suffix !== '')<sup class="price__cents" aria-hidden="true">{{ $suffix }}</sup>@endif
</p>
```

Contoh hasil: `99000` → `Rp` + `99` + `.000`; `149500` → `Rp` + `149` + `.500`; `500` → `Rp` + `500`.

### 10.3 `resources/views/products/_retro-card.blade.php` (baru)

```blade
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

    $category = $product->category;
    $categoryName = optional($category)->name ?: 'Katalog';
    $tone = $toneMap[optional($category)->slug] ?? 'silver';
    $toneHex = $toneHexMap[$tone];
    $fallbackDescription = 'Koleksi '.$categoryName.'.';
@endphp

<a class="retro-card" href="{{ route('products.show', $product->slug) }}" style="--tone: {{ $toneHex }}">
    <div class="retro-card__head">
        <span class="retro-card__cat">{{ $categoryName }}</span>
        <span class="retro-card__retailer">Toko Baju</span>
    </div>

    <div class="retro-card__media">
        @include('products._tee', ['tone' => $tone])

        @if ($product->primaryImage)
            <img class="retro-card__img"
                 src="{{ Storage::url($product->primaryImage->image_path) }}"
                 alt="{{ $product->name }}"
                 width="480"
                 height="480"
                 loading="lazy"
                 onerror="this.remove()">
        @endif
    </div>

    <div class="retro-card__info">
        <div class="retro-card__text">
            <span class="retro-card__name">{{ $product->name }}</span>
            <span class="retro-card__desc">{{ $product->description ?: $fallbackDescription }}</span>
        </div>

        @include('products._price', ['price' => $product->price, 'class' => 'retro-card__price'])
    </div>
</a>
```

### 10.4 `resources/views/home/_rack-card.blade.php` (baru)

```blade
@php
    $toneMap = [
        'kaos' => 'red',
        'kemeja' => 'green',
        'celana' => 'indigo',
        'jaket' => 'orange',
        'aksesoris' => 'yellow',
    ];

    $category = $product->category;
    $categoryName = optional($category)->name ?: 'Katalog';
    $tone = $toneMap[optional($category)->slug] ?? 'silver';
@endphp

<a class="rack-card" href="{{ route('products.show', $product->slug) }}">
    <div class="rack-card__media">
        @include('products._tee', ['tone' => $tone])

        @if ($product->primaryImage)
            <img src="{{ Storage::url($product->primaryImage->image_path) }}"
                 alt="{{ $product->name }}"
                 width="480"
                 height="480"
                 loading="lazy"
                 onerror="this.remove()">
        @endif
    </div>

    <div class="rack-card__body">
        <span class="rack-card__cat">{{ $categoryName }}</span>
        <span class="rack-card__name">{{ $product->name }}</span>
        @include('products._price', ['price' => $product->price, 'class' => 'rack-card__price'])
    </div>
</a>
```

### 10.5 `resources/views/home/_hero-art.blade.php` (baru)

```blade
<svg class="hero__tee" viewBox="0 0 360 340" aria-hidden="true" focusable="false">
    <path d="M180 62 C180 34 146 34 146 54" fill="none" stroke="#F4EFE0" stroke-width="5" stroke-linecap="round"/>
    <path d="M180 62 L138 74 L222 74 Z" fill="none" stroke="#F4EFE0" stroke-width="5" stroke-linejoin="round"/>
    <ellipse cx="180" cy="314" rx="82" ry="10" fill="#000000" opacity="0.22"/>
    <path d="M118 78 L92 90 L40 128 L74 176 L108 156 L108 296 Q108 306 118 306 L242 306 Q252 306 252 296 L252 156 L286 176 L320 128 L268 90 L242 78 Q230 102 180 102 Q130 102 118 78 Z"
          fill="#F6F0DF" stroke="#1B1B1B" stroke-width="4" stroke-linejoin="round"/>
    <path d="M118 78 Q180 118 242 78" fill="none" stroke="#1B1B1B" stroke-width="4"/>
    <text x="180" y="184" text-anchor="middle" font-family="Barlow Condensed, Arial Narrow, sans-serif"
          font-size="34" font-weight="800" letter-spacing="3" fill="#D3262B">TOKO</text>
    <text x="180" y="218" text-anchor="middle" font-family="Barlow Condensed, Arial Narrow, sans-serif"
          font-size="34" font-weight="800" letter-spacing="3" fill="#D3262B">BAJU</text>
    <rect x="146" y="234" width="68" height="4" fill="#1B1B1B"/>
</svg>
```

### 10.6 `resources/views/home.blade.php` (timpa total)

```blade
@extends('layouts.shop')

@section('title', 'Beranda — Toko Baju Online')

@section('content')
    @php
        $featured = $products->take(4);
        $rest = $products->slice(4)->values();
        $minPrice = $products->min('price');
    @endphp

    <section class="hero" aria-labelledby="hero-title">
        <div class="hero__grid">
            <div class="hero__copy">
                <p class="hero__eyebrow">Katalog cetak edisi web</p>
                <h1 class="hero__title" id="hero-title">Pakaian baru, cetakan lama.</h1>
                <p class="hero__lead">Kaos, kemeja, dan jaket pilihan dengan rasa katalog merch lama. Telusuri edisinya, lalu pilih potongan yang cocok.</p>
                <div class="hero__actions">
                    <a class="retro-btn retro-btn--solid" href="{{ route('products.index') }}">Lihat katalog</a>
                    <a class="retro-btn retro-btn--ghost" href="#kategori">Telusuri kategori</a>
                </div>
            </div>

            <div class="hero__art">
                @include('home._hero-art')

                @if ($products->isNotEmpty())
                    <figure class="hero-tag">
                        <span class="hero-tag__kicker">Mulai dari</span>
                        <span class="hero-tag__amount">Rp {{ number_format($minPrice, 0, ',', '.') }}</span>
                        <span class="hero-tag__note">Harga di katalog</span>
                    </figure>
                @endif
            </div>
        </div>
    </section>

    @if ($categories->isNotEmpty())
        <nav class="cat-strip" id="kategori" aria-label="Kategori produk">
            <div class="cat-strip__inner">
                <span class="cat-strip__label">Rak</span>
                @foreach ($categories as $category)
                    <a href="{{ route('products.index', ['category' => $category->slug]) }}">{{ $category->name }}</a>
                @endforeach
            </div>
        </nav>
    @endif

    @if ($products->isNotEmpty())
        <section class="section" aria-labelledby="featured-title" data-reveal>
            <div class="section-head">
                <h2 class="section-title" id="featured-title">
                    <small>Halaman depan</small>
                    Pilihan edisi ini
                </h2>
                <a class="retro-link" href="{{ route('products.index') }}">Semua produk</a>
            </div>

            <div class="featured-layout">
                <div class="featured-grid">
                    @foreach ($featured as $product)
                        @include('products._retro-card', ['product' => $product])
                    @endforeach
                </div>

                @if ($categories->isNotEmpty())
                    <aside class="rubric" aria-labelledby="rubric-title">
                        <h3 class="rubric__head" id="rubric-title">Rubrik</h3>
                        <p class="rubric__lead">Jelajahi katalog per rak.</p>
                        <ul class="rubric__list">
                            @foreach ($categories as $category)
                                <li>
                                    <a class="rubric__link" href="{{ route('products.index', ['category' => $category->slug]) }}">
                                        <span class="rubric__name">{{ $category->name }} <span>Lihat</span></span>
                                        @if ($category->description)
                                            <span class="rubric__desc">{{ $category->description }}</span>
                                        @endif
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </aside>
                @endif
            </div>
        </section>

        @if ($rest->isNotEmpty())
            <section class="section" aria-labelledby="rack-title" data-reveal>
                <div class="section-head">
                    <h2 class="section-title" id="rack-title">
                        <small>Lanjutan halaman</small>
                        Masih di edisi ini
                    </h2>
                    <a class="retro-link" href="{{ route('products.index') }}">Buka katalog</a>
                </div>

                <div class="rack-grid">
                    @foreach ($rest as $product)
                        @include('home._rack-card', ['product' => $product])
                    @endforeach
                </div>
            </section>
        @endif
    @else
        <p class="notice home-empty">Belum ada produk di edisi ini. Silakan kembali lagi nanti.</p>
    @endif

    <section class="closing-band" data-reveal>
        <div>
            <h2 class="closing-band__title">Satu katalog, banyak pilihan.</h2>
            <p class="closing-band__text">Temukan potongan yang cocok, lalu lanjutkan ke keranjang saat sudah yakin.</p>
        </div>
        <a class="retro-btn retro-btn--solid" href="{{ route('products.index') }}">Buka katalog</a>
    </section>
@endsection
```

### 10.7 Checkpoint

```powershell
php artisan view:cache
php artisan test --filter=CatalogTest
```

- `view:cache` sukses.
- CatalogTest 18 passed (termasuk tes beranda 8 produk).
- Manual (data seed sudah ada):
  - Beranda menampilkan hero, tag harga, strip kategori, 4 kartu featured, rubrik, 4 kartu compact, closing band.
  - Seluruh 8 produk terbaru tampil; tidak ada "Produk 01".
  - Kartu menampilkan SVG kaos karena file foto seeder tidak ada.
  - Klik kartu menuju detail produk.
  - Di 360 px tidak ada scroll horizontal; featured tetap 2 kolom.

---

## 11. Task 4 — Motion & Responsif QA

Tidak ada file baru di task ini; hanya verifikasi dan perbaikan kecil bila gagal.

### 11.1 Matriks pengujian lebar

| Lebar | Yang diperiksa |
|---|---|
| 360 px | Menu toko muncul, hero satu kolom, featured 2 kolom, rack 1 kolom, dashboard 1 kolom, footer satu kolom, tidak ada horizontal scroll di body |
| 480 px | Kartu featured masih terbaca; harga tidak terpotong; label retailer boleh disembunyikan otomatis < 380 px |
| 768 px | Rack jadi 2 kolom; footer 2 kolom; dashboard 2 tile; topbar admin masih memakai menu |
| 900 px | Nav admin desktop muncul, menu mobile hilang; hero jadi 2 kolom |
| 1024 px | Grid featured + rubrik berdampingan; kartu membesar |
| 1440 px | Konten berhenti di max-width 1180 px, tidak melar penuh |

Cara cepat: DevTools → Toggle device toolbar → pilih lebar di atas → geser horizontal; pastikan tidak ada elemen melebar melewati viewport (kecuali strip kategori yang memang overflow di dalam wadahnya).

### 11.2 Pemeriksaan motion

1. Reload beranda: eyebrow/judul/lead/tombol/ilustrasi masuk berurutan; tag harga bergoyang halus.
2. Scroll ke bawah: section muncul sekali; setelah muncul tidak berkedip.
3. DevTools → Rendering → Emulate `prefers-reduced-motion: reduce` → reload: semua konten langsung tampil, tag tidak bergoyang.
4. DevTools → Settings → Disable JavaScript → reload: semua section tetap terlihat (karena tanpa `reveal-ready`), menu mobile tetap berfungsi (native `<details>`).

### 11.3 Pemeriksaan aksesibilitas

- Tab dari awal: skip link muncul, logo, nav, kartu, tombol; outline oranye terlihat di atas krem maupun indigo.
- `summary` menu bisa dibuka dengan Enter/Space.
- Harga kartu dibacakan sebagai "Rp 149.000" (aria-label), bukan angka terpecah.
- Semua gambar punya `alt`; SVG dekoratif `aria-hidden="true"`.
- Kontras: tinta di krem dan krem di label gelap lolos; jangan menambah teks abu muda di gradient terang.

### 11.4 Jika ada masalah

| Gejala | Perbaikan |
|---|---|
| Hero terasa terlalu tinggi di mobile | kecilkan `clamp` judul atau `padding` `.hero__grid`; jangan hapus tag |
| Harga kartu terpotong di 360 px | pastikan `.retro-card .price` tetap `flex: 0 0 auto` dan card `min-height: 250px` |
| Anchor kategori tertutup header sticky | tambahkan `.cat-strip { scroll-margin-top: 86px; }` di storefront.css |
| Reveal tidak jalan | cek `public/js/retro.js` termuat (`asset('js/retro.js')`) dan console tidak error |
| Section hilang selamanya | berarti `reveal-ready` ditambahkan tapi observer gagal; safety timeout 2,5 detik harus menampilkan |

---

## 12. Task 5 — Tes, Verifikasi, Commit

### 12.1 `tests/Feature/FrontendAssetsTest.php` (baru)

```php
<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontendAssetsTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_uses_static_storefront_assets_without_vite()
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('css/base.css')
            ->assertSee('css/storefront.css')
            ->assertSee('js/retro.js')
            ->assertDontSee('@vite');
    }

    public function test_admin_dashboard_uses_static_admin_assets_and_launcher_links()
    {
        $admin = User::factory()->create(['role' => UserRole::ADMIN]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('css/base.css')
            ->assertSee('css/admin.css')
            ->assertSee('Kelola produk')
            ->assertSee('Kelola kategori')
            ->assertSee(route('admin.products.index'), false)
            ->assertSee(route('admin.categories.index'), false)
            ->assertDontSee('@vite');
    }
}
```

Catatan: `assertSee('Kelola produk')` sensitif huruf. Teks di dashboard harus tepat `Kelola produk` (p kecil), bukan `Kelola Produk`.

### 12.2 Urutan verifikasi

```powershell
php artisan view:clear
php artisan view:cache
php artisan test
php artisan view:clear
```

Hasil wajib:

- `view:cache` sukses.
- `php artisan test` → **126 passed**.
- Tidak ada `@vite` tersisa di layout toko/admin.
- Halaman auth (`/login`) boleh tetap menampilkan `@vite` literal; itu di luar scope. Jangan diubah.

### 12.3 Regresi manual

| Halaman | Aksi | Harapan |
|---|---|---|
| `/` | buka | hero, 8 produk, footer "Toko Baju Online" |
| `/products` | buka, filter, cari | header/footer baru, konten lama tetap tampil dan berfungsi |
| `/products/{slug}` | buka, pilih varian, tambah keranjang | form berfungsi, notice tampil dengan gaya baru |
| `/cart` | buka | badge `Keranjang (N)` di header, isi keranjang berfungsi |
| `/checkout` | buka (login) | halaman lama tetap berfungsi; shell baru tidak merusak form |
| `/orders` | buka (login) | daftar pesanan tetap berfungsi |
| `/admin` | login admin | dashboard baru, tile menuju kelola produk/kategori |
| `/admin/products` | buka | tabel/forms lama tetap terbaca (gaya elemen dasar), tidak error |
| `/admin/categories` | buka | idem |
| logout | klik Keluar | redirect login, tidak error |

### 12.4 Commit (hanya setelah diminta)

Stage file eksplisit, jangan `git add .`:

```powershell
git add public/css/base.css public/css/admin.css public/css/storefront.css public/js/retro.js
git add resources/views/layouts/app.blade.php resources/views/layouts/navigation.blade.php
git add resources/views/layouts/shop.blade.php resources/views/layouts/_shop-links.blade.php
git add resources/views/admin/dashboard.blade.php resources/views/admin/partials/flash.blade.php
git add resources/views/partials/flash.blade.php resources/views/partials/errors.blade.php
git add resources/views/home.blade.php resources/views/home/_hero-art.blade.php resources/views/home/_rack-card.blade.php
git add resources/views/products/_retro-card.blade.php resources/views/products/_tee.blade.php resources/views/products/_price.blade.php
git add tests/Feature/FrontendAssetsTest.php
git commit -m "feat: retro storefront and admin dashboard styling"
```

Jangan pernah men-stage: `plans/`, `.agents/`, `skills-lock.json`, `storage/`, `public/build/`, `node_modules/`.

---

## 13. Checklist Akhir

- [ ] `public/css/base.css` ada dan dimuat kedua layout.
- [ ] `public/css/admin.css`, topbar baru, menu mobile `<details>` berfungsi.
- [ ] Dashboard memuat "Katalog ada di tanganmu.", "Kelola produk", "Kelola kategori".
- [ ] `public/css/storefront.css` + `public/js/retro.js` dimuat toko.
- [ ] Beranda: hero + tag, strip kategori, 4 kartu featured, rubrik, 4 kartu compact, closing band.
- [ ] 8 produk aktif terbaru tampil; "Produk 01" dan nonaktif tidak tampil.
- [ ] Teks `Toko Baju Online` ada di footer; `Keranjang (N)` dan `Keluar` tetap ada untuk user login.
- [ ] Fallback SVG kaos tampil untuk semua produk tanpa file gambar.
- [ ] Tidak ada `@vite` di layout toko/admin.
- [ ] `prefers-reduced-motion` mematikan animasi dekoratif; tanpa JS konten tetap terlihat.
- [ ] Fokus keyboard terlihat; harga punya aria-label penuh.
- [ ] Responsif 360–1440 px tanpa horizontal scroll tak sengaja.
- [ ] `php artisan test` → 126 passed.
- [ ] Commit hanya berisi file yang diizinkan.

---

## 14. Troubleshooting

| Masalah | Penyebab & solusi |
|---|---|
| `Undefined variable: header` | Dashboard tidak mengirim slot header. Pastikan layout memakai `@isset($header)` seperti bagian 8.2, jangan `{{ $header }}` langsung. |
| Halaman login menampilkan `@vite(...)` | Diketahui dan di luar scope. Jangan ubah `layouts/guest.blade.php` di fase ini. |
| Tes `Keranjang (3)` gagal | Teks cart harus literal dalam satu blok: `Keranjang ({{ $cartItemCount }})`; jangan menyisipkan tag di tengah string. |
| Tes `Toko Baju Online` gagal | Footer legal / blok brand terhapus. Kembalikan teks persis di footer. |
| Tes `Kelola produk` gagal | CTA dashboard berubah kapitalisasi. Harus tepat `Kelola produk`. |
| Gambar produk menampilkan ikon rusak | Pastikan `<img>` punya `onerror="this.remove()"` dan SVG `.tee` dirender lebih dulu di belakangnya. |
| Kartu featured meluber di layar kecil | Jangan hapus `min-height: 250px`; pastikan `.retro-card .price` tidak wrap; kurangi gap featured hanya < 420 px (sudah diatur). |
| Section tidak pernah muncul | Cek `retro.js` termuat; class `reveal-ready` harus ditambahkan JS, bukan HTML. Tanpa JS semua terlihat. |
| Tag harga menutupi teks hero di mobile | Tag berada di `.hero__art`, bukan `.hero__copy`; kurangi `bottom`/`right` bila perlu, jangan hapus animasi `prefers-reduced-motion`. |
| Menu mobile tetap terbuka setelah navigasi | Tidak masalah; halaman reload. Jangan menambah JS baru untuk ini. |
| `view:cache` gagal | Compile error Blade; baca pesan baris, biasanya tag Blade tidak tertutup di partial. Jalankan `php artisan view:clear`. |
| Font terlihat seperti Arial Narrow | Google Fonts tidak termuat (offline). Fallback memang begitu; jangan menambah file font. |
| Admin page lama tampak polos | Diketahui: konten admin lain belum di-restyle. Hanya dashboard yang jadi target fase ini. |
| PowerShell error `&&` | Jalankan perintah satu per satu; shell ini PowerShell 5.1. |

---

## 15. Larangan

1. Jangan menjalankan `npm install`, `npm run dev`, `npm run build`, atau menyentuh konfigurasi Vite/Mix/Tailwind.
2. Jangan mengubah controller, service, request, model, migration, seeder, route, atau tes lama.
3. Jangan mengubah `resources/views/layouts/guest.blade.php`, halaman auth, katalog, detail, keranjang, checkout, alamat, pesanan, admin products/categories.
4. Jangan mengganti teks yang diassert tes: `Toko Baju Online`, `Keranjang (N)`, `Keluar`, `Kelola produk`.
5. Jangan menambah dependency, CDN script, framework JS, atau Alpine.
6. Jangan memakai logo/artwork pihak ketiga (Sony, Urban Outfitters, The Voidz, dsb).
7. Jangan menambah emoji, numbering dekoratif 01/02/03, panah `→`, atau meta kelas dengan titik tengah.
8. Jangan memakai `match`, `?->`, `str_contains`, atau sintaks PHP > 7.4.
9. Jangan menaruh `<style>` besar di Blade; semua CSS di `public/css`.
10. Jangan commit `plans/`, `.agents/`, `skills-lock.json`, `node_modules/`, `public/build/`.
11. Jangan menghapus fallback SVG/`onerror`; file gambar memang belum ada.
12. Jangan mengubah `HomeController` (limit 8, urutan, eager load) demi tampilan.

---

## 16. Struktur Akhir yang Diharapkan

```
public/
├─ css/
│  ├─ base.css
│  ├─ admin.css
│  └─ storefront.css
└─ js/
   └─ retro.js

resources/views/
├─ layouts/
│  ├─ app.blade.php            (diubah)
│  ├─ navigation.blade.php     (diubah)
│  ├─ shop.blade.php           (diubah)
│  ├─ _shop-links.blade.php    (baru)
│  └─ guest.blade.php          (tidak diubah)
├─ admin/
│  ├─ dashboard.blade.php      (diubah)
│  └─ partials/flash.blade.php (diubah)
├─ partials/
│  ├─ flash.blade.php          (diubah)
│  └─ errors.blade.php         (diubah)
├─ home/
│  ├─ _hero-art.blade.php      (baru)
│  └─ _rack-card.blade.php     (baru)
├─ products/
│  ├─ _price.blade.php         (baru)
│  ├─ _retro-card.blade.php    (baru)
│  ├─ _tee.blade.php           (baru)
│  └─ _card.blade.php          (tidak diubah; dipakai katalog)
└─ home.blade.php              (diubah)

tests/Feature/
└─ FrontendAssetsTest.php      (baru)
```

Selesai. Jalankan seluruh checkpoint, pastikan 126 tes hijau, lalu laporkan hasil ke manusia dan tunggu instruksi commit.






