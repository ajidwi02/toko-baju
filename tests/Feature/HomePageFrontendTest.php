<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class HomePageFrontendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_home_page_loads_home_scoped_assets_after_storefront_css_and_other_pages_do_not()
    {
        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSee('css/base.css', false)
            ->assertSee('css/storefront.css', false)
            ->assertSee('css/home.css', false)
            ->assertSee('js/retro.js', false)
            ->assertSee('js/home-hero.js', false)
            ->assertDontSee('js/home.js', false)
            ->assertDontSee('@vite', false)
            ->assertDontSee('cdn.jsdelivr', false)
            ->assertDontSee('cdnjs', false)
            ->assertDontSee('unpkg', false);

        $html = $response->getContent();

        $basePosition = strpos($html, 'css/base.css');
        $storefrontPosition = strpos($html, 'css/storefront.css');
        $homePosition = strpos($html, 'css/home.css');

        $this->assertNotFalse($basePosition);
        $this->assertNotFalse($storefrontPosition);
        $this->assertNotFalse($homePosition);
        $this->assertLessThan($storefrontPosition, $basePosition);
        $this->assertLessThan($homePosition, $storefrontPosition);

        $retroScriptPosition = strpos($html, 'js/retro.js');
        $heroScriptPosition = strpos($html, 'js/home-hero.js');
        $this->assertNotFalse($retroScriptPosition);
        $this->assertNotFalse($heroScriptPosition);
        $this->assertLessThan($heroScriptPosition, $retroScriptPosition);

        foreach ([route('products.index'), route('login')] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertDontSee('css/home.css', false)
                ->assertDontSee('js/home-hero.js', false)
                ->assertDontSee('rel="canonical"', false)
                ->assertDontSee('og:title', false)
                ->assertDontSee('application/ld+json', false);
        }
    }

    public function test_home_css_exists_and_follows_responsive_motion_contract()
    {
        $cssPath = public_path('css/home.css');
        $this->assertFileExists($cssPath);

        $css = file_get_contents($cssPath);
        $this->assertIsString($css);

        $css = preg_replace('/\/\*.*?\*\//s', '', $css);
        $this->assertIsString($css);
        $this->assertNotSame('', trim($css));

        $this->assertSame(2, substr_count($css, '@keyframes'));

        preg_match_all('/@keyframes\s+([a-z0-9-]+)\s*\{((?:[^{}]|\{[^{}]*\})*)\}/i', $css, $keyframeBlocks, PREG_SET_ORDER);
        $this->assertCount(2, $keyframeBlocks);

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
            'home-art-in',
            'home-rise',
        ];
        sort($expectedKeyframes);
        sort($keyframeNames);
        $this->assertSame($expectedKeyframes, $keyframeNames);

        preg_match_all('/\b(\d+(?:\.\d+)?)ms\b/', $css, $durations);
        $this->assertNotEmpty($durations[1]);

        foreach ($durations[1] as $duration) {
            $this->assertLessThanOrEqual(500, (float) $duration);
        }

        $this->assertLessThan(20000, strlen($css));

        foreach ([
            'min-width: 360px',
            'max-width: 359px',
            'max-width: 479px',
            'max-width: 519px',
            'max-width: 639px',
            'min-width: 480px',
            'grid-template-columns: 1fr;',
            'grid-template-columns: repeat(2, minmax(0, 1fr));',
            'aspect-ratio: auto;',
            'flex-direction: column;',
            'min-height: 44px;',
            'overflow-wrap: anywhere;',
            'position: sticky;',
            'scroll-snap-type: x proximity;',
            'text-decoration-thickness: 2px;',
            '.home-page .section-head::after',
            '--card-delay',
            'translate: 0 12px;',
            'animation: home-rise',
            'animation: home-art-in',
            'hero-showcase',
            'hero-showcase--empty',
            'hero-showcase__frame',
            'hero-showcase__img',
            'hero-showcase__body',
            'hero-showcase__meta',
            'hero-showcase__name',
            'hero-showcase__price',
            'hero-showcase__cta',
            'hero-price',
            'grid-area: 1 / 1;',
            '.home-page .hero-slider',
            'hero-slider--single',
            '.home-page .hero-slider__stage',
            '.home-page .hero-slider__slide',
            '.home-page .hero-slider__slide.is-active',
            '.home-page .hero-slider__slide.is-leaving',
            '.home-page .hero-slider__slide.is-entering',
            '.home-page .hero-slider[data-hero-direction="next"] .hero-slider__slide.is-leaving',
            '.home-page .hero-slider[data-hero-direction="prev"] .hero-slider__slide.is-leaving',
            '.home-page .hero-slider__controls',
            'hero-slider__controls[hidden]',
            '.home-page .hero-slider__segments',
            '.home-page .hero-slider__segment',
            '.home-page .hero-slider__transport',
            '.home-page .hero-slider__arrow',
            '.home-page .hero-slider__toggle',
            'touch-action: pan-y;',
            'aspect-ratio: 5 / 4;',
            'grid-auto-flow: column;',
            '@media (hover: hover)',
            '@media (prefers-reduced-motion: reduce)',
            'prefers-reduced-motion',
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
        $this->assertDoesNotMatchRegularExpression('/rgba?\(|hsla?\(/', $css);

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

                $inScope = strpos($selector, '.home-page') === 0
                    || strpos($selector, '.reveal-ready .home-page') === 0;

                $this->assertTrue($inScope, 'Selector di luar scope .home-page: '.$selector);
                $checkedSelectors++;
            }
        }

        $this->assertGreaterThan(25, $checkedSelectors);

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

        $reducedCss = $reducedMotion[1];

        foreach ([
            'animation: none;',
            'transition: none;',
            'transform: translate(-50%, -50%);',
        ] as $expected) {
            $this->assertStringContainsString($expected, $reducedCss);
        }

        preg_match_all('/([^{}]+)\{([^{}]*)\}/', $reducedCss, $reducedRules, PREG_SET_ORDER);
        $this->assertNotEmpty($reducedRules);

        $animationOffSelectors = [];
        $transitionOffSelectors = [];

        foreach ($reducedRules as $rule) {
            foreach (explode(',', $rule[1]) as $selector) {
                $selector = trim($selector);

                if (strpos($rule[2], 'animation: none;') !== false) {
                    $animationOffSelectors[] = $selector;
                }

                if (strpos($rule[2], 'transition: none;') !== false) {
                    $transitionOffSelectors[] = $selector;
                }
            }
        }

        foreach ([
            '.home-page .hero__title',
            '.home-page .hero__lead',
            '.home-page .hero__actions',
            '.home-page .hero-price',
            '.home-page .hero__art',
        ] as $selector) {
            $this->assertContains($selector, $animationOffSelectors);
        }

        foreach ([
            '.reveal-ready .home-page [data-reveal] .retro-card',
            '.home-page .hero-showcase__img',
            '.home-page .hero-showcase__frame .hero__tee',
            '.home-page .hero-slider__slide',
            '.home-page .hero-slider__slide.is-active',
            '.home-page .hero-slider__slide.is-leaving',
            '.home-page .hero-slider__slide.is-entering',
            '.home-page .hero-slider__segment',
            '.home-page .hero-slider__arrow',
            '.home-page .hero-slider__toggle',
        ] as $selector) {
            $this->assertContains($selector, $transitionOffSelectors);
        }
    }

    public function test_home_page_renders_existing_sections_copy_and_latest_eight_products()
    {
        $category = Category::factory()->create([
            'name' => 'Kaos',
            'slug' => 'kaos',
        ]);

        foreach (range(1, 8) as $i) {
            Product::factory()->create([
                'category_id' => $category->id,
                'name' => 'Produk '.str_pad($i, 2, '0', STR_PAD_LEFT),
                'slug' => 'produk-'.str_pad($i, 2, '0', STR_PAD_LEFT),
                'price' => $i === 1 ? 79000 : 100000 + ($i * 1000),
            ]);
        }

        Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Produk Nonaktif',
            'slug' => 'produk-nonaktif',
            'is_active' => false,
        ]);

        Cache::flush();

        $response = $this->get(route('home'));
        $response->assertOk();

        $html = $response->getContent();

        $response->assertSee('class="home-page"', false)
            ->assertDontSee('Katalog cetak edisi web')
            ->assertDontSee('hero__eyebrow', false)
            ->assertSee('class="hero-price"', false)
            ->assertSee('Kaos, kemeja, dan jaket dengan rasa katalog cetak lama.')
            ->assertSee('Toko baju online untuk potongan sehari-hari. Lihat koleksi terbaru, cek harga dan stok, lalu pesan langsung dari halaman produk.')
            ->assertSee('Lihat katalog')
            ->assertSee('Telusuri kategori')
            ->assertSee('id="kategori"', false)
            ->assertSee('Rak')
            ->assertSee('Koleksi terbaru')
            ->assertSee('Pilihan edisi ini')
            ->assertSee('Semua produk')
            ->assertSee('Produk lainnya')
            ->assertSee('Masih di edisi ini')
            ->assertSee('Buka katalog')
            ->assertSee('Rak kategori')
            ->assertSee('Pilih kategori untuk melihat produk yang tersedia.')
            ->assertSee('Satu katalog, banyak pilihan.')
            ->assertSee('Temukan potongan yang cocok, lalu lanjutkan ke keranjang saat sudah yakin.')
            ->assertSee('Toko Baju Online')
            ->assertSee('Mulai dari')
            ->assertSee('Rp 79.000')
            ->assertSee('Harga di katalog')
            ->assertSee('Produk terbaru')
            ->assertSee('Lihat detail produk')
            ->assertSee('css/home.css', false)
            ->assertDontSee('Pakaian baru, cetakan lama.')
            ->assertDontSee('Halaman depan')
            ->assertDontSee('Lanjutan halaman')
            ->assertDontSee('Rubrik')
            ->assertDontSee('Jelajahi katalog per rak.')
            ->assertDontSee('Produk Nonaktif');

        $this->assertSame(4, substr_count($html, 'class="retro-card"'));
        $this->assertSame(4, substr_count($html, 'class="rack-card"'));
        $this->assertSame(1, substr_count($html, 'class="hero-price"'));
        $this->assertGreaterThanOrEqual(3, substr_count($html, 'data-reveal'));
        $this->assertSame(4, substr_count($html, 'data-hero-slide='));
        $this->assertSame(4, substr_count($html, 'class="hero-slider__slide'));
        $this->assertSame(4, substr_count($html, 'data-hero-goto='));
        $this->assertSame(4, substr_count($html, '<a class="hero-showcase"'));
        $this->assertSame(1, substr_count($html, 'data-hero-slider '));
        $this->assertStringContainsString('data-hero-controls', $html);
        $this->assertStringContainsString('data-hero-prev', $html);
        $this->assertStringContainsString('data-hero-next', $html);
        $this->assertStringContainsString('data-hero-toggle', $html);

        foreach (range(1, 8) as $i) {
            $response->assertSee('Produk '.str_pad($i, 2, '0', STR_PAD_LEFT));
        }
    }

    public function test_home_page_renders_empty_catalog_and_category_only_states()
    {
        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSee('Belum ada produk di edisi ini. Silakan kembali lagi nanti.')
            ->assertSee('class="closing-band"', false)
            ->assertSee('css/home.css', false)
            ->assertSee('class="hero-showcase hero-showcase--empty"', false)
            ->assertDontSee('<a class="hero-showcase"', false)
            ->assertDontSee('data-hero-slider', false)
            ->assertDontSee('data-hero-controls', false)
            ->assertDontSee('Produk terbaru')
            ->assertDontSee('class="featured-grid"', false)
            ->assertDontSee('class="rack-grid"', false)
            ->assertDontSee('class="rubric"', false)
            ->assertDontSee('class="cat-strip"', false)
            ->assertDontSee('class="hero-price"', false)
            ->assertDontSee('Pilihan edisi ini')
            ->assertDontSee('Masih di edisi ini')
            ->assertDontSee('Mulai dari');

        Category::factory()->create([
            'name' => 'Kaos',
            'slug' => 'kaos',
            'description' => 'Rak kaos pilihan.',
        ]);

        Cache::flush();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('id="kategori"', false)
            ->assertSee('Rak')
            ->assertSee('Kaos')
            ->assertSee('Belum ada produk di edisi ini. Silakan kembali lagi nanti.')
            ->assertSee('class="closing-band"', false)
            ->assertSee('class="hero-showcase hero-showcase--empty"', false)
            ->assertDontSee('<a class="hero-showcase"', false)
            ->assertDontSee('data-hero-slider', false)
            ->assertDontSee('data-hero-controls', false)
            ->assertDontSee('Produk terbaru')
            ->assertDontSee('class="featured-grid"', false)
            ->assertDontSee('class="rack-grid"', false)
            ->assertDontSee('class="rubric"', false)
            ->assertDontSee('class="hero-price"', false);
    }

    public function test_home_page_escapes_dynamic_content_and_renders_image_fallback()
    {
        $categoryName = '<b>Kaos</b> & "X"';
        $categoryDescription = '<script>alert("cat")</script>';
        $category = Category::factory()->create([
            'name' => $categoryName,
            'slug' => 'kaos',
            'description' => $categoryDescription,
        ]);

        $productName = '<script>alert(1)</script> & "Kaos"';
        $productDescription = '<b>tebal</b> <script>alert(2)</script>';
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => $productName,
            'slug' => 'kaos-xss',
            'description' => $productDescription,
        ]);

        ProductImage::factory()->create([
            'product_id' => $product->id,
            'image_path' => 'products/kaos.jpg',
            'is_primary' => true,
            'sort_order' => 1,
        ]);

        Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Produk Polos',
            'slug' => 'produk-polos',
        ]);

        Cache::flush();

        $response = $this->get(route('home'));
        $response->assertOk();

        $html = $response->getContent();

        $response->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<b>tebal</b>', false)
            ->assertDontSee('<script>alert(2)</script>', false)
            ->assertDontSee('<script>alert("cat")</script>', false)
            ->assertDontSee('<b>Kaos</b>', false)
            ->assertSee(e($categoryName), false)
            ->assertSee(e($categoryDescription), false)
            ->assertSee(e($productName), false)
            ->assertSee(e($productDescription), false)
            ->assertSee('Produk Polos')
            ->assertSee('loading="lazy"', false)
            ->assertSee('width="480"', false)
            ->assertSee('height="480"', false)
            ->assertSee('onerror="this.remove()"', false)
            ->assertSee('products/kaos.jpg', false);

        $hero = $this->heroSection($html);
        $this->assertStringContainsString('Produk Polos', $hero);
        $this->assertStringContainsString('<a class="hero-showcase"', $hero);
        $this->assertStringContainsString('hero__tee', $hero);
        $this->assertSame(2, substr_count($hero, 'data-hero-slide='));
        $this->assertStringContainsString('aria-label="1 dari 2: Produk Polos"', $hero);
        $this->assertStringContainsString('alt="'.e($productName).' ('.e($categoryName).')"', $hero);
        $this->assertSame(1, substr_count($hero, '<img'));
        $this->assertLessThan(strpos($hero, '<img'), strpos($hero, 'aria-label="1 dari 2: Produk Polos"'));

        $this->assertSame(2, substr_count($html, '<img'));
    }

    public function test_home_page_hero_price_uses_lowest_active_price_and_links_categories()
    {
        $kaos = Category::factory()->create([
            'name' => 'Kaos',
            'slug' => 'kaos',
        ]);

        $jaket = Category::factory()->create([
            'name' => 'Jaket',
            'slug' => 'jaket',
        ]);

        Product::factory()->create([
            'category_id' => $kaos->id,
            'name' => 'Kaos Mahal',
            'slug' => 'kaos-mahal',
            'price' => 150000,
        ]);

        Product::factory()->create([
            'category_id' => $jaket->id,
            'name' => 'Jaket Hemat',
            'slug' => 'jaket-hemat',
            'price' => 79000,
        ]);

        Product::factory()->create([
            'category_id' => $kaos->id,
            'name' => 'Kaos Nonaktif',
            'slug' => 'kaos-nonaktif',
            'price' => 1000,
            'is_active' => false,
        ]);

        Cache::flush();

        $response = $this->get(route('home'));
        $response->assertOk();

        $html = $response->getContent();
        $kaosUrl = route('products.index', ['category' => 'kaos']);
        $jaketUrl = route('products.index', ['category' => 'jaket']);

        $response->assertSee('Mulai dari')
            ->assertSee('Rp 79.000')
            ->assertSee('Harga di katalog')
            ->assertDontSee('Rp 1.000');

        $this->assertGreaterThanOrEqual(2, substr_count($html, $kaosUrl));
        $this->assertGreaterThanOrEqual(1, substr_count($html, $jaketUrl));

        $hero = $this->heroSection($html);
        $this->assertStringContainsString('class="hero-price"', $hero);
        $this->assertStringNotContainsString('hero-tag', $hero);
        $this->assertStringContainsString('Jaket Hemat', $hero);
        $this->assertStringContainsString('Kaos Mahal', $hero);
        $this->assertStringContainsString('Lihat detail produk', $hero);
        $this->assertStringContainsString(route('products.show', 'jaket-hemat'), $hero);
        $this->assertStringContainsString(route('products.show', 'kaos-mahal'), $hero);
        $this->assertStringContainsString('aria-label="1 dari 2: Jaket Hemat"', $hero);
        $this->assertStringContainsString('aria-label="2 dari 2: Kaos Mahal"', $hero);
        $this->assertLessThan(strpos($hero, 'Kaos Mahal'), strpos($hero, 'Jaket Hemat'));
    }

    private function heroSection(string $html): string
    {
        $start = strpos($html, '<section class="hero"');
        $this->assertNotFalse($start);

        $end = strpos($html, '</section>', $start);
        $this->assertNotFalse($end);

        return substr($html, $start, $end - $start);
    }
}
