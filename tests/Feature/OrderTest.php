<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Address;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrderTest extends TestCase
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
            'sku' => 'ORD-'.Str::upper(Str::random(8)),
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

    private function placeOrder(User $user, array $lines = [], ?Address $address = null): Order
    {
        if ($address === null) {
            $address = Address::factory()->create([
                'user_id' => $user->id,
                'is_default' => true,
            ]);
        }

        if ($lines === []) {
            $lines = [[$this->makeVariant(['stock' => 5]), 1]];
        }

        foreach ($lines as $line) {
            $this->addCartItem($user, $line[0], $line[1]);
        }

        $this->actingAs($user)->post(route('checkout.store'), ['address_id' => $address->id]);

        return $user->orders()->latest('id')->firstOrFail();
    }

    public function test_guest_is_redirected_from_orders()
    {
        $this->get(route('orders.index'))->assertRedirect(route('login'));
        $this->get(route('orders.show', 'INV-20261213-ABC123'))->assertRedirect(route('login'));
        $this->post(route('orders.cancel', 'INV-20261213-ABC123'))->assertRedirect(route('login'));
    }

    public function test_customer_sees_only_own_orders()
    {
        $customer = $this->customer();
        $other = $this->customer();

        $first = $this->placeOrder($customer);
        $second = $this->placeOrder($customer);
        $otherOrder = $this->placeOrder($other);

        $this->actingAs($customer)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee($first->order_number)
            ->assertSee($second->order_number)
            ->assertDontSee($otherOrder->order_number)
            ->assertSee('Menunggu Pembayaran');
    }

    public function test_orders_index_eager_loads_items()
    {
        $customer = $this->customer();
        $this->placeOrder($customer);
        $this->placeOrder($customer);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($customer)->get(route('orders.index'))->assertOk();

        $queries = DB::getQueryLog();
        $itemQueries = array_filter($queries, function ($query) {
            return Str::contains($query['query'], 'from "order_items"');
        });

        $this->assertCount(1, $itemQueries);
    }

    public function test_customer_can_view_own_order_detail()
    {
        $customer = $this->customer();
        $variant = $this->makeVariant(
            ['stock' => 5],
            ['name' => 'Hoodie Snapshot', 'price' => 200000]
        );
        $address = Address::factory()->create([
            'user_id' => $customer->id,
            'recipient_name' => 'Siti Penerima',
        ]);
        $order = $this->placeOrder($customer, [[$variant, 2]], $address);

        $this->actingAs($customer)
            ->get(route('orders.show', $order->order_number))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Hoodie Snapshot')
            ->assertSee('Siti Penerima')
            ->assertSee('Rp 400.000')
            ->assertSee('Rp 420.000')
            ->assertSee('Batalkan Pesanan');
    }

    public function test_customer_cannot_view_another_users_order()
    {
        $customer = $this->customer();
        $other = $this->customer();
        $order = $this->placeOrder($other);

        $this->actingAs($customer)
            ->get(route('orders.show', $order->order_number))
            ->assertNotFound();
    }

    public function test_customer_can_cancel_pending_order_and_stock_is_restored()
    {
        $customer = $this->customer();
        $variant = $this->makeVariant(['stock' => 5]);
        $order = $this->placeOrder($customer, [[$variant, 2]]);

        $this->assertSame(3, $variant->fresh()->stock);

        $this->actingAs($customer)
            ->post(route('orders.cancel', $order->order_number))
            ->assertRedirect(route('orders.show', $order->order_number))
            ->assertSessionHas('success');

        $this->assertSame(OrderStatus::CANCELLED, $order->fresh()->status);
        $this->assertSame(5, $variant->fresh()->stock);
    }

    public function test_cancelling_twice_only_restores_stock_once()
    {
        $customer = $this->customer();
        $variant = $this->makeVariant(['stock' => 5]);
        $order = $this->placeOrder($customer, [[$variant, 2]]);

        $this->actingAs($customer)->post(route('orders.cancel', $order->order_number));

        $this->actingAs($customer)
            ->post(route('orders.cancel', $order->order_number))
            ->assertSessionHas('error');

        $this->assertSame(OrderStatus::CANCELLED, $order->fresh()->status);
        $this->assertSame(5, $variant->fresh()->stock);
    }

    public function test_paid_order_cannot_be_cancelled()
    {
        $customer = $this->customer();
        $variant = $this->makeVariant(['stock' => 5]);
        $order = $this->placeOrder($customer, [[$variant, 2]]);
        $order->update(['status' => OrderStatus::PAID]);

        $this->actingAs($customer)
            ->post(route('orders.cancel', $order->order_number))
            ->assertSessionHas('error');

        $this->assertSame(OrderStatus::PAID, $order->fresh()->status);
        $this->assertSame(3, $variant->fresh()->stock);
    }

    public function test_customer_cannot_cancel_another_users_order()
    {
        $customer = $this->customer();
        $other = $this->customer();
        $variant = $this->makeVariant(['stock' => 5]);
        $order = $this->placeOrder($other, [[$variant, 2]]);

        $this->actingAs($customer)
            ->post(route('orders.cancel', $order->order_number))
            ->assertNotFound();

        $this->assertSame(OrderStatus::PENDING_PAYMENT, $order->fresh()->status);
        $this->assertSame(3, $variant->fresh()->stock);
    }

    public function test_cancelled_order_detail_hides_cancel_button()
    {
        $customer = $this->customer();
        $order = $this->placeOrder($customer);

        $this->actingAs($customer)->post(route('orders.cancel', $order->order_number));

        $this->actingAs($customer)
            ->get(route('orders.show', $order->order_number))
            ->assertOk()
            ->assertSee('Dibatalkan')
            ->assertDontSee('Batalkan Pesanan');
    }
}
