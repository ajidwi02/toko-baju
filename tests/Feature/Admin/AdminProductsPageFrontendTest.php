<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminProductsPageFrontendTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => UserRole::ADMIN]);
    }

    public function test_admin_products_index_loads_dedicated_assets_only_on_this_page()
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('css/base.css')
            ->assertSee('css/admin.css')
            ->assertSee('css/admin-products.css')
            ->assertSee('js/admin-products.js')
            ->assertDontSee('@vite', false)
            ->assertDontSee('css/orders.css')
            ->assertDontSee('js/retro.js');

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('css/admin.css')
            ->assertDontSee('css/admin-products.css')
            ->assertDontSee('js/admin-products.js');
    }

    public function test_admin_products_assets_exist_and_javascript_is_es5_safe()
    {
        $cssPath = public_path('css/admin-products.css');
        $jsPath = public_path('js/admin-products.js');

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
        $this->assertStringNotContainsString('innerHTML', $js);
        $this->assertDoesNotMatchRegularExpression('/console\./', $js);
        $this->assertStringNotContainsString('requestSubmit', $js);
        $this->assertStringContainsString('showModal', $js);
        $this->assertStringContainsString("removeAttribute('onsubmit')", $js);
        $this->assertStringContainsString('textContent', $js);
        $this->assertStringContainsString('.submit()', $js);
    }

    public function test_admin_products_index_renders_ledger_search_and_empty_state()
    {
        $category = Category::factory()->create();

        Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Alpha Shirt',
            'slug' => 'alpha-shirt',
            'is_active' => true,
        ]);
        Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Beta Pants',
            'slug' => 'beta-pants',
            'is_active' => false,
        ]);

        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('stock-ledger', false)
            ->assertSee('Cari nama produk...')
            ->assertSee('Tambah Produk')
            ->assertSee('stock-delete-form', false)
            ->assertSee('Edit')
            ->assertSee('Hapus')
            ->assertSee('Aktif')
            ->assertSee('Nonaktif')
            ->assertDontSee('text-gray')
            ->assertDontSee('bg-white')
            ->assertDontSee('rounded-md')
            ->assertDontSee('min-w-full');

        $this->actingAs($admin)
            ->get(route('admin.products.index', ['q' => 'Alpha']))
            ->assertOk()
            ->assertSee('Alpha Shirt')
            ->assertDontSee('Beta Pants')
            ->assertSee('Reset')
            ->assertSee('value="Alpha"', false);

        $this->actingAs($admin)
            ->get(route('admin.products.index', ['q' => 'tidak-ada']))
            ->assertOk()
            ->assertSee('stock-empty', false)
            ->assertSee('Tidak ada produk yang cocok.')
            ->assertSee('Hapus pencarian');
    }

    public function test_admin_products_index_renders_primary_image_and_initials_fallback()
    {
        $category = Category::factory()->create();

        $withImage = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Kaos Utama',
            'slug' => 'kaos-utama',
        ]);
        ProductImage::factory()->create([
            'product_id' => $withImage->id,
            'image_path' => 'products/primary.jpg',
            'is_primary' => true,
        ]);
        ProductImage::factory()->create([
            'product_id' => $withImage->id,
            'image_path' => 'products/secondary.jpg',
            'is_primary' => false,
        ]);

        Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Sepatu Lari',
            'slug' => 'sepatu-lari',
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee(Storage::url('products/primary.jpg'), false)
            ->assertSee('alt="Foto Kaos Utama"', false)
            ->assertSee('width="56"', false)
            ->assertSee('height="56"', false)
            ->assertSee('loading="lazy"', false)
            ->assertSee('stock-thumb--fallback', false)
            ->assertSee('>SE</span>', false)
            ->assertDontSee(Storage::url('products/secondary.jpg'), false);
    }

    public function test_admin_products_index_uses_custom_pagination_with_query_string()
    {
        $category = Category::factory()->create();

        for ($i = 1; $i <= 11; $i++) {
            Product::factory()->create([
                'category_id' => $category->id,
                'name' => 'Produk Uji '.$i,
                'slug' => 'produk-uji-'.$i,
            ]);
        }

        $admin = $this->admin();

        $firstPage = $this->actingAs($admin)
            ->get(route('admin.products.index', ['q' => 'Produk']));

        $firstPage->assertOk()
            ->assertSee('class="stock-pager"', false)
            ->assertSee('Halaman 1 dari 2')
            ->assertSee('q=Produk', false)
            ->assertSee('page=2', false)
            ->assertSee('rel="next"', false)
            ->assertDontSee('text-gray-');

        $this->assertSame(10, substr_count($firstPage->getContent(), 'class="stock-row"'));

        $secondPage = $this->actingAs($admin)
            ->get(route('admin.products.index', ['q' => 'Produk', 'page' => 2]));

        $secondPage->assertOk()
            ->assertSee('Halaman 2 dari 2')
            ->assertSee('aria-current="page"', false)
            ->assertSee('q=Produk', false)
            ->assertDontSee('rel="next"', false);

        $this->assertSame(1, substr_count($secondPage->getContent(), 'class="stock-row"'));
    }

    public function test_admin_products_index_renders_custom_delete_dialog_and_native_fallback()
    {
        Product::factory()->create([
            'name' => 'Kaos Stok',
            'slug' => 'kaos-stok',
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('id="stock-delete-dialog"', false)
            ->assertSee('data-stock-dialog-confirm', false)
            ->assertSee('data-stock-dialog-cancel', false)
            ->assertSee('data-stock-dialog-name', false)
            ->assertSee('data-product-name="Kaos Stok"', false)
            ->assertSee('onsubmit="return confirm(\'Hapus produk ini?\');"', false)
            ->assertSee('name="_method" value="DELETE"', false)
            ->assertSee('name="_token"', false);

        $view = file_get_contents(resource_path('views/admin/products/index.blade.php'));

        $this->assertIsString($view);
        $this->assertStringNotContainsString('admin.partials.errors', $view);
        $this->assertStringNotContainsString('$products->links()', $view);
    }

    public function test_admin_products_css_contract_and_markup_avoid_tailwind_and_forbidden_features()
    {
        $cssPath = public_path('css/admin-products.css');
        $viewPath = resource_path('views/admin/products/index.blade.php');

        $css = file_get_contents($cssPath);
        $view = file_get_contents($viewPath);

        $this->assertIsString($css);
        $this->assertIsString($view);

        $css = preg_replace('/\/\*.*?\*\//s', '', $css);
        $this->assertIsString($css);

        $this->assertSame(substr_count($css, '{'), substr_count($css, '}'));
        $this->assertSame(1, substr_count($css, 'prefers-reduced-motion'));

        preg_match_all('/@keyframes\s+([a-z-]+)\s*\{/', $css, $keyframeMatches);
        $this->assertCount(7, $keyframeMatches[1]);

        $expectedKeyframes = [
            'stock-backdrop-in',
            'stock-dialog-in',
            'stock-head-in',
            'stock-row-in',
            'stock-rule-in',
            'stock-sheet-in',
            'stock-stamp-in',
        ];
        sort($expectedKeyframes);
        sort($keyframeMatches[1]);
        $this->assertSame($expectedKeyframes, $keyframeMatches[1]);

        foreach ([
            '@import',
            '!important',
            'overflow-x',
            'backdrop-filter',
            'infinite',
            '@media print',
            '@font-face',
            'url(',
        ] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $css, 'CSS memuat larangan: '.$forbidden);
        }

        $this->assertDoesNotMatchRegularExpression('/#[0-9A-Fa-f]{3,8}\b/', $css);

        foreach ([
            '@media (min-width: 900px)',
            '@media (max-width: 899px)',
            '@media (max-width: 520px)',
            '@media (max-width: 480px)',
        ] as $breakpoint) {
            $this->assertStringContainsString($breakpoint, $css);
        }

        $motionStart = strpos($css, '@media (prefers-reduced-motion: reduce)');
        $this->assertIsInt($motionStart);

        $lastMedia = strrpos($css, '@media');
        $this->assertSame($motionStart, $lastMedia);

        $reduced = substr($css, $motionStart);
        $this->assertStringContainsString('animation: none;', $reduced);
        $this->assertStringContainsString('transition: none;', $reduced);

        $this->assertStringContainsString('.stock-table td[data-label]::before', $css);
        $this->assertStringContainsString('content: attr(data-label);', $css);

        preg_match_all('/([^{}]+)\{/', $css, $selectorMatches);
        $checkedSelectors = 0;

        foreach ($selectorMatches[1] as $selectorList) {
            $selectorList = trim($selectorList);

            if ($selectorList === '' || $selectorList[0] === '@' || preg_match('/^(from|to|[\d.]+%)$/', $selectorList)) {
                continue;
            }

            foreach (explode(',', $selectorList) as $selector) {
                $selector = trim($selector);

                $this->assertStringStartsWith('.stock-', $selector, 'Selector non-stock tidak diizinkan: '.$selector);
                $checkedSelectors++;
            }
        }

        $this->assertGreaterThan(50, $checkedSelectors);

        $this->actingAs($this->admin())
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertDontSee('text-gray')
            ->assertDontSee('class="flex ', false)
            ->assertDontSee('bg-white')
            ->assertDontSee('@vite', false);

        $this->assertStringNotContainsString('admin.partials.errors', $view);
        $this->assertStringNotContainsString('$products->links()', $view);
    }
}
