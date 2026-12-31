<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HomeHeroSliderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_hero_slider_renders_four_latest_active_products_with_accessible_controls()
    {
        $category = Category::factory()->create([
            'name' => 'Kaos',
            'slug' => 'kaos',
        ]);

        foreach (range(1, 5) as $i) {
            $product = Product::factory()->create([
                'category_id' => $category->id,
                'name' => 'Produk 0'.$i,
                'slug' => 'produk-0'.$i,
                'price' => 100000 + ($i * 1000),
            ]);

            ProductImage::factory()->create([
                'product_id' => $product->id,
                'image_path' => 'products/produk-0'.$i.'.jpg',
                'is_primary' => true,
                'sort_order' => 1,
            ]);
        }

        Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Produk Nonaktif',
            'slug' => 'produk-nonaktif',
            'is_active' => false,
        ]);

        Cache::flush();

        $html = $this->get(route('home'))->assertOk()->getContent();
        $hero = $this->heroSection($html);

        $this->assertStringContainsString('class="hero-slider"', $hero);
        $this->assertStringContainsString('data-hero-slider', $hero);
        $this->assertStringContainsString('data-hero-interval="6000"', $hero);
        $this->assertStringContainsString('aria-roledescription="carousel"', $hero);
        $this->assertStringContainsString('aria-label="Produk terbaru"', $hero);

        $this->assertSame(4, substr_count($hero, 'data-hero-slide='));
        $this->assertSame(4, substr_count($hero, '<a class="hero-showcase"'));
        $this->assertSame(1, substr_count($hero, 'hero-slider__slide is-active'));
        $this->assertSame(4, substr_count($hero, 'data-hero-goto='));
        $this->assertSame(1, substr_count($hero, 'aria-current="true"'));

        $this->assertStringContainsString('Produk 05', $hero);
        $this->assertStringContainsString('Produk 04', $hero);
        $this->assertStringContainsString('Produk 03', $hero);
        $this->assertStringContainsString('Produk 02', $hero);
        $this->assertStringNotContainsString('Produk 01', $hero);
        $this->assertStringNotContainsString('Produk Nonaktif', $hero);
        $this->assertLessThan(strpos($hero, 'Produk 04'), strpos($hero, 'Produk 05'));
        $this->assertLessThan(strpos($hero, 'Produk 03'), strpos($hero, 'Produk 04'));
        $this->assertLessThan(strpos($hero, 'Produk 02'), strpos($hero, 'Produk 03'));

        $activeSlide = $this->slideMarkup($hero, 0);
        $secondSlide = $this->slideMarkup($hero, 1);

        $activeOpen = $this->slideOpenTag($activeSlide);
        $this->assertStringContainsString('hero-slider__slide is-active', $activeOpen);
        $this->assertStringContainsString('id="hero-slide-0"', $activeOpen);
        $this->assertStringContainsString('aria-label="1 dari 4: Produk 05"', $activeOpen);
        $this->assertStringNotContainsString('aria-hidden', $activeOpen);
        $this->assertStringNotContainsString('inert', $activeOpen);
        $this->assertStringContainsString('loading="eager"', $activeSlide);
        $this->assertStringContainsString('fetchpriority="high"', $activeSlide);
        $this->assertStringContainsString('src="'.Storage::url('products/produk-05.jpg').'"', $activeSlide);
        $this->assertStringContainsString(route('products.show', 'produk-05'), $activeSlide);

        $secondOpen = $this->slideOpenTag($secondSlide);
        $this->assertStringContainsString('id="hero-slide-1"', $secondOpen);
        $this->assertStringContainsString('aria-label="2 dari 4: Produk 04"', $secondOpen);
        $this->assertStringContainsString('aria-hidden="true"', $secondOpen);
        $this->assertStringContainsString('inert', $secondOpen);
        $this->assertStringContainsString('loading="lazy"', $secondSlide);
        $this->assertStringNotContainsString('fetchpriority="high"', $secondSlide);

        $this->assertSame(1, substr_count($hero, 'loading="eager"'));
        $this->assertSame(1, substr_count($hero, 'fetchpriority="high"'));
        $this->assertSame(3, substr_count($hero, 'loading="lazy"'));

        $this->assertMatchesRegularExpression(
            '/<div class="hero-slider__controls" data-hero-controls hidden>/',
            $hero
        );
        $this->assertStringContainsString('data-hero-prev aria-controls="hero-slider-stage" aria-label="Produk sebelumnya"', $hero);
        $this->assertStringContainsString('data-hero-next aria-controls="hero-slider-stage" aria-label="Produk berikutnya"', $hero);
        $this->assertStringContainsString('data-hero-toggle aria-label="Jeda putar otomatis"', $hero);
        $this->assertStringContainsString('data-hero-toggle-label>Jeda<', $hero);

        foreach (range(1, 4) as $number) {
            $this->assertStringContainsString(
                'aria-label="Tampilkan produk '.$number.' dari 4: Produk 0'.(6 - $number).'"',
                $hero
            );
        }

        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertSame(6, substr_count($hero, '<a '));
    }

    public function test_hero_slider_adapts_to_one_two_and_three_active_products()
    {
        $category = Category::factory()->create([
            'name' => 'Kaos',
            'slug' => 'kaos',
        ]);

        Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Produk Tunggal',
            'slug' => 'produk-tunggal',
        ]);

        Cache::flush();

        $html = $this->get(route('home'))->assertOk()->getContent();
        $hero = $this->heroSection($html);

        $this->assertStringContainsString('class="hero-slider hero-slider--single"', $hero);
        $this->assertSame(1, substr_count($hero, 'data-hero-slide='));
        $this->assertSame(1, substr_count($hero, 'hero-slider__slide is-active'));
        $this->assertStringContainsString('aria-label="1 dari 1: Produk Tunggal"', $hero);
        $this->assertStringNotContainsString('data-hero-slider', $hero);
        $this->assertStringNotContainsString('data-hero-controls', $hero);
        $this->assertStringNotContainsString('data-hero-goto=', $hero);

        Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Produk Kedua',
            'slug' => 'produk-kedua',
        ]);

        Cache::flush();

        $html = $this->get(route('home'))->assertOk()->getContent();
        $hero = $this->heroSection($html);

        $this->assertStringContainsString('class="hero-slider"', $hero);
        $this->assertStringNotContainsString('hero-slider--single', $hero);
        $this->assertStringContainsString('data-hero-slider', $hero);
        $this->assertSame(2, substr_count($hero, 'data-hero-slide='));
        $this->assertSame(2, substr_count($hero, 'data-hero-goto='));
        $this->assertStringContainsString('aria-label="1 dari 2: Produk Kedua"', $hero);
        $this->assertStringContainsString('aria-label="2 dari 2: Produk Tunggal"', $hero);
        $this->assertLessThan(strpos($hero, 'Produk Tunggal'), strpos($hero, 'Produk Kedua'));

        Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Produk Ketiga',
            'slug' => 'produk-ketiga',
        ]);

        Cache::flush();

        $html = $this->get(route('home'))->assertOk()->getContent();
        $hero = $this->heroSection($html);

        $this->assertSame(3, substr_count($hero, 'data-hero-slide='));
        $this->assertSame(3, substr_count($hero, 'data-hero-goto='));
        $this->assertStringContainsString('aria-label="1 dari 3: Produk Ketiga"', $hero);
        $this->assertStringContainsString('aria-label="3 dari 3: Produk Tunggal"', $hero);
    }

    public function test_hero_slider_keeps_svg_fallback_and_escapes_all_slide_text()
    {
        $categoryName = 'Kaos & "X"';
        $category = Category::factory()->create([
            'name' => $categoryName,
            'slug' => 'kaos',
        ]);

        $olderName = 'Kaos Lama & "Gambar"';
        $older = Product::factory()->create([
            'category_id' => $category->id,
            'name' => $olderName,
            'slug' => 'kaos-lama',
        ]);

        ProductImage::factory()->create([
            'product_id' => $older->id,
            'image_path' => 'products/kaos-lama.jpg',
            'is_primary' => true,
            'sort_order' => 1,
        ]);

        $newerName = '</script><script>alert("hero")</script> & "Kaos"';
        Product::factory()->create([
            'category_id' => $category->id,
            'name' => $newerName,
            'slug' => 'kaos-baru',
        ]);

        Cache::flush();

        $html = $this->get(route('home'))->assertOk()->getContent();
        $hero = $this->heroSection($html);

        $this->assertStringNotContainsString('<script>alert("hero")</script>', $html);
        $this->assertStringNotContainsString('</script><script>', $html);
        $this->assertStringContainsString(e($newerName), $hero);
        $this->assertStringContainsString(e($olderName), $hero);

        $activeSlide = $this->slideMarkup($hero, 0);
        $secondSlide = $this->slideMarkup($hero, 1);

        $this->assertStringContainsString('hero-slider__slide is-active', $activeSlide);
        $this->assertStringContainsString('aria-label="1 dari 2: '.e($newerName).'"', $activeSlide);
        $this->assertStringContainsString('class="hero__tee"', $activeSlide);
        $this->assertStringNotContainsString('<img', $activeSlide);

        $this->assertStringContainsString('hero__tee', $secondSlide);
        $this->assertStringContainsString('<img', $secondSlide);
        $this->assertStringContainsString('alt="'.e($olderName).' ('.e($categoryName).')"', $secondSlide);
        $this->assertLessThan(strpos($secondSlide, '<img'), strpos($secondSlide, 'class="hero__tee"'));
        $this->assertStringContainsString('loading="lazy"', $secondSlide);
        $this->assertSame(2, substr_count($hero, 'class="hero__tee"'));
    }

    public function test_home_loads_hero_slider_script_only_on_home_with_reduced_motion_safe_contract()
    {
        $home = $this->get(route('home'))->assertOk();
        $home->assertSee('js/home-hero.js', false);

        $html = $home->getContent();
        $this->assertLessThan(strpos($html, 'js/home-hero.js'), strpos($html, 'js/retro.js'));

        foreach ([route('products.index'), route('login')] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertDontSee('js/home-hero.js', false);
        }

        $scriptPath = public_path('js/home-hero.js');
        $this->assertFileExists($scriptPath);
        $script = file_get_contents($scriptPath);
        $this->assertIsString($script);
        $this->assertLessThan(12000, strlen($script));

        foreach ([
            '[data-hero-slider]',
            '[data-hero-slide]',
            '[data-hero-stage]',
            '[data-hero-prev]',
            '[data-hero-next]',
            '[data-hero-goto]',
            '[data-hero-toggle]',
            'prefers-reduced-motion: reduce',
            'visibilitychange',
            'mouseenter',
            'focusin',
            'IntersectionObserver',
            'setTimeout',
            'clearTimeout',
            'inert',
            'aria-current',
            'data-hero-direction',
            'pointerdown',
            'pointerup',
        ] as $expected) {
            $this->assertStringContainsString($expected, $script);
        }

        foreach (['setInterval', 'fetch(', 'XMLHttpRequest', 'innerHTML', 'eval(', 'console.log'] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $script);
        }
    }

    public function test_hero_price_note_lives_in_copy_column_and_eyebrow_is_removed()
    {
        $category = Category::factory()->create([
            'name' => 'Kaos',
            'slug' => 'kaos',
        ]);

        Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Kaos Hemat',
            'slug' => 'kaos-hemat',
            'price' => 79000,
        ]);

        Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Kaos Mahal',
            'slug' => 'kaos-mahal',
            'price' => 150000,
        ]);

        Cache::flush();

        $html = $this->get(route('home'))->assertOk()->getContent();
        $hero = $this->heroSection($html);

        $copyStart = strpos($hero, 'class="hero__copy"');
        $artStart = strpos($hero, 'class="hero__art"');
        $this->assertNotFalse($copyStart);
        $this->assertNotFalse($artStart);
        $this->assertLessThan($artStart, $copyStart);

        $copy = substr($hero, $copyStart, $artStart - $copyStart);
        $art = substr($hero, $artStart);

        $this->assertStringContainsString('class="hero-price"', $copy);
        $this->assertStringContainsString('Mulai dari', $copy);
        $this->assertStringContainsString('Rp 79.000', $copy);
        $this->assertStringContainsString('Harga di katalog', $copy);
        $this->assertStringNotContainsString('hero-price', $art);
        $this->assertStringNotContainsString('Mulai dari', $art);

        $this->assertStringNotContainsString('hero-tag', $hero);
        $this->assertStringNotContainsString('hero__eyebrow', $hero);
        $this->assertStringNotContainsString('Katalog cetak edisi web', $hero);

        Product::query()->delete();
        Cache::flush();

        $emptyHero = $this->heroSection($this->get(route('home'))->assertOk()->getContent());
        $this->assertStringNotContainsString('hero-price', $emptyHero);
    }

    public function test_hero_slider_controls_meet_touch_target_and_no_js_fallback_contract()
    {
        $category = Category::factory()->create([
            'name' => 'Kaos',
            'slug' => 'kaos',
        ]);

        Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Produk Satu',
            'slug' => 'produk-satu',
        ]);

        Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Produk Dua',
            'slug' => 'produk-dua',
        ]);

        Cache::flush();

        $hero = $this->heroSection($this->get(route('home'))->assertOk()->getContent());

        $this->assertMatchesRegularExpression(
            '/<div class="hero-slider__controls" data-hero-controls hidden>/',
            $hero
        );
        $this->assertSame(2, substr_count($hero, 'data-hero-slide='));
        $this->assertSame(2, substr_count($hero, 'data-hero-goto='));
        $this->assertSame(5, substr_count($hero, '<button'));
        $this->assertSame(5, substr_count($hero, 'type="button"'));
        $this->assertSame(2, substr_count($hero, 'aria-controls="hero-slider-stage"'));
        $this->assertStringContainsString('aria-controls="hero-slide-0"', $hero);
        $this->assertStringContainsString('aria-controls="hero-slide-1"', $hero);
        $this->assertStringNotContainsString('aria-live', $hero);

        $css = file_get_contents(public_path('css/home.css'));
        $this->assertIsString($css);
        $this->assertStringContainsString('min-height: 44px;', $css);
        $this->assertStringContainsString('aspect-ratio: 5 / 4;', $css);

        Product::query()->where('slug', 'produk-dua')->delete();
        Cache::flush();

        $singleHero = $this->heroSection($this->get(route('home'))->assertOk()->getContent());
        $this->assertStringContainsString('class="hero-slider hero-slider--single"', $singleHero);
        $this->assertStringNotContainsString('data-hero-controls', $singleHero);

        Product::query()->delete();
        Cache::flush();

        $emptyHero = $this->heroSection($this->get(route('home'))->assertOk()->getContent());
        $this->assertStringNotContainsString('data-hero-controls', $emptyHero);
    }

    private function heroSection(string $html): string
    {
        $start = strpos($html, '<section class="hero"');
        $this->assertNotFalse($start);

        $end = strpos($html, '</section>', $start);
        $this->assertNotFalse($end);

        return substr($html, $start, $end - $start);
    }

    private function slideMarkup(string $hero, int $index): string
    {
        $pattern = '/<div class="hero-slider__slide[^"]*"\s+id="hero-slide-'.$index.'"[\s\S]*?<a class="hero-showcase"[\s\S]*?<\/a>\s*<\/div>/';
        $this->assertSame(1, preg_match($pattern, $hero, $matches), 'Markup slide '.$index.' tidak ditemukan.');

        return $matches[0];
    }

    private function slideOpenTag(string $slide): string
    {
        $this->assertSame(1, preg_match('/^<div[^>]*>/s', $slide, $matches));

        return $matches[0];
    }
}
