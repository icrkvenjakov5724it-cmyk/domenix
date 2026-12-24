<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\DomainExtension;
use App\Models\DomainRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class DomainFactory extends Factory
{
    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'registration_request_id' => DomainRequest::factory(),
            'customer_id' => Customer::factory(),
            'label' => fake()->regexify('[A-Za-z0-9]{63}'),
            'domain_extension_id' => DomainExtension::factory(),
            'registered_at' => fake()->dateTime(),
            'expires_at' => fake()->dateTime(),
            'registrar_name' => fake()->word(),
            'dns_active' => fake()->boolean(),
            'deleted_from_registry_at' => fake()->dateTime(),
            'deleted_from_registry_by' => User::factory(),
        ];
    }
}
