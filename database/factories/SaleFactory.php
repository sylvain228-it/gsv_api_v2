<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Sale;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sale>
 */
class SaleFactory extends Factory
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
            'date' => now(),
            'ref' => 'VEN-'.fake()->unique()->numerify('########'),
            'status' => 'completed',
            'pay_type' => 'cash',
            'pay_status' => 'completed',
            'subtotal' => 1000,
            'total_amount' => 1000,
            'paid' => 1000,
            'balance' => 0,
            'saved_code' => 'sal_'.fake()->unique()->uuid(),
        ];
    }
}
