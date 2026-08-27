<?php

namespace Database\Factories;

use App\Models\Produit;
use App\Models\Sale;
use App\Models\SaleDetail;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SaleDetail>
 */
class SaleDetailFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sale_id' => Sale::factory(),
            'produit_id' => Produit::factory(),
            'quantity' => fake()->numberBetween(1, 10),
            'unit_price' => 500,
            'total_price' => 500,
            'saved_code' => 'sald_'.fake()->unique()->uuid(),
        ];
    }
}
