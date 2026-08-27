<?php

namespace Tests\Feature\Api\Admin;

use App\Models\Inventaire;
use App\Models\InventaireDetail;
use App\Models\Produit;
use Tests\TestCase;

class InventoryControllerTest extends TestCase
{
    public function test_index_requires_authentication(): void
    {
        $this->getJson('/api/admin/inventory')->assertUnauthorized();
    }

    public function test_index_requires_permission(): void
    {
        $this->actingAsUserWithPermissions([]);

        $this->getJson('/api/admin/inventory')->assertForbidden();
    }

    public function test_store_creates_inventaire_with_a_detail_snapshot_per_produit(): void
    {
        $this->actingAsUserWithPermissions(['inventory.create']);
        Produit::factory()->count(3)->create(['stock' => 10, 'purchase_price' => 50]);

        $response = $this->postJson('/api/admin/inventory', [
            'name' => 'Inventaire annuel',
            'reference' => 'INV-2026-01',
            'date' => now()->toDateTimeString(),
        ]);

        $response->assertCreated();
        $inventaire = Inventaire::where('reference', 'INV-2026-01')->firstOrFail();
        $this->assertSame(3, InventaireDetail::where('inventaire_id', $inventaire->id)->count());
        $this->assertDatabaseHas('inventaire_details', [
            'inventaire_id' => $inventaire->id,
            'stock_systeme' => 10,
            'status' => 'inventory',
        ]);
        $this->assertSame($inventaire->id, $response->json('data.id'));
    }

    public function test_store_is_idempotent_when_retried_with_same_saved_code(): void
    {
        $this->actingAsUserWithPermissions(['inventory.create']);
        Produit::factory()->count(2)->create(['stock' => 5, 'purchase_price' => 20]);
        $payload = [
            'name' => 'Inventaire annuel',
            'reference' => 'INV-2026-02',
            'date' => now()->toDateTimeString(),
            'saved_code' => 'inv_offline_ref_1',
        ];

        $first = $this->postJson('/api/admin/inventory', $payload);
        $first->assertCreated();
        $second = $this->postJson('/api/admin/inventory', $payload);
        $second->assertCreated();

        $this->assertSame(1, Inventaire::where('saved_code', 'inv_offline_ref_1')->count());
        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $inventaire = Inventaire::where('saved_code', 'inv_offline_ref_1')->firstOrFail();
        $this->assertSame(2, InventaireDetail::where('inventaire_id', $inventaire->id)->count());
    }

    public function test_store_rejects_duplicate_reference(): void
    {
        $this->actingAsUserWithPermissions(['inventory.create']);
        Inventaire::factory()->create(['reference' => 'INV-DUP']);

        $this->postJson('/api/admin/inventory', [
            'name' => 'Doublon',
            'reference' => 'INV-DUP',
            'date' => now()->toDateTimeString(),
        ])->assertStatus(422)->assertJsonValidationErrors(['reference']);
    }

    public function test_close_is_blocked_when_some_details_are_not_inventoried(): void
    {
        $this->actingAsUserWithPermissions(['inventory.close']);
        $inventaire = Inventaire::factory()->create(['status' => 'in_progress']);
        InventaireDetail::factory()->create(['inventaire_id' => $inventaire->id, 'status' => 'inventory']);

        $response = $this->putJson("/api/admin/inventory/close/{$inventaire->id}", [
            'status' => 'completed',
            'end_date' => now()->toDateTimeString(),
        ]);

        $response->assertStatus(403);
        $this->assertDatabaseHas('inventaires', ['id' => $inventaire->id, 'status' => 'in_progress']);
    }

    public function test_close_completes_inventaire_and_creates_adjustment_mouvement_for_ecart(): void
    {
        $this->actingAsUserWithPermissions(['inventory.close']);
        $produit = Produit::factory()->create(['stock' => 10, 'purchase_price' => 50]);
        $inventaire = Inventaire::factory()->create(['status' => 'in_progress']);
        InventaireDetail::factory()->create([
            'inventaire_id' => $inventaire->id,
            'produit_id' => $produit->id,
            'status' => 'inventoried',
            'stock_systeme' => 10,
            'stock_physique' => 8,
            'ecart' => -2,
        ]);

        $response = $this->putJson("/api/admin/inventory/close/{$inventaire->id}", [
            'status' => 'completed',
            'end_date' => now()->toDateTimeString(),
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('inventaires', ['id' => $inventaire->id, 'status' => 'completed']);
        $this->assertDatabaseHas('produits', ['id' => $produit->id, 'stock' => 8]);
        $this->assertDatabaseHas('mouvements', ['produit_id' => $produit->id, 'type' => 'inventory']);
        $this->assertDatabaseHas('mouvements', ['produit_id' => $produit->id, 'type' => 'ajust', 'quantity' => -2]);
        $this->assertSame(
            [['produit_id' => $produit->id, 'new_stock' => 8]],
            $response->json('stock_updates')
        );
    }

    public function test_reopen_is_blocked_unless_inventaire_is_completed(): void
    {
        $this->actingAsUserWithPermissions(['inventory.edit']);
        $inventaire = Inventaire::factory()->create(['status' => 'in_progress']);

        $response = $this->putJson("/api/admin/inventory/{$inventaire->id}/reopen");

        $response->assertStatus(400);
    }

    public function test_reopen_sets_status_back_to_in_progress(): void
    {
        $this->actingAsUserWithPermissions(['inventory.edit']);
        $inventaire = Inventaire::factory()->create(['status' => 'completed']);

        $this->putJson("/api/admin/inventory/{$inventaire->id}/reopen")->assertOk();

        $this->assertDatabaseHas('inventaires', ['id' => $inventaire->id, 'status' => 'in_progress']);
    }

    public function test_destroy_soft_deletes_inventaire_and_its_details(): void
    {
        $this->actingAsUserWithPermissions(['inventory.delete']);
        $inventaire = Inventaire::factory()->create(['status' => 'in_progress']);
        $detail = InventaireDetail::factory()->create(['inventaire_id' => $inventaire->id]);

        $this->deleteJson("/api/admin/inventory/{$inventaire->id}")->assertOk();

        $this->assertDatabaseHas('inventaires', ['id' => $inventaire->id, 'is_deleted' => 1]);
        $this->assertDatabaseHas('inventaire_details', ['id' => $detail->id, 'is_deleted' => 1]);
    }

    public function test_destroy_reverses_stock_when_inventaire_was_completed(): void
    {
        $this->actingAsUserWithPermissions(['inventory.delete']);
        $produit = Produit::factory()->create(['stock' => 8]);
        $inventaire = Inventaire::factory()->create(['status' => 'completed']);
        InventaireDetail::factory()->create([
            'inventaire_id' => $inventaire->id,
            'produit_id' => $produit->id,
            'ecart' => -2,
        ]);

        $this->deleteJson("/api/admin/inventory/{$inventaire->id}")->assertOk();

        $this->assertDatabaseHas('produits', ['id' => $produit->id, 'stock' => 10]);
    }

    public function test_report_returns_details_with_produit_loaded(): void
    {
        $this->actingAsUserWithPermissions(['inventory.report']);
        $inventaire = Inventaire::factory()->create();
        InventaireDetail::factory()->create(['inventaire_id' => $inventaire->id]);

        $response = $this->getJson("/api/admin/inventory/report/{$inventaire->id}");

        $response->assertOk();
        $this->assertCount(1, $response->json('details'));
        $this->assertNotNull($response->json('details.0.produit'));
    }
}
