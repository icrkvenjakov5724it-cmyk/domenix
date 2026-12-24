<?php

namespace Database\Factories;

use App\Models\DomainRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

class RequestNameServerFactory extends Factory
{
    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'domain_request_id' => DomainRequest::factory(),
            'hostname' => fake()->regexify('[A-Za-z0-9]{253}'),
            'position' => fake()->randomDigitNotNull(),
        ];
    }
}
