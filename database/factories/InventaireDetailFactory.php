<?php

namespace Database\Factories;

use App\Models\Inventaire;
use App\Models\InventaireDetail;
use App\Models\Produit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InventaireDetail>
 */
class InventaireDetailFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $produit = Produit::factory()->create();

        return [
            'inventaire_id' => Inventaire::factory(),
            'produit_id' => $produit->id,
            'produit_code' => $produit->code,
            'famille_id' => $produit->famille_id,
            'category_id' => $produit->category_id,
            'stock_initial' => 0,
            'total_in' => 0,
            'total_out' => 0,
            'stock_systeme' => $produit->stock,
            'stock_physique' => 0,
            'ecart' => 0 - $produit->stock,
            'valeur_systeme' => $produit->stock * $produit->purchase_price,
            'valeur_physique' => 0,
            'ecart_valeur' => 0 - ($produit->stock * $produit->purchase_price),
            'status' => 'inventory',
            'saved_code' => 'invd_'.fake()->unique()->uuid(),
        ];
    }
}
