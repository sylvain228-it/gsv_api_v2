<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Invoice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'invoice_number' => 'FAC-'.fake()->unique()->numerify('########'),
            'date' => now(),
            'subtotal' => 1000,
            'total' => 1000,
            'balance' => 0,
            'type' => 'sale',
            'saved_code' => 'invo_'.fake()->unique()->uuid(),
        ];
    }
}
