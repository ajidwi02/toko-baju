# PLANNING: Toko Baju Online (Laravel)

> **Versi 2**: desain database sudah direvisi untuk efisiensi & performa (lihat bagian **3.7** untuk daftar perubahan beserta alasannya).
> Dokumen ini adalah panduan kerja untuk **junior programmer** dan **AI agent**.
> Kerjakan **berurutan**, satu task per satu waktu. Jangan menambah fitur di luar dokumen ini tanpa konfirmasi.

---

## 1. Ringkasan Project

Website toko baju online sederhana dengan 2 role:

| Role | Peran | Kemampuan Utama |
|------|-------|-----------------|
| `admin` | Penjual | Login, CRUD produk (beserta varian, gambar, kategori), melihat & mengelola pesanan |
| `customer` | Pembeli | Registrasi/login, melihat katalog, keranjang belanja, checkout, bayar online (otomatis), melihat riwayat pesanan |

### Fitur Wajib (MVP)
1. Autentikasi + pembagian role (admin / customer)
2. CRUD Kategori & Produk (admin) termasuk varian ukuran/warna + stok + gambar
3. Katalog produk, pencarian, filter kategori (customer)
4. Keranjang belanja
5. Checkout + alamat pengiriman
6. Pembayaran otomatis via payment gateway (**Midtrans Snap**)
7. Update status pesanan otomatis lewat webhook pembayaran
8. Manajemen pesanan oleh admin (proses, kirim, input nomor resi)

### Di Luar Scope (jangan dikerjakan dulu)
- Ongkir otomatis via RajaOngkir (pakai **ongkir flat** dulu)
- Review/rating, wishlist, kupon/diskon, multi-seller, refund otomatis
- Keranjang untuk tamu (guest) tanpa login
- Harga berbeda per varian
- Notifikasi email/WhatsApp

---

## 2. Tech Stack

| Komponen | Pilihan |
|----------|---------|
| Backend | Laravel (versi stabil terbaru), PHP 8.2+ |
| Database | MySQL 8 / MariaDB 10.6+ (engine InnoDB, charset `utf8mb4`) |
| Auth | Laravel Breeze (Blade) |
| Frontend | Blade + Tailwind CSS (+ Alpine.js bawaan Breeze) |
| Payment Gateway | Midtrans Snap (paket `midtrans/midtrans-php`) |
| Storage gambar | Laravel Storage disk `public` (`php artisan storage:link`) |
| Testing | PHPUnit / Pest (Feature test untuk alur utama) |

---

## 3. Desain Database

### 3.1 Daftar Tabel

| No | Tabel | Fungsi |
|----|-------|--------|
| 1 | `users` | Akun admin & customer (dibedakan kolom `role`) |
| 2 | `addresses` | Buku alamat milik customer |
| 3 | `categories` | Kategori produk (Kaos, Kemeja, Celana, dst.) |
| 4 | `products` | Data induk produk (satu harga per produk) |
| 5 | `product_variants` | Varian produk (ukuran + warna) beserta stok |
| 6 | `product_images` | Gambar produk |
| 7 | `cart_items` | Isi keranjang, langsung menempel ke `users` (tanpa tabel `carts`) |
| 8 | `orders` | Header pesanan |
| 9 | `order_items` | Detail item pesanan (snapshot harga & nama) |
| 10 | `payments` | Transaksi pembayaran ke gateway (tabel kecil & cepat) |
| 11 | `payment_notifications` | Log semua notifikasi webhook (append-only, untuk audit) |

> Tabel bawaan Laravel (`password_reset_tokens`, `sessions`, `cache`, `jobs`, `migrations`) dibuat otomatis oleh Laravel/Breeze, **tidak perlu didesain ulang**.

### 3.2 Relasi Antar Tabel

| Relasi | Tipe | Keterangan |
|--------|------|------------|
| `users` → `addresses` | 1 : N | Satu user punya banyak alamat |
| `users` → `cart_items` | 1 : N | Keranjang user = kumpulan baris `cart_items` miliknya |
| `users` → `orders` | 1 : N | Satu user punya banyak pesanan |
| `categories` → `products` | 1 : N | Satu kategori punya banyak produk |
| `products` → `product_variants` | 1 : N | Satu produk punya banyak varian |
| `products` → `product_images` | 1 : N | Satu produk punya banyak gambar |
| `product_variants` → `cart_items` | 1 : N | Varian bisa ada di banyak keranjang |
| `orders` → `order_items` | 1 : N | Satu pesanan punya banyak item |
| `product_variants` → `order_items` | 1 : N | Varian bisa dipesan berkali-kali |
| `products` → `order_items` | 1 : N | Referensi produk induk (denormalisasi sengaja, untuk laporan) |
| `orders` → `payments` | 1 : N | Satu pesanan bisa punya beberapa percobaan bayar |
| `payments` → `payment_notifications` | 1 : N | Satu pembayaran menerima beberapa notifikasi webhook |

### 3.3 ERD (Mermaid)

```mermaid
erDiagram
    users ||--o{ addresses : has
    users ||--o{ cart_items : "has in cart"
    users ||--o{ orders : places
    categories ||--o{ products : groups
    products ||--o{ product_variants : has
    products ||--o{ product_images : has
    product_variants ||--o{ cart_items : "added as"
    orders ||--o{ order_items : contains
    product_variants ||--o{ order_items : "ordered as"
    products ||--o{ order_items : "refers to"
    orders ||--o{ payments : "paid by"
    payments ||--o{ payment_notifications : receives

    users {
        bigint id PK
        string email UK
        string role "admin|customer"
    }
    products {
        bigint id PK
        bigint category_id FK
        string slug UK
        bigint price "Rupiah utuh"
    }
    product_variants {
        bigint id PK
        bigint product_id FK
        string sku UK
        int stock
    }
    cart_items {
        bigint id PK
        bigint user_id FK
        bigint product_variant_id FK
        smallint quantity
    }
    orders {
        bigint id PK
        string order_number UK
        bigint user_id FK
        string status
        bigint total_amount
    }
    payments {
        bigint id PK
        bigint order_id FK
        string gateway_order_id UK
        string status
    }
    payment_notifications {
        bigint id PK
        bigint payment_id FK
        json payload
    }
```

