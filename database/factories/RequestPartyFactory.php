<?php

namespace Database\Factories;

use App\Models\Contact;
use App\Models\DomainRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

class RequestPartyFactory extends Factory
{
    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'domain_request_id' => DomainRequest::factory(),
            'contact_id' => Contact::factory(),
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
        ];
    }
}
