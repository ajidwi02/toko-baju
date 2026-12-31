<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginPageFrontendTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_uses_dedicated_retro_layout_and_assets()
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('css/base.css')
            ->assertSee('css/auth.css')
            ->assertSee('js/auth.js')
            ->assertSee('auth-poster', false)
            ->assertSee('auth-slip', false)
            ->assertSee('Nota masuk')
            ->assertDontSee('@vite', false)
            ->assertDontSee('min-h-screen', false);
    }

    public function test_login_form_keeps_auth_contract_and_accessibility_attributes()
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('action="'.e(route('login')).'"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('autocomplete="email"', false)
            ->assertSee('autocomplete="current-password"', false)
            ->assertSee('name="remember"', false)
            ->assertSee('data-auth-form', false)
            ->assertSee('data-password-toggle', false)
            ->assertSee('aria-label="Tampilkan kata sandi"', false)
            ->assertSee('href="'.e(route('password.request')).'"', false)
            ->assertSee('href="'.e(route('register')).'"', false);
    }

    public function test_invalid_credentials_show_error_summary_and_invalid_field_state()
    {
        $user = User::factory()->create();

        $this->from(route('login'))
            ->followingRedirects()
            ->post(route('login'), [
                'email' => $user->email,
                'password' => 'salah',
            ])
            ->assertOk()
            ->assertSee('Periksa kembali isian Anda.')
            ->assertSee('role="alert"', false)
            ->assertSee('aria-invalid="true"', false);
    }
}
