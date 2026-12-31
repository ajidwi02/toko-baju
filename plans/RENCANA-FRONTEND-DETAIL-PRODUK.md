# Rencana Frontend Retro: Halaman Detail Produk (Lembar Barang)

> Dokumen eksekusi untuk junior programmer atau model AI murah.
> Ikuti task berurutan. Jangan lompat task. Jangan improvisasi di luar yang tertulis.
> Semua kode di dokumen ini ditulis lengkap: salin apa adanya, lalu cek checkpoint.

**Tujuan fase:** mengubah halaman DETAIL PRODUK (`/products/{slug}`) dari markup Tailwind lama menjadi **lembar barang + nota pesanan** yang konsisten dengan beranda dan katalog retro, mempertahankan pilihan varian, stok, dan form keranjang yang sudah berfungsi, tanpa build tool, dengan motion yang halus dan aksesibel.

**Target akhir:** **134 tes hijau** (130 tes lama + 4 tes baru), halaman detail baru tampil rapi dari lebar 320 px sampai 1440 px tanpa horizontal scroll.

---

## 0. Cara Memakai Dokumen Ini

1. Baca bagian 1 sampai 6 sampai paham konteks, batasan, dan arah desain.
2. Kerjakan Task 0 -> Task 6 berurutan.
3. Di akhir setiap task ada **Checkpoint**. Jalankan perintahnya dan pastikan hasilnya sesuai sebelum lanjut.
4. Kode CSS, JavaScript, Blade, dan tes harus **persis** seperti di dokumen (komentar kode boleh dipertahankan).
5. Jika ada yang tidak cocok dengan kondisi repo, berhenti dan laporkan; jangan menebak.
6. Setelah semua task selesai, jalankan `php artisan test`; hasil wajib **134 passed**.
7. Commit hanya jika manusia secara eksplisit menyuruh "commit".

---

## 1. Ringkasan & Ruang Lingkup

### 1.1 Yang dikerjakan

| Area | File | Hasil |
|---|---|---|
| Gaya halaman detail | `public/css/storefront.css` | Blok CSS baru di akhir file: breadcrumb, lembar barang, pelat produk, nota pesanan, chip varian, stepper jumlah, keyframes, reduced motion |
| Interaksi ringan | `public/js/product-detail.js` (baru) | Ganti foto galeri lewat thumbnail, stepper jumlah dengan batas stok, hormat `prefers-reduced-motion` |
| Slot script layout | `resources/views/layouts/shop.blade.php` | Tambah `@stack('scripts')` setelah `retro.js` |
| Halaman detail | `resources/views/products/show.blade.php` | Rewrite total menjadi lembar barang kiri + nota pesanan kanan |
| Tes | `tests/Feature/ProductDetailFrontendTest.php` (baru) | 4 tes baru: struktur, chip terpilih, galeri/fallback, state habis/kosong |

### 1.2 Di luar scope (JANGAN dikerjakan di fase ini)

- Beranda, katalog, keranjang, checkout, alamat, pesanan, auth, dan dashboard admin **tidak diubah**.
- Header/footer toko dan menu toko tidak diubah; hanya menambah `@stack('scripts')` di `layouts/shop.blade.php`.
- Tidak ada perubahan controller, service, request, model, migration, seeder, partial, atau route.
- Tidak ada build tool: jangan jalankan `npm`, jangan sentuh `package.json`, `vite.config.js`, `webpack.mix.js`, `tailwind.config.js`, `resources/css/app.css`, `resources/js/app.js`.
- Tidak memakai library JavaScript (jQuery, Alpine, React, dll). JavaScript baru ditulis sebagai IIFE ES5 biasa.
- Tidak mengubah `public/js/retro.js`, `public/css/base.css`, atau blok CSS katalog/beranda yang sudah ada di `storefront.css`.
- Tidak menambah gambar produk, lightbox, zoom, pencarian varian, rekomendasi produk, ulasan, size chart, sticky bar, atau fitur lain.
- Tidak mengubah logika pemilihan varian atau stok; semua data berasal dari controller yang sudah ada.
- Tidak menghapus partial lama yang masih dipakai halaman lain.

### 1.3 Definisi selesai (DoD)

- `/products/{slug}` (contoh: `/products/tas-tote-kanvas`) menampilkan breadcrumb dan satu lembar barang berbingkai 2 px tinta:
  - Kiri: pelat produk bergradasi kategori, stiker kategori + `Toko Baju`, foto utama atau fallback kaos SVG, strip thumbnail bila gambar lebih dari satu.
  - Kanan: bar gelap `Nota pesanan` / `Toko Baju`, judul produk uppercase, tiket harga kuning, deskripsi, garis putus-putus, pilihan Ukuran dan Warna, meta stok + berat, lalu form pesanan atau pesan state.
- Lebar >= 980 px: dua kolom (pelat produk 1.06fr, nota pesanan 0.94fr). Di bawah 980 px: bertumpuk vertikal (pelat di atas, nota di bawah), tanpa horizontal scroll pada 320, 360, 390, 768, dan 979 px.
- Chip ukuran dengan total stok 0 **bukan link** (putus-putus, dicoret, `aria-disabled="true"`, teks tersembunyi "stok habis"). Chip ukuran/warna yang dipilih memakai `aria-current="true"`.
- Link chip mempertahankan query `size` dan `color` yang relevan sehingga pilihan tetap setelah reload.
- Varian terpilih stok > 0: tampil `Stok: N`, stepper jumlah `min=1` `max=N`, dan form POST ke `route('cart.store')` dengan `@csrf`, `name="product_variant_id"`, dan tombol literal `Tambah ke Keranjang`. Guest tetap melihat form dan catatan singkat bahwa keranjang membutuhkan akun.
- Varian terpilih stok 0: tampil `Stok: 0` dan `Stok habis untuk kombinasi ini.`, tanpa form/tombol.
- Produk tanpa varian aktif: tampil `Belum ada varian yang tersedia.` beserta penjelasan langkah berikutnya, tanpa form.
- Galeri: klik thumbnail mengganti `src` dan `alt` gambar utama, memindahkan class `is-active` dan `aria-pressed`, serta memutar animasi cetak (kecuali reduced motion). Gambar utama yang gagal dimuat disembunyikan sehingga fallback kaos SVG terlihat. Tombol thumbnail yang gambarnya gagal dihapus; strip thumbnail disembunyikan otomatis bila tidak ada tombol tersisa.
- Stepper jumlah (dengan JavaScript): tombol minus/plus menaikkan-menurunkan nilai dalam rentang 1..stok, menonaktifkan tombol di batas, dan memberi bump halus (kecuali reduced motion). Tanpa JavaScript, input angka tetap bisa diketik dan dibatasi server.
- Motion: satu orkestrasi masuk halaman + animasi lokal galeri/stepper; semua animasi dan transform hover dimatikan pada `prefers-reduced-motion: reduce`.
- `php artisan test` -> **134 passed**, tanpa mengubah tes lama.
- Semua fokus keyboard terlihat; urutan tab logis; harga dibacakan sebagai rupiah penuh; tombol ikon punya `aria-label`.

---

## 2. Konteks & Temuan Audit (fakta repo)

| # | Temuan | Konsekuensi untuk pekerjaan |
|---|---|---|
| 1 | Route publik `GET /products/{slug}` bernama `products.show`, ditangani `App\Http\Controllers\ProductController@show` (di `routes/web.php` diimpor dengan alias `ShopProductController`). | Jangan ubah route/controller. View hanya memakai data yang sudah dikirim controller. |
| 2 | `ProductController@show` hanya mengambil produk `active()`, eager load `category`, `images` (primary dulu, lalu `sort_order`, `id`), dan `variants` aktif (`is_active = true`, urut `size` lalu `color`). Lazy loading dilarang di non-production. | Jangan memanggil query model di Blade. `$product->category`, `$product->images`, `$variants` aman karena sudah di-eager load. Jangan mengubah urutan varian di view. |
| 3 | Controller mengirim `$product`, `$sizes`, `$selectedSize`, `$colors`, `$selectedColor`, `$selectedVariant`, `$stockBySize`. Ukuran default = ukuran pertama yang punya stok, jika semua habis = ukuran pertama. Warna default = warna pertama yang stoknya > 0 pada ukuran terpilih. Query `size`/`color` yang tidak valid jatuh ke default. | Chip ukuran memakai `$stockBySize[$size]`; chip warna memakai `$colors` untuk ukuran terpilih. Jangan menghitung ulang stok di JavaScript atau Blade. |
| 4 | Jika `$selectedVariant` ada dan stok 0, controller tetap mengirim varian tersebut. Jika `$sizes` kosong, tidak ada varian aktif. | Cabang state: form hanya saat stok > 0; pesan habis saat stok 0; pesan kosong saat `$sizes->isEmpty()`. |
| 5 | `resources/views/products/show.blade.php` saat ini masih memakai class Tailwind (`grid`, `rounded`, dll) yang tidak dimuat CSS-nya, sehingga tampil polos di dalam shell retro. | Rewrite total file ini. Jangan sekadar menambah class. |
| 6 | `layouts/shop.blade.php` memuat Google Fonts (Barlow Condensed + Roboto Slab), `css/base.css`, `css/storefront.css`, dan `js/retro.js` (defer) di akhir body. Belum ada `@stack('scripts')`. | Tambah satu baris `@stack('scripts')` setelah `retro.js`; jangan ubah bagian lain layout. |
| 7 | `public/css/base.css` sudah menyediakan token warna, font, gradient kartu, radius, shadow, durasi, easing, `.visually-hidden`, `.price*`, `.shop-wrap`, `.shop-main`, dan style `.retro-btn`. | Pakai token yang ada. Jangan menambah warna/token baru. Jangan mengubah `base.css`. |
| 8 | Partial `products/_tee.blade.php` menerima `$tone` (`red`, `green`, `indigo`, `orange`, `yellow`, `silver`) dan `$class`; SVG dekoratif `aria-hidden="true"`. | Pakai ulang untuk fallback dan latar pelat. Jangan menduplikasi SVG. |
| 9 | Partial `products/_price.blade.php` menerima `$price` dan `$class`; membungkus harga dengan `<p class="price ..." aria-label="Rp 149.000">` dan menyembunyikan pecahan visual dari pembaca layar. | Harga utama wajib lewat partial ini dengan class tambahan `product-slip__amount`. Jangan menulis ulang markup harga. |
| 10 | Baseline tes sebelum fase ini: **130 passed**. Tes lama yang menyentuh halaman detail: `CatalogTest` (galeri, varian, stok, varian habis), `CartTest` (`test_product_detail_page_shows_add_to_cart_form`), `FrontendAssetsTest`. | Pertahankan teks `Stok: 5`, `Stok: 2`, `Stok: 0`, `Stok habis untuk kombinasi ini.`, `Tambah ke Keranjang`, `name="product_variant_id"`, `value="{id varian}"`, nama file gambar (`detail-1.jpg`, `detail-2.jpg`). Jangan ubah tes lama. |
| 11 | `tests/Feature/CartTest.php` menguji halaman detail sebagai guest: tombol `Tambah ke Keranjang`, `name="product_variant_id"`, dan `value="ID"` harus ada di HTML. | Guest tetap dirender form; jangan sembunyikan form di balik `@auth`. Cukup tambah catatan `@guest`. |
| 12 | Folder `storage/app/public/products` pada repo bersih tidak berisi gambar; seluruh path seeder bisa 404. | Fallback kaos SVG dan `onerror` wajib dipertahankan. Jangan menghapus fallback dengan asumsi gambar selalu ada. |
| 13 | Seeder membuat kategori `kaos`, `kemeja`, `celana`, `jaket`, `aksesoris`; produk contoh `tas-tote-kanvas` ada di kategori aksesoris dengan satu varian `All Size` / `Hitam`. | Peta tone di view mengikuti slug kategori yang sama dengan katalog. |
| 14 | PHP proyek 7.4.33. | Dilarang `match`, `?->`, named arguments, enum, `str_contains`. Gunakan `optional()`, `??`, dan sintaks Blade biasa. JavaScript ditulis ES5. |
| 15 | Tidak ada build tool; aset disajikan langsung dari `public/`. | File JS baru diletakkan di `public/js/product-detail.js`, dipanggil via `asset('js/product-detail.js')` dengan `defer`. |
| 16 | `phpunit.xml` memakai SQLite in-memory; tes berjalan tanpa database MySQL. | Tambah `tests/Feature/ProductDetailFrontendTest.php` memakai `RefreshDatabase` dan factory yang sudah ada. |
| 17 | Katalog retro memakai pola stiker gelap, gradient kartu, tipografi Barlow Condensed, warna oranye/kuning sebagai aksen. | Halaman detail harus terasa satu keluarga dengan katalog dan beranda, bukan tema baru. |

