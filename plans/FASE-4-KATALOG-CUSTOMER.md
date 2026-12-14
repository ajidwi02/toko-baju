# FASE 4: Katalog (Customer) — Toko Baju Online

Sumber: `PLANNING.md` (versi 2), bagian 4.1 (Area Publik/Customer), bagian 3.8 (peta query → index), dan bagian 7 Roadmap Pengerjaan, Fase 4.

Dokumen ini adalah panduan eksekusi bertahap untuk **junior programmer** dan **model agent AI**. Kerjakan satu task per satu waktu, berurutan. Jangan menambah fitur di luar dokumen ini tanpa konfirmasi.

---

## Tujuan Fase 4

Customer/guest dapat melihat katalog dari sisi publik:

1. Beranda `/` berisi hero singkat + **produk terbaru** yang aktif.
2. Katalog `/products`: **filter kategori**, **pencarian nama** (`LIKE`), **pagination**.
3. Daftar kategori di-cache 1 jam (`Cache::remember('categories', 3600, ...)`) dan cache dihapus saat admin mengubah kategori.
4. Katalog memuat gambar utama dengan eager loading (`with(['primaryImage'])`) — **tidak boleh** query gambar per produk di dalam loop.
5. Halaman detail `/products/{slug}`: galeri gambar, pilih ukuran/warna, tampilkan stok.
6. Produk `is_active = false` dan produk soft-deleted **tidak tampil** di semua halaman customer.

## Definisi Selesai (DoD)

- [ ] Guest dapat membuka beranda, katalog, dan detail produk tanpa login.
- [ ] Produk nonaktif / terhapus tidak tampil di beranda maupun katalog; detailnya 404.
- [ ] Halaman katalog menghasilkan **≤ 5 query** (dibuktikan feature test dengan `DB::enableQueryLog()`).
- [ ] Query gambar produk di katalog hanya **1 query** untuk seluruh halaman (dibuktikan feature test).
- [ ] Cache kategori terbentuk saat halaman katalog dibuka dan terhapus saat admin mengubah kategori.
- [ ] Seluruh tes otomatis hijau (`php artisan test`), total **77 tes** (60 tes lama + 17 tes baru).

---

## Prasyarat

- Fase 0–3 selesai (commit terakhir `7987ac2`): Laravel 8.83, PHP 7.4, Breeze Blade, middleware `admin`, CRUD admin lengkap.
- Database `toko_baju` ter-seed: 5 kategori, 20 produk contoh (sebagian punya varian & gambar).
- `php artisan storage:link` sudah dijalankan. Jika gambar 404, jalankan ulang.
- `phpunit.xml` memakai SQLite in-memory + `CACHE_DRIVER=array`. **Jangan** diubah.
- Akun seeder: `admin@example.com` / `customer@example.com`, password `password`.

---

## Catatan Lingkungan (WAJIB DIBACA)

Proyek memakai **Laravel 8.83 + PHP 7.4 + Breeze 1.10 (Laravel Mix, bukan Vite)**.

| Topik | Laravel 9+/terbaru | Di proyek ini |
|-------|--------------------|---------------|
| Aset frontend | `@vite([...])` | **Tidak ada Vite** (`Illuminate\Foundation\Vite` tidak ada). Layout lama memuat baris `@vite(...)` yang tampil sebagai teks literal. Pipeline aset (Mix) sedang rusak — perbaikan aset adalah urusan **Fase 9**. |
| Pemilihan varian | Alpine/JS | **Server-side lewat query string** (`?size=M&color=Hitam`). Jangan bergantung pada Alpine karena aset JS belum termuat. |
| Nullsafe operator `?->` | Tersedia | **Tidak tersedia di PHP 7.4.** Jangan dipakai. |
| `str_contains()` | PHP 8 | Tidak ada. Di tes gunakan `Str::contains()`. |
| Helper query builder | `->whereLike()` | Tidak ada. Pakai `->where('name', 'like', '%'.$search.'%')`. |
| Layout publik | — | Buat `layouts/shop.blade.php` **tanpa** baris `@vite` (agar tidak ada teks literal di halaman customer). |

**Fakta skema & model yang mengikat Fase 4:**

| Sumber | Yang dipakai |
|--------|--------------|
| `products` | `is_active` bool default true; SoftDeletes; `price` Rupiah utuh; kolom `slug` unik |
| `product_images` | `is_primary` bool; `sort_order` unsignedSmallInteger; file relatif di disk `public` |
| `product_variants` | `size` varchar(10); `color` varchar(30); `stock` unsignedInteger; `is_active` bool |
| `Product` model | scope `active()`; relasi `category()`, `images()`, `primaryImage()`, `variants()` |
| `Category` model | relasi `products()`; Fase 4 menambah `cached()` + `forgetCached()` |

**Jebakan yang wajib diingat:**