### 3.4 Skema SQL Lengkap (MySQL 8)

> **Catatan penting:** SQL di bawah adalah **acuan desain**. Implementasi di Laravel **wajib lewat migration**, bukan menjalankan SQL ini langsung. Urutan pembuatan tabel sudah benar (tabel induk dulu, baru tabel anak).
>
> **Aturan tipe data:** semua nilai uang = `BIGINT UNSIGNED` dalam **Rupiah utuh** (tanpa desimal). Semua status/role = `VARCHAR(20)` yang di-cast ke **PHP Enum** di Laravel.

```sql
-- =====================================================
-- DATABASE: toko_baju
-- =====================================================
CREATE DATABASE IF NOT EXISTS toko_baju
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE toko_baju;

-- -----------------------------------------------------
-- 1. users
-- -----------------------------------------------------
CREATE TABLE users (
  id                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name               VARCHAR(255) NOT NULL,
  email              VARCHAR(255) NOT NULL,
  email_verified_at  TIMESTAMP NULL DEFAULT NULL,
  password           VARCHAR(255) NOT NULL,
  role               VARCHAR(20) NOT NULL DEFAULT 'customer',   -- admin | customer
  phone              VARCHAR(20) NULL,
  remember_token     VARCHAR(100) NULL,
  created_at         TIMESTAMP NULL DEFAULT NULL,
  updated_at         TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY users_email_unique (email)
  -- Tidak ada index pada `role`: hanya 2 nilai (low-cardinality), index tidak berguna.
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 2. addresses
-- -----------------------------------------------------
CREATE TABLE addresses (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id         BIGINT UNSIGNED NOT NULL,
  label           VARCHAR(50) NOT NULL,              -- contoh: Rumah, Kantor
  recipient_name  VARCHAR(255) NOT NULL,
  phone           VARCHAR(20) NOT NULL,
  province        VARCHAR(100) NOT NULL,
  city            VARCHAR(100) NOT NULL,
  district        VARCHAR(100) NULL,
  postal_code     VARCHAR(10) NOT NULL,
  address_line    TEXT NOT NULL,
  is_default      TINYINT(1) NOT NULL DEFAULT 0,
  created_at      TIMESTAMP NULL DEFAULT NULL,
  updated_at      TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (id),
  KEY addresses_user_id_index (user_id),
  CONSTRAINT addresses_user_id_foreign
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 3. categories
-- -----------------------------------------------------
CREATE TABLE categories (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name         VARCHAR(100) NOT NULL,
  slug         VARCHAR(120) NOT NULL,
  description  TEXT NULL,
  created_at   TIMESTAMP NULL DEFAULT NULL,
  updated_at   TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY categories_slug_unique (slug)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 4. products  (satu harga per produk)
-- -----------------------------------------------------
CREATE TABLE products (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  category_id  BIGINT UNSIGNED NOT NULL,
  name         VARCHAR(255) NOT NULL,
  slug         VARCHAR(280) NOT NULL,
  description  TEXT NULL,
  price        BIGINT UNSIGNED NOT NULL,             -- Rupiah utuh, contoh: 149000
  weight_gram  SMALLINT UNSIGNED NOT NULL DEFAULT 250,
  is_active    TINYINT(1) NOT NULL DEFAULT 1,
  deleted_at   TIMESTAMP NULL DEFAULT NULL,          -- soft delete
  created_at   TIMESTAMP NULL DEFAULT NULL,
  updated_at   TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY products_slug_unique (slug),
  -- Katalog per kategori, terbaru dulu (juga melayani FK category_id)
  KEY products_category_active_created_index (category_id, is_active, created_at),
  -- Beranda / semua produk aktif, terbaru dulu
  KEY products_active_created_index (is_active, created_at),
  CONSTRAINT products_category_id_foreign
    FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 5. product_variants  (ukuran + warna + stok)
-- -----------------------------------------------------
CREATE TABLE product_variants (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id  BIGINT UNSIGNED NOT NULL,
  sku         VARCHAR(50) NOT NULL,
  size        VARCHAR(10) NOT NULL,                  -- S, M, L, XL, dst.
  color       VARCHAR(30) NOT NULL,
  stock       INT UNSIGNED NOT NULL DEFAULT 0,       -- UNSIGNED = jaring pengaman: stok tidak bisa minus
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  created_at  TIMESTAMP NULL DEFAULT NULL,
  updated_at  TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY product_variants_sku_unique (sku),
  -- Mencegah varian ganda sekaligus melayani FK product_id (kolom paling kiri)
  UNIQUE KEY product_variants_unique_combo (product_id, size, color),
  CONSTRAINT product_variants_product_id_foreign
    FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 6. product_images
-- -----------------------------------------------------
CREATE TABLE product_images (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id  BIGINT UNSIGNED NOT NULL,
  image_path  VARCHAR(255) NOT NULL,                 -- path relatif di storage/public
  is_primary  TINYINT(1) NOT NULL DEFAULT 0,
  sort_order  SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at  TIMESTAMP NULL DEFAULT NULL,
  updated_at  TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (id),
  KEY product_images_product_sort_index (product_id, sort_order),
  CONSTRAINT product_images_product_id_foreign
    FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 7. cart_items  (keranjang langsung milik user, tanpa tabel carts)
-- -----------------------------------------------------
CREATE TABLE cart_items (
  id                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id             BIGINT UNSIGNED NOT NULL,
  product_variant_id  BIGINT UNSIGNED NOT NULL,
  quantity            SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  created_at          TIMESTAMP NULL DEFAULT NULL,
  updated_at          TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (id),
  -- Satu varian hanya satu baris per user; juga melayani FK user_id
  UNIQUE KEY cart_items_user_variant_unique (user_id, product_variant_id),
  KEY cart_items_product_variant_id_index (product_variant_id),
  CONSTRAINT cart_items_user_id_foreign
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT cart_items_product_variant_id_foreign
    FOREIGN KEY (product_variant_id) REFERENCES product_variants (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 8. orders
-- -----------------------------------------------------
CREATE TABLE orders (
  id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_number      VARCHAR(25) NOT NULL,            -- contoh: INV-20261213-K7Q2ZP
  user_id           BIGINT UNSIGNED NOT NULL,
  status            VARCHAR(20) NOT NULL DEFAULT 'pending_payment',
                    -- pending_payment | paid | processing | shipped
                    -- | completed | cancelled | expired
  subtotal          BIGINT UNSIGNED NOT NULL,
  shipping_cost     BIGINT UNSIGNED NOT NULL DEFAULT 0,
  total_amount      BIGINT UNSIGNED NOT NULL,        -- subtotal + shipping_cost

  -- Snapshot alamat (disalin dari addresses saat checkout)
  recipient_name    VARCHAR(255) NOT NULL,
  phone             VARCHAR(20) NOT NULL,
  province          VARCHAR(100) NOT NULL,
  city              VARCHAR(100) NOT NULL,
  district          VARCHAR(100) NULL,
  postal_code       VARCHAR(10) NOT NULL,
  address_line      TEXT NOT NULL,

  courier           VARCHAR(50) NULL,
  tracking_number   VARCHAR(100) NULL,               -- no. resi, diisi admin
  notes             TEXT NULL,

  expires_at        TIMESTAMP NULL DEFAULT NULL,     -- batas waktu bayar
  paid_at           TIMESTAMP NULL DEFAULT NULL,
  shipped_at        TIMESTAMP NULL DEFAULT NULL,
  completed_at      TIMESTAMP NULL DEFAULT NULL,
  created_at        TIMESTAMP NULL DEFAULT NULL,
  updated_at        TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY orders_order_number_unique (order_number),
  -- Riwayat pesanan customer, terbaru dulu (juga melayani FK user_id)
  KEY orders_user_created_index (user_id, created_at),
  -- Admin: filter status, terbaru dulu
  KEY orders_status_created_index (status, created_at),
  -- Scheduler: cari pending_payment yang sudah lewat batas bayar
  KEY orders_status_expires_index (status, expires_at),
  -- Dashboard: omzet per rentang tanggal bayar
  KEY orders_paid_at_index (paid_at),
  CONSTRAINT orders_user_id_foreign
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 9. order_items  (snapshot: data tetap utuh walau produk diubah/dihapus)
-- -----------------------------------------------------
CREATE TABLE order_items (
  id                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id            BIGINT UNSIGNED NOT NULL,
  product_id          BIGINT UNSIGNED NOT NULL,      -- denormalisasi sengaja: laporan per produk tanpa join
  product_variant_id  BIGINT UNSIGNED NOT NULL,
  product_name        VARCHAR(255) NOT NULL,
  sku                 VARCHAR(50) NOT NULL,
  size                VARCHAR(10) NOT NULL,
  color               VARCHAR(30) NOT NULL,
  price               BIGINT UNSIGNED NOT NULL,      -- harga satuan saat checkout
  quantity            SMALLINT UNSIGNED NOT NULL,
  subtotal            BIGINT UNSIGNED NOT NULL,      -- price * quantity
  created_at          TIMESTAMP NULL DEFAULT NULL,
  updated_at          TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (id),
  KEY order_items_order_id_index (order_id),
  KEY order_items_product_id_index (product_id),
  KEY order_items_product_variant_id_index (product_variant_id),
  CONSTRAINT order_items_order_id_foreign
    FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
  CONSTRAINT order_items_product_id_foreign
    FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE RESTRICT,
  CONSTRAINT order_items_product_variant_id_foreign
    FOREIGN KEY (product_variant_id) REFERENCES product_variants (id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 10. payments  (tabel ramping; payload mentah dipindah ke payment_notifications)
-- -----------------------------------------------------
CREATE TABLE payments (
  id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id          BIGINT UNSIGNED NOT NULL,
  gateway           VARCHAR(30) NOT NULL DEFAULT 'midtrans',
  gateway_order_id  VARCHAR(50) NOT NULL,            -- order_id ke Midtrans (maks. 50 karakter)
  snap_token        VARCHAR(255) NULL,
  transaction_id    VARCHAR(100) NULL,               -- dari Midtrans
  payment_type      VARCHAR(50) NULL,                -- bank_transfer, gopay, qris, dst.
  gross_amount      BIGINT UNSIGNED NOT NULL,
  status            VARCHAR(20) NOT NULL DEFAULT 'pending',
                    -- pending | settlement | capture | deny
                    -- | cancel | expire | failure | refund
  transaction_time  TIMESTAMP NULL DEFAULT NULL,
  settled_at        TIMESTAMP NULL DEFAULT NULL,
  created_at        TIMESTAMP NULL DEFAULT NULL,
  updated_at        TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY payments_gateway_order_id_unique (gateway_order_id),
  KEY payments_order_id_index (order_id),
  CONSTRAINT payments_order_id_foreign
    FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 11. payment_notifications  (log webhook, hanya INSERT, tidak pernah UPDATE)
-- -----------------------------------------------------
CREATE TABLE payment_notifications (
  id                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  payment_id          BIGINT UNSIGNED NOT NULL,
  transaction_status  VARCHAR(20) NOT NULL,
  fraud_status        VARCHAR(20) NULL,
  payload             JSON NOT NULL,                 -- body webhook apa adanya
  created_at          TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (id),
  KEY payment_notifications_payment_created_index (payment_id, created_at),
  CONSTRAINT payment_notifications_payment_id_foreign
    FOREIGN KEY (payment_id) REFERENCES payments (id) ON DELETE CASCADE
) ENGINE=InnoDB;
```

