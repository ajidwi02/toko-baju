<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HomeHeroSeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_hero_shows_latest_active_product_with_primary_image_and_detail_link()
    {
        $category = Category::factory()->create([
            'name' => 'Kaos',
            'slug' => 'kaos',
        ]);

        Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Kaos Lama',
            'slug' => 'kaos-lama',
        ]);

        $latest = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Kaos Baru',
            'slug' => 'kaos-baru',
        ]);

        ProductImage::factory()->create([
            'product_id' => $latest->id,
            'image_path' => 'products/kaos-baru.jpg',
            'is_primary' => true,
            'sort_order' => 1,
        ]);

        Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Kaos Nonaktif',
            'slug' => 'kaos-nonaktif',
            'is_active' => false,
        ]);

        Cache::flush();

        $html = $this->get(route('home'))->assertOk()->getContent();
        $hero = $this->heroSection($html);

        $this->assertStringContainsString('Produk terbaru', $hero);
        $this->assertStringContainsString('Kaos Baru', $hero);
        $this->assertStringContainsString('Kaos', $hero);
        $this->assertStringContainsString('Lihat detail produk', $hero);
        $this->assertStringContainsString('href="'.route('products.show', 'kaos-baru').'"', $hero);
        $this->assertStringContainsString('src="'.Storage::url('products/kaos-baru.jpg').'"', $hero);
        $this->assertStringContainsString('class="hero__tee"', $hero);
        $this->assertStringContainsString('onerror="this.remove()"', $hero);
        $this->assertLessThan(strpos($hero, '<img'), strpos($hero, 'class="hero__tee"'));
        $this->assertStringContainsString('loading="eager"', $hero);
        $this->assertStringContainsString('fetchpriority="high"', $hero);
        $this->assertStringContainsString('decoding="async"', $hero);
        $this->assertStringContainsString('width="480"', $hero);
        $this->assertStringContainsString('height="480"', $hero);
        $this->assertStringContainsString('alt="Kaos Baru (Kaos)"', $hero);
        $this->assertStringNotContainsString('Kaos Nonaktif', $hero);
        $this->assertSame(2, substr_count($hero, 'data-hero-slide='));
        $this->assertStringContainsString('aria-label="1 dari 2: Kaos Baru"', $hero);
        $this->assertStringContainsString('aria-label="2 dari 2: Kaos Lama"', $hero);
        $this->assertStringContainsString('href="'.route('products.show', 'kaos-lama').'"', $hero);
        $this->assertLessThan(strpos($hero, 'Kaos Lama'), strpos($hero, 'Kaos Baru'));
        $this->assertSame(1, substr_count($hero, 'loading="eager"'));
        $this->assertSame(1, substr_count($hero, 'fetchpriority="high"'));
        $this->assertSame(0, substr_count($hero, 'loading="lazy"'));
    }

    public function test_hero_uses_svg_fallback_when_no_products_or_no_primary_image()
    {
        $html = $this->get(route('home'))->assertOk()->getContent();
        $hero = $this->heroSection($html);

        $this->assertStringContainsString('class="hero-showcase hero-showcase--empty"', $hero);
        $this->assertStringContainsString('class="hero__tee"', $hero);
        $this->assertStringNotContainsString('<img', $hero);
        $this->assertStringNotContainsString('<a class="hero-showcase"', $hero);
        $this->assertStringNotContainsString('Produk terbaru', $hero);
        $this->assertStringNotContainsString('hero-tag', $hero);
        $this->assertStringNotContainsString('data-hero-slider', $hero);
        $this->assertStringNotContainsString('data-hero-controls', $hero);

        $category = Category::factory()->create([
            'name' => 'Kaos',
            'slug' => 'kaos',
        ]);

        Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Produk Tanpa Gambar',
            'slug' => 'produk-tanpa-gambar',
            'price' => 88000,
        ]);

        Cache::flush();

        $html = $this->get(route('home'))->assertOk()->getContent();
        $hero = $this->heroSection($html);

        $this->assertStringContainsString('<a class="hero-showcase"', $hero);
        $this->assertStringContainsString('href="'.route('products.show', 'produk-tanpa-gambar').'"', $hero);
        $this->assertStringContainsString('hero__tee', $hero);
        $this->assertStringContainsString('Produk Tanpa Gambar', $hero);
        $this->assertStringContainsString('Rp 88.000', $hero);
        $this->assertStringNotContainsString('<img', $hero);
        $this->assertStringContainsString('class="hero-price"', $hero);
        $this->assertStringNotContainsString('hero-tag', $hero);
        $this->assertStringContainsString('Mulai dari', $hero);
        $this->assertStringContainsString('hero-slider hero-slider--single', $hero);
        $this->assertStringNotContainsString('data-hero-slider', $hero);
        $this->assertStringNotContainsString('data-hero-controls', $hero);
    }

    public function test_home_renders_home_only_seo_meta_canonical_open_graph_and_json_ld()
    {
        $category = Category::factory()->create([
            'name' => 'Kaos',
            'slug' => 'kaos',
        ]);

        Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Kaos Dua',
            'slug' => 'kaos-dua',
            'price' => 149000,
        ]);

        $heroProduct = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Kaos Satu',
            'slug' => 'kaos-satu',
            'price' => 99000,
        ]);

        ProductImage::factory()->create([
            'product_id' => $heroProduct->id,
            'image_path' => 'products/kaos-satu.jpg',
            'is_primary' => true,
            'sort_order' => 1,
        ]);

        Cache::flush();

        $response = $this->get(route('home'));
        $response->assertOk();
        $html = $response->getContent();

        $metaTitle = 'Toko Baju Online | Kaos, Kemeja, dan Jaket Retro';
        $metaDescription = 'Toko baju online dengan kaos, kemeja, dan jaket bergaya katalog cetak retro. Lihat koleksi terbaru, cek harga, lalu pesan langsung dari halaman produk.';
        $metaImage = url(Storage::url('products/kaos-satu.jpg'));

        $this->assertSame(48, strlen($metaTitle));
        $this->assertSame(151, strlen($metaDescription));

        $response->assertSee('<title>'.$metaTitle.'</title>', false)
            ->assertSee('<meta name="description" content="'.e($metaDescription).'">', false)
            ->assertSee('<link rel="canonical" href="'.route('home').'">', false)
            ->assertSee('<meta property="og:type" content="website">', false)
            ->assertSee('<meta property="og:site_name" content="Toko Baju Online">', false)
            ->assertSee('<meta property="og:locale" content="id_ID">', false)
            ->assertSee('<meta property="og:title" content="'.e($metaTitle).'">', false)
            ->assertSee('<meta property="og:description" content="'.e($metaDescription).'">', false)
            ->assertSee('<meta property="og:url" content="'.route('home').'">', false)
            ->assertSee('<meta name="twitter:card" content="summary_large_image">', false)
            ->assertSee('<meta name="twitter:title" content="'.e($metaTitle).'">', false)
            ->assertSee('<meta name="twitter:description" content="'.e($metaDescription).'">', false)
            ->assertSee('<meta property="og:image" content="'.$metaImage.'">', false)
            ->assertSee('<meta property="og:image:alt" content="Kaos Satu (Kaos)">', false)
            ->assertSee('<meta name="twitter:image" content="'.$metaImage.'">', false);

        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertSame(1, preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $matches));

        $json = $matches[1];
        $data = json_decode($json, true);
        $this->assertIsArray($data);
        $this->assertSame('https://schema.org', $data['@context'] ?? null);

        $graph = $data['@graph'] ?? [];
        $this->assertIsArray($graph);

        $website = null;
        $itemList = null;

        foreach ($graph as $node) {
            $type = $node['@type'] ?? null;

            if ($type === 'WebSite') {
                $website = $node;
            }

            if ($type === 'ItemList') {
                $itemList = $node;
            }
        }

        $this->assertNotNull($website);
        $this->assertSame(route('home').'#website', $website['@id']);
        $this->assertSame(route('home'), $website['url']);
        $this->assertSame('Toko Baju Online', $website['name']);
        $this->assertSame('id-ID', $website['inLanguage']);
        $this->assertSame('SearchAction', $website['potentialAction']['@type'] ?? null);
        $this->assertStringContainsString(
            route('products.index').'?q={search_term_string}',
            $website['potentialAction']['target'] ?? ''
        );
        $this->assertSame('required name=search_term_string', $website['potentialAction']['query-input'] ?? null);

        $this->assertNotNull($itemList);
        $this->assertSame('Produk terbaru Toko Baju Online', $itemList['name']);
        $elements = $itemList['itemListElement'];
        $this->assertCount(2, $elements);

        $this->assertSame(1, $elements[0]['position']);
        $this->assertSame('Kaos Satu', $elements[0]['name']);
        $this->assertSame(route('products.show', 'kaos-satu'), $elements[0]['url']);
        $this->assertSame(2, $elements[1]['position']);
        $this->assertSame('Kaos Dua', $elements[1]['name']);
        $this->assertSame(route('products.show', 'kaos-dua'), $elements[1]['url']);

        $this->get(route('products.index'))
            ->assertOk()
            ->assertDontSee('<meta name="description"', false)
            ->assertDontSee('rel="canonical"', false)
            ->assertDontSee('og:title', false)
            ->assertDontSee('application/ld+json', false);
    }

    public function test_hero_and_json_ld_escape_untrusted_product_and_category_text()
    {
        $categoryName = '</script><script>alert("cat")</script> & "Kaos"';
        $category = Category::factory()->create([
            'name' => $categoryName,
            'slug' => 'kaos-xss',
        ]);

        $productName = '</script><script>alert("hero")</script> & "Kaos"';
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => $productName,
            'slug' => 'kaos-xss',
            'price' => 129000,
        ]);

        ProductImage::factory()->create([
            'product_id' => $product->id,
            'image_path' => 'products/kaos-xss.jpg',
            'is_primary' => true,
            'sort_order' => 1,
        ]);

        Cache::flush();

        $response = $this->get(route('home'));
        $response->assertOk();
        $html = $response->getContent();
        $hero = $this->heroSection($html);

        $response->assertDontSee('<script>alert("hero")</script>', false)
            ->assertDontSee('<script>alert("cat")</script>', false)
            ->assertDontSee('</script><script>', false)
            ->assertSee(e($productName), false)
            ->assertSee(e($categoryName), false);

        $this->assertStringContainsString(e($productName), $hero);
        $this->assertStringContainsString(e($categoryName), $hero);
        $this->assertStringContainsString('href="'.route('products.show', 'kaos-xss').'"', $hero);
        $this->assertSame(1, substr_count($html, '<h1'));

        $this->assertSame(1, preg_match('/<meta property="og:image:alt" content="([^"]*)">/', $html, $altMatches));
        $this->assertSame(e($productName).' ('.e($categoryName).')', $altMatches[1]);

        $this->assertSame(1, preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $matches));
        $json = $matches[1];
        $this->assertStringNotContainsString('</script>', $json);
        $this->assertStringNotContainsString('<script', $json);
        $this->assertStringNotContainsString('</script><script>', $json);

        $data = json_decode($json, true);
        $this->assertIsArray($data);

        $itemList = null;

        foreach ($data['@graph'] as $node) {
            if (($node['@type'] ?? null) === 'ItemList') {
                $itemList = $node;
            }
        }

        $this->assertNotNull($itemList);
        $this->assertSame($productName, $itemList['itemListElement'][0]['name']);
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
