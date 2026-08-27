<?php

namespace Tests\Feature\Api\Admin\RolePermission;

use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminRolePermissionControllerTest extends TestCase
{
    public function test_roles_requires_authentication(): void
    {
        $target = User::factory()->create();

        $this->getJson("/api/admin/admin-roles/{$target->id}")->assertUnauthorized();
    }

    public function test_roles_requires_roles_view_permission(): void
    {
        $this->actingAsUserWithPermissions([]);
        $target = User::factory()->create();

        $this->getJson("/api/admin/admin-roles/{$target->id}")->assertForbidden();
    }

    public function test_roles_lists_all_roles_and_the_targets_current_roles(): void
    {
        $this->actingAsUserWithPermissions(['roles.view']);
        $target = User::factory()->create();
        $role = Role::create(['name' => 'staff', 'guard_name' => 'web', 'saved_code' => 'rol_1']);
        $target->assignRole($role);

        $response = $this->getJson("/api/admin/admin-roles/{$target->id}");

        $response->assertOk();
        $this->assertContains('staff', $response->json('adminRoles'));
    }

    public function test_update_roles_requires_roles_edit_permission(): void
    {
        $this->actingAsUserWithPermissions([]);
        $target = User::factory()->create();
        $role = Role::create(['name' => 'cashier', 'guard_name' => 'web', 'saved_code' => 'rol_1']);

        $this->putJson("/api/admin/update-admin-roles/{$target->id}", [
            'roles' => json_encode([$role->id]),
        ])->assertForbidden();
    }

    public function test_update_roles_syncs_roles_by_id(): void
    {
        $this->actingAsUserWithPermissions(['roles.edit']);
        $target = User::factory()->create();
        $role = Role::create(['name' => 'cashier', 'guard_name' => 'web', 'saved_code' => 'rol_1']);

        $response = $this->putJson("/api/admin/update-admin-roles/{$target->id}", [
            'roles' => json_encode([$role->id]),
        ]);

        $response->assertStatus(200);
        $this->assertTrue($target->fresh()->hasRole('cashier'));
    }

    public function test_update_roles_requires_a_string_roles_field(): void
    {
        $this->actingAsUserWithPermissions(['roles.edit']);
        $target = User::factory()->create();

        $this->putJson("/api/admin/update-admin-roles/{$target->id}", [])
            ->assertStatus(422);
    }

    public function test_update_roles_returns_409_when_base_version_is_stale(): void
    {
        $this->actingAsUserWithPermissions(['roles.edit']);
        $target = User::factory()->create(['version' => 3]);
        $role = Role::create(['name' => 'cashier', 'guard_name' => 'web', 'saved_code' => 'rol_1']);

        $response = $this->putJson("/api/admin/update-admin-roles/{$target->id}", [
            'roles' => json_encode([$role->id]),
            'base_version' => 2,
        ]);

        $response->assertStatus(409);
        $this->assertSame('version_conflict', $response->json('code'));
        $this->assertFalse($target->fresh()->hasRole('cashier'));
    }

    public function test_update_roles_blocks_editing_own_roles(): void
    {
        $actor = $this->actingAsUserWithPermissions(['roles.edit']);
        $role = Role::create(['name' => 'cashier', 'guard_name' => 'web', 'saved_code' => 'rol_1']);

        $response = $this->putJson("/api/admin/update-admin-roles/{$actor->id}", [
            'roles' => json_encode([$role->id]),
        ]);

        $response->assertStatus(409);
        $this->assertFalse($actor->fresh()->hasRole('cashier'));
    }

    public function test_update_roles_blocks_removing_super_admin_from_the_last_super_admin(): void
    {
        $this->actingAsUserWithPermissions(['roles.edit']);
        $superAdmin = Role::create(['name' => 'super-admin', 'guard_name' => 'web', 'saved_code' => 'rol_sa']);
        $cashier = Role::create(['name' => 'cashier', 'guard_name' => 'web', 'saved_code' => 'rol_cash']);
        $target = User::factory()->create();
        $target->assignRole($superAdmin);

        $response = $this->putJson("/api/admin/update-admin-roles/{$target->id}", [
            'roles' => json_encode([$cashier->id]),
        ]);

        $response->assertStatus(409);
        $this->assertTrue($target->fresh()->hasRole('super-admin'));
    }

    public function test_update_roles_allows_removing_super_admin_when_another_super_admin_exists(): void
    {
        $this->actingAsUserWithPermissions(['roles.edit']);
        $superAdmin = Role::create(['name' => 'super-admin', 'guard_name' => 'web', 'saved_code' => 'rol_sa']);
        $cashier = Role::create(['name' => 'cashier', 'guard_name' => 'web', 'saved_code' => 'rol_cash']);
        $target = User::factory()->create();
        $target->assignRole($superAdmin);
        $otherSuperAdmin = User::factory()->create();
        $otherSuperAdmin->assignRole($superAdmin);

        $response = $this->putJson("/api/admin/update-admin-roles/{$target->id}", [
            'roles' => json_encode([$cashier->id]),
        ]);

        $response->assertStatus(200);
        $this->assertFalse($target->fresh()->hasRole('super-admin'));
        $this->assertTrue($otherSuperAdmin->fresh()->hasRole('super-admin'));
    }

    public function test_permissions_requires_permissions_view_permission(): void
    {
        $this->actingAsUserWithPermissions([]);
        $target = User::factory()->create();

        $this->getJson("/api/admin/admin-permissions/{$target->id}")->assertForbidden();
    }

    public function test_permissions_lists_all_permissions_and_the_targets_current_permissions(): void
    {
        $this->actingAsUserWithPermissions(['permissions.view']);
        $target = User::factory()->create();
        $permission = Permission::create(['name' => 'clients.view', 'guard_name' => 'web', 'saved_code' => 'perm_1']);
        $target->givePermissionTo($permission);

        $response = $this->getJson("/api/admin/admin-permissions/{$target->id}");

        $response->assertOk();
        $this->assertContains('clients.view', $response->json('adminPermissions'));
    }
}