### 3.5 Aturan Bisnis yang Terkait Database

1. **Harga** hanya ada di `products.price`. Semua nilai uang disimpan sebagai **integer Rupiah** (contoh `149000`), tidak ada desimal.
2. **Snapshot**: saat checkout, data produk & alamat **disalin** ke `order_items` dan kolom alamat di `orders`. Jangan join ke tabel produk untuk menampilkan riwayat pesanan.
3. **Stok** dikurangi saat order dibuat (status `pending_payment`) dengan **UPDATE atomik**, bukan baca-lalu-tulis:
   ```php
   $affected = ProductVariant::where('id', $variantId)
       ->where('stock', '>=', $qty)
       ->decrement('stock', $qty);

   if ($affected === 0) {
       throw new OutOfStockException(); // stok tidak cukup -> batalkan seluruh transaksi
   }
   ```
   - Semua pengurangan stok dilakukan di dalam **satu `DB::transaction`**.
   - Proses item **diurutkan berdasarkan `product_variant_id` naik** agar dua checkout bersamaan tidak saling deadlock.
   - Stok dikembalikan dengan `increment('stock', $qty)` jika order `cancelled` atau `expired`.
4. **Batas waktu bayar**: `orders.expires_at` = waktu dibuat + 24 jam. Scheduler menandai order lewat batas sebagai `expired` dan mengembalikan stok.
5. **Order number**: format `INV-YYYYMMDD-XXXXXX` dengan 6 karakter acak (huruf besar + angka), dicek unik sebelum disimpan. Tidak memakai nomor urut harian karena butuh query `MAX/COUNT` dan rawan bentrok saat checkout bersamaan.
6. **gateway_order_id**: format `{order_number}-{unix_timestamp}` (±30 karakter, batas Midtrans 50) agar pembayaran ulang tidak bentrok.
7. **Produk** memakai soft delete. Produk yang sudah pernah dipesan tidak boleh dihapus permanen.
8. **Varian** yang sudah pernah dipesan **tidak boleh di-delete** (ditahan FK `RESTRICT`); admin cukup menonaktifkan dengan `is_active = 0`. Varian nonaktif tidak tampil dan tidak bisa dimasukkan ke keranjang.
9. **Hanya admin** yang boleh mengubah data produk, kategori, dan status pesanan.
10. **payment_notifications** hanya di-INSERT (tidak pernah di-UPDATE/DELETE) sehingga jadi jejak audit lengkap.

