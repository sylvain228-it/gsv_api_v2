<?php

namespace Tests\Feature\Api\Admin;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Produit;
use App\Models\Sale;
use App\Models\SaleDetail;
use Tests\TestCase;

class OrderControllerTest extends TestCase
{
    private function orderPayload(array $overrides = []): array
    {
        $client = Client::factory()->create();
        $produit = Produit::factory()->create(['stock' => 20, 'price' => 500]);

        $cartContent = json_encode([
            [
                'produit' => ['id' => $produit->id, 'unit' => 'pcs', 'price' => 500],
                'quantity' => 2,
                'price' => 500,
                'discount' => 0,
            ],
        ]);

        return array_merge([
            'date' => now()->toDateTimeString(),
            'client_id' => $client->id,
            'discount' => 0,
            'other_fees' => 0,
            'status' => 'completed',
            'pay_type' => 'cash',
            'pay_status' => 'completed',
            'subtotal' => 1000,
            'tax' => 0,
            'total_amount' => 1000,
            'paid' => 1000,
            'balance' => 0,
            'cart_content' => $cartContent,
        ], $overrides + ['__produit' => $produit]);
    }

    public function test_index_requires_authentication(): void
    {
        $this->getJson('/api/admin/orders')->assertUnauthorized();
    }

    public function test_index_requires_permission(): void
    {
        $this->actingAsUserWithPermissions([]);

        $this->getJson('/api/admin/orders')->assertForbidden();
    }

    public function test_store_requires_permission(): void
    {
        $this->actingAsUserWithPermissions([]);
        $payload = $this->orderPayload();
        unset($payload['__produit']);

        $this->postJson('/api/admin/orders', $payload)->assertForbidden();
    }

    public function test_store_creates_sale_invoice_and_decrements_stock(): void
    {
        $this->actingAsUserWithPermissions(['orders.create']);
        $payload = $this->orderPayload();
        $produit = $payload['__produit'];
        unset($payload['__produit']);

        $response = $this->postJson('/api/admin/orders', $payload);

        $response->assertCreated();
        $sale = Sale::first();
        $this->assertNotNull($sale);
        $this->assertDatabaseHas('invoices', ['sale_id' => $sale->id, 'type' => 'sale']);
        $this->assertDatabaseHas('sale_details', ['sale_id' => $sale->id, 'produit_id' => $produit->id, 'quantity' => 2]);
        $this->assertDatabaseHas('produits', ['id' => $produit->id, 'stock' => 18]);
        $this->assertDatabaseHas('mouvements', ['produit_id' => $produit->id, 'type' => 'out', 'quantity' => 2]);
        $this->assertSame($sale->id, $response->json('invoice.sale.id'));
        $this->assertSame(
            [['produit_id' => $produit->id, 'new_stock' => 18]],
            $response->json('stock_updates')
        );
    }

    public function test_store_is_idempotent_when_retried_with_same_saved_code(): void
    {
        $this->actingAsUserWithPermissions(['orders.create']);
        $payload = $this->orderPayload();
        $produit = $payload['__produit'];
        unset($payload['__produit']);
        $payload['saved_code'] = 'sale_offline_ref_1';

        $first = $this->postJson('/api/admin/orders', $payload);
        $first->assertCreated();
        $second = $this->postJson('/api/admin/orders', $payload);
        $second->assertCreated();

        $this->assertSame(1, Sale::where('saved_code', 'sale_offline_ref_1')->count());
        $this->assertSame($first->json('invoice.sale_id'), $second->json('invoice.sale_id'));
        $this->assertSame(1, SaleDetail::where('produit_id', $produit->id)->count());
        $this->assertDatabaseHas('produits', ['id' => $produit->id, 'stock' => 18]);
        $this->assertSame($first->json('stock_updates'), $second->json('stock_updates'));
        $this->assertSame(
            [['produit_id' => $produit->id, 'new_stock' => 18]],
            $second->json('stock_updates')
        );
    }

    public function test_store_rolls_back_entirely_when_stock_is_insufficient(): void
    {
        $this->actingAsUserWithPermissions(['orders.create']);
        $client = Client::factory()->create();
        $produit = Produit::factory()->create(['stock' => 1, 'price' => 500]);

        $cartContent = json_encode([
            [
                'produit' => ['id' => $produit->id, 'unit' => 'pcs', 'price' => 500],
                'quantity' => 5,
                'price' => 500,
                'discount' => 0,
            ],
        ]);

        $response = $this->postJson('/api/admin/orders', [
            'date' => now()->toDateTimeString(),
            'client_id' => $client->id,
            'discount' => 0,
            'other_fees' => 0,
            'status' => 'completed',
            'pay_type' => 'cash',
            'pay_status' => 'completed',
            'subtotal' => 2500,
            'tax' => 0,
            'total_amount' => 2500,
            'paid' => 2500,
            'balance' => 0,
            'cart_content' => $cartContent,
        ]);

        $response->assertStatus(422);
        $this->assertDatabaseHas('produits', ['id' => $produit->id, 'stock' => 1]);
        $this->assertSame(0, Sale::count());
        $this->assertSame(0, Invoice::count());
    }

