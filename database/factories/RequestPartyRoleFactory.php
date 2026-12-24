<?php

namespace Database\Factories;

use App\Models\DomainRequest;
use App\Models\RequestParty;
use Illuminate\Database\Eloquent\Factories\Factory;

class RequestPartyRoleFactory extends Factory
{
    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'domain_request_id' => DomainRequest::factory(),
            'role' => fake()->randomElement(['registrant', 'admin', 'tech', 'billing']),
            'request_party_id' => RequestParty::factory(),
        ];
    }
}
