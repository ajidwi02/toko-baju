<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminCategoryCreatePageFrontendTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => UserRole::ADMIN]);
    }

    public function test_create_page_loads_only_category_create_assets()
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.categories.create'))
            ->assertOk()
            ->assertSee('css/admin-category-create.css', false)
            ->assertSee('Buku Indeks Toko')
            ->assertSee('Tambah Kategori')
            ->assertSee('Kartu Indeks Baru')
            ->assertDontSee('css/admin-category-edit.css', false)
            ->assertDontSee('css/admin-categories.css', false)
            ->assertDontSee('css/admin-products.css', false)
            ->assertDontSee('css/admin-product-edit.css', false)
            ->assertDontSee('js/admin-categories.js', false)
            ->assertDontSee('js/admin-products.js', false)
            ->assertDontSee('js/admin-product-edit.js', false)
            ->assertDontSee('js/retro.js', false)
            ->assertDontSee('@vite', false)
            ->assertDontSee('cdn.jsdelivr', false)
            ->assertDontSee('cdnjs', false)
            ->assertDontSee('unpkg', false);

        $category = Category::factory()->create();

        $this->actingAs($admin)
            ->get(route('admin.categories.index'))
            ->assertOk()
            ->assertDontSee('css/admin-category-create.css', false);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('css/admin-category-create.css', false);

        $this->actingAs($admin)
            ->get(route('admin.categories.edit', $category))
            ->assertOk()
            ->assertDontSee('css/admin-category-create.css', false);
    }

    public function test_category_create_css_exists_and_follows_contract()
    {
        $cssPath = public_path('css/admin-category-create.css');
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
            'knew-card-in',
            'knew-field-in',
            'knew-head-in',
            'knew-preview-in',
            'knew-rule-in',
            'knew-sheet-in',
            'knew-stamp-in',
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
            'grid-template-areas: "preview sheet"',
            'position: sticky',
            'top: 84px',
            'overflow-wrap: anywhere',
            'min-height: 44px',
            '.knew-preview::before',
            '.knew-sheet::before',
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

                $this->assertStringStartsWith('.knew-', $selector, 'Selector non-knew tidak diizinkan: '.$selector);
                $checkedSelectors++;
            }
        }

        $this->assertGreaterThan(30, $checkedSelectors);

        foreach (['.indeks-', '.kedit-', '.pform-', '.stock-', '.cat-strip'] as $foreignPrefix) {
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

        $this->assertContains('.knew-page .knew-sheet', $motionDisabledSelectors);
    }

    public function test_create_page_renders_new_index_card_and_form_contract()
    {
        $response = $this->actingAs($this->admin())
            ->get(route('admin.categories.create'));

        $response->assertOk()
            ->assertSee('Buku Indeks Toko')
            ->assertSee('Tambah Kategori')
            ->assertSee('Kartu Baru')
            ->assertSee('Entri belum tersimpan')
            ->assertSee('Entri Baru')
            ->assertSee('Kembali ke Indeks')
            ->assertSee('Lembar Entri Baru')
            ->assertSee('Data Kategori Baru')
            ->assertSee('Slug')
            ->assertSee('Dibuat otomatis dari nama saat disimpan.')
            ->assertSee('Slug dibuat otomatis dari nama dan dijaga unik saat disimpan.')
            ->assertSee('Pratinjau Kartu')
            ->assertSee('Kartu Indeks Baru')
            ->assertSee('Draf')
            ->assertSee('Nama kategori')
            ->assertSee('Nama kategori baru')
            ->assertSee('Dibuat otomatis saat disimpan.')
            ->assertSee('Deskripsi')
            ->assertSee('Belum ada deskripsi.')
            ->assertSee('Nomor kartu resmi diberikan setelah kategori disimpan.')
            ->assertSee('Nama Kategori')
            ->assertSee('Wajib diisi, maksimal 100 karakter.')
            ->assertSee('Deskripsi (opsional)')
            ->assertSee('Boleh dikosongkan. Deskripsi tampil di kartu kategori setelah disimpan.')
            ->assertSee('Simpan Kategori')
            ->assertSee('Batal')
            ->assertSee('action="'.route('admin.categories.store').'"', false)
            ->assertSee('method="POST"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="name"', false)
            ->assertSee('id="name"', false)
            ->assertSee('name="description"', false)
            ->assertSee('id="description"', false)
            ->assertSee('required', false)
            ->assertSee('maxlength="100"', false)
            ->assertSee('aria-describedby="knew-name-help"', false)
            ->assertSee('aria-describedby="knew-description-help"', false)
            ->assertSee('aria-labelledby="knew-preview-title"', false)
            ->assertSee('aria-labelledby="knew-form-title"', false)
            ->assertSee('href="'.route('admin.categories.index').'"', false)
            ->assertDontSee('name="_method"', false)
            ->assertDontSee('name="slug"', false)
            ->assertDontSee('admin.categories.destroy', false)
            ->assertDontSee('Hapus')
            ->assertDontSee('<dialog', false)
            ->assertDontSee('onsubmit', false)
            ->assertDontSee('confirm(', false)
            ->assertDontSee('Periksa kembali input Anda:')
            ->assertDontSee('bg-red-50', false);
    }

    public function test_create_page_shows_validation_errors_and_old_input()
    {
        $admin = $this->admin();

        $invalid = $this->actingAs($admin)
            ->from(route('admin.categories.create'))
            ->post(route('admin.categories.store'), [
                'name' => '',
                'description' => 'Draf baru.',
            ]);

        $invalid->assertRedirect(route('admin.categories.create'));
        $invalid->assertSessionHasErrors('name');

        $response = $this->actingAs($admin)->get(route('admin.categories.create'));
        $response->assertOk()
            ->assertSee('class="knew-alert"', false)
            ->assertSee('role="alert"', false)
            ->assertSee('Periksa kembali isian berikut:')
            ->assertSee('value=""', false)
            ->assertSee('>Draf baru.</textarea>', false)
            ->assertSee('Draf baru.')
            ->assertSee('Batal')
            ->assertDontSee('Periksa kembali input Anda:');

        $this->assertDatabaseCount('categories', 0);

        $longName = str_repeat('a', 101);
        $tooLong = $this->actingAs($admin)
            ->from(route('admin.categories.create'))
            ->post(route('admin.categories.store'), [
                'name' => $longName,
                'description' => 'Draf panjang.',
            ]);

        $tooLong->assertRedirect(route('admin.categories.create'));
        $tooLong->assertSessionHasErrors('name');

        $longResponse = $this->actingAs($admin)->get(route('admin.categories.create'));
        $longResponse->assertOk()
            ->assertSee('class="knew-alert"', false)
            ->assertSee('Periksa kembali isian berikut:')
            ->assertSee('value="'.$longName.'"', false)
            ->assertSee('>Draf panjang.</textarea>', false)
            ->assertSee('Draf panjang.')
            ->assertSee('Batal')
            ->assertDontSee('Periksa kembali input Anda:');

        $this->assertDatabaseCount('categories', 0);
    }

    public function test_create_page_handles_array_old_input_without_server_error()
    {
        $admin = $this->admin();

        $invalid = $this->actingAs($admin)
            ->from(route('admin.categories.create'))
            ->post(route('admin.categories.store'), [
                'name' => ['tidak valid'],
                'description' => ['tidak valid'],
            ]);

        $invalid->assertRedirect(route('admin.categories.create'));
        $invalid->assertSessionHasErrors(['name', 'description']);

        $response = $this->actingAs($admin)->get(route('admin.categories.create'));
        $response->assertOk()
            ->assertSee('class="knew-alert"', false)
            ->assertSee('Periksa kembali isian berikut:')
            ->assertSee('value=""', false)
            ->assertSee('aria-describedby="knew-description-help"></textarea>', false)
            ->assertSee('Nama kategori baru')
            ->assertSee('Belum ada deskripsi.')
            ->assertDontSee('Periksa kembali input Anda:');

        $this->assertDatabaseCount('categories', 0);
    }

    public function test_create_page_escapes_values_and_handles_empty_preview()
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.categories.create'))
            ->assertOk()
            ->assertSee('Nama kategori baru')
            ->assertSee('Belum ada deskripsi.');

        $xssName = '<script>alert(1)</script> & "X"'.str_repeat('a', 80);
        $invalid = $this->actingAs($admin)
            ->from(route('admin.categories.create'))
            ->post(route('admin.categories.store'), [
                'name' => $xssName,
                'description' => '<b>tebal</b> <script>alert(2)</script>',
            ]);

        $invalid->assertRedirect(route('admin.categories.create'));
        $invalid->assertSessionHasErrors('name');

        $response = $this->actingAs($admin)->get(route('admin.categories.create'));
        $response->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<b>tebal</b>', false)
            ->assertDontSee('<script>alert(2)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertSee('&quot;X&quot;', false)
            ->assertSee('&lt;b&gt;tebal&lt;/b&gt;', false);

        $whitespace = $this->actingAs($admin)
            ->from(route('admin.categories.create'))
            ->post(route('admin.categories.store'), [
                'name' => '',
                'description' => '   ',
            ]);

        $whitespace->assertRedirect(route('admin.categories.create'));
        $whitespace->assertSessionHasErrors('name');

        $this->actingAs($admin)
            ->get(route('admin.categories.create'))
            ->assertOk()
            ->assertSee('Nama kategori baru')
            ->assertSee('Belum ada deskripsi.');

        $longDescription = str_repeat('Catatan panjang ', 12).'AKHIR';
        $long = $this->actingAs($admin)
            ->from(route('admin.categories.create'))
            ->post(route('admin.categories.store'), [
                'name' => '',
                'description' => $longDescription,
            ]);

        $long->assertRedirect(route('admin.categories.create'));
        $long->assertSessionHasErrors('name');

        $limited = Str::limit($longDescription, 140);
        $this->assertNotSame($longDescription, $limited);

        $this->actingAs($admin)
            ->get(route('admin.categories.create'))
            ->assertOk()
            ->assertSee(e($limited), false)
            ->assertSee(e($longDescription), false);

        $this->assertDatabaseCount('categories', 0);
    }
}
