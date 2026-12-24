<?php

namespace Database\Factories;

use App\Models\DomainRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

class RequestSnapshotFactory extends Factory
{
    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'domain_request_id' => DomainRequest::factory(),
            'kind' => fake()->randomElement(['submitted', 'sent']),
            'payload' => '{}',
            'created_at' => fake()->dateTime(),
        ];
    }
}