---

## 3. Brief Desain

### 3.1 Konsep

**"Lembar barang / nota pesanan."**

Jika beranda adalah sampul katalog dan katalog adalah lembar indeks, maka halaman detail adalah **satu lembar barang** yang dibuka dari indeks: pelat foto bergradasi kategori di sisi kiri dan **nota pesanan** krem di sisi kanan. Pengguna datang untuk memastikan produk, memilih ukuran/warna, lalu menambahkannya ke keranjang; karena itu hanya ada satu fokus visual dan satu jalur aksi.

- **Satu elemen berani:** tiket harga kuning dengan bayangan keras tinta di nota pesanan. Tidak ada aksen besar lain di halaman.
- **Pelat produk** memakai gradient kartu yang sama dengan kartu katalog, stiker kategori berwarna tone, label `Toko Baju`, dan foto produk/kaos SVG.
- **Nota pesanan** meniru struk toko: bar gelap di atas, judul besar, harga seperti label tempel, garis putus-putus, pilihan varian seperti kotak centang katalog, stepper jumlah, dan tombol oranye penuh.
- Tidak ada seksi tambahan di bawah lembar (deskripsi panjang, rekomendasi, ulasan) karena data dan kebutuhan fase ini tidak memintanya.

### 3.2 Prinsip yang dipertahankan

1. **Cetak, bukan kartu SaaS:** sudut tegas (radius 0 untuk komponen baru), garis 2 px tinta, bayangan keras tanpa blur, tanpa gradient dekoratif baru.
2. **Warna sudah ditentukan:** krem, tinta, indigo, oranye, kuning, merah, hijau, silver dari token `base.css`. Gradient kategori sudah menjadi bahasa visual katalog.
3. **Tipografi condensed sebagai suara utama:** judul dan harga memakai Barlow Condensed tebal; label kecil memakai Roboto Slab uppercase; teks catatan memakai system UI agar mudah dibaca.
4. **Satu jalur aksi:** hanya satu tombol primer oranye `Tambah ke Keranjang`; semua pilihan varian memakai chip yang tenang.
5. **Ramah data nyata:** nama panjang, deskripsi panjang, gambar hilang, stok 0, dan produk tanpa varian harus tetap terlihat rapi dan jelas.
6. **Motion melayani orientasi:** animasi masuk membimbing mata dari foto ke harga ke pilihan, lalu berhenti; tidak ada animasi berulang.

### 3.3 Palet warna (semua token sudah ada di `public/css/base.css`)

| Token | Nilai | Pemakaian di halaman detail |
|---|---|---|
| `--color-paper` | `#EDE6D2` | Latar chip varian belum dipilih, latar pesan habis, latar input jumlah |
| `--color-paper-light` | `#F6F0DF` | Latar lembar barang, latar nota, latar tombol stepper, latar thumbnail |
| `--color-ink` | `#1B1B1B` | Border lembar, teks utama, border dan bayangan keras tiket harga, border chip |
| `--color-ink-soft` | `#4A463A` | Deskripsi, label kelompok, breadcrumb, berat, chip habis, catatan |
| `--color-label-dark` | `#2B2A1E` | Bar nota, stiker kategori/retailer, latar chip terpilih |
| `--color-label-text` | `#F4EFE0` | Teks di atas bar gelap, stiker, chip terpilih |
| `--color-accent-yellow` | `#F7C531` | Latar tiket harga, teks `Nota pesanan`, hover chip/tombol stepper |
| `--color-accent-orange` | `#F29A1F` | Tombol `Tambah ke Keranjang`, bayangan chip terpilih, aksen bawah footer, latar thumbnail aktif |
| `--color-accent-red` | `#D3262B` | Garis kiri pesan stok habis, titik stok kosong, tone kategori kaos |
| `--color-accent-green` | `#1E8A4A` | Titik stok tersedia, tone kategori kemeja |
| `--color-silver` | `#B8B9BE` | Tone fallback kategori tak dikenal |
| `--gradient-card` | Indigo 900 -> indigo 500 -> mist -> paper | Latar pelat produk (sudah ada di `base.css`) |

Tidak ada warna solid baru. Garis putus-putus memakai `rgba(27, 27, 27, ...)` dan bayangan foto memakai hitam transparan; keduanya hanya variasi alpha dari tinta/hitam yang sudah ada.

Peta tone kategori:

| Slug kategori | Tone | Hex untuk `--tone` |
|---|---|---|
| `kaos` | red | `#D3262B` |
| `kemeja` | green | `#1E8A4A` |
| `celana` | indigo | `#2F2E85` |
| `jaket` | orange | `#F29A1F` |
| `aksesoris` | yellow | `#F7C531` |
| lainnya | silver | `#B8B9BE` |

### 3.4 Tipografi

| Elemen | Font | Ukuran / baris | Perlakuan |
|---|---|---|---|
| Breadcrumb | Barlow Condensed 600 | 12 px / 1.3 | Uppercase, tracking 0.1em, ink-soft; pemisah `/` |
| Stiker kategori & retailer | Barlow Condensed 700 | 11 px / 10 px | Uppercase, tracking 0.12em / 0.16em, teks krem, kotak gelap |
| Kicker nota `Nota pesanan` | Roboto Slab 700 | 10 px / 1 | Uppercase, tracking 0.18em, kuning |
| Nama produk (H1) | Barlow Condensed 800 | `clamp(38px, 5.2vw, 68px)` / 0.9 | Uppercase, tracking 0.005em, `overflow-wrap: anywhere`, ink |
| Harga | Barlow Condensed 800 (via partial `_price`) | `clamp(44px, 6vw, 84px)` | Tiket kuning border 2 px, bayangan keras 5px 5px 0 ink, ink |
| Deskripsi | Barlow Condensed 500 | 16.5 px / 1.5 | Maks 54ch, ink-soft, `overflow-wrap: anywhere`, `white-space: pre-line` |
| Label kelompok (`Ukuran`, `Warna`, `Jumlah`) | Roboto Slab 700 | 10 px / 1 | Uppercase, tracking 0.16em, ink-soft |
| Chip varian | Barlow Condensed 700 | 15 px / 1 | Uppercase, tracking 0.08em, min-width 48 px, min-height 44 px |
| Stok | Barlow Condensed 700 | 16 px / 1.2 | Uppercase, tracking 0.05em, diawali titik hijau/merah 9 px |
| Berat | System UI 500 | 13 px / 1.4 | Ink-soft |
| Tombol utama | Barlow Condensed 700 (`.retro-btn`) | 16 px | Uppercase, tracking 0.1em, tinggi minimum 52 px |
| Catatan guest | System UI 400 | 12.5 px / 1.45 | Ink-soft |

### 3.5 Layout & wireframe

**Desktop (>= 980 px):** container toko maksimal 1180 px; lembar barang grid 2 kolom `minmax(0, 1.06fr) minmax(0, 0.94fr)`, border 2 px tinta, tanpa radius; pelat kiri dan nota kanan dipisah border kiri 2 px tinta pada nota. Pelat kiri memanjang mengikuti tinggi nota.

```
[ Beranda / Katalog / Aksesoris ]   <- breadcrumb di luar lembar

+---------------------------------------+---------------------------------------+
| [■ AKSESORIS]             [TOKO BAJU] | [NOTA PESANAN]             [TOKO BAJU] |
|                                       |                                       |
|      gradient kartu + tee SVG         | TAS TOTE KANVAS                       |
|      +----------------------+         | +-------------------+                 |
|      |   FOTO PRODUK UTAMA  |         | | Rp 79.000         |  tiket kuning   |
|      |   (object-fit contain)|        | +-------------------+  bayangan keras |
|      +----------------------+         |                                       |
|                                       | Produk contoh untuk katalog ...       |
| - - - - - - - - - - - - - - - - - - - | - - - - - - - - - - - - - - - - - - - |
| [thumb 1] [thumb 2]                   | UKURAN     [ ALL SIZE ]               |
|                                       | WARNA      [ HITAM ]                  |
|                                       |                                       |
|                                       | ● Stok: 22                 Berat 250 g |
|                                       |                                       |
|                                       | JUMLAH                    [-][ 1 ][+]  |
|                                       | [      TAMBAH KE KERANJANG        ]   |
|                                       | Catatan untuk guest ...               |
+---------------------------------------+---------------------------------------+
```

**Mobile (< 980 px):** satu kolom; pelat produk di atas, nota pesanan di bawah. Pelat dan nota dipisah border atas 2 px tinta pada nota. Padding dalam memakai `clamp()` agar tidak sesak di 320 px.

```
[ Beranda / Katalog / Aksesoris ]

+----------------------------------+
| [■ KATEGORI]          [TOKO BAJU]|
|   gradient + foto / tee SVG      |
| - - - - - - - - - - - - - - - - -|
| [thumb 1] [thumb 2]              |
+----------------------------------+
| [NOTA PESANAN]        [TOKO BAJU]|
| JUDUL PRODUK (boleh 2 baris)     |
| [Rp 79.000]                      |
| deskripsi ...                    |
| - - - - - - - - - - - - - - - - -|
| UKURAN  [chip] [chip] ...        |
| WARNA   [chip] [chip] ...        |
| ● Stok: N             Berat N g  |
| JUMLAH             [-][ 1 ][+]   |
| [      TAMBAH KE KERANJANG     ] |
| catatan guest ...                |
+----------------------------------+
```

Ukuran & spasi kunci:
- `.shop-main` sudah memberi padding `26px 16px 72px`; jangan menambah wrapper lebar baru.
- Pelat: kepala `padding: 14px 16px 0`; panggung `min-height: clamp(300px, 82vw, 430px)`, `padding: clamp(20px, 4vw, 44px) 16px`; gambar utama absolute inset 0 dengan padding `clamp(16px, 3.4vw, 36px)` agar tidak menutupi stiker.
- Strip thumbnail: `padding: 12px 16px 16px`, `gap: 10px`, thumbnail 74x74 px, border atas putus-putus, bisa digulir horizontal bila gambar banyak.
- Nota: bar atas `padding: 10px 16px`; isi `padding: clamp(20px, 2.6vw, 28px)`.
- Tiket harga: `margin-top: 18px`, `padding: 12px 16px 14px`, `max-width: 100%`.
- Detail di bawah harga: `margin-top: 18px`; garis putus-putus `margin: 18px 0 16px`; jarak antar kelompok varian 14 px.
- Meta stok/berat: `margin-top: 16px`, flex wrap, stok kiri dan berat kanan.
- Form: `margin-top: 18px`; stepper 3 kolom tetap `46px 58px 46px` (tinggi minimum 48 px); tombol penuh lebar dengan `margin-top: 14px`.
- Angka ajaib di CSS hanya nilai yang tertulis di blok kode; jangan menggantinya dengan perkiraan sendiri.

### 3.6 Interaksi & state

