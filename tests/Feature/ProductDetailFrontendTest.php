<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductDetailFrontendTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_detail_renders_retro_sheet_with_price_variants_and_order_form()
    {
        $product = $this->productWithTwoImages();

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

        $this->get(route('products.show', 'kaos-premium'))
            ->assertOk()
            ->assertSee('product-crumbs', false)
            ->assertSee('product-sheet', false)
            ->assertSee('data-product-sheet', false)
            ->assertSee('product-plate', false)
            ->assertSee('product-slip', false)
            ->assertSee('Nota pesanan')
            ->assertSee('Kaos Premium')
            ->assertSee('Rp 149.000')
            ->assertSee('Bahan katun combed 30s.')
            ->assertSee('Berat 250 g')
            ->assertSee('Stok: 5')
            ->assertSee('Tambah ke Keranjang')
            ->assertSee('name="product_variant_id"', false)
            ->assertSee('css/storefront.css')
            ->assertSee('js/product-detail.js');
    }

    public function test_detail_selected_options_keep_query_links_and_out_of_stock_size_is_not_a_link()
    {
        $product = $this->productWithTwoImages();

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

        $response = $this->get(route('products.show', [
            'slug' => 'kaos-premium',
            'size' => 'M',
            'color' => 'Putih',
        ]));

        $response->assertOk()
            ->assertSee('Stok: 2')
            ->assertSee('href="'.e(route('products.show', ['slug' => 'kaos-premium', 'size' => 'M', 'color' => 'Hitam'])).'"', false)
            ->assertSee('option-chip--out', false);

        $html = $response->getContent();

        $this->assertSame(2, substr_count($html, 'aria-current="true"'));
        $this->assertStringNotContainsString(
            'href="'.e(route('products.show', ['slug' => 'kaos-premium', 'size' => 'L'])).'"',
            $html
        );
    }

    public function test_detail_gallery_uses_thumbnails_when_multiple_images_exist_and_tee_fallback_when_empty()
    {
        $product = $this->productWithTwoImages();

        $response = $this->get(route('products.show', 'kaos-premium'));

        $response->assertOk()
            ->assertSee('data-gallery-main', false)
            ->assertSee('data-gallery-thumb', false)
            ->assertSee('detail-1.jpg')
            ->assertSee('detail-2.jpg')
            ->assertSee('product-plate__tee', false)
            ->assertSee('onerror="this.hidden = true"', false);

        $this->assertSame(2, substr_count($response->getContent(), 'class="product-thumb '));

        $emptyProduct = Product::factory()->create([
            'name' => 'Kaos Tanpa Foto',
            'slug' => 'kaos-tanpa-foto',
        ]);

        $this->get(route('products.show', $emptyProduct->slug))
            ->assertOk()
            ->assertSee('product-plate__tee', false)
            ->assertDontSee('data-gallery-main', false)
            ->assertDontSee('data-gallery-thumb', false);
    }

    public function test_sold_out_variant_and_product_without_variants_explain_next_step()
    {
        $product = $this->productWithTwoImages();

        ProductVariant::factory()->create([
            'product_id' => $product->id,
            'sku' => 'KP-M-HTM',
            'size' => 'M',
            'color' => 'Hitam',
            'stock' => 0,
        ]);

        $this->get(route('products.show', 'kaos-premium'))
            ->assertOk()
            ->assertSee('Stok: 0')
            ->assertSee('Stok habis untuk kombinasi ini.')
            ->assertDontSee('Tambah ke Keranjang');

        $withoutVariants = Product::factory()->create([
            'name' => 'Kaos Kosong',
            'slug' => 'kaos-kosong',
        ]);

        $this->get(route('products.show', $withoutVariants->slug))
            ->assertOk()
            ->assertSee('Belum ada varian yang tersedia.')
            ->assertDontSee('name="product_variant_id"', false);
    }

    private function productWithTwoImages(): Product
    {
        $category = Category::factory()->create(['name' => 'Kaos', 'slug' => 'kaos']);

        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Kaos Premium',
            'slug' => 'kaos-premium',
            'description' => 'Bahan katun combed 30s.',
            'price' => 149000,
            'weight_gram' => 250,
        ]);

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

        return $product;
    }
}
