<?php

namespace Database\Factories;

use App\Models\FailedAuditLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FailedAuditLog>
 */
class FailedAuditLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'username' => fake()->userName(),
            'action' => 'POST',
            'error_message' => 'Something went wrong',
            'request_url' => '/api/admin/produits',
            'method' => 'POST',
            'saved_code' => 'failed_'.fake()->unique()->uuid(),
        ];
    }
}