| Elemen | Perilaku |
|---|---|
| Thumbnail galeri | Klik mengganti foto utama; thumbnail aktif berlatar oranye dan `aria-pressed="true"`; hover (perangkat hover) berlatar kuning dan naik 2 px |
| Gambar utama gagal dimuat | `onerror="this.hidden = true"` menyembunyikan foto sehingga kaos SVG di belakangnya terlihat |
| Thumbnail gagal dimuat | Tombol thumbnail dihapus; jika tidak ada tombol tersisa, strip disembunyikan (`strip.hidden = true`) |
| Chip warna/ukuran | Link biasa dengan query; hover mengangkat 1 px + bayangan keras; terpilih berlatar gelap + bayangan oranye; fokus keyboard mengikuti outline global `base.css` |
| Ukuran stok 0 | Span putus-putus, teks dicoret, tidak bisa difokus/diklik, teks tambahan `stok habis` untuk pembaca layar |
| Stepper jumlah | Minus/plus mengubah angka dalam rentang 1..stok, tombol di batas `disabled`, input angka tetap bisa diketik; perubahan memicu bump singkat |
| Tombol `Tambah ke Keranjang` | Tombol submit form POST biasa; saat ditekan bergeser 1 px dengan bayangan lebih tipis; hover mengangkat 2 px + bayangan keras (class `.retro-btn` yang sudah ada) |
| Stok 0 | Tidak ada stepper/tombol; hanya `Stok: 0` dan kotak pesan `Stok habis untuk kombinasi ini.` |
| Tanpa varian | Tidak ada kelompok chip, meta, atau form; hanya kotak `Belum ada varian yang tersedia.` |

### 3.7 Copy yang dipakai (jangan diubah tanpa alasan)

- Bar nota: `Nota pesanan` dan `Toko Baju`.
- Breadcrumb: `Beranda`, `Katalog`, nama kategori.
- Label: `Ukuran`, `Warna`, `Jumlah`.
- Meta: `Stok: {n}`, `Berat {n} g`.
- State habis: `Stok habis untuk kombinasi ini.`
- State tanpa varian: `Belum ada varian yang tersedia.` dan `Produk ini belum bisa ditambahkan ke keranjang sampai varian tersedia.`
- Tombol: `Tambah ke Keranjang` (huruf kapital di CSS, teks HTML tetap seperti ini).
- Catatan guest: `Keranjang membutuhkan akun. Anda akan diarahkan ke halaman masuk, lalu kembali ke lembar ini.`
- Deskripsi kosong: `Belum ada deskripsi untuk produk ini.`
- Teks tersembunyi chip habis: `, stok habis`.

Aturan copy: bahasa Indonesia aktif, tanpa tanda seru, tanpa kalimat urgensi palsu, tanpa label `Harga` (angka pada tiket sudah jelas), tanpa embel-embel promosi.

### 3.8 Review keunikan (hindari default AI)

- Tidak memakai kartu putih radius besar + shadow lembut; seluruh lembar memakai border tegas dan bayangan keras.
- Tidak memakai hero gradient ungu-biru baru; gradient yang dipakai adalah `--gradient-card` milik katalog.
- Tidak memakai deretan ikon fitur, badge trust, rating bintang, atau seksi "Kenapa memilih kami".
- Tidak memakai font display generik; Barlow Condensed + Roboto Slab sudah menjadi identitas toko.
- Tidak memakai semua elemen disorot; hanya tiket harga yang menjadi aksen kuning besar, tombol oranye tetap satu-satunya CTA.
- Tidak memakai label dekoratif bernomor atau eyebrow tambahan di luar stiker kategori dan kicker `Nota pesanan` yang punya fungsi.

### 3.9 Catatan review desain sebelum menulis kode

Dua putaran review dilakukan sebelum kode final ditetapkan:

| Temuan awal | Revisi yang dipakai |
|---|---|
| Label `Harga` di atas tiket kuning hanya mengulang informasi | Hapus label; tiket kuning langsung menampilkan angka rupiah |
| Badge kategori dan retailer berpotensi berebut perhatian | Keduanya tetap kecil di kepala pelat; kategori kiri dengan titik tone, retailer kanan `margin-left: auto` |
| Menduplikasi markup harga berisiko menghilangkan `aria-label` rupiah | Wajib memakai partial `products._price` dengan class `.product-slip__amount` |
| Pesan stok habis dengan latar merah muda berada di luar palet | Pakai latar `--color-paper` dengan garis kiri merah; tidak ada warna baru |
| Hover transform tetap jalan saat pengguna memilih reduced motion | Blok reduced motion mematikan animasi keyframe sekaligus transform hover/fokus yang bergerak |
| Nama produk panjang di 320 px atau 980 px berisiko overflow | H1 memakai `overflow-wrap: anywhere`, lebar minimum 0 pada anak grid, dan ukuran minimum 38 px |
| Thumbnail rusak bisa menyisakan kotak kosong | `onerror` menghapus tombol rusak dan menyembunyikan strip bila tombol habis |
| Tile/stepper tampak aktif di DOM tetapi interaksi mati saat `data-product-sheet` lupa dipasang | `<article>` wajib memiliki atribut `data-product-sheet`; tes baru mengunci atribut ini |
| Banyak animasi berisiko ramai | Satu urutan masuk halaman (6 langkah) + animasi lokal galeri/stepper; tidak ada loop |

---

## 4. Motion Plan

Prinsip: gerakkan hanya `transform` dan `opacity`; tidak ada animasi loop; halaman tetap terbaca penuh bila animasi mati. Easing memakai `--ease-out: cubic-bezier(0.2, 0.7, 0.2, 1)`. Durasi pendek memakai `--dur-fast: 180ms`.

| Elemen | Pemicu | Efek | Durasi | Delay | Reduced motion |
|---|---|---|---|---|---|
| `.product-crumbs` | Muat halaman | `product-rise`: naik 10 px + fade | 350 ms | 0 | `animation: none` |
| `.product-plate` | Muat halaman | `product-rise`: naik 10 px + fade | 500 ms | 50 ms | `animation: none` |
| `.product-plate__stage` | Muat halaman | `product-stage-in`: naik 8 px + skala 0.97 -> 1 | 600 ms | 120 ms | `animation: none` |
| `.product-slip__head` | Muat halaman | `product-bar-in`: `scaleX(0)` -> 1 dari kiri (`transform-origin: left center`) | 420 ms | 140 ms | `animation: none` |
| `.product-slip__title` | Muat halaman | `product-rise` | 460 ms | 180 ms | `animation: none` |
| `.product-slip__price` | Muat halaman | `product-tag-in`: naik 8 px, rotasi -2 derajat, skala 1.04 -> normal | 420 ms | 260 ms | `animation: none` |
| `.product-slip__details` | Muat halaman | `product-rise` | 480 ms | 340 ms | `animation: none` |
| `.product-plate__img.is-printing` | Klik thumbnail (JS) | `product-gallery-print`: fade + naik 6 px + skala 0.985 -> 1 | 280 ms | 0 | Class tidak ditambahkan JS; CSS `animation: none` |
| `.product-thumb` | Hover / aktif | Naik 2 px, warna latar berubah | 180 ms | 0 | Transisi & transform dimatikan |
| `a.option-chip` | Hover | Geser (-1px, -1px) + bayangan keras 3px 3px | 180 ms | 0 | Transform hover dimatikan; warna tetap berubah |
| `.product-order__submit` | Aktif ditekan | Geser (1px, 1px) + bayangan 2px 2px | 180 ms | 0 | Transform aktif dimatikan |
| `.qty.is-bumped .qty__input` | Klik minus/plus (JS) | `product-qty-bump`: skala 1 -> 1.08 -> 1 | 180 ms | 0 | Class tidak ditambahkan JS; CSS `animation: none` |

Catatan implementasi:
- Urutan masuk halaman total sekitar 0.82 detik (selesai paling lambat 340 ms + 480 ms). Jangan menambah delay lebih panjang.
- JS memeriksa `window.matchMedia("(prefers-reduced-motion: reduce)").matches` sekali saat halaman dimuat; jika true, class `is-printing` dan `is-bumped` tidak pernah ditambahkan.
- Untuk memutar ulang animasi saat thumbnail yang sama diklik berulang, JS menghapus class lalu memaksa reflow dengan `void mainImage.offsetWidth` sebelum menambah class kembali.
- CSS reduced motion berada di akhir blok produk sehingga menimpa aturan hover/aktif sebelumnya.

---

## 5. Peta File

### 5.1 Dibuat

| File | Isi |
|---|---|
| `public/js/product-detail.js` | IIFE ES5: galeri thumbnail + stepper jumlah |
| `tests/Feature/ProductDetailFrontendTest.php` | 4 tes fitur baru |

### 5.2 Diubah

| File | Perubahan |
|---|---|
| `public/css/storefront.css` | Tambah blok `Detail produk - lembar barang` di akhir file (di bawah blok katalog). Tidak mengubah baris yang sudah ada. |
| `resources/views/layouts/shop.blade.php` | Tambah `@stack('scripts')` setelah `<script src="{{ asset('js/retro.js') }}" defer></script>` |
| `resources/views/products/show.blade.php` | Timpa total dengan markup lembar barang + push script |

### 5.3 Tidak disentuh

- `app/Http/Controllers/ProductController.php`, `app/Models/*`, `routes/web.php`
- `resources/views/products/_tee.blade.php`, `_price.blade.php`, `_retro-card.blade.php`, `index.blade.php`
- `resources/views/layouts/_shop-links.blade.php`, header/footer, partial flash/errors
- `public/css/base.css`, `public/js/retro.js`, CSS halaman lain
- `tests/Feature/CatalogTest.php`, `CatalogFrontendTest.php`, `CartTest.php`, `FrontendAssetsTest.php`
- `package.json`, `webpack.mix.js`, `phpunit.xml`, `.env`, migration, seeder

---

## 6. Task 0 - Preflight

**Tujuan:** memastikan baseline repo sesuai sebelum menyentuh file.

### 6.1 Langkah

1. Buka terminal di root proyek.
2. Pastikan tidak ada perubahan yang belum di-commit dari pekerjaan lain:
   ```powershell
   git status --short
   ```
   Jika ada file berubah yang bukan milikmu, **berhenti dan lapor**; jangan `git checkout`, `git reset`, atau menghapus file orang lain.
3. Jalankan baseline tes:
   ```powershell
   php artisan test
   ```
4. Catat jumlah akhir: harus **130 passed**.
5. Cek versi runtime:
   ```powershell
   php -v
   node --version
   ```
   PHP harus 7.4.x. Node hanya dipakai untuk `node --check`; jika Node tidak tersedia, lewati cek sintaks JS dan andalkan pemeriksaan browser (jangan menginstal Node/npm untuk proyek ini).

### 6.2 Checkpoint

- `git status --short` bersih.
- `php artisan test` -> `Tests: 130 passed`.
- Tidak ada file yang diubah pada task ini.

---

## 7. Task 1 - CSS Halaman Detail (`public/css/storefront.css`)

**Tujuan:** menyediakan seluruh gaya halaman detail tanpa mengubah tampilan beranda/katalog atau komponen bersama. Semua class baru memakai awalan `product-`, `option-`, dan `qty`.

### 7.1 Langkah

1. Buka `public/css/storefront.css`.
2. Gulir ke paling bawah file. Biarkan seluruh isi lama apa adanya.
3. Tambahkan **tepat di bawah baris terakhir** blok CSS berikut (termasuk komentar pembuka).
4. Jangan mengganti token/warna dengan nilai lain. Jangan menambah `@import` atau font baru.
5. Pastikan `.product-sheet [hidden]` ada; aturan ini diperlukan karena `img { display: block; }` di `base.css` dapat mengalahkan atribut `hidden` pada gambar utama yang gagal dimuat.

### 7.2 Kode lengkap (tempel di akhir file)

