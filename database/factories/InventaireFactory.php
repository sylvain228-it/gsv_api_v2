<?php

namespace Database\Factories;

use App\Models\Inventaire;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Inventaire>
 */
class InventaireFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reference' => 'INV-'.fake()->unique()->numerify('########'),
            'name' => fake()->words(2, true),
            'date' => now(),
            'status' => 'pending',
            'saved_code' => 'inva_'.fake()->unique()->uuid(),
        ];
    }
}
