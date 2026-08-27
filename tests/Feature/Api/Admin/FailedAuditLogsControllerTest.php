<?php

namespace Tests\Feature\Api\Admin;

use App\Models\FailedAuditLog;
use Tests\TestCase;

class FailedAuditLogsControllerTest extends TestCase
{
    public function test_index_requires_authentication(): void
    {
        $this->getJson('/api/admin/failed-audit-logs')->assertUnauthorized();
    }

    public function test_index_is_reachable_by_any_authenticated_user_without_a_specific_permission(): void
    {
        $this->actingAsUserWithPermissions([]);
        FailedAuditLog::factory()->count(2)->create();

        $response = $this->getJson('/api/admin/failed-audit-logs');

        $response->assertOk();
        $this->assertSame(2, $response->json('total_data'));
    }

    public function test_req_action_delete_requires_data_or_users_delete_permission(): void
    {
        $this->actingAsUserWithPermissions([]);
        FailedAuditLog::factory()->create(['action' => 'POST', 'error_message' => 'boom']);

        $this->getJson('/api/admin/failed-audit-logs?query=boom&reqAction=DELETE')->assertForbidden();

        $this->assertSame(1, FailedAuditLog::where('is_deleted', 0)->where('error_message', 'boom')->count());
    }

    public function test_req_action_delete_bulk_soft_deletes_logs_matched_by_query(): void
    {
        $this->actingAsUserWithPermissions(['data.delete']);
        FailedAuditLog::factory()->create(['action' => 'POST', 'error_message' => 'boom']);
        $unrelated = FailedAuditLog::factory()->create(['action' => 'GET', 'error_message' => 'other']);

        $this->getJson('/api/admin/failed-audit-logs?query=boom&reqAction=DELETE')->assertOk();

        $this->assertSame(0, FailedAuditLog::where('is_deleted', 0)->where('error_message', 'boom')->count());
        $this->assertDatabaseHas('failed_audit_logs', ['id' => $unrelated->id, 'is_deleted' => 0]);
    }

    public function test_destroy_requires_data_or_users_delete_permission(): void
    {
        $this->actingAsUserWithPermissions([]);
        $failed = FailedAuditLog::factory()->create();

        $this->deleteJson("/api/admin/failed-audit-logs/{$failed->id}")->assertForbidden();
    }

    public function test_destroy_soft_deletes_a_single_failed_log(): void
    {
        $this->actingAsUserWithPermissions(['data.delete']);
        $failed = FailedAuditLog::factory()->create();

        $this->deleteJson("/api/admin/failed-audit-logs/{$failed->id}")->assertOk();

        $this->assertDatabaseHas('failed_audit_logs', ['id' => $failed->id, 'is_deleted' => 1]);
    }

    public function test_retry_requires_data_or_users_delete_permission(): void
    {
        $this->actingAsUserWithPermissions([]);
        $failed = FailedAuditLog::factory()->create();

        $this->postJson("/api/admin/failed-audit-logs/{$failed->id}/retry")->assertForbidden();
    }

    public function test_retry_recreates_the_audit_log_and_removes_the_failed_entry(): void
    {
        $this->actingAsUserWithPermissions(['data.delete']);
        $failed = FailedAuditLog::factory()->create([
            'action' => 'update',
            'table_class' => 'App\\Models\\Client',
            'record_id' => '9',
            'old_values' => json_encode(['name' => 'Old']),
            'new_values' => json_encode(['name' => 'New']),
        ]);

        $response = $this->postJson("/api/admin/failed-audit-logs/{$failed->id}/retry");

        $response->assertOk();
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'update',
            'table_class' => 'App\\Models\\Client',
            'record_id' => '9',
        ]);
        $this->assertDatabaseHas('failed_audit_logs', ['id' => $failed->id, 'is_deleted' => 1]);
    }

    public function test_retry_returns_404_for_an_unknown_failed_log(): void
    {
        $this->actingAsUserWithPermissions(['data.delete']);

        $this->postJson('/api/admin/failed-audit-logs/999999/retry')->assertNotFound();
    }
}
