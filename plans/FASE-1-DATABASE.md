# FASE 1: Database (Migration, Model, Seeder) — Toko Baju Online

Sumber: `PLANNING.md` (versi 2), bagian 3 (Desain Database) dan bagian 7 Roadmap Pengerjaan, Fase 1.

Dokumen ini adalah panduan eksekusi bertahap untuk **junior programmer** dan **model agent AI**. Kerjakan satu task per satu waktu, berurutan. Jangan mengubah struktur tabel di luar dokumen ini tanpa konfirmasi.

---

## Tujuan Fase 1

Membuat seluruh skema database (11 tabel), model Eloquent beserta relasi, enum status/role, factory, dan seeder — hingga `php artisan migrate:fresh --seed` berhasil tanpa error.

## Definisi Selesai (DoD)

- [ ] Semua tabel & index sesuai SQL di `PLANNING.md` bagian 3.4.
- [ ] Relasi Eloquent diuji lewat `php artisan tinker`.
- [ ] `SHOW INDEX FROM orders;` menampilkan 4 index non-unik sesuai desain.
- [ ] `php artisan migrate:fresh --seed` berhasil tanpa error.
- [ ] Tersedia 1 admin (`admin@example.com`), 1 customer, 5 kategori, ±20 produk dengan varian.

---

## Prasyarat

- Fase 0 selesai (Laravel terpasang, database `toko_baju` terhubung, Breeze Blade terpasang).
- Cek koneksi: `php artisan migrate:status` harus bisa terhubung ke database.
- **Penting:** saat dokumen ini dibuat, database masih kosong dan migrasi belum pernah dijalankan. Jika `php artisan migrate:status` **menampilkan daftar migrasi sudah "Ran"**, JANGAN edit migration lama — buat migration baru `add_role_and_phone_to_users_table` (lihat Task 1, Catatan B).

---

## Catatan Lingkungan (WAJIB DIBACA)

`PLANNING.md` ditulis untuk Laravel terbaru + PHP 8.2+. Lingkungan proyek ini adalah **PHP 7.4.33 + Laravel 8.83**. Penyesuaian yang mengikat untuk seluruh Fase 1:

| Topik | Di PLANNING.md | Di proyek ini | Alasan |
|-------|----------------|---------------|--------|
| PHP Enum | native `enum` | class konstanta di `app/Enums/` | PHP 7.4 belum mendukung native enum |
| Cast | `casts()` method | `protected $casts` property | Laravel 8 memakai property |
| Status/role di DB | `VARCHAR(20)` | `VARCHAR(20)` (sama) | tidak berubah |
| Nominal uang | `BIGINT UNSIGNED` integer Rupiah | `unsignedBigInteger()` | sama |

Konsekuensi: kolom `role` dan `status` tetap dibaca sebagai **string** di model. Perbandingan memakai konstanta Enum, dan validasi nanti memakai `Rule::in(OrderStatus::all())`.

**Aturan umum Fase 1:**
- Semua nilai uang = `unsignedBigInteger` (Rupiah utuh, tanpa desimal).
- Qty/berat/urutan = `unsignedSmallInteger`. `stock` = `unsignedInteger` ( sesuai SQL `INT UNSIGNED`).
- Semua kolom status/role = `string(..., 20)`.
- Index **komposit** persis seperti `PLANNING.md` 3.4, **bukan** index satu kolom.
- Jangan menambah kolom/tabel/fitur di luar dokumen ini.

---

## Peta File yang Dibuat/Diubah

| Aksi | File |
|------|------|
| Ubah | `database/migrations/2014_10_12_000000_create_users_table.php` |
| Buat | `database/migrations/2026_12_13_000001_create_addresses_table.php` |
| Buat | `database/migrations/2026_12_13_000002_create_categories_table.php` |
| Buat | `database/migrations/2026_12_13_000003_create_products_table.php` |
| Buat | `database/migrations/2026_12_13_000004_create_product_variants_table.php` |
| Buat | `database/migrations/2026_12_13_000005_create_product_images_table.php` |
| Buat | `database/migrations/2026_12_13_000006_create_cart_items_table.php` |
| Buat | `database/migrations/2026_12_13_000007_create_orders_table.php` |
| Buat | `database/migrations/2026_12_13_000008_create_order_items_table.php` |
| Buat | `database/migrations/2026_12_13_000009_create_payments_table.php` |
| Buat | `database/migrations/2026_12_13_000010_create_payment_notifications_table.php` |
| Buat | `app/Enums/UserRole.php`, `app/Enums/OrderStatus.php`, `app/Enums/PaymentStatus.php` |
| Buat | `app/Models/Address.php`, `Category.php`, `Product.php`, `ProductVariant.php`, `ProductImage.php`, `CartItem.php`, `Order.php`, `OrderItem.php`, `Payment.php`, `PaymentNotification.php` |
| Ubah | `app/Models/User.php` |
| Buat | `database/factories/CategoryFactory.php`, `ProductFactory.php`, `ProductVariantFactory.php`, `ProductImageFactory.php` |
| Buat | `database/seeders/AdminSeeder.php`, `CategorySeeder.php`, `ProductSeeder.php` |
| Ubah | `database/seeders/DatabaseSeeder.php` |

