# Design Spec: Retro Merch Store (Acuan Frontend)

> Dokumen acuan desain frontend toko online apparel, diturunkan dari satu gambar referensi (grid 2×2 kartu produk bergaya iklan katalog retro).
> Semua nilai ukuran dan warna adalah **estimasi visual** dari gambar referensi (kanvas 736×736 px). Verifikasi warna dengan eyedropper pada file asli sebelum dikunci sebagai design token final.

---

## 1. Ringkasan Konsep

| Aspek | Deskripsi |
|---|---|
| Gaya umum | Retro 80s–90s / Y2K nostalgia, nuansa **iklan katalog cetak (print circular)** dan merch band/musik |
| Mood | Nostalgik, playful, bold, sedikit "gig poster" |
| Kata kunci | Gradient indigo → krem, tipografi condensed tebal, harga raksasa, foto produk cutout, tekstur kertas |
| Struktur utama | Grid 2×2 kartu produk, setiap kartu berisi: label brand, gambar produk, nama, deskripsi, harga |
| Kontras utama | Latar biru indigo gelap di atas, krem hangat di bawah; teks hitam pekat di zona krem |
| Produk dalam referensi | 1 perangkat elektronik retro (cassette player), 2 kaos (merah & hijau), 1 piringan hitam (vinyl) |

**Prinsip desain yang harus dipertahankan:**
1. Setiap kartu terbagi dua zona: **zona visual** (gradient gelap) dan **zona informasi** (krem polos).
2. Harga selalu menjadi elemen tipografi terbesar di kartu.
3. Semua teks informasi memakai satu keluarga font condensed, semuanya uppercase untuk nama dan label.
4. Foto produk berupa cutout (tanpa latar), diberi bayangan lembut, ditempatkan di tengah zona visual.
5. Warna aksen berasal dari produk itu sendiri (merah, hijau, oranye), bukan dari UI.

---

## 2. Catatan Penggunaan Brand dan IP

Gambar referensi memuat merek dan karya pihak ketiga (logo **Sony**, **Urban Outfitters**, **The Voidz**, serta artwork sampul album). Dokumen ini hanya mengambil **gaya visualnya**.

- Jangan memakai ulang logo, wordmark, nama produk, atau artwork asli dari referensi di website produksi.
- Ganti dengan aset milik sendiri atau berlisensi: logo toko sendiri, foto produk sendiri, desain kaos sendiri.
- Di dokumen ini, label brand diwakili placeholder: `BRAND` (merek produk) dan `NAMA TOKO` (nama retailer).

---

## 3. Inventaris Aset pada Referensi

### 3.1 Aset foto/ilustrasi produk

| ID | Produk (referensi) | Jenis aset | Warna dominan | Perlakuan visual |
|---|---|---|---|---|
| A1 | Portable cassette player abu perak dengan headphone busa oranye | Foto cutout (latar transparan) | Silver `#B8B9BE`, oranye `#F29A1F`, abu gelap | Sedikit miring, bayangan lembut, permukaan logam/plastik glossy-brushed |
| A2 | Kaos merah, cetakan teks hitam besar di dada | Foto flat-lay, tampak depan | Merah `#D3262B`, hitam `#1B1B1B` | Kain katun jersey dengan lipatan natural, bayangan tipis di bawah |
| A3 | Kaos hijau, cetakan teks tipis tinggi (serif/condensed tipis) | Foto flat-lay, tampak depan | Hijau `#1E8A4A`, hitam | Lipatan natural, teks hitam tipis dan tinggi di dada |
| A4 | Sampul piringan hitam: ilustrasi mata chrome airbrush dengan iris merah dan cairan krom menetes | Ilustrasi/foto sampul persegi | Biru muda, putih, krom, merah | Gaya airbrush sci-fi 80s, sampul glossy, tepi persegi tegas |

### 3.2 Aset grafis UI

| ID | Aset | Deskripsi |
|---|---|---|
| G1 | Label brand (kiri atas kartu) | Kotak/pill kecil dengan logo brand |
| G2 | Label retailer | Bar gelap memanjang berisi teks retailer uppercase krem |
| G3 | Badge logo band/brand berbentuk pill | Pill dengan cincin merah luar, isi gradient kuning → oranye, logo hitam kecokelatan di dalamnya |
| G4 | Latar gradient | Gradient vertikal indigo → krem (dibuat dengan CSS, bukan gambar) |
| G5 | Tekstur kertas/grain | Noise halus di atas seluruh kanvas (opsional, tile kecil) |

