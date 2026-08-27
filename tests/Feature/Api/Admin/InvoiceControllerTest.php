<?php

namespace Tests\Feature\Api\Admin;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\Produit;
use App\Models\Sale;
use App\Models\SaleDetail;
use Tests\TestCase;

class InvoiceControllerTest extends TestCase
{
    public function test_index_requires_authentication(): void
    {
        $this->getJson('/api/admin/invoices')->assertUnauthorized();
    }

    public function test_index_requires_permission(): void
    {
        $this->actingAsUserWithPermissions([]);

        $this->getJson('/api/admin/invoices')->assertForbidden();
    }

    public function test_store_converts_a_pending_sale_into_an_invoice(): void
    {
        $this->actingAsUserWithPermissions(['invoices.create']);
        $client = Client::factory()->create();
        $sale = Sale::factory()->create(['ref' => 'VEN-PEND-1', 'balance' => 500, 'paid' => 500, 'total_amount' => 1000]);
        SaleDetail::factory()->create(['sale_id' => $sale->id]);

        $invoiceData = [
            'client_id' => $client->id,
            'discount' => 0,
            'date' => now()->toDateTimeString(),
            'due_date' => null,
            'subtotal' => 1000,
            'tax' => 0,
            'total' => 1000,
            'paid' => 500,
            'total_paid' => 500,
            'balance' => 500,
            'pay_type' => 'partial',
            'type' => 'sale',
        ];
        $saleData = [
            'ref' => 'VEN-PEND-1',
            'pay_type' => 'partial',
            'pay_status' => 'in progress',
            'status' => 'pending',
            'paid' => 1000,
            'balance' => 0,
        ];

        $response = $this->postJson('/api/admin/invoices/store', [
            'invoice' => json_encode($invoiceData),
            'sale' => json_encode($saleData),
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('invoices', ['sale_id' => $sale->id, 'invoice_number' => $response->json('invoice.invoice_number')]);
        $this->assertDatabaseHas('sales', ['id' => $sale->id, 'balance' => 0, 'paid' => 1000]);
    }

    public function test_store_is_idempotent_when_retried_with_same_saved_code(): void
    {
        $this->actingAsUserWithPermissions(['invoices.create']);
        $client = Client::factory()->create();
        $sale = Sale::factory()->create(['ref' => 'VEN-PEND-2', 'balance' => 500, 'paid' => 500, 'total_amount' => 1000]);
        SaleDetail::factory()->create(['sale_id' => $sale->id]);

        $invoiceData = [
            'client_id' => $client->id, 'discount' => 0, 'date' => now()->toDateTimeString(), 'due_date' => null,
            'subtotal' => 1000, 'tax' => 0, 'total' => 1000, 'paid' => 500, 'total_paid' => 500, 'balance' => 500,
            'pay_type' => 'partial', 'type' => 'sale',
        ];
        $saleData = [
            'ref' => 'VEN-PEND-2', 'pay_type' => 'partial', 'pay_status' => 'in progress',
            'status' => 'pending', 'paid' => 1000, 'balance' => 0,
        ];
        $payload = [
            'invoice' => json_encode($invoiceData),
            'sale' => json_encode($saleData),
            'saved_code' => 'invoice_offline_ref_1',
        ];

        $first = $this->postJson('/api/admin/invoices/store', $payload);
        $first->assertCreated();
        $second = $this->postJson('/api/admin/invoices/store', $payload);
        $second->assertCreated();

        $this->assertSame(1, Invoice::where('saved_code', 'invoice_offline_ref_1')->count());
        $this->assertSame($first->json('invoice.id'), $second->json('invoice.id'));
        $this->assertSame($sale->id, $second->json('sale.id'));
    }

    public function test_store_returns_409_when_base_version_is_stale(): void
    {
        $this->actingAsUserWithPermissions(['invoices.create']);
        $client = Client::factory()->create();
        $sale = Sale::factory()->create(['ref' => 'VEN-PEND-3', 'balance' => 500, 'paid' => 500, 'total_amount' => 1000, 'version' => 3]);
        SaleDetail::factory()->create(['sale_id' => $sale->id]);

        $invoiceData = [
            'client_id' => $client->id, 'discount' => 0, 'date' => now()->toDateTimeString(), 'due_date' => null,
            'subtotal' => 1000, 'tax' => 0, 'total' => 1000, 'paid' => 500, 'total_paid' => 500, 'balance' => 500,
            'pay_type' => 'partial', 'type' => 'sale',
        ];
        $saleData = [
            'ref' => 'VEN-PEND-3', 'pay_type' => 'partial', 'pay_status' => 'in progress',
            'status' => 'pending', 'paid' => 1000, 'balance' => 0,
        ];

        $response = $this->postJson('/api/admin/invoices/store', [
            'invoice' => json_encode($invoiceData),
            'sale' => json_encode($saleData),
            'base_version' => 2,
        ]);

        $response->assertStatus(409);
        $this->assertSame('version_conflict', $response->json('code'));
        $this->assertSame(0, Invoice::count());
    }

    public function test_store_returns_404_when_no_sale_has_a_positive_balance(): void
    {
        $this->actingAsUserWithPermissions(['invoices.create']);
        Sale::factory()->create(['ref' => 'VEN-PAID', 'balance' => 0]);

        $response = $this->postJson('/api/admin/invoices/store', [
            'invoice' => json_encode(['dummy' => true]),
            'sale' => json_encode(['ref' => 'VEN-PAID']),
        ]);

        $response->assertNotFound();
    }

    public function test_direct_sell_creates_sale_invoice_and_decrements_stock(): void
    {
        $this->actingAsUserWithPermissions(['invoices.create']);
        $client = Client::factory()->create();
        $produit = Produit::factory()->create(['stock' => 15, 'price' => 400]);

        $saleData = [
            'client_id' => $client->id,
            'discount' => 0,
            'date' => now()->toDateTimeString(),
            'due_date' => null,
            'subtotal' => 800,
            'tax' => 0,
            'total_amount' => 800,
            'pay_type' => 'cash',
            'pay_status' => 'completed',
            'status' => 'completed',
            'paid' => 800,
            'balance' => 0,
        ];
        $invoiceData = [
            'client_id' => $client->id,
            'discount' => 0,
            'date' => now()->toDateTimeString(),
            'due_date' => null,
            'subtotal' => 800,
            'tax' => 0,
            'total' => 800,
            'paid' => 800,
            'total_paid' => 800,
            'balance' => 0,
            'pay_type' => 'cash',
            'type' => 'direct',
        ];
        $cartContents = [
            [
                'produit' => ['id' => $produit->id, 'unit' => 'pcs', 'price' => 400],
                'quantity' => 2,
                'price' => 400,
                'discount' => 0,
            ],
        ];

        $response = $this->postJson('/api/admin/invoices/direct-sell', [
            'sale' => json_encode($saleData),
            'invoice' => json_encode($invoiceData),
            'cart_contents' => json_encode($cartContents),
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('produits', ['id' => $produit->id, 'stock' => 13]);
        $this->assertDatabaseHas('sale_details', ['produit_id' => $produit->id, 'quantity' => 2]);
        $this->assertSame(Sale::first()->id, $response->json('invoice.sale.id'));
        $this->assertSame(
            [['produit_id' => $produit->id, 'new_stock' => 13]],
            $response->json('stock_updates')
        );
    }

    public function test_direct_sell_is_idempotent_when_retried_with_same_saved_code(): void
    {
        $this->actingAsUserWithPermissions(['invoices.create']);
        $client = Client::factory()->create();
        $produit = Produit::factory()->create(['stock' => 15, 'price' => 400]);

        $saleData = [
            'client_id' => $client->id,
            'discount' => 0,
            'date' => now()->toDateTimeString(),
            'due_date' => null,
            'subtotal' => 800,
            'tax' => 0,
            'total_amount' => 800,
            'pay_type' => 'cash',
            'pay_status' => 'completed',
            'status' => 'completed',
            'paid' => 800,
            'balance' => 0,
        ];
        $invoiceData = [
            'client_id' => $client->id,
            'discount' => 0,
            'date' => now()->toDateTimeString(),
            'due_date' => null,
            'subtotal' => 800,
            'tax' => 0,
            'total' => 800,
            'paid' => 800,
            'total_paid' => 800,
            'balance' => 0,
            'pay_type' => 'cash',
            'type' => 'direct',
        ];
        $cartContents = [
            [
                'produit' => ['id' => $produit->id, 'unit' => 'pcs', 'price' => 400],
                'quantity' => 2,
                'price' => 400,
                'discount' => 0,
            ],
        ];
        $payload = [
            'sale' => json_encode($saleData),
            'invoice' => json_encode($invoiceData),
            'cart_contents' => json_encode($cartContents),
            'saved_code' => 'sale_offline_ref_1',
        ];

        $first = $this->postJson('/api/admin/invoices/direct-sell', $payload);
        $first->assertCreated();
        $second = $this->postJson('/api/admin/invoices/direct-sell', $payload);
        $second->assertCreated();

        $this->assertSame(1, Sale::where('saved_code', 'sale_offline_ref_1')->count());
        $this->assertSame($first->json('invoice.sale_id'), $second->json('invoice.sale_id'));
        $this->assertSame(1, SaleDetail::where('produit_id', $produit->id)->count());
        $this->assertDatabaseHas('produits', ['id' => $produit->id, 'stock' => 13]);
        $this->assertSame($first->json('stock_updates'), $second->json('stock_updates'));
        $this->assertSame(
            [['produit_id' => $produit->id, 'new_stock' => 13]],
            $second->json('stock_updates')
        );
    }

    public function test_direct_sell_rejects_insufficient_stock(): void
    {
        $this->actingAsUserWithPermissions(['invoices.create']);
        $client = Client::factory()->create();
        $produit = Produit::factory()->create(['stock' => 1, 'price' => 400]);

        $saleData = [
            'client_id' => $client->id, 'discount' => 0, 'date' => now()->toDateTimeString(), 'due_date' => null,
            'subtotal' => 800, 'tax' => 0, 'total_amount' => 800, 'pay_type' => 'cash', 'pay_status' => 'completed',
            'status' => 'completed', 'paid' => 800, 'balance' => 0,
        ];
        $invoiceData = [
            'client_id' => $client->id, 'discount' => 0, 'date' => now()->toDateTimeString(), 'due_date' => null,
            'subtotal' => 800, 'tax' => 0, 'total' => 800, 'paid' => 800, 'total_paid' => 800, 'balance' => 0,
            'pay_type' => 'cash', 'type' => 'direct',
        ];
        $cartContents = [[
            'produit' => ['id' => $produit->id, 'unit' => 'pcs', 'price' => 400],
            'quantity' => 5,
            'price' => 400,
            'discount' => 0,
        ]];

        $response = $this->postJson('/api/admin/invoices/direct-sell', [
            'sale' => json_encode($saleData),
            'invoice' => json_encode($invoiceData),
            'cart_contents' => json_encode($cartContents),
        ]);

        $response->assertStatus(422);
        $this->assertDatabaseHas('produits', ['id' => $produit->id, 'stock' => 1]);
        $this->assertSame(0, Sale::count());
    }

    public function test_store_proforma_creates_invoice_without_a_sale(): void
    {
        $this->actingAsUserWithPermissions(['invoices.proforma.create']);
        $client = Client::factory()->create();
        $produit = Produit::factory()->create();

        $invoiceData = [
            'client_id' => $client->id, 'discount' => 0, 'date' => now()->toDateTimeString(), 'due_date' => null,
            'subtotal' => 500, 'tax' => 0, 'total' => 500, 'paid' => 0, 'total_paid' => 0, 'balance' => 500,
            'pay_type' => 'credit',
        ];
        $cartContents = [[
            'produit' => ['id' => $produit->id, 'unit' => 'pcs'],
            'quantity' => 1,
            'price' => 500,
            'discount' => 0,
        ]];

        $response = $this->postJson('/api/admin/invoices/proforma', [
            'invoice' => json_encode($invoiceData),
            'cart_contents' => json_encode($cartContents),
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('invoices', ['type' => 'proforma', 'sale_id' => null]);
    }

    public function test_store_proforma_is_idempotent_when_retried_with_same_saved_code(): void
    {
        $this->actingAsUserWithPermissions(['invoices.proforma.create']);
        $client = Client::factory()->create();
        $produit = Produit::factory()->create();

        $invoiceData = [
            'client_id' => $client->id, 'discount' => 0, 'date' => now()->toDateTimeString(), 'due_date' => null,
            'subtotal' => 500, 'tax' => 0, 'total' => 500, 'paid' => 0, 'total_paid' => 0, 'balance' => 500,
            'pay_type' => 'credit',
        ];
        $cartContents = [[
            'produit' => ['id' => $produit->id, 'unit' => 'pcs'],
            'quantity' => 1,
            'price' => 500,
            'discount' => 0,
        ]];
        $payload = [
            'invoice' => json_encode($invoiceData),
            'cart_contents' => json_encode($cartContents),
            'saved_code' => 'proforma_offline_ref_1',
        ];

        $first = $this->postJson('/api/admin/invoices/proforma', $payload);
        $first->assertCreated();
        $second = $this->postJson('/api/admin/invoices/proforma', $payload);
        $second->assertCreated();

        $this->assertSame(1, Invoice::where('saved_code', 'proforma_offline_ref_1')->count());
        $this->assertSame($first->json('invoice.id'), $second->json('invoice.id'));
    }

    public function test_update_invoice_proforma_replaces_details_and_soft_deletes_removed_items(): void
    {
        $this->actingAsUserWithPermissions(['invoices.proforma.edit']);
        $client = Client::factory()->create();
        $invoice = Invoice::factory()->create(['type' => 'proforma', 'client_id' => $client->id]);
        $keptProduit = Produit::factory()->create();
        $removedProduit = Produit::factory()->create();
        InvoiceDetail::factory()->create(['invoice_id' => $invoice->id, 'produit_id' => $keptProduit->id]);
        $removedDetail = InvoiceDetail::factory()->create(['invoice_id' => $invoice->id, 'produit_id' => $removedProduit->id]);

        $invoiceData = [
            'client_id' => $client->id, 'discount' => 0, 'date' => now()->toDateTimeString(), 'due_date' => null,
            'subtotal' => 300, 'tax' => 0, 'total' => 300, 'total_paid' => 0, 'balance' => 300, 'pay_type' => 'credit',
        ];
        $cartContents = [[
            'produit' => ['id' => $keptProduit->id, 'unit' => 'pcs'],
            'quantity' => 3,
            'price' => 100,
            'discount' => 0,
        ]];

        $response = $this->putJson("/api/admin/invoices/proforma/update/{$invoice->id}", [
            'invoice' => json_encode($invoiceData),
            'cart_contents' => json_encode($cartContents),
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('invoice_details', ['id' => $removedDetail->id, 'is_deleted' => 1]);
        $this->assertDatabaseHas('invoice_details', ['invoice_id' => $invoice->id, 'produit_id' => $keptProduit->id, 'quantity' => 3, 'is_deleted' => 0]);
    }

    public function test_update_invoice_proforma_returns_409_when_base_version_is_stale(): void
    {
        $this->actingAsUserWithPermissions(['invoices.proforma.edit']);
        $client = Client::factory()->create();
        $invoice = Invoice::factory()->create(['type' => 'proforma', 'client_id' => $client->id, 'version' => 3]);
        $produit = Produit::factory()->create();

        $invoiceData = [
            'client_id' => $client->id, 'discount' => 0, 'date' => now()->toDateTimeString(), 'due_date' => null,
            'subtotal' => 300, 'tax' => 0, 'total' => 300, 'total_paid' => 0, 'balance' => 300, 'pay_type' => 'credit',
        ];
        $cartContents = [[
            'produit' => ['id' => $produit->id, 'unit' => 'pcs'],
            'quantity' => 1,
            'price' => 300,
            'discount' => 0,
        ]];

        $response = $this->putJson("/api/admin/invoices/proforma/update/{$invoice->id}", [
            'invoice' => json_encode($invoiceData),
            'cart_contents' => json_encode($cartContents),
            'base_version' => 2,
        ]);

        $response->assertStatus(409);
        $this->assertSame('version_conflict', $response->json('code'));
        $this->assertDatabaseHas('invoices', ['id' => $invoice->id, 'version' => 3]);
    }

    public function test_copy_invoice_proforma_duplicates_invoice_and_details(): void
    {
        $this->actingAsUserWithPermissions(['invoices.proforma.create']);
        $original = Invoice::factory()->create(['type' => 'proforma']);
        InvoiceDetail::factory()->count(2)->create(['invoice_id' => $original->id]);

        $response = $this->postJson("/api/admin/invoices/proforma/copy/{$original->id}");

        $response->assertCreated();
        $newId = $response->json('invoice.id');
        $this->assertNotSame($original->id, $newId);
        $this->assertSame(2, InvoiceDetail::where('invoice_id', $newId)->count());
    }

    public function test_copy_invoice_proforma_is_idempotent_when_retried_with_same_saved_code(): void
    {
        $this->actingAsUserWithPermissions(['invoices.proforma.create']);
        $original = Invoice::factory()->create(['type' => 'proforma']);
        InvoiceDetail::factory()->count(2)->create(['invoice_id' => $original->id]);

        $first = $this->postJson("/api/admin/invoices/proforma/copy/{$original->id}", ['saved_code' => 'copy_offline_ref_1']);
        $first->assertCreated();
        $second = $this->postJson("/api/admin/invoices/proforma/copy/{$original->id}", ['saved_code' => 'copy_offline_ref_1']);
        $second->assertCreated();

        $this->assertSame(1, Invoice::where('saved_code', 'copy_offline_ref_1')->count());
        $this->assertSame($first->json('invoice.id'), $second->json('invoice.id'));
    }

    public function test_empty_invoice_creates_a_zeroed_invoice(): void
    {
        $this->actingAsUserWithPermissions(['invoices.empty']);
        Client::factory()->create(['id' => 1]);

        $response = $this->postJson('/api/admin/invoices/empty-invoice');

        $response->assertCreated();
        $this->assertDatabaseHas('invoices', ['type' => 'empty', 'total' => 0]);
    }

    public function test_empty_invoice_is_idempotent_when_retried_with_same_saved_code(): void
    {
        $this->actingAsUserWithPermissions(['invoices.empty']);
        Client::factory()->create(['id' => 1]);

        $first = $this->postJson('/api/admin/invoices/empty-invoice', ['saved_code' => 'empty_offline_ref_1']);
        $first->assertCreated();
        $second = $this->postJson('/api/admin/invoices/empty-invoice', ['saved_code' => 'empty_offline_ref_1']);
        $second->assertCreated();

        $this->assertSame(1, Invoice::where('saved_code', 'empty_offline_ref_1')->count());
        $this->assertSame($first->json('data.id'), $second->json('data.id'));
    }

    public function test_destroy_of_a_proforma_requires_proforma_delete_permission(): void
    {
        $this->actingAsUserWithPermissions(['invoices.delete']);
        $invoice = Invoice::factory()->create(['type' => 'proforma']);

        $this->deleteJson("/api/admin/invoices/delete/{$invoice->id}")->assertForbidden();
    }

    public function test_destroy_of_a_proforma_succeeds_with_only_proforma_delete_permission(): void
    {
        $this->actingAsUserWithPermissions(['invoices.proforma.delete']);
        $invoice = Invoice::factory()->create(['type' => 'proforma']);

        $this->deleteJson("/api/admin/invoices/delete/{$invoice->id}")->assertOk();
        $this->assertDatabaseHas('invoices', ['id' => $invoice->id, 'is_deleted' => 1]);
    }

    public function test_destroy_of_a_direct_invoice_requires_invoices_delete_permission(): void
    {
        $this->actingAsUserWithPermissions(['invoices.proforma.delete']);
        $invoice = Invoice::factory()->create(['type' => 'direct']);

        $this->deleteJson("/api/admin/invoices/delete/{$invoice->id}")->assertForbidden();
    }

    public function test_destroy_reverses_stock_and_cancels_sale_for_a_direct_invoice(): void
    {
        $this->actingAsUserWithPermissions(['invoices.delete']);
        $produit = Produit::factory()->create(['stock' => 5]);
        $sale = Sale::factory()->create();
        SaleDetail::factory()->create(['sale_id' => $sale->id, 'produit_id' => $produit->id, 'quantity' => 2]);
        $invoice = Invoice::factory()->create(['type' => 'direct', 'sale_id' => $sale->id]);
        InvoiceDetail::factory()->create(['invoice_id' => $invoice->id, 'produit_id' => $produit->id, 'quantity' => 2]);

        $response = $this->deleteJson("/api/admin/invoices/delete/{$invoice->id}");

        $response->assertOk();
        $this->assertDatabaseHas('produits', ['id' => $produit->id, 'stock' => 7]);
        $this->assertDatabaseHas('sales', ['id' => $sale->id, 'is_deleted' => 1]);
        $this->assertDatabaseHas('invoices', ['id' => $invoice->id, 'is_deleted' => 1]);
        $this->assertSame(
            [['produit_id' => $produit->id, 'new_stock' => 7]],
            $response->json('stock_updates')
        );
    }

    public function test_destroy_returns_empty_stock_updates_for_a_proforma(): void
    {
        $this->actingAsUserWithPermissions(['invoices.proforma.delete', 'invoices.delete']);
        $invoice = Invoice::factory()->create(['type' => 'proforma']);
        InvoiceDetail::factory()->create(['invoice_id' => $invoice->id]);

        $response = $this->deleteJson("/api/admin/invoices/delete/{$invoice->id}");

        $response->assertOk();
        $this->assertSame([], $response->json('stock_updates'));
    }
}