    public function test_update_status_to_cancelled_delegates_to_destroy_and_restocks(): void
    {
        $this->actingAsUserWithPermissions(['orders.edit', 'orders.cancel']);
        $produit = Produit::factory()->create(['stock' => 10]);
        $sale = Sale::factory()->create();
        SaleDetail::factory()->create(['sale_id' => $sale->id, 'produit_id' => $produit->id, 'quantity' => 3]);

        $response = $this->postJson("/api/admin/orders-update-status/{$sale->id}", ['status' => 'cancelled']);

        $response->assertOk();
        $this->assertDatabaseHas('sales', ['id' => $sale->id, 'is_deleted' => 1]);
        $this->assertDatabaseHas('produits', ['id' => $produit->id, 'stock' => 13]);
        $this->assertDatabaseHas('mouvements', ['produit_id' => $produit->id, 'type' => 'in', 'quantity' => 3]);
        $this->assertSame(
            [['produit_id' => $produit->id, 'new_stock' => 13]],
            $response->json('stock_updates')
        );
    }

    public function test_update_status_updates_sale_status_and_bumps_version(): void
    {
        $this->actingAsUserWithPermissions(['orders.edit']);
        $sale = Sale::factory()->create(['status' => 'pending', 'version' => 1]);

        $response = $this->postJson("/api/admin/orders-update-status/{$sale->id}", ['status' => 'completed']);

        $response->assertOk();
        $this->assertDatabaseHas('sales', ['id' => $sale->id, 'status' => 'completed', 'version' => 2]);
        $this->assertSame(2, $response->json('sale.version'));
    }

    public function test_update_status_returns_409_when_base_version_is_stale(): void
    {
        $this->actingAsUserWithPermissions(['orders.edit']);
        $sale = Sale::factory()->create(['status' => 'pending', 'version' => 3]);

        $response = $this->postJson("/api/admin/orders-update-status/{$sale->id}", [
            'status' => 'completed',
            'base_version' => 2,
        ]);

        $response->assertStatus(409);
        $this->assertSame('version_conflict', $response->json('code'));
        $this->assertDatabaseHas('sales', ['id' => $sale->id, 'status' => 'pending', 'version' => 3]);
    }

    public function test_assign_client_updates_sale_client(): void
    {
        $this->actingAsUserWithPermissions(['orders.edit']);
        $sale = Sale::factory()->create();
        $newClient = Client::factory()->create();

        $response = $this->postJson("/api/admin/assign-order-to-client/{$sale->id}", ['client_id' => $newClient->id]);

        $response->assertOk();
        $this->assertDatabaseHas('sales', ['id' => $sale->id, 'client_id' => $newClient->id]);
        $this->assertSame($newClient->id, $response->json('sale.client_id'));
    }

    public function test_assign_client_returns_409_when_base_version_is_stale(): void
    {
        $this->actingAsUserWithPermissions(['orders.edit']);
        $sale = Sale::factory()->create(['version' => 3]);
        $newClient = Client::factory()->create();

        $response = $this->postJson("/api/admin/assign-order-to-client/{$sale->id}", [
            'client_id' => $newClient->id,
            'base_version' => 2,
        ]);

        $response->assertStatus(409);
        $this->assertSame('version_conflict', $response->json('code'));
        $this->assertDatabaseHas('sales', ['id' => $sale->id, 'version' => 3]);
    }

    public function test_get_by_ref_requires_permission(): void
    {
        $this->actingAsUserWithPermissions([]);
        $sale = Sale::factory()->create();

        $this->getJson("/api/admin/orders-ref/{$sale->ref}")->assertForbidden();
    }

    public function test_get_by_ref_returns_the_matching_sale(): void
    {
        $this->actingAsUserWithPermissions(['orders.view']);
        $sale = Sale::factory()->create(['ref' => 'VEN-UNIQUE-1']);

        $response = $this->getJson('/api/admin/orders-ref/VEN-UNIQUE-1');

        $response->assertOk();
        $this->assertSame($sale->id, $response->json('data.id'));
    }

    public function test_destroy_is_blocked_without_cancel_permission(): void
    {
        $this->actingAsUserWithPermissions([]);
        $sale = Sale::factory()->create();

        $this->deleteJson("/api/admin/orders/{$sale->id}")->assertForbidden();
    }

    public function test_destroy_restocks_and_returns_stock_updates(): void
    {
        $this->actingAsUserWithPermissions(['orders.cancel']);
        $produit = Produit::factory()->create(['stock' => 4]);
        $sale = Sale::factory()->create();
        SaleDetail::factory()->create(['sale_id' => $sale->id, 'produit_id' => $produit->id, 'quantity' => 3]);

        $response = $this->deleteJson("/api/admin/orders/{$sale->id}");

        $response->assertOk();
        $this->assertDatabaseHas('produits', ['id' => $produit->id, 'stock' => 7]);
        $this->assertSame(
            [['produit_id' => $produit->id, 'new_stock' => 7]],
            $response->json('stock_updates')
        );
    }
}
