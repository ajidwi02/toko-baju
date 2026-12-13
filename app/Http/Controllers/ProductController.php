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
