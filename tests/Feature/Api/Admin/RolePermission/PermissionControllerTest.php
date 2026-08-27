<?php

namespace Tests\Feature\Api\Admin\RolePermission;

use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class PermissionControllerTest extends TestCase
{
    public function test_index_requires_authentication(): void
    {
        $this->getJson('/api/admin/permissions')->assertUnauthorized();
    }

    public function test_index_requires_permissions_view_permission(): void
    {
        $this->actingAsUserWithPermissions([]);

        $this->getJson('/api/admin/permissions')->assertForbidden();
    }

    public function test_index_lists_permissions_for_a_user_with_permissions_view(): void
    {
        $this->actingAsUserWithPermissions(['permissions.view']);
        Permission::create(['name' => 'clients.view', 'guard_name' => 'web', 'saved_code' => 'perm_1']);

        $response = $this->getJson('/api/admin/permissions');

        $response->assertOk();
        $this->assertContains('clients.view', collect($response->json('permissions'))->pluck('name'));
    }

    public function test_index_excludes_soft_deleted_permissions(): void
    {
        $this->actingAsUserWithPermissions(['permissions.view']);
        $deleted = Permission::create(['name' => 'deleted.perm', 'guard_name' => 'web', 'saved_code' => 'perm_del']);
        $deleted->update(['is_deleted' => 1]);

        $response = $this->getJson('/api/admin/permissions');

        $response->assertOk();
        $this->assertNotContains('deleted.perm', collect($response->json('permissions'))->pluck('name'));
    }

    public function test_store_requires_roles_edit_permission(): void
    {
        $this->actingAsUserWithPermissions([]);

        $this->postJson('/api/admin/permissions', ['name' => 'clients.view'])->assertForbidden();
    }

    public function test_store_creates_permission(): void
    {
        $this->actingAsUserWithPermissions(['roles.edit']);

        $this->postJson('/api/admin/permissions', ['name' => 'clients.view'])->assertCreated();

        $this->assertDatabaseHas('permissions', ['name' => 'clients.view']);
    }

    public function test_store_rejects_duplicate_permission_name(): void
    {
        $this->actingAsUserWithPermissions(['roles.edit']);
        Permission::create(['name' => 'clients.view', 'guard_name' => 'web', 'saved_code' => 'perm_1']);

        $this->postJson('/api/admin/permissions', ['name' => 'clients.view'])->assertStatus(206);
    }

    public function test_update_requires_roles_edit_permission(): void
    {
        $this->actingAsUserWithPermissions([]);
        $permission = Permission::create(['name' => 'old.name', 'guard_name' => 'web', 'saved_code' => 'perm_1']);

        $this->putJson("/api/admin/permissions/{$permission->id}", ['name' => 'new.name'])->assertForbidden();
    }

    public function test_update_renames_permission(): void
    {
        $this->actingAsUserWithPermissions(['roles.edit']);
        $permission = Permission::create(['name' => 'old.name', 'guard_name' => 'web', 'saved_code' => 'perm_1']);

        $response = $this->putJson("/api/admin/permissions/{$permission->id}", ['name' => 'new.name']);

        $response->assertStatus(201);
        $this->assertDatabaseHas('permissions', ['id' => $permission->id, 'name' => 'new.name']);
    }

    public function test_destroy_requires_roles_edit_permission(): void
    {
        $this->actingAsUserWithPermissions([]);
        $permission = Permission::create(['name' => 'temp.perm', 'guard_name' => 'web', 'saved_code' => 'perm_1']);

        $this->deleteJson("/api/admin/permissions/{$permission->id}")->assertForbidden();
    }

    public function test_destroy_soft_deletes_permission(): void
    {
        $this->actingAsUserWithPermissions(['roles.edit']);
        $permission = Permission::create(['name' => 'temp.perm', 'guard_name' => 'web', 'saved_code' => 'perm_1']);

        $this->deleteJson("/api/admin/permissions/{$permission->id}")->assertOk();

        $this->assertDatabaseHas('permissions', ['id' => $permission->id, 'is_deleted' => 1]);
    }
}
