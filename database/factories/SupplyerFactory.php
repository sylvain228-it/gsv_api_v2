<?php

namespace Database\Factories;

use App\Models\Supplyer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Supplyer>
 */
class SupplyerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company(),
            'phone' => fake()->unique()->numerify('########'),
            'email' => fake()->unique()->safeEmail(),
            'adresse' => fake()->address(),
            'saved_code' => 'sup_'.fake()->unique()->uuid(),
        ];
    }
}
