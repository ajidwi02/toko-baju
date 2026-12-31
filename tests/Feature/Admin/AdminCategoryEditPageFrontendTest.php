<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminCategoryEditPageFrontendTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => UserRole::ADMIN]);
    }

    public function test_edit_page_loads_only_category_edit_assets()
    {
        $admin = $this->admin();
        $category = Category::factory()->create([
            'name' => 'Kaos Polos',
            'slug' => 'kaos-polos',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.categories.edit', $category))
            ->assertOk()
            ->assertSee('css/admin-category-edit.css', false)
            ->assertDontSee('css/admin-categories.css', false)
            ->assertDontSee('js/admin-categories.js', false)
            ->assertDontSee('css/admin-products.css', false)
            ->assertDontSee('js/admin-products.js', false)
            ->assertDontSee('css/admin-product-edit.css', false)
            ->assertDontSee('js/admin-product-edit.js', false)
            ->assertDontSee('js/admin-category-edit.js', false)
            ->assertDontSee('js/retro.js', false)
            ->assertDontSee('@vite', false)
            ->assertDontSee('cdn.jsdelivr', false)
            ->assertDontSee('cdnjs', false)
            ->assertDontSee('unpkg', false);

        $this->actingAs($admin)
            ->get(route('admin.categories.index'))
            ->assertOk()
            ->assertDontSee('css/admin-category-edit.css', false);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('css/admin-category-edit.css', false);
    }

    public function test_category_edit_css_exists_and_follows_contract()
    {
        $cssPath = public_path('css/admin-category-edit.css');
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
            'kedit-card-in',
            'kedit-field-in',
            'kedit-head-in',
            'kedit-preview-in',
            'kedit-rule-in',
            'kedit-sheet-in',
            'kedit-stamp-in',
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
            'grid-template-columns: minmax(260px, 340px) minmax(0, 1fr)',
            'position: sticky',
            'overflow-wrap: anywhere',
            'min-height: 44px',
            '.kedit-preview::before',
            '.kedit-sheet::before',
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

                $this->assertStringStartsWith('.kedit-', $selector, 'Selector non-kedit tidak diizinkan: '.$selector);
                $checkedSelectors++;
            }
        }

        $this->assertGreaterThan(30, $checkedSelectors);

        foreach (['.indeks-', '.pform-', '.stock-', '.cat-strip'] as $foreignPrefix) {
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

        $this->assertContains('.kedit-page .kedit-sheet', $motionDisabledSelectors);
    }

    public function test_edit_page_renders_identity_preview_card_and_form_contract()
    {
        $category = Category::factory()->create([
            'name' => 'Aksesoris',
            'slug' => 'aksesoris',
            'description' => 'Pelengkap gaya harian.',
        ]);

        $response = $this->actingAs($this->admin())
            ->get(route('admin.categories.edit', $category));

        $response->assertOk()
            ->assertSee('Buku Indeks Toko')
            ->assertSee('Edit Kategori')
            ->assertSee('Revisi Indeks')
            ->assertSee('Kembali ke Indeks')
            ->assertSee('Kartu Tersimpan')
            ->assertSee('Kartu Indeks Saat Ini')
            ->assertSee('Kartu #'.str_pad((string) $category->id, 3, '0', STR_PAD_LEFT))
            ->assertSee('Tersimpan')
            ->assertSee('Aksesoris')
            ->assertSee('aksesoris')
            ->assertSee('Pelengkap gaya harian.')
            ->assertSee('Slug saat ini')
            ->assertSee('Slug dibuat ulang otomatis jika nama diubah.')
            ->assertSee('Nama Kategori')
            ->assertSee('Deskripsi (opsional)')
            ->assertSee('Simpan Perubahan')
            ->assertSee('Batal')
            ->assertSee('action="'.route('admin.categories.update', $category).'"', false)
            ->assertSee('method="POST"', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="name"', false)
            ->assertSee('value="Aksesoris"', false)
            ->assertSee('required', false)
            ->assertSee('maxlength="100"', false)
            ->assertSee('name="description"', false)
            ->assertSee('href="'.route('admin.categories.index').'"', false)
            ->assertSee('aria-labelledby="kedit-preview-title"', false)
            ->assertSee('aria-labelledby="kedit-form-title"', false)
            ->assertDontSee('bg-red-50', false)
            ->assertDontSee('Periksa kembali input Anda:');
    }

    public function test_edit_page_has_no_delete_action_or_dialog()
    {
        $category = Category::factory()->create([
            'name' => 'Kaos Polos',
            'slug' => 'kaos-polos',
        ]);

        Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Kaos Contoh',
            'slug' => 'kaos-contoh',
        ]);

        $response = $this->actingAs($this->admin())
            ->get(route('admin.categories.edit', $category));

        $response->assertOk();
        $html = $response->getContent();

        $this->assertSame(
            1,
            substr_count($html, 'action="'.route('admin.categories.update', $category).'"')
        );

        $response->assertDontSee('name="_method" value="DELETE"', false)
            ->assertDontSee('<dialog', false)
            ->assertDontSee('onsubmit', false)
            ->assertDontSee('confirm(', false)
            ->assertDontSee('Hapus', false)
            ->assertDontSee('admin.categories.destroy', false);
    }

    public function test_edit_page_shows_validation_errors_and_old_input()
    {
        $admin = $this->admin();
        $category = Category::factory()->create([
            'name' => 'Kaos Polos',
            'slug' => 'kaos-polos',
            'description' => 'Lama.',
        ]);

        $invalid = $this->actingAs($admin)
            ->from(route('admin.categories.edit', $category))
            ->put(route('admin.categories.update', $category), [
                'name' => '',
                'description' => 'Draf baru.',
            ]);

        $invalid->assertRedirect(route('admin.categories.edit', $category));
        $invalid->assertSessionHasErrors('name');

        $response = $this->actingAs($admin)->get(route('admin.categories.edit', $category));
        $response->assertOk()
            ->assertSee('class="kedit-alert"', false)
            ->assertSee('role="alert"', false)
            ->assertSee('Periksa kembali isian berikut:')
            ->assertSee('value=""', false)
            ->assertSee('>Draf baru.</textarea>', false)
            ->assertSee('Kaos Polos')
            ->assertSee('Lama.')
            ->assertDontSee('Periksa kembali input Anda:');

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Kaos Polos',
            'slug' => 'kaos-polos',
            'description' => 'Lama.',
        ]);

        $longName = str_repeat('a', 101);
        $tooLong = $this->actingAs($admin)
            ->from(route('admin.categories.edit', $category))
            ->put(route('admin.categories.update', $category), [
                'name' => $longName,
                'description' => 'Draf panjang.',
            ]);

        $tooLong->assertRedirect(route('admin.categories.edit', $category));
        $tooLong->assertSessionHasErrors('name');

        $longResponse = $this->actingAs($admin)->get(route('admin.categories.edit', $category));
        $longResponse->assertOk()
            ->assertSee('class="kedit-alert"', false)
            ->assertSee('Periksa kembali isian berikut:')
            ->assertSee('value="'.$longName.'"', false)
            ->assertSee('>Draf panjang.</textarea>', false)
            ->assertSee('Kaos Polos')
            ->assertDontSee('Periksa kembali input Anda:');

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Kaos Polos',
            'slug' => 'kaos-polos',
            'description' => 'Lama.',
        ]);

        $arrayInput = $this->actingAs($admin)
            ->from(route('admin.categories.edit', $category))
            ->put(route('admin.categories.update', $category), [
                'name' => ['tidak valid'],
                'description' => ['tidak valid'],
            ]);

        $arrayInput->assertRedirect(route('admin.categories.edit', $category));
        $arrayInput->assertSessionHasErrors(['name', 'description']);

        $arrayResponse = $this->actingAs($admin)->get(route('admin.categories.edit', $category));
        $arrayResponse->assertOk()
            ->assertSee('class="kedit-alert"', false)
            ->assertSee('Periksa kembali isian berikut:')
            ->assertSee('value=""', false)
            ->assertSee('aria-describedby="kedit-description-help"></textarea>', false)
            ->assertSee('Kaos Polos')
            ->assertSee('Lama.')
            ->assertDontSee('Periksa kembali input Anda:');
    }

    public function test_edit_page_escapes_values_and_handles_empty_description()
    {
        $admin = $this->admin();
        $category = Category::factory()->create([
            'name' => 'Kaos <b>Spesial</b> & "Co"',
            'slug' => 'kaos-spesial-co',
            'description' => '<script>alert(1)</script> Catatan panjang',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.categories.edit', $category));

        $response->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<b>Spesial</b>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertSee('&lt;b&gt;Spesial&lt;/b&gt;', false)
            ->assertSee('&quot;Co&quot;', false);

        foreach ([null, '   '] as $index => $description) {
            $empty = Category::factory()->create([
                'name' => 'Tanpa Deskripsi '.$index,
                'slug' => 'tanpa-deskripsi-'.$index,
                'description' => $description,
            ]);

            $this->actingAs($admin)
                ->get(route('admin.categories.edit', $empty))
                ->assertOk()
                ->assertSee('Belum ada deskripsi.');
        }

        $longDescription = str_repeat('Catatan panjang ', 12).'AKHIR-DESKRIPSI';
        $long = Category::factory()->create([
            'name' => 'Deskripsi Panjang',
            'slug' => 'deskripsi-panjang',
            'description' => $longDescription,
        ]);

        $limited = Str::limit($longDescription, 140);
        $this->assertNotSame($longDescription, $limited);

        $this->actingAs($admin)
            ->get(route('admin.categories.edit', $long))
            ->assertOk()
            ->assertSee(e($limited), false)
            ->assertSee(e($longDescription), false);
    }
}