```css
/* ============================================================
   Detail produk - lembar barang
   Blok ini hanya dipakai halaman /products/{slug}.
   ============================================================ */

.product-sheet [hidden] {
  display: none !important;
}

/* ---------- Jejak halaman ---------- */

.product-crumbs {
  margin-bottom: 14px;
  animation: product-rise 0.35s var(--ease-out) both;
}

.product-crumbs__list {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0 4px;
  color: var(--color-ink-soft);
  font: 600 12px/1.3 var(--font-display);
  text-transform: uppercase;
  letter-spacing: 0.1em;
}

.product-crumbs__list li {
  display: inline-flex;
  align-items: center;
}

.product-crumbs__list li + li::before {
  content: "/";
  margin: 0 6px;
  color: var(--color-ink-soft);
  opacity: 0.55;
}

.product-crumbs__list a {
  display: inline-block;
  padding: 8px 0;
  border-bottom: 1px solid transparent;
}

.product-crumbs__list a:hover {
  border-bottom-color: var(--color-accent-red);
  color: var(--color-ink);
}

/* ---------- Lembar barang ---------- */

.product-sheet {
  display: grid;
  grid-template-columns: minmax(0, 1fr);
  border: 2px solid var(--color-ink);
  background: var(--color-paper-light);
}

@media (min-width: 980px) {
  .product-sheet {
    grid-template-columns: minmax(0, 1.06fr) minmax(0, 0.94fr);
  }
}

/* ---------- Pelat produk ---------- */

.product-plate {
  display: flex;
  flex-direction: column;
  min-width: 0;
  overflow: hidden;
  background: var(--gradient-card);
  animation: product-rise 0.5s var(--ease-out) 0.05s both;
}

.product-plate__head {
  position: relative;
  z-index: 3;
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 14px 16px 0;
}

.product-plate__cat,
.product-plate__retailer {
  display: inline-flex;
  align-items: center;
  padding: 6px 9px;
  border-radius: var(--radius-label);
  background: var(--color-label-dark);
  color: var(--color-label-text);
  text-transform: uppercase;
}

.product-plate__cat {
  gap: 7px;
  font: 700 11px/1 var(--font-display);
  letter-spacing: 0.12em;
}

.product-plate__cat::before {
  content: "";
  width: 8px;
  height: 8px;
  background: var(--tone, var(--color-silver));
}

.product-plate__retailer {
  margin-left: auto;
  font: 700 10px/1 var(--font-display);
  letter-spacing: 0.16em;
}

.product-plate__stage {
  position: relative;
  flex: 1 1 auto;
  display: grid;
  place-items: center;
  min-height: clamp(300px, 82vw, 430px);
  padding: clamp(20px, 4vw, 44px) 16px;
  animation: product-stage-in 0.6s var(--ease-out) 0.12s both;
}

.product-plate__tee {
  position: relative;
  z-index: 1;
  width: min(76%, 420px);
  height: auto;
  transform: rotate(-3deg);
  filter: drop-shadow(0 18px 22px rgba(0, 0, 0, 0.3));
}

.product-plate__img {
  position: absolute;
  inset: 0;
  z-index: 2;
  width: 100%;
  height: 100%;
  padding: clamp(16px, 3.4vw, 36px);
  object-fit: contain;
  filter: drop-shadow(0 12px 18px rgba(0, 0, 0, 0.22));
}

.product-plate__img.is-printing {
  animation: product-gallery-print 0.28s var(--ease-out) both;
}

.product-plate__thumbs {
  position: relative;
  z-index: 3;
  display: flex;
  gap: 10px;
  margin-top: auto;
  padding: 12px 16px 16px;
  overflow-x: auto;
  border-top: 1px dashed rgba(27, 27, 27, 0.45);
  scrollbar-width: thin;
}

.product-plate__thumbs:empty {
  display: none;
}

.product-thumb {
  flex: 0 0 auto;
  width: 74px;
  height: 74px;
  padding: 4px;
  border: 2px solid var(--color-ink);
  border-radius: 0;
  background: var(--color-paper-light);
  transition: transform var(--dur-fast) var(--ease-out),
    background var(--dur-fast) var(--ease-out);
}

.product-thumb img {
  width: 100%;
  height: 100%;
  object-fit: contain;
}

.product-thumb.is-active {
  background: var(--color-accent-orange);
  transform: translateY(-2px);
}

@media (hover: hover) {
  .product-thumb:hover {
    background: var(--color-accent-yellow);
    transform: translateY(-2px);
  }

  .product-thumb.is-active:hover {
    background: var(--color-accent-orange);
  }
}

/* ---------- Nota pesanan ---------- */

.product-slip {
  display: flex;
  flex-direction: column;
  min-width: 0;
  border-top: 2px solid var(--color-ink);
  background: var(--color-paper-light);
}

@media (min-width: 980px) {
  .product-slip {
    border-top: 0;
    border-left: 2px solid var(--color-ink);
  }
}

.product-slip__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 10px 16px;
  background: var(--color-label-dark);
  color: var(--color-label-text);
  transform-origin: left center;
  animation: product-bar-in 0.42s var(--ease-out) 0.14s both;
}

.product-slip__kicker {
  color: var(--color-accent-yellow);
  font: 700 10px/1 var(--font-slab);
  text-transform: uppercase;
  letter-spacing: 0.18em;
}

.product-slip__brand {
  font: 700 11px/1 var(--font-display);
  text-transform: uppercase;
  letter-spacing: 0.16em;
}

.product-slip__body {
  flex: 1 1 auto;
  padding: clamp(20px, 2.6vw, 28px);
}

.product-slip__title {
  color: var(--color-ink);
  font: 800 clamp(38px, 5.2vw, 68px)/0.9 var(--font-display);
  text-transform: uppercase;
  letter-spacing: 0.005em;
  overflow-wrap: anywhere;
  animation: product-rise 0.46s var(--ease-out) 0.18s both;
}

.product-slip__price {
  width: fit-content;
  max-width: 100%;
  margin-top: 18px;
  padding: 12px 16px 14px;
  border: 2px solid var(--color-ink);
  background: var(--color-accent-yellow);
  box-shadow: 5px 5px 0 var(--color-ink);
  animation: product-tag-in 0.42s var(--ease-out) 0.26s both;
}

.product-slip__amount {
  color: var(--color-ink);
  font-size: clamp(44px, 6vw, 84px);
}

.product-slip__details {
  margin-top: 18px;
  animation: product-rise 0.48s var(--ease-out) 0.34s both;
}

.product-slip__desc {
  max-width: 54ch;
  color: var(--color-ink-soft);
  font: 500 16.5px/1.5 var(--font-body);
  overflow-wrap: anywhere;
  white-space: pre-line;
}

.product-slip__rule {
  height: 0;
  margin: 18px 0 16px;
  border-top: 2px dashed rgba(27, 27, 27, 0.35);
}

/* ---------- Pilihan varian ---------- */

.product-options {
  display: grid;
  gap: 14px;
}

.option-group__label {
  margin: 0 0 7px;
  color: var(--color-ink-soft);
  font: 700 10px/1 var(--font-slab);
  text-transform: uppercase;
  letter-spacing: 0.16em;
}

.option-group__row {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.option-chip {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 48px;
  min-height: 44px;
  padding: 8px 14px;
  border: 2px solid var(--color-ink);
  background: var(--color-paper);
  color: var(--color-ink);
  font: 700 15px/1 var(--font-display);
  text-transform: uppercase;
  letter-spacing: 0.08em;
  transition: background var(--dur-fast) var(--ease-out),
    color var(--dur-fast) var(--ease-out),
    transform var(--dur-fast) var(--ease-out),
    box-shadow var(--dur-fast) var(--ease-out);
}

@media (hover: hover) {
  a.option-chip:hover {
    background: var(--color-accent-yellow);
    transform: translate(-1px, -1px);
    box-shadow: 3px 3px 0 var(--color-ink);
  }

  a.option-chip.is-selected:hover {
    background: var(--color-label-dark);
    color: var(--color-label-text);
    box-shadow: 4px 4px 0 var(--color-accent-orange);
  }
}

.option-chip.is-selected {
  border-color: var(--color-label-dark);
  background: var(--color-label-dark);
  color: var(--color-label-text);
  box-shadow: 3px 3px 0 var(--color-accent-orange);
}

.option-chip--out {
  border-style: dashed;
  border-color: var(--color-ink-soft);
  background: transparent;
  color: var(--color-ink-soft);
  text-decoration: line-through;
  text-decoration-thickness: 2px;
  cursor: not-allowed;
}

/* ---------- Stok, berat, dan state ---------- */

.product-slip__meta {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 6px 14px;
  margin-top: 16px;
}

.product-slip__stock {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  color: var(--color-ink);
  font: 700 16px/1.2 var(--font-display);
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

.product-slip__stock::before {
  content: "";
  flex: 0 0 auto;
  width: 9px;
  height: 9px;
  border-radius: 50%;
  background: var(--color-accent-green);
}

.product-slip__stock.is-empty::before {
  background: var(--color-accent-red);
}

.product-slip__weight {
  color: var(--color-ink-soft);
  font: 500 13px/1.4 var(--font-ui);
}

.product-slip__soldout {
  margin-top: 14px;
  padding: 10px 12px;
  border: 2px solid var(--color-ink);
  border-left: 8px solid var(--color-accent-red);
  background: var(--color-paper);
  color: var(--color-ink);
  font: 600 14px/1.4 var(--font-ui);
}

.product-slip__empty {
  padding: 12px 14px;
  border: 2px dashed var(--color-ink-soft);
  background: var(--color-paper);
}

.product-slip__empty strong {
  display: block;
  color: var(--color-ink);
  font: 700 16px/1.2 var(--font-display);
  text-transform: uppercase;
  letter-spacing: 0.04em;
}

.product-slip__empty span {
  display: block;
  margin-top: 4px;
  color: var(--color-ink-soft);
  font: 500 14px/1.45 var(--font-ui);
}

/* ---------- Form pesanan ---------- */

.product-order {
  margin-top: 18px;
}

.product-order__qty-row {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 10px 14px;
}

.product-order__label {
  color: var(--color-ink-soft);
  font: 700 10px/1 var(--font-slab);
  text-transform: uppercase;
  letter-spacing: 0.16em;
}

.qty {
  display: grid;
  grid-template-columns: 46px 58px 46px;
  align-items: stretch;
  min-height: 48px;
  border: 2px solid var(--color-ink);
  background: var(--color-paper-light);
}

.qty__step {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 46px;
  min-height: 44px;
  padding: 0;
  border: 0;
  border-radius: 0;
  background: transparent;
  color: var(--color-ink);
  font: 700 22px/1 var(--font-display);
  transition: background var(--dur-fast) var(--ease-out),
    color var(--dur-fast) var(--ease-out);
}

.qty__step:first-child {
  border-right: 2px solid var(--color-ink);
}

.qty__step:last-child {
  border-left: 2px solid var(--color-ink);
}

@media (hover: hover) {
  .qty__step:not(:disabled):hover {
    background: var(--color-accent-yellow);
  }
}

.qty__step:active:not(:disabled) {
  background: var(--color-accent-orange);
}

.qty__step:disabled {
  color: var(--color-ink-soft);
  opacity: 0.45;
  cursor: not-allowed;
}

.qty__input {
  width: 100%;
  min-width: 0;
  padding: 0 2px;
  border: 0;
  border-radius: 0;
  background: var(--color-paper);
  color: var(--color-ink);
  font: 800 20px/1 var(--font-display);
  text-align: center;
  -moz-appearance: textfield;
  appearance: textfield;
}

.qty__input::-webkit-outer-spin-button,
.qty__input::-webkit-inner-spin-button {
  margin: 0;
  -webkit-appearance: none;
}

.qty.is-bumped .qty__input {
  animation: product-qty-bump 0.18s var(--ease-out);
}

.product-order__submit {
  width: 100%;
  min-height: 52px;
  margin-top: 14px;
  font-size: 16px;
  letter-spacing: 0.1em;
}

.product-order__submit:active {
  transform: translate(1px, 1px);
  box-shadow: 2px 2px 0 var(--color-ink);
}

.product-order__note {
  margin-top: 10px;
  color: var(--color-ink-soft);
  font: 400 12.5px/1.45 var(--font-ui);
}

/* ---------- Motion ---------- */

@keyframes product-rise {
  from {
    opacity: 0;
    transform: translateY(10px);
  }
  to {
    opacity: 1;
    transform: none;
  }
}

@keyframes product-stage-in {
  from {
    opacity: 0;
    transform: translateY(8px) scale(0.97);
  }
  to {
    opacity: 1;
    transform: none;
  }
}

@keyframes product-bar-in {
  from {
    transform: scaleX(0);
  }
  to {
    transform: scaleX(1);
  }
}

@keyframes product-tag-in {
  from {
    opacity: 0;
    transform: translateY(8px) rotate(-2deg) scale(1.04);
  }
  to {
    opacity: 1;
    transform: none;
  }
}

@keyframes product-gallery-print {
  from {
    opacity: 0;
    transform: translateY(6px) scale(0.985);
  }
  to {
    opacity: 1;
    transform: none;
  }
}

@keyframes product-qty-bump {
  0% {
    transform: scale(1);
  }
  50% {
    transform: scale(1.08);
  }
  100% {
    transform: scale(1);
  }
}

@media (prefers-reduced-motion: reduce) {
  .product-crumbs,
  .product-plate,
  .product-plate__stage,
  .product-plate__img.is-printing,
  .product-slip__head,
  .product-slip__title,
  .product-slip__price,
  .product-slip__details,
  .qty.is-bumped .qty__input {
    animation: none;
  }

  .product-thumb {
    transition: none;
  }

  .product-thumb.is-active,
  .product-thumb:hover,
  .product-thumb.is-active:hover,
  a.option-chip:hover,
  a.option-chip.is-selected:hover,
  .product-order__submit:active {
    transform: none;
  }
}
```

