# FASE 6: Checkout & Order — Toko Baju Online

Sumber: `plans/PLANNING.md` (versi 2), bagian 3.4 (skema `orders`, `order_items`, `payments`), 3.5 (aturan stok atomik & order number), 4.1 (route customer), 5 (alur checkout), 6 (struktur kode), 8 (keamanan), dan Roadmap Fase 6.

Dokumen ini adalah panduan eksekusi bertahap untuk **junior programmer** dan **model agent AI**. Kerjakan satu task per satu waktu, berurutan. Jangan menambah fitur di luar dokumen ini tanpa konfirmasi.

---

## Tujuan Fase 6

Customer yang sudah login dapat menyelesaikan pembelian **tanpa payment gateway** (Midtrans baru di Fase 7):

1. Mengelola alamat pengiriman (CRUD + satu alamat default).
2. Membuka halaman checkout berisi ringkasan keranjang, pilihan alamat, dan ongkir flat dari `config/shop.php`.
3. Membuat pesanan lewat `CheckoutService` dalam **satu DB transaction**: stok dikurangi dengan UPDATE atomik, order + order_items (snapshot) dibuat, payment `pending` dibuat, cart dikosongkan.
4. Melihat daftar & detail pesanan miliknya sendiri (`with('items')`).
5. Membatalkan pesanan yang masih `pending_payment`; stok dikembalikan di dalam transaction.

## Definisi Selesai (DoD)

DoD dari `PLANNING.md`:

- [ ] Dua checkout bersamaan pada stok 1 → hanya satu yang berhasil, stok tidak pernah minus (dibuktikan dengan test).

DoD tambahan yang harus dibuktikan test:

- [ ] Stok berkurang dengan `UPDATE ... WHERE stock >= qty` (bukan baca-lalu-tulis); item diproses urut `product_variant_id` naik.
- [ ] Jika salah satu item gagal, **seluruh** transaction rollback: tidak ada order/payment, stok item lain tidak berubah, cart tetap utuh.
- [ ] `orders` menyimpan snapshot alamat; `order_items` menyimpan snapshot nama/SKU/ukuran/warna/harga sehingga riwayat tidak berubah walau produk/alamat diubah.
- [ ] `order_number` berformat `INV-YYYYMMDD-XXXXXX` dan unik; `expires_at` = dibuat + 24 jam; payment `pending` dengan `gross_amount` = `total_amount`.
- [ ] Cart milik user terhapus setelah checkout sukses; badge navbar kembali 0.
- [ ] Customer tidak bisa melihat/membatalkan alamat/order milik user lain (404).
- [ ] Order hanya bisa dibatalkan saat `pending_payment`; pembatalan mengembalikan stok tepat satu kali.
- [ ] Seluruh tes otomatis hijau, total **124 tes** (94 tes lama + 30 tes baru).

---

## Prasyarat

- Fase 0–5 selesai (commit terakhir `829607a`): 94 tes hijau, `CartService`, `OutOfStockException`, dan route keranjang tersedia.
- Database `toko_baju` ter-seed; akun `customer@example.com` / `password` siap.
- `phpunit.xml` memakai SQLite in-memory + `CACHE_DRIVER=array`. **Jangan** diubah.

---

## Catatan Lingkungan (WAJIB DIBACA)

| Topik | Laravel 9+/terbaru | Di proyek ini |
|-------|--------------------|---------------|
| Aset frontend | `@vite([...])` | **Tidak ada Vite.** Pipeline aset rusak sampai **Fase 9**. Jangan menambah `@vite`/`mix()`. |
| Interaksi UI | Alpine/JS | Server-side form POST/PUT/DELETE biasa. Satu-satunya JS inline: `confirm()`. |
| Nullsafe `?->` | Tersedia | **Tidak tersedia di PHP 7.4.** Pakai `? :` / `if`. |
| `str_contains()` | PHP 8 | Tidak ada. Di tes gunakan `Str::contains()`. |
| Enum | Native PHP 8.1 | `App\Enums\*` hanyalah **class konstanta** (bukan native enum). Simpan string di DB, bandingkan dengan konstanta. Jangan cast `status` ke class enum. |
| `@checked` / `@selected` | Blade 9 | Tidak tersedia. Pakai `@if (...) checked @endif`. |
| Konkurensi | — | Tes berjalan **sekuensial** di SQLite in-memory. Jaminan "dua checkout bersamaan" datang dari UPDATE atomik di MySQL; tes mensimulasikan hasil akhir balapan. |
| Route param alamat | — | Jangan type-hint `int $address` (nilai non-angka memicu TypeError 500). Terima string lalu `findOrFail`. |

**Fakta skema & model yang mengikat Fase 6:**

| Sumber | Yang dipakai |
|--------|--------------|
| `addresses` | `user_id`, `label` (50), `recipient_name`, `phone` (20), `province` (100), `city` (100), `district` (100, nullable), `postal_code` (10), `address_line` TEXT, `is_default` bool default false |
| `orders` | `order_number` (25, unique), `user_id`, `status` (default `pending_payment`), `subtotal`, `shipping_cost`, `total_amount`, snapshot alamat (`recipient_name`, `phone`, `province`, `city`, `district` nullable, `postal_code`, `address_line`), `expires_at`, `paid_at`, `shipped_at`, `completed_at` |
| `order_items` | `order_id`, `product_id`, `product_variant_id`, snapshot `product_name`, `sku`, `size`, `color`, `price`, `quantity`, `subtotal`; FK produk & varian **RESTRICT** |
| `payments` | `order_id`, `gateway` (default `midtrans`), `gateway_order_id` (50, unique), `snap_token` nullable, `gross_amount`, `status` (default `pending`), `transaction_time`, `settled_at` |
| `App\Enums\OrderStatus` | `PENDING_PAYMENT`, `PAID`, `PROCESSING`, `SHIPPED`, `COMPLETED`, `CANCELLED`, `EXPIRED` |
| `App\Enums\PaymentStatus` | `PENDING`, `SETTLEMENT`, `CAPTURE`, `DENY`, `CANCEL`, `EXPIRE`, `FAILURE`, `REFUND` |
| `Order` model | fillable semua kolom orders; casts uang integer + tanggal datetime; relasi `user()`, `items()`, `payments()` |
| `User` model | relasi `addresses()`, `cartItems()`, `orders()` |
| `Product` | `price` integer Rupiah utuh; `is_active`; **SoftDeletes** |
| `ProductVariant` | `stock` integer; `is_active`; relasi `product()`; **tidak** soft delete |
| `CartService` | `itemsFor(int $userId)` eager load `variant.product`; `total(Collection $items)` |
| `OutOfStockException` | sudah ada di `app/Exceptions/OutOfStockException.php` |

**Jebakan yang wajib diingat:**

1. **Jangan** baca stok lalu simpan (`$variant->stock -= $qty; save()`). Wajib `decrement` dengan guard `where('stock', '>=', $qty)`; affected `0` = gagal.
2. Proses item **diurutkan `product_variant_id` naik** (checkout & pembatalan) agar dua transaksi tidak deadlock.
3. Semua langkah checkout ada di **satu `DB::transaction`**. Exception apa pun membatalkan seluruhnya (stok, order, payment, cart).
4. Snapshot alamat & produk disalin saat checkout. Jangan join ke `products`/`addresses` untuk menampilkan riwayat.
5. Produk bisa di-soft-delete / dinonaktifkan / stoknya turun setelah masuk keranjang. Checkout **wajib** menolak item yang varian/produknya tidak tersedia; jangan sampai fatal error karena `$variant->product` bernilai `null`.
6. `order_number` dicek unik sebelum simpan; unique index DB adalah pengaman terakhir.
7. `gateway_order_id` = `{order_number}-{unix_timestamp}` (±30 karakter, batas Midtrans 50). `snap_token` **null** di fase ini (Fase 7).
8. Pembatalan harus idempotent: cek status di baris yang dikunci (`lockForUpdate`), hanya `pending_payment` yang boleh; jangan mengembalikan stok dua kali.
9. Item milik user lain → **404** (jangan 403) agar tidak membocorkan data. Konsisten dengan Fase 5.
10. Jangan memakai `@checked`, `?->`, atau native enum. Jangan menambah Midtrans, webhook, Snap token, command expire, atau halaman admin order — itu Fase 7/8.
11. Payment dibuat `pending` tanpa memanggil gateway. Jangan mengubah status payment saat customer membatalkan order di fase ini (status payment milik alur Midtrans Fase 7; order berstatus `cancelled` sudah final).
12. Tes konkurensi di SQLite tidak benar-benar paralel. Tes membuktikan: checkout pertama sukses, checkout kedua ditolak, stok berhenti di 0, bukan minus.

---

## Keputusan Desain (dan alternatif yang ditolak)

1. **`CheckoutService` + `DB::transaction`**, bukan logika di controller. Alasan: `PLANNING.md` bagian 6 mewajibkan service; controller tipis; aturan stok/snapshot mudah diuji. *Ditolak:* semua di controller — sulit dipakai ulang dan rawan lupa transaction.
2. **UPDATE atomik `stock >= qty` + urut `product_variant_id`**, bukan `lockForUpdate` baca-lalu-tulis. Alasan: diwajibkan `PLANNING.md` 3.5 poin 3; lebih sedikit lock; urutan mencegah deadlock. *Ditolak:* lock baris semua varian lebih dulu — menambah kompleksitas tanpa manfaat di MySQL InnoDB untuk kasus ini.
3. **`OrderService::cancel()`** terpisah, bukan di controller. Alasan: pengembalian stok + cek status akan dipakai ulang oleh command `orders:expire` di Fase 7. *Ditolak:* controller langsung — duplikasi logika nanti.
4. **Default alamat lewat checkbox form** (`is_default`), alamat pertama otomatis default, dan saat default dihapus alamat terbaru dipromosikan. *Ditolak:* route terpisah "jadikan default" — menambah satu form/route tanpa manfaat; *ditolak:* selalu memilih alamat terbaru — tidak menghormati pilihan customer.
5. **Kepemilikan lewat query ter-scope** (`$user->addresses()->findOrFail(...)`, `$user->orders()->...->firstOrFail()`) → 404, bukan Policy. Alasan: konsisten dengan Fase 5, sederhana, tidak membocorkan keberadaan data. *Ditolak:* Policy sekarang — bisa ditambahkan saat hardening Fase 9.
6. **Checkout tanpa Midtrans**: `POST /checkout` hanya membuat order + payment pending dan redirect ke detail pesanan. Tombol "Bayar" dan Snap token masuk Fase 7. *Ditolak:* memanggil Snap sekarang — dependensi & konfigurasi belum ada.
7. **Ongkir & batas bayar di config**: `config('shop.flat_shipping_cost')` (default Rp 20.000) dan `config('shop.payment_expiry_hours')` (default 24). Diuji dengan `config([...])` agar tidak bergantung nilai produksi.

