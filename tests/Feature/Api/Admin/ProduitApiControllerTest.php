<?php

namespace Tests\Feature\Api\Admin;

use App\Models\Category;
use App\Models\Client;
use App\Models\Famille;
use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\Mouvement;
use App\Models\Produit;
use App\Models\Supplyer;
use Tests\TestCase;

class ProduitApiControllerTest extends TestCase
{
    private function validPayload(array $overrides = []): array
    {
        $user = $overrides['user_id'] ?? $this->actingAsUserWithPermissions(['products.create'])->id;

        return array_merge([
            'name' => 'Coca-Cola 33cl',
            'price' => 500,
            'purchase_price' => 300,
            'stock' => 10,
            'unit' => 'pcs',
            'user_id' => $user,
            'category_id' => Category::factory()->create()->id,
            'famille_id' => Famille::factory()->create()->id,
            'supplyer_id' => Supplyer::factory()->create()->id,
        ], $overrides);
    }

    public function test_index_requires_authentication(): void
    {
        $this->getJson('/api/admin/produits')->assertUnauthorized();
    }

    public function test_index_requires_permission(): void
    {
        $this->actingAsUserWithPermissions([]);

        $this->getJson('/api/admin/produits')->assertForbidden();
    }

    public function test_store_creates_produit_with_initial_mouvement(): void
    {
        $payload = $this->validPayload();

        $response = $this->postJson('/api/admin/produits', $payload);

        $response->assertCreated();
        $this->assertDatabaseHas('produits', ['name' => 'Coca-Cola 33cl', 'stock' => 10]);
        $produit = Produit::where('name', 'Coca-Cola 33cl')->firstOrFail();
        $this->assertDatabaseHas('mouvements', [
            'produit_id' => $produit->id,
            'type' => 'initial',
            'quantity' => 10,
        ]);
    }

    public function test_store_is_idempotent_when_retried_with_same_saved_code(): void
    {
        $payload = $this->validPayload(['saved_code' => 'client_offline_ref_1']);

        $first = $this->postJson('/api/admin/produits', $payload);
        $first->assertCreated();
        $firstId = $first->json('data.id');

        // Simule un retry client après un timeout réseau sur la première réponse :
        // même saved_code, ne doit pas créer un second produit.
        $second = $this->postJson('/api/admin/produits', $payload);
        $second->assertCreated();

        $this->assertSame($firstId, $second->json('data.id'));
        $this->assertSame(1, Produit::where('saved_code', 'client_offline_ref_1')->count());
        $this->assertSame(1, Produit::where('name', 'Coca-Cola 33cl')->count());
    }

    public function test_store_is_idempotent_when_retried_with_unique_code(): void
    {
        // Une valeur "code" unique ne doit pas faire échouer un retry
        // idempotent : le produit existant (même saved_code) doit être exclu
        // de la vérification d'unicité de son propre code.
        $payload = $this->validPayload([
            'saved_code' => 'client_offline_ref_2',
            'code' => 'RETRY-CODE-1',
        ]);

        $first = $this->postJson('/api/admin/produits', $payload);
        $first->assertCreated();
        $second = $this->postJson('/api/admin/produits', $payload);
        $second->assertCreated();

        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertSame(1, Produit::where('saved_code', 'client_offline_ref_2')->count());
    }

    public function test_store_requires_stock_of_at_least_one(): void
    {
        $payload = $this->validPayload(['stock' => 0]);

        $this->postJson('/api/admin/produits', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['stock']);
    }

    public function test_store_rejects_duplicate_code(): void
    {
        $existing = Produit::factory()->create(['code' => 'DUPLICATE']);
        $payload = $this->validPayload(['code' => 'DUPLICATE']);

        $this->postJson('/api/admin/produits', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['code']);
    }

    public function test_show_returns_computed_stock_fields(): void
    {
        $this->actingAsUserWithPermissions(['products.view']);
        $produit = Produit::factory()->create(['stock' => 25, 'purchase_price' => 100]);
        Mouvement::factory()->create([
            'produit_id' => $produit->id,
            'type' => 'initial',
            'quantity' => 25,
        ]);

        $response = $this->getJson("/api/admin/produits/{$produit->id}");

        $response->assertOk();
        $this->assertSame(25, $response->json('data.initStock'));
        $this->assertSame(2500, $response->json('data.totalStockValue'));
    }

    public function test_show_returns_404_for_missing_produit(): void
    {
        $this->actingAsUserWithPermissions(['products.view']);

        $this->getJson('/api/admin/produits/999999')->assertNotFound();
    }

    public function test_update_ignores_submitted_stock_when_non_initial_mouvement_exists(): void
    {
        $userId = $this->actingAsUserWithPermissions(['products.edit'])->id;
        $produit = Produit::factory()->create(['stock' => 10]);
        Mouvement::factory()->create(['produit_id' => $produit->id, 'type' => 'in', 'quantity' => 5]);

        $payload = $this->validPayload([
            'user_id' => $userId,
            'stock' => 999,
        ]);

        $response = $this->putJson("/api/admin/produits/{$produit->id}", $payload);

        $response->assertOk();
        $this->assertDatabaseHas('produits', ['id' => $produit->id, 'stock' => 10]);
    }

