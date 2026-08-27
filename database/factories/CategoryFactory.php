<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Famille;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'famille_id' => Famille::factory(),
            'name' => fake()->unique()->word(),
            'description' => fake()->sentence(),
            'saved_code' => 'cat_'.fake()->unique()->uuid(),
        ];
    }
}
