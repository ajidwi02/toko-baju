<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminProductEditPageFrontendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => UserRole::ADMIN]);
    }

    public function test_edit_page_loads_only_edit_assets(): void
    {
        $admin = $this->admin();
        $product = Product::factory()->create();

        $this->actingAs($admin)
            ->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('css/admin-product-edit.css', false)
            ->assertSee('js/admin-product-edit.js', false)
            ->assertSee('data-pform-root', false)
            ->assertSee('Buku Stok Toko')
            ->assertDontSee('css/admin-products.css')
            ->assertDontSee('js/admin-products.js')
            ->assertDontSee('css/orders.css')
            ->assertDontSee('js/retro.js')
            ->assertDontSee('@vite', false)
            ->assertDontSee('cdn.jsdelivr')
            ->assertDontSee('cdnjs')
            ->assertDontSee('unpkg');

        $this->actingAs($admin)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('css/admin-products.css')
            ->assertDontSee('css/admin-product-edit.css')
            ->assertDontSee('js/admin-product-edit.js');

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('css/admin-product-edit.css')
            ->assertDontSee('js/admin-product-edit.js');
    }

    public function test_edit_assets_exist_and_script_is_es5(): void
    {
        $cssPath = public_path('css/admin-product-edit.css');
        $jsPath = public_path('js/admin-product-edit.js');

        $this->assertFileExists($cssPath);
        $this->assertFileExists($jsPath);

        $css = file_get_contents($cssPath);
        $js = file_get_contents($jsPath);

        $this->assertIsString($css);
        $this->assertIsString($js);
        $this->assertNotSame('', trim($css));
        $this->assertNotSame('', trim($js));

        $this->assertStringNotContainsString('=>', $js);
        $this->assertDoesNotMatchRegularExpression('/\b(?:const|let)\s+/', $js);
        $this->assertDoesNotMatchRegularExpression('/\bfetch\s*\(/', $js);
        $this->assertStringNotContainsString('XMLHttpRequest', $js);
        $this->assertStringNotContainsString('.innerHTML', $js);
        $this->assertDoesNotMatchRegularExpression('/console\./', $js);
        $this->assertStringNotContainsString('requestSubmit', $js);
        $this->assertStringNotContainsString(chr(96), $js);
        $this->assertStringContainsString('pform-confirm-form', $js);
        $this->assertStringContainsString('showModal', $js);
        $this->assertStringContainsString("removeAttribute('onsubmit')", $js);
        $this->assertStringContainsString('textContent', $js);
        $this->assertStringContainsString('.submit()', $js);
        $this->assertStringContainsString('.pform-', $css);
    }

    public function test_edit_form_is_prefilled_and_has_required_contract(): void
    {
        $category = Category::factory()->create(['name' => 'Atasan']);
        $otherCategory = Category::factory()->create(['name' => 'Bawahan']);

        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Kaos Retro',
            'description' => 'Katun pilihan.',
            'price' => 149000,
            'weight_gram' => 250,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin())
            ->get(route('admin.products.edit', $product));

        $response->assertOk()
            ->assertSee('action="'.route('admin.products.update', $product).'"', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('id="name" name="name"', false)
            ->assertSee('name="category_id"', false)
            ->assertSee('name="weight_gram"', false)
            ->assertSee('name="price"', false)
            ->assertSee('name="is_active"', false)
            ->assertSee('name="description"', false)
            ->assertSee('value="Kaos Retro"', false)
            ->assertSee('value="149000"', false)
            ->assertSee('value="250"', false)
            ->assertSee('Katun pilihan.')
            ->assertSee('Simpan Perubahan');

        $html = $response->getContent();

        $this->assertMatchesRegularExpression('/<option value="'.$category->id.'"\s+selected>/', $html);
        $this->assertDoesNotMatchRegularExpression('/<option value="'.$otherCategory->id.'"\s+selected>/', $html);
        $this->assertMatchesRegularExpression('/<input id="is_active"[^>]*\bchecked\b/s', $html);

        $inactive = Product::factory()->create([
            'category_id' => $category->id,
            'is_active' => false,
        ]);

        $inactiveHtml = $this->actingAs($this->admin())
            ->get(route('admin.products.edit', $inactive))
            ->assertOk()
            ->getContent();

        $this->assertDoesNotMatchRegularExpression('/<input id="is_active"[^>]*\bchecked\b/s', $inactiveHtml);
    }

    public function test_edit_page_shows_validation_errors_and_old_input(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Nama Lama',
            'description' => 'Deskripsi lama',
            'price' => 100000,
            'weight_gram' => 250,
            'is_active' => true,
        ]);

        $admin = $this->admin();

        $response = $this->actingAs($admin)
            ->from(route('admin.products.edit', $product))
            ->put(route('admin.products.update', $product), [
                'name' => 'Nama Baru Valid',
                'category_id' => $category->id,
                'description' => 'Deskripsi baru',
                'price' => -1,
                'weight_gram' => 0,
            ]);

        $response->assertRedirect(route('admin.products.edit', $product));
        $response->assertSessionHasErrors(['price', 'weight_gram']);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Nama Lama',
            'price' => 100000,
            'weight_gram' => 250,
            'is_active' => true,
        ]);

        $page = $this->actingAs($admin)
            ->get(route('admin.products.edit', $product));

        $page->assertOk()
            ->assertSee('Periksa kembali isian berikut:')
            ->assertDontSee('Periksa kembali input Anda:')
            ->assertSee('value="Nama Baru Valid"', false)
            ->assertSee('Deskripsi baru')
            ->assertSee('value="-1"', false)
            ->assertSee('value="0"', false);

        $html = $page->getContent();

        $this->assertMatchesRegularExpression('/<option value="'.$category->id.'"\s+selected>/', $html);
        $this->assertDoesNotMatchRegularExpression('/<input id="is_active"[^>]*\bchecked\b/s', $html);

        $this->actingAs($admin)
            ->put(route('admin.products.update', $product), [
                'name' => 'Nama Baru Valid',
                'category_id' => $category->id,
                'description' => 'Deskripsi baru',
                'price' => 149000,
                'weight_gram' => 250,
            ])
            ->assertRedirect(route('admin.products.edit', $product))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Nama Baru Valid',
            'price' => 149000,
            'weight_gram' => 250,
            'is_active' => false,
        ]);
    }

    public function test_edit_gallery_shows_upload_form_images_and_empty_state(): void
    {
        $admin = $this->admin();
        $emptyProduct = Product::factory()->create();

        $this->actingAs($admin)
            ->get(route('admin.products.edit', $emptyProduct))
            ->assertOk()
            ->assertSee('Belum ada gambar.')
            ->assertDontSee('Gambar Utama');

        $product = Product::factory()->create();
        $primary = ProductImage::factory()->create([
            'product_id' => $product->id,
            'image_path' => 'products/utama.jpg',
            'is_primary' => true,
            'sort_order' => 0,
        ]);
        $secondary = ProductImage::factory()->create([
            'product_id' => $product->id,
            'image_path' => 'products/kedua.jpg',
            'is_primary' => false,
            'sort_order' => 1,
        ]);
        Storage::disk('public')->put($primary->image_path, 'utama');
        Storage::disk('public')->put($secondary->image_path, 'kedua');

        $response = $this->actingAs($admin)
            ->get(route('admin.products.edit', $product));

        $response->assertOk()
            ->assertDontSee('Belum ada gambar.')
            ->assertSee('action="'.route('admin.products.images.store', $product).'"', false)
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="images[]"', false)
            ->assertSee(Storage::url('products/utama.jpg'), false)
            ->assertSee(Storage::url('products/kedua.jpg'), false)
            ->assertSee('alt="Gambar '.$product->name.'"', false)
            ->assertSee('width="320"', false)
            ->assertSee('height="320"', false)
            ->assertSee('loading="lazy"', false)
            ->assertSee('decoding="async"', false)
            ->assertSee('Gambar Utama')
            ->assertSee('Jadikan Utama')
            ->assertSee('name="_method" value="PATCH"', false)
            ->assertSee('action="'.route('admin.products.images.primary', [$product, $secondary]).'"', false)
            ->assertDontSee('action="'.route('admin.products.images.primary', [$product, $primary]).'"', false)
            ->assertSee('action="'.route('admin.products.images.destroy', [$product, $primary]).'"', false)
            ->assertSee('action="'.route('admin.products.images.destroy', [$product, $secondary]).'"', false)
            ->assertSee("onsubmit=\"return confirm('Hapus gambar ini?');\"", false)
            ->assertSee('data-pform-title="Hapus gambar?"', false)
            ->assertSee('data-pform-name="'.$product->name.'"', false);

        $html = $response->getContent();

        $this->assertSame(1, substr_count($html, 'Gambar Utama'));
        $this->assertSame(1, substr_count($html, 'Jadikan Utama'));
    }

    public function test_edit_variants_show_table_add_form_and_empty_state(): void
    {
        $admin = $this->admin();
        $product = Product::factory()->create();

        $empty = $this->actingAs($admin)
            ->get(route('admin.products.edit', $product));

        $empty->assertOk()
            ->assertSee('Belum ada varian.')
            ->assertSee('Tambah Varian')
            ->assertSee('action="'.route('admin.products.variants.store', $product).'"', false)
            ->assertSee('id="new-size"', false)
            ->assertSee('name="size"', false)
            ->assertSee('id="new-color"', false)
            ->assertSee('name="color"', false)
            ->assertSee('id="new-sku"', false)
            ->assertSee('name="sku"', false)
            ->assertSee('id="new-stock"', false)
            ->assertSee('name="stock"', false)
            ->assertSee('maxlength="10"', false)
            ->assertSee('maxlength="30"', false)
            ->assertSee('maxlength="50"', false)
            ->assertSee('<button type="submit" class="pform-btn pform-btn--ink">Tambah</button>', false);

        $this->assertMatchesRegularExpression('/<input id="new-stock"[^>]*value="0"/s', $empty->getContent());

        $active = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'size' => 'XL',
            'color' => 'Hijau Botol',
            'sku' => 'KAOS-XL-HIJAU',
            'stock' => 12,
            'is_active' => true,
        ]);
        $inactive = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'size' => 'S',
            'color' => 'Kuning',
            'sku' => 'KAOS-S-KUNING',
            'stock' => 0,
            'is_active' => false,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.products.edit', $product));

        $response->assertOk()
            ->assertDontSee('Belum ada varian.')
            ->assertSee('XL')
            ->assertSee('Hijau Botol')
            ->assertSee('KAOS-XL-HIJAU')
            ->assertSee('S')
            ->assertSee('Kuning')
            ->assertSee('KAOS-S-KUNING')
            ->assertSee('<span class="pform-stock">12</span>', false)
            ->assertSee('<span class="pform-stock">0</span>', false)
            ->assertSee('pform-badge--active')
            ->assertSee('pform-badge--inactive')
            ->assertSee('Aktif')
            ->assertSee('Nonaktif')
            ->assertSee('href="'.route('admin.products.variants.edit', [$product, $active]).'"', false)
            ->assertSee('href="'.route('admin.products.variants.edit', [$product, $inactive]).'"', false)
            ->assertSee('action="'.route('admin.products.variants.destroy', [$product, $active]).'"', false)
            ->assertSee('action="'.route('admin.products.variants.destroy', [$product, $inactive]).'"', false)
            ->assertSee('name="_method" value="DELETE"', false)
            ->assertSee("onsubmit=\"return confirm('Hapus varian ini?');\"", false)
            ->assertSee('data-pform-title="Hapus varian?"', false)
            ->assertSee('data-pform-name="XL / Hijau Botol"', false)
            ->assertSee('data-label="Ukuran"', false)
            ->assertSee('data-label="Warna"', false)
            ->assertSee('data-label="SKU"', false)
            ->assertSee('data-label="Stok"', false)
            ->assertSee('data-label="Status"', false)
            ->assertSee('data-label="Aksi"', false)
            ->assertSee('<th scope="col">Ukuran</th>', false)
            ->assertSee('<th scope="col">Warna</th>', false)
            ->assertSee('<th scope="col">SKU</th>', false)
            ->assertSee('<th scope="col">Stok</th>', false)
            ->assertSee('<th scope="col">Status</th>', false)
            ->assertSee('<th scope="col">Aksi</th>', false);

        $html = $response->getContent();

        $this->assertSame(2, substr_count($html, 'class="pform-row"'));
    }

    public function test_edit_uses_retro_delete_dialog_with_native_fallback(): void
    {
        $product = Product::factory()->create(['name' => 'Kaos Dialog']);
        ProductImage::factory()->create([
            'product_id' => $product->id,
            'image_path' => 'products/dialog.jpg',
            'is_primary' => true,
        ]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'size' => 'L',
            'color' => 'Navy',
            'sku' => 'KAOS-DIALOG-L',
        ]);

        $response = $this->actingAs($this->admin())
            ->get(route('admin.products.edit', $product));

        $response->assertOk()
            ->assertSee('id="pform-delete-dialog"', false)
            ->assertSee('class="pform-dialog"', false)
            ->assertSee('data-pform-cancel', false)
            ->assertSee('data-pform-confirm', false)
            ->assertSee('data-pform-dialog-name', false)
            ->assertSee('data-pform-title="Hapus gambar?"', false)
            ->assertSee('data-pform-title="Hapus varian?"', false)
            ->assertSee('data-pform-name="Kaos Dialog"', false)
            ->assertSee('data-pform-name="L / Navy"', false)
            ->assertSee('class="pform-form-inline pform-confirm-form"', false)
            ->assertSee("onsubmit=\"return confirm('Hapus gambar ini?');\"", false)
            ->assertSee("onsubmit=\"return confirm('Hapus varian ini?');\"", false);

        $html = $response->getContent();

        $this->assertSame(1, substr_count($html, '<dialog'));
        $this->assertSame(1, substr_count($html, 'id="pform-delete-dialog"'));
        $this->assertSame(2, substr_count($html, 'confirm('));
        $this->assertSame(2, substr_count($html, 'onsubmit="return confirm('));
        $this->assertSame(1, substr_count($html, 'data-pform-cancel'));
        $this->assertSame(1, substr_count($html, 'data-pform-confirm'));
    }

    public function test_edit_css_contract_responsive_and_forbidden(): void
    {
        $cssPath = public_path('css/admin-product-edit.css');
        $jsPath = public_path('js/admin-product-edit.js');
        $viewPath = resource_path('views/admin/products/edit.blade.php');

        $css = file_get_contents($cssPath);
        $js = file_get_contents($jsPath);
        $view = file_get_contents($viewPath);

        $this->assertIsString($css);
        $this->assertIsString($js);
        $this->assertIsString($view);
        $this->assertNotSame('', trim($css));

        $trimmedCss = trim($css);
        $this->assertSame(substr_count($trimmedCss, '{'), substr_count($trimmedCss, '}'));
        $this->assertSame(1, substr_count($trimmedCss, 'prefers-reduced-motion'));

        preg_match_all('/@keyframes\s+([a-z0-9-]+)\s*\{/', $trimmedCss, $keyframeMatches);
        $expectedKeyframes = [
            'pform-backdrop-in',
            'pform-dialog-in',
            'pform-head-in',
            'pform-item-in',
            'pform-rule-in',
            'pform-sheet-in',
            'pform-stamp-in',
        ];
        sort($expectedKeyframes);
        sort($keyframeMatches[1]);
        $this->assertSame($expectedKeyframes, $keyframeMatches[1]);

        preg_match_all('/@keyframes\s+([a-z0-9-]+)\s*\{((?:[^{}]|\{[^{}]*\})*)\}/s', $trimmedCss, $keyframeBlocks, PREG_SET_ORDER);
        $this->assertCount(7, $keyframeBlocks);

        foreach ($keyframeBlocks as $block) {
            preg_match_all('/([a-z-]+)\s*:/', $block[2], $propertyMatches);
            $properties = array_unique($propertyMatches[1]);

            $this->assertNotEmpty($properties);

            foreach ($properties as $property) {
                $this->assertContains($property, ['opacity', 'transform'], 'Properti keyframe tidak diizinkan: '.$property);
            }
        }

        preg_match_all('/(\d+(?:\.\d+)?)ms/', $trimmedCss, $durationMatches);
        $this->assertNotEmpty($durationMatches[1]);

        foreach ($durationMatches[1] as $milliseconds) {
            $this->assertLessThanOrEqual(500, (float) $milliseconds);
        }

        $this->assertMatchesRegularExpression('/@media\s*\(prefers-reduced-motion:\s*reduce\)\s*\{\s*[^{}]+\{[^{}]*\}\s*\}\s*$/', $trimmedCss);

        $reducedStart = strpos($trimmedCss, '@media (prefers-reduced-motion: reduce)');
        $this->assertIsInt($reducedStart);
        $reduced = substr($trimmedCss, $reducedStart);
        $this->assertStringContainsString('animation: none;', $reduced);
        $this->assertStringContainsString('transition: none;', $reduced);

        foreach ([
            '@media (min-width: 1024px)',
            '@media (max-width: 899px)',
            '@media (max-width: 520px)',
            '@media (max-width: 480px)',
            'content: attr(data-label);',
            'position: sticky;',
            'top: 84px;',
            '216px minmax(0, 1fr)',
            'aspect-ratio: 1 / 1;',
            'object-fit: cover;',
            'calc(100vw - 24px)',
        ] as $required) {
            $this->assertStringContainsString($required, $trimmedCss, 'CSS wajib memuat: '.$required);
        }

        foreach ([
            '!important',
            'overflow-x',
            'backdrop-filter',
            'infinite',
            'transition: all',
            '@import',
            'url(',
            '@font-face',
            '@media print',
            'rgb(',
            'hsl(',
            '.stock-',
        ] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $trimmedCss, 'CSS memuat larangan: '.$forbidden);
        }

        $this->assertStringNotContainsString('#', $trimmedCss);
        $this->assertDoesNotMatchRegularExpression('/#[0-9A-Fa-f]{3,8}\b/', $trimmedCss);

        preg_match_all('/rgba?\(([^)]*)\)/', $trimmedCss, $colorMatches);
        $this->assertNotEmpty($colorMatches[1]);

        foreach ($colorMatches[1] as $colorArguments) {
            $this->assertStringStartsWith('27, 27, 27,', trim($colorArguments));
        }

        $cssWithoutKeyframes = preg_replace('/@keyframes\s+[^{}]+\{(?:[^{}]|\{[^{}]*\})*\}/s', '', $trimmedCss);
        $this->assertIsString($cssWithoutKeyframes);

        preg_match_all('/([^{}]+)\{/', $cssWithoutKeyframes, $selectorMatches);
        $checkedSelectors = 0;

        foreach ($selectorMatches[1] as $selectorList) {
            $selectorList = trim($selectorList);

            if ($selectorList === '' || $selectorList[0] === '@') {
                continue;
            }

            foreach (explode(',', $selectorList) as $selector) {
                $selector = trim($selector);

                if ($selector === '') {
                    continue;
                }

                if (strpos($selector, '}') !== false) {
                    $selector = trim(substr($selector, strrpos($selector, '}') + 1));
                }

                if ($selector === '') {
                    continue;
                }

                $this->assertStringStartsWith('.pform-', $selector, 'Selector non-pform tidak diizinkan: '.$selector);
                $checkedSelectors++;
            }
        }

        $this->assertGreaterThan(100, $checkedSelectors);
        $this->assertStringNotContainsString('.stock-', $js);
        $this->assertStringNotContainsString('admin.partials.errors', $view);
        $this->assertStringNotContainsString('.stock-', $view);
    }
}
