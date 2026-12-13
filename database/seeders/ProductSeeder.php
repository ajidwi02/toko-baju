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
