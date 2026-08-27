<?php

namespace Tests\Feature\Api\Synchron;

use App\Jobs\SynchAllTablesJob;
use App\Models\Synchron;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SynchAllTablesControllerTest extends TestCase
{
    public function test_synchron_all_tables_requires_authentication(): void
    {
        $this->postJson('/api/admin/synchron-all-tables')->assertUnauthorized();
    }

    public function test_synchron_all_tables_is_rejected_off_the_local_instance(): void
    {
        $this->actingAsUserWithPermissions([]);

        $response = $this->postJson('/api/admin/synchron-all-tables');

        $response->assertStatus(403);
    }

    public function test_synchron_all_tables_is_blocked_while_another_run_is_in_progress(): void
    {
        config(['services.sync.local_port' => '8002']);
        $this->actingAsUserWithPermissions([]);
        Synchron::factory()->create(['name' => 'all_tables', 'status' => 'in_progress', 'created_at' => now()->subMinutes(30)]);

        $response = $this->postJson('/api/admin/synchron-all-tables');

        $response->assertStatus(409);
    }

    public function test_synchron_all_tables_ignores_a_stale_lock_older_than_two_hours(): void
    {
        Queue::fake();
        config(['services.sync.local_port' => '8002']);
        $this->actingAsUserWithPermissions([]);
        Synchron::factory()->create(['name' => 'all_tables', 'status' => 'in_progress', 'created_at' => now()->subHours(3)]);

        $response = $this->postJson('/api/admin/synchron-all-tables');

        $response->assertStatus(202);
    }

    public function test_synchron_all_tables_dispatches_the_job_and_creates_a_synchron_row(): void
    {
        Queue::fake();
        config(['services.sync.local_port' => '8002']);
        $this->actingAsUserWithPermissions([]);

        $response = $this->postJson('/api/admin/synchron-all-tables');

        $response->assertStatus(202);
        $this->assertNotEmpty($response->json('sync_ref'));
        $this->assertDatabaseHas('synchrons', [
            'name' => 'all_tables',
            'status' => 'in_progress',
            'reference' => $response->json('sync_ref'),
        ]);
        Queue::assertPushed(SynchAllTablesJob::class);
    }

    public function test_index_returns_null_when_no_synchron_row_exists(): void
    {
        $this->actingAsUserWithPermissions([]);

        $response = $this->getJson('/api/admin/last-synchron-all-tables');

        $response->assertOk();
        $this->assertNull($response->json('date'));
        $this->assertNull($response->json('state'));
    }

    public function test_index_returns_the_latest_synchron_row(): void
    {
        $this->actingAsUserWithPermissions([]);
        Synchron::factory()->create(['status' => 'completed']);
        $latest = Synchron::factory()->create(['status' => 'failed']);

        $response = $this->getJson('/api/admin/last-synchron-all-tables');

        $response->assertOk();
        $this->assertSame('failed', $response->json('state'));
    }
}