### 3.3 Spesifikasi file aset untuk implementasi

| Jenis | Format | Ukuran sumber | Output (srcset) | Catatan |
|---|---|---|---|---|
| Foto produk cutout | WebP (fallback PNG), AVIF jika memungkinkan | 1600 px sisi terpanjang | 320 / 480 / 800 / 1200 px | Latar transparan, margin transparan seragam |
| Sampul vinyl/ilustrasi | WebP | 1200×1200 | 320 / 480 / 800 px | Rasio 1:1 |
| Logo label | SVG | vektor | n/a | Optimasi dengan SVGO, `fill` bisa diubah via CSS |
| Grain/noise | PNG 8-bit atau SVG `feTurbulence` | 200×200 tile | n/a | Bobot < 20 KB |
| Ikon UI (keranjang, cari, dll.) | SVG sprite | 24×24 | n/a | Garis tebal 2px agar serasi dengan tipografi bold |

---

## 4. Layout

### 4.1 Struktur grid (sesuai referensi)

- **2 kolom × 2 baris**, kartu berukuran sama.
- Perkiraan kartu: **±360 × 345 px** pada kanvas 736 px (rasio sekitar 1 : 0,96, hampir persegi).
- Gutter antar kartu: **±6–8 px**, berwarna krem kertas (sama dengan latar halaman).
- Margin luar kanvas: **±8–12 px**.

```
┌─────────────────────────────────────────────────────────┐
│ (krem kertas, padding 8–12px)                           │
│  ┌──────────────────────┐   ┌──────────────────────┐    │
│  │ [LABEL BRAND]        │   │ [BADGE] [NAMA TOKO]  │    │
│  │                      │   │                      │    │
│  │    ┌──────────┐      │   │     ┌────────┐       │    │
│  │    │  FOTO    │      │   │     │  FOTO  │       │    │
│  │    │  PRODUK  │      │   │     │ PRODUK │       │    │
│  │    └──────────┘      │   │     └────────┘       │    │
│  │ (gradient → krem)    │   │ (gradient → krem)    │    │
│  │ NAMA PRODUK     169  │   │ NAMA PRODUK     29   │    │
│  │ deskripsi…      ,00  │   │ deskripsi…      ,00  │    │
│  └──────────────────────┘   └──────────────────────┘    │
│  ┌──────────────────────┐   ┌──────────────────────┐    │
│  │        …             │   │        …             │    │
│  └──────────────────────┘   └──────────────────────┘    │
└─────────────────────────────────────────────────────────┘
```

### 4.2 Anatomi satu kartu

| Zona | Posisi vertikal (perkiraan) | Isi | Perataan |
|---|---|---|---|
| Header label | 0–10% | Label brand dan/atau badge + bar retailer | Kiri atas, padding ±10 px dari tepi |
| Zona visual | 10–72% | Foto produk cutout | Tengah horizontal, tinggi ±55–65% dari kartu |
| Zona informasi | 72–100% | Nama, deskripsi (kiri), harga (kanan) | Teks rata kiri, harga rata kanan, padding ±14 px |

Detail zona informasi:
- Blok kiri: **nama produk** (1 baris, uppercase, bold) lalu **deskripsi** (maks. 2 baris, regular).
- Blok kanan: **harga** — angka besar, desimal/sen kecil di posisi superscript.
- Baseline angka harga sejajar dengan baris terakhir deskripsi; tinggi harga kira-kira sama dengan tinggi nama + deskripsi.

### 4.3 Header label (kiri atas)

- **Varian A (brand tunggal):** satu kotak gelap sudut membulat kecil (radius ±4 px), tinggi ±22 px, lebar mengikuti logo. Teks/logo krem.
- **Varian B (badge + retailer):** badge pill (tinggi ±38–40 px) di kiri, diikuti bar retailer gelap (tinggi ±24 px, lebar ±170 px) yang sejajar secara vertikal dengan tengah badge. Jarak badge ke bar ±6–8 px.

### 4.4 Spasi (skala 4 px)

| Token | Nilai | Penggunaan |
|---|---|---|
| `--space-1` | 4 px | Jarak nama ke deskripsi |
| `--space-2` | 8 px | Gutter grid, jarak badge ke bar |
| `--space-3` | 12 px | Padding label |
| `--space-4` | 14–16 px | Padding horizontal zona informasi |
| `--space-6` | 24 px | Jarak antar section |
| `--space-8` | 32–48 px | Jarak antar blok besar di halaman |

