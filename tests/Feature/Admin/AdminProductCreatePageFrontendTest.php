<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminProductCreatePageFrontendTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => UserRole::ADMIN]);
    }

    public function test_create_page_loads_only_product_create_assets()
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.products.create'))
            ->assertOk()
            ->assertSee('css/admin-product-create.css', false)
            ->assertSee('Buku Stok Toko')
            ->assertSee('Tambah Produk')
            ->assertSee('Kartu Stok Baru')
            ->assertSee('Simpan Produk')
            ->assertDontSee('css/admin-product-edit.css', false)
            ->assertDontSee('css/admin-products.css', false)
            ->assertDontSee('css/admin-category-create.css', false)
            ->assertDontSee('css/admin-categories.css', false)
            ->assertDontSee('css/admin-category-edit.css', false)
            ->assertDontSee('css/storefront.css', false)
            ->assertDontSee('js/admin-product-edit.js', false)
            ->assertDontSee('js/admin-products.js', false)
            ->assertDontSee('js/admin-categories.js', false)
            ->assertDontSee('js/retro.js', false)
            ->assertDontSee('@vite', false)
            ->assertDontSee('cdn.jsdelivr', false)
            ->assertDontSee('cdnjs', false)
            ->assertDontSee('unpkg', false);

        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);

        $this->actingAs($admin)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertDontSee('css/admin-product-create.css', false);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('css/admin-product-create.css', false);

        $this->actingAs($admin)
            ->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertDontSee('css/admin-product-create.css', false);
    }

    public function test_product_create_css_exists_and_follows_contract()
    {
        $cssPath = public_path('css/admin-product-create.css');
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
            'pcreate-card-in',
            'pcreate-field-in',
            'pcreate-head-in',
            'pcreate-preview-in',
            'pcreate-rule-in',
            'pcreate-sheet-in',
            'pcreate-stamp-in',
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
            '.pcreate-preview::before',
            '.pcreate-sheet::before',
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

                $this->assertStringStartsWith('.pcreate-', $selector, 'Selector non-pcreate tidak diizinkan: '.$selector);
                $checkedSelectors++;
            }
        }

        $this->assertGreaterThan(30, $checkedSelectors);

        foreach (['.indeks-', '.kedit-', '.knew-', '.pform-', '.stock-', '.cat-strip'] as $foreignPrefix) {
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

        $this->assertContains('.pcreate-page .pcreate-sheet', $motionDisabledSelectors);
    }

    public function test_create_page_renders_stock_card_and_form_contract()
    {
        $category = Category::factory()->create(['name' => 'Atasan']);

        $response = $this->actingAs($this->admin())
            ->get(route('admin.products.create'));

        $response->assertOk()
            ->assertSee('Buku Stok Toko')
            ->assertSee('Tambah Produk')
            ->assertSee('Kartu Stok Baru')
            ->assertSee('Produk belum tersimpan')
            ->assertSee('Stok Baru')
            ->assertSee('Kembali ke Daftar')
            ->assertSee('Lembar Produk Baru')
            ->assertSee('Data Produk Baru')
            ->assertSee('Pratinjau Kartu')
            ->assertSee('Kartu Baru')
            ->assertSee('Draf')
            ->assertSee('Nama produk')
            ->assertSee('Nama produk baru')
            ->assertSee('Kategori')
            ->assertSee('Kategori belum dipilih')
            ->assertSee('Harga')
            ->assertSee('Rp —')
            ->assertSee('Berat')
            ->assertSee('250 g')
            ->assertSee('Status')
            ->assertSee('Aktif')
            ->assertSee('Slug')
            ->assertSee('Dibuat otomatis dari nama saat disimpan.')
            ->assertSee('Deskripsi')
            ->assertSee('Belum ada deskripsi.')
            ->assertSee('Varian dan gambar ditambahkan setelah produk disimpan.')
            ->assertSee('Nama Produk')
            ->assertSee('Wajib diisi, maksimal 255 karakter. Slug dibuat otomatis dari nama.')
            ->assertSee('Pilih kategori yang tersedia.')
            ->assertSee('Berat (gram)')
            ->assertSee('Bilangan bulat 1–65535 gram.')
            ->assertSee('Harga (Rupiah utuh)')
            ->assertSee('Contoh: 149000 (tanpa titik atau koma).')
            ->assertSee('Aktif (tampil di katalog)')
            ->assertSee('Deskripsi (opsional)')
            ->assertSee('Boleh dikosongkan. Deskripsi tampil di halaman produk setelah disimpan.')
            ->assertSee('Setelah disimpan, kamu akan diarahkan ke halaman edit untuk menambahkan varian dan gambar.')
            ->assertSee('Simpan Produk')
            ->assertSee('Batal')
            ->assertSee('action="'.route('admin.products.store').'"', false)
            ->assertSee('method="POST"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="name"', false)
            ->assertSee('id="name"', false)
            ->assertSee('name="category_id"', false)
            ->assertSee('id="category_id"', false)
            ->assertSee('name="weight_gram"', false)
            ->assertSee('id="weight_gram"', false)
            ->assertSee('name="price"', false)
            ->assertSee('id="price"', false)
            ->assertSee('name="is_active"', false)
            ->assertSee('id="is_active"', false)
            ->assertSee('name="description"', false)
            ->assertSee('id="description"', false)
            ->assertSee('value="250"', false)
            ->assertSee('checked', false)
            ->assertSee('required', false)
            ->assertSee('maxlength="255"', false)
            ->assertSee('min="1"', false)
            ->assertSee('max="65535"', false)
            ->assertSee('min="0"', false)
            ->assertSee('max="999999999999"', false)
            ->assertSee('step="1"', false)
            ->assertSee('aria-describedby="pcreate-name-help"', false)
            ->assertSee('aria-describedby="pcreate-category-help"', false)
            ->assertSee('aria-describedby="pcreate-weight-help"', false)
            ->assertSee('aria-describedby="pcreate-price-help"', false)
            ->assertSee('aria-describedby="pcreate-description-help"', false)
            ->assertSee('aria-labelledby="pcreate-preview-title"', false)
            ->assertSee('aria-labelledby="pcreate-form-title"', false)
            ->assertSee('href="'.route('admin.products.index').'"', false)
            ->assertSee('-- Pilih Kategori --')
            ->assertSee('<option value="'.$category->id.'"', false)
            ->assertSee('Atasan')
            ->assertDontSee('name="_method"', false)
            ->assertDontSee('admin.products.destroy', false)
            ->assertDontSee('Hapus')
            ->assertDontSee('<dialog', false)
            ->assertDontSee('onsubmit', false)
            ->assertDontSee('confirm(', false)
            ->assertDontSee('Periksa kembali input Anda:')
            ->assertDontSee('bg-red-50', false)
            ->assertDontSee('grid-cols-1', false)
            ->assertDontSee('admin-pagehead', false);

        $this->assertDatabaseCount('products', 0);
    }

    public function test_create_page_shows_validation_errors_and_old_input()
    {
        $admin = $this->admin();
        $category = Category::factory()->create(['name' => 'Atasan']);

        $invalid = $this->actingAs($admin)
            ->from(route('admin.products.create'))
            ->post(route('admin.products.store'), [
                'name' => 'Kaos Draft',
                'category_id' => $category->id,
                'price' => '-1',
                'weight_gram' => '0',
                'description' => 'Draf produk.',
            ]);

        $invalid->assertRedirect(route('admin.products.create'));
        $invalid->assertSessionHasErrors(['price', 'weight_gram']);

        $response = $this->actingAs($admin)->get(route('admin.products.create'));
        $response->assertOk()
            ->assertSee('class="pcreate-alert"', false)
            ->assertSee('role="alert"', false)
            ->assertSee('Periksa kembali isian berikut:')
            ->assertSee('value="Kaos Draft"', false)
            ->assertSee('value="-1"', false)
            ->assertSee('value="0"', false)
            ->assertSee('>Draf produk.</textarea>', false)
            ->assertSee('<option value="'.$category->id.'" selected', false)
            ->assertSee('Kaos Draft')
            ->assertSee('Draf produk.')
            ->assertSee('Rp —')
            ->assertSee('Nonaktif')
            ->assertDontSee('checked', false)
            ->assertDontSee('Periksa kembali input Anda:');

        $this->assertDatabaseCount('products', 0);

        $empty = $this->actingAs($admin)
            ->from(route('admin.products.create'))
            ->post(route('admin.products.store'), []);

        $empty->assertRedirect(route('admin.products.create'));
        $empty->assertSessionHasErrors(['name', 'category_id', 'price', 'weight_gram']);

        $this->actingAs($admin)
            ->get(route('admin.products.create'))
            ->assertOk()
            ->assertSee('class="pcreate-alert"', false)
            ->assertSee('Periksa kembali isian berikut:')
            ->assertSee('value="250"', false)
            ->assertSee('Nama produk baru')
            ->assertSee('Kategori belum dipilih')
            ->assertSee('Rp —')
            ->assertSee('Belum ada deskripsi.')
            ->assertDontSee('Periksa kembali input Anda:');

        $this->assertDatabaseCount('products', 0);
    }

    public function test_create_page_handles_array_old_input_without_server_error()
    {
        $admin = $this->admin();

        $invalid = $this->actingAs($admin)
            ->from(route('admin.products.create'))
            ->post(route('admin.products.store'), [
                'name' => ['tidak valid'],
                'category_id' => ['tidak valid'],
                'weight_gram' => ['tidak valid'],
                'price' => ['tidak valid'],
                'description' => ['tidak valid'],
                'is_active' => ['tidak valid'],
            ]);

        $invalid->assertRedirect(route('admin.products.create'));
        $invalid->assertSessionHasErrors(['name', 'category_id', 'weight_gram', 'price', 'description', 'is_active']);

        $response = $this->actingAs($admin)->get(route('admin.products.create'));
        $response->assertOk()
            ->assertSee('class="pcreate-alert"', false)
            ->assertSee('Periksa kembali isian berikut:')
            ->assertSee('value=""', false)
            ->assertSee('aria-describedby="pcreate-description-help"></textarea>', false)
            ->assertSee('Nama produk baru')
            ->assertSee('Kategori belum dipilih')
            ->assertSee('Rp —')
            ->assertSee('Belum ada deskripsi.')
            ->assertDontSee('Array');

        $this->assertDatabaseCount('products', 0);
    }

    public function test_create_page_renders_draft_preview_from_old_input()
    {
        $admin = $this->admin();
        $category = Category::factory()->create(['name' => 'Kaos Polos']);

        $invalidPrice = $this->actingAs($admin)
            ->from(route('admin.products.create'))
            ->post(route('admin.products.store'), [
                'name' => 'Kaos Draft',
                'category_id' => $category->id,
                'weight_gram' => '300',
                'price' => '149.000',
                'description' => 'Kaos katun combed.',
            ]);

        $invalidPrice->assertRedirect(route('admin.products.create'));
        $invalidPrice->assertSessionHasErrors('price');

        $this->actingAs($admin)
            ->get(route('admin.products.create'))
            ->assertOk()
            ->assertSee('Kaos Draft')
            ->assertSee('Kaos Polos')
            ->assertSee('Rp —')
            ->assertSee('300 g')
            ->assertSee('Nonaktif')
            ->assertSee('Kaos katun combed.')
            ->assertSee('value="149.000"', false)
            ->assertSee('<option value="'.$category->id.'" selected', false)
            ->assertDontSee('checked', false);

        $invalidWeight = $this->actingAs($admin)
            ->from(route('admin.products.create'))
            ->post(route('admin.products.store'), [
                'name' => 'Kaos Polos Hitam',
                'category_id' => $category->id,
                'price' => 149000,
                'weight_gram' => 'x',
                'description' => '   ',
            ]);

        $invalidWeight->assertRedirect(route('admin.products.create'));
        $invalidWeight->assertSessionHasErrors('weight_gram');

        $this->actingAs($admin)
            ->get(route('admin.products.create'))
            ->assertOk()
            ->assertSee('Kaos Polos Hitam')
            ->assertSee('Rp 149.000')
            ->assertSee('Belum ada deskripsi.')
            ->assertSee('value="149000"', false)
            ->assertSee('Kaos Polos');

        $longDescription = str_repeat('Catatan panjang ', 12).'AKHIR';
        $invalidName = $this->actingAs($admin)
            ->from(route('admin.products.create'))
            ->post(route('admin.products.store'), [
                'name' => '',
                'category_id' => $category->id,
                'price' => 149000,
                'weight_gram' => 250,
                'description' => $longDescription,
            ]);

        $invalidName->assertRedirect(route('admin.products.create'));
        $invalidName->assertSessionHasErrors('name');

        $limited = Str::limit($longDescription, 140);
        $this->assertNotSame($longDescription, $limited);

        $this->actingAs($admin)
            ->get(route('admin.products.create'))
            ->assertOk()
            ->assertSee(e($limited), false)
            ->assertSee(e($longDescription), false);

        $this->assertDatabaseCount('products', 0);
    }

    public function test_create_page_shows_empty_category_guidance_and_escapes_values()
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.products.create'))
            ->assertOk()
            ->assertSee('Belum ada kategori.')
            ->assertSee('Buat kategori terlebih dahulu agar produk bisa disimpan.')
            ->assertSee('Tambah Kategori')
            ->assertSee('href="'.route('admin.categories.create').'"', false)
            ->assertSee('name="category_id"', false);

        $category = Category::factory()->create(['name' => 'Atasan']);

        $this->actingAs($admin)
            ->get(route('admin.products.create'))
            ->assertOk()
            ->assertDontSee('Belum ada kategori.')
            ->assertDontSee('href="'.route('admin.categories.create').'"', false);

        $invalid = $this->actingAs($admin)
            ->from(route('admin.products.create'))
            ->post(route('admin.products.store'), [
                'name' => '<script>alert(1)</script> & "X"',
                'category_id' => $category->id,
                'price' => 'abc',
                'weight_gram' => 250,
                'description' => '<b>tebal</b> <script>alert(2)</script>',
            ]);

        $invalid->assertRedirect(route('admin.products.create'));
        $invalid->assertSessionHasErrors('price');

        $this->actingAs($admin)
            ->get(route('admin.products.create'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<b>tebal</b>', false)
            ->assertDontSee('<script>alert(2)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertSee('&quot;X&quot;', false)
            ->assertSee('&lt;b&gt;tebal&lt;/b&gt;', false);

        $this->assertDatabaseCount('products', 0);
    }
}