---

## Peta File yang Dibuat/Diubah

| Aksi | File |
|------|------|
| Buat | `config/shop.php` |
| Buat | `app/Exceptions/EmptyCartException.php` |
| Buat | `app/Exceptions/InvalidOrderStatusException.php` |
| Ubah | `app/Enums/OrderStatus.php` (tambah `label()`) |
| Ubah | `app/Models/Order.php` (tambah `isPendingPayment()`, `getStatusLabelAttribute()`) |
| Buat | `database/factories/AddressFactory.php` |
| Buat | `app/Http/Requests/AddressRequest.php` |
| Buat | `app/Http/Requests/StoreCheckoutRequest.php` |
| Buat | `app/Http/Controllers/AddressController.php` |
| Buat | `app/Http/Controllers/CheckoutController.php` |
| Buat | `app/Http/Controllers/OrderController.php` |
| Buat | `app/Services/CheckoutService.php` |
| Buat | `app/Services/OrderService.php` |
| Ubah | `routes/web.php` (route alamat, checkout, order) |
| Buat | `resources/views/addresses/index.blade.php` |
| Buat | `resources/views/addresses/create.blade.php` |
| Buat | `resources/views/addresses/edit.blade.php` |
| Buat | `resources/views/addresses/_form.blade.php` |
| Buat | `resources/views/checkout/index.blade.php` |
| Buat | `resources/views/orders/index.blade.php` |
| Buat | `resources/views/orders/show.blade.php` |
| Ubah | `resources/views/cart/index.blade.php` (tombol "Lanjut ke Checkout") |
| Ubah | `resources/views/layouts/shop.blade.php` (link "Pesanan") |
| Buat | `tests/Feature/AddressTest.php` |
| Buat | `tests/Feature/CheckoutTest.php` |
| Buat | `tests/Feature/OrderTest.php` |

---

## Task 1 — Konfigurasi, exception, enum, model, factory

### 1.1 Buat `config/shop.php`

```php
<?php

return [
    // Ongkir flat untuk semua pesanan (Rupiah utuh).
    'flat_shipping_cost' => (int) env('SHOP_FLAT_SHIPPING_COST', 20000),

    // Batas waktu pembayaran sejak order dibuat.
    'payment_expiry_hours' => (int) env('SHOP_PAYMENT_EXPIRY_HOURS', 24),
];
```

### 1.2 Buat `app/Exceptions/EmptyCartException.php`

```php
<?php

namespace App\Exceptions;

class EmptyCartException extends \RuntimeException
{
}
```

### 1.3 Buat `app/Exceptions/InvalidOrderStatusException.php`

```php
<?php

namespace App\Exceptions;

class InvalidOrderStatusException extends \RuntimeException
{
}
```

### 1.4 Ubah `app/Enums/OrderStatus.php`

Tambahkan label Bahasa Indonesia. File lengkap:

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

    public static function label(string $status): string
    {
        $labels = [
            self::PENDING_PAYMENT => 'Menunggu Pembayaran',
            self::PAID => 'Dibayar',
            self::PROCESSING => 'Diproses',
            self::SHIPPED => 'Dikirim',
            self::COMPLETED => 'Selesai',
            self::CANCELLED => 'Dibatalkan',
            self::EXPIRED => 'Kedaluwarsa',
        ];

        return $labels[$status] ?? $status;
    }
}
```

### 1.5 Ubah `app/Models/Order.php`

Tambahkan import `OrderStatus`, method `isPendingPayment()`, dan accessor `status_label`. File lengkap:

```php
<?php

namespace App\Models;

use App\Enums\OrderStatus;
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

    public function isPendingPayment(): bool
    {
        return $this->status === OrderStatus::PENDING_PAYMENT;
    }

    public function getStatusLabelAttribute(): string
    {
        return OrderStatus::label($this->status);
    }
}
```

### 1.6 Buat `database/factories/AddressFactory.php`

Dipakai oleh tes. Jangan mengubah factory lain.

```php
<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class AddressFactory extends Factory
{
    public function definition()
    {
        return [
            'user_id' => User::factory(),
            'label' => $this->faker->randomElement(['Rumah', 'Kantor']),
            'recipient_name' => $this->faker->name(),
            'phone' => '08'.$this->faker->numerify('##########'),
            'province' => 'Jawa Tengah',
            'city' => 'Semarang',
            'district' => $this->faker->randomElement(['Banyumanik', 'Tembalang']),
            'postal_code' => '5026'.$this->faker->randomDigit(),
            'address_line' => $this->faker->streetAddress(),
            'is_default' => false,
        ];
    }
}
```

## Task 2 — CRUD alamat customer

### 2.1 Buat `app/Http/Requests/AddressRequest.php`

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AddressRequest extends FormRequest
{
    public function authorize()
    {
        return $this->user() !== null;
    }

    public function rules()
    {
        return [
            'label' => ['required', 'string', 'max:50'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'province' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['required', 'string', 'max:10'],
            'address_line' => ['required', 'string'],
            'is_default' => ['nullable', 'boolean'],
        ];
    }
}
```

### 2.2 Buat `app/Http/Controllers/AddressController.php`

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddressRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AddressController extends Controller
{
    public function index(Request $request)
    {
        $addresses = $request->user()->addresses()
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();

        return view('addresses.index', compact('addresses'));
    }

    public function create()
    {
        return view('addresses.create');
    }

    public function store(AddressRequest $request)
    {
        $user = $request->user();
        $data = $request->validated();

        DB::transaction(function () use ($user, $data) {
            $isDefault = (bool) ($data['is_default'] ?? false);

            // Alamat pertama otomatis menjadi default.
            if (! $user->addresses()->exists()) {
                $isDefault = true;
            }

            if ($isDefault) {
                $user->addresses()->update(['is_default' => false]);
            }

            $user->addresses()->create($this->payload($data, $isDefault));
        });

        return redirect()->route('addresses.index')->with('success', 'Alamat berhasil ditambahkan.');
    }

    public function edit(Request $request, $address)
    {
        $model = $request->user()->addresses()->findOrFail($address);

        return view('addresses.edit', ['address' => $model]);
    }

    public function update(AddressRequest $request, $address)
    {
        $user = $request->user();
        $model = $user->addresses()->findOrFail($address);
        $data = $request->validated();
        $isDefault = (bool) ($data['is_default'] ?? false);

        DB::transaction(function () use ($user, $model, $data, $isDefault) {
            if ($isDefault) {
                $user->addresses()
                    ->where('id', '!=', $model->id)
                    ->update(['is_default' => false]);
            }

            $model->update($this->payload($data, $isDefault));
        });

        return redirect()->route('addresses.index')->with('success', 'Alamat berhasil diperbarui.');
    }

    public function destroy(Request $request, $address)
    {
        $user = $request->user();
        $model = $user->addresses()->findOrFail($address);

        DB::transaction(function () use ($user, $model) {
            $wasDefault = $model->is_default;
            $model->delete();

            // Jaga agar tetap ada satu default bila alamat default dihapus.
            if ($wasDefault) {
                $newest = $user->addresses()->latest('id')->first();
                if ($newest !== null) {
                    $newest->update(['is_default' => true]);
                }
            }
        });

        return redirect()->route('addresses.index')->with('success', 'Alamat berhasil dihapus.');
    }

    private function payload(array $data, bool $isDefault): array
    {
        return [
            'label' => $data['label'],
            'recipient_name' => $data['recipient_name'],
            'phone' => $data['phone'],
            'province' => $data['province'],
            'city' => $data['city'],
            'district' => $data['district'] ?? null,
            'postal_code' => $data['postal_code'],
            'address_line' => $data['address_line'],
            'is_default' => $isDefault,
        ];
    }
}
```

### 2.3 Ubah `routes/web.php`

Tambahkan import dan route Fase 6 di dalam grup `auth` yang sudah ada. File lengkap:

```php
<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ProductImageController;
use App\Http\Controllers\Admin\ProductVariantController;
use App\Http\Controllers\AddressController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController as ShopProductController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Area publik / customer
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/products', [ShopProductController::class, 'index'])->name('products.index');
Route::get('/products/{slug}', [ShopProductController::class, 'show'])->name('products.show');

// Area customer yang wajib login
Route::middleware('auth')->group(function () {
    // Keranjang (tidak ada keranjang guest)
    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart/items', [CartController::class, 'store'])->name('cart.store');
    Route::patch('/cart/items/{item}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/cart/items/{item}', [CartController::class, 'destroy'])->name('cart.destroy');

    // Alamat pengiriman
    Route::resource('addresses', AddressController::class)->except(['show']);

    // Checkout & pesanan
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order_number}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order_number}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
});

// Breeze dashboard: arahkan sesuai role (sementara; digantikan fase katalog/admin)
Route::get('/dashboard', function () {
    return auth()->user()->isAdmin()
        ? redirect('/admin')
        : redirect('/');
})->middleware(['auth'])->name('dashboard');

