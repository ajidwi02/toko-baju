# FASE 5: Keranjang — Toko Baju Online

Sumber: `PLANNING.md` (versi 2), bagian 4.1 (Area Publik/Customer), bagian 3.5 & 3.7 (aturan bisnis/desain), bagian 6 (struktur kode), dan bagian 7 Roadmap Pengerjaan, Fase 5.

Dokumen ini adalah panduan eksekusi bertahap untuk **junior programmer** dan **model agent AI**. Kerjakan satu task per satu waktu, berurutan. Jangan menambah fitur di luar dokumen ini tanpa konfirmasi.

---

## Tujuan Fase 5

Customer yang sudah login dapat memakai keranjang belanja:

1. Menambah item ke `cart_items` — cek **stok** dan **varian aktif** (termasuk produknya aktif); jika varian yang sama sudah ada, **tambahkan quantity**, bukan membuat baris baru.
2. Mengubah quantity (tidak boleh melebihi stok) dan menghapus item.
3. Menampilkan subtotal per baris dan total keranjang, **selalu dihitung dari `products.price` di database** (bukan dari input/request/session).
4. Menampilkan badge jumlah item di navbar (satu query `SUM(quantity)`), dan keranjang **wajib login**.
5. Halaman keranjang memakai eager loading `with('variant.product')` (tanpa N+1).

## Definisi Selesai (DoD)

- [ ] Menambah varian yang sama dua kali menghasilkan **satu baris** dengan quantity terjumlah.
- [ ] Quantity tidak bisa melebihi stok saat tambah maupun ubah (pesan error jelas, data tidak berubah).
- [ ] Varian nonaktif dan varian dari produk nonaktif tidak bisa ditambahkan.
- [ ] Total keranjang berubah bila harga produk di database berubah (dibuktikan feature test).
- [ ] Guest diarahkan ke halaman login saat membuka/memakai keranjang.
- [ ] Halaman keranjang memuat `variant` dan `product` masing-masing dalam **satu query** (dibuktikan feature test).
- [ ] Badge navbar menampilkan total quantity dan hanya memakai **satu query** per halaman untuk user login.
- [ ] Seluruh tes otomatis hijau (`php artisan test`), total **94 tes** (77 tes lama + 17 tes baru).

---

## Prasyarat

- Fase 0–4 selesai (commit terakhir `e1682bd`): katalog customer, detail produk, layout `layouts.shop`, dan 77 tes hijau.
- Database `toko_baju` ter-seed. `php artisan storage:link` sudah dijalankan.
- `phpunit.xml` memakai SQLite in-memory + `CACHE_DRIVER=array`. **Jangan** diubah.
- Akun seeder: `admin@example.com` / `customer@example.com`, password `password`.

---

## Catatan Lingkungan (WAJIB DIBACA)

Proyek memakai **Laravel 8.83 + PHP 7.4 + Breeze 1.10 (Laravel Mix, bukan Vite)**.

| Topik | Laravel 9+/terbaru | Di proyek ini |
|-------|--------------------|---------------|
| Aset frontend | `@vite([...])` | **Tidak ada Vite.** Pipeline aset rusak; perbaikan di **Fase 9**. Layout shop sengaja tanpa `@vite`/`mix()`. |
| Interaksi UI | Alpine/JS | **Server-side lewat form POST/PATCH/DELETE biasa.** Jangan menambah JavaScript. |
| Nullsafe operator `?->` | Tersedia | **Tidak tersedia di PHP 7.4.** Pakai pengecekan `? :` / `if`. |
| `str_contains()` | PHP 8 | Tidak ada. Di tes gunakan `Str::contains()`. |
| Route model binding | Sama | `{item}` di-bind ke `App\Models\CartItem` lewat parameter `CartItem $item`. |
| Nama kolom | — | Kolom quantity bernama **`quantity`** (bukan `qty`). |

**Fakta skema & model yang mengikat Fase 5:**

| Sumber | Yang dipakai |
|--------|--------------|
| `cart_items` | `user_id` FK CASCADE; `product_variant_id` FK CASCADE; `quantity` unsignedSmallInteger default 1; **UNIQUE (`user_id`, `product_variant_id`)** |
| `CartItem` model | fillable `user_id`, `product_variant_id`, `quantity`; relasi `user()`, `productVariant()` |
| `ProductVariant` | `stock` unsignedInteger; `is_active` bool; relasi `product()` |
| `Product` | `price` unsignedBigInteger (Rupiah utuh); `is_active` bool; SoftDeletes |
| `User` | relasi `cartItems()` |

**Jebakan yang wajib diingat:**

1. Tabel punya **UNIQUE gabungan** (`user_id`, `product_variant_id`). Jangan pernah `CartItem::create()` tanpa mengecek baris lama — pakai pola `firstOrNew` / `updateOrCreate` agar tidak kena unique constraint.
2. Model dari Fase 1 menamai relasinya `productVariant()`, sedangkan DoD meminta `with('variant.product')`. Fase 5 **menambah alias `variant()`** di `CartItem` (dua-duanya valid). Semua kode baru memakai `variant`.
3. `Model::preventLazyLoading()` aktif di local/testing — akses `$item->variant->product` tanpa eager load akan melempar exception 500.
4. Produk memakai SoftDeletes. Jika produk di-soft-delete saat masih ada di keranjang, `$item->variant->product` menjadi `null`. View & total **wajib** menangani `null` (tampilkan "Produk tidak tersedia", tidak dihitung di total). Jangan memakai `?->`.
5. Total **tidak boleh** dari session/request: hitung `variant->product->price * quantity` saat render dari database.
6. Stok di keranjang bersifat **advisory** (hanya cek saat tambah/ubah). Pengurangan stok atomik saat checkout adalah tanggung jawab **Fase 6** — jangan membuat transaksi stok/checkout di fase ini.
7. Item milik user lain harus **404** (bukan 403) agar tidak membocorkan keberadaan data.
8. Jangan menambah tombol checkout, alamat, atau order — itu Fase 6.