---

## 5. Warna

### 5.1 Palet inti

| Token | Hex (estimasi) | Peran |
|---|---|---|
| `--color-paper` | `#EDE6D2` | Latar halaman, zona informasi kartu, gutter |
| `--color-paper-light` | `#F3EEDD` | Highlight/permukaan terangkat |
| `--color-ink` | `#1B1B1B` | Teks utama (nama, deskripsi, harga) |
| `--color-label-dark` | `#2B2A1E` | Bar retailer dan label brand (hitam kehijauan/olive gelap) |
| `--color-label-text` | `#F4EFE0` | Teks pada label gelap |
| `--color-indigo-900` | `#23226B` | Puncak gradient (paling gelap) |
| `--color-indigo-700` | `#2F2E85` | Gradient bagian atas |
| `--color-indigo-500` | `#4B4A9A` | Transisi tengah |
| `--color-mist` | `#B9B6C6` | Transisi pudar sebelum krem |

### 5.2 Warna aksen (diambil dari produk)

| Token | Hex (estimasi) | Sumber |
|---|---|---|
| `--color-accent-red` | `#D3262B` | Kaos merah, cincin badge pill |
| `--color-accent-green` | `#1E8A4A` | Kaos hijau |
| `--color-accent-orange` | `#F29A1F` | Busa headphone, gradient badge |
| `--color-accent-yellow` | `#F7C531` | Isi badge pill |
| `--color-silver` | `#B8B9BE` | Bodi cassette player |

### 5.3 Gradient latar kartu

Gradient vertikal, gelap di atas, memudar ke krem sehingga zona informasi menyatu dengan latar halaman:

```css
--gradient-card: linear-gradient(
  180deg,
  #23226B 0%,
  #2F2E85 28%,
  #4B4A9A 45%,
  #B9B6C6 58%,
  #EDE6D2 70%,
  #EDE6D2 100%
);
```

Gradient ke-krem selesai di sekitar 60–70% tinggi kartu pada semua kartu; zona informasi selalu berlatar krem datar.

### 5.4 Gradient badge pill

```css
--gradient-badge: linear-gradient(180deg, #F7C531 0%, #F29A1F 100%);
/* cincin luar: 3–4px solid #D3262B, lalu cincin tipis gelap di dalam */
```

### 5.5 Aturan kontras

- `--color-ink` di atas `--color-paper`: rasio sangat tinggi (> 12:1), aman untuk semua ukuran teks.
- `--color-label-text` di atas `--color-label-dark`: aman.
- Jangan menaruh teks di zona transisi gradient (45–65% tinggi kartu); area itu hanya untuk gambar produk.
- Teks di atas zona indigo harus krem/putih.

---

## 6. Tipografi

### 6.1 Karakter font pada referensi

| Peran | Karakter | Ukuran (kartu 360 px) | Warna |
|---|---|---|---|
| Nama produk | Grotesque **condensed bold**, uppercase, tracking sedikit rapat | ±20 px | `--color-ink` |
| Deskripsi | Grotesque **condensed regular**, sentence case, leading rapat (±1,15) | ±13–14 px | `--color-ink` |
| Harga (angka utama) | Condensed **extra bold**, angka tebal dan tinggi | ±52–56 px (cap height ±40 px) | `--color-ink` |
| Harga (sen/desimal) | Sama dengan harga, ukuran lebih kecil, posisi superscript | ±26–30 px | `--color-ink` |
| Label retailer | Condensed bold uppercase, tracking lebar (±0,04 em) | ±14–15 px | `--color-label-text` |
| Label brand serif | Slab/serif tebal, uppercase | ±15–16 px | `--color-label-text` |
| Logo badge | Lettering dekoratif gaya gambar tangan/display | n/a (aset SVG) | Cokelat gelap `#3A1A0A` |

### 6.2 Rekomendasi font web (gratis, Google Fonts)

| Peran | Font utama | Alternatif |
|---|---|---|
| Nama produk, harga, label | **Barlow Condensed** (600, 700, 800) | Oswald, Archivo Narrow, Fjalla One |
| Deskripsi | **Barlow Condensed** (400, 500) | Roboto Condensed |
| Label brand serif | **Roboto Slab** (700) | Rokkitt, DM Serif Display |
| Logo badge | **Aset SVG kustom** (jangan pakai font) | Lettering sendiri atau font display lisensi jelas |