// Area admin: SEMUA route di bawah prefix /admin wajib login + admin
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'admin'])
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        Route::resource('categories', CategoryController::class)->except(['show']);
        Route::resource('products', AdminProductController::class)->except(['show']);

        Route::post('products/{product}/variants', [ProductVariantController::class, 'store'])
            ->name('products.variants.store');
        Route::get('products/{product}/variants/{variant}/edit', [ProductVariantController::class, 'edit'])
            ->name('products.variants.edit');
        Route::patch('products/{product}/variants/{variant}', [ProductVariantController::class, 'update'])
            ->name('products.variants.update');
        Route::delete('products/{product}/variants/{variant}', [ProductVariantController::class, 'destroy'])
            ->name('products.variants.destroy');

        Route::post('products/{product}/images', [ProductImageController::class, 'store'])
            ->name('products.images.store');
        Route::patch('products/{product}/images/{image}/primary', [ProductImageController::class, 'setPrimary'])
            ->name('products.images.primary');
        Route::delete('products/{product}/images/{image}', [ProductImageController::class, 'destroy'])
            ->name('products.images.destroy');
    });

require __DIR__.'/auth.php';
```

**Catatan:** `CheckoutController` dan `OrderController` baru dibuat di Task 3–4. Route sudah didefinisikan sekarang agar file final; jangan jalankan `php artisan route:list` sebelum Task 4 selesai.

### 2.4 Buat `resources/views/addresses/index.blade.php`

```blade
@extends('layouts.shop')

@section('title', 'Alamat Pengiriman — Toko Baju Online')

@section('content')
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">Alamat Pengiriman</h1>
        <a href="{{ route('addresses.create') }}"
           class="rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
            Tambah Alamat
        </a>
    </div>

    @if ($addresses->isEmpty())
        <div class="mt-6 rounded-lg bg-white p-8 text-center shadow-sm">
            <p class="text-gray-600">Belum ada alamat tersimpan.</p>
            <a href="{{ route('addresses.create') }}"
               class="mt-4 inline-block rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
                Tambah Alamat Pertama
            </a>
        </div>
    @else
        <div class="mt-6 space-y-3">
            @foreach ($addresses as $address)
                <div class="rounded-lg bg-white p-4 shadow-sm">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <p class="font-semibold text-gray-900">
                                {{ $address->label }}
                                @if ($address->is_default)
                                    <span class="ml-1 rounded bg-green-100 px-2 py-0.5 text-xs font-medium text-green-800">Default</span>
                                @endif
                            </p>
                            <p class="mt-1 text-sm text-gray-600">
                                {{ $address->recipient_name }} · {{ $address->phone }}
                            </p>
                            <p class="mt-1 text-sm text-gray-600">
                                {{ $address->address_line }},
                                {{ $address->district ? $address->district.', ' : '' }}{{ $address->city }},
                                {{ $address->province }} {{ $address->postal_code }}
                            </p>
                        </div>

                        <div class="flex items-center gap-3 text-sm">
                            <a href="{{ route('addresses.edit', $address) }}" class="text-indigo-600 hover:text-indigo-900">
                                Edit
                            </a>
                            <form method="POST" action="{{ route('addresses.destroy', $address) }}"
                                  onsubmit="return confirm('Hapus alamat ini?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-600 hover:text-red-900">Hapus</button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <div class="mt-6">
        <a href="{{ route('checkout.index') }}" class="text-sm text-indigo-600 hover:text-indigo-900">
            Kembali ke Checkout
        </a>
    </div>
@endsection
```

### 2.5 Buat `resources/views/addresses/_form.blade.php`

Partial ini dipakai form create & edit. `$address` boleh tidak ada (halaman create).

```blade
<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
    <div>
        <label for="label" class="block text-sm font-medium text-gray-700">Label</label>
        <input id="label" type="text" name="label" value="{{ old('label', $address->label ?? '') }}"
               placeholder="Rumah / Kantor"
               class="mt-1 w-full rounded-md border-gray-300 shadow-sm">
    </div>

    <div>
        <label for="recipient_name" class="block text-sm font-medium text-gray-700">Nama Penerima</label>
        <input id="recipient_name" type="text" name="recipient_name" value="{{ old('recipient_name', $address->recipient_name ?? '') }}"
               class="mt-1 w-full rounded-md border-gray-300 shadow-sm">
    </div>

    <div>
        <label for="phone" class="block text-sm font-medium text-gray-700">Telepon</label>
        <input id="phone" type="text" name="phone" value="{{ old('phone', $address->phone ?? '') }}"
               class="mt-1 w-full rounded-md border-gray-300 shadow-sm">
    </div>

    <div>
        <label for="postal_code" class="block text-sm font-medium text-gray-700">Kode Pos</label>
        <input id="postal_code" type="text" name="postal_code" value="{{ old('postal_code', $address->postal_code ?? '') }}"
               class="mt-1 w-full rounded-md border-gray-300 shadow-sm">
    </div>

    <div>
        <label for="province" class="block text-sm font-medium text-gray-700">Provinsi</label>
        <input id="province" type="text" name="province" value="{{ old('province', $address->province ?? '') }}"
               class="mt-1 w-full rounded-md border-gray-300 shadow-sm">
    </div>

    <div>
        <label for="city" class="block text-sm font-medium text-gray-700">Kota / Kabupaten</label>
        <input id="city" type="text" name="city" value="{{ old('city', $address->city ?? '') }}"
               class="mt-1 w-full rounded-md border-gray-300 shadow-sm">
    </div>

    <div>
        <label for="district" class="block text-sm font-medium text-gray-700">Kecamatan (opsional)</label>
        <input id="district" type="text" name="district" value="{{ old('district', $address->district ?? '') }}"
               class="mt-1 w-full rounded-md border-gray-300 shadow-sm">
    </div>

    <div class="sm:col-span-2">
        <label for="address_line" class="block text-sm font-medium text-gray-700">Alamat Lengkap</label>
        <textarea id="address_line" name="address_line" rows="3"
                  class="mt-1 w-full rounded-md border-gray-300 shadow-sm">{{ old('address_line', $address->address_line ?? '') }}</textarea>
    </div>

    <div class="sm:col-span-2">
        <label class="flex items-center gap-2 text-sm text-gray-700">
            <input type="checkbox" name="is_default" value="1"
                   @if (old('is_default', $address->is_default ?? false)) checked @endif>
            Jadikan alamat default
        </label>
        <p class="mt-1 text-xs text-gray-500">
            Alamat pertama otomatis menjadi default. Alamat default dipilih lebih dulu saat checkout.
        </p>
    </div>
</div>
```

### 2.6 Buat `resources/views/addresses/create.blade.php`

```blade
@extends('layouts.shop')

@section('title', 'Tambah Alamat — Toko Baju Online')

@section('content')
    <h1 class="text-2xl font-bold">Tambah Alamat</h1>

    <form method="POST" action="{{ route('addresses.store') }}" class="mt-6 rounded-lg bg-white p-6 shadow-sm">
        @csrf
        @include('addresses._form')

        <div class="mt-6 flex items-center gap-3">
            <button type="submit"
                    class="rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
                Simpan Alamat
            </button>
            <a href="{{ route('addresses.index') }}" class="text-sm text-gray-600 hover:text-gray-900">Batal</a>
        </div>
    </form>
@endsection
```

### 2.7 Buat `resources/views/addresses/edit.blade.php`

```blade
@extends('layouts.shop')

@section('title', 'Edit Alamat — Toko Baju Online')

@section('content')
    <h1 class="text-2xl font-bold">Edit Alamat</h1>

    <form method="POST" action="{{ route('addresses.update', $address) }}" class="mt-6 rounded-lg bg-white p-6 shadow-sm">
        @csrf
        @method('PUT')
        @include('addresses._form')

        <div class="mt-6 flex items-center gap-3">
            <button type="submit"
                    class="rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
                Simpan Perubahan
            </button>
            <a href="{{ route('addresses.index') }}" class="text-sm text-gray-600 hover:text-gray-900">Batal</a>
        </div>
    </form>
@endsection
```

## Task 3 — Checkout

### 3.1 Buat `app/Http/Requests/StoreCheckoutRequest.php`

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCheckoutRequest extends FormRequest
{
    public function authorize()
    {
        return $this->user() !== null;
    }

    public function rules()
    {
        return [
            'address_id' => [
                'required',
                'integer',
                Rule::exists('addresses', 'id')->where(function ($query) {
                    $query->where('user_id', $this->user()->id);
                }),
            ],
        ];
    }
}
```

### 3.2 Buat `app/Services/CheckoutService.php`

Ini inti Fase 6. Baca komentarnya sebelum mengetik.

