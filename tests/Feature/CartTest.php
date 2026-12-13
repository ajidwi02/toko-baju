<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class CartTest extends TestCase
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

    public function test_guest_is_redirected_to_login_from_cart()
    {
        $this->get(route('cart.index'))->assertRedirect(route('login'));

        $this->post(route('cart.store'), [])->assertRedirect(route('login'));
    }

    public function test_customer_can_add_variant_to_cart()
    {
        $customer = $this->customer();
        $variant = $this->makeVariant(['stock' => 5]);

        $this->actingAs($customer)
            ->post(route('cart.store'), [
                'product_variant_id' => $variant->id,
                'quantity' => 2,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $customer->id,
            'product_variant_id' => $variant->id,
            'quantity' => 2,
        ]);
    }

    public function test_adding_same_variant_increments_quantity_instead_of_new_row()
    {
        $customer = $this->customer();
        $variant = $this->makeVariant(['stock' => 5]);

        $this->actingAs($customer)->post(route('cart.store'), [
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);
        $this->actingAs($customer)->post(route('cart.store'), [
            'product_variant_id' => $variant->id,
            'quantity' => 2,
        ]);

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $customer->id,
            'product_variant_id' => $variant->id,
            'quantity' => 3,
        ]);
        $this->assertSame(1, CartItem::query()
            ->where('user_id', $customer->id)
            ->where('product_variant_id', $variant->id)
            ->count());
    }

    public function test_customer_cannot_add_more_than_available_stock()
    {
        $customer = $this->customer();
        $variant = $this->makeVariant(['stock' => 2]);

        $this->actingAs($customer)
            ->post(route('cart.store'), [
                'product_variant_id' => $variant->id,
                'quantity' => 3,
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('cart_items', [
            'user_id' => $customer->id,
            'product_variant_id' => $variant->id,
        ]);
    }

    public function test_inactive_variant_cannot_be_added()
    {
        $customer = $this->customer();
        $variant = $this->makeVariant(['stock' => 5, 'is_active' => false]);

        $this->actingAs($customer)
            ->post(route('cart.store'), [
                'product_variant_id' => $variant->id,
                'quantity' => 1,
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('cart_items', [
            'user_id' => $customer->id,
            'product_variant_id' => $variant->id,
        ]);
    }

    public function test_variant_of_inactive_product_cannot_be_added()
    {
        $customer = $this->customer();
        $variant = $this->makeVariant(['stock' => 5], ['is_active' => false]);

        $this->actingAs($customer)
            ->post(route('cart.store'), [
                'product_variant_id' => $variant->id,
                'quantity' => 1,
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('cart_items', [
            'user_id' => $customer->id,
            'product_variant_id' => $variant->id,
        ]);
    }

    public function test_add_to_cart_validates_input()
    {
        $customer = $this->customer();
        $variant = $this->makeVariant(['stock' => 5]);

        $this->actingAs($customer)
            ->post(route('cart.store'), [
                'product_variant_id' => 999999,
                'quantity' => 1,
            ])
            ->assertSessionHasErrors('product_variant_id');

        $this->actingAs($customer)
            ->post(route('cart.store'), [
                'product_variant_id' => $variant->id,
                'quantity' => 0,
            ])
            ->assertSessionHasErrors('quantity');
    }

    public function test_customer_can_update_cart_item_quantity()
    {
        $customer = $this->customer();
        $variant = $this->makeVariant(['stock' => 5]);
        $item = $this->addCartItem($customer, $variant, 1);

        $this->actingAs($customer)
            ->patch(route('cart.update', $item), ['quantity' => 4])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('cart_items', [
            'id' => $item->id,
            'quantity' => 4,
        ]);
    }

    public function test_update_quantity_cannot_exceed_stock()
    {
        $customer = $this->customer();
        $variant = $this->makeVariant(['stock' => 5]);
        $item = $this->addCartItem($customer, $variant, 2);

        $this->actingAs($customer)
            ->patch(route('cart.update', $item), ['quantity' => 6])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('cart_items', [
            'id' => $item->id,
            'quantity' => 2,
        ]);
    }

    public function test_update_quantity_must_be_at_least_one()
    {
        $customer = $this->customer();
        $variant = $this->makeVariant(['stock' => 5]);
        $item = $this->addCartItem($customer, $variant, 1);

        $this->actingAs($customer)
            ->patch(route('cart.update', $item), ['quantity' => 0])
            ->assertSessionHasErrors('quantity');

        $this->assertDatabaseHas('cart_items', [
            'id' => $item->id,
            'quantity' => 1,
        ]);
    }

    public function test_customer_can_remove_cart_item()
    {
        $customer = $this->customer();
        $variant = $this->makeVariant(['stock' => 5]);
        $item = $this->addCartItem($customer, $variant, 2);

        $this->actingAs($customer)
            ->delete(route('cart.destroy', $item))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('cart_items', ['id' => $item->id]);
    }

    public function test_customer_cannot_modify_another_users_cart_item()
    {
        $owner = $this->customer();
        $other = $this->customer();
        $variant = $this->makeVariant(['stock' => 5]);
        $item = $this->addCartItem($owner, $variant, 1);

        $this->actingAs($other)
            ->patch(route('cart.update', $item), ['quantity' => 5])
            ->assertNotFound();

        $this->actingAs($other)
            ->delete(route('cart.destroy', $item))
            ->assertNotFound();

        $this->assertDatabaseHas('cart_items', [
            'id' => $item->id,
            'quantity' => 1,
        ]);
    }

    public function test_cart_shows_subtotal_and_total_from_database_prices()
    {
        $customer = $this->customer();
        $variant = $this->makeVariant(
            ['stock' => 10],
            ['name' => 'Kemeja Uji', 'slug' => 'kemeja-uji', 'price' => 100000]
        );
        $this->addCartItem($customer, $variant, 2);

        $this->actingAs($customer)
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Kemeja Uji')
            ->assertSee('M / Hitam')
            ->assertSee('Rp 200.000');

        // Harga di database berubah => total halaman ikut berubah (sumbernya DB, bukan input).
        $product = Product::query()->findOrFail($variant->product_id);
        $product->update(['price' => 125000]);

        $this->actingAs($customer)
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Rp 125.000')
            ->assertSee('Rp 250.000')
            ->assertDontSee('Rp 200.000');
    }

    public function test_cart_page_eager_loads_variants_and_products()
    {
        $customer = $this->customer();
        $variantA = $this->makeVariant(['stock' => 5]);
        $variantB = $this->makeVariant(['stock' => 5]);
        $this->addCartItem($customer, $variantA, 1);
        $this->addCartItem($customer, $variantB, 1);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($customer)->get(route('cart.index'))->assertOk();

        $queries = DB::getQueryLog();
        $variantQueries = array_filter($queries, function ($query) {
            return Str::contains($query['query'], 'from "product_variants"');
        });
        $productQueries = array_filter($queries, function ($query) {
            return Str::contains($query['query'], 'from "products"');
        });

        $this->assertCount(1, $variantQueries);
        $this->assertCount(1, $productQueries);
    }

    public function test_navbar_badge_shows_total_quantity_with_single_query()
    {
        $customer = $this->customer();
        $variantA = $this->makeVariant(['stock' => 10]);
        $variantB = $this->makeVariant(['stock' => 10]);
        $this->addCartItem($customer, $variantA, 2);
        $this->addCartItem($customer, $variantB, 1);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($customer)
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('Keranjang (3)');

        $queries = DB::getQueryLog();
        $cartQueries = array_filter($queries, function ($query) {
            return Str::contains($query['query'], 'from "cart_items"');
        });

        $this->assertCount(1, $cartQueries);
    }

    public function test_empty_cart_shows_empty_state()
    {
        $this->actingAs($this->customer())
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Keranjang masih kosong.');
    }

    public function test_product_detail_page_shows_add_to_cart_form()
    {
        $variant = $this->makeVariant(
            ['stock' => 5],
            ['name' => 'Kemeja Form', 'slug' => 'kemeja-form']
        );

        $this->get(route('products.show', 'kemeja-form'))
            ->assertOk()
            ->assertSee('Tambah ke Keranjang')
            ->assertSee('name="product_variant_id"', false)
            ->assertSee('value="'.$variant->id.'"', false);
    }
}