### 3.6 Alur Status

**Orders**

```
pending_payment ──(bayar sukses)──► paid ──► processing ──► shipped ──► completed
      │
      ├──(batal oleh customer/admin)──► cancelled
      └──(lewat expires_at)──────────► expired
```

**Payments → Orders** (dipicu webhook Midtrans)

| `transaction_status` Midtrans | `payments.status` | Efek ke `orders.status` |
|---|---|---|
| `pending` | `pending` | tetap `pending_payment` |
| `settlement` / `capture` (fraud accept) | `settlement` / `capture` | `paid`, isi `paid_at` |
| `deny` / `failure` | `deny` / `failure` | tetap `pending_payment` (boleh bayar ulang) |
| `cancel` | `cancel` | `cancelled`, kembalikan stok |
| `expire` | `expire` | `expired`, kembalikan stok |

### 3.7 Keputusan Desain & Alasan (Revisi v2)

| # | Topik | Versi 1 | Versi 2 | Alasan |
|---|-------|---------|---------|--------|
| 1 | Tipe uang | `DECIMAL(12,2)` | `BIGINT UNSIGNED` (Rupiah utuh) | Rupiah tidak punya sen; hitungan integer bebas error pembulatan; Midtrans meminta `gross_amount` integer; Eloquent langsung membaca sebagai `int`. *(Keuntungan utamanya kebenaran & kesederhanaan, bukan kecepatan.)* |
| 2 | Kolom status/role | `ENUM(...)` | `VARCHAR(20)` + PHP Enum | Menambah/mengubah status di ENUM butuh `ALTER` yang merepotkan di migration Laravel. Dengan VARCHAR + PHP Enum, validasi tetap ketat di level aplikasi. |
| 3 | Keranjang | tabel `carts` + `cart_items` | hanya `cart_items` dengan `user_id` | Karena 1 user = 1 keranjang, tabel `carts` hanya menambah satu join dan satu query tiap membuka keranjang. *Trade-off:* jika nanti butuh keranjang tamu, tambahkan tabel/ session baru saat itu. |
| 4 | Harga varian | `variants.price` nullable + `products.base_price` | hanya `products.price` | Menghilangkan `COALESCE` di setiap query listing, memudahkan sort harga & filter rentang harga. Baju umumnya satu harga untuk semua ukuran. *Trade-off:* jika nanti butuh harga per ukuran, tambahkan kolom `price` di varian lewat migration baru. |
| 5 | Index | index satu kolom (`role`, `is_active`, `status`) | **index komposit** sesuai query nyata (lihat 3.8) | Index pada kolom dengan sedikit nilai unik hampir tidak pernah dipakai optimizer, tetapi tetap memperlambat INSERT/UPDATE. Index komposit melayani `WHERE` + `ORDER BY` sekaligus (tanpa filesort). |
| 6 | Payload webhook | `payments.raw_response` (JSON) | tabel `payment_notifications` | Payload JSON besar membuat baris `payments` gemuk, padahal tabel itu sering dibaca. Payload lama juga tertimpa tiap webhook baru. Tabel log memberi riwayat lengkap (pending → settlement) dan mempermudah investigasi. |
| 7 | Pengurangan stok | `lockForUpdate()` lalu baca-tulis | `UPDATE ... WHERE stock >= qty` atomik | Satu query, tanpa lock baca terpisah, lebih ringan dan aman dari race condition. Kolom `UNSIGNED` menjadi jaring pengaman terakhir. |
| 8 | Nomor order | urut harian `XXXX` | suffix acak 6 karakter | Nomor urut butuh baca nomor terakhir (rawan bentrok & lambat). Suffix acak + `UNIQUE` tidak perlu koordinasi. |
| 9 | Tipe data | `INT` untuk qty/berat/urutan | `SMALLINT UNSIGNED` | Ukuran secukupnya: baris lebih kecil, index lebih ringkas. `id` tetap `BIGINT UNSIGNED` (standar Laravel). |
| 10 | Pencarian produk | (belum dibahas) | `LIKE` dulu, `FULLTEXT` bila perlu | Untuk katalog toko kecil `LIKE` sudah cukup. Lihat 3.9. |