```php
<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\EmptyCartException;
use App\Exceptions\OutOfStockException;
use App\Models\Address;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckoutService
{
    /**
     * Membuat order dari keranjang dalam SATU transaction.
     * Jika satu item gagal, seluruh perubahan dibatalkan.
     */
    public function checkout(User $user, Address $address): Order
    {
        return DB::transaction(function () use ($user, $address) {
            $items = CartItem::query()
                ->where('user_id', $user->id)
                ->with(['variant.product'])
                ->orderBy('product_variant_id')
                ->get();

            if ($items->isEmpty()) {
                throw new EmptyCartException('Keranjang masih kosong.');
            }

            $subtotal = 0;

            foreach ($items as $item) {
                $product = $item->variant !== null ? $item->variant->product : null;

                // Produk bisa dinonaktifkan / di-soft-delete setelah masuk keranjang.
                if ($item->variant === null || ! $item->variant->is_active || $product === null || ! $product->is_active) {
                    throw new OutOfStockException(
                        'Ada produk di keranjang yang sudah tidak tersedia. Hapus produk tersebut lalu coba lagi.'
                    );
                }

                // UPDATE atomik: stok hanya berkurang bila mencukupi.
                $affected = ProductVariant::query()
                    ->whereKey($item->product_variant_id)
                    ->where('stock', '>=', $item->quantity)
                    ->decrement('stock', $item->quantity);

                if ($affected === 0) {
                    throw new OutOfStockException('Stok tidak mencukupi untuk '.$product->name.'.');
                }

                $subtotal += $product->price * $item->quantity;
            }

            $shippingCost = (int) config('shop.flat_shipping_cost');

            $order = Order::create([
                'order_number' => $this->generateOrderNumber(),
                'user_id' => $user->id,
                'status' => OrderStatus::PENDING_PAYMENT,
                'subtotal' => $subtotal,
                'shipping_cost' => $shippingCost,
                'total_amount' => $subtotal + $shippingCost,
                // Snapshot alamat: sengaja disalin, bukan relasi.
                'recipient_name' => $address->recipient_name,
                'phone' => $address->phone,
                'province' => $address->province,
                'city' => $address->city,
                'district' => $address->district,
                'postal_code' => $address->postal_code,
                'address_line' => $address->address_line,
                'expires_at' => now()->addHours((int) config('shop.payment_expiry_hours')),
            ]);

            foreach ($items as $item) {
                $product = $item->variant->product;

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'product_variant_id' => $item->product_variant_id,
                    'product_name' => $product->name,
                    'sku' => $item->variant->sku,
                    'size' => $item->variant->size,
                    'color' => $item->variant->color,
                    'price' => $product->price,
                    'quantity' => $item->quantity,
                    'subtotal' => $product->price * $item->quantity,
                ]);
            }

            // Payment pending; snap_token diisi di Fase 7 (Midtrans).
            Payment::create([
                'order_id' => $order->id,
                'gateway' => 'midtrans',
                'gateway_order_id' => $order->order_number.'-'.time(),
                'gross_amount' => $order->total_amount,
                'status' => PaymentStatus::PENDING,
            ]);

            CartItem::query()->where('user_id', $user->id)->delete();

            return $order;
        });
    }

    private function generateOrderNumber(): string
    {
        do {
            $number = 'INV-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (Order::query()->where('order_number', $number)->exists());

        return $number;
    }
}
```

**Catatan penting:**

- Urutan `orderBy('product_variant_id')` wajib agar dua checkout bersamaan mengunci baris dengan urutan sama (anti-deadlock).
- `decrement()` dengan `where('stock', '>=', $qty)` mengembalikan jumlah baris terpengaruh; `0` berarti stok tidak cukup.
- `expires_at` dihitung dari config (default 24 jam).
- Jangan memanggil Midtrans/Snap di sini.
- `time()` membuat `gateway_order_id` unik per order; unique index DB menjaga.

### 3.3 Buat `app/Http/Controllers/CheckoutController.php`

```php
<?php

namespace App\Http\Controllers;

use App\Exceptions\EmptyCartException;
use App\Exceptions\OutOfStockException;
use App\Http\Requests\StoreCheckoutRequest;
use App\Services\CartService;
use App\Services\CheckoutService;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function index(Request $request, CartService $cart)
    {
        $items = $cart->itemsFor($request->user()->id);

        if ($items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Keranjang masih kosong.');
        }

        $addresses = $request->user()->addresses()
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();

        if ($addresses->isEmpty()) {
            return redirect()->route('addresses.create')
                ->with('error', 'Tambahkan alamat pengiriman terlebih dahulu.');
        }

        $subtotal = $cart->total($items);
        $shippingCost = (int) config('shop.flat_shipping_cost');
        $total = $subtotal + $shippingCost;
        $selectedAddressId = $this->resolveSelectedAddressId($request, $addresses);

        return view('checkout.index', compact(
            'items',
            'addresses',
            'subtotal',
            'shippingCost',
            'total',
            'selectedAddressId'
        ));
    }

    public function store(StoreCheckoutRequest $request, CheckoutService $checkout)
    {
        $address = $request->user()->addresses()
            ->findOrFail($request->validated()['address_id']);

        try {
            $order = $checkout->checkout($request->user(), $address);
        } catch (EmptyCartException $e) {
            return redirect()->route('cart.index')->with('error', $e->getMessage());
        } catch (OutOfStockException $e) {
            return redirect()->route('checkout.index')->with('error', $e->getMessage());
        }

        return redirect()->route('orders.show', $order->order_number)
            ->with('success', 'Pesanan berhasil dibuat.');
    }

    /**
     * Alamat terpilih: ?address=ID (jika milik user) -> default -> pertama.
     */
    private function resolveSelectedAddressId(Request $request, $addresses): int
    {
        $candidate = (int) $request->query('address', 0);

        if ($candidate > 0 && $addresses->contains('id', $candidate)) {
            return $candidate;
        }

        $default = $addresses->firstWhere('is_default', true);

        return $default ? $default->id : $addresses->first()->id;
    }
}
```

### 3.4 Buat `resources/views/checkout/index.blade.php`

```blade
@extends('layouts.shop')

@section('title', 'Checkout — Toko Baju Online')

@section('content')
    <h1 class="text-2xl font-bold">Checkout</h1>

    <form method="POST" action="{{ route('checkout.store') }}" class="mt-6">
        @csrf

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <section class="rounded-lg bg-white p-6 shadow-sm">
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-semibold">Alamat Pengiriman</h2>
                        <a href="{{ route('addresses.index') }}" class="text-sm text-indigo-600 hover:text-indigo-900">
                            Kelola Alamat
                        </a>
                    </div>

                    <div class="mt-4 space-y-3">
                        @foreach ($addresses as $address)
                            <label class="flex cursor-pointer items-start gap-3 rounded-md border border-gray-200 p-3 hover:border-gray-400">
                                <input type="radio" name="address_id" value="{{ $address->id }}" class="mt-1"
                                       @if ((int) old('address_id', $selectedAddressId) === $address->id) checked @endif>
                                <span>
                                    <span class="block text-sm font-semibold text-gray-900">
                                        {{ $address->label }}
                                        @if ($address->is_default)
                                            <span class="ml-1 rounded bg-green-100 px-2 py-0.5 text-xs font-medium text-green-800">Default</span>
                                        @endif
                                    </span>
                                    <span class="block text-sm text-gray-600">
                                        {{ $address->recipient_name }} · {{ $address->phone }}
                                    </span>
                                    <span class="block text-sm text-gray-600">
                                        {{ $address->address_line }},
                                        {{ $address->district ? $address->district.', ' : '' }}{{ $address->city }},
                                        {{ $address->province }} {{ $address->postal_code }}
                                    </span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </section>

                <section class="rounded-lg bg-white p-6 shadow-sm">
                    <h2 class="text-lg font-semibold">Ringkasan Keranjang</h2>

                    <table class="mt-4 min-w-full divide-y divide-gray-200">
                        <thead>
                            <tr>
                                <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Produk</th>
                                <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Harga</th>
                                <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Qty</th>
                                <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($items as $item)
                                @php
                                    $product = $item->variant ? $item->variant->product : null;
                                @endphp
                                <tr>
                                    <td class="px-3 py-3 text-sm">
                                        @if ($product)
                                            <span class="font-medium text-gray-900">{{ $product->name }}</span>
                                            <div class="text-gray-500">
                                                {{ $item->variant->size }} / {{ $item->variant->color }} · {{ $item->variant->sku }}
                                            </div>
                                        @else
                                            <span class="font-medium text-gray-500">Produk tidak tersedia</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 text-sm text-gray-700">
                                        {{ $product ? 'Rp '.number_format($product->price, 0, ',', '.') : '—' }}
                                    </td>
                                    <td class="px-3 py-3 text-sm text-gray-700">{{ $item->quantity }}</td>
                                    <td class="px-3 py-3 text-sm font-semibold text-gray-900">
                                        {{ $product ? 'Rp '.number_format($product->price * $item->quantity, 0, ',', '.') : '—' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </section>
            </div>

            <aside class="h-fit rounded-lg bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold">Total</h2>

                <dl class="mt-4 space-y-2 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-gray-600">Subtotal</dt>
                        <dd class="text-gray-900">Rp {{ number_format($subtotal, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-gray-600">Ongkir</dt>
                        <dd class="text-gray-900">Rp {{ number_format($shippingCost, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex justify-between border-t border-gray-200 pt-2 font-bold">
                        <dt>Total</dt>
                        <dd>Rp {{ number_format($total, 0, ',', '.') }}</dd>
                    </div>
                </dl>

                <button type="submit"
                        class="mt-6 w-full rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
                    Buat Pesanan
                </button>
                <a href="{{ route('cart.index') }}"
                   class="mt-3 block text-center text-sm text-gray-600 hover:text-gray-900">
                    Kembali ke Keranjang
                </a>
            </aside>
        </div>
    </form>
@endsection
```

### 3.5 Ubah `resources/views/cart/index.blade.php`

Di cabang `@else` (keranjang tidak kosong), **setelah** penutup `<div>` yang membungkus tabel dan **sebelum** `@endif`, sisipkan tombol checkout:

```blade
        <div class="mt-4 flex justify-end">
            <a href="{{ route('checkout.index') }}"
               class="rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
                Lanjut ke Checkout
            </a>
        </div>
```

## Task 4 — Daftar, detail, dan pembatalan pesanan

### 4.1 Buat `app/Services/OrderService.php`

```php
<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Exceptions\InvalidOrderStatusException;
use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;

class OrderService
{
    /**
     * Batalkan order pending_payment dan kembalikan stok.
     * Idempotent-guard: status dicek pada baris yang dikunci.
     */
    public function cancel(Order $order): Order
    {
        return DB::transaction(function () use ($order) {
            $locked = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== OrderStatus::PENDING_PAYMENT) {
                throw new InvalidOrderStatusException('Pesanan ini tidak dapat dibatalkan.');
            }

            $items = $locked->items()
                ->orderBy('product_variant_id')
                ->get();

            foreach ($items as $item) {
                ProductVariant::query()
                    ->whereKey($item->product_variant_id)
                    ->increment('stock', $item->quantity);
            }

            $locked->update(['status' => OrderStatus::CANCELLED]);

            return $locked;
        });
    }
}
```

