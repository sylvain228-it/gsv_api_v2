<?php

namespace Database\Factories;

use App\Models\Famille;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Famille>
 */
class FamilleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->word(),
            'description' => fake()->sentence(),
            'color' => fake()->hexColor(),
            'saved_code' => 'fam_'.fake()->unique()->uuid(),
        ];
    }
}
