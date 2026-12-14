<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontendAssetsTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_uses_static_storefront_assets_without_vite()
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('css/base.css')
            ->assertSee('css/storefront.css')
            ->assertSee('js/retro.js')
            ->assertDontSee('@vite');
    }

    public function test_admin_dashboard_uses_static_admin_assets_and_launcher_links()
    {
        $admin = User::factory()->create(['role' => UserRole::ADMIN]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('css/base.css')
            ->assertSee('css/admin.css')
            ->assertSee('Kelola produk')
            ->assertSee('Kelola kategori')
            ->assertSee(route('admin.products.index'), false)
            ->assertSee(route('admin.categories.index'), false)
            ->assertDontSee('@vite');
    }
}
