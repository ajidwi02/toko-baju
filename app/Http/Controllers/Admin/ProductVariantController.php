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
