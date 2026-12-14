# FASE 3: Admin, CRUD Kategori & Produk — Toko Baju Online

Sumber: `PLANNING.md` (versi 2), bagian 4.2 (Area Admin), bagian 3.4 (skema), dan bagian 7 Roadmap Pengerjaan, Fase 3.

Dokumen ini adalah panduan eksekusi bertahap untuk **junior programmer** dan **model agent AI**. Kerjakan satu task per satu waktu, berurutan. Jangan menambah fitur di luar dokumen ini tanpa konfirmasi.

---

## Tujuan Fase 3

Admin dapat mengelola katalog dari area `/admin`:

1. CRUD kategori (slug otomatis dari nama).
2. CRUD produk (nama, kategori, deskripsi, harga Rupiah utuh, berat, status aktif).
3. Kelola varian di halaman produk (ukuran, warna, SKU, stok); varian yang sudah pernah dipesan **hanya bisa dinonaktifkan, tidak boleh dihapus**.
4. Upload banyak gambar, tandai gambar utama, hapus gambar (file di storage ikut terhapus).
5. Daftar produk dengan pencarian + pagination, memakai `with('category')` agar tidak N+1.
6. Hapus produk = soft delete.

## Definisi Selesai (DoD)

- [ ] Admin dapat membuat produk lengkap dengan varian & gambar.
- [ ] Validasi input berfungsi (Form Request) dan pesan error tampil.
- [ ] Customer/guest tetap tidak bisa mengakses route admin (middleware Fase 2 tetap berlaku).
- [ ] Seluruh tes otomatis hijau (`php artisan test`).

---

## Prasyarat

- Fase 0–2 selesai: Laravel 8.83, Breeze Blade, tabel + model Fase 1, middleware `admin` Fase 2.
- Database `toko_baju` ter-seed: 5 kategori, 20 produk contoh.
- `php artisan storage:link` sudah dijalankan (Fase 0). Jika gambar 404, jalankan ulang.
- `phpunit.xml` memakai SQLite in-memory (hasil Fase 2). **Jangan** diubah kembali ke MySQL dev.
- Akun admin: `admin@example.com` / `password`.

---

## Catatan Lingkungan (WAJIB DIBACA)

Proyek memakai **Laravel 8.83 + PHP 7.4 + Breeze 1.10**. Yang berbeda dari Laravel terbaru:

| Topik | Laravel 9+/terbaru | Di proyek ini |
|-------|--------------------|---------------|
| Checkbox terpilih di Blade | `@checked(...)`, `@selected(...)` | Belum ada. Pakai `{{ $kondisi ? 'checked' : '' }}` / `{{ $kondisi ? 'selected' : '' }}`. |
| Komponen error input | `<x-input-error>` | Belum ada. Pakai partial `admin/partials/errors.blade.php`. |
| Form Request | `authorize()` bawaan mengikuti policy | **Tulis eksplisit** `authorize()` di setiap Form Request (jangan andalkan default). |
| Enum | `enum` bahasa PHP 8.1 | Class konstanta di `app/Enums/` (sudah dibuat Fase 1). |
| Nullsafe operator `?->` | Tersedia | **Tidak tersedia di PHP 7.4.** Jangan dipakai. |
| Route::resource | Sama | Pakai `->except(['show'])` karena tidak ada halaman show admin. |

**Fakta skema yang mengikat validasi** (dari migration Fase 1):

| Tabel | Kolom & batas |
|-------|---------------|
| `categories` | `name` varchar(100); `slug` varchar(120) UNIQUE; `description` text NULL |
| `products` | `category_id` FK RESTRICT; `name` varchar(255); `slug` varchar(280) UNIQUE; `price` unsignedBigInteger (Rupiah utuh); `weight_gram` unsignedSmallInteger default 250; `is_active` bool default true; softDeletes |
| `product_variants` | `sku` varchar(50) UNIQUE; `size` varchar(10); `color` varchar(30); `stock` unsignedInteger default 0; UNIQUE komposit (`product_id`,`size`,`color`) |
| `product_images` | `image_path` varchar(255) (relatif di disk `public`); `is_primary` bool; `sort_order` unsignedSmallInteger |

**Jebakan yang wajib diingat:**

1. Menghapus kategori harus mengecek `products()->withTrashed()->exists()` — produk yang sudah soft-delete **tetap** menahan FK `RESTRICT`.
2. Slug produk harus dicek unik memakai `Product::withTrashed()` — baris soft-deleted tetap menempati unique index.
3. `cart_items` memakai FK `CASCADE` ke varian, tetapi `order_items` memakai `RESTRICT`. Jadi: hapus varian yang hanya ada di keranjang → ikut terhapus dari keranjang (boleh); hapus varian yang ada di `order_items` → **dilarang**, cukup nonaktifkan (`is_active = false`).
4. Jangan pakai `$product->images` di controller/view tanpa memuat relasinya — `Model::preventLazyLoading()` aktif dan akan melempar error di local/testing. Selalu `with(...)` atau `$product->load(...)`.

---

## Peta File yang Dibuat/Diubah

| Aksi | File |
|------|------|
| Buat | `app/Http/Requests/Admin/CategoryRequest.php` |
| Buat | `app/Http/Requests/Admin/ProductRequest.php` |
| Buat | `app/Http/Requests/Admin/ProductVariantRequest.php` |
| Buat | `app/Http/Requests/Admin/ProductImagesRequest.php` |
| Buat | `app/Http/Controllers/Admin/CategoryController.php` |
| Buat | `app/Http/Controllers/Admin/ProductController.php` |
| Buat | `app/Http/Controllers/Admin/ProductVariantController.php` |
| Buat | `app/Http/Controllers/Admin/ProductImageController.php` |
| Buat | `resources/views/admin/partials/flash.blade.php` |
| Buat | `resources/views/admin/partials/errors.blade.php` |
| Buat | `resources/views/admin/categories/index.blade.php` |
| Buat | `resources/views/admin/categories/create.blade.php` |
| Buat | `resources/views/admin/categories/edit.blade.php` |
| Buat | `resources/views/admin/products/index.blade.php` |
| Buat | `resources/views/admin/products/create.blade.php` |
| Buat | `resources/views/admin/products/edit.blade.php` |
| Buat | `resources/views/admin/products/form.blade.php` |
| Buat | `resources/views/admin/products/variants/edit.blade.php` |
| Ubah | `resources/views/admin/dashboard.blade.php` (tambah link Kategori & Produk) |
| Ubah | `routes/web.php` (resource categories/products + route varian & gambar) |
| Buat | `tests/Feature/Admin/AdminCategoryTest.php` |
| Buat | `tests/Feature/Admin/AdminProductTest.php` |
| Buat | `tests/Feature/Admin/AdminProductVariantTest.php` |
| Buat | `tests/Feature/Admin/AdminProductImageTest.php` |

---

## Task 1 — Form Request untuk validasi

**Mengapa:** aturan kode `PLANNING.md` bagian 6: validasi lewat Form Request, bukan di controller.

Buat folder `app/Http/Requests/Admin/` lalu keempat file berikut.

### 1.1 `app/Http/Requests/Admin/CategoryRequest.php`

```php
<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class CategoryRequest extends FormRequest
{
    /**
     * Hanya admin yang boleh mengirim form ini.
     * Middleware 'admin' sudah menjaga route; ini lapis kedua.
     *
     * @return bool
     */
    public function authorize()
    {
        return $this->user() !== null && $this->user()->isAdmin();
    }

    /**
     * @return array
     */
    public function rules()
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
        ];
    }
}
```

**Catatan:** `slug` **tidak** divalidasi dari input karena selalu dibuat otomatis di controller dari `name`.

### 1.2 `app/Http/Requests/Admin/ProductRequest.php`