> Urutan timestamp migration sengaja diberikan eksplisit di atas agar tabel induk selalu dibuat lebih dulu. Jangan mengubah nomor urutnya.

---

## Task 1 — Tambah kolom `role` dan `phone` ke tabel `users`

**File:** `database/migrations/2014_10_12_000000_create_users_table.php`

**Catatan A:** migrasi belum pernah dijalankan, jadi aman mengedit file ini langsung.

**Catatan B:** jika migrasi SUDAH pernah dijalankan, jangan edit file ini. Buat migration baru:
`php artisan make:migration add_role_and_phone_to_users_table --table=users` dengan isi `up()`: `$table->string('role', 20)->default('customer');` dan `$table->string('phone', 20)->nullable();`, `down()` menghapus kedua kolom.

Isi file menjadi:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUsersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('role', 20)->default('customer'); // admin | customer
            $table->string('phone', 20)->nullable();
            $table->rememberToken();
            $table->timestamps();
            // Tidak ada index pada `role`: hanya 2 nilai (low-cardinality), index tidak berguna.
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('users');
    }
}
```

**Verifikasi:** file tersimpan tanpa syntax error.

---

## Task 2 — Buat 10 migration tabel

Buat file-file di bawah ini **persis dengan nama file dan isi yang diberikan**, dalam urutan nomor. Semua memakai kelas bernama (bukan anonymous class) agar konsisten dengan migration `users` yang sudah ada.

### 2.1 `2026_12_13_000001_create_addresses_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAddressesTable extends Migration
{
    public function up()
    {
        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('label', 50);
            $table->string('recipient_name');
            $table->string('phone', 20);
            $table->string('province', 100);
            $table->string('city', 100);
            $table->string('district', 100)->nullable();
            $table->string('postal_code', 10);
            $table->text('address_line');
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->index('user_id', 'addresses_user_id_index');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('addresses');
    }
}
```

### 2.2 `2026_12_13_000002_create_categories_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCategoriesTable extends Migration
{
    public function up()
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 120)->unique('categories_slug_unique');
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('categories');
    }
}
```

### 2.3 `2026_12_13_000003_create_products_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProductsTable extends Migration
{
    public function up()
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('category_id');
            $table->string('name');
            $table->string('slug', 280)->unique('products_slug_unique');
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price'); // Rupiah utuh, contoh: 149000
            $table->unsignedSmallInteger('weight_gram')->default(250);
            $table->boolean('is_active')->default(true);
            $table->softDeletes();
            $table->timestamps();

            // Katalog per kategori, terbaru dulu (sekaligus melayani FK category_id)
            $table->index(['category_id', 'is_active', 'created_at'], 'products_category_active_created_index');
            // Beranda / semua produk aktif, terbaru dulu
            $table->index(['is_active', 'created_at'], 'products_active_created_index');

            $table->foreign('category_id')->references('id')->on('categories')->onDelete('restrict');
        });
    }

    public function down()
    {
        Schema::dropIfExists('products');
    }
}
```

### 2.4 `2026_12_13_000004_create_product_variants_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProductVariantsTable extends Migration
{
    public function up()
    {
        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->string('sku', 50)->unique('product_variants_sku_unique');
            $table->string('size', 10);   // S, M, L, XL, dst.
            $table->string('color', 30);
            $table->unsignedInteger('stock')->default(0); // UNSIGNED: stok tidak bisa minus
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            // Mencegah varian ganda sekaligus melayani FK product_id (kolom paling kiri)
            $table->unique(['product_id', 'size', 'color'], 'product_variants_unique_combo');

            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('product_variants');
    }
}
```

### 2.5 `2026_12_13_000005_create_product_images_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProductImagesTable extends Migration
{
    public function up()
    {
        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->string('image_path'); // path relatif di storage/public
            $table->boolean('is_primary')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['product_id', 'sort_order'], 'product_images_product_sort_index');

            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('product_images');
    }
}
```

### 2.6 `2026_12_13_000006_create_cart_items_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCartItemsTable extends Migration
{
    public function up()
    {
        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('product_variant_id');
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->timestamps();

            // Satu varian hanya satu baris per user; juga melayani FK user_id
            $table->unique(['user_id', 'product_variant_id'], 'cart_items_user_variant_unique');
            $table->index('product_variant_id', 'cart_items_product_variant_id_index');

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('product_variant_id')->references('id')->on('product_variants')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('cart_items');
    }
}
```

### 2.7 `2026_12_13_000007_create_orders_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateOrdersTable extends Migration
{
    public function up()
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 25)->unique('orders_order_number_unique'); // INV-20261213-K7Q2ZP
            $table->unsignedBigInteger('user_id');
            $table->string('status', 20)->default('pending_payment');
            // pending_payment | paid | processing | shipped | completed | cancelled | expired

            $table->unsignedBigInteger('subtotal');
            $table->unsignedBigInteger('shipping_cost')->default(0);
            $table->unsignedBigInteger('total_amount'); // subtotal + shipping_cost

            // Snapshot alamat (disalin dari addresses saat checkout)
            $table->string('recipient_name');
            $table->string('phone', 20);
            $table->string('province', 100);
            $table->string('city', 100);
            $table->string('district', 100)->nullable();
            $table->string('postal_code', 10);
            $table->text('address_line');

            $table->string('courier', 50)->nullable();
            $table->string('tracking_number', 100)->nullable();
            $table->text('notes')->nullable();

            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            // Riwayat pesanan customer, terbaru dulu (juga melayani FK user_id)
            $table->index(['user_id', 'created_at'], 'orders_user_created_index');
            // Admin: filter status, terbaru dulu
            $table->index(['status', 'created_at'], 'orders_status_created_index');
            // Scheduler: cari pending_payment yang sudah lewat batas bayar
            $table->index(['status', 'expires_at'], 'orders_status_expires_index');
            // Dashboard: omzet per rentang tanggal bayar
            $table->index('paid_at', 'orders_paid_at_index');

            $table->foreign('user_id')->references('id')->on('users')->onDelete('restrict');
        });
    }

    public function down()
    {
        Schema::dropIfExists('orders');
    }
}
```

### 2.8 `2026_12_13_000008_create_order_items_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateOrderItemsTable extends Migration
{
    public function up()
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('product_id');         // denormalisasi sengaja: laporan per produk tanpa join
            $table->unsignedBigInteger('product_variant_id');
            $table->string('product_name');                   // snapshot
            $table->string('sku', 50);                        // snapshot
            $table->string('size', 10);                       // snapshot
            $table->string('color', 30);                      // snapshot
            $table->unsignedBigInteger('price');              // harga satuan saat checkout
            $table->unsignedSmallInteger('quantity');
            $table->unsignedBigInteger('subtotal');           // price * quantity
            $table->timestamps();

            $table->index('order_id', 'order_items_order_id_index');
            $table->index('product_id', 'order_items_product_id_index');
            $table->index('product_variant_id', 'order_items_product_variant_id_index');

            $table->foreign('order_id')->references('id')->on('orders')->onDelete('cascade');
            $table->foreign('product_id')->references('id')->on('products')->onDelete('restrict');
            $table->foreign('product_variant_id')->references('id')->on('product_variants')->onDelete('restrict');
        });
    }

    public function down()
    {
        Schema::dropIfExists('order_items');
    }
}
```

### 2.9 `2026_12_13_000009_create_payments_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePaymentsTable extends Migration
{
    public function up()
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->string('gateway', 30)->default('midtrans');
            $table->string('gateway_order_id', 50)->unique('payments_gateway_order_id_unique');
            $table->string('snap_token')->nullable();
            $table->string('transaction_id', 100)->nullable();   // dari Midtrans
            $table->string('payment_type', 50)->nullable();      // bank_transfer, gopay, qris, dst.
            $table->unsignedBigInteger('gross_amount');
            $table->string('status', 20)->default('pending');
            // pending | settlement | capture | deny | cancel | expire | failure | refund
            $table->timestamp('transaction_time')->nullable();
            $table->timestamp('settled_at')->nullable();
            $table->timestamps();

            $table->index('order_id', 'payments_order_id_index');
            $table->foreign('order_id')->references('id')->on('orders')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('payments');
    }
}
```

### 2.10 `2026_12_13_000010_create_payment_notifications_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePaymentNotificationsTable extends Migration
{
    public function up()
    {
        Schema::create('payment_notifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('payment_id');
            $table->string('transaction_status', 20);
            $table->string('fraud_status', 20)->nullable();
            $table->json('payload');              // body webhook apa adanya
            $table->timestamp('created_at')->nullable(); // append-only: hanya created_at, tanpa updated_at

            $table->index(['payment_id', 'created_at'], 'payment_notifications_payment_created_index');
            $table->foreign('payment_id')->references('id')->on('payments')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('payment_notifications');
    }
}
```

---

## Task 3 — Buat Enum (PHP 7.4: class konstanta)

Buat tiga file berikut. Jangan memakai sintaks `enum` native — PHP di lingkungan ini 7.4.

### `app/Enums/UserRole.php`

```php
<?php

namespace App\Enums;

final class UserRole
{
    const ADMIN = 'admin';
    const CUSTOMER = 'customer';

    public static function all()
    {
        return [self::ADMIN, self::CUSTOMER];
    }
}
```

### `app/Enums/OrderStatus.php`

```php
<?php

namespace App\Enums;

final class OrderStatus
{
    const PENDING_PAYMENT = 'pending_payment';
    const PAID = 'paid';
    const PROCESSING = 'processing';
    const SHIPPED = 'shipped';
    const COMPLETED = 'completed';
    const CANCELLED = 'cancelled';
    const EXPIRED = 'expired';

    public static function all()
    {
        return [
            self::PENDING_PAYMENT,
            self::PAID,
            self::PROCESSING,
            self::SHIPPED,
            self::COMPLETED,
            self::CANCELLED,
            self::EXPIRED,
        ];
    }
}
```

### `app/Enums/PaymentStatus.php`

```php
<?php

namespace App\Enums;

final class PaymentStatus
{
    const PENDING = 'pending';
    const SETTLEMENT = 'settlement';
    const CAPTURE = 'capture';
    const DENY = 'deny';
    const CANCEL = 'cancel';
    const EXPIRE = 'expire';
    const FAILURE = 'failure';
    const REFUND = 'refund';

    public static function all()
    {
        return [
            self::PENDING,
            self::SETTLEMENT,
            self::CAPTURE,
            self::DENY,
            self::CANCEL,
            self::EXPIRE,
            self::FAILURE,
            self::REFUND,
        ];
    }
}
```

---

## Task 4 — Model + Relationship

Buat/ubah file di `app/Models/`. Semua model memakai `HasFactory` kecuali `PaymentNotification` (tidak wajib; tetap boleh memakai `HasFactory` — di sini tidak dipakai factory).

### 4.1 Ubah `app/Models/User.php`

```php
<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function addresses()
    {
        return $this->hasMany(Address::class);
    }

    public function cartItems()
    {
        return $this->hasMany(CartItem::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function isAdmin()
    {
        return $this->role === UserRole::ADMIN;
    }
}
```

> Penting: `role` dan `phone` WAJIB ditambahkan ke `$fillable` agar seeder dapat mengisinya.

### 4.2 `app/Models/Address.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Address extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'label',
        'recipient_name',
        'phone',
        'province',
        'city',
        'district',
        'postal_code',
        'address_line',
        'is_default',
    ];

    protected $casts = [
        'is_default' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
```

### 4.3 `app/Models/Category.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
    ];

    public function products()
    {
        return $this->hasMany(Product::class);
    }
}
```

### 4.4 `app/Models/Product.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'description',
        'price',
        'weight_gram',
        'is_active',
    ];

    protected $casts = [
        'price' => 'integer',
        'weight_gram' => 'integer',
        'is_active' => 'boolean',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class);
    }

    public function primaryImage()
    {
        return $this->hasOne(ProductImage::class)->where('is_primary', true)->orderBy('sort_order');
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
```

### 4.5 `app/Models/ProductVariant.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductVariant extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'sku',
        'size',
        'color',
        'stock',
        'is_active',
    ];

    protected $casts = [
        'stock' => 'integer',
        'is_active' => 'boolean',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function cartItems()
    {
        return $this->hasMany(CartItem::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }
}
```

### 4.6 `app/Models/ProductImage.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductImage extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'image_path',
        'is_primary',
        'sort_order',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
```

### 4.7 `app/Models/CartItem.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CartItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'product_variant_id',
        'quantity',
    ];

    protected $casts = [
        'quantity' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function productVariant()
    {
        return $this->belongsTo(ProductVariant::class);
    }
}
```

> Tidak ada relasi `product()` langsung di `CartItem`. Untuk mengambil produk, gunakan eager loading `with('productVariant.product')`.

### 4.8 `app/Models/Order.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_number',
        'user_id',
        'status',
        'subtotal',
        'shipping_cost',
        'total_amount',
        'recipient_name',
        'phone',
        'province',
        'city',
        'district',
        'postal_code',
        'address_line',
        'courier',
        'tracking_number',
        'notes',
        'expires_at',
        'paid_at',
        'shipped_at',
        'completed_at',
    ];

    protected $casts = [
        'subtotal' => 'integer',
        'shipping_cost' => 'integer',
        'total_amount' => 'integer',
        'expires_at' => 'datetime',
        'paid_at' => 'datetime',
        'shipped_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }
}
```

### 4.9 `app/Models/OrderItem.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'product_id',
        'product_variant_id',
        'product_name',
        'sku',
        'size',
        'color',
        'price',
        'quantity',
        'subtotal',
    ];

    protected $casts = [
        'price' => 'integer',
        'quantity' => 'integer',
        'subtotal' => 'integer',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function productVariant()
    {
        return $this->belongsTo(ProductVariant::class);
    }
}
```

### 4.10 `app/Models/Payment.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'gateway',
        'gateway_order_id',
        'snap_token',
        'transaction_id',
        'payment_type',
        'gross_amount',
        'status',
        'transaction_time',
        'settled_at',
    ];

    protected $casts = [
        'gross_amount' => 'integer',
        'transaction_time' => 'datetime',
        'settled_at' => 'datetime',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function notifications()
    {
        return $this->hasMany(PaymentNotification::class);
    }
}
```

### 4.11 `app/Models/PaymentNotification.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentNotification extends Model
{
    // Tabel append-only: hanya created_at, tanpa updated_at
    const UPDATED_AT = null;

    protected $fillable = [
        'payment_id',
        'transaction_status',
        'fraud_status',
        'payload',
    ];

    protected $casts = [
        'payload' => 'array',
    ];

    public function payment()
    {
        return $this->belongsTo(Payment::class);
    }
}
```

---

## Task 5 — Factory

Buat file di `database/factories/`. Factory ini dipakai seeder; jangan membuat factory untuk Order/Payment (belum dibutuhkan di Fase 1).

### 5.1 `database/factories/CategoryFactory.php`

```php
<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class CategoryFactory extends Factory
{
    protected $model = Category::class;

    public function definition()
    {
        $name = ucfirst($this->faker->unique()->words(2, true));

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => $this->faker->sentence(),
        ];
    }
}
```

### 5.2 `database/factories/ProductFactory.php`

```php
<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition()
    {
        $name = ucfirst($this->faker->unique()->words(3, true));

        return [
            'category_id' => Category::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => $this->faker->paragraph(),
            'price' => $this->faker->numberBetween(79, 499) * 1000,
            'weight_gram' => $this->faker->randomElement([200, 250, 300, 400, 500]),
            'is_active' => true,
        ];
    }
}
```

### 5.3 `database/factories/ProductVariantFactory.php`

```php
<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductVariantFactory extends Factory
{
    protected $model = ProductVariant::class;

    public function definition()
    {
        return [
            'product_id' => Product::factory(),
            'sku' => strtoupper($this->faker->unique()->bothify('SKU-####-???')),
            'size' => $this->faker->randomElement(['S', 'M', 'L', 'XL']),
            'color' => $this->faker->randomElement(['Hitam', 'Putih', 'Navy', 'Abu-Abu', 'Merah']),
            'stock' => $this->faker->numberBetween(0, 50),
            'is_active' => true,
        ];
    }
}
```

### 5.4 `database/factories/ProductImageFactory.php`

```php
<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductImageFactory extends Factory
{
    protected $model = ProductImage::class;

    public function definition()
    {
        return [
            'product_id' => Product::factory(),
            'image_path' => 'products/placeholder-' . $this->faker->numberBetween(1, 20) . '.jpg',
            'is_primary' => false,
            'sort_order' => 0,
        ];
    }
}
```

---

## Task 6 — Seeder

### 6.1 `database/seeders/AdminSeeder.php`

Membuat 1 admin dan 1 customer demo. Password keduanya: `password`.

```php
<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run()
    {
        User::create([
            'name' => 'Admin Toko',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'role' => UserRole::ADMIN,
            'phone' => '081200000001',
            'email_verified_at' => now(),
        ]);

        User::create([
            'name' => 'Customer Demo',
            'email' => 'customer@example.com',
            'password' => Hash::make('password'),
            'role' => UserRole::CUSTOMER,
            'phone' => '081200000002',
            'email_verified_at' => now(),
        ]);
    }
}
```

### 6.2 `database/seeders/CategorySeeder.php`

```php
<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run()
    {
        $categories = [
            ['name' => 'Kaos', 'slug' => 'kaos', 'description' => 'Kaos untuk pria dan wanita.'],
            ['name' => 'Kemeja', 'slug' => 'kemeja', 'description' => 'Kemeja formal dan kasual.'],
            ['name' => 'Celana', 'slug' => 'celana', 'description' => 'Celana panjang dan jogger.'],
            ['name' => 'Jaket', 'slug' => 'jaket', 'description' => 'Jaket dan outerwear.'],
            ['name' => 'Aksesoris', 'slug' => 'aksesoris', 'description' => 'Pelengkap gaya sehari-hari.'],
        ];

        foreach ($categories as $category) {
            Category::firstOrCreate(
                ['slug' => $category['slug']],
                $category
            );
        }
    }
}
```

### 6.3 `database/seeders/ProductSeeder.php`

Membuat 20 produk (4 per kategori) dengan gambar dan varian. Produk aksesoris memakai satu varian `All Size`.

```php
<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    public function run()
    {
        $catalog = [
            'kaos' => [
                'Kaos Polos Hitam',
                'Kaos Basic Putih',
                'Kaos Oversize Navy',
                'Kaos Motif Garis',
            ],
            'kemeja' => [
                'Kemeja Flanel Kotak',
                'Kemeja Oxford Putih',
                'Kemeja Linen Pantai',
                'Kemeja Formal Slim',
            ],
            'celana' => [
                'Celana Chino Krem',
                'Celana Jeans Slim',
                'Celana Jogger Hitam',
                'Celana Kargo Army',
            ],
            'jaket' => [
                'Jaket Denim Biru',
                'Jaket Bomber Hitam',
                'Jaket Hoodie Abu',
                'Jaket Varsity Navy',
            ],
            'aksesoris' => [
                'Topi Baseball',
                'Sabuk Kulit',
                'Kaos Kaki Sport',
                'Tas Tote Kanvas',
            ],
        ];

        $priceByCategory = [
            'kaos' => 99000,
            'kemeja' => 199000,
            'celana' => 249000,
            'jaket' => 299000,
            'aksesoris' => 79000,
        ];

        $sizes = ['S', 'M', 'L', 'XL'];
        $colors = ['Hitam', 'Putih', 'Navy', 'Abu-Abu'];

        foreach ($catalog as $categorySlug => $productNames) {
            $category = Category::where('slug', $categorySlug)->firstOrFail();

            foreach ($productNames as $name) {
                $slug = Str::slug($name);

                $product = Product::create([
                    'category_id' => $category->id,
                    'name' => $name,
                    'slug' => $slug,
                    'description' => 'Produk contoh untuk katalog ' . $name . '.',
                    'price' => $priceByCategory[$categorySlug],
                    'weight_gram' => 250,
                    'is_active' => true,
                ]);

                $product->images()->create([
                    'image_path' => 'products/' . $slug . '-1.jpg',
                    'is_primary' => true,
                    'sort_order' => 0,
                ]);
                $product->images()->create([
                    'image_path' => 'products/' . $slug . '-2.jpg',
                    'is_primary' => false,
                    'sort_order' => 1,
                ]);

                if ($categorySlug === 'aksesoris') {
                    $product->variants()->create([
                        'sku' => sprintf('SKU-%03d-ALL', $product->id),
                        'size' => 'All Size',
                        'color' => 'Hitam',
                        'stock' => rand(5, 40),
                        'is_active' => true,
                    ]);
                    continue;
                }

                foreach ($sizes as $index => $size) {
                    $product->variants()->create([
                        'sku' => sprintf('SKU-%03d-%s', $product->id, $size),
                        'size' => $size,
                        'color' => $colors[$index % count($colors)],
                        'stock' => rand(5, 40),
                        'is_active' => true,
                    ]);
                }
            }
        }
    }
}
```

### 6.4 Ubah `database/seeders/DatabaseSeeder.php`

```php
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $this->call([
            AdminSeeder::class,
            CategorySeeder::class,
            ProductSeeder::class,
        ]);
    }
}
```

---

## Task 7 — Jalankan migrasi + seeder

Di PowerShell, jalankan satu per satu (PowerShell 5.1 tidak mendukung `&&`):

```powershell
php artisan config:clear
php artisan migrate:fresh --seed
```

**Hasil yang diharapkan:** semua 14 migration berjalan (`users` + 10 tabel baru + 3 bawaan Laravel), seeder selesai tanpa error.

**Jika muncul error**, lihat bagian Troubleshooting di bawah. Jangan mengakali dengan mengubah urutan/struktur tanpa memahami penyebabnya.

---

## Task 8 — Verifikasi

### 8.1 Cek jumlah data

```powershell
php artisan tinker
```

Lalu jalankan perintah berikut di dalam tinker (satu per satu), perhatikan hasil yang diharapkan:

```php
App\Models\User::count();            // 2
App\Models\Category::count();        // 5
App\Models\Product::count();         // 20
App\Models\ProductVariant::count();  // 68 (16 produk x 4 varian + 4 produk aksesoris x 1)
App\Models\ProductImage::count();    // 40
```

### 8.2 Cek relasi (WAJIB pakai eager loading — `preventLazyLoading` aktif)

```php
$product = App\Models\Product::with('category', 'variants', 'images')->first();
$product->category->name;
$product->variants->count();
$product->images->count();
$product->primaryImage->image_path;

