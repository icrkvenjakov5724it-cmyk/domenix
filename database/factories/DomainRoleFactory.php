<?php

namespace Database\Factories;

use App\Models\Contact;
use App\Models\Domain;
use Illuminate\Database\Eloquent\Factories\Factory;

class DomainRoleFactory extends Factory
{
    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'domain_id' => Domain::factory(),
            'role' => fake()->randomElement(['registrant', 'admin', 'tech', 'billing']),
            'contact_id' => Contact::factory(),
        ];
    }
}
