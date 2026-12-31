<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminProductVariantEditPageFrontendTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => UserRole::ADMIN]);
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

    public function test_variant_edit_page_loads_only_variant_edit_assets()
    {
        $admin = $this->admin();
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->id]);

        $this->actingAs($admin)
            ->get(route('admin.products.variants.edit', [$product, $variant]))
            ->assertOk()
            ->assertSee('css/admin-product-variant-edit.css', false)
            ->assertSee('Buku Stok Toko')
            ->assertSee('Edit Varian')
            ->assertSee('Tag Varian')
            ->assertSee('Simpan Perubahan')
            ->assertDontSee('css/admin-product-edit.css', false)
            ->assertDontSee('css/admin-product-create.css', false)
            ->assertDontSee('css/admin-products.css', false)
            ->assertDontSee('css/admin-categories.css', false)
            ->assertDontSee('css/storefront.css', false)
            ->assertDontSee('js/admin-product-edit.js', false)
            ->assertDontSee('js/admin-products.js', false)
            ->assertDontSee('js/retro.js', false)
            ->assertDontSee('@vite', false)
            ->assertDontSee('cdn.jsdelivr', false)
            ->assertDontSee('cdnjs', false)
            ->assertDontSee('unpkg', false);

        $this->actingAs($admin)
            ->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertDontSee('css/admin-product-variant-edit.css', false);

        $this->actingAs($admin)
            ->get(route('admin.products.create'))
            ->assertOk()
            ->assertDontSee('css/admin-product-variant-edit.css', false);

        $this->actingAs($admin)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertDontSee('css/admin-product-variant-edit.css', false);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('css/admin-product-variant-edit.css', false);
    }

    public function test_variant_edit_css_exists_and_follows_contract()
    {
        $cssPath = public_path('css/admin-product-variant-edit.css');
        $this->assertFileExists($cssPath);

        $css = file_get_contents($cssPath);
        $this->assertIsString($css);

        $css = preg_replace('/\/\*.*?\*\//s', '', $css);
        $this->assertIsString($css);
        $this->assertNotSame('', trim($css));

        $this->assertSame(7, substr_count($css, '@keyframes'));

        preg_match_all('/@keyframes\s+([a-z0-9-]+)\s*\{((?:[^{}]|\{[^{}]*\})*)\}/i', $css, $keyframeBlocks, PREG_SET_ORDER);
        $this->assertCount(7, $keyframeBlocks);

        $keyframeNames = [];
        foreach ($keyframeBlocks as $block) {
            $keyframeNames[] = $block[1];

            preg_match_all('/([a-z-]+)\s*:\s*[^;]+;/i', $block[2], $declarations);
            $this->assertNotEmpty($declarations[1]);

            foreach ($declarations[1] as $property) {
                $this->assertContains(
                    strtolower($property),
                    ['opacity', 'transform'],
                    'Properti keyframe tidak diizinkan: '.$property
                );
            }

            preg_match_all('/([^{}]+)\{/', $block[2], $frameSelectors);
            $this->assertNotEmpty($frameSelectors[1]);

            foreach ($frameSelectors[1] as $frameSelector) {
                $this->assertMatchesRegularExpression('/^(from|to|0%|100%)$/i', trim($frameSelector));
            }
        }

        $expectedKeyframes = [
            'vtag-field-in',
            'vtag-head-in',
            'vtag-preview-in',
            'vtag-rule-in',
            'vtag-sheet-in',
            'vtag-stamp-in',
            'vtag-tag-in',
        ];
        sort($expectedKeyframes);
        sort($keyframeNames);
        $this->assertSame($expectedKeyframes, $keyframeNames);

        preg_match_all('/\b(\d+(?:\.\d+)?)ms\b/', $css, $durations);
        $this->assertNotEmpty($durations[1]);

        foreach ($durations[1] as $duration) {
            $this->assertLessThanOrEqual(500, (float) $duration);
        }

        foreach ([
            'min-width: 1024px',
            'max-width: 520px',
            'max-width: 480px',
            'grid-template-columns: minmax(260px, 320px) minmax(0, 1fr)',
            'grid-template-areas: "preview sheet"',
            'position: sticky',
            'top: 84px',
            'overflow-wrap: anywhere',
            'min-height: 44px',
            '.vtag-preview::before',
            '.vtag-sheet::before',
            '.vtag-tag::before',
        ] as $expected) {
            $this->assertStringContainsString($expected, $css);
        }

        foreach ([
            '!important',
            'overflow-x',
            'backdrop-filter',
            'infinite',
            '@import',
            'url(',
            '@font-face',
            '@media print',
            'transition: all',
            'animation-iteration-count',
        ] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $css, 'CSS memuat larangan: '.$forbidden);
        }

        $this->assertDoesNotMatchRegularExpression('/#[0-9a-fA-F]{3,8}/', $css);

        preg_match_all('/rgba\([^)]*\)/', $css, $rgbaMatches);
        $this->assertNotEmpty($rgbaMatches[0]);

        foreach ($rgbaMatches[0] as $rgba) {
            $this->assertStringStartsWith('rgba(27, 27, 27,', $rgba);
        }

        $withoutInk = preg_replace('/rgba\(27, 27, 27,[^)]*\)/', '', $css);
        $this->assertIsString($withoutInk);
        $this->assertDoesNotMatchRegularExpression('/rgba?\(|hsla?\(/', $withoutInk);

        $selectorCss = preg_replace('/@keyframes\s+[a-z0-9-]+\s*\{(?:[^{}]|\{[^{}]*\})*\}/i', '', $css);
        $selectorCss = preg_replace('/@media[^{]*\{/', '', $selectorCss);
        $this->assertIsString($selectorCss);

        preg_match_all('/([^{}]+)\{/', $selectorCss, $selectorMatches);
        $checkedSelectors = 0;

        foreach ($selectorMatches[1] as $selectorList) {
            $selectorList = trim($selectorList);

            if ($selectorList === '' || $selectorList[0] === '@') {
                continue;
            }

            foreach (explode(',', $selectorList) as $selector) {
                $selector = trim($selector);

                $this->assertStringStartsWith('.vtag-', $selector, 'Selector non-vtag tidak diizinkan: '.$selector);
                $checkedSelectors++;
            }
        }

        $this->assertGreaterThan(30, $checkedSelectors);

        foreach (['.pform-', '.pcreate-', '.indeks-', '.kedit-', '.knew-', '.stock-', '.cat-strip'] as $foreignPrefix) {
            $this->assertStringNotContainsString($foreignPrefix, $css);
        }

        $this->assertMatchesRegularExpression(
            '/@media\s*\(prefers-reduced-motion:\s*reduce\)\s*\{\s*(?:[^{}]+\{[^{}]*\}\s*)+\}\s*$/',
            $css
        );

        preg_match(
            '/@media\s*\(prefers-reduced-motion:\s*reduce\)\s*\{(.*)\}\s*$/s',
            $css,
            $reducedMotion
        );
        $this->assertNotEmpty($reducedMotion[1] ?? null);

        preg_match_all('/([^{}]+)\{([^{}]*)\}/', $reducedMotion[1], $reducedRules, PREG_SET_ORDER);
        $this->assertNotEmpty($reducedRules);

        $motionDisabledSelectors = [];
        foreach ($reducedRules as $rule) {
            if (preg_match('/animation:\s*none;/', $rule[2]) !== 1
                || preg_match('/transition:\s*none;/', $rule[2]) !== 1) {
                continue;
            }

            foreach (explode(',', $rule[1]) as $selector) {
                $motionDisabledSelectors[] = trim($selector);
            }
        }

        $this->assertContains('.vtag-page .vtag-sheet', $motionDisabledSelectors);
        $this->assertContains('.vtag-page .vtag-tag', $motionDisabledSelectors);
        $this->assertContains('.vtag-page .vtag-grid .vtag-field:nth-child(n)', $motionDisabledSelectors);
        $this->assertContains('.vtag-page .vtag-field .vtag-input', $motionDisabledSelectors);
        $this->assertContains('.vtag-page .vtag-btn[type="submit"]', $motionDisabledSelectors);
    }

    public function test_variant_edit_page_renders_tag_form_and_preserves_contract()
    {
        $category = Category::factory()->create(['name' => 'Atasan']);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Kaos Polos',
        ]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'size' => 'M',
            'color' => 'Hitam',
            'sku' => 'KAOS-HTM-M',
            'stock' => 10,
            'is_active' => true,
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.products.variants.edit', [$product, $variant]))
            ->assertOk()
            ->assertSee('Buku Stok Toko')
            ->assertSee('Edit Varian')
            ->assertSee('Kaos Polos')
            ->assertSee('SKU KAOS-HTM-M')
            ->assertSee('Revisi Varian')
            ->assertSee('Kembali ke Produk')
            ->assertDontSee('Riwayat pesanan')
            ->assertDontSee('Varian ini sudah pernah dipesan')
            ->assertDontSee('Periksa kembali isian berikut:')
            ->assertSee('Slip Revisi Varian')
            ->assertSee('Data Varian')
            ->assertSee('Ukuran')
            ->assertSee('Mis. S, M, L, XL.')
            ->assertSee('Warna')
            ->assertSee('Mis. Hitam, Putih.')
            ->assertSee('SKU')
            ->assertSee('Harus unik di seluruh varian.')
            ->assertSee('Stok')
            ->assertSee('Bilangan bulat 0 atau lebih.')
            ->assertSee('Status')
            ->assertSee('Aktif (bisa dibeli)')
            ->assertSee('Hilangkan centang untuk menonaktifkan varian tanpa menghapusnya.')
            ->assertSee('Perubahan hanya berlaku untuk varian ini. Menghapus varian dilakukan dari halaman edit produk.')
            ->assertSee('Batal')
            ->assertSee('Simpan Perubahan')
            ->assertSee('Pratinjau Tag')
            ->assertSee('Tag Varian')
            ->assertSee('10 pcs')
            ->assertSee('Tag ini hanya pratinjau. Perubahan baru tersimpan setelah kamu menekan Simpan Perubahan.')
            ->assertSee('<span class="vtag-tag__badge vtag-tag__badge--active">Aktif</span>', false)
            ->assertSee('action="'.route('admin.products.variants.update', [$product, $variant]).'"', false)
            ->assertSee('method="POST"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="_method"', false)
            ->assertSee('value="PATCH"', false)
            ->assertSee('id="size"', false)
            ->assertSee('name="size"', false)
            ->assertSee('value="M"', false)
            ->assertSee('id="color"', false)
            ->assertSee('name="color"', false)
            ->assertSee('value="Hitam"', false)
            ->assertSee('id="sku"', false)
            ->assertSee('name="sku"', false)
            ->assertSee('value="KAOS-HTM-M"', false)
            ->assertSee('id="stock"', false)
            ->assertSee('name="stock"', false)
            ->assertSee('value="10"', false)
            ->assertSee('id="is_active"', false)
            ->assertSee('name="is_active"', false)
            ->assertSee('checked', false)
            ->assertSee('required', false)
            ->assertSee('maxlength="10"', false)
            ->assertSee('maxlength="30"', false)
            ->assertSee('maxlength="50"', false)
            ->assertSee('min="0"', false)
            ->assertSee('step="1"', false)
            ->assertSee('aria-describedby="vtag-size-help"', false)
            ->assertSee('aria-describedby="vtag-color-help"', false)
            ->assertSee('aria-describedby="vtag-sku-help"', false)
            ->assertSee('aria-describedby="vtag-stock-help"', false)
            ->assertSee('aria-describedby="vtag-active-help"', false)
            ->assertSee('id="vtag-size-help"', false)
            ->assertSee('id="vtag-color-help"', false)
            ->assertSee('id="vtag-sku-help"', false)
            ->assertSee('id="vtag-stock-help"', false)
            ->assertSee('id="vtag-active-help"', false)
            ->assertSee('aria-labelledby="vtag-form-title"', false)
            ->assertSee('aria-labelledby="vtag-preview-title"', false)
            ->assertSee('href="'.route('admin.products.edit', $product).'"', false)
            ->assertDontSee('<x-slot', false)
            ->assertDontSee('Periksa kembali input Anda:')
            ->assertDontSee('grid-cols-1', false)
            ->assertDontSee('rounded-md', false)
            ->assertDontSee('shadow-sm', false)
            ->assertDontSee('bg-white', false)
            ->assertDontSee('admin.products.variants.destroy', false)
            ->assertDontSee('<dialog', false)
            ->assertDontSee('onsubmit', false)
            ->assertDontSee('confirm(', false)
            ->assertDontSee('Hapus varian')
            ->assertDontSee("@push('scripts')", false)
            ->assertDontSee('<script', false);

        $this->assertDatabaseHas('product_variants', [
            'id' => $variant->id,
            'product_id' => $product->id,
            'size' => 'M',
            'color' => 'Hitam',
            'sku' => 'KAOS-HTM-M',
            'stock' => 10,
            'is_active' => true,
        ]);
        $this->assertDatabaseCount('product_variants', 1);
    }

    public function test_variant_edit_shows_validation_errors_and_old_input()
    {
        $admin = $this->admin();
        $category = Category::factory()->create(['name' => 'Atasan']);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Kaos Polos',
        ]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'size' => 'M',
            'color' => 'Hitam',
            'sku' => 'KAOS-HTM-M',
            'stock' => 10,
            'is_active' => true,
        ]);

        $invalid = $this->actingAs($admin)
            ->from(route('admin.products.variants.edit', [$product, $variant]))
            ->patch(route('admin.products.variants.update', [$product, $variant]), [
                'size' => '',
                'color' => 'Putih',
                'sku' => 'KAOS-PTH-M',
                'stock' => '-1',
            ]);

        $invalid->assertRedirect(route('admin.products.variants.edit', [$product, $variant]));
        $invalid->assertSessionHasErrors(['size', 'stock']);

        $this->actingAs($admin)
            ->get(route('admin.products.variants.edit', [$product, $variant]))
            ->assertOk()
            ->assertSee('class="vtag-alert"', false)
            ->assertSee('role="alert"', false)
            ->assertSee('Periksa kembali isian berikut:')
            ->assertSee('value=""', false)
            ->assertSee('value="Putih"', false)
            ->assertSee('value="KAOS-PTH-M"', false)
            ->assertSee('value="-1"', false)
            ->assertSee('Putih')
            ->assertSee('KAOS-PTH-M')
            ->assertSee('<p class="vtag-tag__size">—</p>', false)
            ->assertSee('—')
            ->assertSee('Nonaktif')
            ->assertDontSee('checked', false)
            ->assertDontSee('Periksa kembali input Anda:');

        $emptyStock = $this->actingAs($admin)
            ->from(route('admin.products.variants.edit', [$product, $variant]))
            ->patch(route('admin.products.variants.update', [$product, $variant]), [
                'size' => 'M',
                'color' => 'Hitam',
                'sku' => 'KAOS-HTM-M',
                'stock' => '',
                'is_active' => '1',
            ]);

        $emptyStock->assertRedirect(route('admin.products.variants.edit', [$product, $variant]));
        $emptyStock->assertSessionHasErrors('stock');

        $this->actingAs($admin)
            ->get(route('admin.products.variants.edit', [$product, $variant]))
            ->assertOk()
            ->assertSee('class="vtag-alert"', false)
            ->assertSee('value="M"', false)
            ->assertSee('value=""', false)
            ->assertDontSee('value="10"', false)
            ->assertDontSee('10 pcs')
            ->assertSee('checked', false);

        $this->assertDatabaseHas('product_variants', [
            'id' => $variant->id,
            'product_id' => $product->id,
            'size' => 'M',
            'color' => 'Hitam',
            'sku' => 'KAOS-HTM-M',
            'stock' => 10,
            'is_active' => true,
        ]);
        $this->assertDatabaseCount('product_variants', 1);

        $valid = $this->actingAs($admin)
            ->from(route('admin.products.variants.edit', [$product, $variant]))
            ->patch(route('admin.products.variants.update', [$product, $variant]), [
                'size' => 'L',
                'color' => 'Putih',
                'sku' => 'KAOS-PTH-M',
                'stock' => 7,
                'is_active' => '1',
            ]);

        $valid->assertRedirect(route('admin.products.edit', $product));
        $valid->assertSessionHas('success', 'Varian berhasil diperbarui.');

        $this->assertDatabaseHas('product_variants', [
            'id' => $variant->id,
            'product_id' => $product->id,
            'size' => 'L',
            'color' => 'Putih',
            'sku' => 'KAOS-PTH-M',
            'stock' => 7,
            'is_active' => true,
        ]);
        $this->assertDatabaseCount('product_variants', 1);
    }

    public function test_variant_edit_handles_array_old_input_without_server_error()
    {
        $admin = $this->admin();
        $category = Category::factory()->create(['name' => 'Atasan']);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Kaos Polos',
        ]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'size' => 'M',
            'color' => 'Hitam',
            'sku' => 'KAOS-HTM-M',
            'stock' => 10,
            'is_active' => true,
        ]);

        $invalid = $this->actingAs($admin)
            ->from(route('admin.products.variants.edit', [$product, $variant]))
            ->patch(route('admin.products.variants.update', [$product, $variant]), [
                'size' => ['tidak valid'],
                'color' => ['tidak valid'],
                'sku' => ['tidak valid'],
                'stock' => ['tidak valid'],
                'is_active' => ['tidak valid'],
            ]);

        $invalid->assertRedirect(route('admin.products.variants.edit', [$product, $variant]));
        $invalid->assertSessionHasErrors(['size', 'color', 'sku', 'stock', 'is_active']);

        $this->actingAs($admin)
            ->get(route('admin.products.variants.edit', [$product, $variant]))
            ->assertOk()
            ->assertSee('class="vtag-alert"', false)
            ->assertSee('Periksa kembali isian berikut:')
            ->assertSee('value="M"', false)
            ->assertSee('value="Hitam"', false)
            ->assertSee('value="KAOS-HTM-M"', false)
            ->assertSee('value="10"', false)
            ->assertSee('10 pcs')
            ->assertSee('<span class="vtag-tag__badge vtag-tag__badge--active">Aktif</span>', false)
            ->assertSee('checked', false)
            ->assertDontSee('Array');

        $this->assertDatabaseHas('product_variants', [
            'id' => $variant->id,
            'product_id' => $product->id,
            'size' => 'M',
            'color' => 'Hitam',
            'sku' => 'KAOS-HTM-M',
            'stock' => 10,
            'is_active' => true,
        ]);
        $this->assertDatabaseCount('product_variants', 1);
    }

    public function test_variant_edit_preview_and_escaping_follow_old_input()
    {
        $admin = $this->admin();
        $category = Category::factory()->create(['name' => 'Atasan']);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Kaos Polos',
        ]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'size' => 'M',
            'color' => 'Hitam',
            'sku' => 'KAOS-HTM-M',
            'stock' => 10,
            'is_active' => true,
        ]);

        $invalidStock = $this->actingAs($admin)
            ->from(route('admin.products.variants.edit', [$product, $variant]))
            ->patch(route('admin.products.variants.update', [$product, $variant]), [
                'size' => 'XL',
                'color' => 'Putih',
                'sku' => 'KAOS-PTH-XL',
                'stock' => 'abc',
            ]);

        $invalidStock->assertRedirect(route('admin.products.variants.edit', [$product, $variant]));
        $invalidStock->assertSessionHasErrors('stock');

        $this->actingAs($admin)
            ->get(route('admin.products.variants.edit', [$product, $variant]))
            ->assertOk()
            ->assertSee('class="vtag-alert"', false)
            ->assertSee('Periksa kembali isian berikut:')
            ->assertSee('value="abc"', false)
            ->assertSee('value="XL"', false)
            ->assertSee('value="Putih"', false)
            ->assertSee('value="KAOS-PTH-XL"', false)
            ->assertSee('Putih')
            ->assertSee('KAOS-PTH-XL')
            ->assertSee('—')
            ->assertSee('Nonaktif')
            ->assertDontSee('checked', false);

        $this->assertDatabaseHas('product_variants', [
            'id' => $variant->id,
            'size' => 'M',
            'color' => 'Hitam',
            'sku' => 'KAOS-HTM-M',
            'stock' => 10,
            'is_active' => true,
        ]);

        $xss = $this->actingAs($admin)
            ->from(route('admin.products.variants.edit', [$product, $variant]))
            ->patch(route('admin.products.variants.update', [$product, $variant]), [
                'size' => '<b>M</b>',
                'color' => '<i>H</i>',
                'sku' => '<script>',
                'stock' => 'x',
            ]);

        $xss->assertRedirect(route('admin.products.variants.edit', [$product, $variant]));
        $xss->assertSessionHasErrors('stock');

        $this->actingAs($admin)
            ->get(route('admin.products.variants.edit', [$product, $variant]))
            ->assertOk()
            ->assertSee('value="x"', false)
            ->assertDontSee('<b>M</b>', false)
            ->assertDontSee('<i>H</i>', false)
            ->assertDontSee('<script>', false)
            ->assertSee('&lt;b&gt;M&lt;/b&gt;', false)
            ->assertSee('&lt;i&gt;H&lt;/i&gt;', false)
            ->assertSee('&lt;script&gt;', false);

        $this->assertDatabaseHas('product_variants', [
            'id' => $variant->id,
            'size' => 'M',
            'color' => 'Hitam',
            'sku' => 'KAOS-HTM-M',
            'stock' => 10,
            'is_active' => true,
        ]);
        $this->assertDatabaseCount('product_variants', 1);
    }

    public function test_variant_edit_shows_order_warning_and_inactive_state()
    {
        $admin = $this->admin();
        $category = Category::factory()->create(['name' => 'Atasan']);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Kaos Polos',
        ]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'size' => 'M',
            'color' => 'Hitam',
            'sku' => 'KAOS-HTM-M',
            'stock' => 10,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.products.variants.edit', [$product, $variant]))
            ->assertOk()
            ->assertSee('<span class="vtag-tag__badge vtag-tag__badge--active">Aktif</span>', false)
            ->assertDontSee('class="vtag-lock"', false)
            ->assertDontSee('Riwayat pesanan')
            ->assertDontSee('Varian ini sudah pernah dipesan');

        $this->createOrderItemFor($product, $variant);

        $this->actingAs($admin)
            ->get(route('admin.products.variants.edit', [$product, $variant]))
            ->assertOk()
            ->assertSee('class="vtag-lock"', false)
            ->assertSee('Riwayat pesanan')
            ->assertSee('Varian ini sudah pernah dipesan, sehingga tidak bisa dihapus. Nonaktifkan dengan menghilangkan centang "Aktif".', false)
            ->assertDontSee('<dialog', false)
            ->assertDontSee('admin.products.variants.destroy', false)
            ->assertDontSee('Hapus varian')
            ->assertDontSee('onsubmit=', false)
            ->assertDontSee('confirm(', false);

        $inactive = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'size' => 'S',
            'color' => 'Hitam',
            'sku' => 'KAOS-HTM-S',
            'stock' => 0,
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.products.variants.edit', [$product, $inactive]))
            ->assertOk()
            ->assertSee('<span class="vtag-tag__badge vtag-tag__badge--inactive">Nonaktif</span>', false)
            ->assertSee('Nonaktif')
            ->assertSee('0 pcs')
            ->assertDontSee('checked', false)
            ->assertDontSee('class="vtag-lock"', false)
            ->assertDontSee('Varian ini sudah pernah dipesan');
    }
}
