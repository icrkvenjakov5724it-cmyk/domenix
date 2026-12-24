<?php

namespace Database\Factories;

use App\Models\DomainRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProcessingLogFactory extends Factory
{
    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'domain_request_id' => DomainRequest::factory(),
            'user_id' => User::factory(),
            'action' => fake()->regexify('[A-Za-z0-9]{50}'),
            'from_status' => fake()->regexify('[A-Za-z0-9]{20}'),
            'to_status' => fake()->regexify('[A-Za-z0-9]{20}'),
            'note' => fake()->text(),
            'changes' => '{}',
            'created_at' => fake()->dateTime(),
        ];
    }
}