### 7.3 Checkpoint

Jalankan:

```powershell
git diff --stat public/css/storefront.css
Select-String -Path public\css\storefront.css -Pattern '^\.product-sheet \{','^@keyframes product-rise \{','^\.qty \{'
```

Hasil yang diharapkan:
- `git diff --stat` hanya menunjukkan **penambahan** pada `public/css/storefront.css` (tidak ada baris lama yang dihapus).
- Tiga pola ditemukan: `.product-sheet {`, `@keyframes product-rise {`, `.qty {`.
- Tidak ada kurung kurawal yang hilang; jika ragu, buka file di editor dan cek blok terakhir berakhir dengan `}` penutup media query reduced motion.

---

## 8. Task 2 - JavaScript Interaksi (`public/js/product-detail.js`)

**Tujuan:** menambahkan dua interaksi ringan tanpa library: galeri thumbnail dan stepper jumlah. Semua elemen dicari dari `[data-product-sheet]` sehingga script tidak menyentuh halaman lain. Jika elemen tidak ada, script berhenti dengan aman (tidak melempar error).

### 8.1 Langkah

1. Buat file baru `public/js/product-detail.js`.
2. Salin kode berikut persis. Gaya mengikuti `retro.js`: IIFE, `"use strict"`, `var`, tanpa fitur ES6+.
3. Jangan menambah `console.log`, `alert`, atau library eksternal.

### 8.2 Kode lengkap

```javascript
(function () {
  "use strict";

  var sheet = document.querySelector("[data-product-sheet]");
  if (!sheet) {
    return;
  }

  var reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  // Galeri: klik thumbnail mengganti foto utama tanpa memuat ulang halaman.
  var mainImage = sheet.querySelector("[data-gallery-main]");
  var thumbs = sheet.querySelector("[data-gallery-thumbs]");

  if (mainImage && thumbs) {
    var thumbButtons = thumbs.querySelectorAll("[data-gallery-thumb]");

    var activateThumb = function (button) {
      var src = button.getAttribute("data-gallery-src");
      if (!src) {
        return;
      }

      for (var i = 0; i < thumbButtons.length; i++) {
        var isActive = thumbButtons[i] === button;
        thumbButtons[i].classList.toggle("is-active", isActive);
        thumbButtons[i].setAttribute("aria-pressed", isActive ? "true" : "false");
      }

      mainImage.hidden = false;
      mainImage.src = src;
      mainImage.alt = button.getAttribute("data-gallery-alt") || mainImage.alt;

      if (!reduceMotion) {
        mainImage.classList.remove("is-printing");
        // Membaca offsetWidth memaksa browser memutar ulang animasi.
        void mainImage.offsetWidth;
        mainImage.classList.add("is-printing");
      }
    };

    for (var j = 0; j < thumbButtons.length; j++) {
      thumbButtons[j].addEventListener("click", function () {
        activateThumb(this);
      });
    }
  }

  // Stepper jumlah: tetap berfungsi tanpa JavaScript lewat input angka biasa.
  var qtyRoot = sheet.querySelector("[data-qty]");
  if (qtyRoot) {
    var input = qtyRoot.querySelector("[data-qty-input]");
    var steps = qtyRoot.querySelectorAll("[data-qty-step]");

    if (input && steps.length) {
      var getMin = function () {
        return parseInt(input.getAttribute("min"), 10) || 1;
      };

      var getMax = function () {
        var max = parseInt(input.getAttribute("max"), 10);
        return isNaN(max) ? getMin() : max;
      };

      var normalize = function (raw) {
        var value = parseInt(raw, 10);
        if (isNaN(value)) {
          value = getMin();
        }
        if (value < getMin()) {
          value = getMin();
        }
        if (value > getMax()) {
          value = getMax();
        }
        return value;
      };

      var syncSteps = function (raw) {
        var value = normalize(raw);

        for (var k = 0; k < steps.length; k++) {
          var delta = parseInt(steps[k].getAttribute("data-qty-step"), 10);
          steps[k].disabled =
            (delta < 0 && value <= getMin()) || (delta > 0 && value >= getMax());
        }
      };

      for (var s = 0; s < steps.length; s++) {
        steps[s].addEventListener("click", function () {
          var delta = parseInt(this.getAttribute("data-qty-step"), 10);
          var current = normalize(input.value);
          input.value = normalize(String(current + delta));
          syncSteps(input.value);

          if (!reduceMotion) {
            qtyRoot.classList.remove("is-bumped");
            void qtyRoot.offsetWidth;
            qtyRoot.classList.add("is-bumped");
          }
        });
      }

      input.addEventListener("input", function () {
        syncSteps(input.value);
      });

      input.addEventListener("change", function () {
        input.value = normalize(input.value);
        syncSteps(input.value);
      });

      syncSteps(input.value);
    }
  }
})();
```

### 8.3 Perilaku yang harus dipahami

- `data-product-sheet` adalah gerbang utama. Tanpa atribut itu di `<article>`, seluruh script berhenti dan galeri/stepper diam. Task 4 wajib memasangnya.
- Galeri hanya aktif jika `data-gallery-main` dan `data-gallery-thumbs` sama-sama ada, yaitu ketika produk punya lebih dari satu gambar.
- Saat thumbnail valid diklik, `mainImage.hidden = false` sehingga gambar utama muncul kembali meskipun sebelumnya gagal dimuat.
- Jika gambar utama gagal dimuat, `onerror="this.hidden = true"` di markup menyembunyikan gambar; kaos SVG di belakangnya terlihat. Script tidak menangani error gambar.
- Stepper membaca `min`/`max` dari input. Saat nilai mentah di luar batas diketik lalu `change`, input dinormalisasi ke batas terdekat. Tombol minus/plus dinonaktifkan sesuai posisi batas.
- Tanpa JavaScript, input `type="number"` tetap dapat diisi manual; validasi server tetap berlaku.

### 8.4 Checkpoint

```powershell
node --check public\js\product-detail.js
```

Hasil yang diharapkan: tidak ada output error (exit code 0). Jika Node tidak tersedia, lewati dan pastikan nanti tidak ada error di console browser saat Task 6.

---

## 9. Task 3 - Slot Script Layout (`resources/views/layouts/shop.blade.php`)

**Tujuan:** memberi tempat bagi halaman detail (dan halaman lain di masa depan) untuk memuat script tambahan setelah `retro.js`, tanpa mengubah header/footer atau script global.

### 9.1 Langkah

1. Buka `resources/views/layouts/shop.blade.php`.
2. Cari dua baris terakhir sebelum `</body>`:
   ```blade
           <script src="{{ asset('js/retro.js') }}" defer></script>
       </body>
   ```
3. Tambahkan `@stack('scripts')` tepat setelah baris `retro.js`, dengan indentasi 8 spasi mengikuti baris di sekitarnya.
4. Jangan memindahkan, menghapus, atau mengubah baris lain.

### 9.2 Kode lengkap bagian akhir layout (hasil akhir)

```blade
        <script src="{{ asset('js/retro.js') }}" defer></script>
        @stack('scripts')
    </body>
</html>
```

Konteks lengkap di sekitarnya (jangan disalin ulang seluruh layout; hanya bagian ini yang berubah):

```blade
        <footer class="shop-foot">
            {{-- ... isi footer tetap seperti semula ... --}}
        </footer>

        <script src="{{ asset('js/retro.js') }}" defer></script>
        @stack('scripts')
    </body>
</html>
```

### 9.3 Checkpoint

```powershell
Select-String -Path resources\views\layouts\shop.blade.php -Pattern "@stack\('scripts'\)|js/retro\.js"
```

Harus muncul dua baris: script `retro.js` lalu `@stack('scripts')`, dan `git diff` layout hanya menambah satu baris.

---

## 10. Task 4 - Halaman Detail (`resources/views/products/show.blade.php`)

**Tujuan:** mengganti total markup lama dengan lembar barang + nota pesanan yang memakai data controller apa adanya, mempertahankan seluruh teks yang diuji tes lama, dan menyediakan hook untuk CSS/JS.

### 10.1 Langkah

1. Buka `resources/views/products/show.blade.php`.
2. **Timpa seluruh isi file** dengan kode di bawah. Jangan menyisakan markup Tailwind lama.
3. Jangan mengubah controller, partial, atau menambah query model. Semua data (`$product`, `$sizes`, `$selectedSize`, `$colors`, `$selectedColor`, `$selectedVariant`, `$stockBySize`) sudah dikirim controller.
4. Perhatikan hal wajib berikut:
   - `<article>` wajib memiliki atribut `data-product-sheet` (hook JS).
   - Harga wajib memakai `@include('products._price', ['price' => $product->price, 'class' => 'product-slip__amount'])` di dalam `<div class="product-slip__price">`.
   - Fallback kaos memakai `@include('products._tee', ['tone' => $tone, 'class' => 'product-plate__tee'])`.
   - Gambar utama wajib memiliki `data-gallery-main` dan `onerror="this.hidden = true"`.
   - Thumbnail hanya dirender jika `$hasGallery` (`$product->images->count() > 1`); setiap tombol wajib `type="button"`, `data-gallery-thumb`, `data-gallery-src`, `data-gallery-alt`, `aria-label`, `aria-pressed`.
   - `onerror` thumbnail wajib persis seperti kode (menyimpan `strip` dulu, menghapus tombol, lalu menyembunyikan strip jika tidak ada `button` tersisa).
   - Chip ukuran stok 0 adalah `<span>` (bukan `<a>`), dengan kelas `option-chip--out`, `aria-disabled="true"`, dan teks tersembunyi `, stok habis`. Ukuran stok > 0 adalah link ke `route('products.show', ['slug' => $product->slug, 'size' => $size])`.
   - Chip warna adalah link ke `route('products.show', ['slug' => $product->slug, 'size' => $selectedSize, 'color' => $color])`.
   - Chip terpilih (ukuran dan warna) memiliki `aria-current="true"`.
   - Teks literal yang diuji: `Stok: {{ ... }}`, `Stok habis untuk kombinasi ini.`, `Tambah ke Keranjang`, `Belum ada varian yang tersedia.` Jangan mengubah kapitalisasi atau tanda baca.
   - Form wajib `method="POST"`, `action="{{ route('cart.store') }}"`, berisi `@csrf` dan `<input type="hidden" name="product_variant_id" value="{{ $selectedVariant->id }}">`.
   - Input jumlah wajib `name="quantity"`, `min="1"`, `max="{{ $selectedVariant->stock }}"`, `value="1"`, `id="quantity"`, `data-qty-input`.
   - Tombol minus/plus wajib `type="button"` agar tidak mengirim form, dengan `data-qty-step="-1"` / `"1"` dan `aria-label`.
   - Jangan membungkus form dengan `@auth`; guest harus tetap melihat tombol. Cukup catatan `@guest`.
   - Script dimuat lewat `@push('scripts')` di akhir file.

