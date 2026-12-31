<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Address;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AddressCreatePageFrontendTest extends TestCase
{
    use RefreshDatabase;

    private function customer(): User
    {
        return User::factory()->create(['role' => UserRole::CUSTOMER]);
    }

    public function test_create_address_page_uses_retro_label_layout_and_scoped_assets()
    {
        $this->get(route('addresses.create'))->assertRedirect(route('login'));

        $customer = $this->customer();

        $this->actingAs($customer)
            ->get(route('addresses.create'))
            ->assertOk()
            ->assertSee('data-address-page', false)
            ->assertSee('address-steps', false)
            ->assertSee('address-sheet', false)
            ->assertSee('address-guide', false)
            ->assertSee('Formulir pengiriman')
            ->assertSee('Tambah alamat')
            ->assertSee('Sebelum kirim')
            ->assertSee('KIRIM')
            ->assertSee('Simpan Alamat')
            ->assertSee('css/address-create.css')
            ->assertSee('js/address-create.js')
            ->assertSee('action="'.e(route('addresses.store')).'"', false)
            ->assertSee('href="'.e(route('addresses.index')).'"', false)
            ->assertSee('href="'.e(route('cart.index')).'"', false)
            ->assertDontSee('rounded-lg bg-white')
            ->assertDontSee('min-w-full')
            ->assertDontSee('sm:col-span-2');
    }

    public function test_create_address_page_keeps_form_contract_and_accessible_fields()
    {
        $customer = $this->customer();

        $response = $this->actingAs($customer)
            ->withSession(['_old_input' => [
                'label' => 'Kantor',
                'recipient_name' => 'Budi Lama',
                'phone' => '081234567890',
                'province' => 'Jawa Tengah',
                'city' => 'Semarang',
                'district' => 'Banyumanik',
                'postal_code' => '50263',
                'address_line' => 'Jl. Lama No. 1',
                'is_default' => '1',
            ]])
            ->get(route('addresses.create'));

        $response->assertOk()
            ->assertSee('id="address-form"', false)
            ->assertSee('data-address-form', false)
            ->assertSee('data-address-submit', false)
            ->assertSee('data-address-submit-label', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="label"', false)
            ->assertSee('name="recipient_name"', false)
            ->assertSee('name="phone"', false)
            ->assertSee('name="province"', false)
            ->assertSee('name="city"', false)
            ->assertSee('name="district"', false)
            ->assertSee('name="postal_code"', false)
            ->assertSee('name="address_line"', false)
            ->assertSee('name="is_default" value="1"', false)
            ->assertSee('autocomplete="name"', false)
            ->assertSee('autocomplete="tel"', false)
            ->assertSee('inputmode="numeric"', false)
            ->assertSee('pattern="08[0-9]{8,13}"', false)
            ->assertSee('pattern="[0-9]{5}"', false)
            ->assertSee('maxlength="50"', false)
            ->assertSee('id="phone-hint"', false)
            ->assertSee('id="postal_code-hint"', false)
            ->assertSee('aria-describedby="phone-hint', false)
            ->assertSee('aria-describedby="postal_code-hint', false)
            ->assertSee('aria-describedby="is_default-hint', false)
            ->assertSee('value="Kantor"', false)
            ->assertSee('value="Budi Lama"', false)
            ->assertSee('value="081234567890"', false)
            ->assertSee('value="Jawa Tengah"', false)
            ->assertSee('value="Semarang"', false)
            ->assertSee('value="Banyumanik"', false)
            ->assertSee('value="50263"', false)
            ->assertSee('Jl. Lama No. 1')
            ->assertDontSee('name="image"', false);

        $html = $response->getContent();

        $this->assertMatchesRegularExpression('/<input[^>]*name="is_default"[^>]*\bchecked\b/s', $html);

        $this->assertSame(1, preg_match('/<form\b[^>]*id="address-form"[^>]*>(.*?)<\/form>/s', $html, $formMatch));
        preg_match_all('/\bname="([^"]+)"/', $formMatch[1], $nameMatches);
        $this->assertSame([
            '_token',
            'label',
            'recipient_name',
            'phone',
            'province',
            'city',
            'district',
            'postal_code',
            'address_line',
            'is_default',
        ], $nameMatches[1]);
    }

    public function test_create_address_page_preserves_old_input_and_shows_validation_errors()
    {
        $customer = $this->customer();

        $response = $this->actingAs($customer)
            ->from(route('addresses.create'))
            ->post(route('addresses.store'), ['label' => 'Kantor']);

        $response->assertRedirect(route('addresses.create'));
        $response->assertSessionHasErrors([
            'recipient_name',
            'phone',
            'province',
            'city',
            'postal_code',
            'address_line',
        ]);

        $response = $this->actingAs($customer)
            ->get(route('addresses.create'));

        $response->assertOk()
            ->assertSee('Periksa kembali input Anda')
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('id="recipient_name-error"', false)
            ->assertSee('id="phone-error"', false)
            ->assertSee('id="postal_code-error"', false)
            ->assertSee('value="Kantor"', false)
            ->assertDontSee('id="label-error"', false);

        $html = $response->getContent();
        $this->assertStringContainsString('aria-describedby="recipient_name-error"', $html);
        $this->assertMatchesRegularExpression('/aria-describedby="[^"]*phone-hint[^"]*phone-error[^"]*"/', $html);
        $this->assertMatchesRegularExpression('/aria-describedby="[^"]*postal_code-hint[^"]*postal_code-error[^"]*"/', $html);
        $this->assertStringNotContainsString('aria-describedby="label-error"', $html);

        $this->assertDatabaseCount('addresses', 0);
    }

    public function test_create_address_page_static_assets_respect_reduced_motion_and_es5()
    {
        $css = file_get_contents(public_path('css/address-create.css'));
        $js = file_get_contents(public_path('js/address-create.js'));

        $this->assertIsString($css);
        $this->assertIsString($js);
        $this->assertMatchesRegularExpression('/@media \(prefers-reduced-motion: reduce\)/', $css);
        $this->assertStringContainsString('.address-sheet', $css);
        $this->assertStringContainsString('.address-steps', $css);
        $this->assertStringContainsString('.address-submit', $css);
        $this->assertMatchesRegularExpression('/\.address-crumbs a::after,\s*\.address-step--done a::after\s*\{[^}]*min-width:\s*44px;[^}]*height:\s*44px;/s', $css);
        $this->assertMatchesRegularExpression('/\.address-check__label\s*\{[^}]*min-height:\s*44px;/s', $css);
        $this->assertStringContainsString('.address-check__label::before', $css);
        $this->assertMatchesRegularExpression('/\.address-cancel\s*\{[^}]*min-width:\s*44px;[^}]*min-height:\s*44px;/s', $css);
        $this->assertStringNotContainsString('=>', $js);
        $this->assertStringNotContainsString('const ', $js);
        $this->assertStringNotContainsString('let ', $js);
        $this->assertStringNotContainsString('XMLHttpRequest', $js);
        $this->assertStringNotContainsString('fetch(', $js);
        $this->assertStringContainsString('data-address-form', $js);
        $this->assertStringContainsString('Menyimpan...', $js);
        $this->assertStringContainsString('form.querySelector(\'[aria-invalid="true"]\')', $js);
        $this->assertStringContainsString('invalid.focus();', $js);
        $this->assertStringContainsString('form.addEventListener("submit", function (event) {', $js);
        $this->assertStringContainsString('if (submitting) {', $js);
        $this->assertStringContainsString('event.preventDefault();', $js);
        $this->assertStringContainsString('form.classList.add("is-submitting");', $js);
        $this->assertStringContainsString('submit.setAttribute("aria-busy", "true");', $js);
        $this->assertStringContainsString('submitLabel.textContent = "Menyimpan...";', $js);
        $this->assertStringContainsString('window.setTimeout(function () {', $js);
        $this->assertStringContainsString('submit.disabled = true;', $js);
        $this->assertStringContainsString('window.addEventListener("pageshow", function (event) {', $js);
        $this->assertStringContainsString('if (!event.persisted) {', $js);
        $this->assertStringContainsString('submitting = false;', $js);
        $this->assertStringContainsString('submit.disabled = false;', $js);
        $this->assertStringContainsString('submit.removeAttribute("aria-busy");', $js);
        $this->assertStringContainsString('submitLabel.textContent = defaultLabel;', $js);
    }

    public function test_edit_address_page_does_not_load_create_page_assets()
    {
        $customer = $this->customer();
        $address = Address::factory()->create(['user_id' => $customer->id]);

        $this->actingAs($customer)
            ->get(route('addresses.edit', $address))
            ->assertOk()
            ->assertSee('Edit Alamat')
            ->assertDontSee('css/address-create.css')
            ->assertDontSee('js/address-create.js')
            ->assertDontSee('data-address-page', false);
    }
}
