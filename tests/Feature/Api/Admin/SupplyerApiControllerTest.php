<?php

namespace Tests\Feature\Api\Admin;

use App\Models\Produit;
use App\Models\Supplyer;
use Tests\TestCase;

class SupplyerApiControllerTest extends TestCase
{
    public function test_index_requires_authentication(): void
    {
        $this->getJson('/api/admin/supplyers')->assertUnauthorized();
    }

    public function test_index_requires_permission(): void
    {
        $this->actingAsUserWithPermissions([]);

        $this->getJson('/api/admin/supplyers')->assertForbidden();
    }

    public function test_index_returns_only_non_deleted_supplyers(): void
    {
        $this->actingAsUserWithPermissions(['supplyers.view']);

        Supplyer::factory()->count(3)->create();
        Supplyer::factory()->create(['is_deleted' => 1]);

        $response = $this->assertQueryCountLessThan(6, function () {
            return $this->getJson('/api/admin/supplyers');
        });

        $response->assertOk();
        $this->assertCount(3, $response->json('data'));
    }

    public function test_store_creates_supplyer(): void
    {
        $this->actingAsUserWithPermissions(['supplyers.create']);

        $response = $this->postJson('/api/admin/supplyers', [
            'name' => 'Fournisseur A',
            'phone' => '90112233',
            'email' => 'fournisseur@example.com',
            'adresse' => 'Lomé',
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('supplyers', ['name' => 'Fournisseur A']);
    }

    public function test_store_is_idempotent_when_retried_with_same_saved_code(): void
    {
        $this->actingAsUserWithPermissions(['supplyers.create']);
        $payload = [
            'name' => 'Fournisseur A',
            'phone' => '90112233',
            'saved_code' => 'client_offline_ref_1',
        ];

        $first = $this->postJson('/api/admin/supplyers', $payload);
        $first->assertCreated();
        $second = $this->postJson('/api/admin/supplyers', $payload);
        $second->assertCreated();

        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertSame(1, Supplyer::where('saved_code', 'client_offline_ref_1')->count());
    }

    public function test_store_fails_validation_when_phone_missing(): void
    {
        $this->actingAsUserWithPermissions(['supplyers.create']);

        $this->postJson('/api/admin/supplyers', [
            'name' => 'Fournisseur sans téléphone',
        ])->assertStatus(422)->assertJsonValidationErrors(['phone']);
    }

    public function test_store_validates_unique_phone(): void
    {
        $this->actingAsUserWithPermissions(['supplyers.create']);
        Supplyer::factory()->create(['phone' => '90112233']);

        $this->postJson('/api/admin/supplyers', [
            'name' => 'Fournisseur B',
            'phone' => '90112233',
        ])->assertStatus(422)->assertJsonValidationErrors(['phone']);
    }

    public function test_update_modifies_supplyer(): void
    {
        $this->actingAsUserWithPermissions(['supplyers.edit']);
        $supplyer = Supplyer::factory()->create(['name' => 'Old']);

        $response = $this->putJson("/api/admin/supplyers/{$supplyer->id}", ['name' => 'New']);

        $response->assertOk();
        $this->assertDatabaseHas('supplyers', ['id' => $supplyer->id, 'name' => 'New']);
    }

    public function test_update_returns_404_for_missing_supplyer(): void
    {
        $this->actingAsUserWithPermissions(['supplyers.edit']);

        $this->putJson('/api/admin/supplyers/999999', ['name' => 'New'])->assertNotFound();
    }

    public function test_update_returns_409_on_version_conflict(): void
    {
        $this->actingAsUserWithPermissions(['supplyers.edit']);
        $supplyer = Supplyer::factory()->create(['name' => 'Old', 'version' => 1]);
        $supplyer->update(['name' => 'Changed elsewhere', 'version' => 2]);

        $response = $this->putJson("/api/admin/supplyers/{$supplyer->id}", [
            'name' => 'My local edit',
            'base_version' => 1,
        ]);

        $response->assertStatus(409);
        $this->assertSame('version_conflict', $response->json('code'));
        $this->assertDatabaseHas('supplyers', ['id' => $supplyer->id, 'name' => 'Changed elsewhere']);
    }

    public function test_update_succeeds_when_base_version_matches(): void
    {
        $this->actingAsUserWithPermissions(['supplyers.edit']);
        $supplyer = Supplyer::factory()->create(['name' => 'Old', 'version' => 1]);

        $response = $this->putJson("/api/admin/supplyers/{$supplyer->id}", [
            'name' => 'My local edit',
            'base_version' => 1,
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('supplyers', ['id' => $supplyer->id, 'name' => 'My local edit', 'version' => 2]);
    }

    public function test_destroy_soft_deletes_supplyer(): void
    {
        $this->actingAsUserWithPermissions(['supplyers.delete']);
        $supplyer = Supplyer::factory()->create();

        $this->deleteJson("/api/admin/supplyers/{$supplyer->id}")->assertOk();

        $this->assertDatabaseHas('supplyers', ['id' => $supplyer->id, 'is_deleted' => 1]);
    }

    public function test_destroy_is_blocked_when_supplyer_has_produits(): void
    {
        $this->actingAsUserWithPermissions(['supplyers.delete']);
        $supplyer = Supplyer::factory()->create();
        Produit::factory()->create(['supplyer_id' => $supplyer->id]);

        $response = $this->deleteJson("/api/admin/supplyers/{$supplyer->id}");

        $response->assertStatus(409);
        $this->assertDatabaseHas('supplyers', ['id' => $supplyer->id, 'is_deleted' => 0]);
    }
}