---

## Keputusan Desain (dan alternatif yang ditolak)

1. **Alias relasi `variant()`** di `CartItem`, bukan rename `productVariant()` atau memakai nama lama. Alasan: DoD Fase 5 secara eksplisit meminta `with('variant.product')`; alias menjaga Fase 1 (dan kode lain) tetap kompatibel. *Ditolak:* rename — memutus dokumentasi/relasi lama; memakai `productVariant` — menyimpang dari DoD.
2. **`CartService` + `OutOfStockException`**, bukan logika di controller. Alasan: `PLANNING.md` bagian 6 menyarankan service; controller tetap tipis; query badge dan total dipakai ulang oleh view composer & controller. *Ditolak:* semua di controller — sulit dipakai ulang untuk badge.
3. **Badge lewat view composer `layouts.shop`** dengan satu `SUM(quantity)` hanya untuk user login. *Ditolak:* menyimpan count di session (basi setelah admin ubah data), dan menghitung ulang di tiap controller (mudah terlewat di halaman beranda/katalog).
4. **Form HTML biasa (POST/PATCH/DELETE)** untuk tambah/ubah/hapus. *Ditolak:* AJAX/Alpine — pipeline aset belum berfungsi sampai Fase 9.
5. **Validasi bentuk di Form Request, aturan bisnis di service.** Quantity minimal 1 di Form Request; batas stok di service (butuh data DB).
6. **Halaman keranjang eager load `variant.product`** dan menghitung total dari koleksi yang sudah dimuat — satu query `cart_items`, satu query `product_variants`, satu query `products` (ditambah 1 query badge).

---

## Peta File yang Dibuat/Diubah

| Aksi | File |
|------|------|
| Ubah | `app/Models/CartItem.php` (tambah relasi alias `variant()`) |
| Buat | `app/Exceptions/OutOfStockException.php` |
| Buat | `app/Services/CartService.php` |
| Buat | `app/Http/Requests/StoreCartItemRequest.php` |
| Buat | `app/Http/Requests/UpdateCartItemRequest.php` |
| Buat | `app/Http/Controllers/CartController.php` |
| Buat | `resources/views/partials/flash.blade.php` |
| Buat | `resources/views/partials/errors.blade.php` |
| Buat | `resources/views/cart/index.blade.php` |
| Ubah | `resources/views/layouts/shop.blade.php` (tautan keranjang + badge + flash/errors) |
| Ubah | `resources/views/products/show.blade.php` (form tambah ke keranjang) |
| Ubah | `app/Providers/AppServiceProvider.php` (view composer badge) |
| Ubah | `routes/web.php` (4 route keranjang, middleware `auth`) |
| Buat | `tests/Feature/CartTest.php` |

---

## Task 1 — Model, exception, dan service keranjang

### 1.1 Ubah `app/Models/CartItem.php`

Tambahkan relasi alias `variant()` di samping `productVariant()`. Versi lengkap file:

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

    /**
     * Alias untuk DoD Fase 5: with('variant.product').
     */
    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    /**
     * Nama relasi lama dari Fase 1; dipertahankan agar kode lain tetap valid.
     */
    public function productVariant()
    {
        return $this->belongsTo(ProductVariant::class);
    }
}
```

**Catatan:** FK relasi `variant()` **wajib eksplisit** `'product_variant_id'`. Tanpa itu Eloquent menebak dari nama method (`variant_id`) sehingga eager load menghasilkan `null` dan halaman keranjang error.

### 1.2 Buat `app/Exceptions/OutOfStockException.php`

```php
<?php

namespace App\Exceptions;

class OutOfStockException extends \RuntimeException
{
}
```

### 1.3 Buat `app/Services/CartService.php`

```php
<?php

namespace App\Services;

use App\Exceptions\OutOfStockException;
use App\Models\CartItem;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Collection;

class CartService
{
    /**
     * Item keranjang milik user, eager load varian + produk (hindari N+1).
     */
    public function itemsFor(int $userId): Collection
    {
        return CartItem::query()
            ->where('user_id', $userId)
            ->with(['variant.product'])
            ->orderBy('id')
            ->get();
    }

    /**
     * Total dari harga di database; item tanpa produk (soft-deleted) tidak dihitung.
     */
    public function total(Collection $items): int
    {
        return (int) $items->sum(function (CartItem $item) {
            if ($item->variant === null || $item->variant->product === null) {
                return 0;
            }

            return $item->variant->product->price * $item->quantity;
        });
    }

    /**
     * Badge navbar: satu query SUM. Hanya dipanggil untuk user login.
     */
    public function itemCount(int $userId): int
    {
        return (int) CartItem::query()
            ->where('user_id', $userId)
            ->sum('quantity');
    }

    /**
     * Tambah item; jika varian sudah ada, quantity ditambahkan (bukan baris baru).
     */
    public function add(int $userId, ProductVariant $variant, int $quantity): void
    {
        $existing = CartItem::query()
            ->where('user_id', $userId)
            ->where('product_variant_id', $variant->id)
            ->first();

        $currentQuantity = $existing ? $existing->quantity : 0;
        $newQuantity = $currentQuantity + $quantity;

        if ($newQuantity > $variant->stock) {
            throw new OutOfStockException(
                'Jumlah melebihi stok yang tersedia ('.$variant->stock.').'
            );
        }

        CartItem::updateOrCreate(
            [
                'user_id' => $userId,
                'product_variant_id' => $variant->id,
            ],
            ['quantity' => $newQuantity]
        );
    }