**Catatan:** `lockForUpdate` diabaikan SQLite (tes), tetapi berlaku di MySQL. Urut `product_variant_id` menjaga urutan lock sama dengan checkout.

### 4.2 Buat `app/Http/Controllers/OrderController.php`

```php
<?php

namespace App\Http\Controllers;

use App\Exceptions\InvalidOrderStatusException;
use App\Services\OrderService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = $request->user()->orders()
            ->with(['items'])
            ->latest()
            ->paginate(10);

        return view('orders.index', compact('orders'));
    }

    public function show(Request $request, $orderNumber)
    {
        $order = $request->user()->orders()
            ->with(['items', 'payments'])
            ->where('order_number', $orderNumber)
            ->firstOrFail();

        return view('orders.show', compact('order'));
    }

    public function cancel(Request $request, $orderNumber, OrderService $orders)
    {
        $order = $request->user()->orders()
            ->where('order_number', $orderNumber)
            ->firstOrFail();

        try {
            $orders->cancel($order);
        } catch (InvalidOrderStatusException $e) {
            return redirect()->route('orders.show', $order->order_number)
                ->with('error', $e->getMessage());
        }

        return redirect()->route('orders.show', $order->order_number)
            ->with('success', 'Pesanan dibatalkan.');
    }
}
```

### 4.3 Buat `resources/views/orders/index.blade.php`

```blade
@extends('layouts.shop')

@section('title', 'Pesanan Saya — Toko Baju Online')

@section('content')
    <h1 class="text-2xl font-bold">Pesanan Saya</h1>

    @if ($orders->isEmpty())
        <div class="mt-6 rounded-lg bg-white p-8 text-center shadow-sm">
            <p class="text-gray-600">Belum ada pesanan.</p>
            <a href="{{ route('products.index') }}"
               class="mt-4 inline-block rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
                Mulai Belanja
            </a>
        </div>
    @else
        <div class="mt-6 space-y-3">
            @foreach ($orders as $order)
                <div class="rounded-lg bg-white p-4 shadow-sm">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <a href="{{ route('orders.show', $order->order_number) }}"
                               class="font-semibold text-gray-900 hover:underline">
                                {{ $order->order_number }}
                            </a>
                            <p class="mt-1 text-sm text-gray-500">
                                {{ $order->created_at->format('d M Y H:i') }}
                                · {{ $order->items->sum('quantity') }} item
                            </p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="rounded bg-gray-100 px-2 py-1 text-xs font-medium text-gray-700">
                                {{ $order->status_label }}
                            </span>
                            <span class="font-semibold text-gray-900">
                                Rp {{ number_format($order->total_amount, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-6">
            {{ $orders->links() }}
        </div>
    @endif
@endsection
```

### 4.4 Buat `resources/views/orders/show.blade.php`

```blade
@extends('layouts.shop')

@section('title', $order->order_number . ' — Toko Baju Online')

@section('content')
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <a href="{{ route('orders.index') }}" class="text-sm text-indigo-600 hover:text-indigo-900">
                &larr; Kembali ke Pesanan
            </a>
            <h1 class="mt-2 text-2xl font-bold">Pesanan {{ $order->order_number }}</h1>
            <p class="mt-1 text-sm text-gray-500">Dibuat {{ $order->created_at->format('d M Y H:i') }}</p>
        </div>

        <div class="text-left sm:text-right">
            <span class="rounded bg-gray-100 px-3 py-1 text-sm font-semibold text-gray-700">
                {{ $order->status_label }}
            </span>

            @if ($order->isPendingPayment())
                <p class="mt-2 text-sm text-gray-600">
                    @if ($order->expires_at)
                        Bayar sebelum {{ $order->expires_at->format('d M Y H:i') }}
                    @endif
                </p>
            @endif

            @if ($order->isPendingPayment())
                <form method="POST" action="{{ route('orders.cancel', $order->order_number) }}" class="mt-3"
                      onsubmit="return confirm('Batalkan pesanan ini? Stok akan dikembalikan.');">
                    @csrf
                    <button type="submit" class="rounded-md border border-red-300 px-3 py-1 text-sm font-semibold text-red-700 hover:bg-red-50">
                        Batalkan Pesanan
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <section class="rounded-lg bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold">Item Pesanan</h2>

                <table class="mt-4 min-w-full divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Produk</th>
                            <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Harga</th>
                            <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Qty</th>
                            <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($order->items as $item)
                            <tr>
                                <td class="px-3 py-3 text-sm">
                                    <span class="font-medium text-gray-900">{{ $item->product_name }}</span>
                                    <div class="text-gray-500">
                                        {{ $item->size }} / {{ $item->color }} · {{ $item->sku }}
                                    </div>
                                </td>
                                <td class="px-3 py-3 text-sm text-gray-700">
                                    Rp {{ number_format($item->price, 0, ',', '.') }}
                                </td>
                                <td class="px-3 py-3 text-sm text-gray-700">{{ $item->quantity }}</td>
                                <td class="px-3 py-3 text-sm font-semibold text-gray-900">
                                    Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>

            <section class="rounded-lg bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold">Alamat Pengiriman</h2>
                <p class="mt-3 text-sm font-medium text-gray-900">
                    {{ $order->recipient_name }} · {{ $order->phone }}
                </p>
                <p class="mt-1 text-sm text-gray-600">
                    {{ $order->address_line }},
                    {{ $order->district ? $order->district.', ' : '' }}{{ $order->city }},
                    {{ $order->province }} {{ $order->postal_code }}
                </p>
            </section>
        </div>

        <aside class="h-fit rounded-lg bg-white p-6 shadow-sm">
            <h2 class="text-lg font-semibold">Ringkasan</h2>
            <dl class="mt-4 space-y-2 text-sm">
                <div class="flex justify-between">
                    <dt class="text-gray-600">Subtotal</dt>
                    <dd class="text-gray-900">Rp {{ number_format($order->subtotal, 0, ',', '.') }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-600">Ongkir</dt>
                    <dd class="text-gray-900">Rp {{ number_format($order->shipping_cost, 0, ',', '.') }}</dd>
                </div>
                <div class="flex justify-between border-t border-gray-200 pt-2 font-bold">
                    <dt>Total</dt>
                    <dd>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</dd>
                </div>
            </dl>
        </aside>
    </div>
@endsection
```

### 4.5 Ubah `resources/views/layouts/shop.blade.php`

Tambahkan link "Pesanan" untuk user login, tepat **setelah** tautan Keranjang. Sisipkan blok berikut:

```blade
                        @auth
                            <a href="{{ route('orders.index') }}"
                               class="{{ request()->routeIs('orders.*') ? 'font-semibold text-gray-900' : 'text-gray-600 hover:text-gray-900' }}">
                                Pesanan
                            </a>
                        @endauth
```

## Task 5 — Feature test (30 tes baru, total 124)

Buat tiga file tes berikut. Jangan mengubah tes lama.

### 5.1 Buat `tests/Feature/AddressTest.php`

```php
<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Address;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AddressTest extends TestCase
{
    use RefreshDatabase;

    private function customer(): User
    {
        return User::factory()->create(['role' => UserRole::CUSTOMER]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'label' => 'Rumah',
            'recipient_name' => 'Budi Santoso',
            'phone' => '081234567890',
            'province' => 'Jawa Tengah',
            'city' => 'Semarang',
            'district' => 'Banyumanik',
            'postal_code' => '50263',
            'address_line' => 'Jl. Setiabudi No. 10',
        ], $overrides);
    }

    public function test_guest_cannot_manage_addresses()
    {
        $this->get(route('addresses.index'))->assertRedirect(route('login'));
        $this->post(route('addresses.store'), $this->payload())->assertRedirect(route('login'));
    }

    public function test_customer_can_view_only_own_addresses()
    {
        $customer = $this->customer();
        $other = $this->customer();

        Address::factory()->create(['user_id' => $customer->id, 'label' => 'Rumah Sendiri']);
        Address::factory()->create(['user_id' => $other->id, 'label' => 'Rumah Orang Lain']);

        $this->actingAs($customer)
            ->get(route('addresses.index'))
            ->assertOk()
            ->assertSee('Rumah Sendiri')
            ->assertDontSee('Rumah Orang Lain');
    }

    public function test_first_address_becomes_default_automatically()
    {
        $customer = $this->customer();

        $this->actingAs($customer)
            ->post(route('addresses.store'), $this->payload())
            ->assertRedirect(route('addresses.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('addresses', [
            'user_id' => $customer->id,
            'label' => 'Rumah',
            'is_default' => true,
        ]);
    }

    public function test_setting_new_address_as_default_unsets_previous_default()
    {
        $customer = $this->customer();
        $first = Address::factory()->create([
            'user_id' => $customer->id,
            'label' => 'Lama',
            'is_default' => true,
        ]);

        $this->actingAs($customer)
            ->post(route('addresses.store'), $this->payload(['label' => 'Baru', 'is_default' => 1]))
            ->assertRedirect(route('addresses.index'));

        $this->assertFalse($first->fresh()->is_default);
        $this->assertDatabaseHas('addresses', [
            'user_id' => $customer->id,
            'label' => 'Baru',
            'is_default' => true,
        ]);
        $this->assertSame(1, Address::query()
            ->where('user_id', $customer->id)
            ->where('is_default', true)
            ->count());
    }

    public function test_customer_can_update_own_address()
    {
        $customer = $this->customer();
        $address = Address::factory()->create(['user_id' => $customer->id]);

        $this->actingAs($customer)
            ->put(route('addresses.update', $address), $this->payload([
                'label' => 'Kantor',
                'city' => 'Yogyakarta',
                'is_default' => 1,
            ]))
            ->assertRedirect(route('addresses.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('addresses', [
            'id' => $address->id,
            'label' => 'Kantor',
            'city' => 'Yogyakarta',
            'is_default' => true,
        ]);
    }

    public function test_address_validation_requires_fields()
    {
        $customer = $this->customer();

        $this->actingAs($customer)
            ->post(route('addresses.store'), [])
            ->assertSessionHasErrors([
                'label',
                'recipient_name',
                'phone',
                'province',
                'city',
                'postal_code',
                'address_line',
            ]);
    }

    public function test_customer_cannot_edit_or_update_another_users_address()
    {
        $customer = $this->customer();
        $other = $this->customer();
        $address = Address::factory()->create(['user_id' => $other->id, 'label' => 'Rahasia']);

        $this->actingAs($customer)
            ->get(route('addresses.edit', $address))
            ->assertNotFound();

        $this->actingAs($customer)
            ->put(route('addresses.update', $address), $this->payload(['label' => 'Diubah']))
            ->assertNotFound();

        $this->assertDatabaseHas('addresses', ['id' => $address->id, 'label' => 'Rahasia']);
    }

    public function test_customer_cannot_delete_another_users_address()
    {
        $customer = $this->customer();
        $other = $this->customer();
        $address = Address::factory()->create(['user_id' => $other->id]);

        $this->actingAs($customer)
            ->delete(route('addresses.destroy', $address))
            ->assertNotFound();

        $this->assertDatabaseHas('addresses', ['id' => $address->id]);
    }

    public function test_customer_can_delete_own_non_default_address()
    {
        $customer = $this->customer();
        Address::factory()->create(['user_id' => $customer->id, 'is_default' => true]);
        $address = Address::factory()->create(['user_id' => $customer->id, 'is_default' => false]);

        $this->actingAs($customer)
            ->delete(route('addresses.destroy', $address))
            ->assertRedirect(route('addresses.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('addresses', ['id' => $address->id]);
    }

    public function test_deleting_default_address_promotes_newest_remaining()
    {
        $customer = $this->customer();
        $default = Address::factory()->create(['user_id' => $customer->id, 'is_default' => true]);
        $newest = Address::factory()->create(['user_id' => $customer->id, 'is_default' => false]);

        $this->actingAs($customer)
            ->delete(route('addresses.destroy', $default))
            ->assertRedirect(route('addresses.index'));

        $this->assertTrue($newest->fresh()->is_default);
    }
}
```

