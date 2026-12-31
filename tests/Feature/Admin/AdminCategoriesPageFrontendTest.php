<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCategoriesPageFrontendTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => UserRole::ADMIN]);
    }

    public function test_index_page_loads_only_category_index_assets()
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.categories.index'))
            ->assertOk()
            ->assertSee('css/admin-categories.css', false)
            ->assertSee('js/admin-categories.js', false)
            ->assertDontSee('css/admin-products.css', false)
            ->assertDontSee('js/admin-products.js', false)
            ->assertDontSee('css/admin-product-edit.css', false)
            ->assertDontSee('js/admin-product-edit.js', false)
            ->assertDontSee('js/retro.js', false)
            ->assertDontSee('@vite', false)
            ->assertDontSee('cdn.jsdelivr', false)
            ->assertDontSee('cdnjs', false)
            ->assertDontSee('unpkg', false);

        $this->actingAs($admin)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertDontSee('css/admin-categories.css', false)
            ->assertDontSee('js/admin-categories.js', false);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('css/admin-categories.css', false)
            ->assertDontSee('js/admin-categories.js', false);
    }

    public function test_category_assets_exist_and_script_is_es5()
    {
        $cssPath = public_path('css/admin-categories.css');
        $jsPath = public_path('js/admin-categories.js');

        $this->assertFileExists($cssPath);
        $this->assertFileExists($jsPath);

        $css = file_get_contents($cssPath);
        $js = file_get_contents($jsPath);

        $this->assertIsString($css);
        $this->assertIsString($js);
        $this->assertNotSame('', trim($css));
        $this->assertNotSame('', trim($js));

        $this->assertStringNotContainsString('=>', $js);
        $this->assertDoesNotMatchRegularExpression('/\b(?:const|let|class|async|await)\s+/', $js);
        $this->assertStringNotContainsString('`', $js);
        $this->assertDoesNotMatchRegularExpression('/\bfetch\s*\(/', $js);
        $this->assertStringNotContainsString('XMLHttpRequest', $js);
        $this->assertStringNotContainsString('.innerHTML', $js);
        $this->assertDoesNotMatchRegularExpression('/console\./', $js);
        $this->assertStringNotContainsString('requestSubmit', $js);

        $this->assertStringContainsString('indeks-delete-dialog', $js);
        $this->assertStringContainsString('indeks-delete-form', $js);
        $this->assertStringContainsString('showModal', $js);
        $this->assertStringContainsString("removeAttribute('onsubmit')", $js);
        $this->assertStringContainsString('.submit()', $js);

        $this->assertStringContainsString('.indeks-', $css);
    }

    public function test_category_css_contract_responsive_and_forbidden()
    {
        $cssPath = public_path('css/admin-categories.css');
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
            'indeks-backdrop-in',
            'indeks-card-in',
            'indeks-dialog-in',
            'indeks-head-in',
            'indeks-pager-in',
            'indeks-rule-in',
            'indeks-stamp-in',
        ];
        sort($expectedKeyframes);
        sort($keyframeNames);
        $this->assertSame($expectedKeyframes, $keyframeNames);

        preg_match_all('/\b(\d+(?:\.\d+)?)ms\b/', $css, $durations);
        $this->assertNotEmpty($durations[1]);

        foreach ($durations[1] as $duration) {
            $this->assertLessThanOrEqual(500, (float) $duration);
        }

        $this->assertStringContainsString('grid-template-columns: repeat(2, minmax(0, 1fr))', $css);

        foreach ([
            '@media (min-width: 760px)',
            '@media (min-width: 1024px)',
            '@media (max-width: 520px)',
            '@media (max-width: 480px)',
        ] as $breakpoint) {
            $this->assertStringContainsString($breakpoint, $css);
        }

        $this->assertStringContainsString('.indeks-dialog[open]', $css);
        $this->assertStringContainsString('.indeks-dialog::backdrop', $css);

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

                $this->assertStringStartsWith('.indeks-', $selector, 'Selector non-indeks tidak diizinkan: '.$selector);
                $checkedSelectors++;
            }
        }

        $this->assertGreaterThan(50, $checkedSelectors);

        foreach (['.stock-', '.pform-', '.cat-strip'] as $foreignPrefix) {
            $this->assertStringNotContainsString($foreignPrefix, $css);
        }

        $this->assertMatchesRegularExpression(
            '/@media\s*\(prefers-reduced-motion:\s*reduce\)\s*\{\s*(?:[^{}]+\{[^{}]*\}\s*)+\}\s*$/',
            $css
        );

        $this->assertMatchesRegularExpression(
            '/\.indeks-empty\s+\.indeks-empty__text\s*\{[^}]*max-width:\s*46ch;/',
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

        $this->assertContains('.indeks-card', $motionDisabledSelectors);
    }

    public function test_index_shows_identity_cards_and_category_data()
    {
        $aksesori = Category::factory()->create([
            'name' => 'Aksesori',
            'slug' => 'aksesori',
            'description' => 'Pelengkap gaya.',
        ]);

        $kaosPolos = Category::factory()->create([
            'name' => 'Kaos Polos',
            'slug' => 'kaos-polos',
            'description' => null,
        ]);

        Product::factory()->create([
            'category_id' => $kaosPolos->id,
            'name' => 'Kaos Aktif Satu',
            'slug' => 'kaos-aktif-satu',
            'is_active' => true,
        ]);
        Product::factory()->create([
            'category_id' => $kaosPolos->id,
            'name' => 'Kaos Aktif Dua',
            'slug' => 'kaos-aktif-dua',
            'is_active' => true,
        ]);
        $deletedProduct = Product::factory()->create([
            'category_id' => $kaosPolos->id,
            'name' => 'Kaos Terhapus',
            'slug' => 'kaos-terhapus',
            'is_active' => true,
        ]);
        $deletedProduct->delete();

        $response = $this->actingAs($this->admin())
            ->get(route('admin.categories.index'));

        $response->assertOk()
            ->assertSee('Buku Indeks Toko')
            ->assertSee('Indeks Kategori')
            ->assertSee('Tambah Kategori')
            ->assertSee('Kartu Kategori')
            ->assertSee('Daftar Indeks')
            ->assertSee('Jumlah produk')
            ->assertSee('Kartu #'.str_pad((string) $aksesori->id, 3, '0', STR_PAD_LEFT))
            ->assertSee('Kartu #'.str_pad((string) $kaosPolos->id, 3, '0', STR_PAD_LEFT))
            ->assertSee('Aksesori')
            ->assertSee('aksesori')
            ->assertSee('Pelengkap gaya.')
            ->assertSee('Kaos Polos')
            ->assertSee('kaos-polos')
            ->assertSee('Belum ada deskripsi.')
            ->assertSee('Edit')
            ->assertSee('Hapus')
            ->assertSee(route('admin.categories.edit', $aksesori), false)
            ->assertSee(route('admin.categories.destroy', $aksesori), false)
            ->assertSee('name="_method" value="DELETE"', false)
            ->assertSee('name="_token"', false)
            ->assertSeeInOrder([
                'class="indeks-card__name">Aksesori',
                'class="indeks-card__name">Kaos Polos',
            ], false)
            ->assertViewHas('categories', function ($categories) use ($kaosPolos) {
                if ($categories->total() !== 2) {
                    return false;
                }

                foreach ($categories->items() as $category) {
                    if ((int) $category->id === (int) $kaosPolos->id) {
                        return (int) $category->products_count === 2;
                    }
                }

                return false;
            });

        $this->assertSame(2, substr_count($response->getContent(), 'class="indeks-card"'));
    }

    public function test_index_empty_state_and_out_of_range_page()
    {
        $admin = $this->admin();

        $empty = $this->actingAs($admin)
            ->get(route('admin.categories.index'));

        $empty->assertOk()
            ->assertSee('Lemari Indeks Kosong')
            ->assertSee('Belum ada kategori.')
            ->assertSee('Tambahkan kategori pertama agar produk toko bisa dikelompokkan.')
            ->assertSee('Tambah Kategori')
            ->assertSee('href="'.route('admin.categories.create').'"', false)
            ->assertDontSee('indeks-grid', false)
            ->assertDontSee('indeks-drawer', false)
            ->assertDontSee('indeks-pager', false);

        for ($i = 1; $i <= 11; $i++) {
            $number = str_pad((string) $i, 2, '0', STR_PAD_LEFT);

            Category::factory()->create([
                'name' => 'Kategori '.$number,
                'slug' => 'kategori-'.$number,
            ]);
        }

        $outOfRange = $this->actingAs($admin)
            ->get(route('admin.categories.index', ['page' => 99]));

        $outOfRange->assertOk()
            ->assertSee('Halaman Kosong')
            ->assertSee('Halaman ini tidak berisi kategori.')
            ->assertSee('Kembali ke halaman pertama untuk melihat kartu kategori yang tersedia.')
            ->assertSee('Ke halaman pertama')
            ->assertSee('href="'.route('admin.categories.index').'"', false)
            ->assertDontSee('Belum ada kategori.')
            ->assertDontSee('Kartu #')
            ->assertDontSee('class="indeks-card"', false)
            ->assertDontSee('indeks-grid', false)
            ->assertDontSee('indeks-drawer', false)
            ->assertDontSee('indeks-pager', false);
    }

    public function test_index_escapes_category_fields_and_limits_description()
    {
        $description = '<script>alert(1)</script> '.str_repeat('catatan ', 30).'AKHIR-DESKRIPSI';

        Category::factory()->create([
            'name' => 'Kaos <b>Spesial</b> & "Co"',
            'slug' => 'kaos-spesial-co',
            'description' => $description,
        ]);

        $response = $this->actingAs($this->admin())
            ->get(route('admin.categories.index'));

        $response->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<b>Spesial</b>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertSee('&lt;b&gt;Spesial&lt;/b&gt;', false)
            ->assertSee('data-category-name="Kaos &lt;b&gt;Spesial&lt;/b&gt; &amp; &quot;Co&quot;"', false)
            ->assertSee('&quot;Co&quot;', false)
            ->assertSee('...')
            ->assertDontSee('AKHIR-DESKRIPSI', false);

        $this->assertStringContainsString('AKHIR-DESKRIPSI', $description);
    }

    public function test_index_renders_custom_pagination_with_category_copy()
    {
        for ($i = 1; $i <= 12; $i++) {
            $number = str_pad((string) $i, 2, '0', STR_PAD_LEFT);

            Category::factory()->create([
                'name' => 'Kategori '.$number,
                'slug' => 'kategori-'.$number,
            ]);
        }

        $admin = $this->admin();

        $firstPage = $this->actingAs($admin)
            ->get(route('admin.categories.index'));

        $firstPage->assertOk()
            ->assertSee('Halaman 1 dari 2')
            ->assertSee('12 kategori')
            ->assertSee('Berikutnya')
            ->assertSee('aria-current="page"', false)
            ->assertSee('?page=2', false)
            ->assertSee('rel="next"', false)
            ->assertDontSee('stock-pager');

        $this->assertSame(10, substr_count($firstPage->getContent(), 'class="indeks-card"'));

        $secondPage = $this->actingAs($admin)
            ->get(route('admin.categories.index', ['page' => 2]));

        $secondPage->assertOk()
            ->assertSee('Halaman 2 dari 2')
            ->assertSee('Halaman sebelumnya', false)
            ->assertSee('?page=1', false)
            ->assertSee('Sebelumnya')
            ->assertSee('Berikutnya')
            ->assertSee('class="indeks-pager__link is-disabled" aria-disabled="true">Berikutnya', false)
            ->assertDontSee('rel="next"', false)
            ->assertDontSee('stock-pager');

        $this->assertSame(2, substr_count($secondPage->getContent(), 'class="indeks-card"'));
    }

    public function test_index_has_retro_delete_dialog_and_native_fallback()
    {
        Category::factory()->create([
            'name' => 'Kaos Dialog',
            'slug' => 'kaos-dialog',
        ]);

        $response = $this->actingAs($this->admin())
            ->get(route('admin.categories.index'));

        $response->assertOk();
        $html = $response->getContent();

        $this->assertSame(1, substr_count($html, 'id="indeks-delete-dialog"'));
        $this->assertSame(1, substr_count($html, 'class="indeks-delete-form"'));
        $this->assertSame(1, substr_count($html, "onsubmit=\"return confirm('Hapus kategori ini?');\""));
        $this->assertSame(1, substr_count($html, 'confirm('));

        $response->assertSee('class="indeks-dialog"', false)
            ->assertSee('aria-labelledby="indeks-delete-title"', false)
            ->assertSee('form method="dialog"', false)
            ->assertSee('data-indeks-dialog-name', false)
            ->assertSee('data-indeks-dialog-confirm', false)
            ->assertSee('data-indeks-dialog-cancel', false)
            ->assertSee('Batal')
            ->assertSee('Ya, hapus')
            ->assertSee('class="indeks-delete-form"', false)
            ->assertSee('data-category-name="Kaos Dialog"', false)
            ->assertSee("onsubmit=\"return confirm('Hapus kategori ini?');\"", false);
    }

    public function test_index_displays_flash_after_delete_success_and_protected_error()
    {
        $admin = $this->admin();

        $protected = Category::factory()->create([
            'name' => 'Kategori Terlindungi',
            'slug' => 'kategori-terlindungi',
        ]);
        Product::factory()->create([
            'category_id' => $protected->id,
            'name' => 'Produk Penahan',
            'slug' => 'produk-penahan',
        ]);

        $deletable = Category::factory()->create([
            'name' => 'Kategori Kosong',
            'slug' => 'kategori-kosong',
        ]);

        $protectedResponse = $this->actingAs($admin)
            ->followingRedirects()
            ->delete(route('admin.categories.destroy', $protected));

        $protectedResponse->assertOk()
            ->assertSee('class="notice notice--error"', false)
            ->assertSee('Kategori tidak bisa dihapus karena masih memiliki produk (termasuk produk yang sudah dihapus).');

        $this->assertDatabaseHas('categories', ['id' => $protected->id]);

        $successResponse = $this->actingAs($admin)
            ->followingRedirects()
            ->delete(route('admin.categories.destroy', $deletable));

        $successResponse->assertOk()
            ->assertSee('class="notice notice--success"', false)
            ->assertSee('Kategori berhasil dihapus.');

        $this->assertDatabaseMissing('categories', ['id' => $deletable->id]);
    }
}
