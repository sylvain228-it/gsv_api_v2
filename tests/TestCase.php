<?php

namespace Tests;

use App\Models\User;
use Closure;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

abstract class TestCase extends BaseTestCase
{
    use LazilyRefreshDatabase;

    /**
     * Create an authenticated user with the given `guard`-name permissions
     * (created on demand) and start acting as them via Sanctum.
     */
    protected function actingAsUserWithPermissions(array $permissions = [], array $attributes = []): User
    {
        $user = User::factory()->create($attributes);

        foreach ($permissions as $permissionName) {
            $permission = Permission::firstOrCreate(
                ['name' => $permissionName, 'guard_name' => 'web'],
                ['saved_code' => 'perm_'.uniqid()],
            );
            $user->givePermissionTo($permission);
        }

        Sanctum::actingAs($user, ['*']);

        return $user;
    }

    /**
     * Run the callback and assert it executes at most $max DB queries.
     * Used to guard list/index endpoints against N+1 regressions.
     */
    protected function assertQueryCountLessThan(int $max, Closure $callback): mixed
    {
        $count = 0;
        DB::listen(function () use (&$count) {
            $count++;
        });

        $result = $callback();

        $this->assertLessThanOrEqual($max, $count, "Expected at most {$max} queries, but {$count} were executed.");

        return $result;
    }
}
