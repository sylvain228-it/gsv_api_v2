<?php

namespace Tests\Feature\Api\Admin;

use App\Models\AuditLog;
use Tests\TestCase;

class AuditControllerTest extends TestCase
{
    public function test_index_requires_authentication(): void
    {
        $this->getJson('/api/admin/audit-logs')->assertUnauthorized();
    }

    public function test_index_returns_non_deleted_logs_for_any_authenticated_user(): void
    {
        $this->actingAsUserWithPermissions([]);
        AuditLog::factory()->count(2)->create();
        AuditLog::factory()->create(['is_deleted' => 1]);

        $response = $this->getJson('/api/admin/audit-logs');

        $response->assertOk();
        $this->assertSame(2, $response->json('total_data'));
    }

    public function test_index_filters_by_query(): void
    {
        $this->actingAsUserWithPermissions([]);
        AuditLog::factory()->create(['action' => 'create', 'table_class' => 'App\\Models\\Produit', 'request_url' => '/api/admin/produits']);
        AuditLog::factory()->create(['action' => 'delete', 'table_class' => 'App\\Models\\Client', 'request_url' => '/api/admin/clients']);

        $response = $this->getJson('/api/admin/audit-logs?query=Produit');

        $response->assertOk();
        $this->assertSame(1, $response->json('search_result_count'));
    }

    public function test_destroy_requires_data_or_users_delete_permission(): void
    {
        $this->actingAsUserWithPermissions([]);
        $log = AuditLog::factory()->create();

        $this->deleteJson("/api/admin/audit-logs/{$log->id}")->assertForbidden();
    }

    public function test_destroy_soft_deletes_a_single_log(): void
    {
        $this->actingAsUserWithPermissions(['data.delete']);
        $log = AuditLog::factory()->create();

        $this->deleteJson("/api/admin/audit-logs/{$log->id}")->assertOk();

        $this->assertDatabaseHas('audit_logs', ['id' => $log->id, 'is_deleted' => 1]);
    }

    public function test_destroy_by_filter_bulk_soft_deletes_matching_logs_only(): void
    {
        $this->actingAsUserWithPermissions(['users.delete']);
        AuditLog::factory()->create(['table_class' => 'App\\Models\\Produit', 'request_url' => '/api/admin/produits']);
        AuditLog::factory()->create(['table_class' => 'App\\Models\\Produit', 'request_url' => '/api/admin/produits']);
        $unrelated = AuditLog::factory()->create(['table_class' => 'App\\Models\\Client', 'request_url' => '/api/admin/clients']);

        $response = $this->deleteJson('/api/admin/audit-logs?query=Produit');

        $response->assertOk();
        $this->assertSame(2, $response->json('deleted_count'));
        $this->assertDatabaseHas('audit_logs', ['id' => $unrelated->id, 'is_deleted' => 0]);
    }
}