```css
--font-display: "Barlow Condensed", "Arial Narrow", sans-serif;
--font-body: "Barlow Condensed", "Arial Narrow", sans-serif;
--font-slab: "Roboto Slab", Georgia, serif;
```

Performa font:
- Self-host file WOFF2, subset Latin, hanya bobot yang dipakai (400, 500, 700, 800).
- `font-display: swap`; `preload` untuk bobot 700 dan 800.

### 6.3 Skala tipografi responsif berbasis lebar kartu

Ukuran teks mengikuti lebar kartu (container query) supaya proporsi seperti referensi tetap terjaga di semua ukuran layar:

| Elemen | Rumus | Hasil di kartu 360 px |
|---|---|---|
| Nama produk | `clamp(14px, 5.6cqw, 22px)` | ±20 px |
| Deskripsi | `clamp(11px, 3.8cqw, 15px)` | ±13,7 px |
| Harga utama | `clamp(32px, 15.5cqw, 64px)` | ±56 px |
| Harga sen | `clamp(16px, 7.8cqw, 32px)` | ±28 px |
| Label retailer | `clamp(10px, 4.1cqw, 16px)` | ±14,8 px |

Aturan teks:
- Nama produk: `text-transform: uppercase`, `line-height: 1`, `letter-spacing: 0.01em`, maksimal 1–2 baris.
- Deskripsi: `line-height: 1.15`, `-webkit-line-clamp: 2`.
- Harga: `font-variant-numeric: tabular-nums` bila perlu agar angka sejajar antar kartu.

---

## 7. Material dan Tekstur

| Elemen | Material yang divisualkan | Cara implementasi |
|---|---|---|
| Latar halaman | Kertas krem matte, hangat, sedikit grain | `--color-paper` + overlay noise 4–8% (`mix-blend-mode: multiply`) |
| Zona visual | Cetakan gradient (tinta) dengan kesan dithering halus | CSS gradient + grain tipis |
| Kaos | Katun jersey, lipatan natural, tidak disetrika sempurna | Foto asli flat-lay; jangan retouch berlebihan |
| Cassette player | Plastik glossy abu perak + busa oranye matte | Foto cutout resolusi tinggi, bayangan lembut |
| Sampul vinyl | Karton glossy dengan ilustrasi airbrush | Gambar persegi, tepi tegas, bayangan tipis |
| Label gelap | Stiker/cetakan solid matte | Warna solid, sudut membulat 3–4 px |
| Badge pill | Enamel/sticker glossy berwarna | Gradient kuning-oranye + cincin merah |

### 7.1 Bayangan produk

```css
.product-card__image {
  filter: drop-shadow(0 10px 14px rgba(0, 0, 0, 0.28));
}
```
- Bayangan jatuh ke bawah, lembut, tidak keras.
- Untuk kaos flat-lay, gunakan bayangan lebih tipis (`0 6px 10px rgba(0,0,0,.2)`).

### 7.2 Grain/noise

```css
.paper-grain::after {
  content: "";
  position: absolute;
  inset: 0;
  background-image: url("/assets/textures/grain.png"); /* tile 200x200 */
  background-size: 200px 200px;
  mix-blend-mode: multiply;
  opacity: 0.07;
  pointer-events: none;
}
```
Nonaktifkan atau kurangi opacity bila `prefers-reduced-data` atau perangkat sangat lemah.

---

## 8. Komponen dan Spesifikasi

### 8.1 Product Card

Struktur HTML/React yang disarankan:

```jsx
<article className="product-card">
  <header className="product-card__header">
    <BrandLabel variant="badge" />        {/* G1 / G3 */}
    <RetailerBar>NAMA TOKO</RetailerBar>  {/* G2 */}
  </header>

  <div className="product-card__visual">
    <img
      className="product-card__image"
      src="/img/produk-480.webp"
      srcSet="/img/produk-320.webp 320w, /img/produk-480.webp 480w, /img/produk-800.webp 800w"
      sizes="(min-width: 1100px) 25vw, 50vw"
      alt="Kaos katun merah dengan cetakan teks hitam besar"
      width="480" height="400"
      loading="lazy"
    />
  </div>

  <div className="product-card__info">
    <div className="product-card__text">
      <h3 className="product-card__name">NAMA PRODUK</h3>
      <p className="product-card__desc">Deskripsi singkat bahan, fitur, atau eksklusivitas.</p>
    </div>
    <p className="product-card__price">
      <span className="price__currency">Rp</span>
      <span className="price__main">299</span>
      <sup className="price__cents">.000</sup>
    </p>
  </div>
</article>
```

