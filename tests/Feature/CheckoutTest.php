<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Address;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class CheckoutTest extends TestCase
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
            'sku' => 'CHK-'.Str::upper(Str::random(8)),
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

    public function test_guest_is_redirected_from_checkout()
    {
        $this->get(route('checkout.index'))->assertRedirect(route('login'));
        $this->post(route('checkout.store'), [])->assertRedirect(route('login'));
    }

    public function test_checkout_page_redirects_when_cart_is_empty()
    {
        $customer = $this->customer();

        $this->actingAs($customer)
            ->get(route('checkout.index'))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error');
    }

    public function test_checkout_page_redirects_when_customer_has_no_address()
    {
        $customer = $this->customer();
        $variant = $this->makeVariant();
        $this->addCartItem($customer, $variant, 1);

        $this->actingAs($customer)
            ->get(route('checkout.index'))
            ->assertRedirect(route('addresses.create'))
            ->assertSessionHas('error');
    }

    public function test_checkout_page_shows_summary_and_preselects_default_address()
    {
        config(['shop.flat_shipping_cost' => 15000]);

        $customer = $this->customer();
        $variant = $this->makeVariant([], ['name' => 'Kemeja Checkout', 'price' => 100000]);
        Address::factory()->create(['user_id' => $customer->id, 'is_default' => false]);
        $default = Address::factory()->create(['user_id' => $customer->id, 'is_default' => true]);
        $this->addCartItem($customer, $variant, 2);

        $this->actingAs($customer)
            ->get(route('checkout.index'))
            ->assertOk()
            ->assertSee('Kemeja Checkout')
            ->assertSee('Rp 200.000')
            ->assertSee('Rp 15.000')
            ->assertSee('Rp 215.000')
            ->assertViewHas('subtotal', 200000)
            ->assertViewHas('shippingCost', 15000)
            ->assertViewHas('total', 215000)
            ->assertViewHas('selectedAddressId', $default->id);
    }

    public function test_customer_can_checkout_and_order_is_created()
    {
        config([
            'shop.flat_shipping_cost' => 20000,
            'shop.payment_expiry_hours' => 24,
        ]);

        $customer = $this->customer();
        $variant = $this->makeVariant(
            ['stock' => 5, 'sku' => 'CHK-001', 'size' => 'L', 'color' => 'Navy'],
            ['name' => 'Jaket Checkout', 'price' => 150000]
        );
        $address = Address::factory()->create(['user_id' => $customer->id]);
        $this->addCartItem($customer, $variant, 2);

        $response = $this->actingAs($customer)
            ->post(route('checkout.store'), ['address_id' => $address->id]);

        $order = Order::query()->where('user_id', $customer->id)->firstOrFail();

        $response->assertRedirect(route('orders.show', $order->order_number))
            ->assertSessionHas('success');

        $this->assertSame(1, Order::query()->count());
        $this->assertSame(OrderStatus::PENDING_PAYMENT, $order->status);
        $this->assertMatchesRegularExpression('/^INV-\d{8}-[A-Z0-9]{6}$/', $order->order_number);
        $this->assertSame(300000, $order->subtotal);
        $this->assertSame(20000, $order->shipping_cost);
        $this->assertSame(320000, $order->total_amount);
        $this->assertSame($address->recipient_name, $order->recipient_name);
        $this->assertSame($address->phone, $order->phone);
        $this->assertSame($address->address_line, $order->address_line);
        $this->assertNotNull($order->expires_at);
        $this->assertTrue($order->expires_at->between(now()->addHours(23), now()->addHours(25)));

        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $variant->product_id,
            'product_variant_id' => $variant->id,
            'product_name' => 'Jaket Checkout',
            'sku' => 'CHK-001',
            'size' => 'L',
            'color' => 'Navy',
            'price' => 150000,
            'quantity' => 2,
            'subtotal' => 300000,
        ]);

        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'gateway' => 'midtrans',
            'gross_amount' => 320000,
            'status' => PaymentStatus::PENDING,
        ]);

        $payment = $order->payments()->firstOrFail();
        $this->assertStringStartsWith($order->order_number.'-', $payment->gateway_order_id);
        $this->assertNull($payment->snap_token);

        $this->assertSame(3, $variant->fresh()->stock);
        $this->assertSame(0, CartItem::query()->where('user_id', $customer->id)->count());
    }

    public function test_only_one_checkout_succeeds_when_last_stock_is_contested()
    {
        $variant = $this->makeVariant(['stock' => 1]);

        $first = $this->customer();
        $second = $this->customer();
        $firstAddress = Address::factory()->create(['user_id' => $first->id]);
        $secondAddress = Address::factory()->create(['user_id' => $second->id]);
        $this->addCartItem($first, $variant, 1);
        $this->addCartItem($second, $variant, 1);

        $this->actingAs($first)
            ->post(route('checkout.store'), ['address_id' => $firstAddress->id])
            ->assertSessionHas('success');

        $this->actingAs($second)
            ->post(route('checkout.store'), ['address_id' => $secondAddress->id])
            ->assertSessionHas('error');

        $this->assertSame(1, Order::query()->count());
        $this->assertSame(0, $variant->fresh()->stock);
        $this->assertDatabaseHas('cart_items', [
            'user_id' => $second->id,
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);
    }

    public function test_checkout_rolls_back_when_one_item_lacks_stock()
    {
        $customer = $this->customer();
        $address = Address::factory()->create(['user_id' => $customer->id]);

        $available = $this->makeVariant(['stock' => 5, 'sku' => 'OK-1']);
        $scarce = $this->makeVariant(['stock' => 1, 'sku' => 'SCARCE-1']);

        $this->addCartItem($customer, $available, 1);
        $this->addCartItem($customer, $scarce, 2);

        $this->actingAs($customer)
            ->post(route('checkout.store'), ['address_id' => $address->id])
            ->assertSessionHas('error');

        $this->assertSame(5, $available->fresh()->stock);
        $this->assertSame(1, $scarce->fresh()->stock);
        $this->assertSame(0, Order::query()->count());
        $this->assertSame(0, Payment::query()->count());
        $this->assertSame(2, CartItem::query()->where('user_id', $customer->id)->count());
    }

    public function test_checkout_rejects_address_belonging_to_another_user()
    {
        $customer = $this->customer();
        $other = $this->customer();
        $variant = $this->makeVariant();
        $this->addCartItem($customer, $variant, 1);
        $otherAddress = Address::factory()->create(['user_id' => $other->id]);

        $this->actingAs($customer)
            ->post(route('checkout.store'), ['address_id' => $otherAddress->id])
            ->assertSessionHasErrors('address_id');

        $this->assertSame(0, Order::query()->count());
    }

    public function test_checkout_rejects_inactive_product()
    {
        $customer = $this->customer();
        $address = Address::factory()->create(['user_id' => $customer->id]);
        $variant = $this->makeVariant(['stock' => 5]);
        $this->addCartItem($customer, $variant, 1);

        Product::query()->whereKey($variant->product_id)->update(['is_active' => false]);

        $this->actingAs($customer)
            ->post(route('checkout.store'), ['address_id' => $address->id])
            ->assertSessionHas('error');

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(5, $variant->fresh()->stock);
        $this->assertDatabaseHas('cart_items', [
            'user_id' => $customer->id,
            'product_variant_id' => $variant->id,
        ]);
    }

    public function test_checkout_rejects_soft_deleted_product()
    {
        $customer = $this->customer();
        $address = Address::factory()->create(['user_id' => $customer->id]);
        $variant = $this->makeVariant(['stock' => 5]);
        $this->addCartItem($customer, $variant, 1);

        Product::query()->findOrFail($variant->product_id)->delete();

        $this->actingAs($customer)
            ->post(route('checkout.store'), ['address_id' => $address->id])
            ->assertSessionHas('error');

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(5, $variant->fresh()->stock);
        $this->assertDatabaseHas('cart_items', [
            'user_id' => $customer->id,
            'product_variant_id' => $variant->id,
        ]);
    }
}
