<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'saved_code' => 'usr_'.fake()->unique()->uuid(),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->unique()->numerify('########'),
            'role' => 'user',
            'status' => 'active',
            'password' => static::$password ??= password_hash('password', PASSWORD_BCRYPT),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Give the user the super-admin role, creating it (with every existing
     * permission) if it doesn't already exist.
     */
    public function admin(): static
    {
        return $this->afterCreating(function (User $user) {
            $role = Role::firstOrCreate(
                ['name' => 'super-admin', 'guard_name' => 'web'],
                ['saved_code' => 'rol_'.uniqid()],
            );

            $allPermissionNames = Permission::where('guard_name', 'web')->pluck('name');
            if ($allPermissionNames->isNotEmpty()) {
                $role->syncPermissions($allPermissionNames);
            }

            $user->assignRole($role);
        });
    }
}