**Sengaja dipertahankan** (jangan "diperbaiki"):
- `size` & `color` tetap kolom teks di `product_variants`, **tidak** dipecah jadi tabel `sizes`/`colors`. Di skala ini normalisasi hanya menambah join tanpa manfaat.
- `order_items.product_name`, `sku`, `size`, `color`, `price` (snapshot) dan `product_id` (untuk laporan) adalah denormalisasi **yang disengaja**.
- Kolom alamat di `orders` tetap kolom biasa, bukan JSON, agar mudah di-query dan divalidasi.

### 3.8 Peta Query → Index

| Query di aplikasi | Index yang dipakai |
|---|---|
| Beranda: produk aktif terbaru | `products (is_active, created_at)` |
| Katalog per kategori, terbaru | `products (category_id, is_active, created_at)` |
| Detail produk by slug | `products.slug` (unique) |
| Galeri gambar produk | `product_images (product_id, sort_order)` |
| Varian suatu produk | `product_variants (product_id, size, color)` (unique) |
| Isi keranjang user | `cart_items (user_id, product_variant_id)` (unique) |
| Riwayat pesanan customer | `orders (user_id, created_at)` |
| Admin: daftar pesanan per status | `orders (status, created_at)` |
| Scheduler: order kedaluwarsa | `orders (status, expires_at)` |
| Dashboard: omzet per tanggal | `orders (paid_at)` |
| Webhook: cari payment | `payments.gateway_order_id` (unique) |
| Log notifikasi suatu payment | `payment_notifications (payment_id, created_at)` |

> **Aturan:** jangan menambah index baru tanpa bukti dari `EXPLAIN` bahwa query tertentu lambat. Setiap index memperlambat INSERT/UPDATE dan memakan ruang.

### 3.9 Optimasi Opsional (Setelah MVP / Bila Data Membesar)

- **Pencarian cepat:** MVP memakai `where('name', 'like', "%{$q}%")`. Jika produk melebihi ±5.000 atau pencarian terasa lambat, tambahkan index fulltext:
  ```php
  // migration baru
  $table->fullText('name');
  // query
  Product::whereFullText('name', $q)->...
  ```
  Catatan: fulltext MySQL mengabaikan kata < 3 huruf (mis. "XL") dan tidak mencocokkan potongan kata ("kao" ≠ "kaos"). Untuk kebutuhan lebih lanjut pertimbangkan Laravel Scout.
- **Pembersihan data lama:** hapus/arsipkan `payment_notifications` yang lebih tua dari 6–12 bulan lewat scheduler.
- **Keranjang tamu:** bila dibutuhkan, tambahkan kolom `session_id` nullable di `cart_items` (dan jadikan `user_id` nullable) lewat migration baru.
- **Harga per varian:** tambahkan `price` nullable di `product_variants` dan helper `effectivePrice()` di model.

---

## 4. Struktur Fitur & Route

### 4.1 Area Publik / Customer

| Method | URI | Fungsi |
|--------|-----|--------|
| GET | `/` | Beranda + produk terbaru |
| GET | `/products` | Katalog (filter kategori, search, pagination) |
| GET | `/products/{slug}` | Detail produk + pilih varian |
| GET | `/cart` | Lihat keranjang |
| POST | `/cart/items` | Tambah ke keranjang |
| PATCH | `/cart/items/{item}` | Ubah jumlah |
| DELETE | `/cart/items/{item}` | Hapus item |
| GET | `/checkout` | Halaman checkout (pilih/isi alamat) |
| POST | `/checkout` | Buat order + minta Snap token |
| GET | `/orders` | Riwayat pesanan |
| GET | `/orders/{order_number}` | Detail pesanan + tombol "Bayar" |
| POST | `/orders/{order_number}/cancel` | Batalkan (hanya `pending_payment`) |
| CRUD | `/addresses` | Kelola alamat |