### 5.2 Buat `tests/Feature/CheckoutTest.php`

```php
<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Address;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        DB::flushQueryLog();
    }

    private function customer(): User
    {
        return User::factory()->create(['role' => UserRole::CUSTOMER]);
    }

    private function makeVariant(array $variantAttributes = [], array $productAttributes = []): ProductVariant
    {
        $product = Product::factory()->create($productAttributes);

        return ProductVariant::factory()->create(array_merge([
            'product_id' => $product->id,
            'sku' => 'CHK-'.Str::upper(Str::random(8)),
            'size' => 'M',
            'color' => 'Hitam',
            'stock' => 10,
            'is_active' => true,
        ], $variantAttributes));
    }

    private function addCartItem(User $user, ProductVariant $variant, int $quantity): CartItem
    {
        return CartItem::create([
            'user_id' => $user->id,
            'product_variant_id' => $variant->id,
            'quantity' => $quantity,
        ]);
    }

    public function test_guest_is_redirected_from_checkout()
    {
        $this->get(route('checkout.index'))->assertRedirect(route('login'));
        $this->post(route('checkout.store'), [])->assertRedirect(route('login'));
    }

    public function test_checkout_page_redirects_when_cart_is_empty()
    {
        $customer = $this->customer();

        $this->actingAs($customer)
            ->get(route('checkout.index'))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error');
    }

    public function test_checkout_page_redirects_when_customer_has_no_address()
    {
        $customer = $this->customer();
        $variant = $this->makeVariant();
        $this->addCartItem($customer, $variant, 1);

        $this->actingAs($customer)
            ->get(route('checkout.index'))
            ->assertRedirect(route('addresses.create'))
            ->assertSessionHas('error');
    }

    public function test_checkout_page_shows_summary_and_preselects_default_address()
    {
        config(['shop.flat_shipping_cost' => 15000]);

        $customer = $this->customer();
        $variant = $this->makeVariant([], ['name' => 'Kemeja Checkout', 'price' => 100000]);
        Address::factory()->create(['user_id' => $customer->id, 'is_default' => false]);
        $default = Address::factory()->create(['user_id' => $customer->id, 'is_default' => true]);
        $this->addCartItem($customer, $variant, 2);

        $this->actingAs($customer)
            ->get(route('checkout.index'))
            ->assertOk()
            ->assertSee('Kemeja Checkout')
            ->assertSee('Rp 200.000')
            ->assertSee('Rp 15.000')
            ->assertSee('Rp 215.000')
            ->assertViewHas('subtotal', 200000)
            ->assertViewHas('shippingCost', 15000)
            ->assertViewHas('total', 215000)
            ->assertViewHas('selectedAddressId', $default->id);
    }

    public function test_customer_can_checkout_and_order_is_created()
    {
        config([
            'shop.flat_shipping_cost' => 20000,
            'shop.payment_expiry_hours' => 24,
        ]);

        $customer = $this->customer();
        $variant = $this->makeVariant(
            ['stock' => 5, 'sku' => 'CHK-001', 'size' => 'L', 'color' => 'Navy'],
            ['name' => 'Jaket Checkout', 'price' => 150000]
        );
        $address = Address::factory()->create(['user_id' => $customer->id]);
        $this->addCartItem($customer, $variant, 2);

        $response = $this->actingAs($customer)
            ->post(route('checkout.store'), ['address_id' => $address->id]);

        $order = Order::query()->where('user_id', $customer->id)->firstOrFail();

        $response->assertRedirect(route('orders.show', $order->order_number))
            ->assertSessionHas('success');

        $this->assertSame(1, Order::query()->count());
        $this->assertSame(OrderStatus::PENDING_PAYMENT, $order->status);
        $this->assertMatchesRegularExpression('/^INV-\d{8}-[A-Z0-9]{6}$/', $order->order_number);
        $this->assertSame(300000, $order->subtotal);
        $this->assertSame(20000, $order->shipping_cost);
        $this->assertSame(320000, $order->total_amount);
        $this->assertSame($address->recipient_name, $order->recipient_name);
        $this->assertSame($address->phone, $order->phone);
        $this->assertSame($address->address_line, $order->address_line);
        $this->assertNotNull($order->expires_at);
        $this->assertTrue($order->expires_at->between(now()->addHours(23), now()->addHours(25)));

        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $variant->product_id,
            'product_variant_id' => $variant->id,
            'product_name' => 'Jaket Checkout',
            'sku' => 'CHK-001',
            'size' => 'L',
            'color' => 'Navy',
            'price' => 150000,
            'quantity' => 2,
            'subtotal' => 300000,
        ]);

        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'gateway' => 'midtrans',
            'gross_amount' => 320000,
            'status' => PaymentStatus::PENDING,
        ]);

        $payment = $order->payments()->firstOrFail();
        $this->assertStringStartsWith($order->order_number.'-', $payment->gateway_order_id);
        $this->assertNull($payment->snap_token);

        $this->assertSame(3, $variant->fresh()->stock);
        $this->assertSame(0, CartItem::query()->where('user_id', $customer->id)->count());
    }

    public function test_only_one_checkout_succeeds_when_last_stock_is_contested()
    {
        $variant = $this->makeVariant(['stock' => 1]);

        $first = $this->customer();
        $second = $this->customer();
        $firstAddress = Address::factory()->create(['user_id' => $first->id]);
        $secondAddress = Address::factory()->create(['user_id' => $second->id]);
        $this->addCartItem($first, $variant, 1);
        $this->addCartItem($second, $variant, 1);

        $this->actingAs($first)
            ->post(route('checkout.store'), ['address_id' => $firstAddress->id])
            ->assertSessionHas('success');

        $this->actingAs($second)
            ->post(route('checkout.store'), ['address_id' => $secondAddress->id])
            ->assertSessionHas('error');

        $this->assertSame(1, Order::query()->count());
        $this->assertSame(0, $variant->fresh()->stock);
        $this->assertDatabaseHas('cart_items', [
            'user_id' => $second->id,
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);
    }

    public function test_checkout_rolls_back_when_one_item_lacks_stock()
    {
        $customer = $this->customer();
        $address = Address::factory()->create(['user_id' => $customer->id]);

        $available = $this->makeVariant(['stock' => 5, 'sku' => 'OK-1']);
        $scarce = $this->makeVariant(['stock' => 1, 'sku' => 'SCARCE-1']);

        $this->addCartItem($customer, $available, 1);
        $this->addCartItem($customer, $scarce, 2);

        $this->actingAs($customer)
            ->post(route('checkout.store'), ['address_id' => $address->id])
            ->assertSessionHas('error');

        $this->assertSame(5, $available->fresh()->stock);
        $this->assertSame(1, $scarce->fresh()->stock);
        $this->assertSame(0, Order::query()->count());
        $this->assertSame(0, Payment::query()->count());
        $this->assertSame(2, CartItem::query()->where('user_id', $customer->id)->count());
    }

    public function test_checkout_rejects_address_belonging_to_another_user()
    {
        $customer = $this->customer();
        $other = $this->customer();
        $variant = $this->makeVariant();
        $this->addCartItem($customer, $variant, 1);
        $otherAddress = Address::factory()->create(['user_id' => $other->id]);

        $this->actingAs($customer)
            ->post(route('checkout.store'), ['address_id' => $otherAddress->id])
            ->assertSessionHasErrors('address_id');

        $this->assertSame(0, Order::query()->count());
    }

    public function test_checkout_rejects_inactive_product()
    {
        $customer = $this->customer();
        $address = Address::factory()->create(['user_id' => $customer->id]);
        $variant = $this->makeVariant(['stock' => 5]);
        $this->addCartItem($customer, $variant, 1);

        Product::query()->whereKey($variant->product_id)->update(['is_active' => false]);

        $this->actingAs($customer)
            ->post(route('checkout.store'), ['address_id' => $address->id])
            ->assertSessionHas('error');

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(5, $variant->fresh()->stock);
        $this->assertDatabaseHas('cart_items', [
            'user_id' => $customer->id,
            'product_variant_id' => $variant->id,
        ]);
    }

    public function test_checkout_rejects_soft_deleted_product()
    {
        $customer = $this->customer();
        $address = Address::factory()->create(['user_id' => $customer->id]);
        $variant = $this->makeVariant(['stock' => 5]);
        $this->addCartItem($customer, $variant, 1);

        Product::query()->findOrFail($variant->product_id)->delete();

        $this->actingAs($customer)
            ->post(route('checkout.store'), ['address_id' => $address->id])
            ->assertSessionHas('error');

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(5, $variant->fresh()->stock);
        $this->assertDatabaseHas('cart_items', [
            'user_id' => $customer->id,
            'product_variant_id' => $variant->id,
        ]);
    }
}
```

