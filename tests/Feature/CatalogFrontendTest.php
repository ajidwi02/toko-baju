<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class CatalogFrontendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Cache kategori bertahan antar tes dalam satu proses; pastikan bersih.
        Cache::flush();
    }

    public function test_catalog_renders_retro_index_masthead_and_product_cards()
    {
        $category = Category::factory()->create(['name' => 'Kaos', 'slug' => 'kaos']);

        Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Kaos Indeks',
            'slug' => 'kaos-indeks',
            'price' => 129000,
        ]);

        $this->get(route('products.index'))
            ->assertOk()
            ->assertSee('catalog-masthead', false)
            ->assertSee('Indeks cetak')
            ->assertSee('catalog-grid', false)
            ->assertSee('retro-card', false)
            ->assertSee('Kaos Indeks')
            ->assertSee('Rp 129.000');
    }

    public function test_catalog_filter_marks_active_chip_and_keeps_state_in_search_form()
    {
        $category = Category::factory()->create(['name' => 'Kaos', 'slug' => 'kaos']);

        Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Kaos Saring',
            'slug' => 'kaos-saring',
        ]);

        $this->get(route('products.index', ['category' => 'kaos', 'q' => 'Saring']))
            ->assertOk()
            ->assertSee('aria-current="page"', false)
            ->assertSee('name="category" value="kaos"', false)
            ->assertSee('value="Saring"', false);
    }

    public function test_catalog_pagination_uses_retro_pager_with_query_string()
    {
        $category = Category::factory()->create(['name' => 'Kaos', 'slug' => 'kaos']);

        foreach (range(1, 13) as $i) {
            Product::factory()->create([
                'category_id' => $category->id,
                'name' => 'Katalog '.str_pad($i, 2, '0', STR_PAD_LEFT),
                'slug' => 'katalog-'.$i,
            ]);
        }

        $this->get(route('products.index', ['q' => 'Katalog']))
            ->assertOk()
            ->assertSee('pager', false)
            ->assertSee('Sebelumnya')
            ->assertSee('Berikutnya')
            ->assertSee('q=Katalog', false);
    }

    public function test_catalog_empty_search_offers_show_all_action()
    {
        $this->get(route('products.index', ['q' => 'tidak-ada-barang-ini']))
            ->assertOk()
            ->assertSee('Tidak ada produk yang cocok.')
            ->assertSee('Tampilkan semua')
            ->assertDontSee('catalog-grid', false);
    }
}