1. `Model::preventLazyLoading()` aktif di local/testing. Setiap relasi yang dipakai di view **wajib** di-eager load (`with(...)`), termasuk `category`, `primaryImage`, `images`, dan `variants`. Melanggar = exception 500 saat tes.
2. `Cache::remember('categories', ...)` memakai driver `array` saat tes. Cache array **bertahan antar tes dalam satu proses**, sehingga `tests/Feature/CatalogTest.php` wajib `Cache::flush()` di `setUp()` agar tidak memakai kategori basi dari tes sebelumnya (id beda database).
3. Filter kategori harus memakai koleksi kategori yang sudah di-cache (`firstWhere('slug', ...)`), **bukan** query `Category::where()` baru — kalau tidak, query katalog membengkak dan cache tidak berguna.
4. Pencarian memakai `LIKE` dengan **binding**, jangan string interpolation langsung ke SQL (meski Eloquent `where` sudah aman, tetap gunakan parameter).
5. Detail produk wajib memakai `->active()` dan `firstOrFail()`; produk nonaktif/soft-deleted harus 404, bukan tampil.
6. Pagination memakai `->withQueryString()` agar filter `q`/`category` tidak hilang saat pindah halaman.
7. Jangan menambahkan tombol "Tambah ke Keranjang" — keranjang adalah Fase 5.

---

## Peta File yang Dibuat/Diubah

| Aksi | File |
|------|------|
| Ubah | `app/Models/Category.php` (tambah `cached()` + `forgetCached()`) |
| Ubah | `app/Http/Controllers/Admin/CategoryController.php` (invalidasi cache di store/update/destroy) |
| Buat | `app/Http/Controllers/HomeController.php` |
| Buat | `app/Http/Controllers/ProductController.php` (publik; namespace root) |
| Buat | `resources/views/layouts/shop.blade.php` |
| Buat | `resources/views/home.blade.php` |
| Buat | `resources/views/products/_card.blade.php` |
| Buat | `resources/views/products/index.blade.php` |
| Buat | `resources/views/products/show.blade.php` |
| Ubah | `routes/web.php` (route `home`, `products.index`, `products.show`) |
| Buat | `tests/Feature/CatalogTest.php` |
| Ubah | `tests/Feature/ExampleTest.php` (tambah `use RefreshDatabase;` karena `/` kini query DB) |

---

## Task 1 — Cache daftar kategori (model + invalidasi admin)

**Mengapa:** `PLANNING.md` Fase 4 mewajibkan `Cache::remember('categories', 3600, ...)` dan cache dihapus saat admin mengubah kategori. Kunci cache disimpan di satu tempat (model) agar tidak salah ketik di beberapa controller.

### 1.1 Ganti isi `app/Models/Category.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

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

    /**
     * Daftar kategori untuk area customer, di-cache 1 jam.
     */
    public static function cached()
    {
        return Cache::remember('categories', 3600, function () {
            return static::orderBy('name')->get();
        });
    }

    /**
     * Hapus cache daftar kategori. Panggil setiap kali data kategori berubah.
     */
    public static function forgetCached(): void
    {
        Cache::forget('categories');
    }
}
```

**Catatan:** `static::orderBy(...)->get()` di dalam closure aman; model tidak memuat relasi sehingga tidak kena `preventLazyLoading`.

### 1.2 Ubah `app/Http/Controllers/Admin/CategoryController.php`

Tambahkan tiga baris invalidasi (ditandai komentar) **setelah** operasi database berhasil. Versi lengkap file setelah perubahan:

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::withCount('products')
            ->orderBy('name')
            ->paginate(10);

        return view('admin.categories.index', compact('categories'));
    }

    public function create()
    {
        return view('admin.categories.create');
    }

    public function store(CategoryRequest $request)
    {
        $data = $request->validated();
        $data['slug'] = $this->generateUniqueSlug($data['name']);

        Category::create($data);
        Category::forgetCached();

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'Kategori berhasil dibuat.');
    }

    public function edit(Category $category)
    {
        return view('admin.categories.edit', compact('category'));
    }

    public function update(CategoryRequest $request, Category $category)
    {
        $data = $request->validated();

        // Slug hanya dibuat ulang jika nama berubah, agar URL lama tidak pecah.
        if ($data['name'] !== $category->name) {
            $data['slug'] = $this->generateUniqueSlug($data['name'], $category->id);
        }

        $category->update($data);
        Category::forgetCached();

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Category $category)
    {
        // Produk yang sudah soft-delete TETAP menahan FK RESTRICT.
        if ($category->products()->withTrashed()->exists()) {
            return redirect()
                ->route('admin.categories.index')
                ->with('error', 'Kategori tidak bisa dihapus karena masih memiliki produk (termasuk produk yang sudah dihapus).');
        }

        $category->delete();
        Category::forgetCached();

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'Kategori berhasil dihapus.');
    }

    /**
     * Buat slug unik dari nama, mis. "Kaos Polos" -> "kaos-polos".
     * Jika sudah dipakai: "kaos-polos-1", "kaos-polos-2", dst.
     */
    private function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        if ($base === '') {
            $base = 'kategori';
        }

        $slug = $base;
        $counter = 1;

        while ($this->slugExists($slug, $ignoreId)) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }

    private function slugExists(string $slug, ?int $ignoreId): bool
    {
        return Category::where('slug', $slug)
            ->when($ignoreId, function ($query) use ($ignoreId) {
                $query->where('id', '!=', $ignoreId);
            })
            ->exists();
    }
}
```