### 5.3 Buat `tests/Feature/OrderTest.php`

```php
<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Address;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        DB::flushQueryLog();
    }

    private function customer(): User
    {
        return User::factory()->create(['role' => UserRole::CUSTOMER]);
    }

    private function makeVariant(array $variantAttributes = [], array $productAttributes = []): ProductVariant
    {
        $product = Product::factory()->create($productAttributes);

        return ProductVariant::factory()->create(array_merge([
            'product_id' => $product->id,
            'sku' => 'ORD-'.Str::upper(Str::random(8)),
            'size' => 'M',
            'color' => 'Hitam',
            'stock' => 10,
            'is_active' => true,
        ], $variantAttributes));
    }

    private function addCartItem(User $user, ProductVariant $variant, int $quantity): CartItem
    {
        return CartItem::create([
            'user_id' => $user->id,
            'product_variant_id' => $variant->id,
            'quantity' => $quantity,
        ]);
    }

    private function placeOrder(User $user, array $lines = [], ?Address $address = null): Order
    {
        if ($address === null) {
            $address = Address::factory()->create([
                'user_id' => $user->id,
                'is_default' => true,
            ]);
        }

        if ($lines === []) {
            $lines = [[$this->makeVariant(['stock' => 5]), 1]];
        }

        foreach ($lines as $line) {
            $this->addCartItem($user, $line[0], $line[1]);
        }

        $this->actingAs($user)->post(route('checkout.store'), ['address_id' => $address->id]);

        return $user->orders()->latest('id')->firstOrFail();
    }

    public function test_guest_is_redirected_from_orders()
    {
        $this->get(route('orders.index'))->assertRedirect(route('login'));
        $this->get(route('orders.show', 'INV-20261213-ABC123'))->assertRedirect(route('login'));
        $this->post(route('orders.cancel', 'INV-20261213-ABC123'))->assertRedirect(route('login'));
    }

    public function test_customer_sees_only_own_orders()
    {
        $customer = $this->customer();
        $other = $this->customer();

        $first = $this->placeOrder($customer);
        $second = $this->placeOrder($customer);
        $otherOrder = $this->placeOrder($other);

        $this->actingAs($customer)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee($first->order_number)
            ->assertSee($second->order_number)
            ->assertDontSee($otherOrder->order_number)
            ->assertSee('Menunggu Pembayaran');
    }

    public function test_orders_index_eager_loads_items()
    {
        $customer = $this->customer();
        $this->placeOrder($customer);
        $this->placeOrder($customer);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($customer)->get(route('orders.index'))->assertOk();

        $queries = DB::getQueryLog();
        $itemQueries = array_filter($queries, function ($query) {
            return Str::contains($query['query'], 'from "order_items"');
        });

        $this->assertCount(1, $itemQueries);
    }

    public function test_customer_can_view_own_order_detail()
    {
        $customer = $this->customer();
        $variant = $this->makeVariant(
            ['stock' => 5],
            ['name' => 'Hoodie Snapshot', 'price' => 200000]
        );
        $address = Address::factory()->create([
            'user_id' => $customer->id,
            'recipient_name' => 'Siti Penerima',
        ]);
        $order = $this->placeOrder($customer, [[$variant, 2]], $address);

        $this->actingAs($customer)
            ->get(route('orders.show', $order->order_number))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Hoodie Snapshot')
            ->assertSee('Siti Penerima')
            ->assertSee('Rp 400.000')
            ->assertSee('Rp 420.000')
            ->assertSee('Batalkan Pesanan');
    }

    public function test_customer_cannot_view_another_users_order()
    {
        $customer = $this->customer();
        $other = $this->customer();
        $order = $this->placeOrder($other);

        $this->actingAs($customer)
            ->get(route('orders.show', $order->order_number))
            ->assertNotFound();
    }

    public function test_customer_can_cancel_pending_order_and_stock_is_restored()
    {
        $customer = $this->customer();
        $variant = $this->makeVariant(['stock' => 5]);
        $order = $this->placeOrder($customer, [[$variant, 2]]);

        $this->assertSame(3, $variant->fresh()->stock);

        $this->actingAs($customer)
            ->post(route('orders.cancel', $order->order_number))
            ->assertRedirect(route('orders.show', $order->order_number))
            ->assertSessionHas('success');

        $this->assertSame(OrderStatus::CANCELLED, $order->fresh()->status);
        $this->assertSame(5, $variant->fresh()->stock);
    }

    public function test_cancelling_twice_only_restores_stock_once()
    {
        $customer = $this->customer();
        $variant = $this->makeVariant(['stock' => 5]);
        $order = $this->placeOrder($customer, [[$variant, 2]]);

        $this->actingAs($customer)->post(route('orders.cancel', $order->order_number));

        $this->actingAs($customer)
            ->post(route('orders.cancel', $order->order_number))
            ->assertSessionHas('error');

        $this->assertSame(OrderStatus::CANCELLED, $order->fresh()->status);
        $this->assertSame(5, $variant->fresh()->stock);
    }

    public function test_paid_order_cannot_be_cancelled()
    {
        $customer = $this->customer();
        $variant = $this->makeVariant(['stock' => 5]);
        $order = $this->placeOrder($customer, [[$variant, 2]]);
        $order->update(['status' => OrderStatus::PAID]);

        $this->actingAs($customer)
            ->post(route('orders.cancel', $order->order_number))
            ->assertSessionHas('error');

        $this->assertSame(OrderStatus::PAID, $order->fresh()->status);
        $this->assertSame(3, $variant->fresh()->stock);
    }

    public function test_customer_cannot_cancel_another_users_order()
    {
        $customer = $this->customer();
        $other = $this->customer();
        $variant = $this->makeVariant(['stock' => 5]);
        $order = $this->placeOrder($other, [[$variant, 2]]);

        $this->actingAs($customer)
            ->post(route('orders.cancel', $order->order_number))
            ->assertNotFound();

        $this->assertSame(OrderStatus::PENDING_PAYMENT, $order->fresh()->status);
        $this->assertSame(3, $variant->fresh()->stock);
    }

    public function test_cancelled_order_detail_hides_cancel_button()
    {
        $customer = $this->customer();
        $order = $this->placeOrder($customer);

        $this->actingAs($customer)->post(route('orders.cancel', $order->order_number));

        $this->actingAs($customer)
            ->get(route('orders.show', $order->order_number))
            ->assertOk()
            ->assertSee('Dibatalkan')
            ->assertDontSee('Batalkan Pesanan');
    }
}
```

**Catatan menjalankan tes:**

- `lockForUpdate`/savepoint diabaikan/didukung SQLite; jangan mengandalkan tes untuk membuktikan paralelisme nyata. Yang diuji adalah perilaku akhir setelah UPDATE atomik.
- Jangan mengakses `$variant->product` tanpa eager load di tes (preventLazyLoading aktif).
- `Address::factory()` baru tersedia setelah Task 1.6.
- Tes lama (94) harus tetap hijau; total akhir 124.

## Task 6 — Jalankan tes, verifikasi manual, commit

### 6.1 Jalankan seluruh tes

```powershell
php artisan test
```

Target: **124 passed** (94 lama + 30 baru). Jika ada yang gagal, baca pesan error, perbaiki kode (bukan tesnya), jalankan ulang. `phpunit.xml` sudah memakai SQLite in-memory dan `CACHE_DRIVER=array` — jangan diubah.

Setelah tes hijau, cek route terdaftar:

```powershell
php artisan route:list --name=addresses
php artisan route:list --name=checkout
php artisan route:list --name=orders
```

Pastikan semua route memakai middleware `auth` (kolom Middleware menampilkan `web, auth`).

### 6.2 Verifikasi manual (server lokal)

Reset database dan seed ulang:

```powershell
php artisan migrate:fresh --seed
```

Jalankan `php artisan serve`, login sebagai `customer@example.com` / `password`, lalu:

