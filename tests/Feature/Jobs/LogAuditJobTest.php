<?php

namespace Tests\Feature\Jobs;

use App\Jobs\LogAuditJob;
use App\Models\AuditLog;
use App\Models\FailedAuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LogAuditJobTest extends TestCase
{
    public function test_handle_creates_an_audit_log_on_success(): void
    {
        $user = User::factory()->create();

        LogAuditJob::dispatch(
            $user->id,
            'create',
            'App\\Models\\Client',
            42,
            null,
            ['name' => 'Jane'],
            'http://localhost/api/admin/clients',
            'POST',
        );

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'create',
            'table_class' => 'App\\Models\\Client',
            'record_id' => '42',
        ]);
        $this->assertSame(0, FailedAuditLog::count());
    }

    public function test_handle_runs_synchronously_without_a_queue_worker(): void
    {
        $user = User::factory()->create();

        LogAuditJob::dispatch($user->id, 'access', null, null, null, null, null, null);

        // Pas de worker impliqué : la ligne doit déjà exister à ce point,
        // immédiatement après le dispatch, dans le même process.
        $this->assertSame(1, AuditLog::count());
    }

    public function test_handle_creates_a_failed_audit_log_with_a_retryable_payload_when_the_write_fails(): void
    {
        $user = User::factory()->create();

        // Force un échec réel de AuditLog::create() (table absente), annulé
        // par le rollback transactionnel de fin de test (LazilyRefreshDatabase).
        Schema::drop('audit_logs');

        LogAuditJob::dispatch(
            $user->id,
            'update',
            'App\\Models\\Client',
            7,
            ['name' => 'Old'],
            ['name' => 'New'],
            'http://localhost/api/admin/clients/7',
            'PUT',
        );

        $this->assertSame(1, FailedAuditLog::count());
        $failed = FailedAuditLog::first();
        $this->assertSame($user->id, $failed->user_id);
        $this->assertSame('update', $failed->action);
        $this->assertSame('App\\Models\\Client', $failed->table_class);
        $this->assertSame('7', $failed->record_id);
        $this->assertNotNull($failed->old_values);
        $this->assertNotNull($failed->new_values);
        $this->assertNotNull($failed->error_message);
    }

    public function test_bulk_record_ids_create_one_audit_per_id(): void
    {
        $user = User::factory()->create();
        $ids = range(1, 50);
        $newValues = array_map(
            fn (int $id) => ['id' => $id, 'type' => 'inventory'],
            $ids,
        );

        LogAuditJob::dispatch(
            $user->id,
            'create',
            'App\\Models\\Mouvement',
            $ids,
            null,
            $newValues,
            'http://localhost/api/admin/inventories/1/close',
            'POST',
        );

        $this->assertSame(50, AuditLog::count());
        AuditLog::all()->each(function (AuditLog $log) {
            $this->assertSame('create', $log->action);
            $this->assertSame('App\\Models\\Mouvement', $log->table_class);
            $this->assertLessThanOrEqual(255, strlen((string) $log->record_id));
            $this->assertLessThan(10, strlen((string) $log->record_id));
        });
        $this->assertSame(0, FailedAuditLog::count());
    }

    public function test_single_record_audit_unchanged(): void
    {
        $user = User::factory()->create();

        LogAuditJob::dispatch(
            $user->id,
            'create',
            'App\\Models\\Client',
            42,
            null,
            ['name' => 'Jane'],
            'http://localhost/api/admin/clients',
            'POST',
        );

        $this->assertSame(1, AuditLog::count());
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'record_id' => '42',
        ]);
    }

    public function test_failed_audit_log_survives_oversized_error_message(): void
    {
        $user = User::factory()->create();
        $oversizedMessage = str_repeat('E', 70000);

        AuditLog::creating(function () use ($oversizedMessage) {
            throw new \Exception($oversizedMessage);
        });

        try {
            LogAuditJob::dispatch(
                $user->id,
                'create',
                'App\\Models\\Mouvement',
                99,
                null,
                ['id' => 99],
                'http://localhost/api/admin/inventories/1/close',
                'POST',
            );
        } finally {
            AuditLog::flushEventListeners();
        }

        $this->assertSame(0, AuditLog::count());
        $this->assertSame(1, FailedAuditLog::count());

        $failed = FailedAuditLog::first();
        $this->assertLessThanOrEqual(65535, strlen((string) $failed->error_message));
        $this->assertStringEndsWith('...[truncated]', (string) $failed->error_message);
        $this->assertSame('99', $failed->record_id);
    }
}
