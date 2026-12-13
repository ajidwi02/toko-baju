<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminProductImageTest extends TestCase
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

    public function test_admin_can_upload_multiple_images_and_first_becomes_primary()
    {
        $product = Product::factory()->create();

        $response = $this->actingAs($this->admin())->post(
            route('admin.products.images.store', $product),
            [
                'images' => [
                    UploadedFile::fake()->create('depan.jpg', 100, 'image/jpeg'),
                    UploadedFile::fake()->create('belakang.png', 100, 'image/png'),
                ],
            ]
        );

        $response->assertRedirect(route('admin.products.edit', $product));
        $this->assertDatabaseCount('product_images', 2);

        $images = $product->images()->orderBy('sort_order')->get();

        $this->assertTrue($images[0]->is_primary);
        $this->assertFalse($images[1]->is_primary);
        Storage::disk('public')->assertExists($images[0]->image_path);
        Storage::disk('public')->assertExists($images[1]->image_path);
    }

    public function test_new_upload_is_not_primary_when_product_already_has_primary()
    {
        $product = Product::factory()->create();
        ProductImage::factory()->create([
            'product_id' => $product->id,
            'image_path' => 'products/utama.jpg',
            'is_primary' => true,
        ]);

        $this->actingAs($this->admin())->post(
            route('admin.products.images.store', $product),
            ['images' => [UploadedFile::fake()->create('tambahan.jpg', 100, 'image/jpeg')]]
        );

        $newImage = $product->images()->where('image_path', '!=', 'products/utama.jpg')->first();

        $this->assertFalse($newImage->is_primary);
        $this->assertSame(1, $product->images()->where('is_primary', true)->count());
    }

    public function test_images_are_required_on_upload()
    {
        $product = Product::factory()->create();

        $this->actingAs($this->admin())
            ->post(route('admin.products.images.store', $product), [])
            ->assertSessionHasErrors('images');
    }

    public function test_non_image_file_is_rejected()
    {
        $product = Product::factory()->create();

        $this->actingAs($this->admin())
            ->post(route('admin.products.images.store', $product), [
                'images' => [UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf')],
            ])
            ->assertSessionHasErrors('images.0');
    }

    public function test_admin_can_set_primary_image()
    {
        $product = Product::factory()->create();
        $first = ProductImage::factory()->create([
            'product_id' => $product->id,
            'image_path' => 'products/pertama.jpg',
            'is_primary' => true,
            'sort_order' => 0,
        ]);
        $second = ProductImage::factory()->create([
            'product_id' => $product->id,
            'image_path' => 'products/kedua.jpg',
            'is_primary' => false,
            'sort_order' => 1,
        ]);

        $response = $this->actingAs($this->admin())
            ->patch(route('admin.products.images.primary', [$product, $second]));

        $response->assertRedirect(route('admin.products.edit', $product));
        $this->assertFalse($first->fresh()->is_primary);
        $this->assertTrue($second->fresh()->is_primary);
    }

    public function test_deleting_primary_image_promotes_next_and_removes_file()
    {
        $product = Product::factory()->create();
        $primary = ProductImage::factory()->create([
            'product_id' => $product->id,
            'image_path' => 'products/utama.jpg',
            'is_primary' => true,
            'sort_order' => 0,
        ]);
        $next = ProductImage::factory()->create([
            'product_id' => $product->id,
            'image_path' => 'products/cadangan.jpg',
            'is_primary' => false,
            'sort_order' => 1,
        ]);

        Storage::disk('public')->put('products/utama.jpg', 'isi-file');

        $response = $this->actingAs($this->admin())
            ->delete(route('admin.products.images.destroy', [$product, $primary]));

        $response->assertRedirect(route('admin.products.edit', $product));
        $this->assertDatabaseMissing('product_images', ['id' => $primary->id]);
        $this->assertTrue($next->fresh()->is_primary);
        Storage::disk('public')->assertMissing('products/utama.jpg');
    }

    public function test_deleting_non_primary_image_removes_file()
    {
        $product = Product::factory()->create();
        $primary = ProductImage::factory()->create([
            'product_id' => $product->id,
            'image_path' => 'products/utama.jpg',
            'is_primary' => true,
            'sort_order' => 0,
        ]);
        $extra = ProductImage::factory()->create([
            'product_id' => $product->id,
            'image_path' => 'products/ekstra.jpg',
            'is_primary' => false,
            'sort_order' => 1,
        ]);

        Storage::disk('public')->put('products/ekstra.jpg', 'isi-file');

        $this->actingAs($this->admin())
            ->delete(route('admin.products.images.destroy', [$product, $extra]));

        $this->assertDatabaseMissing('product_images', ['id' => $extra->id]);
        $this->assertTrue($primary->fresh()->is_primary);
        Storage::disk('public')->assertMissing('products/ekstra.jpg');
    }

    public function test_image_of_another_product_returns_404()
    {
        $productA = Product::factory()->create();
        $productB = Product::factory()->create();
        $imageB = ProductImage::factory()->create([
            'product_id' => $productB->id,
            'image_path' => 'products/lain.jpg',
        ]);

        $this->actingAs($this->admin())
            ->delete(route('admin.products.images.destroy', [$productA, $imageB]))
            ->assertNotFound();
    }
}