| No | Langkah | Hasil yang diharapkan |
|----|---------|-----------------------|
| 1 | Buka `/addresses` | Halaman "Alamat Saya" kosong + tombol tambah |
| 2 | Tambah alamat pertama | Tersimpan, otomatis jadi default (badge "Utama"), redirect + flash sukses |
| 3 | Tambah alamat kedua, centang "Jadikan alamat utama" | Alamat kedua jadi default, alamat pertama tidak lagi default |
| 4 | Edit dan hapus alamat non-default | Berhasil, data hilang dari daftar |
| 5 | Hapus alamat default | Alamat lain otomatis jadi default |
| 6 | Tambah produk ke keranjang, buka `/cart`, klik "Lanjut ke Checkout" | Halaman checkout tampil: daftar item, ringkasan, pilihan alamat (default terpilih), ongkir Rp 20.000 |
| 7 | Klik "Buat Pesanan" | Redirect ke `/orders/INV-...`, flash sukses, nomor pesanan format `INV-YYYYMMDD-XXXXXX`, status "Menunggu Pembayaran" |
| 8 | Cek detail produk | Stok berkurang sesuai jumlah yang dipesan |
| 9 | Buka `/cart` | Keranjang kosong |
| 10 | Buka `/orders` | Pesanan muncul; pesanan user lain tidak muncul |
| 11 | Buka detail pesanan | Item, alamat pengiriman, ringkasan biaya, tombol "Batalkan Pesanan" |
| 12 | Klik "Batalkan Pesanan" | Status jadi "Dibatalkan", stok kembali seperti semula, tombol batal hilang |
| 13 | Klik batal lagi lewat HTTP (opsional) | Tidak ada efek ganda; stok tidak bertambah dua kali |
| 14 | Login sebagai user lain, akses nomor pesanan di atas | 404 |
| 15 | Logout, akses `/checkout` atau `/orders` | Redirect ke login |
| 16 | Kosongkan keranjang lalu buka `/checkout` | Redirect ke keranjang + pesan error |
| 17 | Belum punya alamat lalu buka `/checkout` | Redirect ke form tambah alamat + pesan error |

Cek juga dengan akun `admin@example.com`: menu "Pesanan" tetap tampil (route hanya butuh auth), tapi tidak ada tautan admin khusus di fase ini.

### 6.3 Commit

Hanya jika user meminta commit. Stage file satu per satu (jangan `git add .`):

```powershell
git add config/shop.php
git add app/Exceptions/EmptyCartException.php
git add app/Exceptions/InvalidOrderStatusException.php
git add app/Enums/OrderStatus.php
git add app/Models/Order.php
git add database/factories/AddressFactory.php
git add app/Http/Requests/AddressRequest.php
git add app/Http/Controllers/AddressController.php
git add app/Services/CheckoutService.php
git add app/Http/Requests/StoreCheckoutRequest.php
git add app/Http/Controllers/CheckoutController.php
git add app/Services/OrderService.php
git add app/Http/Controllers/OrderController.php
git add routes/web.php
git add resources/views/addresses
git add resources/views/checkout
git add resources/views/orders
git add resources/views/cart/index.blade.php
git add resources/views/layouts/shop.blade.php
git add tests/Feature/AddressTest.php
git add tests/Feature/CheckoutTest.php
git add tests/Feature/OrderTest.php
```

Lalu:

```powershell
git commit -m "feat: checkout, customer addresses, and order cancellation"
```

Pesan commit mengikuti gaya fase sebelumnya (`feat: ...`). Jangan commit `skills-lock.json`, `.agents/`, atau `plans/*.md`.

---

## Checklist akhir Fase 6

- [ ] `config/shop.php` berisi `flat_shipping_cost` dan `payment_expiry_hours`.
- [ ] `AddressFactory` membuat data alamat valid.
- [ ] `OrderStatus::label()` dan `Order::getStatusLabelAttribute()` berfungsi.
- [ ] CRUD alamat: index, create, store, edit, update, destroy; semua ter-scope ke user.
- [ ] Alamat pertama otomatis default; hanya satu default per user; hapus default → promote alamat terbaru.
- [ ] Nomor telepon divalidasi `regex:/^08[0-9]{8,13}$/`, kode pos `digits:5`.
- [ ] Halaman checkout menampilkan item, alamat, subtotal, ongkir, total.
- [ ] Checkout kosong → redirect keranjang + error; tanpa alamat → redirect form alamat.
- [ ] Checkout membuat order + order_items (snapshot) + payment pending dalam satu transaksi.
- [ ] Stok berkurang atomik; gagal di tengah → rollback penuh, keranjang utuh.
- [ ] Stok 1 diklaim dua user: hanya satu order, stok 0, keranjang user kedua utuh.
- [ ] Produk nonaktif / soft-deleted tidak bisa di-checkout.
- [ ] Alamat milik user lain ditolak saat checkout (`address_id` error).
- [ ] Keranjang dikosongkan setelah checkout sukses.
- [ ] Halaman pesanan hanya menampilkan pesanan milik user; pesanan lain → 404.
- [ ] Detail pesanan menampilkan item, alamat snapshot, rincian biaya, status.
- [ ] Cancel hanya untuk `pending_payment`; stok dikembalikan sekali; status jadi `cancelled`.
- [ ] Pesanan `paid`/`shipped`/`completed` tidak bisa dibatalkan.
- [ ] Badge keranjang & flash/errors tetap berfungsi.
- [ ] `php artisan test` → 124 passed.
- [ ] `php artisan route:list` → route checkout/orders/addresses memakai `auth`.

---

## Troubleshooting

| Gejala | Penyebab umum | Solusi |
|--------|---------------|--------|
| `Class "App\Exceptions\EmptyCartException" not found` | File belum dibuat / namespace salah | Pastikan file ada di `app/Exceptions/` dengan namespace `App\Exceptions` dan jalankan `composer dump-autoload` |
| `Call to undefined method ... label()` | `OrderStatus::label()` belum ditambahkan | Tambahkan method `label()` di `app/Enums/OrderStatus.php` |
| Checkout 500 `Attempt to read property "product" on null` | Varian menunjuk produk terhapus / eager load tidak jalan | `CheckoutService` harus memuat `variant.product` dan memakai guard `null` → `OutOfStockException` |
| `SQLSTATE[23000] ... cannot be null` saat checkout | `address_line`/`province`/`city`/`postal_code` nullable di Form Request | Pastikan `AddressRequest` mewajibkan field tersebut |
| Alamat kedua tidak jadi default | Lupa `Address::where(...)->update(['is_default' => false])` sebelum menyimpan | Panggil `clearDefault()` di store/update saat `is_default` true |
| Dua alamat default | `clearDefault()` tidak dijalankan pada update | Sama seperti di atas; pastikan dipanggil sebelum `create`/`update` |
| Hapus alamat default tapi tidak ada yang jadi default | Tidak ada `promoteNewestDefault()` setelah delete | Panggil helper tersebut setelah `$address->delete()` |
| Order user lain bisa dibuka | Query tidak ter-scope | Gunakan `$request->user()->orders()->where('order_number', ...)->firstOrFail()` |
| Stok tidak kembali setelah cancel | `OrderService::cancel` tidak menaikkan stok atau transaksi tidak jalan | Pastikan `increment` di dalam `DB::transaction` dan hanya untuk status pending |
| Stok bertambah dua kali | Tidak ada cek status sebelum cancel | `lockForUpdate()` + cek `status !== pending` → `InvalidOrderStatusException` |
| `Route [orders.show] not defined` | Route belum ditambahkan / nama salah | Cek `routes/web.php`, urutan route `orders.cancel` sebelum resource; jalankan `php artisan route:clear` |
| `assertSee('Rp 200.000')` gagal | Format rupiah beda (titik/koma/spasi) | Samakan helper `rupiah()` dan teks di view; jangan ubah tes |
| Tes gagal karena lazy loading | Akses relasi tanpa eager load | Tambahkan `with(...)` di query controller/service |
| Tes konkurensi gagal di SQLite | SQLite tidak benar-benar paralel | Tes memang sekuensial; pastikan UPDATE atomik yang dipakai, bukan cek-lalu-update |

---

## Larangan Fase 6

- Jangan menambahkan integrasi Midtrans / Snap / webhook (Fase 7).
- Jangan menambahkan status pembayaran baru atau mengubah `payments.status` saat customer cancel (Fase 7).
- Jangan membuat halaman admin pesanan (Fase 8).
- Jangan memakai `lockForUpdate` untuk decrement stok checkout; gunakan UPDATE atomik `where('stock', '>=', $qty)->decrement(...)`.
- Jangan mengosongkan keranjang di luar transaksi atau sebelum order/payment tersimpan.
- Jangan mengandalkan `Product::find()` mentah tanpa cek `null` / `is_active` / soft delete.
- Jangan menambah Policy; ownership cukup lewat query ter-scope (404).
- Jangan mengubah `phpunit.xml`, tes lama, atau pipeline aset.
- Jangan memakai `git add .`; stage file eksplisit.
- Jangan commit `plans/*.md`, `skills-lock.json`, `.agents/`.

---

## Struktur file akhir Fase 6

```
app/
  Enums/OrderStatus.php                  (diubah: + label())
  Exceptions/EmptyCartException.php      (baru)
  Exceptions/InvalidOrderStatusException.php (baru)
  Http/Controllers/AddressController.php (baru)
  Http/Controllers/CheckoutController.php (baru)
  Http/Controllers/OrderController.php   (baru)
  Http/Requests/AddressRequest.php       (baru)
  Http/Requests/StoreCheckoutRequest.php (baru)
  Models/Order.php                       (diubah: + isPendingPayment, status_label)
  Services/CheckoutService.php           (baru)
  Services/OrderService.php              (baru)
config/shop.php                          (baru)
database/factories/AddressFactory.php    (baru)
resources/views/addresses/index.blade.php   (baru)
resources/views/addresses/create.blade.php  (baru)
resources/views/addresses/edit.blade.php    (baru)
resources/views/addresses/_form.blade.php   (baru)
resources/views/checkout/index.blade.php    (baru)
resources/views/orders/index.blade.php      (baru)
resources/views/orders/show.blade.php       (baru)
resources/views/cart/index.blade.php        (diubah: + tombol checkout)
resources/views/layouts/shop.blade.php      (diubah: + menu Pesanan)
routes/web.php                              (diubah: + route alamat/checkout/orders)
tests/Feature/AddressTest.php               (baru)
tests/Feature/CheckoutTest.php              (baru)
tests/Feature/OrderTest.php                 (baru)
```

Selesai. Setelah dokumen ini dieksekusi dan tes hijau, Fase 6 siap dilanjutkan ke Fase 7 (Pembayaran Midtrans).