```php
<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ProductRequest extends FormRequest
{
    /**
     * @return bool
     */
    public function authorize()
    {
        return $this->user() !== null && $this->user()->isAdmin();
    }

    /**
     * @return array
     */
    public function rules()
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'description' => ['nullable', 'string'],
            // Rupiah utuh: bilangan bulat >= 0, tanpa titik/koma.
            // Batas atas dibuat wajar agar tidak overflow saat ditampilkan.
            'price' => ['required', 'integer', 'min:0', 'max:999999999999'],
            // unsignedSmallInteger di MySQL: maksimal 65535.
            'weight_gram' => ['required', 'integer', 'min:1', 'max:65535'],
            // Checkbox: nilai "1" jika dicentang, tidak dikirim jika tidak.
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array
     */
    public function messages()
    {
        return [
            'category_id.exists' => 'Kategori yang dipilih tidak valid.',
            'price.integer' => 'Harga harus berupa angka bulat Rupiah (contoh: 149000), tanpa titik atau koma.',
            'weight_gram.max' => 'Berat maksimal 65535 gram.',
        ];
    }
}
```

### 1.3 `app/Http/Requests/Admin/ProductVariantRequest.php`

Dipakai untuk **tambah** dan **ubah** varian. Karena itu aturan unik harus mengabaikan varian yang sedang diedit (jika ada).

```php
<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductVariantRequest extends FormRequest
{
    /**
     * @return bool
     */
    public function authorize()
    {
        return $this->user() !== null && $this->user()->isAdmin();
    }

    /**
     * @return array
     */
    public function rules()
    {
        $product = $this->route('product');
        $variant = $this->route('variant'); // null saat tambah varian

        $skuUnique = Rule::unique('product_variants', 'sku');

        // Kombinasi ukuran + warna harus unik PER PRODUK.
        $comboUnique = Rule::unique('product_variants', 'size')
            ->where('product_id', $product->id)
            ->where('color', $this->input('color'));

        if ($variant !== null) {
            $skuUnique->ignore($variant->id);
            $comboUnique->ignore($variant->id);
        }

        return [
            'size' => ['required', 'string', 'max:10', $comboUnique],
            'color' => ['required', 'string', 'max:30'],
            'sku' => ['required', 'string', 'max:50', $skuUnique],
            'stock' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array
     */
    public function messages()
    {
        return [
            'sku.unique' => 'SKU sudah dipakai varian lain.',
            'size.unique' => 'Kombinasi ukuran + warna ini sudah ada untuk produk ini.',
            'stock.min' => 'Stok tidak boleh negatif.',
        ];
    }
}
```

**Catatan:** pesan `size.unique` dipakai karena aturan komposit didaftarkan pada atribut `size`.

### 1.4 `app/Http/Requests/Admin/ProductImagesRequest.php`

```php
<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ProductImagesRequest extends FormRequest
{
    /**
     * @return bool
     */
    public function authorize()
    {
        return $this->user() !== null && $this->user()->isAdmin();
    }

    /**
     * @return array
     */
    public function rules()
    {
        return [
            'images' => ['required', 'array', 'min:1'],
            'images.*' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @return array
     */
    public function messages()
    {
        return [
            'images.required' => 'Pilih minimal satu gambar.',
            'images.*.image' => 'File harus berupa gambar.',
            'images.*.mimes' => 'Format gambar harus JPG, JPEG, PNG, atau WEBP.',
            'images.*.max' => 'Ukuran tiap gambar maksimal 2 MB.',
        ];
    }
}
```

**Verifikasi Task 1:** `php artisan route:clear` lalu cek tidak ada typo namespace:

```powershell
php artisan route:clear
composer dump-autoload
```

> Catatan untuk test: aturan `image` di Laravel 8 berbasis ekstensi file. Di feature test cukup `UploadedFile::fake()->create('a.jpg', 100, 'image/jpeg')`.

---

## Task 2 — Partial flash & error + CRUD Kategori

### 2.1 `resources/views/admin/partials/flash.blade.php`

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

### 2.2 `resources/views/admin/partials/errors.blade.php`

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

### 2.3 `app/Http/Controllers/Admin/CategoryController.php`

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

### 2.4 `resources/views/admin/categories/index.blade.php`

```blade
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Kategori
            </h2>
            <a href="{{ route('admin.categories.create') }}"
               class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                Tambah Kategori
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @include('admin.partials.flash')
            @include('admin.partials.errors')

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Slug</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jumlah Produk</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse ($categories as $category)
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $category->name }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $category->slug }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $category->products_count }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                                    <a href="{{ route('admin.categories.edit', $category) }}" class="text-indigo-600 hover:text-indigo-900">Edit</a>
                                    <form action="{{ route('admin.categories.destroy', $category) }}" method="POST"
                                          class="inline-block ml-4" onsubmit="return confirm('Hapus kategori ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:text-red-900">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-4 text-center text-sm text-gray-500">Belum ada kategori.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $categories->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
```

### 2.5 `resources/views/admin/categories/create.blade.php`

```blade
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Tambah Kategori
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            @include('admin.partials.errors')

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <form method="POST" action="{{ route('admin.categories.store') }}">
                        @csrf

                        <div class="mb-4">
                            <label for="name" class="block text-sm font-medium text-gray-700">Nama Kategori</label>
                            <input id="name" name="name" type="text" value="{{ old('name') }}"
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
                            <p class="mt-1 text-xs text-gray-500">Slug dibuat otomatis dari nama.</p>
                        </div>

                        <div class="mb-4">
                            <label for="description" class="block text-sm font-medium text-gray-700">Deskripsi (opsional)</label>
                            <textarea id="description" name="description" rows="4"
                                      class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">{{ old('description') }}</textarea>
                        </div>

                        <div class="flex items-center justify-end">
                            <a href="{{ route('admin.categories.index') }}" class="text-sm text-gray-600 hover:underline mr-4">Batal</a>
                            <button type="submit"
                                    class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                                Simpan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
```

### 2.6 `resources/views/admin/categories/edit.blade.php`

```blade
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Edit Kategori: {{ $category->name }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            @include('admin.partials.errors')

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <form method="POST" action="{{ route('admin.categories.update', $category) }}">
                        @csrf
                        @method('PUT')

                        <div class="mb-4">
                            <label for="name" class="block text-sm font-medium text-gray-700">Nama Kategori</label>
                            <input id="name" name="name" type="text" value="{{ old('name', $category->name) }}"
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
                        </div>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700">Slug saat ini</label>
                            <p class="mt-1 text-sm text-gray-900">{{ $category->slug }}</p>
                            <p class="mt-1 text-xs text-gray-500">Slug dibuat ulang otomatis jika nama diubah.</p>
                        </div>

                        <div class="mb-4">
                            <label for="description" class="block text-sm font-medium text-gray-700">Deskripsi (opsional)</label>
                            <textarea id="description" name="description" rows="4"
                                      class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">{{ old('description', $category->description) }}</textarea>
                        </div>

                        <div class="flex items-center justify-end">
                            <a href="{{ route('admin.categories.index') }}" class="text-sm text-gray-600 hover:underline mr-4">Batal</a>
                            <button type="submit"
                                    class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                                Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
```

### 2.7 Tambahkan route kategori ke `routes/web.php`

Di dalam grup `admin` (setelah route dashboard), tambahkan:

```php
        Route::resource('categories', CategoryController::class)->except(['show']);
```

Jangan lupa tambahkan `use App\Http\Controllers\Admin\CategoryController;` di bagian atas file.

**Verifikasi Task 2:**

```powershell
php artisan route:list --path=admin/categories
```

Harapan: 5 route (`index`, `create`, `store`, `edit`, `update`, `destroy` — total 6 baris tanpa show).

---

## Task 3 — CRUD Produk (index, create, store, edit, update, destroy)

