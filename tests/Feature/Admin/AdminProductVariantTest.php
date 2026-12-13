<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminProductVariantTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => UserRole::ADMIN]);
    }

    private function variantPayload(array $overrides = []): array
    {
        return array_merge([
            'size' => 'M',
            'color' => 'Hitam',
            'sku' => 'KAOS-HTM-M',
            'stock' => 10,
            'is_active' => '1',
        ], $overrides);
    }

    private function createOrderItemFor(Product $product, ProductVariant $variant): void
    {
        $order = Order::create([
            'order_number' => 'INV-TEST-0001',
            'user_id' => User::factory()->create()->id,
            'status' => 'pending_payment',
            'subtotal' => 100000,
            'shipping_cost' => 0,
            'total_amount' => 100000,
            'recipient_name' => 'Test Penerima',
            'phone' => '08123456789',
            'province' => 'DKI Jakarta',
            'city' => 'Jakarta',
            'postal_code' => '12345',
            'address_line' => 'Jl. Testing No. 1',
        ]);

        $order->items()->create([
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'product_name' => $product->name,
            'sku' => $variant->sku,
            'size' => $variant->size,
            'color' => $variant->color,
            'price' => 100000,
            'quantity' => 1,
            'subtotal' => 100000,
        ]);
    }

    public function test_admin_can_add_variant_to_product()
    {
        $product = Product::factory()->create();

        $response = $this->actingAs($this->admin())
            ->post(route('admin.products.variants.store', $product), $this->variantPayload());

        $response->assertRedirect(route('admin.products.edit', $product));

        $this->assertDatabaseHas('product_variants', [
            'product_id' => $product->id,
            'size' => 'M',
            'color' => 'Hitam',
            'sku' => 'KAOS-HTM-M',
            'stock' => 10,
            'is_active' => true,
        ]);
    }

    public function test_variant_sku_must_be_unique()
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->create(['product_id' => $product->id, 'sku' => 'SKU-DIPAKAI']);

        $this->actingAs($this->admin())
            ->post(route('admin.products.variants.store', $product), $this->variantPayload([
                'sku' => 'SKU-DIPAKAI',
            ]))
            ->assertSessionHasErrors('sku');
    }

    public function test_size_color_combination_must_be_unique_per_product()
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->create([
            'product_id' => $product->id,
            'size' => 'M',
            'color' => 'Hitam',
            'sku' => 'SKU-LAMA',
        ]);

        $this->actingAs($this->admin())
            ->post(route('admin.products.variants.store', $product), $this->variantPayload([
                'sku' => 'SKU-BARU',
            ]))
            ->assertSessionHasErrors('size');
    }

    public function test_same_size_color_combination_is_allowed_on_different_products()
    {
        $other = Product::factory()->create();
        ProductVariant::factory()->create([
            'product_id' => $other->id,
            'size' => 'M',
            'color' => 'Hitam',
            'sku' => 'SKU-LAIN',
        ]);

        $product = Product::factory()->create();

        $this->actingAs($this->admin())
            ->post(route('admin.products.variants.store', $product), $this->variantPayload([
                'sku' => 'SKU-BARU',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('product_variants', [
            'product_id' => $product->id,
            'size' => 'M',
            'color' => 'Hitam',
            'sku' => 'SKU-BARU',
        ]);
    }

    public function test_stock_cannot_be_negative()
    {
        $product = Product::factory()->create();

        $this->actingAs($this->admin())
            ->post(route('admin.products.variants.store', $product), $this->variantPayload([
                'stock' => -1,
            ]))
            ->assertSessionHasErrors('stock');
    }

    public function test_admin_can_view_variant_edit_form()
    {
        $product = Product::factory()->create();
        $variant = ProductVariant::factory()->create(['product_id' => $product->id]);

        $this->actingAs($this->admin())
            ->get(route('admin.products.variants.edit', [$product, $variant]))
            ->assertOk()
            ->assertSee($variant->sku);
    }

    public function test_admin_can_update_variant()
    {
        $product = Product::factory()->create();
        $variant = ProductVariant::factory()->create(['product_id' => $product->id]);

        $response = $this->actingAs($this->admin())->patch(
            route('admin.products.variants.update', [$product, $variant]),
            $this->variantPayload([
                'size' => 'L',
                'color' => 'Putih',
                'sku' => 'SKU-UPDATED',
                'stock' => 7,
            ])
        );

        $response->assertRedirect(route('admin.products.edit', $product));

        $this->assertDatabaseHas('product_variants', [
            'id' => $variant->id,
            'size' => 'L',
            'color' => 'Putih',
            'sku' => 'SKU-UPDATED',
            'stock' => 7,
        ]);
    }

    public function test_variant_of_another_product_returns_404()
    {
        $productA = Product::factory()->create();
        $productB = Product::factory()->create();
        $variantB = ProductVariant::factory()->create(['product_id' => $productB->id]);

        $this->actingAs($this->admin())
            ->get(route('admin.products.variants.edit', [$productA, $variantB]))
            ->assertNotFound();
    }

    public function test_variant_without_order_items_can_be_deleted()
    {
        $product = Product::factory()->create();
        $variant = ProductVariant::factory()->create(['product_id' => $product->id]);

        $response = $this->actingAs($this->admin())
            ->delete(route('admin.products.variants.destroy', [$product, $variant]));

        $response->assertRedirect(route('admin.products.edit', $product));
        $this->assertDatabaseMissing('product_variants', ['id' => $variant->id]);
    }

    public function test_variant_with_order_items_cannot_be_deleted()
    {
        $product = Product::factory()->create();
        $variant = ProductVariant::factory()->create(['product_id' => $product->id]);
        $this->createOrderItemFor($product, $variant);

        $response = $this->actingAs($this->admin())
            ->delete(route('admin.products.variants.destroy', [$product, $variant]));

        $response->assertRedirect(route('admin.products.edit', $product));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('product_variants', ['id' => $variant->id]);
    }
}
