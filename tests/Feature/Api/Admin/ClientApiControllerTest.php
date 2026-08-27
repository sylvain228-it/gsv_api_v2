<?php

namespace Tests\Feature\Api\Admin;

use App\Models\Client;
use App\Models\Invoice;
use Tests\TestCase;

class ClientApiControllerTest extends TestCase
{
    public function test_index_requires_authentication(): void
    {
        $this->getJson('/api/admin/clients')->assertUnauthorized();
    }

    public function test_index_requires_permission(): void
    {
        $this->actingAsUserWithPermissions([]);

        $this->getJson('/api/admin/clients')->assertForbidden();
    }

    public function test_index_returns_only_non_deleted_clients(): void
    {
        $this->actingAsUserWithPermissions(['clients.view']);

        Client::factory()->count(3)->create();
        Client::factory()->create(['is_deleted' => 1]);

        $response = $this->getJson('/api/admin/clients?isAll=1');

        $response->assertOk();
        $this->assertCount(3, $response->json('data'));
    }

    public function test_index_filters_by_client_type_when_paginated(): void
    {
        $this->actingAsUserWithPermissions(['clients.view']);

        Client::factory()->create(['name' => 'Alpha Wholesale', 'type' => 'grossiste']);
        Client::factory()->create(['name' => 'Beta Retail', 'type' => 'detail']);

        $response = $this->getJson('/api/admin/clients?client_type=grossiste');

        $response->assertOk();
        $this->assertSame(1, $response->json('search_result_count'));
        $this->assertCount(1, $response->json('data.data'));
        $this->assertSame('Alpha Wholesale', $response->json('data.data.0.name'));
    }

    public function test_index_with_isall_ignores_type_and_query_filters(): void
    {
        $this->actingAsUserWithPermissions(['clients.view']);

        Client::factory()->create(['name' => 'Alpha Wholesale', 'type' => 'grossiste']);
        Client::factory()->create(['name' => 'Beta Retail', 'type' => 'detail']);

        $response = $this->getJson('/api/admin/clients?isAll=1&client_type=grossiste');

        $response->assertOk();
        $this->assertCount(2, $response->json('data'));
    }

    public function test_store_creates_client(): void
    {
        $this->actingAsUserWithPermissions(['clients.create']);

        $response = $this->postJson('/api/admin/clients', [
            'name' => 'Nouveau client',
            'phone' => '91112233',
            'email' => 'client@example.com',
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('clients', ['name' => 'Nouveau client']);
    }

    public function test_store_is_idempotent_when_retried_with_same_saved_code(): void
    {
        $this->actingAsUserWithPermissions(['clients.create']);
        $payload = [
            'name' => 'Nouveau client',
            'phone' => '91112233',
            'saved_code' => 'client_offline_ref_1',
        ];

        $first = $this->postJson('/api/admin/clients', $payload);
        $first->assertCreated();
        $second = $this->postJson('/api/admin/clients', $payload);
        $second->assertCreated();

        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertSame(1, Client::where('saved_code', 'client_offline_ref_1')->count());
    }

    public function test_store_validates_required_and_unique_phone(): void
    {
        $this->actingAsUserWithPermissions(['clients.create']);
        Client::factory()->create(['phone' => '91112233']);

        $this->postJson('/api/admin/clients', [
            'phone' => '91112233',
        ])->assertStatus(422)->assertJsonValidationErrors(['name', 'phone']);
    }

    public function test_update_modifies_client(): void
    {
        $this->actingAsUserWithPermissions(['clients.edit']);
        $client = Client::factory()->create(['name' => 'Old']);

        $response = $this->putJson("/api/admin/clients/{$client->id}", ['name' => 'New']);

        $response->assertOk();
        $this->assertDatabaseHas('clients', ['id' => $client->id, 'name' => 'New']);
    }

    public function test_update_returns_404_for_missing_client(): void
    {
        $this->actingAsUserWithPermissions(['clients.edit']);

        $this->putJson('/api/admin/clients/999999', ['name' => 'New'])->assertNotFound();
    }

    public function test_update_returns_409_on_version_conflict(): void
    {
        $this->actingAsUserWithPermissions(['clients.edit']);
        $client = Client::factory()->create(['name' => 'Old', 'version' => 1]);
        $client->update(['name' => 'Changed elsewhere', 'version' => 2]);

        $response = $this->putJson("/api/admin/clients/{$client->id}", [
            'name' => 'My local edit',
            'base_version' => 1,
        ]);

        $response->assertStatus(409);
        $this->assertSame('version_conflict', $response->json('code'));
        $this->assertDatabaseHas('clients', ['id' => $client->id, 'name' => 'Changed elsewhere']);
    }

    public function test_update_succeeds_when_base_version_matches(): void
    {
        $this->actingAsUserWithPermissions(['clients.edit']);
        $client = Client::factory()->create(['name' => 'Old', 'version' => 1]);

        $response = $this->putJson("/api/admin/clients/{$client->id}", [
            'name' => 'My local edit',
            'base_version' => 1,
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('clients', ['id' => $client->id, 'name' => 'My local edit', 'version' => 2]);
    }

    public function test_destroy_soft_deletes_client(): void
    {
        $this->actingAsUserWithPermissions(['clients.delete']);
        $client = Client::factory()->create();

        $this->deleteJson("/api/admin/clients/{$client->id}")->assertOk();

        $this->assertDatabaseHas('clients', ['id' => $client->id, 'is_deleted' => 1]);
    }

    public function test_destroy_is_blocked_when_client_has_invoices(): void
    {
        $this->actingAsUserWithPermissions(['clients.delete']);
        $client = Client::factory()->create();
        Invoice::create([
            'client_id' => $client->id,
            'invoice_number' => 'INV-TEST-0001',
            'saved_code' => 'inv_'.uniqid(),
            'date' => now(),
            'subtotal' => 1000,
            'total' => 1000,
            'balance' => 1000,
        ]);

        $response = $this->deleteJson("/api/admin/clients/{$client->id}");

        $response->assertStatus(409);
        $this->assertDatabaseHas('clients', ['id' => $client->id, 'is_deleted' => 0]);
    }
}
