<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Address;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AddressPagesFrontendTest extends TestCase
{
    use RefreshDatabase;

    private function customer(): User
    {
        return User::factory()->create(['role' => UserRole::CUSTOMER]);
    }

    private function addressFor(User $user, array $overrides = []): Address
    {
        return Address::factory()->create(array_merge([
            'user_id' => $user->id,
        ], $overrides));
    }

    public function test_addresses_index_renders_retro_address_book_layout()
    {
        $customer = $this->customer();
        $default = $this->addressFor($customer, [
            'label' => 'Rumah',
            'recipient_name' => 'Budi Santoso',
            'phone' => '081234567890',
            'province' => 'Jawa Tengah',
            'city' => 'Semarang',
            'district' => 'Banyumanik',
            'postal_code' => '50263',
            'address_line' => 'Jl. Setiabudi No. 10',
            'is_default' => true,
        ]);
        $second = $this->addressFor($customer, [
            'label' => 'Kantor',
            'district' => null,
            'is_default' => false,
        ]);

        $this->actingAs($customer)
            ->get(route('addresses.index'))
            ->assertOk()
            ->assertSee('Alamat pengiriman')
            ->assertSee('Buku alamat')
            ->assertSee('Daftar alamat')
            ->assertSee('Panduan alamat')
            ->assertSee('Kembali ke Checkout')
            ->assertSee('Tambah alamat')
            ->assertSee('2 alamat')
            ->assertSee('css/address-book.css')
            ->assertSee('address-book-card--default', false)
            ->assertSee('--address-book-index: 0', false)
            ->assertSee('--address-book-index: 1', false)
            ->assertSee('Default')
            ->assertSee(route('addresses.edit', $default), false)
            ->assertSee(route('addresses.edit', $second), false)
            ->assertSee('name="_method" value="DELETE"', false)
            ->assertSee("onsubmit=\"return confirm('Hapus alamat ini?');\"", false)
            ->assertSee('action="'.e(route('addresses.destroy', $default)).'"', false)
            ->assertDontSee('bg-white', false)
            ->assertDontSee('text-indigo-', false)
            ->assertDontSee('text-gray-', false)
            ->assertDontSee('js/address-edit.js', false);
    }

    public function test_addresses_index_shows_empty_state_without_guide_panel()
    {
        $customer = $this->customer();

        $this->actingAs($customer)
            ->get(route('addresses.index'))
            ->assertOk()
            ->assertSee('Belum ada alamat tersimpan.')
            ->assertSee('Tambah alamat pertama')
            ->assertSee(route('addresses.create'), false)
            ->assertDontSee('address-book-guide', false)
            ->assertDontSee('Kembali ke Checkout')
            ->assertDontSee('address-book-card', false);
    }

    public function test_addresses_index_formats_address_lines_and_skips_empty_district()
    {
        $customer = $this->customer();
        $this->addressFor($customer, [
            'label' => 'Rumah',
            'district' => null,
            'city' => 'Semarang',
            'province' => 'Jawa Tengah',
            'postal_code' => '50263',
            'address_line' => 'Jl. Setiabudi No. 10',
            'is_default' => true,
        ]);

        $this->actingAs($customer)
            ->get(route('addresses.index'))
            ->assertOk()
            ->assertSee('Jl. Setiabudi No. 10')
            ->assertSee('Semarang, Jawa Tengah 50263')
            ->assertDontSee(', Semarang, Jawa Tengah 50263');
    }

    public function test_edit_address_page_renders_prefilled_form_and_book_assets()
    {
        $customer = $this->customer();
        $address = $this->addressFor($customer, [
            'label' => 'Rumah',
            'recipient_name' => 'Budi Santoso',
            'phone' => '081234567890',
            'province' => 'Jawa Tengah',
            'city' => 'Semarang',
            'district' => 'Banyumanik',
            'postal_code' => '50263',
            'address_line' => 'Jl. Setiabudi No. 10',
            'is_default' => true,
        ]);

        $response = $this->actingAs($customer)
            ->get(route('addresses.edit', $address));

        $response->assertOk()
            ->assertSee('data-address-edit-page', false)
            ->assertSee('Edit Alamat')
            ->assertSee('Label kirim')
            ->assertSee('Simpan Perubahan')
            ->assertSee('Batal')
            ->assertSee(route('addresses.update', $address), false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('value="Rumah"', false)
            ->assertSee('value="Budi Santoso"', false)
            ->assertSee('value="081234567890"', false)
            ->assertSee('value="Jawa Tengah"', false)
            ->assertSee('value="Semarang"', false)
            ->assertSee('value="Banyumanik"', false)
            ->assertSee('value="50263"', false)
            ->assertSee('Jl. Setiabudi No. 10')
            ->assertSee('js/address-edit.js', false)
            ->assertSee('css/address-book.css', false)
            ->assertDontSee('css/address-create.css', false)
            ->assertDontSee('js/address-create.js', false)
            ->assertDontSee('data-address-page', false)
            ->assertDontSee('bg-white', false);

        $html = $response->getContent();

        $this->assertMatchesRegularExpression('/<input[^>]*name="is_default"[^>]*\bchecked\b/s', $html);
        $this->assertSame(1, preg_match('/<form\b[^>]*id="address-edit-form"[^>]*>(.*?)<\/form>/s', $html, $formMatch));
        preg_match_all('/\bname="([^"]+)"/', $formMatch[1], $nameMatches);
        $this->assertSame([
            '_token',
            '_method',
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

    public function test_edit_address_page_shows_validation_errors_and_old_input()
    {
        $customer = $this->customer();
        $address = $this->addressFor($customer, [
            'label' => 'Rumah',
            'recipient_name' => 'Budi Santoso',
            'phone' => '081234567890',
            'province' => 'Jawa Tengah',
            'city' => 'Semarang',
            'district' => 'Banyumanik',
            'postal_code' => '50263',
            'address_line' => 'Jl. Setiabudi No. 10',
            'is_default' => false,
        ]);

        $response = $this->actingAs($customer)
            ->from(route('addresses.edit', $address))
            ->put(route('addresses.update', $address), [
                'label' => '',
                'recipient_name' => 'Nama Baru',
                'phone' => '12345',
                'province' => 'Jawa Timur',
                'city' => 'Surabaya',
                'district' => 'Wonokromo',
                'postal_code' => '12',
                'address_line' => 'Jl. Baru No. 2',
                'is_default' => '1',
            ]);

        $response->assertRedirect(route('addresses.edit', $address));
        $response->assertSessionHasErrors(['label', 'phone', 'postal_code']);

        $response = $this->actingAs($customer)
            ->get(route('addresses.edit', $address));

        $response->assertOk()
            ->assertSee('The label field is required.')
            ->assertSee('The phone format is invalid.')
            ->assertSee('The postal code must be 5 digits.')
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('address-book-field__error', false)
            ->assertSee('id="label-error"', false)
            ->assertSee('id="phone-error"', false)
            ->assertSee('id="postal_code-error"', false)
            ->assertSee('value="Nama Baru"', false)
            ->assertSee('value="Jawa Timur"', false)
            ->assertSee('value="Surabaya"', false)
            ->assertSee('value="Wonokromo"', false)
            ->assertSee('Jl. Baru No. 2');

        $html = $response->getContent();

        $this->assertSame(1, preg_match('/<input[^>]*name="phone"[^>]*value="12345"/s', $html));
        $this->assertSame(1, preg_match('/<input[^>]*name="postal_code"[^>]*value="12"/s', $html));
        $this->assertSame(1, preg_match('/<input[^>]*name="is_default"[^>]*\bchecked\b/s', $html));
    }

    public function test_edit_address_default_checkbox_stays_unchecked_after_failed_validation()
    {
        $customer = $this->customer();
        $address = $this->addressFor($customer, [
            'label' => 'Rumah',
            'recipient_name' => 'Budi Santoso',
            'phone' => '081234567890',
            'province' => 'Jawa Tengah',
            'city' => 'Semarang',
            'district' => 'Banyumanik',
            'postal_code' => '50263',
            'address_line' => 'Jl. Setiabudi No. 10',
            'is_default' => true,
        ]);

        $response = $this->actingAs($customer)
            ->from(route('addresses.edit', $address))
            ->put(route('addresses.update', $address), [
                'label' => 'Rumah',
                'recipient_name' => 'Budi Santoso',
                'phone' => '12345',
                'province' => 'Jawa Tengah',
                'city' => 'Semarang',
                'district' => 'Banyumanik',
                'postal_code' => '50263',
                'address_line' => 'Jl. Setiabudi No. 10',
            ]);

        $response->assertRedirect(route('addresses.edit', $address));
        $response->assertSessionHasErrors(['phone']);

        $response = $this->actingAs($customer)
            ->get(route('addresses.edit', $address));

        $response->assertOk()
            ->assertSee('The phone format is invalid.')
            ->assertSee('value="12345"', false);

        $html = $response->getContent();

        $this->assertSame(0, preg_match('/<input[^>]*name="is_default"[^>]*\bchecked\b/s', $html));
        $this->assertDatabaseHas('addresses', [
            'id' => $address->id,
            'is_default' => true,
        ]);
    }

    public function test_addresses_index_requires_authentication_and_scopes_addresses()
    {
        $owner = $this->customer();
        $other = $this->customer();
        $address = $this->addressFor($owner, ['label' => 'Rumah Pemilik']);

        $this->get(route('addresses.index'))->assertRedirect(route('login'));
        $this->get(route('addresses.edit', $address))->assertRedirect(route('login'));

        $this->actingAs($other)
            ->get(route('addresses.edit', $address))
            ->assertNotFound()
            ->assertDontSee('Rumah Pemilik');

        $this->actingAs($owner)
            ->get(route('addresses.index'))
            ->assertOk()
            ->assertSee('Rumah Pemilik');

        $this->actingAs($other)
            ->get(route('addresses.index'))
            ->assertOk()
            ->assertDontSee('Rumah Pemilik');
    }

    public function test_address_book_static_assets_respect_scope_reduced_motion_and_es5()
    {
        $css = file_get_contents(public_path('css/address-book.css'));
        $js = file_get_contents(public_path('js/address-edit.js'));

        $this->assertIsString($css);
        $this->assertIsString($js);

        $css = preg_replace('/\/\*.*?\*\//s', '', $css);
        $this->assertIsString($css);

        $this->assertDoesNotMatchRegularExpression('/#[0-9A-Fa-f]{3,8}\b/', $css);
        $this->assertStringNotContainsString('@import', $css);
        $this->assertStringNotContainsString('overflow-x', $css);
        $this->assertSame(5, preg_match_all('/@keyframes\s+address-book-/', $css));

        foreach (['rise', 'land', 'bar-in', 'pop', 'stamp-in'] as $name) {
            $this->assertStringContainsString('@keyframes address-book-'.$name.' {', $css);
        }

        $motionStart = strpos($css, '@media (prefers-reduced-motion: reduce)');
        $this->assertIsInt($motionStart);
        $this->assertStringNotContainsString('!important', substr($css, 0, $motionStart));
        $this->assertSame(1, substr_count($css, 'prefers-reduced-motion'));
        $this->assertMatchesRegularExpression('/@media \(prefers-reduced-motion: reduce\)\s*\{.*\}\s*$/s', $css);

        $reduced = substr($css, $motionStart);
        $this->assertStringContainsString('animation: none;', $reduced);
        $this->assertStringContainsString('transition:', $reduced);
        $this->assertStringContainsString('transform: none;', $reduced);

        preg_match_all('/([^{}]+)\{/', $css, $selectorMatches);
        $checkedSelectors = 0;

        foreach ($selectorMatches[1] as $rawSelector) {
            $selectorList = trim($rawSelector);
            if ($selectorList === '' || $selectorList[0] === '@' || preg_match('/^(from|to|[\d.]+%)$/', $selectorList)) {
                continue;
            }

            foreach (explode(',', $selectorList) as $selector) {
                $selector = trim($selector);
                $this->assertMatchesRegularExpression('/^(\.address-book|textarea\.address-book-field__input)/', $selector);
                $checkedSelectors++;
            }
        }

        $this->assertGreaterThan(100, $checkedSelectors);

        $this->assertStringContainsString('(function () {', $js);
        $this->assertStringContainsString('"use strict";', $js);
        $this->assertStringNotContainsString('=>', $js);
        $this->assertStringNotContainsString('const ', $js);
        $this->assertStringNotContainsString('let ', $js);
        $this->assertStringNotContainsString('fetch(', $js);
        $this->assertStringNotContainsString('XMLHttpRequest', $js);
        $this->assertStringNotContainsString('console.', $js);
        $this->assertStringContainsString('data-address-edit-form', $js);
        $this->assertStringContainsString('data-address-edit-submit', $js);
        $this->assertStringContainsString('data-address-edit-submit-label', $js);
        $this->assertStringContainsString("form.querySelector('[aria-invalid=\"true\"]')", $js);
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
        $this->assertStringContainsString('submit.disabled = false;', $js);
        $this->assertStringContainsString('submit.removeAttribute("aria-busy");', $js);
        $this->assertStringContainsString('submitLabel.textContent = defaultLabel;', $js);
    }
}