    /**
     * Ubah quantity satu item; tidak boleh melebihi stok varian.
     */
    public function updateQuantity(CartItem $item, int $quantity): void
    {
        $item->loadMissing('variant');

        if ($quantity > $item->variant->stock) {
            throw new OutOfStockException(
                'Jumlah melebihi stok yang tersedia ('.$item->variant->stock.').'
            );
        }

        $item->update(['quantity' => $quantity]);
    }
}
```

**Catatan:** stok di keranjang hanya pengecekan awal. Dua request bersamaan masih bisa lolos bersama; Fase 6 (checkout) yang mengunci stok secara atomik. Jangan menambah `lockForUpdate` di sini.

---

## Task 2 — Form Request validasi

Bentuk input divalidasi di Form Request; aturan stok di service.

### 2.1 Buat `app/Http/Requests/StoreCartItemRequest.php`

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCartItemRequest extends FormRequest
{
    public function authorize()
    {
        return $this->user() !== null;
    }

    public function rules()
    {
        return [
            'product_variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'quantity' => ['required', 'integer', 'min:1'],
        ];
    }
}
```

### 2.2 Buat `app/Http/Requests/UpdateCartItemRequest.php`

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCartItemRequest extends FormRequest
{
    public function authorize()
    {
        return $this->user() !== null;
    }

    public function rules()
    {
        return [
            'quantity' => ['required', 'integer', 'min:1'],
        ];
    }
}
```

## Task 3 — Controller dan route

### 3.1 Buat `app/Http/Controllers/CartController.php`

```php
<?php

namespace App\Http\Controllers;

use App\Exceptions\OutOfStockException;
use App\Http\Requests\StoreCartItemRequest;
use App\Http\Requests\UpdateCartItemRequest;
use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Services\CartService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(Request $request, CartService $cart)
    {
        $items = $cart->itemsFor($request->user()->id);
        $total = $cart->total($items);

        return view('cart.index', compact('items', 'total'));
    }

    public function store(StoreCartItemRequest $request, CartService $cart)
    {
        $data = $request->validated();

        $variant = ProductVariant::query()
            ->with('product')
            ->findOrFail($data['product_variant_id']);
        $product = $variant->product;

        if (! $variant->is_active || $product === null || ! $product->is_active) {
            return back()->with('error', 'Varian produk tidak tersedia.');
        }

        try {
            $cart->add($request->user()->id, $variant, (int) $data['quantity']);
        } catch (OutOfStockException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Produk ditambahkan ke keranjang.');
    }

    public function update(UpdateCartItemRequest $request, CartItem $item, CartService $cart)
    {
        $this->ensureOwnedByCurrentUser($item);

        $data = $request->validated();

        try {
            $cart->updateQuantity($item, (int) $data['quantity']);
        } catch (OutOfStockException $e) {
            return redirect()->route('cart.index')->with('error', $e->getMessage());
        }

        return redirect()->route('cart.index')->with('success', 'Jumlah item diperbarui.');
    }

    public function destroy(CartItem $item)
    {
        $this->ensureOwnedByCurrentUser($item);

        $item->delete();

        return redirect()->route('cart.index')->with('success', 'Item dihapus dari keranjang.');
    }

    private function ensureOwnedByCurrentUser(CartItem $item): void
    {
        abort_unless((int) $item->user_id === (int) auth()->id(), 404);
    }
}
```

**Catatan:** `store()` memakai `with('product')` agar `$variant->product` tidak memicu lazy-loading exception. Varian/produk nonaktif ditolak **sebelum** menyentuh service. Item milik user lain → 404.

### 3.2 Ubah `routes/web.php`

Tambahkan import `CartController` dan grup route keranjang. File lengkap setelah perubahan:

```php
<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ProductImageController;
use App\Http\Controllers\Admin\ProductVariantController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\HomeController;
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

