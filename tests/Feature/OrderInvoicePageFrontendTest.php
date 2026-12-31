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
use Symfony\Component\Process\Process;
use Tests\TestCase;

class OrderInvoicePageFrontendTest extends TestCase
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
            'sku' => 'INV-'.Str::upper(Str::random(8)),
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

    public function test_order_invoice_renders_retro_layout_and_contract()
    {
        $customer = $this->customer();
        $address = $this->addressFor($customer, [
            'recipient_name' => 'Budi Santoso',
        ]);
        $variant = $this->makeVariant();
        $order = $this->placeOrder($customer, [[$variant, 1]], $address);

        $this->actingAs($customer)
            ->get(route('orders.show', $order->order_number))
            ->assertOk()
            ->assertSee('invoice-page', false)
            ->assertSee('data-invoice-page', false)
            ->assertSee('invoice-sheet', false)
            ->assertSee('invoice-stamp', false)
            ->assertSee('invoice-summary', false)
            ->assertSee('invoice-layout', false)
            ->assertSee('invoice-lines', false)
            ->assertSee('Lembar tagihan')
            ->assertSee('Invoice')
            ->assertSee('Item pesanan')
            ->assertSee('Alamat pengiriman')
            ->assertSee('Ringkasan tagihan')
            ->assertSee('Cetak Invoice')
            ->assertSee('Kembali ke Pesanan')
            ->assertSee('Batalkan Pesanan')
            ->assertSee('data-invoice-print hidden', false)
            ->assertSee('css/order-invoice.css')
            ->assertSee('js/order-invoice.js')
            ->assertSee('href="'.e(route('orders.index')).'"', false)
            ->assertSee('action="'.e(route('orders.cancel', $order->order_number)).'"', false)
            ->assertDontSee('rounded-lg bg-white')
            ->assertDontSee('text-gray-')
            ->assertDontSee('min-w-full')
            ->assertDontSee('shadow-sm')
            ->assertDontSee('@vite', false);

        $this->actingAs($customer)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertDontSee('order-invoice.css')
            ->assertDontSee('js/order-invoice.js');
    }

    public function test_order_invoice_shows_items_address_and_totals()
    {
        config(['shop.flat_shipping_cost' => 20000]);

        $customer = $this->customer();
        $address = $this->addressFor($customer, [
            'recipient_name' => 'Siti Penerima',
            'phone' => '081234567890',
            'province' => 'Jawa Tengah',
            'city' => 'Semarang',
            'district' => null,
            'postal_code' => '50263',
            'address_line' => 'Jl. Setiabudi No. 10',
        ]);
        $variant = $this->makeVariant(
            ['stock' => 10, 'sku' => 'INV-TEST-1', 'size' => 'M', 'color' => 'Hitam'],
            ['name' => 'Hoodie Snapshot', 'price' => 200000]
        );
        $order = $this->placeOrder($customer, [[$variant, 2]], $address);

        $this->actingAs($customer)
            ->get(route('orders.show', $order->order_number))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Dibuat')
            ->assertSee('Menunggu Pembayaran')
            ->assertSee('Hoodie Snapshot')
            ->assertSee('M / Hitam')
            ->assertSee('SKU: INV-TEST-1')
            ->assertSee('Harga satuan')
            ->assertSee('Jumlah')
            ->assertSee('Subtotal')
            ->assertSee('2 item')
            ->assertSee('Rp 200.000')
            ->assertSee('Rp 400.000')
            ->assertSee('Rp 420.000')
            ->assertSee('Rp 420.000')
            ->assertSee('Siti Penerima')
            ->assertSee('Jl. Setiabudi No. 10')
            ->assertSee('Semarang, Jawa Tengah 50263')
            ->assertDontSee(', Semarang, Jawa Tengah 50263');
    }

    public function test_order_invoice_renders_thumbnail_image_and_fallback()
    {
        $customer = $this->customer();
        $address = $this->addressFor($customer, ['is_default' => true]);

        $variantA = $this->makeVariant(['stock' => 10], ['name' => 'Kaos Bergambar', 'slug' => 'kaos-bergambar']);
        ProductImage::factory()->create([
            'product_id' => $variantA->product_id,
            'image_path' => 'products/invoice-a.jpg',
            'is_primary' => true,
            'sort_order' => 0,
        ]);

        $variantB = $this->makeVariant(['stock' => 10], ['name' => 'Kaos Polos', 'slug' => 'kaos-polos']);
        $variantC = $this->makeVariant(['stock' => 10], ['name' => 'Kaos Lama', 'slug' => 'kaos-lama']);
        $productC = Product::query()->findOrFail($variantC->product_id);

        $order = $this->placeOrder($customer, [
            [$variantA, 1],
            [$variantB, 1],
            [$variantC, 1],
        ], $address);

        $productC->delete();

        $response = $this->actingAs($customer)->get(route('orders.show', $order->order_number));

        $response->assertOk()
            ->assertSee('invoice-thumb__img', false)
            ->assertSee('products/invoice-a.jpg')
            ->assertSee('onerror="this.hidden = true"', false)
            ->assertSee('invoice-thumb__tee', false)
            ->assertSee('Kaos Lama');

        $this->assertSame(1, substr_count($response->getContent(), 'class="invoice-thumb__img"'));
    }

    public function test_order_invoice_eager_loads_images_and_skips_payments_query()
    {
        $customer = $this->customer();
        $address = $this->addressFor($customer, ['is_default' => true]);

        $variantA = $this->makeVariant(['stock' => 10]);
        $variantB = $this->makeVariant(['stock' => 10]);

        ProductImage::factory()->create([
            'product_id' => $variantA->product_id,
            'image_path' => 'products/invoice-a.jpg',
            'is_primary' => true,
            'sort_order' => 0,
        ]);
        ProductImage::factory()->create([
            'product_id' => $variantB->product_id,
            'image_path' => 'products/invoice-b.jpg',
            'is_primary' => true,
            'sort_order' => 0,
        ]);

        $order = $this->placeOrder($customer, [
            [$variantA, 1],
            [$variantB, 1],
        ], $address);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($customer)
            ->get(route('orders.show', $order->order_number))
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

    public function test_order_invoice_status_stamp_deadline_and_cancel_visibility()
    {
        $customer = $this->customer();
        $variant = $this->makeVariant(['stock' => 5]);
        $order = $this->placeOrder($customer, [[$variant, 1]]);

        $this->actingAs($customer)
            ->get(route('orders.show', $order->order_number))
            ->assertOk()
            ->assertSee('Bayar sebelum')
            ->assertSee('Batalkan Pesanan')
            ->assertSee('invoice-stamp--pending_payment', false);

        $order->update([
            'status' => OrderStatus::PAID,
            'expires_at' => null,
        ]);

        $this->actingAs($customer)
            ->get(route('orders.show', $order->order_number))
            ->assertOk()
            ->assertSee('Dibayar')
            ->assertSee('invoice-stamp--paid', false)
            ->assertDontSee('Bayar sebelum')
            ->assertDontSee('Batalkan Pesanan');

        $otherStatuses = [
            OrderStatus::PROCESSING,
            OrderStatus::SHIPPED,
            OrderStatus::COMPLETED,
            OrderStatus::CANCELLED,
            OrderStatus::EXPIRED,
        ];

        foreach ($otherStatuses as $status) {
            $order->update(['status' => $status]);

            $this->actingAs($customer)
                ->get(route('orders.show', $order->order_number))
                ->assertOk()
                ->assertSee('invoice-stamp--'.$status, false)
                ->assertSee(OrderStatus::label($status))
                ->assertDontSee('Batalkan Pesanan');
        }
    }

    public function test_order_invoice_assets_follow_static_retro_rules()
    {
        $css = file_get_contents(public_path('css/order-invoice.css'));
        $js = file_get_contents(public_path('js/order-invoice.js'));

        $this->assertIsString($css);
        $this->assertIsString($js);

        $css = preg_replace('/\/\*.*?\*\//s', '', $css);
        $this->assertIsString($css);

        $this->assertDoesNotMatchRegularExpression('/#[0-9A-Fa-f]{3,8}\b/', $css);
        $this->assertStringNotContainsString('@import', $css);
        $this->assertStringNotContainsString('overflow-x', $css);
        $this->assertStringNotContainsString('!important', $css);
        $this->assertSame(substr_count($css, '{'), substr_count($css, '}'));
        $this->assertSame(4, preg_match_all('/@keyframes\s+invoice-/', $css));

        foreach (['invoice-sheet-in', 'invoice-strip-in', 'invoice-stamp-in', 'invoice-total-in'] as $name) {
            $this->assertStringContainsString('@keyframes '.$name.' {', $css);
        }

        $this->assertSame(1, preg_match_all('/@page\b/', $css));
        $this->assertMatchesRegularExpression('/@page\s*\{\s*size:\s*A4;\s*margin:\s*14mm;\s*\}/', $css);
        $this->assertSame(1, substr_count($css, '@media print'));

        $printStart = strpos($css, '@media print');
        $motionStart = strpos($css, '@media (prefers-reduced-motion: reduce)');

        $this->assertIsInt($printStart);
        $this->assertIsInt($motionStart);
        $this->assertGreaterThan($printStart, $motionStart);

        $printCss = substr($css, $printStart, $motionStart - $printStart);
        $this->assertMatchesRegularExpression(
            '/\.shop-head,\s*\.shop-foot,\s*\.skip-link,\s*\.notice,\s*\.invoice-crumbs,\s*\.invoice-actions\s*\{\s*display:\s*none;\s*\}/',
            $printCss
        );
        $this->assertMatchesRegularExpression('/\.shop-main\s*\{\s*padding:\s*0;\s*\}/', $printCss);
        $this->assertStringContainsString('background: white;', $printCss);
        $this->assertDoesNotMatchRegularExpression('/(?<![\w-])white(?![\w-])/', substr($css, 0, $printStart));

        $this->assertSame(1, substr_count($css, 'prefers-reduced-motion'));
        $this->assertMatchesRegularExpression('/@media \(prefers-reduced-motion: reduce\)\s*\{.*\}\s*$/s', $css);

        $reduced = substr($css, $motionStart);
        $this->assertStringContainsString('animation: none;', $reduced);
        $this->assertStringContainsString('transition:', $reduced);
        $this->assertStringContainsString('transform: none;', $reduced);

        $allowedNonInvoiceSelectors = ['body', '.shop-head', '.shop-foot', '.skip-link', '.notice', '.shop-main'];

        preg_match_all('/([^{}]+)\{/', $css, $selectorMatches, PREG_OFFSET_CAPTURE);
        $checkedSelectors = 0;

        foreach ($selectorMatches[1] as $match) {
            $selectorList = trim($match[0]);
            $offset = $match[1];

            if ($selectorList === '' || $selectorList[0] === '@' || preg_match('/^(from|to|[\d.]+%)$/', $selectorList)) {
                continue;
            }

            foreach (explode(',', $selectorList) as $selector) {
                $selector = trim($selector);

                if (strpos($selector, '.invoice-') === 0) {
                    $checkedSelectors++;
                    continue;
                }

                $this->assertContains($selector, $allowedNonInvoiceSelectors, 'Selector non-invoice tidak diizinkan: '.$selector);
                $this->assertGreaterThan($printStart, $offset, 'Selector non-invoice di luar @media print: '.$selector);
                $checkedSelectors++;
            }
        }

        $this->assertGreaterThan(60, $checkedSelectors);

        $this->assertStringContainsString('(function () {', $js);
        $this->assertStringContainsString('"use strict";', $js);
        $this->assertStringNotContainsString('=>', $js);
        $this->assertStringNotContainsString('const ', $js);
        $this->assertStringNotContainsString('let ', $js);
        $this->assertStringNotContainsString('fetch(', $js);
        $this->assertStringNotContainsString('XMLHttpRequest', $js);
        $this->assertStringNotContainsString('console.', $js);
        $this->assertStringContainsString('data-invoice-page', $js);
        $this->assertStringContainsString('data-invoice-print', $js);
        $this->assertStringContainsString('hidden = false', $js);
        $this->assertStringContainsString('addEventListener("click"', $js);
        $this->assertStringContainsString('window.print()', $js);
    }

    public function test_order_invoice_script_reveals_print_button_and_calls_window_print()
    {
        $harness = <<<'JS'
"use strict";

var assert = require("assert");
var fs = require("fs");
var vm = require("vm");
var jsPath = __INVOICE_JS_PATH__;
var code = fs.readFileSync(jsPath, "utf8");

function makeButton() {
  var listeners = {};
  var button = {
    hidden: true,
    addEventListener: function (type, handler) {
      (listeners[type] = listeners[type] || []).push(handler);
    },
    dispatch: function (type) {
      var list = listeners[type] || [];
      var i;

      for (i = 0; i < list.length; i++) {
        list[i]();
      }
    }
  };

  return button;
}

function buildContext(options) {
  options = options || {};

  var printCalls = 0;
  var pageQueryCount = 0;
  var button = options.withButton === false ? null : makeButton();
  var page = options.withPage === false ? null : {
    querySelector: function (selector) {
      pageQueryCount++;
      return selector === "[data-invoice-print]" ? button : null;
    }
  };
  var windowObj = {
    print: function () {
      printCalls++;
    }
  };
  var documentObj = {
    querySelector: function (selector) {
      return selector === "[data-invoice-page]" ? page : null;
    }
  };

  vm.runInNewContext(code, { window: windowObj, document: documentObj }, { filename: jsPath });

  return {
    button: button,
    pageQueryCount: pageQueryCount,
    printCalls: function () {
      return printCalls;
    }
  };
}

var ctx = buildContext();
assert.strictEqual(ctx.button.hidden, false);
assert.strictEqual(ctx.pageQueryCount, 1);
ctx.button.dispatch("click");
assert.strictEqual(ctx.printCalls(), 1);
ctx.button.dispatch("click");
assert.strictEqual(ctx.printCalls(), 2);

var noPage = buildContext({ withPage: false });
assert.strictEqual(noPage.printCalls(), 0);
assert.strictEqual(noPage.button.hidden, true);

var noButton = buildContext({ withButton: false });
assert.strictEqual(noButton.printCalls(), 0);
assert.strictEqual(noButton.pageQueryCount, 1);

console.log("invoice-js-ok");
JS;

        $script = str_replace('__INVOICE_JS_PATH__', json_encode(public_path('js/order-invoice.js')), $harness);

        $process = new Process(['node', '-'], base_path(), null, $script, 30);
        $process->run();

        $this->assertSame(0, $process->getExitCode(), $process->getErrorOutput().$process->getOutput());
        $this->assertSame('invoice-js-ok', trim($process->getOutput()));
    }
}
