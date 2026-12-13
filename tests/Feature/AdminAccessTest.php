<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_when_opening_admin_area()
    {
        $response = $this->get('/admin');

        $response->assertRedirect('/login');
    }

    public function test_customer_gets_403_when_opening_admin_area()
    {
        $customer = User::factory()->create(['role' => UserRole::CUSTOMER]);

        $response = $this->actingAs($customer)->get('/admin');

        $response->assertForbidden();
    }

    public function test_admin_can_open_admin_area()
    {
        $admin = User::factory()->create(['role' => UserRole::ADMIN]);

        $response = $this->actingAs($admin)->get('/admin');

        $response->assertStatus(200);
    }

    public function test_admin_is_redirected_to_admin_area_after_login()
    {
        $admin = User::factory()->create(['role' => UserRole::ADMIN]);

        $response = $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/admin');
    }

    public function test_customer_is_redirected_to_home_after_login()
    {
        $customer = User::factory()->create(['role' => UserRole::CUSTOMER]);

        $response = $this->post('/login', [
            'email' => $customer->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/');
    }

    public function test_registration_cannot_escalate_to_admin_via_request_payload()
    {
        $response = $this->post('/register', [
            'name' => 'Calon Admin',
            'email' => 'calon@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => UserRole::ADMIN, // percobaan curang; harus diabaikan
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticated();

        $this->assertDatabaseHas('users', [
            'email' => 'calon@example.com',
            'role' => UserRole::CUSTOMER,
        ]);
    }
}