### 3.1 `app/Http/Controllers/Admin/ProductController.php`

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q'));

        // with('category') mencegah N+1; withCount('variants') untuk kolom varian.
        $products = Product::with('category')
            ->withCount('variants')
            ->when($search !== '', function ($query) use ($search) {
                $query->where('name', 'like', '%'.$search.'%');
            })
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('admin.products.index', compact('products', 'search'));
    }

    public function create()
    {
        $categories = Category::orderBy('name')->get();

        return view('admin.products.create', compact('categories'));
    }

    public function store(ProductRequest $request)
    {
        $data = $request->validated();
        $data['slug'] = $this->generateUniqueSlug($data['name']);
        $data['is_active'] = $request->boolean('is_active');

        $product = Product::create($data);

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('success', 'Produk berhasil dibuat. Silakan tambahkan varian dan gambar.');
    }

    public function edit(Product $product)
    {
        $product->load([
            'category',
            'variants' => function ($query) {
                $query->orderBy('size')->orderBy('color');
            },
            'images' => function ($query) {
                $query->orderByDesc('is_primary')->orderBy('sort_order');
            },
        ]);

        $categories = Category::orderBy('name')->get();

        return view('admin.products.edit', compact('product', 'categories'));
    }

    public function update(ProductRequest $request, Product $product)
    {
        $data = $request->validated();

        // Slug dibuat ulang hanya jika nama berubah.
        if ($data['name'] !== $product->name) {
            $data['slug'] = $this->generateUniqueSlug($data['name'], $product->id);
        }

        $data['is_active'] = $request->boolean('is_active');

        $product->update($data);

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product)
    {
        // Soft delete: baris tetap ada, hanya diisi deleted_at.
        $product->delete();

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Produk berhasil dihapus.');
    }

    /**
     * Slug unik dari nama. WAJIB mengecek withTrashed(): baris yang sudah
     * soft-delete tetap menempati unique index products_slug_unique.
     */
    private function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        if ($base === '') {
            $base = 'produk';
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
        return Product::withTrashed()
            ->where('slug', $slug)
            ->when($ignoreId, function ($query) use ($ignoreId) {
                $query->where('id', '!=', $ignoreId);
            })
            ->exists();
    }
}
```

### 3.2 `resources/views/admin/products/form.blade.php`

Partial ini dipakai oleh halaman create dan edit. **Jangan** memberi tag `<form>` di sini; form ada di view pemanggil.

```blade
@php
    $isEdit = isset($product);

    // Checkbox: saat validasi gagal, input lama yang menentukan, bukan nilai DB.
    $isActiveChecked = session()->hasOldInput()
        ? old('is_active') !== null
        : ($isEdit ? $product->is_active : true);
@endphp

<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div class="md:col-span-2">
        <label for="name" class="block text-sm font-medium text-gray-700">Nama Produk</label>
        <input id="name" name="name" type="text"
               value="{{ old('name', $isEdit ? $product->name : '') }}"
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
        <p class="mt-1 text-xs text-gray-500">Slug dibuat otomatis dari nama.</p>
    </div>

    <div>
        <label for="category_id" class="block text-sm font-medium text-gray-700">Kategori</label>
        <select id="category_id" name="category_id"
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
            <option value="">-- Pilih Kategori --</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}"
                    {{ (string) old('category_id', $isEdit ? $product->category_id : '') === (string) $category->id ? 'selected' : '' }}>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>
    </div>

    <div>
        <label for="weight_gram" class="block text-sm font-medium text-gray-700">Berat (gram)</label>
        <input id="weight_gram" name="weight_gram" type="number" min="1"
               value="{{ old('weight_gram', $isEdit ? $product->weight_gram : 250) }}"
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
    </div>

    <div>
        <label for="price" class="block text-sm font-medium text-gray-700">Harga (Rupiah utuh)</label>
        <input id="price" name="price" type="number" min="0" step="1"
               value="{{ old('price', $isEdit ? $product->price : '') }}"
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
        <p class="mt-1 text-xs text-gray-500">Contoh: 149000 (tanpa titik atau koma).</p>
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700">Status</label>
        <label class="mt-2 inline-flex items-center">
            <input type="checkbox" name="is_active" value="1" class="rounded border-gray-300"
                {{ $isActiveChecked ? 'checked' : '' }}>
            <span class="ml-2 text-sm text-gray-700">Aktif (tampil di katalog)</span>
        </label>
    </div>

    <div class="md:col-span-2">
        <label for="description" class="block text-sm font-medium text-gray-700">Deskripsi (opsional)</label>
        <textarea id="description" name="description" rows="4"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">{{ old('description', $isEdit ? $product->description : '') }}</textarea>
    </div>
</div>
```

### 3.3 `resources/views/admin/products/index.blade.php`

```blade
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Produk
            </h2>
            <a href="{{ route('admin.products.create') }}"
               class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                Tambah Produk
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @include('admin.partials.flash')
            @include('admin.partials.errors')

            <form method="GET" action="{{ route('admin.products.index') }}" class="mb-4 flex items-center gap-2">
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama produk..."
                       class="w-72 rounded-md border-gray-300 shadow-sm">
                <button type="submit"
                        class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                    Cari
                </button>
                @if ($search !== '')
                    <a href="{{ route('admin.products.index') }}" class="text-sm text-gray-600 hover:underline">Reset</a>
                @endif
            </form>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kategori</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Harga</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Berat</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Varian</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse ($products as $product)
                            <tr>
                                <td class="px-6 py-4 text-sm text-gray-900">{{ $product->name }}</td>
                                <td class="px-6 py-4 text-sm text-gray-500">{{ $product->category->name }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    Rp {{ number_format($product->price, 0, ',', '.') }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $product->weight_gram }} g</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $product->variants_count }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    @if ($product->is_active)
                                        <span class="text-green-700">Aktif</span>
                                    @else
                                        <span class="text-gray-400">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                                    <a href="{{ route('admin.products.edit', $product) }}" class="text-indigo-600 hover:text-indigo-900">Edit</a>
                                    <form action="{{ route('admin.products.destroy', $product) }}" method="POST"
                                          class="inline-block ml-4" onsubmit="return confirm('Hapus produk ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:text-red-900">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-4 text-center text-sm text-gray-500">
                                    Tidak ada produk yang cocok.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $products->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
```

### 3.4 `resources/views/admin/products/create.blade.php`

```blade
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Tambah Produk
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            @include('admin.partials.errors')

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <form method="POST" action="{{ route('admin.products.store') }}">
                        @csrf
                        @include('admin.products.form')

                        <div class="mt-6 flex items-center justify-end">
                            <a href="{{ route('admin.products.index') }}" class="text-sm text-gray-600 hover:underline mr-4">Batal</a>
                            <button type="submit"
                                    class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                                Simpan Produk
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
```

### 3.5 Tambahkan route produk ke `routes/web.php`

Di dalam grup `admin`, setelah route kategori:

```php
        Route::resource('products', ProductController::class)->except(['show']);
```

Tambahkan `use App\Http\Controllers\Admin\ProductController;` di bagian atas file.

**Catatan:** halaman `edit` produk (bagian gambar & varian) dibuat di Task 4 karena membutuhkan route varian & gambar. Sementara, `store` sudah redirect ke `admin.products.edit`; buat view `edit` sekarang juga agar tidak error saat menyimpan produk. View lengkap ada di **Task 4.4**; untuk sementara buat file `resources/views/admin/products/edit.blade.php` minimal berisi form produk (sama seperti create, tetapi `@method('PUT')`, action `update`, dan `@include('admin.products.form')`). Jangan lanjut ke Task 4 sebelum produk bisa disimpan.

**Verifikasi Task 3:**

```powershell
php artisan route:list --path=admin/products
```

---

## Task 4 — Varian: controller, route, halaman edit varian

### 4.1 `app/Http/Controllers/Admin/ProductVariantController.php`

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductVariantRequest;
use App\Models\Product;
use App\Models\ProductVariant;

class ProductVariantController extends Controller
{
    public function store(ProductVariantRequest $request, Product $product)
    {
        $data = $request->validated();
        $data['product_id'] = $product->id;
        $data['is_active'] = $request->boolean('is_active');

        $product->variants()->create($data);

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('success', 'Varian berhasil ditambahkan.');
    }

    public function edit(Product $product, ProductVariant $variant)
    {
        $this->ensureBelongsToProduct($product, $variant);

        return view('admin.products.variants.edit', compact('product', 'variant'));
    }

    public function update(ProductVariantRequest $request, Product $product, ProductVariant $variant)
    {
        $this->ensureBelongsToProduct($product, $variant);

        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        $variant->update($data);

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('success', 'Varian berhasil diperbarui.');
    }

    public function destroy(Product $product, ProductVariant $variant)
    {
        $this->ensureBelongsToProduct($product, $variant);

        // ATURAN BISNIS: varian yang pernah muncul di order_items tidak boleh dihapus.
        // FK order_items.product_variant_id memakai RESTRICT sebagai lapis kedua.
        if ($variant->orderItems()->exists()) {
            return redirect()
                ->route('admin.products.edit', $product)
                ->with('error', 'Varian ini sudah pernah dipesan sehingga tidak boleh dihapus. Nonaktifkan saja (hilangkan centang Aktif).');
        }

        // cart_items memakai FK CASCADE, jadi baris keranjang ikut terhapus otomatis.
        $variant->delete();

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('success', 'Varian berhasil dihapus.');
    }

    private function ensureBelongsToProduct(Product $product, ProductVariant $variant): void
    {
        // Cegah IDOR: varian harus milik produk di URL.
        abort_unless((int) $variant->product_id === (int) $product->id, 404);
    }
}
```

