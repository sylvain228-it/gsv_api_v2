<?php

namespace Tests\Feature\Api\Admin;

use App\Models\Inventaire;
use App\Models\InventaireDetail;
use App\Models\Produit;
use Tests\TestCase;

class InventoryDetailsControllerTest extends TestCase
{
    public function test_index_requires_permission(): void
    {
        $this->actingAsUserWithPermissions([]);
        $inventaire = Inventaire::factory()->create();

        $this->getJson("/api/admin/inventory/details/{$inventaire->id}")->assertForbidden();
    }

    public function test_index_returns_details_for_the_given_inventaire_only(): void
    {
        $this->actingAsUserWithPermissions(['inventory_details.view']);
        $inventaireA = Inventaire::factory()->create();
        $inventaireB = Inventaire::factory()->create();
        InventaireDetail::factory()->create(['inventaire_id' => $inventaireA->id]);
        InventaireDetail::factory()->create(['inventaire_id' => $inventaireB->id]);

        $response = $this->getJson("/api/admin/inventory/details/{$inventaireA->id}?isAll=1");

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
    }

    public function test_details_inventory_updates_stock_physique_and_computes_ecart(): void
    {
        $this->actingAsUserWithPermissions(['inventory_details.edit']);
        $produit = Produit::factory()->create(['purchase_price' => 100]);
        $inventaire = Inventaire::factory()->create();
        $detail = InventaireDetail::factory()->create([
            'inventaire_id' => $inventaire->id,
            'produit_id' => $produit->id,
            'stock_systeme' => 10,
        ]);

        $response = $this->putJson(
            "/api/admin/inventory/inventory/{$inventaire->id}/{$detail->id}",
            ['stock_physique' => 7]
        );

        $response->assertOk();
        $this->assertDatabaseHas('inventaire_details', [
            'id' => $detail->id,
            'stock_physique' => 7,
            'ecart' => -3,
            'valeur_physique' => 700,
            'status' => 'inventoried',
        ]);
    }

    public function test_details_inventory_returns_404_when_detail_does_not_belong_to_inventaire(): void
    {
        $this->actingAsUserWithPermissions(['inventory_details.edit']);
        $inventaireA = Inventaire::factory()->create();
        $inventaireB = Inventaire::factory()->create();
        $detail = InventaireDetail::factory()->create(['inventaire_id' => $inventaireB->id]);

        $this->putJson(
            "/api/admin/inventory/inventory/{$inventaireA->id}/{$detail->id}",
            ['stock_physique' => 5]
        )->assertNotFound();
    }
}