### 4.2 Area Admin (prefix `/admin`, middleware `auth` + `admin`)

| Method | URI | Fungsi |
|--------|-----|--------|
| GET | `/admin` | Dashboard ringkas (jumlah order, produk, omzet) |
| Resource | `/admin/categories` | CRUD kategori |
| Resource | `/admin/products` | CRUD produk (+ varian & gambar) |
| GET | `/admin/orders` | Daftar pesanan (filter status) |
| GET | `/admin/orders/{order}` | Detail pesanan |
| PATCH | `/admin/orders/{order}/status` | Ubah status (processing / shipped / completed) |
| PATCH | `/admin/orders/{order}/tracking` | Input kurir & no. resi |

### 4.3 Webhook

| Method | URI | Catatan |
|--------|-----|---------|
| POST | `/payments/midtrans/notification` | **Tanpa auth & CSRF**. Wajib verifikasi `signature_key`. |

---

## 5. Integrasi Pembayaran (Midtrans Snap)

### Alur
1. Customer klik **Checkout** → server membuat `orders` + `order_items` + `payments (pending)` dalam satu DB transaction, stok dikurangi (atomik), `cart_items` milik user dihapus.
2. Server memanggil `Midtrans\Snap::getSnapToken()` dan menyimpan `snap_token`.
3. Frontend membuka popup Snap (`snap.pay(token)`).
4. Customer membayar. Midtrans mengirim **notifikasi HTTP** ke webhook kita.
5. Webhook memverifikasi signature, mencatat ke `payment_notifications`, lalu memperbarui `payments` dan `orders`.
6. Halaman pesanan menampilkan status terbaru.

### Aturan Webhook (WAJIB)
- Validasi signature: `sha512(order_id + status_code + gross_amount + SERVER_KEY)` harus sama dengan `signature_key`. Jika tidak sama → HTTP 403.
- **Idempotent**: proses di dalam `DB::transaction`, ambil baris `payments` dengan `lockForUpdate()`. Jika order sudah berstatus akhir (`paid`/`cancelled`/`expired`/dst.), jangan ubah lagi dan jangan kembalikan stok dua kali.
- Selalu INSERT payload ke `payment_notifications` (bahkan jika notifikasi duplikat) sebagai jejak audit.
- `gross_amount` dari webhook (nilai integer) harus sama dengan `payments.gross_amount`; jika beda, tolak & catat.
- Jangan percaya status dari redirect browser; **hanya webhook** yang menentukan status pembayaran.
- Webhook dikecualikan dari CSRF (di `bootstrap/app.php`).
- Balas HTTP 200 secepat mungkin; jangan melakukan pekerjaan berat di dalam webhook.

### Konfigurasi `.env`
```
MIDTRANS_SERVER_KEY=
MIDTRANS_CLIENT_KEY=
MIDTRANS_IS_PRODUCTION=false
MIDTRANS_IS_SANITIZED=true
MIDTRANS_IS_3DS=true
```
Daftarkan URL webhook di dashboard Midtrans (Sandbox). Untuk testing lokal gunakan tunnel (mis. ngrok / cloudflared).

---

## 6. Struktur Kode yang Disarankan

```
app/
├── Enums/                  # OrderStatus, PaymentStatus, UserRole
├── Exceptions/OutOfStockException.php
├── Http/
│   ├── Controllers/
│   │   ├── Admin/          # CategoryController, ProductController, OrderController, DashboardController
│   │   ├── ProductController.php
│   │   ├── CartController.php
│   │   ├── CheckoutController.php
│   │   ├── OrderController.php
│   │   ├── AddressController.php
│   │   └── MidtransWebhookController.php
│   ├── Middleware/EnsureUserIsAdmin.php
│   └── Requests/           # Form Request untuk setiap form (validasi)
├── Models/                 # User, Address, Category, Product, ProductVariant, ProductImage,
│                           # CartItem, Order, OrderItem, Payment, PaymentNotification
├── Services/
│   ├── CartService.php
│   ├── CheckoutService.php     # logika buat order + kurangi stok (DB transaction)
│   ├── MidtransService.php     # buat snap token + verifikasi signature
│   └── OrderService.php        # ubah status, kembalikan stok
└── Console/Commands/ExpireUnpaidOrders.php   # dijadwalkan tiap 10 menit
database/
├── migrations/
├── factories/
└── seeders/                # AdminSeeder, CategorySeeder, ProductSeeder
resources/views/
├── layouts/
├── admin/
├── products/ cart/ checkout/ orders/ addresses/
tests/Feature/
```

**Aturan kode:**
- Controller tipis; logika bisnis di `Services`.
- Validasi lewat **Form Request**, bukan di controller.
- Status & role memakai **PHP Enum** (di-`cast` di model), bukan string mentah.
- Kolom uang di-cast ke `integer`; tampilkan dengan `number_format($x, 0, ',', '.')`.
- Gunakan **Eloquent relationship** sesuai tabel relasi di bagian 3.2.
- Jangan pernah percaya harga dari input form: **selalu ambil harga dari database**.
- `PaymentNotification` hanya punya `created_at`: tambahkan `const UPDATED_AT = null;` di model.

---

## 7. Roadmap Pengerjaan (Task Berurutan)

> Setiap fase punya **Definition of Done (DoD)**. Jangan lanjut ke fase berikutnya sebelum DoD terpenuhi.

