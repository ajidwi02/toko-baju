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
