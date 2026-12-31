<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Address;
use App\Models\CartItem;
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

class CheckoutPageFrontendTest extends TestCase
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

    private function addressFor(User $user, array $overrides = []): Address
    {
        return Address::factory()->create(array_merge([
            'user_id' => $user->id,
        ], $overrides));
    }

    public function test_checkout_page_renders_retro_cashier_layout_and_assets()
    {
        $customer = $this->customer();
        $this->addressFor($customer, [
            'label' => 'Rumah',
            'recipient_name' => 'Budi Santoso',
            'city' => 'Semarang',
            'is_default' => true,
        ]);
        $variant = $this->makeVariant(
            ['stock' => 10],
            ['name' => 'Kemeja Checkout', 'price' => 100000]
        );
        $this->addCartItem($customer, $variant, 2);

        $this->actingAs($customer)
            ->get(route('checkout.index'))
            ->assertOk()
            ->assertSee('checkout-page', false)
            ->assertSee('data-checkout-page', false)
            ->assertSee('checkout-layout', false)
            ->assertSee('checkout-panel', false)
            ->assertSee('checkout-note', false)
            ->assertSee('checkout-steps', false)
            ->assertSee('Meja kasir')
            ->assertSee('Alamat pengiriman')
            ->assertSee('Ringkasan keranjang')
            ->assertSee('Ringkasan nota')
            ->assertSee('Dikirim ke')
            ->assertSee('Buat Pesanan')
            ->assertSee('Kembali ke Keranjang')
            ->assertSee('Kelola alamat')
            ->assertSee('Default')
            ->assertSee('aria-current="step"', false)
            ->assertSee('data-checkout-form', false)
            ->assertSee('data-checkout-address-input', false)
            ->assertSee('data-checkout-recipient', false)
            ->assertSee('data-checkout-city', false)
            ->assertSee('data-checkout-submit', false)
            ->assertSee('data-checkout-submit-label', false)
            ->assertSee('css/checkout.css')
            ->assertSee('js/checkout.js')
            ->assertSee('action="'.e(route('checkout.store')).'"', false)
            ->assertSee('href="'.e(route('addresses.index')).'"', false)
            ->assertSee('href="'.e(route('cart.index')).'"', false)
            ->assertDontSee('rounded-lg bg-white')
            ->assertDontSee('text-gray-')
            ->assertDontSee('min-w-full');
    }

    public function test_checkout_page_form_contract_and_address_selection()
    {
        $customer = $this->customer();
        $default = $this->addressFor($customer, [
            'label' => 'Rumah',
            'recipient_name' => 'Budi Santoso',
            'city' => 'Semarang',
            'is_default' => true,
        ]);
        $second = $this->addressFor($customer, [
            'label' => 'Kantor',
            'recipient_name' => 'Siti Aminah',
            'city' => 'Yogyakarta',
            'is_default' => false,
        ]);
        $variant = $this->makeVariant();
        $this->addCartItem($customer, $variant, 1);

        $response = $this->actingAs($customer)->get(route('checkout.index'));

        $response->assertOk()
            ->assertSee('name="_token"', false)
            ->assertSee('name="address_id"', false)
            ->assertSee('value="'.$default->id.'"', false);

        $html = $response->getContent();
        $this->assertMatchesRegularExpression('/<input[^>]*value="'.$default->id.'"[^>]*checked[^>]*>/', $html);
        $this->assertMatchesRegularExpression('/data-checkout-recipient[^>]*>\s*Budi Santoso\s*</', $html);

        $secondResponse = $this->actingAs($customer)
            ->get(route('checkout.index', ['address' => $second->id]));

        $secondResponse->assertOk()
            ->assertViewHas('selectedAddressId', $second->id);

        $secondHtml = $secondResponse->getContent();
        $this->assertMatchesRegularExpression('/<input[^>]*value="'.$second->id.'"[^>]*checked[^>]*>/', $secondHtml);
        $this->assertMatchesRegularExpression('/data-checkout-recipient[^>]*>\s*Siti Aminah\s*</', $secondHtml);

        $other = $this->customer();
        $otherAddress = $this->addressFor($other);

        $this->actingAs($customer)
            ->from(route('checkout.index'))
            ->post(route('checkout.store'), ['address_id' => $otherAddress->id])
            ->assertSessionHasErrors('address_id');

        $fallbackResponse = $this->actingAs($customer)->get(route('checkout.index'));
        $fallbackResponse->assertOk();

        $fallbackHtml = $fallbackResponse->getContent();
        $this->assertMatchesRegularExpression('/data-checkout-recipient[^>]*>\s*Budi Santoso\s*</', $fallbackHtml);
        $this->assertMatchesRegularExpression('/<input[^>]*value="'.$default->id.'"[^>]*checked[^>]*>/', $fallbackHtml);
        $this->assertSame(1, preg_match_all('/<input[^>]*name="address_id"[^>]*checked[^>]*>/', $fallbackHtml));
    }

    public function test_checkout_page_shows_item_totals_and_address_formatting()
    {
        config(['shop.flat_shipping_cost' => 15000]);

        $customer = $this->customer();
        $this->addressFor($customer, [
            'label' => 'Rumah',
            'recipient_name' => 'Budi Santoso',
            'phone' => '081234567890',
            'province' => 'Jawa Tengah',
            'city' => 'Semarang',
            'district' => null,
            'postal_code' => '50263',
            'address_line' => 'Jl. Setiabudi No. 10',
            'is_default' => true,
        ]);
        $variant = $this->makeVariant(
            ['stock' => 10, 'sku' => 'CHK-TEST-1', 'size' => 'M', 'color' => 'Hitam'],
            ['name' => 'Kemeja Checkout', 'price' => 100000]
        );
        $this->addCartItem($customer, $variant, 2);

        $this->actingAs($customer)
            ->get(route('checkout.index'))
            ->assertOk()
            ->assertSee('Kemeja Checkout')
            ->assertSee('M / Hitam')
            ->assertSee('CHK-TEST-1')
            ->assertSee('Jumlah: 2')
            ->assertSee('Stok: 10')
            ->assertSee('2 item')
            ->assertSee('Rp 100.000')
            ->assertSee('Rp 200.000')
            ->assertSee('Rp 15.000')
            ->assertSee('Rp 215.000')
            ->assertSee('Jl. Setiabudi No. 10')
            ->assertSee('Semarang, Jawa Tengah 50263')
            ->assertDontSee(', Semarang, Jawa Tengah 50263');
    }

    public function test_checkout_page_renders_thumbnail_fallback_unavailable_item_and_stock_alert()
    {
        $customer = $this->customer();
        $this->addressFor($customer, ['is_default' => true]);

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

        $variantD = $this->makeVariant(['stock' => 1], ['name' => 'Kaos Terbatas', 'slug' => 'kaos-terbatas']);
        $this->addCartItem($customer, $variantD, 2);

        $this->actingAs($customer)
            ->get(route('checkout.index'))
            ->assertOk()
            ->assertSee('checkout-thumb__img', false)
            ->assertSee('kaos-a.jpg')
            ->assertSee('onerror="this.hidden = true"', false)
            ->assertSee('checkout-thumb__tee', false)
            ->assertSee('Produk tidak tersedia')
            ->assertSee('checkout-item--unavailable', false)
            ->assertSee('checkout-alert', false)
            ->assertSee('Ada item yang perlu diperbaiki di keranjang.')
            ->assertSee('Perbaiki di keranjang')
            ->assertSee('Stok kurang');
    }

    public function test_checkout_page_eager_loads_primary_images_without_n_plus_one()
    {
        $customer = $this->customer();
        $this->addressFor($customer, ['is_default' => true]);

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

        $this->actingAs($customer)->get(route('checkout.index'))->assertOk();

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

    public function test_checkout_assets_follow_static_retro_rules()
    {
        $css = file_get_contents(public_path('css/checkout.css'));
        $js = file_get_contents(public_path('js/checkout.js'));

        $this->assertIsString($css);
        $this->assertIsString($js);

        $css = preg_replace('/\/\*.*?\*\//s', '', $css);
        $this->assertIsString($css);

        $this->assertDoesNotMatchRegularExpression('/#[0-9A-Fa-f]{3,8}\b/', $css);
        $this->assertStringNotContainsString('@import', $css);
        $this->assertStringNotContainsString('overflow-x', $css);

        $motionStart = strpos($css, '@media (prefers-reduced-motion: reduce)');
        $this->assertIsInt($motionStart);
        $this->assertStringNotContainsString('!important', substr($css, 0, $motionStart));
        $this->assertSame(1, substr_count($css, 'prefers-reduced-motion'));
        $this->assertMatchesRegularExpression('/@media \(prefers-reduced-motion: reduce\)\s*\{.*\}\s*$/s', $css);

        $reduced = substr($css, $motionStart);
        $this->assertStringContainsString('animation: none;', $reduced);
        $this->assertStringContainsString('transition:', $reduced);
        $this->assertStringContainsString('transform: none;', $reduced);

        $this->assertSame(4, preg_match_all('/@keyframes\s+checkout-/', $css));

        foreach (['rise', 'bar-in', 'tag-in', 'tick'] as $name) {
            $this->assertStringContainsString('@keyframes checkout-'.$name.' {', $css);
        }

        preg_match_all('/([^{}]+)\{/', $css, $selectorMatches);
        $checkedSelectors = 0;

        foreach ($selectorMatches[1] as $rawSelector) {
            $selectorList = trim($rawSelector);
            if ($selectorList === '' || $selectorList[0] === '@' || preg_match('/^(from|to|[\d.]+%)$/', $selectorList)) {
                continue;
            }

            foreach (explode(',', $selectorList) as $selector) {
                $selector = trim($selector);
                $this->assertMatchesRegularExpression('/^\.checkout/', $selector);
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
        $this->assertStringContainsString('data-checkout-page', $js);
        $this->assertStringContainsString('data-checkout-address-input', $js);
        $this->assertStringContainsString('data-checkout-recipient', $js);
        $this->assertStringContainsString('data-checkout-city', $js);
        $this->assertStringContainsString('data-checkout-submit', $js);
        $this->assertStringContainsString('data-checkout-submit-label', $js);
        $this->assertStringContainsString('form.addEventListener("submit"', $js);
        $this->assertStringContainsString('event.preventDefault()', $js);
        $this->assertStringContainsString('pageshow', $js);
        $this->assertStringContainsString('is-updated', $js);
    }

    public function test_checkout_script_updates_address_summary_guards_submit_and_resets_on_pageshow()
    {
        $harness = <<<'JS'
"use strict";

var assert = require("assert");
var fs = require("fs");
var vm = require("vm");
var jsPath = __CHECKOUT_JS_PATH__;
var code = fs.readFileSync(jsPath, "utf8");

function makeClassList() {
  var values = {};

  return {
    add: function (name) {
      values[name] = true;
    },
    remove: function (name) {
      delete values[name];
    },
    contains: function (name) {
      return !!values[name];
    }
  };
}

function makeElement(options) {
  options = options || {};

  var listeners = {};
  var attrs = options.attrs || {};
  var el = {
    textContent: options.textContent || "",
    checked: !!options.checked,
    disabled: false,
    classList: makeClassList(),
    offsetWidthReads: 0,
    addEventListener: function (type, handler) {
      (listeners[type] = listeners[type] || []).push(handler);
    },
    dispatch: function (type, event) {
      var list = listeners[type] || [];
      var i;

      for (i = 0; i < list.length; i++) {
        list[i].call(el, event || {});
      }
    },
    getAttribute: function (name) {
      return Object.prototype.hasOwnProperty.call(attrs, name) ? attrs[name] : null;
    },
    setAttribute: function (name, value) {
      attrs[name] = String(value);
    },
    removeAttribute: function (name) {
      delete attrs[name];
    }
  };

  if (options.countOffsetWidth) {
    Object.defineProperty(el, "offsetWidth", {
      get: function () {
        el.offsetWidthReads++;
        return 100;
      }
    });
  }

  return el;
}

function buildContext(reducedMotion, withPage) {
  var recipient = makeElement({ textContent: "Budi Santoso" });
  var city = makeElement({ textContent: "Semarang" });
  var shipTo = makeElement({ countOffsetWidth: true });
  var form = makeElement();
  var submit = makeElement();
  var submitLabel = makeElement({ textContent: "Buat Pesanan" });
  var radio1 = makeElement({
    checked: true,
    attrs: { "data-recipient": "Budi Santoso", "data-city": "Semarang" }
  });
  var radio2 = makeElement({
    checked: false,
    attrs: { "data-recipient": "Siti Aminah", "data-city": "Yogyakarta" }
  });
  var radios = [radio1, radio2];
  var page = {
    querySelector: function (selector) {
      var map = {
        "[data-checkout-recipient]": recipient,
        "[data-checkout-city]": city,
        "[data-checkout-ship-to]": shipTo,
        "[data-checkout-form]": form
      };

      return Object.prototype.hasOwnProperty.call(map, selector) ? map[selector] : null;
    },
    querySelectorAll: function (selector) {
      return selector === "[data-checkout-address-input]" ? radios : [];
    }
  };
  var timers = [];
  var windowListeners = {};
  var windowObj = {
    matchMedia: function (query) {
      return { matches: reducedMotion && query === "(prefers-reduced-motion: reduce)" };
    },
    setTimeout: function (fn) {
      timers.push(fn);
      return timers.length;
    },
    addEventListener: function (type, handler) {
      (windowListeners[type] = windowListeners[type] || []).push(handler);
    }
  };
  var documentObj = {
    querySelector: function (selector) {
      return selector === "[data-checkout-page]" ? (withPage === false ? null : page) : null;
    }
  };

  form.querySelector = function (selector) {
    var map = {
      "[data-checkout-submit]": submit,
      "[data-checkout-submit-label]": submitLabel
    };

    return Object.prototype.hasOwnProperty.call(map, selector) ? map[selector] : null;
  };

  vm.runInNewContext(code, { window: windowObj, document: documentObj }, { filename: jsPath });

  return {
    recipient: recipient,
    city: city,
    shipTo: shipTo,
    form: form,
    submit: submit,
    submitLabel: submitLabel,
    radio1: radio1,
    radio2: radio2,
    flushTimers: function () {
      var pending = timers.splice(0);
      var i;

      for (i = 0; i < pending.length; i++) {
        pending[i]();
      }
    },
    windowDispatch: function (type, event) {
      var list = windowListeners[type] || [];
      var i;

      for (i = 0; i < list.length; i++) {
        list[i](event || {});
      }
    }
  };
}

var ctx = buildContext(false);
assert.strictEqual(ctx.shipTo.classList.contains("is-updated"), false);
assert.strictEqual(ctx.shipTo.offsetWidthReads, 0);

ctx.radio1.checked = false;
ctx.radio2.checked = true;
ctx.radio2.dispatch("change");
assert.strictEqual(ctx.recipient.textContent, "Siti Aminah");
assert.strictEqual(ctx.city.textContent, "Yogyakarta");
assert.strictEqual(ctx.shipTo.classList.contains("is-updated"), true);
assert.strictEqual(ctx.shipTo.offsetWidthReads, 1);

ctx.radio2.checked = false;
ctx.radio1.checked = true;
ctx.radio1.dispatch("change");
assert.strictEqual(ctx.recipient.textContent, "Budi Santoso");
assert.strictEqual(ctx.city.textContent, "Semarang");
assert.strictEqual(ctx.shipTo.classList.contains("is-updated"), true);
assert.strictEqual(ctx.shipTo.offsetWidthReads, 2);

var reduced = buildContext(true);
reduced.radio1.checked = false;
reduced.radio2.checked = true;
reduced.radio2.dispatch("change");
assert.strictEqual(reduced.recipient.textContent, "Siti Aminah");
assert.strictEqual(reduced.city.textContent, "Yogyakarta");
assert.strictEqual(reduced.shipTo.classList.contains("is-updated"), false);
assert.strictEqual(reduced.shipTo.offsetWidthReads, 0);

var submitCtx = buildContext(false);
var firstSubmit = {
  prevented: false,
  preventDefault: function () {
    this.prevented = true;
  }
};
submitCtx.form.dispatch("submit", firstSubmit);
assert.strictEqual(firstSubmit.prevented, false);
assert.strictEqual(submitCtx.form.classList.contains("is-submitting"), true);
assert.strictEqual(submitCtx.submit.getAttribute("aria-busy"), "true");
assert.strictEqual(submitCtx.submitLabel.textContent, "Memproses pesanan...");
assert.strictEqual(submitCtx.submit.disabled, false);
submitCtx.flushTimers();
assert.strictEqual(submitCtx.submit.disabled, true);

var secondSubmit = {
  prevented: false,
  preventDefault: function () {
    this.prevented = true;
  }
};
submitCtx.form.dispatch("submit", secondSubmit);
assert.strictEqual(secondSubmit.prevented, true);
assert.strictEqual(submitCtx.submitLabel.textContent, "Memproses pesanan...");

submitCtx.windowDispatch("pageshow", { persisted: false });
assert.strictEqual(submitCtx.submit.disabled, true);
assert.strictEqual(submitCtx.submitLabel.textContent, "Memproses pesanan...");

submitCtx.windowDispatch("pageshow", { persisted: true });
assert.strictEqual(submitCtx.form.classList.contains("is-submitting"), false);
assert.strictEqual(submitCtx.submit.disabled, false);
assert.strictEqual(submitCtx.submit.getAttribute("aria-busy"), null);
assert.strictEqual(submitCtx.submitLabel.textContent, "Buat Pesanan");

var afterPageshowSubmit = {
  prevented: false,
  preventDefault: function () {
    this.prevented = true;
  }
};
submitCtx.form.dispatch("submit", afterPageshowSubmit);
assert.strictEqual(afterPageshowSubmit.prevented, false);

var noPage = buildContext(false, false);
assert.strictEqual(noPage.form.classList.contains("is-submitting"), false);

console.log("checkout-js-ok");
JS;

        $script = str_replace('__CHECKOUT_JS_PATH__', json_encode(public_path('js/checkout.js')), $harness);

        $process = new Process(['node', '-'], base_path(), null, $script, 30);
        $process->run();

        $this->assertSame(0, $process->getExitCode(), $process->getErrorOutput().$process->getOutput());
        $this->assertSame('checkout-js-ok', trim($process->getOutput()));
    }
}
