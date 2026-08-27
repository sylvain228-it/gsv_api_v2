<?php

namespace Tests\Feature\Api\Admin;

use App\Models\Inventaire;
use App\Models\Mouvement;
use App\Models\Produit;
use App\Models\User;
use Tests\TestCase;

class MouvementControllerTest extends TestCase
{
    public function test_index_requires_authentication(): void
    {
        $this->getJson('/api/admin/mouvements')->assertUnauthorized();
    }

    public function test_index_requires_permission(): void
    {
        $this->actingAsUserWithPermissions([]);

        $this->getJson('/api/admin/mouvements')->assertForbidden();
    }

    public function test_store_requires_permission(): void
    {
        $this->actingAsUserWithPermissions([]);
        $produit = Produit::factory()->create();

        $this->postJson('/api/admin/mouvements', [
            'produit_id' => $produit->id,
            'type' => 'in',
            'quantity' => 5,
            'date' => now()->toDateTimeString(),
            'user_id' => User::factory()->create()->id,
        ])->assertForbidden();
    }

    public function test_store_in_increments_stock(): void
    {
        $user = $this->actingAsUserWithPermissions(['mouvements.create']);
        $produit = Produit::factory()->create(['stock' => 10]);

        $response = $this->postJson('/api/admin/mouvements', [
            'produit_id' => $produit->id,
            'type' => 'in',
            'quantity' => 5,
            'motif' => 'Test',
            'date' => now()->toDateTimeString(),
            'user_id' => $user->id,
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('produits', ['id' => $produit->id, 'stock' => 15]);
        $this->assertDatabaseHas('mouvements', ['produit_id' => $produit->id, 'type' => 'in', 'quantity' => 5]);
    }

    public function test_store_out_decrements_stock(): void
    {
        $user = $this->actingAsUserWithPermissions(['mouvements.create']);
        $produit = Produit::factory()->create(['stock' => 10, 'price' => 700]);

        $response = $this->postJson('/api/admin/mouvements', [
            'produit_id' => $produit->id,
            'type' => 'out',
            'quantity' => 4,
            'motif' => 'Test',
            'date' => now()->toDateTimeString(),
            'user_id' => $user->id,
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('produits', ['id' => $produit->id, 'stock' => 6]);
        $this->assertDatabaseHas('mouvements', [
            'produit_id' => $produit->id,
            'type' => 'out',
            'quantity' => 4,
            'unit_price' => 700,
        ]);
    }

    public function test_store_out_rejects_insufficient_stock(): void
    {
        $user = $this->actingAsUserWithPermissions(['mouvements.create']);
        $produit = Produit::factory()->create(['stock' => 2]);

        $response = $this->postJson('/api/admin/mouvements', [
            'produit_id' => $produit->id,
            'type' => 'out',
            'quantity' => 10,
            'motif' => 'Test',
            'date' => now()->toDateTimeString(),
            'user_id' => $user->id,
        ]);

        $response->assertStatus(422);
        $this->assertDatabaseHas('produits', ['id' => $produit->id, 'stock' => 2]);
        $this->assertDatabaseMissing('mouvements', ['produit_id' => $produit->id]);
    }

    public function test_store_is_idempotent_when_retried_with_same_saved_code(): void
    {
        $user = $this->actingAsUserWithPermissions(['mouvements.create']);
        $produit = Produit::factory()->create(['stock' => 10]);
        $payload = [
            'produit_id' => $produit->id,
            'type' => 'in',
            'quantity' => 5,
            'motif' => 'Test',
            'date' => now()->toDateTimeString(),
            'user_id' => $user->id,
            'saved_code' => 'mouv_offline_ref_1',
        ];

        $first = $this->postJson('/api/admin/mouvements', $payload);
        $first->assertCreated();
        $second = $this->postJson('/api/admin/mouvements', $payload);
        $second->assertCreated();

        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertSame(15, $first->json('data.new_stock'));
        $this->assertSame(1, Mouvement::where('saved_code', 'mouv_offline_ref_1')->count());
        $this->assertDatabaseHas('produits', ['id' => $produit->id, 'stock' => 15]);
    }

    public function test_store_ajust_requires_a_plus_or_minus_prefixed_quantity(): void
    {
        $user = $this->actingAsUserWithPermissions(['mouvements.create']);
        $produit = Produit::factory()->create(['stock' => 10]);

        $response = $this->postJson('/api/admin/mouvements', [
            'produit_id' => $produit->id,
            'type' => 'ajust',
            'quantity' => 5,
            'motif' => 'Test',
            'date' => now()->toDateTimeString(),
            'user_id' => $user->id,
        ]);

        $response->assertStatus(422);
        $this->assertDatabaseHas('produits', ['id' => $produit->id, 'stock' => 10]);
    }

    public function test_store_ajust_with_plus_prefix_increases_stock(): void
    {
        $user = $this->actingAsUserWithPermissions(['mouvements.create']);
        $produit = Produit::factory()->create(['stock' => 10]);

        $response = $this->postJson('/api/admin/mouvements', [
            'produit_id' => $produit->id,
            'type' => 'ajust',
            'quantity' => '+5',
            'motif' => 'Test',
            'date' => now()->toDateTimeString(),
            'user_id' => $user->id,
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('produits', ['id' => $produit->id, 'stock' => 15]);
    }

    public function test_store_ajust_with_minus_prefix_decreases_stock(): void
    {
        $user = $this->actingAsUserWithPermissions(['mouvements.create']);
        $produit = Produit::factory()->create(['stock' => 10]);

        $response = $this->postJson('/api/admin/mouvements', [
            'produit_id' => $produit->id,
            'type' => 'ajust',
            'quantity' => '-4',
            'motif' => 'Test',
            'date' => now()->toDateTimeString(),
            'user_id' => $user->id,
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('produits', ['id' => $produit->id, 'stock' => 6]);
    }

    public function test_mouvements_by_product_returns_only_that_products_mouvements(): void
    {
        $this->actingAsUserWithPermissions(['mouvements.view']);
        $produitA = Produit::factory()->create();
        $produitB = Produit::factory()->create();
        Mouvement::factory()->create(['produit_id' => $produitA->id]);
        Mouvement::factory()->create(['produit_id' => $produitB->id]);

        $response = $this->getJson("/api/admin/mouvements-by-product/{$produitA->id}");

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
    }

    public function test_all_mouvements_after_last_inventory_returns_404_for_missing_inventaire(): void
    {
        $this->actingAsUserWithPermissions(['mouvements.view']);

        $this->getJson('/api/admin/mouvements-after-or-equal-last-inventory/999999')->assertNotFound();
    }

    public function test_all_mouvements_after_last_inventory_filters_by_date(): void
    {
        $this->actingAsUserWithPermissions(['mouvements.view']);
        $inventaire = Inventaire::factory()->create(['date' => now()->subDays(2)]);
        $produit = Produit::factory()->create();
        Mouvement::factory()->create(['produit_id' => $produit->id, 'date' => now()->subDays(5)]);
        Mouvement::factory()->create(['produit_id' => $produit->id, 'date' => now()]);

        $response = $this->getJson("/api/admin/mouvements-after-or-equal-last-inventory/{$inventaire->id}");

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
    }
}