CSS inti:

```css
.product-card {
  position: relative;
  container-type: inline-size;
  aspect-ratio: 1 / 0.96;
  display: grid;
  grid-template-rows: auto 1fr auto;
  padding: 10px 14px 14px;
  background: var(--gradient-card);
  overflow: hidden;
  isolation: isolate;
}

.product-card__header { display: flex; align-items: center; gap: 8px; }

.product-card__visual { display: grid; place-items: center; min-height: 0; }
.product-card__image { max-height: 100%; width: auto; max-width: 70%; object-fit: contain; }

.product-card__info {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  gap: 12px;
  color: var(--color-ink);
}

.product-card__name {
  font: 800 clamp(14px, 5.6cqw, 22px)/1 var(--font-display);
  text-transform: uppercase;
  margin: 0 0 4px;
}
.product-card__desc {
  font: 500 clamp(11px, 3.8cqw, 15px)/1.15 var(--font-body);
  margin: 0;
  display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
}
.product-card__price {
  font-family: var(--font-display);
  font-weight: 800;
  line-height: .85;
  white-space: nowrap;
  display: flex; align-items: flex-start;
}
.price__main  { font-size: clamp(32px, 15.5cqw, 64px); }
.price__cents { font-size: clamp(16px, 7.8cqw, 32px); margin-left: 1px; }
.price__currency { font-size: clamp(12px, 5cqw, 20px); margin-right: 3px; margin-top: .3em; }
```

### 8.2 Format harga

Referensi memakai format USD: angka besar + sen superscript (`169` + `.00`).

Untuk toko Indonesia, rekomendasi:
- `Rp` kecil (superscript atau sejajar atas) + angka besar, contoh: `Rp` **299.000**.
- Opsi menyerupai referensi: `299` besar + `.000` kecil superscript. Opsi ini hanya gaya visual dan harus tetap terbaca sebagai nilai rupiah penuh; uji agar pengguna tidak salah baca.
- Gunakan `Intl.NumberFormat("id-ID", { style: "currency", currency: "IDR", maximumFractionDigits: 0 })` sebagai sumber nilai, lalu pecah untuk tampilan.

### 8.3 Label Retailer (G2)

```css
.retailer-bar {
  background: var(--color-label-dark);
  color: var(--color-label-text);
  font: 700 clamp(10px, 4.1cqw, 16px)/1 var(--font-display);
  text-transform: uppercase;
  letter-spacing: .04em;
  padding: 5px 10px;
  border-radius: 3px;
}
```

### 8.4 Badge Pill (G3)

```css
.brand-badge {
  display: inline-grid; place-items: center;
  height: 40px; padding: 0 14px;
  border-radius: 999px;
  background: var(--gradient-badge);
  border: 4px solid var(--color-accent-red);
  box-shadow: inset 0 0 0 2px #3A1A0A; /* cincin gelap tipis */
}
.brand-badge svg { height: 18px; fill: #3A1A0A; }
```

### 8.5 Grid halaman

```css
.product-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 8px;
  padding: 8px;
  background: var(--color-paper);
}
@media (min-width: 768px)  { .product-grid { grid-template-columns: repeat(2, 1fr); gap: 10px; } }
@media (min-width: 1100px) { .product-grid { grid-template-columns: repeat(4, 1fr); gap: 12px; } }
```

---

## 9. Responsif

| Breakpoint | Kolom | Catatan |
|---|---|---|
| < 480 px (mobile) | 2 | Deskripsi dipotong 2 baris, label retailer disembunyikan atau diringkas, harga tetap besar |
| 480–767 px | 2 | Mirip referensi, padding kartu penuh |
| 768–1099 px (tablet) | 2–3 | Kartu "editorial" besar untuk section unggulan |
| ≥ 1100 px (desktop) | 3–4 | Katalog padat; section hero/featured memakai 2×2 persis seperti referensi |

Aturan:
- Rasio kartu dikunci dengan `aspect-ratio` untuk mencegah layout shift.
- Tipografi mengikuti lebar kartu (container query), bukan lebar viewport.
- Target sentuh minimum 44×44 px untuk tombol dan area klik kartu di mobile.

---

