<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class DomainExtensionFactory extends Factory
{
    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->lexify('?????'),
            'description' => fake()->text(),
            'is_active' => fake()->boolean(),
        ];
    }
}