$order = new App\Models\Order();
$order->items()->getRelated()->newQuery()->count(); // 0 (belum ada data order)

App\Models\User::with(['addresses', 'cartItems', 'orders'])->get();
```

Jika muncul error lazy loading (`Attempted to lazy load ...`), berarti Anda lupa `with(...)` — itu bukan bug, itu pencegahan N+1 bekerja.

### 8.3 Cek index tabel `orders`

```php
DB::select('SHOW INDEX FROM orders');
```

**Wajib ada 4 index non-unik** dengan nama:
- `orders_user_created_index`
- `orders_status_created_index`
- `orders_status_expires_index`
- `orders_paid_at_index`

Ditambah `PRIMARY` dan `orders_order_number_unique`. Jika nama berbeda atau jumlahnya kurang, perbaiki migration di Task 2.7 lalu jalankan ulang `php artisan migrate:fresh --seed`.

### 8.4 Cek foreign key (opsional)

```php
DB::select("SELECT TABLE_NAME, COLUMN_NAME, CONSTRAINT_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = 'toko_baju' AND REFERENCED_TABLE_NAME IS NOT NULL");
```

### 8.5 Keluar dari tinker

```php
exit
```

---

## Task 9 — Commit

Jalankan satu per satu di PowerShell:

```powershell
git add database/migrations
git add database/factories
git add database/seeders
git add app/Enums
git add app/Models
git commit -m "feat: database schema, enums, models, factories, and seeders"
```

---

## Checklist Eksekusi Fase 1

- [ ] Task 1: kolom `role` (string 20, default `customer`) & `phone` (string 20, nullable) ditambahkan ke migration `users`
- [ ] Task 2: 10 migration dibuat berurutan: addresses → categories → products → product_variants → product_images → cart_items → orders → order_items → payments → payment_notifications
- [ ] Task 3: Enum `UserRole`, `OrderStatus`, `PaymentStatus` dibuat (class konstanta, PHP 7.4)
- [ ] Task 4: 11 model + relasi `hasMany`/`belongsTo` sesuai `PLANNING.md` 3.2 dibuat
- [ ] Task 5: factory Category, Product, ProductVariant, ProductImage dibuat
- [ ] Task 6: seeder Admin (admin + customer), Category (5), Product (20 + varian + gambar) dibuat; DatabaseSeeder memanggil semuanya
- [ ] Task 7: `php artisan migrate:fresh --seed` berhasil tanpa error
- [ ] Task 8: verifikasi tinker lulus; `SHOW INDEX FROM orders` menampilkan 4 index non-unik yang benar
- [ ] Task 9: commit berhasil
- [ ] **DoD tercapai**

---

## Troubleshooting

| Gejala | Penyebab umum | Solusi |
|--------|---------------|--------|
| `SQLSTATE[HY000] [1045] Access denied` | kredensial `.env` salah | cek `DB_USERNAME`/`DB_PASSWORD` di `.env`, lalu `php artisan config:clear` |
| `errno: 150 "Foreign key constraint is incorrectly formed"` | urutan migration salah, tipe kolom tidak sama (`unsignedBigInteger` vs `bigint`), atau tabel induk belum ada | pastikan nama file migration dan urutan timestamp persis seperti di dokumen; cek tipe kolom FK = `unsignedBigInteger` |
| `Duplicate entry` saat seed | seeder dijalankan dua kali tanpa fresh | pakai `php artisan migrate:fresh --seed` |
| `Class "App\Enums\..." not found` | namespace/typo nama file | cek `namespace App\Enums;` dan nama class; jalankan `composer dump-autoload` |
| Error `Attempted to lazy load ...` di tinker | `preventLazyLoading` aktif (memang disengaja) | gunakan `with('relasi')` |
| `SHOW INDEX` menampilkan index satu kolom | membuat index per kolom | hapus dan buat ulang index komposit sesuai Task 2 |
| Migration `users` sudah pernah jalan | database tidak kosong | jangan edit migration lama; buat migration `add_role_and_phone_to_users_table` (Task 1, Catatan B) |

---

## Larangan Selama Fase 1

- Jangan menjalankan SQL dari `PLANNING.md` 3.4 langsung ke MySQL. Semua lewat migration.
- Jangan menambah tabel/kolom/index di luar dokumen ini.
- Jangan mengubah kolom `products.price` menjadi per-varian (harga tetap satu per produk).
- Jangan memecah `size`/`color` menjadi tabel terpisah (`sizes`/`colors`).
- Jangan menambah package baru (mis. enum package) — gunakan class konstanta.
- Jangan mengubah file migration lama yang sudah dijalankan; perubahan schema berikutnya selalu lewat migration baru.

---

## Struktur Akhir yang Diharapkan

```
app/
├── Enums/
│   ├── OrderStatus.php
│   ├── PaymentStatus.php
│   └── UserRole.php
├── Models/
│   ├── Address.php
│   ├── CartItem.php
│   ├── Category.php
│   ├── Order.php
│   ├── OrderItem.php
│   ├── Payment.php
│   ├── PaymentNotification.php
│   ├── Product.php
│   ├── ProductImage.php
│   ├── ProductVariant.php
│   └── User.php
database/
├── factories/
│   ├── CategoryFactory.php
│   ├── ProductFactory.php
│   ├── ProductImageFactory.php
│   ├── ProductVariantFactory.php
│   └── UserFactory.php
├── migrations/
│   ├── 2014_10_12_000000_create_users_table.php
│   ├── 2026_12_13_000001_create_addresses_table.php
│   ├── 2026_12_13_000002_create_categories_table.php
│   ├── 2026_12_13_000003_create_products_table.php
│   ├── 2026_12_13_000004_create_product_variants_table.php
│   ├── 2026_12_13_000005_create_product_images_table.php
│   ├── 2026_12_13_000006_create_cart_items_table.php
│   ├── 2026_12_13_000007_create_orders_table.php
│   ├── 2026_12_13_000008_create_order_items_table.php
│   ├── 2026_12_13_000009_create_payments_table.php
│   └── 2026_12_13_000010_create_payment_notifications_table.php
└── seeders/
    ├── AdminSeeder.php
    ├── CategorySeeder.php
    ├── DatabaseSeeder.php
    └── ProductSeeder.php
```

---

**Lokasi dokumen:** `/plans/FASE-1-DATABASE.md`

Setelah DoD terpenuhi, lanjut ke **Fase 2: Autentikasi & Role** sesuai `PLANNING.md`.
