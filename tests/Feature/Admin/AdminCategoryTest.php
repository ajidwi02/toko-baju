<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCategoryTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => UserRole::ADMIN]);
    }

    public function test_customer_cannot_access_category_management()
    {
        $customer = User::factory()->create(['role' => UserRole::CUSTOMER]);

        $this->actingAs($customer)
            ->get(route('admin.categories.index'))
            ->assertForbidden();
    }

    public function test_admin_can_view_category_index_and_create_form()
    {
        $this->actingAs($this->admin())
            ->get(route('admin.categories.index'))
            ->assertOk()
            ->assertSee('Kategori');

        $this->actingAs($this->admin())
            ->get(route('admin.categories.create'))
            ->assertOk()
            ->assertSee('Tambah Kategori');
    }

    public function test_admin_can_view_category_edit_form()
    {
        $category = Category::factory()->create(['name' => 'Kaos Polos', 'slug' => 'kaos-polos']);

        $this->actingAs($this->admin())
            ->get(route('admin.categories.edit', $category))
            ->assertOk()
            ->assertSee('Kaos Polos')
            ->assertSee('kaos-polos');
    }

    public function test_admin_can_store_category_with_auto_slug()
    {
        $response = $this->actingAs($this->admin())->post(route('admin.categories.store'), [
            'name' => 'Kaos Polos',
            'description' => 'Kategori kaos.',
        ]);

        $response->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseHas('categories', [
            'name' => 'Kaos Polos',
            'slug' => 'kaos-polos',
        ]);
    }

    public function test_category_slug_is_unique()
    {
        Category::factory()->create(['name' => 'Kaos Polos', 'slug' => 'kaos-polos']);

        $this->actingAs($this->admin())->post(route('admin.categories.store'), [
            'name' => 'Kaos Polos',
        ]);

        $this->assertDatabaseHas('categories', [
            'name' => 'Kaos Polos',
            'slug' => 'kaos-polos-1',
        ]);
    }

    public function test_category_name_is_required()
    {
        $this->actingAs($this->admin())
            ->post(route('admin.categories.store'), ['name' => ''])
            ->assertSessionHasErrors('name');
    }

    public function test_admin_can_update_category_and_slug_regenerates_when_name_changes()
    {
        $category = Category::factory()->create(['name' => 'Kaos', 'slug' => 'kaos']);

        $response = $this->actingAs($this->admin())->put(route('admin.categories.update', $category), [
            'name' => 'Kaos Premium',
            'description' => 'Diperbarui.',
        ]);

        $response->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Kaos Premium',
            'slug' => 'kaos-premium',
        ]);
    }

    public function test_category_with_products_cannot_be_deleted()
    {
        $category = Category::factory()->create();
        Product::factory()->create(['category_id' => $category->id]);

        $response = $this->actingAs($this->admin())
            ->delete(route('admin.categories.destroy', $category));

        $response->assertRedirect(route('admin.categories.index'));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_category_with_only_soft_deleted_products_still_cannot_be_deleted()
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);
        $product->delete();

        $response = $this->actingAs($this->admin())
            ->delete(route('admin.categories.destroy', $category));

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_empty_category_can_be_deleted()
    {
        $category = Category::factory()->create();

        $response = $this->actingAs($this->admin())
            ->delete(route('admin.categories.destroy', $category));

        $response->assertRedirect(route('admin.categories.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }
}