**Mengapa invalidasi tidak di dalam transaksi:** operasi kategori satu baris, dan cache adalah data turunan. Jika redirect gagal, cache tetap bersih (aman); lebih buruk cache basi daripada cache terhapus.

---

## Task 2 — Route publik, layout shop, dan beranda

### 2.1 Ganti isi `routes/web.php` (versi final Fase 4)

```php
<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ProductImageController;
use App\Http\Controllers\Admin\ProductVariantController;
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

**Perhatikan:**

- `AdminProductController` adalah alias import untuk `App\Http\Controllers\Admin\ProductController`; controller publik memakai nama `ProductController` (sesuai `PLANNING.md` bagian 6).
- Route publik diletakkan **sebelum** grup admin, tetapi tidak akan bentrok karena prefix berbeda.
- `/products/{slug}` tidak memakai route model binding (param bukan `{product}`), sehingga query + 404 ditangani controller.

### 2.2 Buat `app/Http/Controllers/HomeController.php`

```php
<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;

class HomeController extends Controller
{
    public function index()
    {
        $categories = Category::cached();

        // Hanya produk aktif; eager load agar tidak N+1 dan aman dari preventLazyLoading.
        $products = Product::query()
            ->active()
            ->with(['primaryImage', 'category'])
            ->latest('id')
            ->take(8)
            ->get();

        return view('home', compact('categories', 'products'));
    }
}
```

### 2.3 Buat `resources/views/layouts/shop.blade.php`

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
            @yield('content')
        </main>

        <footer class="border-t border-gray-200 bg-white py-6">
            <p class="text-center text-sm text-gray-500">&copy; {{ date('Y') }} Toko Baju Online</p>
        </footer>
    </body>
</html>
```

**Catatan aset:** baris `@vite(...)`/`mix(...)` **sengaja tidak ditambahkan** selama pipeline aset rusak (lihat Catatan Lingkungan). Kelas Tailwind belum aktif sampai Fase 9 memperbaiki build; struktur HTML & alur tetap benar dan teruji.

### 2.4 Buat `resources/views/home.blade.php`

```blade
@extends('layouts.shop')

@section('title', 'Beranda — Toko Baju Online')

@section('content')
    <section class="rounded-xl bg-white p-8 shadow-sm">
        <h1 class="text-3xl font-bold">Toko Baju Online</h1>
        <p class="mt-2 text-gray-600">Pilih pakaian favoritmu dari koleksi terbaru kami.</p>
        <a href="{{ route('products.index') }}"
           class="mt-4 inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
            Lihat Semua Produk
        </a>
    </section>

    @if ($categories->isNotEmpty())
        <section class="mt-8">
            <div class="flex flex-wrap gap-2">
                @foreach ($categories as $category)
                    <a href="{{ route('products.index', ['category' => $category->slug]) }}"
                       class="rounded-full border border-gray-300 bg-white px-3 py-1 text-sm text-gray-700 hover:border-gray-400">
                        {{ $category->name }}
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <section class="mt-8">
        <h2 class="text-xl font-semibold">Produk Terbaru</h2>

        <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            @forelse ($products as $product)
                @include('products._card', ['product' => $product])
            @empty
                <p class="text-gray-500">Belum ada produk yang tersedia.</p>
            @endforelse
        </div>
    </section>
@endsection
```

---

## Task 3 — Katalog `/products` (filter, search, pagination)

### 3.1 Buat `app/Http/Controllers/ProductController.php`

Satu controller publik berisi `index` dan `show` (dipakai juga di Task 4).

```php
<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $categories = Category::cached();

        $search = trim((string) $request->query('q', ''));
        $categorySlug = trim((string) $request->query('category', ''));

        // Eager load gambar utama + kategori: mencegah N+1 dan aman dari preventLazyLoading.
        $query = Product::query()
            ->active()
            ->with(['primaryImage', 'category']);

        if ($categorySlug !== '') {
            // Filter memakai koleksi cache, BUKAN query kategori baru.
            $category = $categories->firstWhere('slug', $categorySlug);

            if ($category === null) {
                abort(404);
            }

            $query->where('category_id', $category->id);
        }

        if ($search !== '') {
            $query->where('name', 'like', '%'.$search.'%');
        }

        $products = $query->latest('id')->paginate(12)->withQueryString();

        return view('products.index', compact('products', 'categories', 'search', 'categorySlug'));
    }

    public function show(Request $request, $slug)
    {
        $product = Product::query()
            ->active()
            ->with([
                'category',
                'images' => function ($query) {
                    $query->orderByDesc('is_primary')->orderBy('sort_order')->orderBy('id');
                },
                'variants' => function ($query) {
                    $query->where('is_active', true)->orderBy('size')->orderBy('color');
                },
            ])
            ->where('slug', $slug)
            ->firstOrFail();

        $stockBySize = $product->variants
            ->groupBy('size')
            ->map(function ($variants) {
                return $variants->sum('stock');
            });

        $sizes = $product->variants->pluck('size')->unique()->values();

        // Default: ukuran pertama yang masih punya stok; jika semua habis, ukuran pertama.
        $defaultSize = $sizes->first(function ($size) use ($stockBySize) {
            return $stockBySize[$size] > 0;
        });

        if ($defaultSize === null) {
            $defaultSize = $sizes->first();
        }

        $selectedSize = (string) $request->query('size', '');
        if (! $sizes->contains($selectedSize)) {
            $selectedSize = (string) $defaultSize;
        }

        $colors = $product->variants
            ->where('size', $selectedSize)
            ->pluck('color')
            ->unique()
            ->values();

        // Default warna: warna pertama yang stoknya > 0 pada ukuran terpilih.
        $defaultVariant = $product->variants
            ->where('size', $selectedSize)
            ->first(function ($variant) {
                return $variant->stock > 0;
            });

        $defaultColor = $defaultVariant ? $defaultVariant->color : $colors->first();

        $selectedColor = (string) $request->query('color', '');
        if (! $colors->contains($selectedColor)) {
            $selectedColor = (string) $defaultColor;
        }

        $selectedVariant = $product->variants->first(function ($variant) use ($selectedSize, $selectedColor) {
            return $variant->size === $selectedSize && $variant->color === $selectedColor;
        });

        return view('products.show', compact(
            'product',
            'sizes',
            'selectedSize',
            'colors',
            'selectedColor',
            'selectedVariant',
            'stockBySize'
        ));
    }
}
```

