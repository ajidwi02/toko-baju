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