### 4.2 Tambahkan route varian ke `routes/web.php`

Di dalam grup `admin`, setelah resource products:

```php
        Route::post('products/{product}/variants', [ProductVariantController::class, 'store'])
            ->name('products.variants.store');
        Route::get('products/{product}/variants/{variant}/edit', [ProductVariantController::class, 'edit'])
            ->name('products.variants.edit');
        Route::patch('products/{product}/variants/{variant}', [ProductVariantController::class, 'update'])
            ->name('products.variants.update');
        Route::delete('products/{product}/variants/{variant}', [ProductVariantController::class, 'destroy'])
            ->name('products.variants.destroy');
```

Tambahkan `use App\Http\Controllers\Admin\ProductVariantController;` di bagian atas file.

### 4.3 `resources/views/admin/products/variants/edit.blade.php`

```blade
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Edit Varian — {{ $product->name }}
            </h2>
            <a href="{{ route('admin.products.edit', $product) }}" class="text-sm text-gray-600 hover:underline">
                Kembali ke Produk
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            @include('admin.partials.flash')
            @include('admin.partials.errors')

            @if ($variant->orderItems()->exists())
                <div class="mb-4 rounded border border-yellow-300 bg-yellow-50 px-4 py-3 text-sm text-yellow-800">
                    Varian ini sudah pernah dipesan, sehingga tidak bisa dihapus. Nonaktifkan dengan menghilangkan centang "Aktif".
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <form method="POST" action="{{ route('admin.products.variants.update', [$product, $variant]) }}">
                        @csrf
                        @method('PATCH')

                        @php
                            $isActiveChecked = session()->hasOldInput()
                                ? old('is_active') !== null
                                : $variant->is_active;
                        @endphp

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="size" class="block text-sm font-medium text-gray-700">Ukuran</label>
                                <input id="size" name="size" type="text" value="{{ old('size', $variant->size) }}"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
                            </div>

                            <div>
                                <label for="color" class="block text-sm font-medium text-gray-700">Warna</label>
                                <input id="color" name="color" type="text" value="{{ old('color', $variant->color) }}"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
                            </div>

                            <div>
                                <label for="sku" class="block text-sm font-medium text-gray-700">SKU</label>
                                <input id="sku" name="sku" type="text" value="{{ old('sku', $variant->sku) }}"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
                            </div>

                            <div>
                                <label for="stock" class="block text-sm font-medium text-gray-700">Stok</label>
                                <input id="stock" name="stock" type="number" min="0" value="{{ old('stock', $variant->stock) }}"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
                            </div>

                            <div class="md:col-span-2">
                                <label class="mt-2 inline-flex items-center">
                                    <input type="checkbox" name="is_active" value="1" class="rounded border-gray-300"
                                        {{ $isActiveChecked ? 'checked' : '' }}>
                                    <span class="ml-2 text-sm text-gray-700">Aktif (bisa dibeli)</span>
                                </label>
                            </div>
                        </div>

                        <div class="mt-6 flex items-center justify-end">
                            <a href="{{ route('admin.products.edit', $product) }}" class="text-sm text-gray-600 hover:underline mr-4">Batal</a>
                            <button type="submit"
                                    class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                                Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
```

### 4.4 `resources/views/admin/products/edit.blade.php` (versi lengkap)

Ganti file minimal yang dibuat di Task 3 dengan versi lengkap berikut. Halaman ini berisi tiga bagian: **data produk**, **gambar**, dan **varian**.

```blade
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Edit Produk: {{ $product->name }}
            </h2>
            <a href="{{ route('admin.products.index') }}" class="text-sm text-gray-600 hover:underline">
                Kembali ke Daftar
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @include('admin.partials.flash')
            @include('admin.partials.errors')

            {{-- BAGIAN 1: DATA PRODUK --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Data Produk</h3>

                    <form method="POST" action="{{ route('admin.products.update', $product) }}">
                        @csrf
                        @method('PUT')
                        @include('admin.products.form')

                        <div class="mt-6 flex items-center justify-end">
                            <button type="submit"
                                    class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                                Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- BAGIAN 2: GAMBAR --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Gambar Produk</h3>

                    <form method="POST" action="{{ route('admin.products.images.store', $product) }}"
                          enctype="multipart/form-data" class="mb-6">
                        @csrf
                        <div class="flex items-end gap-4">
                            <div class="flex-1">
                                <label for="images" class="block text-sm font-medium text-gray-700">
                                    Unggah gambar (bisa pilih beberapa sekaligus)
                                </label>
                                <input id="images" name="images[]" type="file" multiple accept="image/*"
                                       class="mt-1 block w-full text-sm">
                                <p class="mt-1 text-xs text-gray-500">JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB per gambar.</p>
                            </div>
                            <button type="submit"
                                    class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                                Unggah
                            </button>
                        </div>
                    </form>

                    @if ($product->images->isEmpty())
                        <p class="text-sm text-gray-500">Belum ada gambar.</p>
                    @else
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                            @foreach ($product->images as $image)
                                <div class="border rounded-lg p-3">
                                    <img src="{{ Storage::url($image->image_path) }}"
                                         alt="Gambar {{ $product->name }}"
                                         class="h-40 w-full object-cover rounded">

                                    <div class="mt-3 flex items-center justify-between">
                                        @if ($image->is_primary)
                                            <span class="text-xs font-semibold text-green-700">Gambar Utama</span>
                                        @else
                                            <form method="POST"
                                                  action="{{ route('admin.products.images.primary', [$product, $image]) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="text-xs text-indigo-600 hover:underline">
                                                    Jadikan Utama
                                                </button>
                                            </form>
                                        @endif

                                        <form method="POST"
                                              action="{{ route('admin.products.images.destroy', [$product, $image]) }}"
                                              onsubmit="return confirm('Hapus gambar ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs text-red-600 hover:underline">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            {{-- BAGIAN 3: VARIAN --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Varian</h3>

                    @if ($product->variants->isEmpty())
                        <p class="text-sm text-gray-500 mb-4">Belum ada varian.</p>
                    @else
                        <table class="min-w-full divide-y divide-gray-200 mb-6">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Ukuran</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Warna</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">SKU</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Stok</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach ($product->variants as $variant)
                                    <tr>
                                        <td class="px-4 py-2 text-sm text-gray-900">{{ $variant->size }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-900">{{ $variant->color }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-500">{{ $variant->sku }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-500">{{ $variant->stock }}</td>
                                        <td class="px-4 py-2 text-sm">
                                            @if ($variant->is_active)
                                                <span class="text-green-700">Aktif</span>
                                            @else
                                                <span class="text-gray-400">Nonaktif</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-2 text-right text-sm">
                                            <a href="{{ route('admin.products.variants.edit', [$product, $variant]) }}"
                                               class="text-indigo-600 hover:underline">Edit</a>
                                            <form method="POST"
                                                  action="{{ route('admin.products.variants.destroy', [$product, $variant]) }}"
                                                  class="inline-block ml-3"
                                                  onsubmit="return confirm('Hapus varian ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-600 hover:underline">Hapus</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif

                    <h4 class="font-semibold text-gray-700 mb-2">Tambah Varian</h4>
                    <form method="POST" action="{{ route('admin.products.variants.store', $product) }}">
                        @csrf
                        <div class="grid grid-cols-1 md:grid-cols-5 gap-3">
                            <div>
                                <label for="new-size" class="block text-sm text-gray-700">Ukuran</label>
                                <input id="new-size" name="size" type="text" value="{{ old('size') }}" placeholder="M"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
                            </div>
                            <div>
                                <label for="new-color" class="block text-sm text-gray-700">Warna</label>
                                <input id="new-color" name="color" type="text" value="{{ old('color') }}" placeholder="Hitam"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
                            </div>
                            <div>
                                <label for="new-sku" class="block text-sm text-gray-700">SKU</label>
                                <input id="new-sku" name="sku" type="text" value="{{ old('sku') }}" placeholder="KAOS-HTM-M"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
                            </div>
                            <div>
                                <label for="new-stock" class="block text-sm text-gray-700">Stok</label>
                                <input id="new-stock" name="stock" type="number" min="0" value="{{ old('stock', 0) }}"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
                            </div>
                            <div class="flex items-end">
                                <button type="submit"
                                        class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                                    Tambah
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
```

