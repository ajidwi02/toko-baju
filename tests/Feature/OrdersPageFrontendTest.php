<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Address;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrdersPageFrontendTest extends TestCase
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

    private function addressFor(User $user, array $overrides = []): Address
    {
        return Address::factory()->create(array_merge([
            'user_id' => $user->id,
        ], $overrides));
    }

    private function placeOrder(User $user, array $lines = [], ?Address $address = null): Order
    {
        if ($address === null) {
            $address = $this->addressFor($user, ['is_default' => true]);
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

    public function test_orders_index_renders_retro_archive_layout_and_contract()
    {
        $customer = $this->customer();
        $order = $this->placeOrder($customer);

        $response = $this->actingAs($customer)->get(route('orders.index'));

        $response->assertOk()
            ->assertSee('data-orders-page', false)
            ->assertSee('orders-page', false)
            ->assertSee('orders-masthead', false)
            ->assertSee('Buku pesanan')
            ->assertSee('Arsip pembelian')
            ->assertSee('Pesanan Saya')
            ->assertSee('Pesanan tercatat')
            ->assertSee('orders-list', false)
            ->assertSee('orders-struk', false)
            ->assertSee('Struk pesanan')
            ->assertSee('Dibuat')
            ->assertSee('Status pesanan')
            ->assertSee('Menunggu Pembayaran')
            ->assertSee('Harga satuan')
            ->assertSee('Jumlah')
            ->assertSee('Subtotal')
            ->assertSee('Jumlah item')
            ->assertSee('Ongkir')
            ->assertSee('Total')
            ->assertSee('Lihat invoice')
            ->assertSee('css/orders.css')
            ->assertSee('href="'.e(route('orders.show', $order->order_number)).'"', false)
            ->assertSee('aria-label="Lihat invoice pesanan '.e($order->order_number).'"', false)
            ->assertDontSee('rounded-lg')
            ->assertDontSee('bg-white')
            ->assertDontSee('text-gray-')
            ->assertDontSee('shadow-sm')
            ->assertDontSee('space-y-3')
            ->assertDontSee('min-w-full')
            ->assertDontSee('@vite', false)
            ->assertDontSee('order-invoice.css')
            ->assertDontSee('js/order-invoice.js')
            ->assertDontSee('js/orders.js')
            ->assertDontSee('Batalkan Pesanan');

        $this->actingAs($customer)
            ->get(route('orders.show', $order->order_number))
            ->assertOk()
            ->assertDontSee('css/orders.css');

        $this->actingAs($customer)
            ->get(route('home'))
            ->assertOk()
            ->assertDontSee('css/orders.css');
    }

    public function test_orders_index_shows_full_item_details_status_and_thumbnail_fallbacks()
    {
        config(['shop.flat_shipping_cost' => 20000]);

        $customer = $this->customer();
        $address = $this->addressFor($customer, ['is_default' => true]);

        $variantA = $this->makeVariant(
            ['stock' => 10, 'sku' => 'ORD-A-1', 'size' => 'M', 'color' => 'Hitam'],
            ['name' => 'Hoodie Snapshot', 'slug' => 'hoodie-snapshot', 'price' => 200000]
        );
        ProductImage::factory()->create([
            'product_id' => $variantA->product_id,
            'image_path' => 'products/orders-a.jpg',
            'is_primary' => true,
            'sort_order' => 0,
        ]);

        $variantB = $this->makeVariant(
            ['stock' => 10, 'sku' => 'ORD-B-1', 'size' => 'M', 'color' => 'Hitam'],
            ['name' => 'Kaos Polos', 'slug' => 'kaos-polos', 'price' => 0]
        );

        $variantC = $this->makeVariant(
            ['stock' => 10, 'sku' => 'ORD-C-1', 'size' => 'M', 'color' => 'Hitam'],
            ['name' => 'Kaos Lama', 'slug' => 'kaos-lama', 'price' => 0]
        );
        $productC = Product::query()->findOrFail($variantC->product_id);

        $order = $this->placeOrder($customer, [
            [$variantA, 2],
            [$variantB, 1],
            [$variantC, 1],
        ], $address);

        $productC->delete();

        $response = $this->actingAs($customer)->get(route('orders.index'));

        $response->assertOk()
            ->assertSee('Hoodie Snapshot')
            ->assertSee('Kaos Polos')
            ->assertSee('Kaos Lama')
            ->assertSee('M / Hitam')
            ->assertSee('SKU: ORD-A-1')
            ->assertSee('SKU: ORD-B-1')
            ->assertSee('SKU: ORD-C-1')
            ->assertSee('Harga satuan')
            ->assertSee('Jumlah')
            ->assertSee('Subtotal')
            ->assertSee('Rp 200.000')
            ->assertSee('Rp 400.000')
            ->assertSee('Rp 20.000')
            ->assertSee('Rp 420.000')
            ->assertSee('4 item')
            ->assertSee('products/orders-a.jpg')
            ->assertSee('onerror="this.hidden = true"', false)
            ->assertSee('orders-thumb__tee')
            ->assertSee('loading="lazy"', false)
            ->assertSee('width="64"', false);

        $this->assertSame(1, substr_count($response->getContent(), 'class="orders-thumb__img"'));
    }

    public function test_orders_index_eager_loads_items_products_and_images_without_payments()
    {
        $customer = $this->customer();
        $address = $this->addressFor($customer, ['is_default' => true]);

        $variantA = $this->makeVariant(['stock' => 10]);
        $variantB = $this->makeVariant(['stock' => 10]);

        ProductImage::factory()->create([
            'product_id' => $variantA->product_id,
            'image_path' => 'products/orders-a.jpg',
            'is_primary' => true,
            'sort_order' => 0,
        ]);
        ProductImage::factory()->create([
            'product_id' => $variantB->product_id,
            'image_path' => 'products/orders-b.jpg',
            'is_primary' => true,
            'sort_order' => 0,
        ]);

        $this->placeOrder($customer, [[$variantA, 1], [$variantB, 1]], $address);
        $this->placeOrder($customer, [[$variantA, 1], [$variantB, 1]], $address);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($customer)
            ->get(route('orders.index'))
            ->assertOk();

        $queries = DB::getQueryLog();

        $itemQueries = array_filter($queries, function ($query) {
            return Str::contains($query['query'], 'from "order_items"');
        });
        $productQueries = array_filter($queries, function ($query) {
            return Str::contains($query['query'], 'from "products"');
        });
        $imageQueries = array_filter($queries, function ($query) {
            return Str::contains($query['query'], 'from "product_images"');
        });
        $paymentQueries = array_filter($queries, function ($query) {
            return Str::contains($query['query'], 'from "payments"');
        });

        $this->assertCount(1, $itemQueries);
        $this->assertCount(1, $productQueries);
        $this->assertCount(1, $imageQueries);
        $this->assertCount(0, $paymentQueries);
    }

    public function test_orders_index_shows_status_stamp_deadline_and_border_accent_for_every_status()
    {
        $customer = $this->customer();
        $variant = $this->makeVariant(['stock' => 5]);
        $order = $this->placeOrder($customer, [[$variant, 1]]);

        $this->actingAs($customer)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee('orders-stamp--pending_payment', false)
            ->assertSee('orders-struk--pending_payment', false)
            ->assertSee('Bayar sebelum')
            ->assertDontSee('Batalkan Pesanan');

        $order->update(['expires_at' => null]);

        $this->actingAs($customer)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertDontSee('Bayar sebelum');

        $otherStatuses = [
            OrderStatus::PAID,
            OrderStatus::PROCESSING,
            OrderStatus::SHIPPED,
            OrderStatus::COMPLETED,
            OrderStatus::CANCELLED,
            OrderStatus::EXPIRED,
        ];

        foreach ($otherStatuses as $status) {
            $order->update([
                'status' => $status,
                'expires_at' => null,
            ]);

            $this->actingAs($customer)
                ->get(route('orders.index'))
                ->assertOk()
                ->assertSee(OrderStatus::label($status))
                ->assertSee('orders-stamp--'.$status, false)
                ->assertSee('orders-struk--'.$status, false)
                ->assertDontSee('Bayar sebelum')
                ->assertDontSee('Batalkan Pesanan');
        }
    }

    public function test_orders_index_paginates_ten_per_page_with_retro_pager()
    {
        $customer = $this->customer();
        $variant = $this->makeVariant(['stock' => 100]);
        $orders = [];

        for ($i = 0; $i < 11; $i++) {
            $orders[] = $this->placeOrder($customer, [[$variant, 1]]);
        }

        $newest = $orders[10];
        $oldest = $orders[0];

        $firstResponse = $this->actingAs($customer)->get(route('orders.index'));

        $firstResponse->assertOk()
            ->assertSee('class="pager"', false)
            ->assertSee('Halaman pesanan')
            ->assertSee('Menampilkan')
            ->assertSee('sampai')
            ->assertSee('dari')
            ->assertSee('pesanan')
            ->assertSee('rel="next"', false)
            ->assertSee('?page=2')
            ->assertSee('Halaman 1 dari 2')
            ->assertSee($newest->order_number)
            ->assertDontSee($oldest->order_number);

        $this->assertSame(10, substr_count($firstResponse->getContent(), 'class="orders-struk '));

        $this->actingAs($customer)
            ->get(route('orders.index', ['page' => 2]))
            ->assertOk()
            ->assertSee($oldest->order_number)
            ->assertDontSee($newest->order_number)
            ->assertSee('pager__link is-current')
            ->assertSee('aria-current="page"', false)
            ->assertSee('Halaman 2 dari 2')
            ->assertDontSee('rel="next"', false);

        $this->actingAs($customer)
            ->get(route('orders.index', ['page' => 99]))
            ->assertOk()
            ->assertSee('Tidak ada pesanan di halaman ini.')
            ->assertSee('Ke halaman pertama')
            ->assertDontSee('Belum ada pesanan.')
            ->assertDontSee('class="pager"', false)
            ->assertDontSee('Halaman 99');
    }

    public function test_orders_index_empty_state_is_designed_and_links_to_catalog()
    {
        $customer = $this->customer();

        $this->actingAs($customer)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee('orders-empty', false)
            ->assertSee('Arsip kosong')
            ->assertSee('Belum ada pesanan.')
            ->assertSee('Struk belanja yang kamu selesaikan akan tersimpan di buku arsip ini.')
            ->assertSee('Mulai Belanja')
            ->assertSee('href="'.e(route('products.index')).'"', false)
            ->assertSee('Pesanan tercatat')
            ->assertSee('css/orders.css')
            ->assertDontSee('orders-struk')
            ->assertDontSee('class="pager"', false);
    }

    public function test_orders_index_assets_follow_static_retro_rules()
    {
        $css = file_get_contents(public_path('css/orders.css'));

        $this->assertIsString($css);

        $css = preg_replace('/\/\*.*?\*\//s', '', $css);
        $this->assertIsString($css);

        $this->assertDoesNotMatchRegularExpression('/#[0-9A-Fa-f]{3,8}\b/', $css);
        $this->assertStringNotContainsString('@import', $css);
        $this->assertStringNotContainsString('overflow-x', $css);
        $this->assertStringNotContainsString('!important', $css);
        $this->assertDoesNotMatchRegularExpression('/(?<![\w-])white(?![\w-])/', $css);
        $this->assertStringNotContainsString('@media print', $css);
        $this->assertStringNotContainsString('infinite', $css);
        $this->assertStringNotContainsString('backdrop-filter', $css);
        $this->assertSame(substr_count($css, '{'), substr_count($css, '}'));
        $this->assertSame(4, preg_match_all('/@keyframes\s+orders-/', $css));

        foreach (['orders-rise', 'orders-bar-in', 'orders-tag-in', 'orders-slip-in'] as $name) {
            $this->assertStringContainsString('@keyframes '.$name.' {', $css);
        }

        $this->assertSame(1, substr_count($css, 'prefers-reduced-motion'));
        $this->assertMatchesRegularExpression('/@media \(prefers-reduced-motion: reduce\)\s*\{.*\}\s*$/s', $css);

        $motionStart = strpos($css, '@media (prefers-reduced-motion: reduce)');
        $this->assertIsInt($motionStart);

        $reduced = substr($css, $motionStart);
        $this->assertStringContainsString('animation: none;', $reduced);
        $this->assertStringContainsString('transition:', $reduced);
        $this->assertStringContainsString('transform: none;', $reduced);

        preg_match_all('/([^{}]+)\{/', $css, $selectorMatches);
        $checkedSelectors = 0;

        foreach ($selectorMatches[1] as $selectorList) {
            $selectorList = trim($selectorList);

            if ($selectorList === '' || $selectorList[0] === '@' || preg_match('/^(from|to|[\d.]+%)$/', $selectorList)) {
                continue;
            }

            foreach (explode(',', $selectorList) as $selector) {
                $selector = trim($selector);

                $this->assertStringStartsWith('.orders-', $selector, 'Selector non-orders tidak diizinkan: '.$selector);
                $checkedSelectors++;
            }
        }

        $this->assertGreaterThan(50, $checkedSelectors);
        $this->assertStringContainsString('--orders-index', $css);
        $this->assertStringContainsString('@media (hover: hover)', $css);
        $this->assertStringContainsString('orders-stamp--pending_payment', $css);
        $this->assertStringContainsString('grid-template-areas', $css);
        $this->assertFileDoesNotExist(public_path('js/orders.js'));
    }
}