// Keranjang: wajib login (tidak ada keranjang guest)
Route::middleware('auth')->group(function () {
    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart/items', [CartController::class, 'store'])->name('cart.store');
    Route::patch('/cart/items/{item}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/cart/items/{item}', [CartController::class, 'destroy'])->name('cart.destroy');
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

Tabel route keranjang:

| Method | URI | Name | Middleware |
|--------|-----|------|------------|
| GET | `/cart` | `cart.index` | `auth` |
| POST | `/cart/items` | `cart.store` | `auth` |
| PATCH | `/cart/items/{item}` | `cart.update` | `auth` |
| DELETE | `/cart/items/{item}` | `cart.destroy` | `auth` |

---

## Task 4 — Partial flash/errors dan halaman keranjang

### 4.1 Buat `resources/views/partials/flash.blade.php`

Sama seperti versi admin (dipakai layout shop):

```blade
@if (session('success'))
    <div class="mb-4 rounded border border-green-300 bg-green-50 px-4 py-3 text-sm text-green-800">
        {{ session('success') }}
    </div>
@endif

@if (session('error'))
    <div class="mb-4 rounded border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800">
        {{ session('error') }}
    </div>
@endif
```

### 4.2 Buat `resources/views/partials/errors.blade.php`

```blade
@if ($errors->any())
    <div class="mb-4 rounded border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800">
        <p class="font-semibold">Periksa kembali input Anda:</p>
        <ul class="mt-2 list-disc list-inside">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
```

### 4.3 Buat `resources/views/cart/index.blade.php`

```blade
@extends('layouts.shop')

@section('title', 'Keranjang — Toko Baju Online')

@section('content')
    <h1 class="text-2xl font-bold">Keranjang</h1>

    @if ($items->isEmpty())
        <div class="mt-6 rounded-lg bg-white p-8 text-center shadow-sm">
            <p class="text-gray-600">Keranjang masih kosong.</p>
            <a href="{{ route('products.index') }}"
               class="mt-4 inline-block rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
                Lihat Katalog
            </a>
        </div>
    @else
        <div class="mt-6 overflow-x-auto bg-white shadow-sm sm:rounded-lg">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Produk</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Harga</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Jumlah</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Subtotal</th>
                        <th class="px-6 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white">
                    @foreach ($items as $item)
                        @php
                            $product = $item->variant ? $item->variant->product : null;
                        @endphp
                        <tr>
                            <td class="px-6 py-4 text-sm">
                                @if ($product)
                                    <a href="{{ route('products.show', $product->slug) }}"
                                       class="font-medium text-gray-900 hover:underline">{{ $product->name }}</a>
                                    <div class="text-gray-500">
                                        {{ $item->variant->size }} / {{ $item->variant->color }} · {{ $item->variant->sku }}
                                    </div>
                                    <div class="text-xs text-gray-400">Stok tersedia: {{ $item->variant->stock }}</div>
                                @else
                                    <span class="font-medium text-gray-500">Produk tidak tersedia</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                @if ($product)
                                    Rp {{ number_format($product->price, 0, ',', '.') }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                <form method="POST" action="{{ route('cart.update', $item) }}" class="flex items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <input type="number" name="quantity" value="{{ $item->quantity }}" min="1"
                                           max="{{ $item->variant->stock }}"
                                           class="w-20 rounded-md border-gray-300 shadow-sm">
                                    <button type="submit" class="text-indigo-600 hover:text-indigo-900">Ubah</button>
                                </form>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-gray-900">
                                @if ($product)
                                    Rp {{ number_format($product->price * $item->quantity, 0, ',', '.') }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                                <form method="POST" action="{{ route('cart.destroy', $item) }}"
                                      onsubmit="return confirm('Hapus item ini dari keranjang?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:text-red-900">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-gray-50">
                    <tr>
                        <td colspan="3" class="px-6 py-4 text-right text-sm font-semibold text-gray-700">Total</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-gray-900">
                            Rp {{ number_format($total, 0, ',', '.') }}
                        </td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    @endif
@endsection
```

**Catatan:** `onsubmit="return confirm(...)"` adalah satu-satunya JavaScript inline yang diizinkan (tidak butuh build tool). Jangan menambah `@vite`/`mix()`. Guard `$product === null` menangani produk yang sudah di-soft-delete.

---

## Task 5 — Badge navbar dan form tambah ke keranjang

### 5.1 Ubah `app/Providers/AppServiceProvider.php`

Tambahkan view composer untuk layout shop. File lengkap:

```php
<?php

namespace App\Providers;

use App\Services\CartService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Model::preventLazyLoading(! app()->isProduction());

        // Badge keranjang: tepat satu query SUM per halaman untuk user login, nol untuk guest.
        View::composer('layouts.shop', function ($view) {
            $count = auth()->check()
                ? app(CartService::class)->itemCount(auth()->id())
                : 0;

            $view->with('cartItemCount', $count);
        });
    }
}
```

### 5.2 Ubah `resources/views/layouts/shop.blade.php`

Tambahkan tautan keranjang (dengan badge untuk user login) setelah tautan Katalog, dan include partial flash/errors di dalam `<main>`. File lengkap:

```blade
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', config('app.name', 'Toko Baju Online'))</title>

        <!-- Fonts -->
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700&display=swap">
    </head>
    <body class="font-sans antialiased bg-gray-50 text-gray-900">
        <header class="bg-white border-b border-gray-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex h-16 items-center justify-between">
                    <a href="{{ route('home') }}" class="text-lg font-bold">Toko Baju</a>

                    <nav class="flex items-center gap-4 text-sm">
                        <a href="{{ route('home') }}"
                           class="{{ request()->routeIs('home') ? 'font-semibold text-gray-900' : 'text-gray-600 hover:text-gray-900' }}">
                            Beranda
                        </a>
                        <a href="{{ route('products.index') }}"
                           class="{{ request()->routeIs('products.*') ? 'font-semibold text-gray-900' : 'text-gray-600 hover:text-gray-900' }}">
                            Katalog
                        </a>
                        <a href="{{ route('cart.index') }}"
                           class="{{ request()->routeIs('cart.*') ? 'font-semibold text-gray-900' : 'text-gray-600 hover:text-gray-900' }}">
                            @auth
                                Keranjang ({{ $cartItemCount }})
                            @else
                                Keranjang
                            @endauth
                        </a>

                        @auth
                            @if (auth()->user()->isAdmin())
                                <a href="{{ route('admin.dashboard') }}" class="text-gray-600 hover:text-gray-900">Admin</a>
                            @endif
                            <span class="hidden sm:inline text-gray-400">{{ auth()->user()->name }}</span>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="text-gray-600 hover:text-gray-900">Keluar</button>
                            </form>
                        @else
                            <a href="{{ route('login') }}" class="text-gray-600 hover:text-gray-900">Masuk</a>
                            <a href="{{ route('register') }}" class="text-gray-600 hover:text-gray-900">Daftar</a>
                        @endauth
                    </nav>
                </div>
            </div>
        </header>

        <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            @include('partials.flash')
            @include('partials.errors')

            @yield('content')
        </main>

        <footer class="border-t border-gray-200 bg-white py-6">
            <p class="text-center text-sm text-gray-500">&copy; {{ date('Y') }} Toko Baju Online</p>
        </footer>
    </body>
</html>
```

**Catatan badge:** tampilan `Keranjang (N)` harus satu baris teks agar mudah diuji (`assertSee('Keranjang (3)')`). Guest melihat "Keranjang" tanpa angka — composer tidak menjalankan query untuk guest, sehingga tes efisiensi query katalog Fase 4 tetap hijau.

### 5.3 Ubah `resources/views/products/show.blade.php`

Tambahkan form "Tambah ke Keranjang" **di dalam cabang `@else` varian tersedia**, tepat setelah blok pesan stok habis (baris `@endif` setelah `<p ... Stok habis ...`), sebelum `@endif` penutup cabang. File lengkap:

```blade
@extends('layouts.shop')

@section('title', $product->name . ' — Toko Baju Online')

@section('content')
    <nav class="text-sm text-gray-500">
        <a href="{{ route('home') }}" class="hover:underline">Beranda</a>
        <span class="mx-1">/</span>
        <a href="{{ route('products.index') }}" class="hover:underline">Katalog</a>
        <span class="mx-1">/</span>
        <a href="{{ route('products.index', ['category' => $product->category->slug]) }}" class="hover:underline">
            {{ $product->category->name }}
        </a>
    </nav>

    <div class="mt-4 grid grid-cols-1 lg:grid-cols-2 gap-8">
        <div>
            @if ($product->images->isEmpty())
                <div class="w-full h-96 flex items-center justify-center rounded-lg bg-gray-100 text-gray-400">
                    Tanpa gambar
                </div>
            @else
                <div class="grid grid-cols-2 gap-3">
                    @foreach ($product->images as $image)
                        <img src="{{ Storage::url($image->image_path) }}"
                             alt="{{ $product->name }}"
                             class="w-full object-cover rounded-lg bg-gray-100 {{ $loop->first ? 'col-span-2 h-96' : 'h-48' }}">
                    @endforeach
                </div>
            @endif
        </div>

        <div>
            <p class="text-sm text-gray-500">{{ $product->category->name }}</p>
            <h1 class="mt-1 text-2xl font-bold">{{ $product->name }}</h1>
            <p class="mt-3 text-2xl font-bold">Rp {{ number_format($product->price, 0, ',', '.') }}</p>
            <p class="mt-1 text-sm text-gray-500">Berat {{ $product->weight_gram }} g</p>

            <div class="mt-6 whitespace-pre-line text-gray-700">{{ $product->description }}</div>

            <div class="mt-6 border-t border-gray-200 pt-6">
                @if ($sizes->isEmpty())
                    <p class="text-sm text-gray-500">Belum ada varian yang tersedia.</p>
                @else
                    <p class="text-sm font-semibold text-gray-700">Ukuran</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach ($sizes as $size)
                            @if ($stockBySize[$size] > 0)
                                <a href="{{ route('products.show', ['slug' => $product->slug, 'size' => $size]) }}"
                                   class="rounded-md border px-3 py-1 text-sm {{ $selectedSize === $size ? 'border-gray-800 bg-gray-800 text-white' : 'border-gray-300 bg-white text-gray-700' }}">
                                    {{ $size }}
                                </a>
                            @else
                                <span class="rounded-md border border-gray-200 bg-gray-100 px-3 py-1 text-sm text-gray-400 line-through">
                                    {{ $size }}
                                </span>
                            @endif
                        @endforeach
                    </div>

                    <p class="mt-4 text-sm font-semibold text-gray-700">Warna</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach ($colors as $color)
                            <a href="{{ route('products.show', ['slug' => $product->slug, 'size' => $selectedSize, 'color' => $color]) }}"
                               class="rounded-md border px-3 py-1 text-sm {{ $selectedColor === $color ? 'border-gray-800 bg-gray-800 text-white' : 'border-gray-300 bg-white text-gray-700' }}">
                                {{ $color }}
                            </a>
                        @endforeach
                    </div>

                    <p class="mt-4 text-sm text-gray-700">
                        Stok: {{ $selectedVariant ? $selectedVariant->stock : 0 }}
                    </p>

                    @if ($selectedVariant && $selectedVariant->stock === 0)
                        <p class="mt-1 text-sm text-red-600">Stok habis untuk kombinasi ini.</p>
                    @endif

                    @if ($selectedVariant && $selectedVariant->stock > 0)
                        <form method="POST" action="{{ route('cart.store') }}" class="mt-4 flex items-end gap-3">
                            @csrf
                            <input type="hidden" name="product_variant_id" value="{{ $selectedVariant->id }}">
                            <div>
                                <label for="quantity" class="block text-sm font-medium text-gray-700">Jumlah</label>
                                <input id="quantity" type="number" name="quantity" value="1" min="1"
                                       max="{{ $selectedVariant->stock }}"
                                       class="mt-1 w-24 rounded-md border-gray-300 shadow-sm">
                            </div>
                            <button type="submit"
                                    class="inline-flex items-center rounded-md border border-transparent bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700">
                                Tambah ke Keranjang
                            </button>
                        </form>
                    @endif
                @endif
            </div>
        </div>
    </div>
@endsection
```

**Catatan:** form hanya muncul bila varian terpilih punya stok > 0. Guest yang mengirim form tetap diarahkan ke login oleh middleware `auth`. Ukuran/warna dipilih lewat query string (pola Fase 4, tanpa JS).

## Task 6 — Feature test `tests/Feature/CartTest.php`

Buat file tes lengkap berikut (17 tes). Jangan mengubah tes lain. Setelah ditambahkan, total tes = 77 + 17 = **94**.

```php
<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class CartTest extends TestCase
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
            'sku' => 'CART-'.Str::upper(Str::random(8)),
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

    public function test_guest_is_redirected_to_login_from_cart()
    {
        $this->get(route('cart.index'))->assertRedirect(route('login'));

        $this->post(route('cart.store'), [])->assertRedirect(route('login'));
    }

    public function test_customer_can_add_variant_to_cart()
    {
        $customer = $this->customer();
        $variant = $this->makeVariant(['stock' => 5]);

        $this->actingAs($customer)
            ->post(route('cart.store'), [
                'product_variant_id' => $variant->id,
                'quantity' => 2,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $customer->id,
            'product_variant_id' => $variant->id,
            'quantity' => 2,
        ]);
    }

    public function test_adding_same_variant_increments_quantity_instead_of_new_row()
    {
        $customer = $this->customer();
        $variant = $this->makeVariant(['stock' => 5]);

        $this->actingAs($customer)->post(route('cart.store'), [
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);
        $this->actingAs($customer)->post(route('cart.store'), [
            'product_variant_id' => $variant->id,
            'quantity' => 2,
        ]);

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $customer->id,
            'product_variant_id' => $variant->id,
            'quantity' => 3,
        ]);
        $this->assertSame(1, CartItem::query()
            ->where('user_id', $customer->id)
            ->where('product_variant_id', $variant->id)
            ->count());
    }

    public function test_customer_cannot_add_more_than_available_stock()
    {
        $customer = $this->customer();
        $variant = $this->makeVariant(['stock' => 2]);

        $this->actingAs($customer)
            ->post(route('cart.store'), [
                'product_variant_id' => $variant->id,
                'quantity' => 3,
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('cart_items', [
            'user_id' => $customer->id,
            'product_variant_id' => $variant->id,
        ]);
    }

    public function test_inactive_variant_cannot_be_added()
    {
        $customer = $this->customer();
        $variant = $this->makeVariant(['stock' => 5, 'is_active' => false]);

        $this->actingAs($customer)
            ->post(route('cart.store'), [
                'product_variant_id' => $variant->id,
                'quantity' => 1,
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('cart_items', [
            'user_id' => $customer->id,
            'product_variant_id' => $variant->id,
        ]);
    }

    public function test_variant_of_inactive_product_cannot_be_added()
    {
        $customer = $this->customer();
        $variant = $this->makeVariant(['stock' => 5], ['is_active' => false]);

        $this->actingAs($customer)
            ->post(route('cart.store'), [
                'product_variant_id' => $variant->id,
                'quantity' => 1,
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('cart_items', [
            'user_id' => $customer->id,
            'product_variant_id' => $variant->id,
        ]);
    }

    public function test_add_to_cart_validates_input()
    {
        $customer = $this->customer();
        $variant = $this->makeVariant(['stock' => 5]);

        $this->actingAs($customer)
            ->post(route('cart.store'), [
                'product_variant_id' => 999999,
                'quantity' => 1,
            ])
            ->assertSessionHasErrors('product_variant_id');

        $this->actingAs($customer)
            ->post(route('cart.store'), [
                'product_variant_id' => $variant->id,
                'quantity' => 0,
            ])
            ->assertSessionHasErrors('quantity');
    }

    public function test_customer_can_update_cart_item_quantity()
    {
        $customer = $this->customer();
        $variant = $this->makeVariant(['stock' => 5]);
        $item = $this->addCartItem($customer, $variant, 1);

        $this->actingAs($customer)
            ->patch(route('cart.update', $item), ['quantity' => 4])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('cart_items', [
            'id' => $item->id,
            'quantity' => 4,
        ]);
    }

    public function test_update_quantity_cannot_exceed_stock()
    {
        $customer = $this->customer();
        $variant = $this->makeVariant(['stock' => 5]);
        $item = $this->addCartItem($customer, $variant, 2);

        $this->actingAs($customer)
            ->patch(route('cart.update', $item), ['quantity' => 6])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('cart_items', [
            'id' => $item->id,
            'quantity' => 2,
        ]);
    }

    public function test_update_quantity_must_be_at_least_one()
    {
        $customer = $this->customer();
        $variant = $this->makeVariant(['stock' => 5]);
        $item = $this->addCartItem($customer, $variant, 1);

        $this->actingAs($customer)
            ->patch(route('cart.update', $item), ['quantity' => 0])
            ->assertSessionHasErrors('quantity');

        $this->assertDatabaseHas('cart_items', [
            'id' => $item->id,
            'quantity' => 1,
        ]);
    }

    public function test_customer_can_remove_cart_item()
    {
        $customer = $this->customer();
        $variant = $this->makeVariant(['stock' => 5]);
        $item = $this->addCartItem($customer, $variant, 2);

        $this->actingAs($customer)
            ->delete(route('cart.destroy', $item))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('cart_items', ['id' => $item->id]);
    }

    public function test_customer_cannot_modify_another_users_cart_item()
    {
        $owner = $this->customer();
        $other = $this->customer();
        $variant = $this->makeVariant(['stock' => 5]);
        $item = $this->addCartItem($owner, $variant, 1);

        $this->actingAs($other)
            ->patch(route('cart.update', $item), ['quantity' => 5])
            ->assertNotFound();

        $this->actingAs($other)
            ->delete(route('cart.destroy', $item))
            ->assertNotFound();

        $this->assertDatabaseHas('cart_items', [
            'id' => $item->id,
            'quantity' => 1,
        ]);
    }

    public function test_cart_shows_subtotal_and_total_from_database_prices()
    {
        $customer = $this->customer();
        $variant = $this->makeVariant(
            ['stock' => 10],
            ['name' => 'Kemeja Uji', 'slug' => 'kemeja-uji', 'price' => 100000]
        );
        $this->addCartItem($customer, $variant, 2);

        $this->actingAs($customer)
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Kemeja Uji')
            ->assertSee('M / Hitam')
            ->assertSee('Rp 200.000');

        // Harga di database berubah => total halaman ikut berubah (sumbernya DB, bukan input).
        $product = Product::query()->findOrFail($variant->product_id);
        $product->update(['price' => 125000]);

        $this->actingAs($customer)
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Rp 125.000')
            ->assertSee('Rp 250.000')
            ->assertDontSee('Rp 200.000');
    }

    public function test_cart_page_eager_loads_variants_and_products()
    {
        $customer = $this->customer();
        $variantA = $this->makeVariant(['stock' => 5]);
        $variantB = $this->makeVariant(['stock' => 5]);
        $this->addCartItem($customer, $variantA, 1);
        $this->addCartItem($customer, $variantB, 1);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($customer)->get(route('cart.index'))->assertOk();

        $queries = DB::getQueryLog();
        $variantQueries = array_filter($queries, function ($query) {
            return Str::contains($query['query'], 'from "product_variants"');
        });
        $productQueries = array_filter($queries, function ($query) {
            return Str::contains($query['query'], 'from "products"');
        });

        $this->assertCount(1, $variantQueries);
        $this->assertCount(1, $productQueries);
    }

    public function test_navbar_badge_shows_total_quantity_with_single_query()
    {
        $customer = $this->customer();
        $variantA = $this->makeVariant(['stock' => 10]);
        $variantB = $this->makeVariant(['stock' => 10]);
        $this->addCartItem($customer, $variantA, 2);
        $this->addCartItem($customer, $variantB, 1);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($customer)
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('Keranjang (3)');

        $queries = DB::getQueryLog();
        $cartQueries = array_filter($queries, function ($query) {
            return Str::contains($query['query'], 'from "cart_items"');
        });

        $this->assertCount(1, $cartQueries);
    }

    public function test_empty_cart_shows_empty_state()
    {
        $this->actingAs($this->customer())
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Keranjang masih kosong.');
    }

    public function test_product_detail_page_shows_add_to_cart_form()
    {
        $variant = $this->makeVariant(
            ['stock' => 5],
            ['name' => 'Kemeja Form', 'slug' => 'kemeja-form']
        );

        $this->get(route('products.show', 'kemeja-form'))
            ->assertOk()
            ->assertSee('Tambah ke Keranjang')
            ->assertSee('name="product_variant_id"', false)
            ->assertSee('value="'.$variant->id.'"', false);
    }
}
```

**Catatan penting saat menjalankan tes:**

- `makeVariant()` memakai atribut eksplisit; jangan mengakses relasi (`$variant->product`) tanpa `load()`/`with()` karena `preventLazyLoading` aktif dan akan melempar `LazyLoadingViolationException`.
- Prefix tabel SQLite memakai tanda kutip ganda (`from "cart_items"`), makanya filter query memakai `from "..."`.
- Setelah `DB::flushQueryLog()` panggil `DB::enableQueryLog()` sebelum request; matikan log tidak diperlukan.
- Tes hanya menambah file baru; jangan mengubah `CatalogTest` (77 tes lama harus tetap lolos).

## Task 7 — Jalankan dan verifikasi

### 7.1 Feature test

```powershell
php artisan test
```

Hasil yang diharapkan: **94 passed** (77 tes lama + 17 tes `CartTest`). Jika ada yang merah, perbaiki dulu sebelum lanjut.

Jalankan khusus keranjang bila perlu isolasi:

```powershell
php artisan test --filter=CartTest
```

### 7.2 Cek route

```powershell
php artisan route:list --name=cart
```

Harus muncul **4 route**: `cart.index`, `cart.store`, `cart.update`, `cart.destroy`, semua dengan middleware `auth` (plus `web`).

### 7.3 Verifikasi manual (live MySQL)

Persiapan: `php artisan serve --port=8123` di terminal terpisah (PowerShell 5.1 tidak mendukung `&&`; jangan gabung perintah). Buka `http://127.0.0.1:8123`.

| No | Langkah | Hasil yang diharapkan |
|----|---------|----------------------|
| 1 | Guest buka `/cart` | Dialihkan ke `/login` |
| 2 | Guest buka detail produk, klik "Tambah ke Keranjang" | Dialihkan ke `/login` |
| 3 | Login `customer@example.com` / `password`, tambah varian qty 2 | Kembali ke detail, flash "Produk ditambahkan ke keranjang.", navbar "Keranjang (2)" |
| 4 | Tambah varian yang sama qty 1 | Badge menjadi "Keranjang (3)"; keranjang tetap **satu baris** qty 3 |
| 5 | Set qty melebihi stok saat tambah (atau ubah qty di keranjang > stok) | Flash error "Jumlah melebihi stok yang tersedia (N).", data tidak berubah |
| 6 | Buka `/cart` | Tabel item: nama produk, ukuran/warna/SKU, harga, qty, subtotal, total |
| 7 | Ubah qty valid lalu klik "Ubah" | Qty & subtotal/total berubah, flash sukses |
| 8 | Klik "Hapus" | Item hilang, flash sukses; jika kosong tampil "Keranjang masih kosong." |
| 9 | Login admin, ubah harga produk (menu admin), lalu buka keranjang customer | Total ikut berubah sesuai harga DB terbaru |
| 10 | Nonaktifkan varian via admin, coba tambah varian itu | Ditolak dengan pesan "Varian produk tidak tersedia." |
| 11 | Coba akses `/cart/items/{id}` milik user lain (ubah URL id) | HTTP 404 |
| 12 | Guest buka beranda/katalog | Navbar hanya "Keranjang" (tanpa angka) |

Catatan: tampilan mungkin belum rapi karena pipeline aset (Tailwind) baru diperbaiki di **Fase 9**. Fokus verifikasi pada perilaku, bukan estetika.

### 7.4 Cek query manual (opsional, lewat tes)

Efisiensi query sudah dibuktikan otomatis di `test_cart_page_eager_loads_variants_and_products` dan `test_navbar_badge_shows_total_quantity_with_single_query`. Jangan menambah `DB::listen` permanen di kode aplikasi.

---

## Task 8 — Commit

Commit **hanya** file Fase 5. Jangan menyertakan `plans/`, `.agents/`, `skills-lock.json`, atau file tak terkait.

```powershell
git add app/Models/CartItem.php
git add app/Exceptions/OutOfStockException.php
git add app/Services/CartService.php
git add app/Http/Requests/StoreCartItemRequest.php
git add app/Http/Requests/UpdateCartItemRequest.php
git add app/Http/Controllers/CartController.php
git add resources/views/partials/flash.blade.php
git add resources/views/partials/errors.blade.php
git add resources/views/cart/index.blade.php
git add resources/views/layouts/shop.blade.php
git add resources/views/products/show.blade.php
git add app/Providers/AppServiceProvider.php
git add routes/web.php
git add tests/Feature/CartTest.php
```

```powershell
git status
git commit -m "feat: shopping cart with stock validation, totals, and navbar badge"
```

Periksa `git status` sebelum commit: hanya 14 file di atas yang boleh masuk staging (ditambah file lama yang memang sudah berubah pada fase sebelumnya bila ada). Jangan `git add .`.

---

## Checklist Akhir Fase 5

- [ ] `CartItem` punya relasi `variant()` dan `productVariant()`.
- [ ] `OutOfStockException` dan `CartService` dibuat sesuai Task 1.
- [ ] `StoreCartItemRequest` & `UpdateCartItemRequest` dibuat sesuai Task 2.
- [ ] `CartController` + 4 route `auth` dibuat sesuai Task 3.
- [ ] Partial `partials/flash` & `partials/errors` dan view `cart/index` dibuat.
- [ ] Layout shop menampilkan "Keranjang (N)" untuk login dan "Keranjang" untuk guest; include flash/errors.
- [ ] Form tambah ke keranjang muncul di detail produk (hanya jika stok > 0).
- [ ] `CartTest` berisi 17 tes dan **semua hijau**.
- [ ] Total `php artisan test` = **94 passed**.
- [ ] Verifikasi manual tabel 7.3 lolos.
- [ ] Commit dibuat dengan pesan sesuai Task 8.

---

## Troubleshooting

| Gejala | Penyebab | Solusi |
|--------|----------|--------|
| `SQLSTATE... UNIQUE constraint failed: cart_items.user_id, cart_items.product_variant_id` | Insert baris baru padahal varian sudah ada | Pastikan `add()` memakai `firstOrNew`/`updateOrCreate` sesuai Task 1 — jangan `create()` langsung |
| `LazyLoadingViolationException` saat buka keranjang/detail | Akses relasi tanpa eager load | `CartService::itemsFor()` wajib `with(['variant.product'])`; `store()` wajib `with('product')` |
| `Call to undefined method ... integer()` | Memakai API Laravel versi lebih baru | Gunakan `$request->validated()` lalu cast `(int)` seperti pada dokumen |
| Tes badge `assertSee('Keranjang (3)')` gagal | Teks terpecah baris/angka di posisi berbeda | Pastikan layout menulis `Keranjang ({{ $cartItemCount }})` dalam satu baris teks |
| Tes query badge dapat 2 query `cart_items` | Composer jalan dobel atau badge dihitung lagi di controller | Composer hanya di `layouts.shop`; controller jangan memanggil `itemCount()` |
| Guest bisa buka `/cart` | Grup route tanpa middleware `auth` | Cek Task 3.2 |
| Total keranjang 0 padahal item ada | Product soft-deleted / relasi tidak ter-load / salah sumber harga | Cek `with(['variant.product'])`, guard null, dan `variant->product->price` |
| Item user lain bisa diubah | Cek ownership terlewat | `ensureOwnedByCurrentUser()` di `update()` dan `destroy()` |
| `Route [cart.update] not defined` | Route belum ditambahkan / typo nama | Cek Task 3.2 dan `php artisan route:list --name=cart` |
| Halaman tampak tanpa gaya | Pipeline aset (Tailwind) memang belum berfungsi sampai Fase 9 | Wajar; jangan mengubah layout/asset di fase ini |

---

## Larangan (jangan dilakukan di Fase 5)

1. **Jangan** membuat checkout, order, pembayaran, alamat, atau pengurangan stok. Itu Fase 6.
2. **Jangan** mengubah skema database atau migration. Tabel `cart_items` sudah cukup.
3. **Jangan** mengubah `phpunit.xml`, `composer.json`, atau konfigurasi environment.
4. **Jangan** menambahkan `@vite`/`mix()` atau JavaScript framework; pipeline aset diperbaiki di Fase 9.
5. **Jangan** membuat keranjang guest/session. Keranjang wajib berbasis `user_id`.
6. **Jangan** menghitung total dari input/request/session; selalu dari `products.price` DB.
7. **Jangan** memakai `?->`, `str_contains()`, atau sintaks PHP 8 lain (proyek PHP 7.4).
8. **Jangan** mengubah tes lama agar hijau; tes lama harus tetap lolos apa adanya.
9. **Jangan** commit `plans/`, `.agents/`, `skills-lock.json`, atau file di luar daftar Task 8.
10. **Jangan** menjalankan `php artisan migrate:fresh`/`db:wipe` pada database kerja tanpa izin.

---

## Struktur Akhir Fase 5

```
app/
├── Exceptions/
│   └── OutOfStockException.php          (baru)
├── Http/
│   ├── Controllers/
│   │   └── CartController.php           (baru)
│   └── Requests/
│       ├── StoreCartItemRequest.php     (baru)
│       └── UpdateCartItemRequest.php    (baru)
├── Models/
│   └── CartItem.php                     (ubah: alias variant)
├── Providers/
│   └── AppServiceProvider.php           (ubah: view composer badge)
└── Services/
    └── CartService.php                  (baru)

resources/views/
├── cart/
│   └── index.blade.php                  (baru)
├── layouts/
│   └── shop.blade.php                   (ubah: badge + flash/errors)
├── partials/
│   ├── errors.blade.php                 (baru)
│   └── flash.blade.php                  (baru)
└── products/
    └── show.blade.php                   (ubah: form tambah keranjang)

routes/
└── web.php                              (ubah: 4 route keranjang)

tests/Feature/
└── CartTest.php                         (baru, 17 tes)
```

Setelah selesai: jalankan `php artisan test`, pastikan 94 hijau, lakukan verifikasi manual, lalu commit sesuai Task 8. Laporkan hasilnya ke user secara ringkas (jumlah tes, route baru, bukti manual) dan **berhenti** — jangan lanjut ke Fase 6 tanpa instruksi.
