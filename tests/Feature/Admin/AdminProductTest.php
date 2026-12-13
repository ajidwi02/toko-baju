<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminProductTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => UserRole::ADMIN]);
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Kaos Polos Hitam',
            'category_id' => Category::factory()->create()->id,
            'description' => 'Kaos katun combed.',
            'price' => 149000,
            'weight_gram' => 250,
            'is_active' => '1',
        ], $overrides);
    }

    public function test_customer_cannot_access_product_management()
    {
        $customer = User::factory()->create(['role' => UserRole::CUSTOMER]);

        $this->actingAs($customer)
            ->get(route('admin.products.index'))
            ->assertForbidden();
    }

    public function test_admin_can_view_product_index_with_search()
    {
        $category = Category::factory()->create();

        Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Alpha Shirt',
            'slug' => 'alpha-shirt',
        ]);
        Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Beta Pants',
            'slug' => 'beta-pants',
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('Alpha Shirt')
            ->assertSee('Beta Pants');

        $this->actingAs($this->admin())
            ->get(route('admin.products.index', ['q' => 'Alpha']))
            ->assertOk()
            ->assertSee('Alpha Shirt')
            ->assertDontSee('Beta Pants');
    }

    public function test_admin_can_view_product_edit_page_with_variants_and_images()
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->create(['product_id' => $product->id]);
        ProductImage::factory()->create([
            'product_id' => $product->id,
            'image_path' => 'products/edit-page.jpg',
            'is_primary' => true,
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('Data Produk')
            ->assertSee('Gambar Produk')
            ->assertSee('Tambah Varian');
    }

    public function test_admin_can_create_product_with_auto_slug_and_price_in_rupiah()
    {
        $payload = $this->validPayload();

        $response = $this->actingAs($this->admin())
            ->post(route('admin.products.store'), $payload);

        $product = Product::first();

        $response->assertRedirect(route('admin.products.edit', $product));

        $this->assertDatabaseHas('products', [
            'name' => 'Kaos Polos Hitam',
            'slug' => 'kaos-polos-hitam',
            'price' => 149000,
            'weight_gram' => 250,
            'is_active' => true,
        ]);
    }

    public function test_product_creation_validates_required_fields()
    {
        $this->actingAs($this->admin())
            ->post(route('admin.products.store'), [])
            ->assertSessionHasErrors(['name', 'category_id', 'price', 'weight_gram']);
    }

    public function test_product_price_must_be_an_integer()
    {
        $payload = $this->validPayload(['price' => '149.000']);

        $this->actingAs($this->admin())
            ->post(route('admin.products.store'), $payload)
            ->assertSessionHasErrors('price');
    }

    public function test_admin_can_update_product_and_slug_regenerates_when_name_changes()
    {
        $product = Product::factory()->create([
            'name' => 'Kaos Lama',
            'slug' => 'kaos-lama',
        ]);

        $response = $this->actingAs($this->admin())->put(route('admin.products.update', $product), [
            'name' => 'Kaos Baru',
            'category_id' => $product->category_id,
            'description' => 'Deskripsi baru.',
            'price' => 159000,
            'weight_gram' => 300,
            // is_active sengaja tidak dikirim -> checkbox tidak dicentang
        ]);

        $response->assertRedirect(route('admin.products.edit', $product));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Kaos Baru',
            'slug' => 'kaos-baru',
            'price' => 159000,
            'is_active' => false,
        ]);
    }

    public function test_product_slug_stays_unique_even_against_soft_deleted_products()
    {
        $old = Product::factory()->create(['name' => 'Kaos Polos', 'slug' => 'kaos-polos']);
        $old->delete();

        $this->actingAs($this->admin())->post(route('admin.products.store'), $this->validPayload([
            'name' => 'Kaos Polos',
        ]));

        $this->assertDatabaseHas('products', ['slug' => 'kaos-polos-1']);
        $this->assertSame(2, Product::withTrashed()->where('name', 'Kaos Polos')->count());
    }

    public function test_product_destroy_is_soft_delete()
    {
        $product = Product::factory()->create();

        $response = $this->actingAs($this->admin())
            ->delete(route('admin.products.destroy', $product));

        $response->assertRedirect(route('admin.products.index'));

        $this->assertSoftDeleted('products', ['id' => $product->id]);
    }
}
