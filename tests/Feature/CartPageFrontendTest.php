<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class CartPageFrontendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        DB::flushQueryLog();
    }

    private function customer(): User
    {
        return User::factory()->create(['role' => UserRole::CUSTOMER]);
    }

    private function makeVariant(array $variantAttributes = [], array $productAttributes = []): ProductVariant
    {
        $product = Product::factory()->create($productAttributes);

        return ProductVariant::factory()->create(array_merge([
            'product_id' => $product->id,
            'sku' => 'CART-'.Str::upper(Str::random(8)),
            'size' => 'M',
            'color' => 'Hitam',
            'stock' => 10,
            'is_active' => true,
        ], $variantAttributes));
    }

    private function addCartItem(User $user, ProductVariant $variant, int $quantity): CartItem
    {
        return CartItem::create([
            'user_id' => $user->id,
            'product_variant_id' => $variant->id,
            'quantity' => $quantity,
        ]);
    }

    public function test_cart_page_uses_retro_notebook_layout_and_assets()
    {
        $customer = $this->customer();
        $variant = $this->makeVariant(
            ['stock' => 10],
            ['name' => 'Kemeja Uji', 'slug' => 'kemeja-uji', 'price' => 100000]
        );
        $this->addCartItem($customer, $variant, 1);

        $this->actingAs($customer)
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee('cart-layout', false)
            ->assertSee('cart-list', false)
            ->assertSee('cart-note', false)
            ->assertSee('Nota belanja')
            ->assertSee('Daftar belanja')
            ->assertSee('Ringkasan nota')
            ->assertSee('Lanjut ke Checkout')
            ->assertSee('href="'.e(route('checkout.index')).'"', false)
            ->assertSee('css/cart.css')
            ->assertSee('js/cart.js')
            ->assertDontSee('min-w-full')
            ->assertDontSee('rounded-lg bg-white');

        $cartCss = file_get_contents(public_path('css/cart.css'));

        $this->assertIsString($cartCss);
        $this->assertMatchesRegularExpression(
            '/\.cart-thumb__img\[hidden\]\s*\{\s*display\s*:\s*none\s*;\s*\}/',
            $cartCss
        );
    }

    public function test_cart_page_keeps_form_contract_and_accessible_quantity_controls()
    {
        $customer = $this->customer();
        $variant = $this->makeVariant(['stock' => 10]);
        $item = $this->addCartItem($customer, $variant, 2);

        $this->actingAs($customer)
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee('action="'.e(route('cart.update', $item)).'"', false)
            ->assertSee('name="_method" value="PATCH"', false)
            ->assertSee('name="quantity"', false)
            ->assertSee('action="'.e(route('cart.destroy', $item)).'"', false)
            ->assertSee('name="_method" value="DELETE"', false)
            ->assertSee('data-cart-page', false)
            ->assertSee('data-qty', false)
            ->assertSee('data-qty-input', false)
            ->assertSee('data-qty-step="-1"', false)
            ->assertSee('data-qty-step="1"', false)
            ->assertSee('aria-label="Kurangi jumlah"', false)
            ->assertSee('aria-label="Tambah jumlah"', false)
            ->assertSee('Hapus item ini dari keranjang?')
            ->assertSee('M / Hitam')
            ->assertSee('Stok: 10');
    }

    public function test_cart_page_renders_thumbnail_fallback_and_unavailable_state()
    {
        $customer = $this->customer();

        $variantA = $this->makeVariant(['stock' => 10], ['name' => 'Kaos Bergambar', 'slug' => 'kaos-bergambar']);
        ProductImage::factory()->create([
            'product_id' => $variantA->product_id,
            'image_path' => 'products/kaos-a.jpg',
            'is_primary' => true,
            'sort_order' => 0,
        ]);
        $this->addCartItem($customer, $variantA, 1);

        $variantB = $this->makeVariant(['stock' => 10], ['name' => 'Kaos Polos', 'slug' => 'kaos-polos']);
        $this->addCartItem($customer, $variantB, 1);

        $variantC = $this->makeVariant(['stock' => 10], ['name' => 'Kaos Lama', 'slug' => 'kaos-lama']);
        $productC = Product::query()->findOrFail($variantC->product_id);
        $this->addCartItem($customer, $variantC, 1);
        $productC->delete();

        $this->actingAs($customer)
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee('cart-thumb__img', false)
            ->assertSee('kaos-a.jpg')
            ->assertSee('onerror="this.hidden = true"', false)
            ->assertSee('cart-thumb__tee', false)
            ->assertSee('Produk tidak tersedia')
            ->assertSee('cart-item--unavailable', false);
    }

    public function test_cart_page_eager_loads_primary_images_with_one_query()
    {
        $customer = $this->customer();
        $variantA = $this->makeVariant(['stock' => 10]);
        $variantB = $this->makeVariant(['stock' => 10]);

        ProductImage::factory()->create([
            'product_id' => $variantA->product_id,
            'image_path' => 'products/kaos-a.jpg',
            'is_primary' => true,
            'sort_order' => 0,
        ]);
        ProductImage::factory()->create([
            'product_id' => $variantB->product_id,
            'image_path' => 'products/kaos-b.jpg',
            'is_primary' => true,
            'sort_order' => 0,
        ]);

        $this->addCartItem($customer, $variantA, 1);
        $this->addCartItem($customer, $variantB, 1);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($customer)->get(route('cart.index'))->assertOk();

        $queries = DB::getQueryLog();
        $imageQueries = array_filter($queries, function ($query) {
            return Str::contains($query['query'], 'from "product_images"');
        });
        $variantQueries = array_filter($queries, function ($query) {
            return Str::contains($query['query'], 'from "product_variants"');
        });
        $productQueries = array_filter($queries, function ($query) {
            return Str::contains($query['query'], 'from "products"');
        });

        $this->assertCount(1, $imageQueries);
        $this->assertCount(1, $variantQueries);
        $this->assertCount(1, $productQueries);
    }

    public function test_empty_cart_shows_retro_empty_state()
    {
        $customer = $this->customer();

        $this->actingAs($customer)
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee('cart-empty', false)
            ->assertSee('Keranjang masih kosong.')
            ->assertSee('Lihat Katalog')
            ->assertSee('href="'.e(route('products.index')).'"', false)
            ->assertDontSee('Lanjut ke Checkout')
            ->assertDontSee('data-cart-page', false);
    }
}
