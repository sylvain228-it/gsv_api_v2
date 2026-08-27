<?php

namespace Tests\Feature\Api\Admin\RolePermission;

use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RoleControllerTest extends TestCase
{
    public function test_index_requires_authentication(): void
    {
        $this->getJson('/api/admin/roles')->assertUnauthorized();
    }

    public function test_index_requires_roles_view_permission(): void
    {
        $this->actingAsUserWithPermissions([]);

        $this->getJson('/api/admin/roles')->assertForbidden();
    }

    public function test_index_lists_roles_for_a_user_with_roles_view(): void
    {
        $this->actingAsUserWithPermissions(['roles.view']);
        Role::create(['name' => 'staff', 'guard_name' => 'web', 'saved_code' => 'rol_1']);

        $response = $this->getJson('/api/admin/roles');

        $response->assertOk();
        $this->assertCount(1, $response->json('roles'));
    }

    public function test_store_requires_roles_edit_permission(): void
    {
        $this->actingAsUserWithPermissions([]);

        $this->postJson('/api/admin/roles', ['name' => 'cashier'])->assertForbidden();
    }

    public function test_store_creates_role_with_permissions(): void
    {
        $this->actingAsUserWithPermissions(['roles.edit']);
        Permission::create(['name' => 'clients.view', 'guard_name' => 'web', 'saved_code' => 'perm_1']);

        $response = $this->postJson('/api/admin/roles', [
            'name' => 'cashier',
            'permissions' => json_encode(['clients.view']),
        ]);

        $response->assertCreated();
        $role = Role::where('name', 'cashier')->firstOrFail();
        $this->assertTrue($role->hasPermissionTo('clients.view'));
    }

    public function test_store_rejects_duplicate_role_name(): void
    {
        $this->actingAsUserWithPermissions(['roles.edit']);
        Role::create(['name' => 'cashier', 'guard_name' => 'web', 'saved_code' => 'rol_1']);

        $this->postJson('/api/admin/roles', ['name' => 'cashier'])->assertStatus(206);
    }

    public function test_update_requires_roles_edit_permission(): void
    {
        $this->actingAsUserWithPermissions([]);
        $role = Role::create(['name' => 'old-name', 'guard_name' => 'web', 'saved_code' => 'rol_1']);

        $this->putJson("/api/admin/roles/{$role->id}", ['name' => 'new-name'])->assertForbidden();
    }

    public function test_update_renames_role(): void
    {
        $this->actingAsUserWithPermissions(['roles.edit']);
        $role = Role::create(['name' => 'old-name', 'guard_name' => 'web', 'saved_code' => 'rol_1']);

        $response = $this->putJson("/api/admin/roles/{$role->id}", ['name' => 'new-name']);

        $response->assertStatus(200);
        $this->assertDatabaseHas('roles', ['id' => $role->id, 'name' => 'new-name']);
    }

    public function test_store_is_idempotent_when_retried_with_same_saved_code(): void
    {
        $this->actingAsUserWithPermissions(['roles.edit']);
        $payload = ['name' => 'cashier', 'saved_code' => 'role_offline_ref_1'];

        $first = $this->postJson('/api/admin/roles', $payload);
        $first->assertCreated();
        $second = $this->postJson('/api/admin/roles', $payload);
        $second->assertCreated();

        $this->assertSame(1, Role::where('saved_code', 'role_offline_ref_1')->count());
        $this->assertSame($first->json('data.id'), $second->json('data.id'));
    }

    public function test_update_returns_409_when_base_version_is_stale(): void
    {
        $this->actingAsUserWithPermissions(['roles.edit']);
        $role = Role::create(['name' => 'old-name', 'guard_name' => 'web', 'saved_code' => 'rol_1', 'version' => 3]);

        $response = $this->putJson("/api/admin/roles/{$role->id}", [
            'name' => 'new-name',
            'base_version' => 2,
        ]);

        $response->assertStatus(409);
        $this->assertSame('version_conflict', $response->json('code'));
        $this->assertDatabaseHas('roles', ['id' => $role->id, 'name' => 'old-name']);
    }

    public function test_update_blocks_editing_super_admin_role(): void
    {
        $this->actingAsUserWithPermissions(['roles.edit']);
        $role = Role::create(['name' => 'super-admin', 'guard_name' => 'web', 'saved_code' => 'rol_sa']);

        $response = $this->putJson("/api/admin/roles/{$role->id}", ['name' => 'super-admin']);

        $response->assertStatus(409);
    }

    public function test_destroy_blocks_deleting_super_admin_role(): void
    {
        $this->actingAsUserWithPermissions(['roles.edit']);
        $role = Role::create(['name' => 'super-admin', 'guard_name' => 'web', 'saved_code' => 'rol_sa']);

        $response = $this->deleteJson("/api/admin/roles/{$role->id}");

        $response->assertStatus(409);
        $this->assertDatabaseHas('roles', ['id' => $role->id, 'is_deleted' => 0]);
    }

    public function test_destroy_requires_roles_edit_permission(): void
    {
        $this->actingAsUserWithPermissions([]);
        $role = Role::create(['name' => 'temp', 'guard_name' => 'web', 'saved_code' => 'rol_1']);

        $this->deleteJson("/api/admin/roles/{$role->id}")->assertForbidden();
    }

    public function test_destroy_soft_deletes_role(): void
    {
        $this->actingAsUserWithPermissions(['roles.edit']);
        $role = Role::create(['name' => 'temp', 'guard_name' => 'web', 'saved_code' => 'rol_1']);

        $this->deleteJson("/api/admin/roles/{$role->id}")->assertOk();

        $this->assertDatabaseHas('roles', ['id' => $role->id, 'is_deleted' => 1]);
    }
}
