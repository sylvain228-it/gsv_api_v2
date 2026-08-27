<?php

namespace Database\Factories;

use App\Models\Synchron;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Synchron>
 */
class SynchronFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => 'all_tables',
            'reference' => 'sync_'.fake()->unique()->uuid(),
            'status' => 'in_progress',
            'saved_code' => 'sync_'.fake()->unique()->uuid(),
        ];
    }
}
