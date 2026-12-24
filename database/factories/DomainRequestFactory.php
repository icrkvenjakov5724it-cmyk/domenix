<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\DomainExtension;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class DomainRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'type' => fake()->randomElement(['registration', 'renewal']),
            'status' => fake()->randomElement(['submitted', 'ready', 'forwarded', 'registered', 'renewed', 'rejected', 'failed']),
            'customer_id' => Customer::factory(),
            'submitted_by' => User::factory(),
            'domain_label' => fake()->regexify('[A-Za-z0-9]{63}'),
            'domain_extension_id' => DomainExtension::factory(),
            'domain_id' => fake()->randomNumber(),
            'years' => fake()->randomDigitNotNull(),
            'rejection_reason' => fake()->text(),
            'failure_reason' => fake()->text(),
            'submitted_at' => fake()->dateTime(),
        ];
    }
}
