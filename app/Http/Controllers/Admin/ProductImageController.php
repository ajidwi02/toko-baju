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