**Verifikasi Task 4:** buka halaman edit produk di browser; tiga bagian tampil. Tambah varian baru → muncul di tabel.

---

## Task 5 — Gambar: upload banyak, gambar utama, hapus file

### 5.1 `app/Http/Controllers/Admin/ProductImageController.php`

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductImagesRequest;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProductImageController extends Controller
{
    public function store(ProductImagesRequest $request, Product $product)
    {
        $sortOrder = (int) $product->images()->max('sort_order');
        $hasPrimary = $product->images()->where('is_primary', true)->exists();

        DB::transaction(function () use ($request, $product, &$sortOrder, &$hasPrimary) {
            foreach ($request->file('images') as $file) {
                // Disimpan di storage/app/public/products, URL via /storage/...
                $path = $file->store('products', 'public');

                $product->images()->create([
                    'image_path' => $path,
                    'is_primary' => ! $hasPrimary, // gambar pertama otomatis utama
                    'sort_order' => $sortOrder++,
                ]);

                $hasPrimary = true;
            }
        });

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('success', 'Gambar berhasil diunggah.');
    }

    public function setPrimary(Product $product, ProductImage $image)
    {
        $this->ensureBelongsToProduct($product, $image);

        DB::transaction(function () use ($product, $image) {
            $product->images()->update(['is_primary' => false]);
            $image->update(['is_primary' => true]);
        });

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('success', 'Gambar utama diperbarui.');
    }

    public function destroy(Product $product, ProductImage $image)
    {
        $this->ensureBelongsToProduct($product, $image);

        $wasPrimary = $image->is_primary;
        $path = $image->image_path;

        DB::transaction(function () use ($product, $image, $wasPrimary) {
            $image->delete();

            // Jika gambar utama dihapus, promosikan gambar berikutnya.
            if ($wasPrimary) {
                $next = $product->images()->orderBy('sort_order')->orderBy('id')->first();
                if ($next !== null) {
                    $next->update(['is_primary' => true]);
                }
            }
        });

        // Hapus file fisik SETELAH baris DB terhapus (aman jika file sudah tidak ada).
        Storage::disk('public')->delete($path);

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('success', 'Gambar berhasil dihapus.');
    }

    private function ensureBelongsToProduct(Product $product, ProductImage $image): void
    {
        abort_unless((int) $image->product_id === (int) $product->id, 404);
    }
}
```

### 5.2 Tambahkan route gambar ke `routes/web.php`

Di dalam grup `admin`, setelah route varian:

```php
        Route::post('products/{product}/images', [ProductImageController::class, 'store'])
            ->name('products.images.store');
        Route::patch('products/{product}/images/{image}/primary', [ProductImageController::class, 'setPrimary'])
            ->name('products.images.primary');
        Route::delete('products/{product}/images/{image}', [ProductImageController::class, 'destroy'])
            ->name('products.images.destroy');
```

Tambahkan `use App\Http\Controllers\Admin\ProductImageController;` di bagian atas file.

**Verifikasi Task 5 (manual):**

1. Buka `http://127.0.0.1:8000/admin/products/{id}/edit`.
2. Unggah 2 gambar sekaligus → keduanya tampil, gambar pertama berlabel "Gambar Utama".
3. Klik "Jadikan Utama" pada gambar kedua → label pindah.
4. Hapus gambar utama → gambar sisa otomatis menjadi utama; file fisik hilang dari `storage/app/public/products`.

**Catatan:** jika gambar tampil rusak (404), jalankan `php artisan storage:link`. File tetap tersimpan walau link belum dibuat.

---

## Task 6 — Finalisasi `routes/web.php` + dashboard admin

### 6.1 Isi final `routes/web.php`

Samakan dengan isi berikut (semua import + route):

