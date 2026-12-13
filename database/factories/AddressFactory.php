<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class AddressFactory extends Factory
{
    public function definition()
    {
        return [
            'user_id' => User::factory(),
            'label' => $this->faker->randomElement(['Rumah', 'Kantor']),
            'recipient_name' => $this->faker->name(),
            'phone' => '08'.$this->faker->numerify('##########'),
            'province' => 'Jawa Tengah',
            'city' => 'Semarang',
            'district' => $this->faker->randomElement(['Banyumanik', 'Tembalang']),
            'postal_code' => '5026'.$this->faker->randomDigit(),
            'address_line' => $this->faker->streetAddress(),
            'is_default' => false,
        ];
    }
}
