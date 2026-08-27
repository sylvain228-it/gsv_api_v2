<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\Produit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InvoiceDetail>
 */
class InvoiceDetailFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'invoice_id' => Invoice::factory(),
            'produit_id' => Produit::factory(),
            'quantity' => fake()->numberBetween(1, 10),
            'unit_price' => 500,
            'total' => 500,
            'saved_code' => 'invod_'.fake()->unique()->uuid(),
        ];
    }
}