    public function test_update_returns_409_on_version_conflict(): void
    {
        $userId = $this->actingAsUserWithPermissions(['products.edit'])->id;
        $produit = Produit::factory()->create(['name' => 'Old name', 'version' => 1]);
        $staleVersion = $produit->version;

        // Une autre écriture modifie le produit entretemps (version incrémentée).
        $produit->update(['name' => 'Changed elsewhere', 'version' => $produit->version + 1]);

        $payload = $this->validPayload([
            'user_id' => $userId,
            'name' => 'My local edit',
            'base_version' => $staleVersion,
        ]);

        $response = $this->putJson("/api/admin/produits/{$produit->id}", $payload);

        $response->assertStatus(409);
        $this->assertSame('version_conflict', $response->json('code'));
        $this->assertDatabaseHas('produits', ['id' => $produit->id, 'name' => 'Changed elsewhere']);
    }

    public function test_update_succeeds_when_base_version_matches(): void
    {
        $userId = $this->actingAsUserWithPermissions(['products.edit'])->id;
        $produit = Produit::factory()->create(['name' => 'Old name', 'version' => 1]);

        $payload = $this->validPayload([
            'user_id' => $userId,
            'name' => 'My local edit',
            'base_version' => 1,
        ]);

        $response = $this->putJson("/api/admin/produits/{$produit->id}", $payload);

        $response->assertOk();
        $this->assertDatabaseHas('produits', ['id' => $produit->id, 'name' => 'My local edit', 'version' => 2]);
    }

    public function test_update_unit_modifies_only_the_unit(): void
    {
        $this->actingAsUserWithPermissions(['products.edit']);
        $produit = Produit::factory()->create(['unit' => 'pcs']);

        $response = $this->putJson("/api/admin/produits/update-unit/{$produit->id}", ['unit' => 'carton']);

        $response->assertOk();
        $this->assertDatabaseHas('produits', ['id' => $produit->id, 'unit' => 'carton']);
    }

    public function test_destroy_is_blocked_when_produit_has_invoice_details(): void
    {
        $this->actingAsUserWithPermissions(['products.delete']);
        $produit = Produit::factory()->create();
        $client = Client::factory()->create();
        $invoice = Invoice::create([
            'client_id' => $client->id,
            'invoice_number' => 'INV-TEST-'.uniqid(),
            'saved_code' => 'inv_'.uniqid(),
            'date' => now(),
            'subtotal' => 500,
            'total' => 500,
            'balance' => 0,
        ]);
        InvoiceDetail::create([
            'invoice_id' => $invoice->id,
            'produit_id' => $produit->id,
            'quantity' => 1,
            'unit_price' => 500,
            'total' => 500,
            'saved_code' => 'invd_'.uniqid(),
        ]);

        $response = $this->deleteJson("/api/admin/produits/{$produit->id}");

        $response->assertStatus(409);
        $this->assertDatabaseHas('produits', ['id' => $produit->id, 'is_deleted' => 0]);
    }

    public function test_destroy_soft_deletes_produit_without_invoice_details(): void
    {
        $this->actingAsUserWithPermissions(['products.delete']);
        $produit = Produit::factory()->create();

        $this->deleteJson("/api/admin/produits/{$produit->id}")->assertOk();

        $this->assertDatabaseHas('produits', ['id' => $produit->id, 'is_deleted' => 1]);
    }

    public function test_get_low_stock_products(): void
    {
        $this->actingAsUserWithPermissions([]);
        Produit::factory()->create(['stock' => 2, 'seuil' => 5]);
        Produit::factory()->create(['stock' => 50, 'seuil' => 5]);

        $response = $this->getJson('/api/admin/produits-low-stock');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
    }

    public function test_get_out_of_stock_products(): void
    {
        $this->actingAsUserWithPermissions([]);
        Produit::factory()->create(['stock' => 0]);
        Produit::factory()->create(['stock' => 10]);

        $response = $this->getJson('/api/admin/produits-out-of-stock');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
    }

    public function test_get_total_products_quantity_by_family(): void
    {
        $this->actingAsUserWithPermissions([]);
        $famille = Famille::factory()->create();
        Produit::factory()->count(2)->create(['famille_id' => $famille->id, 'stock' => 10]);

        $response = $this->getJson('/api/admin/total-products-quantity-by-family');

        $response->assertOk();
        $row = collect($response->json('data'))->firstWhere('name', $famille->name);
        $this->assertNotNull($row);
        $this->assertSame(2, $row['total_products']);
        $this->assertSame(20, $row['total_stock']);
    }

    public function test_import_creates_and_updates_produits_transactionally(): void
    {
        $this->actingAsUserWithPermissions(['products.import']);
        $famille = Famille::factory()->create();
        $category = Category::factory()->create();
        $supplyer = Supplyer::factory()->create();
        $existing = Produit::factory()->create(['code' => 'IMP-EXIST', 'stock' => 5]);

        $data = [
            [
                'code' => 'IMP-EXIST',
                'name' => $existing->name,
                'price' => $existing->price,
                'stock' => 8,
                'unit' => 'pcs',
                'famille_id' => $famille->id,
                'category_id' => $category->id,
                'supplyer_id' => $supplyer->id,
                'purchase_price' => 100,
            ],
            [
                'code' => 'IMP-NEW',
                'name' => 'Nouveau produit',
                'price' => 1000,
                'stock' => 3,
                'unit' => 'pcs',
                'famille_id' => $famille->id,
                'category_id' => $category->id,
                'supplyer_id' => $supplyer->id,
                'purchase_price' => 100,
            ],
        ];

        $response = $this->postJson('/api/admin/produits/import', ['data' => json_encode($data)]);

        $response->assertCreated();
        $this->assertSame(1, $response->json('created'));
        $this->assertSame(1, $response->json('updated'));
        $this->assertDatabaseHas('produits', ['code' => 'IMP-EXIST', 'stock' => 8]);
        $this->assertDatabaseHas('produits', ['code' => 'IMP-NEW', 'stock' => 3]);
    }
}
