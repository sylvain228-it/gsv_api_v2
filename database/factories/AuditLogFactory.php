<?php

namespace Database\Factories;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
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
            'action' => fake()->randomElement(['create', 'update', 'delete']),
            'table_class' => 'App\\Models\\Produit',
            'request_url' => '/api/admin/produits',
            'method' => 'POST',
            'saved_code' => 'audit_'.fake()->unique()->uuid(),
        ];
    }
}