## 10. Interaksi dan Animasi

> Bagian ini adalah **tambahan** untuk kebutuhan web; tidak terlihat di gambar referensi (statis). Jaga agar tetap selaras dengan gaya cetak retro.

| Interaksi | Perilaku |
|---|---|
| Hover kartu (desktop) | `translateY(-4px)`, bayangan produk menguat, gambar `scale(1.03)`; durasi 180–220 ms, `ease-out` |
| Fokus keyboard | Outline 3 px `--color-accent-orange`, offset 3 px, jelas di atas indigo maupun krem |
| Klik kartu | Menuju halaman detail produk; seluruh kartu menjadi area klik (satu `<a>`, tanpa tautan bersarang) |
| Tombol "Tambah ke keranjang" | Muncul sebagai bar di bawah kartu saat hover/fokus, gaya `--color-label-dark` dengan teks krem uppercase |
| Loading gambar | Placeholder gradient kartu (tanpa spinner), gambar fade-in 150 ms |
| `prefers-reduced-motion` | Matikan transform dan skala; sisakan perubahan warna/opasitas |

---

## 11. Halaman dan Elemen Pendukung (Ekstrapolasi)

Referensi hanya menampilkan section produk. Elemen berikut disarankan agar konsisten dengan gaya yang sama:

- **Header/navbar:** latar `--color-paper`, logo toko di kiri, menu uppercase condensed bold, ikon cari/keranjang garis tebal. Garis bawah tipis `--color-ink`.
- **Hero:** blok gradient indigo → krem dengan satu produk besar cutout dan judul condensed ekstra besar (clamp 48–120 px), uppercase.
- **Filter/kategori:** chip uppercase condensed, pilihan aktif memakai `--color-label-dark` + teks krem.
- **Halaman detail produk:** foto besar di atas gradient kartu, nama dan harga memakai skala tipografi yang sama dengan kartu tetapi lebih besar; deskripsi dan pilihan ukuran di zona krem.
- **Keranjang/checkout:** latar krem polos, tipografi condensed, tombol utama gelap solid; hindari gradient di area formulir demi keterbacaan.
- **Footer:** latar `--color-label-dark`, teks krem, tautan uppercase.
- **Dashboard admin (tidak perlu bergaya retro penuh):** boleh memakai palet yang sama (krem, hitam, indigo) tetapi dengan kepadatan UI standar dan tipografi lebih netral demi produktivitas.

---

## 12. Aksesibilitas

- Semua gambar produk memiliki `alt` deskriptif (warna, jenis, motif).
- Harga harus terbaca oleh pembaca layar sebagai nilai penuh: gunakan `aria-label="Rp 299.000"` pada elemen harga, dan `aria-hidden` pada pecahan visual.
- Jangan mengandalkan warna saja untuk status (stok habis, diskon); tambahkan teks/ikon.
- Fokus keyboard harus terlihat pada semua elemen interaktif.
- Uppercase panjang sulit dibaca: batasi nama produk maksimal ±40 karakter, sisanya masuk deskripsi.

---

## 13. Performa (Prioritas Proyek)

- Gradient dan label dibuat dengan CSS/SVG, bukan gambar raster.
- Gambar produk: WebP/AVIF, `srcset` + `sizes`, `loading="lazy"` kecuali kartu di atas lipatan (pakai `fetchpriority="high"` untuk gambar LCP).
- Selalu isi `width` dan `height` (atau `aspect-ratio`) untuk mencegah CLS.
- Font: self-host, subset, `preload` bobot kritis, `font-display: swap`.
- Grain: tile kecil di-cache, atau SVG inline; tidak memakai gambar layar penuh.
- Target: LCP < 2,5 s, CLS < 0,1, INP < 200 ms pada perangkat mobile menengah.

---

## 14. Design Tokens Lengkap (Salin ke CSS)