### Fase 0: Setup Project
- [ ] `composer create-project laravel/laravel toko-baju`
- [ ] Buat database `toko_baju`, atur `.env`
- [ ] Install Breeze (Blade): `composer require laravel/breeze --dev` lalu `php artisan breeze:install blade`
- [ ] `npm install && npm run build`, jalankan `php artisan storage:link`
- [ ] Di `AppServiceProvider::boot()` tambahkan `Model::preventLazyLoading(! app()->isProduction());` agar masalah N+1 langsung ketahuan saat development
- [ ] Init Git, commit awal

**DoD:** halaman login/register Breeze bisa dibuka.

### Fase 1: Database (Migration, Model, Seeder)
- [ ] Tambah kolom `role` (`string(20)`, default `customer`) & `phone` ke migration `users`
- [ ] Buat migration sesuai urutan: `addresses` → `categories` → `products` → `product_variants` → `product_images` → `cart_items` → `orders` → `order_items` → `payments` → `payment_notifications`
- [ ] Semua kolom uang memakai `unsignedBigInteger`; qty/berat/urutan memakai `unsignedSmallInteger`; status memakai `string('status', 20)`
- [ ] Buat **index persis seperti di bagian 3.4** (komposit, bukan satu kolom)
- [ ] Buat Model + relationship (hasMany / belongsTo) sesuai bagian 3.2, termasuk `casts()` untuk Enum
- [ ] Buat Enum: `UserRole`, `OrderStatus`, `PaymentStatus`
- [ ] Buat Factory & Seeder: 1 admin (`admin@example.com`), 1 customer, 5 kategori, ±20 produk dengan varian
- [ ] `php artisan migrate:fresh --seed` harus berhasil tanpa error

**DoD:** semua tabel & index sesuai SQL di bagian 3.4; relasi diuji lewat `php artisan tinker`; `SHOW INDEX FROM orders;` menampilkan 4 index non-unik sesuai desain.

### Fase 2: Autentikasi & Role
- [ ] Middleware `EnsureUserIsAdmin` (daftarkan alias `admin`)
- [ ] Setelah login: admin → `/admin`, customer → `/`
- [ ] Registrasi hanya membuat role `customer`
- [ ] Proteksi semua route `/admin/*`

**DoD:** customer yang membuka `/admin` mendapat 403; admin bisa masuk.

### Fase 3: Admin, CRUD Kategori & Produk
- [ ] CRUD kategori (slug otomatis dari nama)
- [ ] CRUD produk: nama, kategori, deskripsi, **harga (Rupiah utuh)**, berat, status aktif
- [ ] Kelola **varian** di halaman produk (ukuran, warna, SKU, stok). Varian yang sudah pernah dipesan hanya bisa dinonaktifkan, bukan dihapus
- [ ] Upload **banyak gambar**, tandai gambar utama, hapus gambar (hapus file di storage juga)
- [ ] Pagination + pencarian di daftar produk (`with('category')` agar tidak N+1)
- [ ] Hapus produk = soft delete

**DoD:** admin dapat membuat produk lengkap dengan varian & gambar; validasi input berfungsi.

### Fase 4: Katalog (Customer)
- [ ] Halaman beranda & katalog (hanya produk `is_active`)
- [ ] Filter kategori, pencarian nama (`LIKE`), pagination
- [ ] Query katalog memuat gambar utama dengan eager loading (`with(['primaryImage'])`), **tidak boleh** query gambar per produk di dalam loop
- [ ] Daftar kategori di-cache (`Cache::remember('categories', 3600, ...)`) dan cache dihapus saat admin mengubah kategori
- [ ] Halaman detail: galeri gambar, pilih ukuran/warna, tampilkan stok

**DoD:** produk nonaktif / terhapus tidak tampil di sisi customer; halaman katalog tidak menghasilkan lebih dari ±5 query (cek dengan Laravel Debugbar atau `DB::listen`).

### Fase 5: Keranjang
- [ ] Tambah item ke `cart_items` (cek stok & varian aktif; jika varian sudah ada, tambahkan qty memakai `updateOrCreate` / `increment`)
- [ ] Ubah qty (tidak boleh melebihi stok), hapus item
- [ ] Tampilkan subtotal & total (hitung dari `products.price`), badge jumlah item di navbar (satu query `count` / `sum`)
- [ ] Wajib login untuk memakai keranjang

**DoD:** qty tidak bisa melebihi stok; total dihitung dari harga di database; halaman keranjang memakai eager loading (`with('variant.product')`).

### Fase 6: Checkout & Order
- [ ] CRUD alamat customer (+ alamat default)
- [ ] Halaman checkout: ringkasan keranjang + pilih alamat + ongkir flat (konfigurasi di `config/shop.php`)
- [ ] `CheckoutService` dalam **satu DB transaction**:
  1. ambil `cart_items` user (urutkan `product_variant_id` naik)
  2. kurangi stok dengan **UPDATE atomik** (bagian 3.5 poin 3); jika `affected === 0` → batalkan semua & tampilkan pesan stok habis
  3. buat `orders` (snapshot alamat, `order_number` acak unik, `expires_at`) + `order_items` (snapshot nama/harga)
  4. buat `payments` status `pending`
  5. hapus `cart_items` user
- [ ] Halaman daftar & detail pesanan customer (`with('items')`)
- [ ] Customer dapat membatalkan order `pending_payment` (stok dikembalikan, di dalam transaction)

**DoD:** dua checkout bersamaan pada stok 1 → hanya satu yang berhasil, stok tidak pernah minus (dibuktikan dengan test).

