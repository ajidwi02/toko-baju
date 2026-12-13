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
