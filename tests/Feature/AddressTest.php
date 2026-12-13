<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Address;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AddressTest extends TestCase
{
    use RefreshDatabase;

    private function customer(): User
    {
        return User::factory()->create(['role' => UserRole::CUSTOMER]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'label' => 'Rumah',
            'recipient_name' => 'Budi Santoso',
            'phone' => '081234567890',
            'province' => 'Jawa Tengah',
            'city' => 'Semarang',
            'district' => 'Banyumanik',
            'postal_code' => '50263',
            'address_line' => 'Jl. Setiabudi No. 10',
        ], $overrides);
    }

    public function test_guest_cannot_manage_addresses()
    {
        $this->get(route('addresses.index'))->assertRedirect(route('login'));
        $this->post(route('addresses.store'), $this->payload())->assertRedirect(route('login'));
    }

    public function test_customer_can_view_only_own_addresses()
    {
        $customer = $this->customer();
        $other = $this->customer();

        Address::factory()->create(['user_id' => $customer->id, 'label' => 'Rumah Sendiri']);
        Address::factory()->create(['user_id' => $other->id, 'label' => 'Rumah Orang Lain']);

        $this->actingAs($customer)
            ->get(route('addresses.index'))
            ->assertOk()
            ->assertSee('Rumah Sendiri')
            ->assertDontSee('Rumah Orang Lain');
    }

    public function test_first_address_becomes_default_automatically()
    {
        $customer = $this->customer();

        $this->actingAs($customer)
            ->post(route('addresses.store'), $this->payload())
            ->assertRedirect(route('addresses.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('addresses', [
            'user_id' => $customer->id,
            'label' => 'Rumah',
            'is_default' => true,
        ]);
    }

    public function test_setting_new_address_as_default_unsets_previous_default()
    {
        $customer = $this->customer();
        $first = Address::factory()->create([
            'user_id' => $customer->id,
            'label' => 'Lama',
            'is_default' => true,
        ]);

        $this->actingAs($customer)
            ->post(route('addresses.store'), $this->payload(['label' => 'Baru', 'is_default' => 1]))
            ->assertRedirect(route('addresses.index'));

        $this->assertFalse($first->fresh()->is_default);
        $this->assertDatabaseHas('addresses', [
            'user_id' => $customer->id,
            'label' => 'Baru',
            'is_default' => true,
        ]);
        $this->assertSame(1, Address::query()
            ->where('user_id', $customer->id)
            ->where('is_default', true)
            ->count());
    }

    public function test_customer_can_update_own_address()
    {
        $customer = $this->customer();
        $address = Address::factory()->create(['user_id' => $customer->id]);

        $this->actingAs($customer)
            ->put(route('addresses.update', $address), $this->payload([
                'label' => 'Kantor',
                'city' => 'Yogyakarta',
                'is_default' => 1,
            ]))
            ->assertRedirect(route('addresses.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('addresses', [
            'id' => $address->id,
            'label' => 'Kantor',
            'city' => 'Yogyakarta',
            'is_default' => true,
        ]);
    }

    public function test_address_validation_requires_fields()
    {
        $customer = $this->customer();

        $this->actingAs($customer)
            ->post(route('addresses.store'), [])
            ->assertSessionHasErrors([
                'label',
                'recipient_name',
                'phone',
                'province',
                'city',
                'postal_code',
                'address_line',
            ]);
    }

    public function test_customer_cannot_edit_or_update_another_users_address()
    {
        $customer = $this->customer();
        $other = $this->customer();
        $address = Address::factory()->create(['user_id' => $other->id, 'label' => 'Rahasia']);

        $this->actingAs($customer)
            ->get(route('addresses.edit', $address))
            ->assertNotFound();

        $this->actingAs($customer)
            ->put(route('addresses.update', $address), $this->payload(['label' => 'Diubah']))
            ->assertNotFound();

        $this->assertDatabaseHas('addresses', ['id' => $address->id, 'label' => 'Rahasia']);
    }

    public function test_customer_cannot_delete_another_users_address()
    {
        $customer = $this->customer();
        $other = $this->customer();
        $address = Address::factory()->create(['user_id' => $other->id]);

        $this->actingAs($customer)
            ->delete(route('addresses.destroy', $address))
            ->assertNotFound();

        $this->assertDatabaseHas('addresses', ['id' => $address->id]);
    }

    public function test_customer_can_delete_own_non_default_address()
    {
        $customer = $this->customer();
        Address::factory()->create(['user_id' => $customer->id, 'is_default' => true]);
        $address = Address::factory()->create(['user_id' => $customer->id, 'is_default' => false]);

        $this->actingAs($customer)
            ->delete(route('addresses.destroy', $address))
            ->assertRedirect(route('addresses.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('addresses', ['id' => $address->id]);
    }

    public function test_deleting_default_address_promotes_newest_remaining()
    {
        $customer = $this->customer();
        $default = Address::factory()->create(['user_id' => $customer->id, 'is_default' => true]);
        $newest = Address::factory()->create(['user_id' => $customer->id, 'is_default' => false]);

        $this->actingAs($customer)
            ->delete(route('addresses.destroy', $default))
            ->assertRedirect(route('addresses.index'));

        $this->assertTrue($newest->fresh()->is_default);
    }
}