### 10.2 Kode lengkap (timpa total)

```blade
@extends('layouts.shop')

@section('title', $product->name . ' — Toko Baju Online')

@section('content')
    @php
        $category = $product->category;
        $categoryName = optional($category)->name ?: 'Katalog';
        $categoryUrl = $category
            ? route('products.index', ['category' => $category->slug])
            : route('products.index');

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

        $tone = $toneMap[optional($category)->slug] ?? 'silver';
        $toneHex = $toneHexMap[$tone];
        $images = $product->images;
        $firstImage = $images->first();
        $hasGallery = $images->count() > 1;
    @endphp

    <nav class="product-crumbs" aria-label="Jejak halaman">
        <ol class="product-crumbs__list">
            <li>
                <a href="{{ route('home') }}">Beranda</a>
            </li>
            <li>
                <a href="{{ route('products.index') }}">Katalog</a>
            </li>
            <li>
                <a href="{{ $categoryUrl }}">{{ $categoryName }}</a>
            </li>
        </ol>
    </nav>

    <article class="product-sheet" aria-labelledby="product-title" style="--tone: {{ $toneHex }}" data-product-sheet>
        <div class="product-plate">
            <div class="product-plate__head">
                <span class="product-plate__cat">{{ $categoryName }}</span>
                <span class="product-plate__retailer">Toko Baju</span>
            </div>

            <div class="product-plate__stage">
                @include('products._tee', ['tone' => $tone, 'class' => 'product-plate__tee'])

                @if ($firstImage)
                    <img class="product-plate__img"
                         src="{{ Storage::url($firstImage->image_path) }}"
                         alt="{{ $product->name }}"
                         width="800"
                         height="800"
                         fetchpriority="high"
                         data-gallery-main
                         onerror="this.hidden = true">
                @endif
            </div>

            @if ($hasGallery)
                <div class="product-plate__thumbs" data-gallery-thumbs>
                    @foreach ($images as $image)
                        <button type="button"
                                class="product-thumb {{ $loop->first ? 'is-active' : '' }}"
                                data-gallery-thumb
                                data-gallery-src="{{ Storage::url($image->image_path) }}"
                                data-gallery-alt="{{ $product->name }}"
                                aria-label="Tampilkan foto {{ $loop->iteration }} dari {{ $images->count() }}"
                                aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
                            <img src="{{ Storage::url($image->image_path) }}"
                                 alt=""
                                 width="96"
                                 height="96"
                                 loading="lazy"
                                 onerror="var strip=this.closest('[data-gallery-thumbs]'); this.parentNode.remove(); if (strip && !strip.querySelector('button')) strip.hidden = true;">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="product-slip">
            <div class="product-slip__head">
                <span class="product-slip__kicker">Nota pesanan</span>
                <span class="product-slip__brand">Toko Baju</span>
            </div>

            <div class="product-slip__body">
                <h1 class="product-slip__title" id="product-title">{{ $product->name }}</h1>

                <div class="product-slip__price">
                    @include('products._price', ['price' => $product->price, 'class' => 'product-slip__amount'])
                </div>

                <div class="product-slip__details">
                    <p class="product-slip__desc">{{ $product->description ?: 'Belum ada deskripsi untuk produk ini.' }}</p>

                    <div class="product-slip__rule" aria-hidden="true"></div>

                    @if ($sizes->isEmpty())
                        <div class="product-slip__empty">
                            <strong>Belum ada varian yang tersedia.</strong>
                            <span>Produk ini belum bisa ditambahkan ke keranjang sampai varian tersedia.</span>
                        </div>
                    @else
                        <div class="product-options">
                            <div class="option-group">
                                <h2 class="option-group__label" id="size-label">Ukuran</h2>
                                <div class="option-group__row" role="group" aria-labelledby="size-label">
                                    @foreach ($sizes as $size)
                                        @if ($stockBySize[$size] > 0)
                                            <a class="option-chip {{ $selectedSize === $size ? 'is-selected' : '' }}"
                                               href="{{ route('products.show', ['slug' => $product->slug, 'size' => $size]) }}"
                                               @if ($selectedSize === $size) aria-current="true" @endif>
                                                {{ $size }}
                                            </a>
                                        @else
                                            <span class="option-chip option-chip--out" aria-disabled="true">
                                                {{ $size }}<span class="visually-hidden">, stok habis</span>
                                            </span>
                                        @endif
                                    @endforeach
                                </div>
                            </div>

                            <div class="option-group">
                                <h2 class="option-group__label" id="color-label">Warna</h2>
                                <div class="option-group__row" role="group" aria-labelledby="color-label">
                                    @foreach ($colors as $color)
                                        <a class="option-chip {{ $selectedColor === $color ? 'is-selected' : '' }}"
                                           href="{{ route('products.show', ['slug' => $product->slug, 'size' => $selectedSize, 'color' => $color]) }}"
                                           @if ($selectedColor === $color) aria-current="true" @endif>
                                            {{ $color }}
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="product-slip__meta">
                        @if ($selectedVariant)
                            <p class="product-slip__stock {{ $selectedVariant->stock === 0 ? 'is-empty' : '' }}">Stok: {{ $selectedVariant->stock }}</p>
                        @endif
                        <p class="product-slip__weight">Berat {{ $product->weight_gram }} g</p>
                    </div>

                    @if ($selectedVariant && $selectedVariant->stock === 0)
                        <p class="product-slip__soldout">Stok habis untuk kombinasi ini.</p>
                    @elseif ($selectedVariant && $selectedVariant->stock > 0)
                        <form method="POST" action="{{ route('cart.store') }}" class="product-order">
                            @csrf
                            <input type="hidden" name="product_variant_id" value="{{ $selectedVariant->id }}">

                            <div class="product-order__qty-row">
                                <label class="product-order__label" for="quantity">Jumlah</label>
                                <div class="qty" data-qty>
                                    <button type="button" class="qty__step" data-qty-step="-1" aria-label="Kurangi jumlah">&minus;</button>
                                    <input class="qty__input"
                                           id="quantity"
                                           type="number"
                                           name="quantity"
                                           value="1"
                                           min="1"
                                           max="{{ $selectedVariant->stock }}"
                                           inputmode="numeric"
                                           data-qty-input>
                                    <button type="button" class="qty__step" data-qty-step="1" aria-label="Tambah jumlah">+</button>
                                </div>
                            </div>

                            <button type="submit" class="retro-btn retro-btn--solid product-order__submit">Tambah ke Keranjang</button>

                            @guest
                                <p class="product-order__note">Keranjang membutuhkan akun. Anda akan diarahkan ke halaman masuk, lalu kembali ke lembar ini.</p>
                            @endguest
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </article>
@endsection

@push('scripts')
    <script src="{{ asset('js/product-detail.js') }}" defer></script>
@endpush
```

### 10.3 Mengapa markup ini begitu (jangan diubah saat menyalin)

- **Satu `<h1>`** (`id="product-title"`) dirujuk `aria-labelledby` pada `<article>`.
- **Harga** tetap dibacakan penuh karena partial `_price` memberi `aria-label="Rp ..."`; pecahan visualnya `aria-hidden`. Jangan menambah `aria-label` lain di pembungkus tiket.
- **Tone kategori** dikirim ke CSS lewat `style="--tone: ..."`, dipakai titik kecil pada stiker kategori. Warna kaos SVG memakai parameter `tone` (nama tone, bukan hex).
- **Deskripsi** di-escape Blade dan mempertahankan baris baru lewat `white-space: pre-line` di CSS. Jangan memakai `{!! !!}`.
- **Gambar** memakai `Storage::url` agar URL mengikuti disk publik. Thumbnail memakai `alt=""` karena tombol sudah punya `aria-label` deskriptif; gambar utama memakai nama produk sebagai `alt`.
- **Chip ukuran** hanya membawa query `size`; controller otomatis memilih warna default yang tersedia pada ukuran baru. Chip warna membawa `size` terpilih + `color` baru.
- **Kosong vs habis**: `$sizes->isEmpty()` berarti tidak ada varian aktif; `$selectedVariant && stock === 0` berarti kombinasi terpilih habis. Keduanya tidak boleh digabung.
- **`@guest`** hanya menambah catatan; form tetap dirender untuk guest agar tes `CartTest` tetap lulus.
- **Komentar Blade `{{-- --}}`** tidak diperlukan; jangan menambah komentar HTML yang ikut terkirim ke browser.

### 10.4 Checkpoint

```powershell
Select-String -Path resources\views\products\show.blade.php -Pattern 'data-product-sheet','Stok habis untuk kombinasi ini\.','Tambah ke Keranjang','Belum ada varian yang tersedia\.','product-detail\.js'
```

Harus ditemukan semua pola tersebut. Setelah Task 5 selesai, tes akan memverifikasi hasil render. Jika render error 500, baca pesan di `storage/logs/laravel.log`; penyebab tersering adalah variabel yang salah ketik atau sintaks Blade.

---

## 11. Task 5 - Tes Baru (`tests/Feature/ProductDetailFrontendTest.php`)

**Tujuan:** mengunci struktur dan perilaku baru tanpa mengubah tes lama. Tes ini memakai `RefreshDatabase`, factory yang sudah ada, dan route nyata.

### 11.1 Langkah

1. Buat file baru `tests/Feature/ProductDetailFrontendTest.php`.
2. Salin kode di bawah persis.
3. Jangan mengubah `CatalogTest.php`, `CatalogFrontendTest.php`, `CartTest.php`, atau `FrontendAssetsTest.php`.
4. Jika tes lama gagal setelah perubahan view, perbaiki view; jangan melonggarkan tes lama.

### 11.2 Kode lengkap

