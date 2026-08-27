<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Famille;
use App\Models\Produit;
use App\Models\Supplyer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Produit>
 */
class ProduitFactory extends Factory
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
            'category_id' => Category::factory(),
            'supplyer_id' => Supplyer::factory(),
            'code' => fake()->unique()->bothify('PRD-####??'),
            'name' => fake()->unique()->words(3, true),
            'description' => fake()->sentence(),
            'price' => fake()->numberBetween(1000, 50000),
            'purchase_price' => fake()->numberBetween(500, 25000),
            'unit' => 'pcs',
            'stock' => 0,
            'seuil' => 5,
            'barcode' => fake()->unique()->ean13(),
            'saved_code' => 'prod_'.fake()->unique()->uuid(),
        ];
    }
}
