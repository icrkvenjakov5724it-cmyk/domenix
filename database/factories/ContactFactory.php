<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ContactFactory extends Factory
{
    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'type' => fake()->randomElement(['individual', 'company']),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'company_name' => fake()->word(),
            'registration_number' => fake()->regexify('[A-Za-z0-9]{20}'),
            'street' => fake()->streetName(),
            'city' => fake()->city(),
            'postal_code' => fake()->postcode(),
            'country' => fake()->countryCode(),
            'email' => fake()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'updated_by' => User::factory(),
        ];
    }
}