**Anggaran query katalog (target ≤ 5):**

| # | Query | Kapan |
|---|-------|-------|
| 1 | `select * from categories order by name` | hanya saat cache kosong (setelah admin ubah kategori / cache clear) |
| 2 | `select count(*) from products where is_active = 1 ...` | pagination |
| 3 | `select * from products ... order by id desc limit 12` | data halaman |
| 4 | `select * from product_images where is_primary = 1 and product_id in (...)` | eager load `primaryImage` (satu query untuk semua produk halaman) |

Saat cache sudah terisi, halaman katalog hanya **3 query**.

### 3.2 Buat `resources/views/products/_card.blade.php`

Partial kartu produk, dipakai beranda & katalog. **Wajib** `$product` sudah memuat `primaryImage` dan `category`.

```blade
<a href="{{ route('products.show', $product->slug) }}"
   class="block bg-white rounded-lg shadow-sm overflow-hidden hover:shadow-md transition">
    @if ($product->primaryImage)
        <img src="{{ Storage::url($product->primaryImage->image_path) }}"
             alt="{{ $product->name }}"
             class="w-full h-56 object-cover bg-gray-100">
    @else
        <div class="w-full h-56 flex items-center justify-center bg-gray-100 text-sm text-gray-400">
            Tanpa gambar
        </div>
    @endif

    <div class="p-4">
        <p class="text-xs uppercase tracking-wide text-gray-500">{{ $product->category->name }}</p>
        <h3 class="mt-1 font-semibold text-gray-900">{{ $product->name }}</h3>
        <p class="mt-2 font-bold text-gray-900">Rp {{ number_format($product->price, 0, ',', '.') }}</p>
    </div>
</a>
```

### 3.3 Buat `resources/views/products/index.blade.php`

```blade
@extends('layouts.shop')

@section('title', 'Katalog — Toko Baju Online')

@section('content')
    <h1 class="text-2xl font-bold">Katalog</h1>

    <form method="GET" action="{{ route('products.index') }}" class="mt-4 flex flex-wrap items-center gap-2">
        @if ($categorySlug !== '')
            <input type="hidden" name="category" value="{{ $categorySlug }}">
        @endif

        <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama produk..."
               class="w-72 rounded-md border-gray-300 shadow-sm">

        <button type="submit"
                class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
            Cari
        </button>

        @if ($search !== '' || $categorySlug !== '')
            <a href="{{ route('products.index') }}" class="text-sm text-gray-600 hover:underline">Reset</a>
        @endif
    </form>

    <div class="mt-4 flex flex-wrap gap-2">
        <a href="{{ route('products.index', $search !== '' ? ['q' => $search] : []) }}"
           class="rounded-full border px-3 py-1 text-sm {{ $categorySlug === '' ? 'border-gray-800 bg-gray-800 text-white' : 'border-gray-300 bg-white text-gray-700 hover:border-gray-400' }}">
            Semua
        </a>

        @foreach ($categories as $category)
            <a href="{{ route('products.index', array_filter(['category' => $category->slug, 'q' => $search])) }}"
               class="rounded-full border px-3 py-1 text-sm {{ $categorySlug === $category->slug ? 'border-gray-800 bg-gray-800 text-white' : 'border-gray-300 bg-white text-gray-700 hover:border-gray-400' }}">
                {{ $category->name }}
            </a>
        @endforeach
    </div>

    <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        @forelse ($products as $product)
            @include('products._card', ['product' => $product])
        @empty
            <p class="text-gray-500">Tidak ada produk yang cocok.</p>
        @endforelse
    </div>

    <div class="mt-6">
        {{ $products->links() }}
    </div>
@endsection
```

