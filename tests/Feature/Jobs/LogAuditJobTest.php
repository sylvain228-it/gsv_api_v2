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
}