```php
<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductDetailFrontendTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_detail_renders_retro_sheet_with_price_variants_and_order_form()
    {
        $product = $this->productWithTwoImages();

        ProductVariant::factory()->create([
            'product_id' => $product->id,
            'sku' => 'KP-M-HTM',
            'size' => 'M',
            'color' => 'Hitam',
            'stock' => 5,
        ]);

        ProductVariant::factory()->create([
            'product_id' => $product->id,
            'sku' => 'KP-M-PTH',
            'size' => 'M',
            'color' => 'Putih',
            'stock' => 2,
        ]);

        $this->get(route('products.show', 'kaos-premium'))
            ->assertOk()
            ->assertSee('product-crumbs', false)
            ->assertSee('product-sheet', false)
            ->assertSee('data-product-sheet', false)
            ->assertSee('product-plate', false)
            ->assertSee('product-slip', false)
            ->assertSee('Nota pesanan')
            ->assertSee('Kaos Premium')
            ->assertSee('Rp 149.000')
            ->assertSee('Bahan katun combed 30s.')
            ->assertSee('Berat 250 g')
            ->assertSee('Stok: 5')
            ->assertSee('Tambah ke Keranjang')
            ->assertSee('name="product_variant_id"', false)
            ->assertSee('css/storefront.css')
            ->assertSee('js/product-detail.js');
    }

    public function test_detail_selected_options_keep_query_links_and_out_of_stock_size_is_not_a_link()
    {
        $product = $this->productWithTwoImages();

        ProductVariant::factory()->create([
            'product_id' => $product->id,
            'sku' => 'KP-M-HTM',
            'size' => 'M',
            'color' => 'Hitam',
            'stock' => 5,
        ]);

        ProductVariant::factory()->create([
            'product_id' => $product->id,
            'sku' => 'KP-M-PTH',
            'size' => 'M',
            'color' => 'Putih',
            'stock' => 2,
        ]);

        ProductVariant::factory()->create([
            'product_id' => $product->id,
            'sku' => 'KP-L-HTM',
            'size' => 'L',
            'color' => 'Hitam',
            'stock' => 0,
        ]);

        $response = $this->get(route('products.show', [
            'slug' => 'kaos-premium',
            'size' => 'M',
            'color' => 'Putih',
        ]));

        $response->assertOk()
            ->assertSee('Stok: 2')
            ->assertSee('href="'.e(route('products.show', ['slug' => 'kaos-premium', 'size' => 'M', 'color' => 'Hitam'])).'"', false)
            ->assertSee('option-chip--out', false);

        $html = $response->getContent();

        $this->assertSame(2, substr_count($html, 'aria-current="true"'));
        $this->assertStringNotContainsString(
            'href="'.e(route('products.show', ['slug' => 'kaos-premium', 'size' => 'L'])).'"',
            $html
        );
    }

    public function test_detail_gallery_uses_thumbnails_when_multiple_images_exist_and_tee_fallback_when_empty()
    {
        $product = $this->productWithTwoImages();

        $response = $this->get(route('products.show', 'kaos-premium'));

        $response->assertOk()
            ->assertSee('data-gallery-main', false)
            ->assertSee('data-gallery-thumb', false)
            ->assertSee('detail-1.jpg')
            ->assertSee('detail-2.jpg')
            ->assertSee('product-plate__tee', false)
            ->assertSee('onerror="this.hidden = true"', false);

        $this->assertSame(2, substr_count($response->getContent(), 'class="product-thumb '));

        $emptyProduct = Product::factory()->create([
            'name' => 'Kaos Tanpa Foto',
            'slug' => 'kaos-tanpa-foto',
        ]);

        $this->get(route('products.show', $emptyProduct->slug))
            ->assertOk()
            ->assertSee('product-plate__tee', false)
            ->assertDontSee('data-gallery-main', false)
            ->assertDontSee('data-gallery-thumb', false);
    }

    public function test_sold_out_variant_and_product_without_variants_explain_next_step()
    {
        $product = $this->productWithTwoImages();

        ProductVariant::factory()->create([
            'product_id' => $product->id,
            'sku' => 'KP-M-HTM',
            'size' => 'M',
            'color' => 'Hitam',
            'stock' => 0,
        ]);

        $this->get(route('products.show', 'kaos-premium'))
            ->assertOk()
            ->assertSee('Stok: 0')
            ->assertSee('Stok habis untuk kombinasi ini.')
            ->assertDontSee('Tambah ke Keranjang');

        $withoutVariants = Product::factory()->create([
            'name' => 'Kaos Kosong',
            'slug' => 'kaos-kosong',
        ]);

        $this->get(route('products.show', $withoutVariants->slug))
            ->assertOk()
            ->assertSee('Belum ada varian yang tersedia.')
            ->assertDontSee('name="product_variant_id"', false);
    }

    private function productWithTwoImages(): Product
    {
        $category = Category::factory()->create(['name' => 'Kaos', 'slug' => 'kaos']);

        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Kaos Premium',
            'slug' => 'kaos-premium',
            'description' => 'Bahan katun combed 30s.',
            'price' => 149000,
            'weight_gram' => 250,
        ]);

        ProductImage::factory()->create([
            'product_id' => $product->id,
            'image_path' => 'products/detail-1.jpg',
            'is_primary' => true,
            'sort_order' => 0,
        ]);

        ProductImage::factory()->create([
            'product_id' => $product->id,
            'image_path' => 'products/detail-2.jpg',
            'is_primary' => false,
            'sort_order' => 1,
        ]);

        return $product;
    }
}
```

### 11.3 Cakupan tes

| Tes | Yang dikunci |
|---|---|
| `test_product_detail_renders_retro_sheet_with_price_variants_and_order_form` | Kelas struktur lembar (`product-crumbs`, `product-sheet`, `data-product-sheet`, `product-plate`, `product-slip`), teks `Nota pesanan`, nama, harga penuh `Rp 149.000`, deskripsi, berat, stok, tombol, field `product_variant_id`, aset CSS/JS termuat |
| `test_detail_selected_options_keep_query_links_and_out_of_stock_size_is_not_a_link` | Query terpilih menghasilkan stok yang benar, link chip warna lain membawa `size` + `color`, tepat 2 `aria-current="true"`, chip `option-chip--out` ada, ukuran stok 0 tidak punya `href` |
| `test_detail_gallery_uses_thumbnails_when_multiple_images_exist_and_tee_fallback_when_empty` | Dua gambar -> `data-gallery-main`, `data-gallery-thumb` (2 tombol `product-thumb`), file `detail-1.jpg`/`detail-2.jpg`, fallback tee, atribut `onerror`; produk tanpa gambar -> tee tetap ada, tanpa hook galeri |
| `test_sold_out_variant_and_product_without_variants_explain_next_step` | Stok 0 -> `Stok: 0` + pesan habis + tanpa tombol; tanpa varian -> `Belum ada varian yang tersedia.` + tanpa field varian |

Catatan: tes sengaja memeriksa `data-product-sheet`; atribut ini pernah tertinggal saat validasi awal dan membuat seluruh interaksi JS mati tanpa error. Jangan menghapus assertion ini.

### 11.4 Checkpoint

```powershell
php artisan test --filter=ProductDetailFrontendTest
```

Harus **4 passed**. Lalu jalankan seluruh suite:

```powershell
php artisan test
```

Harus **134 passed** (130 tes lama + 4 tes baru). Jika ada tes lama gagal, baca pesan assertion dan perbaiki view; jangan mengubah tes lama.

---

## 12. Task 6 - QA Manual, Verifikasi, dan Regresi

**Tujuan:** memastikan halaman tidak hanya lolos tes HTML, tetapi juga rapi, dapat dioperasikan, dan tidak merusak halaman lain.

### 12.1 Menyiapkan pratinjau lokal

1. Pastikan database lokal berisi data contoh dan `storage:link` sudah ada.
   ```powershell
   php artisan storage:link
   ```
   Jika link sudah ada, perintah aman diabaikan. Jika data lokal kosong, isi dengan seeder (hanya untuk database pengembangan lokal):
   ```powershell
   php artisan db:seed
   ```
   **Jangan** menjalankan `migrate:fresh` pada database yang berisi data penting.
2. Jalankan server:
   ```powershell
   php artisan serve
   ```
3. Buka `http://127.0.0.1:8000/products/tas-tote-kanvas` (atau produk lain di katalog).
4. Buka DevTools browser; pastikan tab Console tidak menampilkan error dan tab Network memuat `css/storefront.css`, `js/product-detail.js` (status 200), tanpa 404 aset tak dikenal.

### 12.2 Matriks responsif

Uji dengan **mode responsif DevTools** (bukan sekadar memperkecil jendela). Di setiap lebar, jalankan di Console:

```javascript
document.documentElement.scrollWidth === document.documentElement.clientWidth
```

Hasil wajib `true` (tidak ada horizontal scroll).

| Lebar | Layout yang diharapkan | Yang dicek |
|---|---|---|
| 320 px | Satu kolom, padding 16 px | Judul boleh 2 baris; tiket harga muat; chip wrap; baris jumlah tidak terpotong; CTA penuh; catatan guest terbaca |
| 360 px | Satu kolom | Thumbnail tidak melebar; stok dan berat sejajar atau wrap rapi |
| 390 px | Satu kolom | Tampilan acuan mobile; tombol Menu header terlihat; tidak ada elemen terpotong |
| 768 px | Satu kolom lebih lega | Pelat dan nota tetap border 2 px; tidak ada ruang kosong aneh |
| 979 px | Masih satu kolom | Belum boleh dua kolom (breakpoint 980 px) |
| 980 px | Dua kolom (1.06fr / 0.94fr) | Judul panjang seperti `Kemeja Linen Pantai` boleh 2 baris; pelat dan nota sama tinggi; tidak ada tabrakan |
| 1024 px | Dua kolom | Stiker kategori dan retailer tidak bertabrakan; stepper dan CTA muat |
| 1440 px | Dua kolom, container maksimal 1180 px di tengah | Halaman tetap terpusat, footer selebar viewport |

Uji juga minimal satu produk dengan nama panjang (misalnya `Kemeja Linen Pantai` atau `Kaos Oversize Navy`) dan satu produk aksesoris (`Tas Tote Kanvas`).

### 12.3 Pemeriksaan motion & interaksi

Lakukan dengan gerakan normal (tanpa reduced motion):

1. Muat ulang halaman detail: amati urutan masuk halus breadcrumb -> pelat -> panggung -> bar nota -> judul -> tiket harga -> detail. Tidak ada animasi berulang/loop.
2. Klik thumbnail kedua: foto utama berganti, animasi cetak singkat muncul, thumbnail kedua berlatar oranye dan `aria-pressed="true"`, thumbnail pertama kembali normal.
3. Klik thumbnail yang sama dua kali berturut-turut: animasi tetap dapat terputar ulang, tidak ada error console.
4. Produk dengan dua gambar valid: strip thumbnail tampil; produk tanpa gambar/ gambar 404: kaos SVG terlihat, tidak ada ikon gambar rusak, dan strip thumbnail tersembunyi bila semua thumbnail rusak.
5. Stepper: nilai awal 1, tombol minus `disabled`. Klik plus sampai nilai 3 lalu minus kembali ke 1. Ketik `999` lalu blur/Enter: nilai kembali ke `max` (stok varian). Ketik `0` atau kosong lalu blur: nilai kembali ke `1`. Tombol plus `disabled` saat nilai mencapai stok.
6. Klik CTA sebagai guest: diarahkan ke halaman masuk (perilaku auth yang sudah ada). Jika login sebagai customer dan menekan CTA, item masuk keranjang; cek halaman keranjang menampilkan varian dan jumlah yang benar. Ini hanya verifikasi regresi; tidak mengubah alur keranjang.
7. Pilih chip ukuran/warna lain: halaman dimuat ulang dengan query yang benar; stok, berat, dan form mengikuti varian terpilih; ukuran dengan total stok 0 tidak bisa diklik.

Lalu uji reduced motion:

1. Di DevTools, aktifkan `Emulate CSS media feature prefers-reduced-motion: reduce` (atau setelan OS setara), lalu muat ulang.
2. Tidak ada animasi masuk, tidak ada efek cetak saat ganti thumbnail, tidak ada bump saat stepper diklik; transform hover/aktif tidak menggeser elemen (perubahan warna tetap boleh).
3. Matikan kembali emulasi setelah selesai.

Uji tanpa JavaScript (opsional, DevTools > Disable JavaScript):

- Seluruh konten tetap tampil; mata rantai navigasi dan chip varian tetap berfungsi; input jumlah masih bisa diketik; tombol CTA tetap mengirim form. Galeri tidak berganti dan tombol stepper tidak berfungsi (memang keterbatasan yang diterima; jangan mengklaim sebaliknya).

### 12.4 Pemeriksaan aksesibilitas

- Tab dari awal halaman: skip link -> brand -> navigasi -> breadcrumb -> chip ukuran/warna yang aktif -> thumbnail -> tombol minus -> input jumlah -> tombol plus -> CTA -> footer. Fokus selalu terlihat.
- Chip ukuran stok 0 tidak pernah menerima fokus dan tidak bisa diaktifkan; teksnya dibacakan dengan tambahan `stok habis`.
- Pembaca layar/inspektur aksesibilitas: harga dibacakan `Rp 79.000` (bukan `Rp 79 .000`), gambar utama punya `alt` nama produk, gambar dekoratif/kaos SVG `aria-hidden`, tombol minus/plus punya nama, thumbnail punya nama `Tampilkan foto X dari Y`.
- Deskripsi panjang tidak melebar keluar nota; judul panjang membungkus tanpa memotong kata secara aneh.
- Kontras teks utama terhadap krem/gelap/kuning mengikuti token retro yang sudah ada; jangan mengubah warna karena alasan selera.

