<?php

namespace Tests\Feature\Api\Admin;

use App\Models\Famille;
use App\Models\Produit;
use Tests\TestCase;

class FamilleApiControllerTest extends TestCase
{
    public function test_index_requires_authentication(): void
    {
        $this->getJson('/api/admin/familles')->assertUnauthorized();
    }

    public function test_index_requires_permission(): void
    {
        $this->actingAsUserWithPermissions([]);

        $this->getJson('/api/admin/familles')->assertForbidden();
    }

    public function test_index_returns_only_non_deleted_familles_within_a_bounded_query_count(): void
    {
        $this->actingAsUserWithPermissions(['familles.view']);

        Famille::factory()->count(3)->create();
        Famille::factory()->create(['is_deleted' => 1]);

        $response = $this->assertQueryCountLessThan(6, function () {
            return $this->getJson('/api/admin/familles');
        });

        $response->assertOk();
        $this->assertCount(3, $response->json('data'));
    }

    public function test_store_creates_famille(): void
    {
        $this->actingAsUserWithPermissions(['familles.create']);

        $response = $this->postJson('/api/admin/familles', [
            'name' => 'Boissons',
            'description' => 'Famille des boissons',
            'color' => '#ff0000',
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('familles', [
            'name' => 'Boissons',
            'color' => '#ff0000',
        ]);
    }

    public function test_store_is_idempotent_when_retried_with_same_saved_code(): void
    {
        $this->actingAsUserWithPermissions(['familles.create']);
        $payload = [
            'name' => 'Boissons',
            'color' => '#ff0000',
            'saved_code' => 'client_offline_ref_1',
        ];

        $first = $this->postJson('/api/admin/familles', $payload);
        $first->assertCreated();
        $second = $this->postJson('/api/admin/familles', $payload);
        $second->assertCreated();

        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertSame(1, Famille::where('saved_code', 'client_offline_ref_1')->count());
    }

    public function test_store_validates_required_fields(): void
    {
        $this->actingAsUserWithPermissions(['familles.create']);

        $this->postJson('/api/admin/familles', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'color']);
    }

    public function test_update_modifies_famille(): void
    {
        $this->actingAsUserWithPermissions(['familles.edit']);
        $famille = Famille::factory()->create(['name' => 'Old name']);

        $response = $this->putJson("/api/admin/familles/{$famille->id}", [
            'name' => 'New name',
            'color' => '#00ff00',
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('familles', ['id' => $famille->id, 'name' => 'New name']);
    }

    public function test_update_returns_404_for_missing_famille(): void
    {
        $this->actingAsUserWithPermissions(['familles.edit']);

        $this->putJson('/api/admin/familles/999999', [
            'name' => 'New name',
            'color' => '#00ff00',
        ])->assertNotFound();
    }

    public function test_update_returns_409_on_version_conflict(): void
    {
        $this->actingAsUserWithPermissions(['familles.edit']);
        $famille = Famille::factory()->create(['name' => 'Old name', 'version' => 1]);
        $famille->update(['name' => 'Changed elsewhere', 'version' => 2]);

        $response = $this->putJson("/api/admin/familles/{$famille->id}", [
            'name' => 'My local edit',
            'color' => '#00ff00',
            'base_version' => 1,
        ]);

        $response->assertStatus(409);
        $this->assertSame('version_conflict', $response->json('code'));
        $this->assertDatabaseHas('familles', ['id' => $famille->id, 'name' => 'Changed elsewhere']);
    }

    public function test_update_succeeds_when_base_version_matches(): void
    {
        $this->actingAsUserWithPermissions(['familles.edit']);
        $famille = Famille::factory()->create(['name' => 'Old name', 'version' => 1]);

        $response = $this->putJson("/api/admin/familles/{$famille->id}", [
            'name' => 'My local edit',
            'color' => '#00ff00',
            'base_version' => 1,
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('familles', ['id' => $famille->id, 'name' => 'My local edit', 'version' => 2]);
    }

    public function test_destroy_soft_deletes_famille(): void
    {
        $this->actingAsUserWithPermissions(['familles.delete']);
        $famille = Famille::factory()->create();

        $this->deleteJson("/api/admin/familles/{$famille->id}")->assertOk();

        $this->assertDatabaseHas('familles', ['id' => $famille->id, 'is_deleted' => 1]);
    }

    public function test_destroy_is_blocked_when_famille_has_produits(): void
    {
        $this->actingAsUserWithPermissions(['familles.delete']);
        $famille = Famille::factory()->create();
        Produit::factory()->create(['famille_id' => $famille->id]);

        $response = $this->deleteJson("/api/admin/familles/{$famille->id}");

        $response->assertStatus(409);
        $this->assertDatabaseHas('familles', ['id' => $famille->id, 'is_deleted' => 0]);
    }
}