```php
<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductImageController;
use App\Http\Controllers\Admin\ProductVariantController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return view('welcome');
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
        Route::resource('products', ProductController::class)->except(['show']);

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

### 6.2 Ubah `resources/views/admin/dashboard.blade.php`

```blade
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Dashboard Admin
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @include('admin.partials.flash')

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <p class="mb-4">Anda login sebagai admin.</p>

                    <div class="flex gap-4">
                        <a href="{{ route('admin.categories.index') }}"
                           class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                            Kelola Kategori
                        </a>
                        <a href="{{ route('admin.products.index') }}"
                           class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                            Kelola Produk
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
```

**Verifikasi Task 6:**

```powershell
php artisan route:clear
php artisan route:list --path=admin
```

Harapan: route `admin.categories.*` (6), `admin.products.*` (6), varian (4), gambar (3), `admin.dashboard` (1) — semua dengan middleware `web`, `auth`, `admin`.

---

## Task 7 — Feature test

Buat folder `tests/Feature/Admin/`. Semua tes memakai `RefreshDatabase` (SQLite in-memory — aman, tidak menyentuh data dev).

### 7.1 `tests/Feature/Admin/AdminCategoryTest.php`

```php
<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCategoryTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => UserRole::ADMIN]);
    }

    public function test_customer_cannot_access_category_management()
    {
        $customer = User::factory()->create(['role' => UserRole::CUSTOMER]);

        $this->actingAs($customer)
            ->get(route('admin.categories.index'))
            ->assertForbidden();
    }

    public function test_admin_can_view_category_index_and_create_form()
    {
        $this->actingAs($this->admin())
            ->get(route('admin.categories.index'))
            ->assertOk()
            ->assertSee('Kategori');

        $this->actingAs($this->admin())
            ->get(route('admin.categories.create'))
            ->assertOk()
            ->assertSee('Tambah Kategori');
    }

    public function test_admin_can_view_category_edit_form()
    {
        $category = Category::factory()->create(['name' => 'Kaos Polos', 'slug' => 'kaos-polos']);

        $this->actingAs($this->admin())
            ->get(route('admin.categories.edit', $category))
            ->assertOk()
            ->assertSee('Kaos Polos')
            ->assertSee('kaos-polos');
    }

    public function test_admin_can_store_category_with_auto_slug()
    {
        $response = $this->actingAs($this->admin())->post(route('admin.categories.store'), [
            'name' => 'Kaos Polos',
            'description' => 'Kategori kaos.',
        ]);

        $response->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseHas('categories', [
            'name' => 'Kaos Polos',
            'slug' => 'kaos-polos',
        ]);
    }

    public function test_category_slug_is_unique()
    {
        Category::factory()->create(['name' => 'Kaos Polos', 'slug' => 'kaos-polos']);

        $this->actingAs($this->admin())->post(route('admin.categories.store'), [
            'name' => 'Kaos Polos',
        ]);

        $this->assertDatabaseHas('categories', [
            'name' => 'Kaos Polos',
            'slug' => 'kaos-polos-1',
        ]);
    }

    public function test_category_name_is_required()
    {
        $this->actingAs($this->admin())
            ->post(route('admin.categories.store'), ['name' => ''])
            ->assertSessionHasErrors('name');
    }

    public function test_admin_can_update_category_and_slug_regenerates_when_name_changes()
    {
        $category = Category::factory()->create(['name' => 'Kaos', 'slug' => 'kaos']);

        $response = $this->actingAs($this->admin())->put(route('admin.categories.update', $category), [
            'name' => 'Kaos Premium',
            'description' => 'Diperbarui.',
        ]);

        $response->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Kaos Premium',
            'slug' => 'kaos-premium',
        ]);
    }

    public function test_category_with_products_cannot_be_deleted()
    {
        $category = Category::factory()->create();
        Product::factory()->create(['category_id' => $category->id]);

        $response = $this->actingAs($this->admin())
            ->delete(route('admin.categories.destroy', $category));

        $response->assertRedirect(route('admin.categories.index'));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_category_with_only_soft_deleted_products_still_cannot_be_deleted()
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);
        $product->delete();

        $response = $this->actingAs($this->admin())
            ->delete(route('admin.categories.destroy', $category));

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_empty_category_can_be_deleted()
    {
        $category = Category::factory()->create();

        $response = $this->actingAs($this->admin())
            ->delete(route('admin.categories.destroy', $category));

        $response->assertRedirect(route('admin.categories.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }
}
```

### 7.2 `tests/Feature/Admin/AdminProductTest.php`

```php
<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminProductTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => UserRole::ADMIN]);
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Kaos Polos Hitam',
            'category_id' => Category::factory()->create()->id,
            'description' => 'Kaos katun combed.',
            'price' => 149000,
            'weight_gram' => 250,
            'is_active' => '1',
        ], $overrides);
    }

    public function test_customer_cannot_access_product_management()
    {
        $customer = User::factory()->create(['role' => UserRole::CUSTOMER]);

        $this->actingAs($customer)
            ->get(route('admin.products.index'))
            ->assertForbidden();
    }

    public function test_admin_can_view_product_index_with_search()
    {
        $category = Category::factory()->create();

        Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Alpha Shirt',
            'slug' => 'alpha-shirt',
        ]);
        Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Beta Pants',
            'slug' => 'beta-pants',
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('Alpha Shirt')
            ->assertSee('Beta Pants');

        $this->actingAs($this->admin())
            ->get(route('admin.products.index', ['q' => 'Alpha']))
            ->assertOk()
            ->assertSee('Alpha Shirt')
            ->assertDontSee('Beta Pants');
    }

    public function test_admin_can_view_product_edit_page_with_variants_and_images()
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->create(['product_id' => $product->id]);
        ProductImage::factory()->create([
            'product_id' => $product->id,
            'image_path' => 'products/edit-page.jpg',
            'is_primary' => true,
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('Data Produk')
            ->assertSee('Gambar Produk')
            ->assertSee('Tambah Varian');
    }

    public function test_admin_can_create_product_with_auto_slug_and_price_in_rupiah()
    {
        $payload = $this->validPayload();

        $response = $this->actingAs($this->admin())
            ->post(route('admin.products.store'), $payload);

        $product = Product::first();

        $response->assertRedirect(route('admin.products.edit', $product));

        $this->assertDatabaseHas('products', [
            'name' => 'Kaos Polos Hitam',
            'slug' => 'kaos-polos-hitam',
            'price' => 149000,
            'weight_gram' => 250,
            'is_active' => true,
        ]);
    }

    public function test_product_creation_validates_required_fields()
    {
        $this->actingAs($this->admin())
            ->post(route('admin.products.store'), [])
            ->assertSessionHasErrors(['name', 'category_id', 'price', 'weight_gram']);
    }

    public function test_product_price_must_be_an_integer()
    {
        $payload = $this->validPayload(['price' => '149.000']);

        $this->actingAs($this->admin())
            ->post(route('admin.products.store'), $payload)
            ->assertSessionHasErrors('price');
    }

    public function test_admin_can_update_product_and_slug_regenerates_when_name_changes()
    {
        $product = Product::factory()->create([
            'name' => 'Kaos Lama',
            'slug' => 'kaos-lama',
        ]);

        $response = $this->actingAs($this->admin())->put(route('admin.products.update', $product), [
            'name' => 'Kaos Baru',
            'category_id' => $product->category_id,
            'description' => 'Deskripsi baru.',
            'price' => 159000,
            'weight_gram' => 300,
            // is_active sengaja tidak dikirim -> checkbox tidak dicentang
        ]);

        $response->assertRedirect(route('admin.products.edit', $product));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Kaos Baru',
            'slug' => 'kaos-baru',
            'price' => 159000,
            'is_active' => false,
        ]);
    }

    public function test_product_slug_stays_unique_even_against_soft_deleted_products()
    {
        $old = Product::factory()->create(['name' => 'Kaos Polos', 'slug' => 'kaos-polos']);
        $old->delete();

        $this->actingAs($this->admin())->post(route('admin.products.store'), $this->validPayload([
            'name' => 'Kaos Polos',
        ]));

        $this->assertDatabaseHas('products', ['slug' => 'kaos-polos-1']);
        $this->assertSame(2, Product::withTrashed()->where('name', 'Kaos Polos')->count());
    }

    public function test_product_destroy_is_soft_delete()
    {
        $product = Product::factory()->create();

        $response = $this->actingAs($this->admin())
            ->delete(route('admin.products.destroy', $product));

        $response->assertRedirect(route('admin.products.index'));

        $this->assertSoftDeleted('products', ['id' => $product->id]);
    }
}
```

### 7.3 `tests/Feature/Admin/AdminProductVariantTest.php`

```php
<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminProductVariantTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => UserRole::ADMIN]);
    }

    private function variantPayload(array $overrides = []): array
    {
        return array_merge([
            'size' => 'M',
            'color' => 'Hitam',
            'sku' => 'KAOS-HTM-M',
            'stock' => 10,
            'is_active' => '1',
        ], $overrides);
    }

    private function createOrderItemFor(Product $product, ProductVariant $variant): void
    {
        $order = Order::create([
            'order_number' => 'INV-TEST-0001',
            'user_id' => User::factory()->create()->id,
            'status' => 'pending_payment',
            'subtotal' => 100000,
            'shipping_cost' => 0,
            'total_amount' => 100000,
            'recipient_name' => 'Test Penerima',
            'phone' => '08123456789',
            'province' => 'DKI Jakarta',
            'city' => 'Jakarta',
            'postal_code' => '12345',
            'address_line' => 'Jl. Testing No. 1',
        ]);

        $order->items()->create([
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'product_name' => $product->name,
            'sku' => $variant->sku,
            'size' => $variant->size,
            'color' => $variant->color,
            'price' => 100000,
            'quantity' => 1,
            'subtotal' => 100000,
        ]);
    }

    public function test_admin_can_add_variant_to_product()
    {
        $product = Product::factory()->create();

        $response = $this->actingAs($this->admin())
            ->post(route('admin.products.variants.store', $product), $this->variantPayload());

        $response->assertRedirect(route('admin.products.edit', $product));

        $this->assertDatabaseHas('product_variants', [
            'product_id' => $product->id,
            'size' => 'M',
            'color' => 'Hitam',
            'sku' => 'KAOS-HTM-M',
            'stock' => 10,
            'is_active' => true,
        ]);
    }

    public function test_variant_sku_must_be_unique()
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->create(['product_id' => $product->id, 'sku' => 'SKU-DIPAKAI']);

        $this->actingAs($this->admin())
            ->post(route('admin.products.variants.store', $product), $this->variantPayload([
                'sku' => 'SKU-DIPAKAI',
            ]))
            ->assertSessionHasErrors('sku');
    }

    public function test_size_color_combination_must_be_unique_per_product()
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->create([
            'product_id' => $product->id,
            'size' => 'M',
            'color' => 'Hitam',
            'sku' => 'SKU-LAMA',
        ]);

        $this->actingAs($this->admin())
            ->post(route('admin.products.variants.store', $product), $this->variantPayload([
                'sku' => 'SKU-BARU',
            ]))
            ->assertSessionHasErrors('size');
    }

    public function test_same_size_color_combination_is_allowed_on_different_products()
    {
        $other = Product::factory()->create();
        ProductVariant::factory()->create([
            'product_id' => $other->id,
            'size' => 'M',
            'color' => 'Hitam',
            'sku' => 'SKU-LAIN',
        ]);

        $product = Product::factory()->create();

        $this->actingAs($this->admin())
            ->post(route('admin.products.variants.store', $product), $this->variantPayload([
                'sku' => 'SKU-BARU',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('product_variants', [
            'product_id' => $product->id,
            'size' => 'M',
            'color' => 'Hitam',
            'sku' => 'SKU-BARU',
        ]);
    }

    public function test_stock_cannot_be_negative()
    {
        $product = Product::factory()->create();

        $this->actingAs($this->admin())
            ->post(route('admin.products.variants.store', $product), $this->variantPayload([
                'stock' => -1,
            ]))
            ->assertSessionHasErrors('stock');
    }

    public function test_admin_can_view_variant_edit_form()
    {
        $product = Product::factory()->create();
        $variant = ProductVariant::factory()->create(['product_id' => $product->id]);

        $this->actingAs($this->admin())
            ->get(route('admin.products.variants.edit', [$product, $variant]))
            ->assertOk()
            ->assertSee($variant->sku);
    }

    public function test_admin_can_update_variant()
    {
        $product = Product::factory()->create();
        $variant = ProductVariant::factory()->create(['product_id' => $product->id]);

        $response = $this->actingAs($this->admin())->patch(
            route('admin.products.variants.update', [$product, $variant]),
            $this->variantPayload([
                'size' => 'L',
                'color' => 'Putih',
                'sku' => 'SKU-UPDATED',
                'stock' => 7,
            ])
        );

        $response->assertRedirect(route('admin.products.edit', $product));

        $this->assertDatabaseHas('product_variants', [
            'id' => $variant->id,
            'size' => 'L',
            'color' => 'Putih',
            'sku' => 'SKU-UPDATED',
            'stock' => 7,
        ]);
    }

    public function test_variant_of_another_product_returns_404()
    {
        $productA = Product::factory()->create();
        $productB = Product::factory()->create();
        $variantB = ProductVariant::factory()->create(['product_id' => $productB->id]);

        $this->actingAs($this->admin())
            ->get(route('admin.products.variants.edit', [$productA, $variantB]))
            ->assertNotFound();
    }

    public function test_variant_without_order_items_can_be_deleted()
    {
        $product = Product::factory()->create();
        $variant = ProductVariant::factory()->create(['product_id' => $product->id]);

        $response = $this->actingAs($this->admin())
            ->delete(route('admin.products.variants.destroy', [$product, $variant]));

        $response->assertRedirect(route('admin.products.edit', $product));
        $this->assertDatabaseMissing('product_variants', ['id' => $variant->id]);
    }

    public function test_variant_with_order_items_cannot_be_deleted()
    {
        $product = Product::factory()->create();
        $variant = ProductVariant::factory()->create(['product_id' => $product->id]);
        $this->createOrderItemFor($product, $variant);

        $response = $this->actingAs($this->admin())
            ->delete(route('admin.products.variants.destroy', [$product, $variant]));

        $response->assertRedirect(route('admin.products.edit', $product));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('product_variants', ['id' => $variant->id]);
    }
}
```

### 7.4 `tests/Feature/Admin/AdminProductImageTest.php`

```php
<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminProductImageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => UserRole::ADMIN]);
    }

    public function test_admin_can_upload_multiple_images_and_first_becomes_primary()
    {
        $product = Product::factory()->create();

        $response = $this->actingAs($this->admin())->post(
            route('admin.products.images.store', $product),
            [
                'images' => [
                    UploadedFile::fake()->create('depan.jpg', 100, 'image/jpeg'),
                    UploadedFile::fake()->create('belakang.png', 100, 'image/png'),
                ],
            ]
        );

        $response->assertRedirect(route('admin.products.edit', $product));
        $this->assertDatabaseCount('product_images', 2);

        $images = $product->images()->orderBy('sort_order')->get();

        $this->assertTrue($images[0]->is_primary);
        $this->assertFalse($images[1]->is_primary);
        Storage::disk('public')->assertExists($images[0]->image_path);
        Storage::disk('public')->assertExists($images[1]->image_path);
    }

    public function test_new_upload_is_not_primary_when_product_already_has_primary()
    {
        $product = Product::factory()->create();
        ProductImage::factory()->create([
            'product_id' => $product->id,
            'image_path' => 'products/utama.jpg',
            'is_primary' => true,
        ]);

        $this->actingAs($this->admin())->post(
            route('admin.products.images.store', $product),
            ['images' => [UploadedFile::fake()->create('tambahan.jpg', 100, 'image/jpeg')]]
        );

        $newImage = $product->images()->where('image_path', '!=', 'products/utama.jpg')->first();

        $this->assertFalse($newImage->is_primary);
        $this->assertSame(1, $product->images()->where('is_primary', true)->count());
    }

    public function test_images_are_required_on_upload()
    {
        $product = Product::factory()->create();

        $this->actingAs($this->admin())
            ->post(route('admin.products.images.store', $product), [])
            ->assertSessionHasErrors('images');
    }

    public function test_non_image_file_is_rejected()
    {
        $product = Product::factory()->create();

        $this->actingAs($this->admin())
            ->post(route('admin.products.images.store', $product), [
                'images' => [UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf')],
            ])
            ->assertSessionHasErrors('images.0');
    }

    public function test_admin_can_set_primary_image()
    {
        $product = Product::factory()->create();
        $first = ProductImage::factory()->create([
            'product_id' => $product->id,
            'image_path' => 'products/pertama.jpg',
            'is_primary' => true,
            'sort_order' => 0,
        ]);
        $second = ProductImage::factory()->create([
            'product_id' => $product->id,
            'image_path' => 'products/kedua.jpg',
            'is_primary' => false,
            'sort_order' => 1,
        ]);

        $response = $this->actingAs($this->admin())
            ->patch(route('admin.products.images.primary', [$product, $second]));

        $response->assertRedirect(route('admin.products.edit', $product));
        $this->assertFalse($first->fresh()->is_primary);
        $this->assertTrue($second->fresh()->is_primary);
    }

    public function test_deleting_primary_image_promotes_next_and_removes_file()
    {
        $product = Product::factory()->create();
        $primary = ProductImage::factory()->create([
            'product_id' => $product->id,
            'image_path' => 'products/utama.jpg',
            'is_primary' => true,
            'sort_order' => 0,
        ]);
        $next = ProductImage::factory()->create([
            'product_id' => $product->id,
            'image_path' => 'products/cadangan.jpg',
            'is_primary' => false,
            'sort_order' => 1,
        ]);

        Storage::disk('public')->put('products/utama.jpg', 'isi-file');

        $response = $this->actingAs($this->admin())
            ->delete(route('admin.products.images.destroy', [$product, $primary]));

        $response->assertRedirect(route('admin.products.edit', $product));
        $this->assertDatabaseMissing('product_images', ['id' => $primary->id]);
        $this->assertTrue($next->fresh()->is_primary);
        Storage::disk('public')->assertMissing('products/utama.jpg');
    }

    public function test_deleting_non_primary_image_removes_file()
    {
        $product = Product::factory()->create();
        $primary = ProductImage::factory()->create([
            'product_id' => $product->id,
            'image_path' => 'products/utama.jpg',
            'is_primary' => true,
            'sort_order' => 0,
        ]);
        $extra = ProductImage::factory()->create([
            'product_id' => $product->id,
            'image_path' => 'products/ekstra.jpg',
            'is_primary' => false,
            'sort_order' => 1,
        ]);

        Storage::disk('public')->put('products/ekstra.jpg', 'isi-file');

        $this->actingAs($this->admin())
            ->delete(route('admin.products.images.destroy', [$product, $extra]));

        $this->assertDatabaseMissing('product_images', ['id' => $extra->id]);
        $this->assertTrue($primary->fresh()->is_primary);
        Storage::disk('public')->assertMissing('products/ekstra.jpg');
    }

    public function test_image_of_another_product_returns_404()
    {
        $productA = Product::factory()->create();
        $productB = Product::factory()->create();
        $imageB = ProductImage::factory()->create([
            'product_id' => $productB->id,
            'image_path' => 'products/lain.jpg',
        ]);

        $this->actingAs($this->admin())
            ->delete(route('admin.products.images.destroy', [$productA, $imageB]))
            ->assertNotFound();
    }
}
```

---

## Task 8 — Jalankan tes & verifikasi manual

### 8.1 Tes otomatis

```powershell
php artisan config:clear
php artisan route:clear
php artisan test
```

**Hasil yang diharapkan:** semua tes hijau. Total **60 tes** (23 tes lama + 37 tes baru: 10 kategori, 9 produk, 10 varian, 8 gambar).

Jika ingin cepat saat iterasi:

```powershell
php artisan test --filter=AdminCategoryTest
php artisan test --filter=AdminProductTest
php artisan test --filter=AdminProductVariantTest
php artisan test --filter=AdminProductImageTest
```

### 8.2 Verifikasi manual di browser

```powershell
php artisan serve
```

Login sebagai `admin@example.com` / `password`, lalu uji:

| Skenario | Langkah | Hasil yang diharapkan |
|----------|---------|----------------------|
| Dashboard | buka `/admin` | tampil tombol "Kelola Kategori" & "Kelola Produk" |
| Buat kategori | Kategori → Tambah → isi "Kaos Polos" → Simpan | muncul di daftar, slug `kaos-polos` |
| Slug unik | tambah lagi "Kaos Polos" | slug `kaos-polos-1` |
| Ubah kategori | edit nama menjadi "Kaos Premium" | slug berubah `kaos-premium` |
| Proteksi hapus kategori | hapus kategori yang masih punya produk | pesan error, kategori tetap ada |
| Buat produk | Produk → Tambah → isi lengkap → Simpan | diarahkan ke halaman edit produk |
| Validasi produk | isi harga `149.000` (pakai titik) | pesan error harga harus angka bulat |
| Upload gambar | pilih 2 file JPG/PNG → Unggah | 2 gambar tampil; yang pertama "Gambar Utama" |
| Ganti gambar utama | klik "Jadikan Utama" pada gambar kedua | label pindah ke gambar kedua |
| Hapus gambar utama | hapus gambar utama | gambar lain otomatis jadi utama; file hilang dari `storage/app/public/products` |
| Tambah varian | isi ukuran M, warna Hitam, SKU unik, stok 10 → Tambah | varian muncul di tabel |
| Varian ganda | tambah lagi M / Hitam dengan SKU lain | error "Kombinasi ukuran + warna ini sudah ada" |
| SKU ganda | tambah varian dengan SKU yang sudah dipakai | error "SKU sudah dipakai varian lain" |
| Pencarian produk | isi kolom cari dengan nama produk | daftar terfilter |
| Pagination | kosongkan pencarian (ada 20 produk seed) | muncul link halaman; maksimal 10 baris per halaman |
| Hapus produk | hapus produk dari daftar | produk hilang dari daftar (soft delete, baris DB tetap ada) |
| Proteksi role | logout, login `customer@example.com`, buka `/admin/products` | halaman **403 Forbidden** |

Hentikan server dengan `Ctrl+C`.

> Halaman tampil tanpa CSS jika build aset masih bermasalah (sejak Fase 0). Yang dinilai adalah status HTTP, data yang tampil, dan perilaku CRUD.

---

## Task 9 — Commit

```powershell
git add app/Http/Requests/Admin app/Http/Controllers/Admin/CategoryController.php app/Http/Controllers/Admin/ProductController.php app/Http/Controllers/Admin/ProductVariantController.php app/Http/Controllers/Admin/ProductImageController.php
git add resources/views/admin routes/web.php
git add tests/Feature/Admin
git commit -m "feat: admin category & product CRUD with variants and images"
```

Jangan men-commit file yang tidak terkait (mis. `skills-lock.json`, `.agents/`).

---

## Checklist Eksekusi Fase 3

- [ ] Task 1: 4 Form Request dibuat; `composer dump-autoload` bersih
- [ ] Task 2: partial flash/errors, `CategoryController`, 3 view kategori, route resource kategori
- [ ] Task 3: `ProductController` (with('category'), withCount, search, paginate), view index/create/form, route resource produk
- [ ] Task 4: `ProductVariantController` + route nested varian + view edit varian + view edit produk lengkap
- [ ] Task 5: `ProductImageController` (upload banyak, primary, hapus file) + route gambar
- [ ] Task 6: `routes/web.php` final; dashboard admin berisi link
- [ ] Task 7: 4 file tes dibuat di `tests/Feature/Admin/`
- [ ] Task 8: `php artisan test` hijau (~60 tes); verifikasi manual sesuai tabel
- [ ] Task 9: commit berhasil
- [ ] **DoD tercapai**

---

## Troubleshooting

| Gejala | Penyebab umum | Solusi |
|--------|---------------|--------|
| `Route [admin.products.variants.store] not defined` | route belum ditambahkan / cache | pastikan Task 4.2 & 6.1 diterapkan; `php artisan route:clear` |
| 403 saat membuka `/admin` | akun bukan admin / seed belum jalan | cek `role` user; `php artisan migrate:fresh --seed` jika data dev rusak |
| `Target class [admin] does not exist` | alias middleware hilang | cek `app/Http/Kernel.php` (Fase 2); `php artisan route:clear` |
| `Attempted to lazy load [category] on model [Product]` | relasi tidak di-eager-load | tambahkan `with('category')` di `index` / `load(...)` di `edit` |
| `SQLSTATE[23000] ... foreign key constraint fails` saat hapus kategori | guard Task 2.3 dilewati | pastikan cek `products()->withTrashed()->exists()` sebelum delete |
| `SQLSTATE[23000]` saat hapus varian | varian ada di `order_items` (RESTRICT) | itu memang aturan bisnis; nonaktifkan varian, jangan hapus |
| Gambar 404 di browser | symlink storage belum ada | `php artisan storage:link` |
| Tes upload gagal "file must be an image" | fake file dibuat tanpa mime | `UploadedFile::fake()->create('a.jpg', 100, 'image/jpeg')` |
| `Class "App\Http\Requests\Admin\ProductRequest" not found` | autoload belum diperbarui | `composer dump-autoload` |
| `Undefined variable: product` di form partial | view create mengirim `$product` | jangan pass `$product` di create; partial memakai `isset($product)` |
| Slug kategori tidak berubah saat edit | nama tidak diubah | perilaku benar: slug hanya dibuat ulang jika nama berubah |
| Checkbox `is_active` selalu tercentang setelah validasi gagal | logika old input | gunakan pola `session()->hasOldInput()` seperti di partial form |

---

## Larangan Selama Fase 3

- Jangan mengubah migration, model, atau seeder Fase 1.
- Jangan mengubah middleware/proteksi role Fase 2.
- Jangan membuat halaman katalog/detail produk customer — itu Fase 4.
- Jangan menambahkan cache kategori — itu Fase 4.
- Jangan memakai `->get()` untuk daftar panjang di admin; wajib `paginate()`.
- Jangan memakai `forceDelete()` untuk produk.
- Jangan menyimpan upload langsung ke `public_path()`; gunakan disk `public` (`storage/app/public`).
- Jangan mengizinkan hapus varian yang punya `order_items`.
- Jangan menambah package baru.

---

## Struktur Akhir yang Diharapkan (file Fase 3)

```
app/
├── Http/
│   ├── Controllers/Admin/
│   │   ├── CategoryController.php          (baru)
│   │   ├── ProductController.php           (baru)
│   │   ├── ProductImageController.php      (baru)
│   │   ├── ProductVariantController.php    (baru)
│   │   └── DashboardController.php         (tetap)
│   └── Requests/Admin/
│       ├── CategoryRequest.php             (baru)
│       ├── ProductImagesRequest.php        (baru)
│       ├── ProductRequest.php              (baru)
│       └── ProductVariantRequest.php       (baru)
resources/views/admin/
├── partials/{flash,errors}.blade.php       (baru)
├── dashboard.blade.php                     (diubah)
├── categories/{index,create,edit}.blade.php (baru)
├── products/{index,create,edit,form}.blade.php (baru)
└── products/variants/edit.blade.php        (baru)
routes/web.php                              (diubah)
tests/Feature/Admin/
├── AdminCategoryTest.php                   (baru)
├── AdminProductTest.php                    (baru)
├── AdminProductImageTest.php               (baru)
└── AdminProductVariantTest.php             (baru)
```

---

**Lokasi dokumen:** `/plans/FASE-3-ADMIN-CRUD.md`

Setelah DoD terpenuhi, lanjut ke **Fase 4: Katalog (Customer)** sesuai `PLANNING.md`.