**Catatan:** `array_filter` membuang `q` kosong agar URL chip kategori tetap bersih. Filter kategori yang tidak dikenal sengaja menghasilkan **404** (bukan daftar kosong) supaya URL salah tidak diindeks mesin pencari.

---

## Task 4 — Halaman detail produk

### 4.1 Buat `resources/views/products/show.blade.php`

Pemilihan varian dilakukan **server-side** lewat query string (tanpa JavaScript), sesuai Catatan Lingkungan.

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
                @endif
            </div>
        </div>
    </div>
@endsection
```

### 4.2 Perilaku pemilihan varian (server-side)

| Aksi user | URL | Hasil |
|-----------|-----|-------|
| Buka detail | `/products/kaos-premium` | Ukuran pertama **yang masih punya stok** dipilih otomatis (jika semua habis: ukuran pertama); warna pertama yang stoknya > 0 dipilih |
| Klik ukuran `M` | `?size=M` | Daftar warna dihitung ulang untuk ukuran M; warna pertama dipilih |
| Klik warna `Putih` | `?size=M&color=Putih` | Stok menampilkan stok kombinasi M/Putih |
| Ukuran total stok 0 | — | Dirender `<span>` dicoret, tidak bisa diklik |
| Varian `is_active = false` | — | Tidak pernah dirender (query `variants` memfilter `is_active`) |
| Parameter `size`/`color` tidak valid (URL dimanipulasi) | — | Fallback ke ukuran/warna pertama yang tersedia (bukan error) |
| Produk nonaktif / soft-deleted | — | `404` lewat `->active()->firstOrFail()` |

**Stok per ukuran** dihitung dari jumlah stok semua warna pada ukuran itu (`$stockBySize`). Ini hanya untuk menonaktifkan tombol ukuran; stok yang ditampilkan di halaman adalah stok kombinasi ukuran+warna yang dipilih.

**Larangan:** jangan menambahkan form "Tambah ke Keranjang" di fase ini — tombol itu milik Fase 5.

---

## Task 5 — Feature test `tests/Feature/CatalogTest.php`

Buat file baru berisi 17 tes. **Jangan** mengubah tes lama, kecuali satu hal: `tests/Feature/ExampleTest.php` sudah meng-import `RefreshDatabase` tetapi belum memakai trait-nya. Karena route `/` sekarang menyentuh database, tambahkan `use RefreshDatabase;` di dalam class `ExampleTest`:

```php
<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Cache array & query log bertahan antar tes dalam satu proses; pastikan bersih.
        Cache::flush();
        DB::flushQueryLog();
    }

    public function test_guest_can_view_home_with_latest_active_products()
    {
        $category = Category::factory()->create();

        foreach (range(1, 9) as $i) {
            Product::factory()->create([
                'category_id' => $category->id,
                'name' => 'Produk '.str_pad($i, 2, '0', STR_PAD_LEFT),
                'slug' => 'produk-'.$i,
            ]);
        }

        Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Produk Nonaktif',
            'slug' => 'produk-nonaktif',
            'is_active' => false,
        ]);

        // 9 produk aktif, beranda hanya menampilkan 8 terbaru.
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Toko Baju Online')
            ->assertSee('Produk 09')
            ->assertSee('Produk 08')
            ->assertSee('Produk 02')
            ->assertDontSee('Produk 01')
            ->assertDontSee('Produk Nonaktif');
    }

    public function test_guest_can_view_catalog()
    {
        $category = Category::factory()->create(['name' => 'Kaos', 'slug' => 'kaos']);

        Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Kaos Kerah',
            'slug' => 'kaos-kerah',
            'price' => 129000,
        ]);

        $this->get(route('products.index'))
            ->assertOk()
            ->assertSee('Katalog')
            ->assertSee('Kaos Kerah')
            ->assertSee('Rp 129.000');
    }

    public function test_catalog_hides_inactive_and_soft_deleted_products()
    {
        $active = Product::factory()->create([
            'name' => 'Aktif Sekali',
            'slug' => 'aktif-sekali',
        ]);

        Product::factory()->create([
            'name' => 'Nonaktif Sekali',
            'slug' => 'nonaktif-sekali',
            'is_active' => false,
        ]);

        $deleted = Product::factory()->create([
            'name' => 'Terhapus Sekali',
            'slug' => 'terhapus-sekali',
        ]);
        $deleted->delete();

        $this->get(route('products.index'))
            ->assertOk()
            ->assertSee($active->name)
            ->assertDontSee('Nonaktif Sekali')
            ->assertDontSee('Terhapus Sekali');
    }

    public function test_catalog_can_filter_by_category()
    {
        $atasan = Category::factory()->create(['name' => 'Atasan', 'slug' => 'atasan']);
        $bawahan = Category::factory()->create(['name' => 'Bawahan', 'slug' => 'bawahan']);

        Product::factory()->create([
            'category_id' => $atasan->id,
            'name' => 'Kaos Atasan',
            'slug' => 'kaos-atasan',
        ]);

        Product::factory()->create([
            'category_id' => $bawahan->id,
            'name' => 'Celana Bawahan',
            'slug' => 'celana-bawahan',
        ]);

        $this->get(route('products.index', ['category' => 'atasan']))
            ->assertOk()
            ->assertSee('Kaos Atasan')
            ->assertDontSee('Celana Bawahan');
    }

    public function test_catalog_unknown_category_returns_404()
    {
        $this->get(route('products.index', ['category' => 'tidak-ada']))->assertNotFound();
    }

    public function test_catalog_can_search_products_by_name()
    {
        Product::factory()->create(['name' => 'Kaos Alpha', 'slug' => 'kaos-alpha']);
        Product::factory()->create(['name' => 'Celana Beta', 'slug' => 'celana-beta']);

        $this->get(route('products.index', ['q' => 'Alpha']))
            ->assertOk()
            ->assertSee('Kaos Alpha')
            ->assertDontSee('Celana Beta');
    }

    public function test_catalog_paginates_twelve_products_per_page()
    {
        $category = Category::factory()->create();

        foreach (range(1, 13) as $i) {
            Product::factory()->create([
                'category_id' => $category->id,
                'name' => 'Katalog '.str_pad($i, 2, '0', STR_PAD_LEFT),
                'slug' => 'katalog-'.$i,
            ]);
        }

        // Urut id desc: halaman 1 = Katalog 13..02, halaman 2 = Katalog 01.
        $this->get(route('products.index'))
            ->assertOk()
            ->assertSee('Katalog 13')
            ->assertSee('Katalog 02')
            ->assertDontSee('Katalog 01');

        $this->get(route('products.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Katalog 01')
            ->assertDontSee('Katalog 13');
    }

    public function test_catalog_uses_at_most_five_queries()
    {
        $category = Category::factory()->create();
        Product::factory()->count(15)->create(['category_id' => $category->id]);

        DB::enableQueryLog();
        $this->get(route('products.index'))->assertOk();
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        // Cache kosong: 1 query kategori + 1 count + 1 data + 1 eager load gambar = 4.
        $this->assertLessThanOrEqual(5, count($queries));
    }

    public function test_catalog_eager_loads_primary_images_in_one_query()
    {
        Product::factory()->count(15)->create()->each(function ($product) {
            ProductImage::factory()->create([
                'product_id' => $product->id,
                'image_path' => 'products/'.$product->id.'.jpg',
                'is_primary' => true,
            ]);
        });

        DB::enableQueryLog();
        $this->get(route('products.index'))->assertOk();
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $imageQueries = array_filter($queries, function ($query) {
            return Str::contains($query['query'], 'product_images');
        });

        $this->assertCount(1, $imageQueries);
    }

    public function test_guest_can_view_product_detail_with_gallery_and_variants()
    {
        $product = $this->productWithVariants();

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

        // Default: ukuran M (satu-satunya yang ada stok) + warna Hitam (stok 5).
        $this->get(route('products.show', 'kaos-premium'))
            ->assertOk()
            ->assertSee('Kaos Premium')
            ->assertSee('Bahan katun combed 30s.')
            ->assertSee('Rp 149.000')
            ->assertSee('detail-1.jpg')
            ->assertSee('detail-2.jpg')
            ->assertSee('Hitam')
            ->assertSee('Putih')
            ->assertSee('Stok: 5')
            ->assertDontSee('XXL');
    }

    public function test_detail_page_shows_stock_for_selected_variant()
    {
        $product = $this->productWithVariants();

        $this->get(route('products.show', [
            'slug' => $product->slug,
            'size' => 'M',
            'color' => 'Putih',
        ]))
            ->assertOk()
            ->assertSee('Stok: 2');
    }

    public function test_detail_page_marks_out_of_stock_variant()
    {
        $product = $this->productWithVariants();

        $this->get(route('products.show', [
            'slug' => $product->slug,
            'size' => 'L',
            'color' => 'Hitam',
        ]))
            ->assertOk()
            ->assertSee('Stok: 0')
            ->assertSee('Stok habis untuk kombinasi ini.');
    }

    public function test_inactive_variant_is_not_shown_on_detail_page()
    {
        $product = $this->productWithVariants();

        $this->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertDontSee('XXL');
    }

    public function test_inactive_and_soft_deleted_products_detail_returns_404()
    {
        Product::factory()->create([
            'name' => 'Nonaktif Detail',
            'slug' => 'nonaktif-detail',
            'is_active' => false,
        ]);

        $deleted = Product::factory()->create([
            'name' => 'Terhapus Detail',
            'slug' => 'terhapus-detail',
        ]);
        $deleted->delete();

        $this->get(route('products.show', 'nonaktif-detail'))->assertNotFound();
        $this->get(route('products.show', 'terhapus-detail'))->assertNotFound();
    }

    public function test_catalog_page_caches_category_list()
    {
        Category::factory()->create(['name' => 'Kaos', 'slug' => 'kaos']);

        $this->assertFalse(Cache::has('categories'));

        $this->get(route('products.index'))->assertOk();

        $this->assertTrue(Cache::has('categories'));
    }

    public function test_admin_category_update_clears_category_cache()
    {
        $category = Category::factory()->create(['name' => 'Kaos', 'slug' => 'kaos']);
        Category::cached();

        $this->assertTrue(Cache::has('categories'));

        $admin = User::factory()->create(['role' => UserRole::ADMIN]);

        $this->actingAs($admin)
            ->put(route('admin.categories.update', $category), [
                'name' => 'Kaos Baru',
                'description' => 'Deskripsi baru.',
            ])
            ->assertRedirect(route('admin.categories.index'));

        $this->assertFalse(Cache::has('categories'));
    }

    public function test_authenticated_customer_can_view_catalog()
    {
        $customer = User::factory()->create(['role' => UserRole::CUSTOMER]);

        $this->actingAs($customer)
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('Keluar');
    }

    private function productWithVariants(): Product
    {
        $category = Category::factory()->create(['name' => 'Kaos', 'slug' => 'kaos']);

        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Kaos Premium',
            'slug' => 'kaos-premium',
            'description' => 'Bahan katun combed 30s.',
            'price' => 149000,
        ]);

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

        ProductVariant::factory()->create([
            'product_id' => $product->id,
            'sku' => 'KP-XXL-HTM',
            'size' => 'XXL',
            'color' => 'Hitam',
            'stock' => 7,
            'is_active' => false,
        ]);

        return $product;
    }
}
```

**Rincian 17 tes:**

| Kelompok | Tes |
|----------|-----|
| Beranda | 8 produk terbaru aktif, produk ke-9 & nonaktif tidak tampil |
| Katalog | tampil, sembunyikan nonaktif/terhapus, filter kategori, kategori tak dikenal → 404, search, pagination 12, ≤ 5 query, gambar 1 query |
| Detail | galeri + varian aktif, stok varian terpilih, stok habis, varian nonaktif tidak tampil, produk nonaktif/terhapus → 404 |
| Cache | kategori ter-cache saat katalog dibuka, cache terhapus saat admin update kategori |
| Auth | customer login tetap bisa melihat katalog |

---

## Task 6 — Jalankan tes & verifikasi manual

### 6.1 Tes otomatis

```powershell
php artisan test
```

**Hasil yang diharapkan:** semua tes hijau. Total **77 tes** (60 tes lama + 17 tes baru di `CatalogTest`).

Cek route publik:

```powershell
php artisan route:list --path=products
```

| Method | URI | Name |
|--------|-----|------|
| GET\|HEAD | `/` | `home` |
| GET\|HEAD | `/products` | `products.index` |
| GET\|HEAD | `/products/{slug}` | `products.show` |

Pastikan route admin tetap 20 dan masih bermiddleware `auth` + `admin` (tidak berubah dari Fase 3):

```powershell
php artisan route:list --path=admin
```

### 6.2 Verifikasi manual di browser

Jalankan `php artisan serve`, lalu:

| # | Langkah | Hasil yang diharapkan |
|---|---------|----------------------|
| 1 | Buka `/` sebagai guest | Hero + 8 produk terbaru **aktif** + chip kategori |
| 2 | Klik salah satu chip kategori | Masuk `/products?category=...`; hanya produk kategori itu |
| 3 | Isi pencarian (mis. "kaos") | Hanya produk yang namanya mengandung "kaos"; tombol Reset muncul |
| 4 | Pindah halaman katalog | Filter `q`/`category` tetap terbawa (`withQueryString`) |
| 5 | Buka `/products?category=tidak-ada` | 404 |
| 6 | Admin nonaktifkan sebuah produk, lalu buka beranda & katalog | Produk hilang dari keduanya; URL detailnya 404 |
| 7 | Admin hapus (soft delete) sebuah produk | Produk hilang dari katalog; URL detailnya 404 |
| 8 | Buka detail produk | Galeri gambar, harga `Rp ...`, ukuran & warna, stok |
| 9 | Klik ukuran lain, lalu warna lain | Stok berubah sesuai kombinasi; ukuran yang total stoknya 0 tampil dicoret (tidak bisa diklik) |
| 10 | Pastikan varian nonaktif | Tidak muncul di halaman detail |
| 11 | Login sebagai customer, buka katalog | Nav menampilkan nama user + tombol Keluar |
| 12 | Login sebagai admin, buka katalog | Nav menampilkan tautan Admin |
| 13 | Cek cache kategori | Lihat langkah di bawah |

Cek cache lewat tinker interaktif (PowerShell — jangan pakai `--execute` karena quoting rusak di lingkungan ini):

```powershell
php artisan tinker
>>> Cache::has('categories')
=> true
```

Lalu ubah nama sebuah kategori dari area admin, dan:
1. Buka kembali `/products` → nama kategori baru muncul.
2. `Cache::has('categories')` → `false` tepat setelah update (sebelum halaman katalog dibuka lagi).

**Catatan aset:** halaman customer belum memakai CSS/JS ter-build (pipeline aset rusak, perbaikan di Fase 9). Yang diverifikasi di Fase 4 adalah struktur HTML, tautan, dan alur data — bukan tampilan akhir.

---

## Task 7 — Commit

Stage **hanya** file Fase 4:

```powershell
git add app/Models/Category.php app/Http/Controllers/Admin/CategoryController.php app/Http/Controllers/HomeController.php app/Http/Controllers/ProductController.php resources/views/layouts/shop.blade.php resources/views/home.blade.php resources/views/products tests/Feature/CatalogTest.php routes/web.php
git commit -m "feat: public catalog with category filter, search, and product detail"
```

**Jangan** memakai `git add .` — ada file tidak terkait yang harus tetap unstaged: `skills-lock.json`, `.agents/skills/security-audit/`, dan `plans/*.md`.

---

## Checklist Eksekusi Fase 4

- [ ] Task 1: `Category::cached()` + `forgetCached()`, invalidasi di admin CategoryController
- [ ] Task 2: route publik, `HomeController`, `layouts/shop.blade.php`, `home.blade.php`
- [ ] Task 3: `ProductController@index`, partial `_card`, `products/index.blade.php`
- [ ] Task 4: `ProductController@show`, `products/show.blade.php` (pemilihan varian server-side)
- [ ] Task 5: `tests/Feature/CatalogTest.php` (17 tes)
- [ ] Task 6: `php artisan test` hijau (77 tes); verifikasi manual sesuai tabel
- [ ] Task 7: commit `feat: public catalog with category filter, search, and product detail`

---

## Troubleshooting

| Gejala | Penyebab & solusi |
|--------|-------------------|
| `LazyLoadingViolationException: Attempted to lazy load [category] on model [App\Models\Product]` | Ada relasi dipakai di view tanpa eager load. Tambahkan `with(['primaryImage', 'category'])` di controller (katalog/beranda) atau `with(['category', 'images', 'variants'])` di detail. Jangan memuat relasi di dalam loop view. |
| Tes query katalog gagal (jumlah query > 5) | Pastikan filter kategori memakai `$categories->firstWhere(...)` dari cache, bukan query baru. Pastikan `Cache::flush()` ada di `setUp()`. Sementara debug dengan `dd($queries)` sebelum assert. |
| `assertSee('Stok: 5')` gagal | Jangan menyisipkan tag di antara teks `Stok:` dan angkanya. Harus satu output inline: `Stok: {{ ... }}`. |
| Tes cache gagal / kategori basi | Cache driver tes harus `array` (sudah di `phpunit.xml`). `setUp()` wajib `Cache::flush()` karena cache array bertahan antar tes dalam satu proses. |
| `Cache::has('categories')` bernilai `false` setelah admin update | Itu **benar** — cache memang dihapus. Halaman katalog akan mengisinya lagi saat dibuka. |
| Gambar produk 404 di browser | Jalankan `php artisan storage:link` lalu pastikan file ada di `storage/app/public/products/`. |
| Muncul teks aneh `@vite(...)` di halaman | Layout lama memang memuat `@vite` yang tidak dikenal Laravel 8. Jangan menambahkan `@vite`/`mix()` di layout shop; perbaikan pipeline aset di Fase 9. |
| `route:list` menampilkan admin products memakai controller publik | Import alias di `routes/web.php` salah. Admin harus memakai `AdminProductController`, publik memakai `ShopProductController` (keduanya alias). |
| Setelah `migrate:fresh --seed`, katalog tetap memakai kategori lama | `php artisan cache:clear` (seeder tidak menghapus cache). |

---

## Larangan Selama Fase 4

- Jangan membuat keranjang, checkout, pesanan, atau alamat — itu Fase 5–6.
- Jangan menambahkan tombol/form "Tambah ke Keranjang" di halaman detail.
- Jangan memakai Alpine/JavaScript untuk pemilihan varian; gunakan query string server-side (aset JS belum termuat).
- Jangan menambah baris `@vite`/`mix()` di `layouts/shop.blade.php`.
- Jangan mengubah skema database, `phpunit.xml`, atau tes lama (kecuali `use RefreshDatabase;` di `tests/Feature/ExampleTest.php`).
- Jangan mengubah perilaku admin selain 3 baris invalidasi cache di `CategoryController`.
- Jangan meng-commit file tidak terkait (`skills-lock.json`, `.agents/`, `plans/*.md`).

---

## Struktur Akhir yang Diharapkan (file Fase 4)

```
app/
├── Http/Controllers/
│   ├── HomeController.php            (baru)
│   ├── ProductController.php         (baru, publik)
│   └── Admin/CategoryController.php  (diubah: invalidasi cache)
├── Models/Category.php               (diubah: cached() + forgetCached())
resources/views/
├── layouts/shop.blade.php            (baru)
├── home.blade.php                    (baru)
└── products/
    ├── _card.blade.php               (baru)
    ├── index.blade.php               (baru)
    └── show.blade.php                (baru)
routes/web.php                        (diubah)
tests/Feature/CatalogTest.php         (baru)
```

**Route publik final:**

| Method | URI | Name | Controller |
|--------|-----|------|------------|
| GET | `/` | `home` | `HomeController@index` |
| GET | `/products` | `products.index` | `ProductController@index` |
| GET | `/products/{slug}` | `products.show` | `ProductController@show` |

**Setelah DoD terpenuhi,** lanjut ke **Fase 5: Keranjang** sesuai `PLANNING.md`.



