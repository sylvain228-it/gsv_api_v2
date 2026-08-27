<?php

namespace Tests\Feature\Api\Admin;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserApiControllerTest extends TestCase
{
    public function test_index_requires_authentication(): void
    {
        $this->getJson('/api/admin/users')->assertUnauthorized();
    }

    public function test_index_requires_permission(): void
    {
        $this->actingAsUserWithPermissions([]);

        $this->getJson('/api/admin/users')->assertForbidden();
    }

    public function test_store_creates_user_with_hashed_password(): void
    {
        $this->actingAsUserWithPermissions(['users.create']);

        $response = $this->postJson('/api/admin/users', [
            'name' => 'Jane Doe',
            'phone' => '90112233',
            'password' => 'secret123',
            'status' => 'active',
        ]);

        $response->assertCreated();
        $user = User::where('phone', '90112233')->firstOrFail();
        $this->assertTrue(Hash::check('secret123', $user->password));
    }

    public function test_store_validates_unique_phone(): void
    {
        $this->actingAsUserWithPermissions(['users.create']);
        User::factory()->create(['phone' => '90112233']);

        $this->postJson('/api/admin/users', [
            'name' => 'Jane Doe',
            'phone' => '90112233',
            'password' => 'secret123',
            'status' => 'active',
        ])->assertStatus(422)->assertJsonValidationErrors(['phone']);
    }

    public function test_update_without_password_keeps_existing_password(): void
    {
        $this->actingAsUserWithPermissions(['users.edit']);
        $user = User::factory()->create();
        $originalHash = $user->password;

        $response = $this->putJson("/api/admin/users/{$user->id}", ['name' => 'Updated Name']);

        $response->assertOk();
        $this->assertSame($originalHash, $user->fresh()->password);
        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Updated Name']);
    }

    public function test_update_returns_404_for_missing_user(): void
    {
        $this->actingAsUserWithPermissions(['users.edit']);

        $this->putJson('/api/admin/users/999999', ['name' => 'X'])->assertNotFound();
    }

    public function test_store_is_idempotent_when_retried_with_same_saved_code(): void
    {
        $this->actingAsUserWithPermissions(['users.create']);
        $payload = [
            'name' => 'Jane Doe',
            'phone' => '90112233',
            'password' => 'secret123',
            'status' => 'active',
            'saved_code' => 'user_offline_ref_1',
        ];

        $first = $this->postJson('/api/admin/users', $payload);
        $first->assertCreated();
        $second = $this->postJson('/api/admin/users', $payload);
        $second->assertCreated();

        $this->assertSame(1, User::where('saved_code', 'user_offline_ref_1')->count());
        $this->assertSame($first->json('data.id'), $second->json('data.id'));
    }

    public function test_update_returns_409_when_base_version_is_stale(): void
    {
        $this->actingAsUserWithPermissions(['users.edit']);
        $user = User::factory()->create(['version' => 3]);

        $response = $this->putJson("/api/admin/users/{$user->id}", [
            'name' => 'Updated Name',
            'base_version' => 2,
        ]);

        $response->assertStatus(409);
        $this->assertSame('version_conflict', $response->json('code'));
        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => $user->name, 'version' => 3]);
    }

    public function test_update_blocks_deactivating_own_account(): void
    {
        $actor = $this->actingAsUserWithPermissions(['users.edit'], ['status' => 'active']);

        $response = $this->putJson("/api/admin/users/{$actor->id}", ['status' => 'inactive']);

        $response->assertStatus(409);
        $this->assertDatabaseHas('users', ['id' => $actor->id, 'status' => 'active']);
    }

    public function test_destroy_soft_deletes_user(): void
    {
        $this->actingAsUserWithPermissions(['users.delete']);
        $user = User::factory()->create();

        $this->deleteJson("/api/admin/users/{$user->id}")->assertOk();

        $this->assertDatabaseHas('users', ['id' => $user->id, 'is_deleted' => 1]);
    }

    public function test_destroy_blocks_deleting_own_account(): void
    {
        $actor = $this->actingAsUserWithPermissions(['users.delete']);

        $response = $this->deleteJson("/api/admin/users/{$actor->id}");

        $response->assertStatus(409);
        $this->assertDatabaseHas('users', ['id' => $actor->id, 'is_deleted' => 0]);
    }

    public function test_destroy_blocks_deleting_the_last_super_admin(): void
    {
        $this->actingAsUserWithPermissions(['users.delete']);
        $superAdmin = Role::create(['name' => 'super-admin', 'guard_name' => 'web', 'saved_code' => 'rol_sa']);
        $target = User::factory()->create();
        $target->assignRole($superAdmin);

        $response = $this->deleteJson("/api/admin/users/{$target->id}");

        $response->assertStatus(409);
        $this->assertDatabaseHas('users', ['id' => $target->id, 'is_deleted' => 0]);
    }

    public function test_destroy_allows_deleting_a_super_admin_when_another_exists(): void
    {
        $this->actingAsUserWithPermissions(['users.delete']);
        $superAdmin = Role::create(['name' => 'super-admin', 'guard_name' => 'web', 'saved_code' => 'rol_sa']);
        $target = User::factory()->create();
        $target->assignRole($superAdmin);
        $otherSuperAdmin = User::factory()->create();
        $otherSuperAdmin->assignRole($superAdmin);

        $response = $this->deleteJson("/api/admin/users/{$target->id}");

        $response->assertOk();
        $this->assertDatabaseHas('users', ['id' => $target->id, 'is_deleted' => 1]);
    }
}
