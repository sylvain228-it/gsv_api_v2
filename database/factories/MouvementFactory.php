<?php

namespace Database\Factories;

use App\Models\Mouvement;
use App\Models\Produit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Mouvement>
 */
class MouvementFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'produit_id' => Produit::factory(),
            'type' => 'in',
            'ref' => 'MOU-'.fake()->unique()->numerify('########'),
            'quantity' => fake()->numberBetween(1, 50),
            'unit' => 'pcs',
            'unit_price' => fake()->numberBetween(100, 5000),
            'old_stock' => 0,
            'new_stock' => 0,
            'date' => now(),
            'saved_code' => 'mouv_'.fake()->unique()->uuid(),
        ];
    }
}