### Fase 7: Integrasi Pembayaran Midtrans
- [ ] `composer require midtrans/midtrans-php`, buat `config/midtrans.php`
- [ ] `MidtransService::createSnapToken(Order)` (kirim `gross_amount` & `item_details` sebagai integer)
- [ ] Halaman detail order: tombol **Bayar Sekarang** → popup Snap
- [ ] `MidtransWebhookController`: verifikasi signature, cek `gross_amount`, simpan ke `payment_notifications`, update `payments` & `orders` secara idempotent (aturan di bagian 5)
- [ ] Kecualikan route webhook dari CSRF
- [ ] Command `orders:expire`: ambil order `pending_payment` yang `expires_at < now()` dengan `chunkById(100)`, ubah ke `expired`, kembalikan stok. Jadwalkan tiap 10 menit dengan `->withoutOverlapping()`
- [ ] Uji dengan Midtrans **Sandbox**

**DoD:** bayar di sandbox → status order otomatis menjadi `paid` tanpa aksi manual; mengirim webhook yang sama dua kali tidak mengubah stok/status untuk kedua kalinya.

### Fase 8: Manajemen Pesanan (Admin)
- [ ] Daftar pesanan + filter status + pencarian nomor order (`with('user')`, pagination)
- [ ] Detail pesanan (item, alamat, status pembayaran)
- [ ] Ubah status: `paid → processing → shipped → completed` (urutan harus valid)
- [ ] Input kurir & no. resi saat `shipped`
- [ ] Dashboard: total order, order butuh diproses, omzet (order `paid` ke atas, per `paid_at`). Hasil agregasi di-cache ±5 menit

**DoD:** admin tidak bisa melompati status; status tidak bisa diubah dari `cancelled`/`expired`.

### Fase 9: Testing, Polish & Deploy
- [ ] Feature test: login role, CRUD produk, tambah keranjang, checkout, stok tidak minus, webhook (valid, signature salah, duplikat)
- [ ] Jalankan `EXPLAIN` pada query: katalog per kategori, riwayat pesanan, daftar admin per status, expire command. Pastikan kolom `key` menunjukkan index yang diharapkan (bagian 3.8)
- [ ] Rapikan UI responsif (mobile-first), pesan flash sukses/error
- [ ] Review keamanan & performa (bagian 8)
- [ ] Production: `php artisan optimize` (config/route/view/event cache), aktifkan OPcache, siapkan `.env` production, setup cron scheduler: `* * * * * php artisan schedule:run`

**DoD:** semua test hijau; alur lengkap berjalan end-to-end di sandbox.

---

## 8. Checklist Keamanan & Kualitas

**Keamanan**
- [ ] Semua form memakai `@csrf` (kecuali webhook)
- [ ] Validasi lewat Form Request; upload gambar dibatasi `image|mimes:jpg,jpeg,png,webp|max:2048`
- [ ] Authorization: customer hanya bisa melihat **order & alamat miliknya sendiri** (gunakan Policy)
- [ ] Harga & total **tidak pernah** diambil dari input client
- [ ] Server Key Midtrans hanya di `.env`, tidak boleh masuk Git
- [ ] `APP_DEBUG=false` di production
- [ ] Gunakan `DB::transaction` untuk checkout, pembatalan, dan semua perubahan stok

**Performa**
- [ ] Tidak ada N+1 query (eager loading `with()`; `preventLazyLoading` aktif di development)
- [ ] Hanya mengambil kolom yang dibutuhkan pada halaman daftar (`select(...)`)
- [ ] Daftar panjang di admin memakai pagination (`paginate` / `simplePaginate`), tidak pernah `->get()` seluruh tabel
- [ ] Data yang jarang berubah (kategori, angka dashboard) di-cache
- [ ] Gambar produk dibatasi ukuran (maks. 2 MB) dan ditampilkan dengan atribut `loading="lazy"`
- [ ] Tidak ada query di dalam loop (`foreach`) kecuali terbukti tidak bisa dihindari
- [ ] Setiap index baru didukung bukti `EXPLAIN`

---

## 9. Panduan untuk Junior Programmer & AI Agent

**Aturan kerja:**
1. Kerjakan **satu fase** dalam satu waktu, sesuai urutan. Centang checklist setelah selesai.
2. Setelah tiap task selesai: jalankan aplikasi / test, lalu **commit** dengan pesan jelas (contoh: `feat: add product variants CRUD`).
3. Jangan mengubah struktur tabel di bagian 3 tanpa persetujuan. Jika butuh kolom baru, buat **migration baru**, jangan edit migration lama yang sudah dijalankan.
4. Ikuti penamaan Laravel: model singular (`Product`), tabel plural snake_case (`products`), controller `ProductController`.
5. Jika ragu atau menemukan ketidaksesuaian dokumen, **berhenti dan tanyakan**, jangan menebak.
6. Jangan menambah package di luar daftar tanpa konfirmasi.
7. Jangan "mengoptimalkan" hal yang tercantum di bagian **"Sengaja dipertahankan"** (3.7).

**Prompt template untuk AI agent (per task):**
```
Konteks: project Laravel toko baju online, lihat PLANNING.md (versi 2).
Tugas: kerjakan [Fase X, task Y] saja.
Aturan: ikuti skema database & index di bagian 3.4, uang = integer Rupiah,
status = PHP Enum, controller tipis + Service, validasi pakai Form Request,
pakai eager loading, jangan ubah file di luar tugas ini.
Output: daftar file yang dibuat/diubah + cara mengujinya.
```

---

## 10. Pengembangan Lanjutan (Setelah MVP)

- Pencarian fulltext / Laravel Scout (lihat 3.9)
- Ongkir otomatis (RajaOngkir / Binderbyte)
- Notifikasi email & WhatsApp status pesanan (via queue)
- Kupon / diskon, wishlist, ulasan produk
- Harga per varian & keranjang tamu (lihat 3.9)
- Laporan penjualan (export Excel/PDF)
- Refund & retur