### 12.5 Regresi halaman lain

Buka cepat dan pastikan tidak ada perubahan tak terduga:

- Beranda `/` dan katalog `/products` tetap memakai tampilan retro lama.
- Halaman detail lain (misalnya `Kemeja Linen Pantai`) tetap tampil.
- Tes lama `CatalogTest`, `CatalogFrontendTest`, `CartTest`, `FrontendAssetsTest` semuanya lulus.

### 12.6 Perintah verifikasi akhir

```powershell
node --check public\js\product-detail.js
php artisan test
git status --short
git diff --stat
```

Hasil wajib:
- `node --check` tanpa error.
- `php artisan test` -> **134 passed**.
- `git status --short` hanya memuat lima file:
  ```
   M public/css/storefront.css
   M resources/views/layouts/shop.blade.php
   M resources/views/products/show.blade.php
  ?? plans/RENCANA-FRONTEND-DETAIL-PRODUK.md   (dokumen ini, jika belum di-commit)
  ?? public/js/product-detail.js
  ?? tests/Feature/ProductDetailFrontendTest.php
  ```
  (Dokumen rencana boleh belum ada di repo saat agen mengeksekusi; yang penting tiga file berubah dan dua file baru proyek.)
- `git diff --stat` menunjukkan `storefront.css` hanya bertambah baris, layout hanya +1 baris, dan `show.blade.php` diganti total.

---

## 13. Checklist Akhir

- [ ] `git status` awal bersih; baseline 130 passed sebelum mulai.
- [ ] Blok CSS detail ditambahkan di akhir `public/css/storefront.css`; tidak ada baris lama yang dihapus/diubah.
- [ ] `.product-sheet [hidden] { display: none !important; }` ada.
- [ ] `public/js/product-detail.js` dibuat dan lolos `node --check`.
- [ ] `@stack('scripts')` ada di `layouts/shop.blade.php` setelah `retro.js`.
- [ ] `show.blade.php` ditimpa total; tidak ada class Tailwind lama.
- [ ] `<article>` memiliki `data-product-sheet`.
- [ ] Harga memakai partial `products._price`; kaos memakai partial `products._tee`.
- [ ] Judul `<h1>` tunggal dan `aria-labelledby` terpasang.
- [ ] Chip stok 0 berupa `<span>` dengan `option-chip--out` dan teks `stok habis`; chip terpilih memakai `aria-current="true"`.
- [ ] Link chip mempertahankan query `size`/`color` sesuai aturan.
- [ ] Form hanya tampil saat stok > 0; guest tetap melihat form + catatan; `@csrf` dan `name="product_variant_id"` ada.
- [ ] Teks `Stok: N`, `Stok habis untuk kombinasi ini.`, `Belum ada varian yang tersedia.`, `Tambah ke Keranjang` persis.
- [ ] Gambar utama punya `data-gallery-main` dan `onerror="this.hidden = true"`; thumbnail punya atribut `data-gallery-*` dan `aria-pressed`.
- [ ] `ProductDetailFrontendTest.php` dibuat; 4 tes baru lulus; tes lama tidak diubah.
- [ ] `php artisan test` -> 134 passed.
- [ ] QA 320/360/390/768/979/980/1024/1440 px: tidak ada horizontal scroll, dua kolom mulai 980 px.
- [ ] Motion normal dan reduced motion sesuai; tidak ada loop; tidak ada error console.
- [ ] Galeri, stepper, batas stok, fallback gambar rusak, dan state habis/kosong sudah dicek.
- [ ] Tidak ada file di luar daftar yang diubah; tidak ada commit tanpa instruksi.

---

## 14. Troubleshooting

| Gejala | Penyebab tersering | Solusi |
|---|---|---|
| Thumbnail tidak mengganti foto, tombol minus/plus tidak bereaksi | `<article>` tidak punya `data-product-sheet`, atau script tidak termuat | Pastikan atribut ada di `<article>`. Cek `@stack('scripts')` di layout dan `@push('scripts')` di view; buka `/js/product-detail.js` di browser harus 200; cek Console |
| Interaksi mati tanpa error Console | Script berhenti di `if (!sheet) return;` karena hook tidak ada | Sama seperti di atas; jangan menghapus hook saat merapikan markup |
| Harga yang diuji berbeda / `Rp 79.000` tidak terbaca | Markup harga ditulis manual atau class partial hilang | Wajib `@include('products._price', ['price' => $product->price, 'class' => 'product-slip__amount'])` di dalam `.product-slip__price` |
| Tes lama `Stok: 5` / `Tambah ke Keranjang` gagal | Teks diubah, form dibungkus `@auth`, atau label stok dihapus | Kembalikan teks literal; form harus dirender untuk guest; cek cabang `$selectedVariant->stock > 0` |
| `Stok: 0` tidak muncul | Stok dicek dengan `==` pada string, atau `$selectedVariant` tidak dipakai | Gunakan `$selectedVariant->stock === 0` dan `$selectedVariant->stock > 0` seperti kode |
| Tes `aria-current` menghitung lebih/kurang dari 2 | `aria-current` dipasang di elemen selain chip terpilih, atau kedua chip tidak terpasang | Hanya chip ukuran terpilih dan chip warna terpilih yang mendapat `aria-current="true"`; jumlah normal = 2 |
| Tes ukuran stok 0 gagal karena link muncul | Cabang `@if ($stockBySize[$size] > 0)` salah | Ukuran stok 0 harus `<span>`, bukan `<a>`; link ukuran memakai `route('products.show', ['slug' => ..., 'size' => ...])` |
| Error 500 `Attempted to lazy load ...` | Ada query relasi baru di Blade | Jangan menambah query; gunakan `$product->category`, `$product->images`, `$product->variants` yang sudah di-eager load |
| Ikon gambar rusak menutupi kaos SVG | Atribut `onerror="this.hidden = true"` dihapus atau `.product-sheet [hidden]` hilang | Kembalikan keduanya; gambar utama harus absolute di atas SVG tetapi bisa disembunyikan |
| Strip thumbnail kosong tetap terlihat saat semua gambar rusak | Inline `onerror` thumbnail diubah | Salin persis: simpan `strip` lebih dulu, hapus tombol, lalu `strip.hidden = true` bila tidak ada `button` tersisa |
| Screenshot headless Chrome di 390 px terlihat terpotong di kanan | Beberapa Chrome di Windows memaksa lebar jendela minimum sekitar 500 px saat `--window-size=390`; screenshot hanya memotong tampilan | Bukan bug CSS. Uji dengan DevTools responsive mode atau alat emulasi perangkat; pastikan `scrollWidth === clientWidth` di 390 px. Jangan menambah `overflow-x: hidden` sebagai penutup masalah |
| Chip panjang/ nama produk panjang membuat halaman melebar | `overflow-wrap: anywhere` atau `min-width: 0` dihapus | Pertahankan `min-width: 0` pada `.product-plate`/`.product-slip` dan `overflow-wrap: anywhere` pada judul/deskripsi |
| Reduced motion masih menggerakkan elemen | Blok `@media (prefers-reduced-motion: reduce)` dihapus/dipindah sebelum aturan hover | Biarkan di paling akhir blok CSS produk; JS juga harus memeriksa `matchMedia` |
| `node --check` tidak bisa dijalankan | Node tidak terpasang | Jangan menginstal Node/npm untuk proyek. Lanjutkan QA browser; script hanya ES5 |
| Database lokal error saat pratinjau | Database belum siap atau kredensial `.env` berbeda | Perbaiki koneksi lokal sesuai lingkungan; jangan mengubah `.env`, `phpunit.xml`, atau kode aplikasi untuk mengakalinya |
| Halaman detail 419 saat submit | Sesi/CSRF kedaluwarsa | Muat ulang halaman, pastikan `@csrf` ada di form; ini bukan perubahan yang perlu dilakukan pada kode |

---

## 15. Larangan

- Dilarang mengubah controller, model, route, migration, seeder, service, request, partial, `base.css`, `retro.js`, atau CSS di atas blok detail produk.
- Dilarang menjalankan `npm install`, `npm run dev`, atau menyentuh konfigurasi Vite/Laravel Mix/Tailwind.
- Dilarang menambah library, CDN, font, gambar, atau warna solid baru.
- Dilarang menambah seksi baru (rekomendasi, ulasan, panduan ukuran, produk terkait, sticky add-to-cart).
- Dilarang mengubah teks yang diuji tes lama atau menghapus atribut `data-*`/`aria-*`/`onerror`.
- Dilarang menaruh form di balik `@auth` atau menambahkan keranjang guest.
- Dilarang memakai `{!! !!}` untuk deskripsi atau nama produk.
- Dilarang mengubah tes lama agar lulus; perbaiki implementasi.
- Dilarang menghapus `data-product-sheet`, `data-gallery-main`, `data-gallery-thumb`, `data-qty`, atau hook JS lain saat merapikan markup.
- Dilarang menambahkan `console.log`, komentar debug, atau kode eksperimen.
- Dilarang melakukan `git commit`, `git push`, `git reset --hard`, atau `git checkout` pada file di luar perubahanmu.

---

## 16. Commit (hanya setelah diminta)

Setelah semua checkpoint dan QA lolos, **berhenti** dan laporkan hasil ke manusia:

- Tes: 134 passed.
- File berubah/dibuat.
- Ringkasan QA responsif, motion, dan aksesibilitas.

Jangan commit apa pun sebelum manusia menulis instruksi eksplisit seperti "commit". Jika diminta commit, pilih hanya lima file proyek di bagian 17 (tambahkan dokumen rencana hanya jika memang diminta), lalu gunakan pesan yang ringkas, misalnya:

```text
feat: redesain halaman detail produk gaya lembar barang
```

---

## 17. Struktur Akhir yang Diharapkan

```text
public/
  css/
    storefront.css                         (diubah: + blok detail produk di akhir file)
  js/
    product-detail.js                      (baru: IIFE ES5 galeri + stepper)
resources/
  views/
    layouts/
      shop.blade.php                       (diubah: + @stack('scripts'))
    products/
      show.blade.php                       (ditimpa total)
tests/
  Feature/
    ProductDetailFrontendTest.php          (baru: 4 tes)
```

Tidak ada file lain yang berubah. Jika `git status` menunjukkan file lain, periksa kembali; kemungkinan itu sisa eksperimen yang harus dikembalikan tanpa mengganggu pekerjaan orang lain.

---

## 18. Catatan Validasi Dokumen

Kode dalam dokumen ini sudah dijalankan dan diverifikasi pada repo sebelum dokumen disusun:

- Seluruh suite tes: **134 passed** (130 tes lama + 4 tes baru), tanpa perubahan pada tes lama.
- `node --check public/js/product-detail.js`: lolos.
- QA browser dengan emulasi perangkat (Chrome DevTools Protocol) pada lebar **320, 390, 768, 980, 1024, dan 1440 px**: `scrollWidth === clientWidth` di semua lebar; layout satu kolom di bawah 980 px dan dua kolom mulai 980 px.
- Interaksi terverifikasi di browser: klik thumbnail kedua mengganti `src` gambar utama, memindahkan `aria-pressed`, dan menambah class `is-printing`; stepper menaikkan/menurunkan nilai, menonaktifkan tombol di batas, dan meng-clamp input `9999`/`0` ke `22`/`1` sesuai stok uji.
- Fallback terverifikasi dengan produk yang seluruh file gambarnya tidak ada: gambar utama tersembunyi, kaos SVG tampil, dan strip thumbnail tersembunyi.
- Catatan QA headless: screenshot mobile harus memakai emulasi perangkat; memotong jendela Chrome di bawah 500 px dapat memberi kesan terpotong palsu (lihat Troubleshooting).

Dokumen ini adalah panduan eksekusi. Jika kondisi repo berbeda dari bagian 2 (misalnya route, partial, atau baseline tes berubah), berhenti dan laporkan perbedaannya sebelum menyalin kode.
