<?php

namespace Database\Factories;

use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->name(),
            'phone' => fake()->unique()->numerify('########'),
            'email' => fake()->unique()->safeEmail(),
            'adresse' => fake()->address(),
            'type' => 'detail',
            'saved_code' => 'cli_'.fake()->unique()->uuid(),
        ];
    }
}