```css
:root {
  /* Warna */
  --color-paper: #EDE6D2;
  --color-paper-light: #F3EEDD;
  --color-ink: #1B1B1B;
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
  --gradient-card: linear-gradient(180deg, #23226B 0%, #2F2E85 28%, #4B4A9A 45%, #B9B6C6 58%, #EDE6D2 70%, #EDE6D2 100%);
  --gradient-badge: linear-gradient(180deg, #F7C531 0%, #F29A1F 100%);

  /* Font */
  --font-display: "Barlow Condensed", "Arial Narrow", sans-serif;
  --font-body: "Barlow Condensed", "Arial Narrow", sans-serif;
  --font-slab: "Roboto Slab", Georgia, serif;

  /* Spasi */
  --space-1: 4px;  --space-2: 8px;  --space-3: 12px;
  --space-4: 16px; --space-6: 24px; --space-8: 32px;

  /* Bentuk */
  --radius-label: 3px;
  --radius-pill: 999px;
  --radius-card: 0;            /* kartu referensi bersudut tajam */

  /* Bayangan */
  --shadow-product: drop-shadow(0 10px 14px rgba(0,0,0,.28));
  --shadow-product-flat: drop-shadow(0 6px 10px rgba(0,0,0,.2));

  /* Motion */
  --ease-out: cubic-bezier(.2,.7,.2,1);
  --dur-fast: 180ms;
}
```

---

## 15. Struktur Folder Aset yang Disarankan (React)

```
src/
├─ assets/
│  ├─ img/products/        # webp/avif per ukuran (320, 480, 800, 1200)
│  ├─ svg/logos/           # logo toko, logo brand, badge
│  ├─ svg/icons/           # sprite ikon UI
│  └─ textures/grain.png
├─ styles/
│  ├─ tokens.css           # semua variabel dari bagian 14
│  ├─ base.css             # reset, tipografi dasar, paper-grain
│  └─ components/
│     ├─ product-card.css
│     ├─ product-grid.css
│     ├─ retailer-bar.css
│     └─ brand-badge.css
└─ components/
   ├─ ProductCard.jsx
   ├─ ProductGrid.jsx
   ├─ BrandLabel.jsx
   ├─ RetailerBar.jsx
   └─ Price.jsx
```

---

## 16. Do dan Don't

| Do | Don't |
|---|---|
| Pakai satu keluarga font condensed untuk semua teks informasi | Mencampur banyak font dekoratif |
| Biarkan harga menjadi elemen terbesar | Memperkecil harga demi estetika |
| Foto cutout dengan bayangan lembut dan margin seragam | Foto dengan latar berbeda-beda atau bayangan keras |
| Warna aksen diambil dari produk | Menambah warna UI baru yang bersaing dengan produk |
| Zona informasi selalu krem datar | Menaruh teks di atas area gradient transisi |
| Sudut kartu tajam, label sedikit membulat | Radius besar ala UI modern di semua elemen |
| Grain halus dan konsisten | Grain tebal yang mengganggu keterbacaan |
| Memakai aset dan logo milik sendiri | Memakai ulang logo/artwork pihak ketiga dari referensi |

---

## 17. Checklist Penerimaan (Acceptance Criteria)

- [ ] Grid 2×2 pada section unggulan dengan kartu berproporsi ±1 : 0,96 dan gutter ±8 px.
- [ ] Gradient kartu indigo → krem selesai sebelum zona informasi; zona informasi berlatar krem datar.
- [ ] Nama produk uppercase condensed bold, deskripsi maksimal 2 baris, harga paling dominan di kanan bawah.
- [ ] Foto produk cutout terpusat, bayangan lembut, tidak menimpa teks.
- [ ] Label brand/retailer di kiri atas dengan gaya gelap dan teks krem.
- [ ] Tipografi skalabel mengikuti lebar kartu di mobile dan desktop.
- [ ] Rasio kontras teks memenuhi WCAG AA.
- [ ] Gambar memiliki `alt`, `width`/`height`, dan `srcset`; CLS < 0,1.
- [ ] Hover/fokus berfungsi dan menghormati `prefers-reduced-motion`.
- [ ] Tidak ada logo/artwork pihak ketiga dari referensi pada build produksi.

---

## 18. Asumsi dan Hal yang Perlu Dikonfirmasi

1. Nilai hex dan ukuran piksel adalah estimasi dari gambar 736×736; perlu pengukuran ulang pada file desain asli bila ada.
2. Font asli pada referensi tidak teridentifikasi pasti; Barlow Condensed dipilih sebagai padanan terdekat yang gratis. Ganti bila ada lisensi font komersial yang diinginkan.
3. Bagian 10 dan 11 (interaksi, halaman pendukung) adalah ekstrapolasi, bukan bagian dari gambar referensi.
4. Format harga rupiah perlu keputusan akhir (lihat bagian 8.2).
5. Tingkat intensitas grain dan efek retro dapat disesuaikan agar tidak mengorbankan performa pada perangkat mobile kelas bawah.
