<?php

namespace Tests\Feature\Jobs;

use App\Jobs\SynchAllTablesJob;
use App\Models\Synchron;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SynchAllTablesJobTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Never let this job reach the real network, regardless of what it tries to call.
        Http::fake(['*' => Http::response(['success' => true, 'data' => []], 200)]);
        config(['services.sync.api_url' => 'https://sync.test/api', 'services.sync.secret_key' => 'test-secret']);
    }

    public function test_handle_is_a_noop_when_the_synchron_record_is_missing(): void
    {
        $job = new SynchAllTablesJob('sync_does_not_exist');

        $job->handle();

        Http::assertNothingSent();
    }

    public function test_handle_marks_the_synchron_row_completed(): void
    {
        User::factory()->create();
        $sync = Synchron::factory()->create(['reference' => 'sync_ref_1', 'status' => 'in_progress']);

        $job = new SynchAllTablesJob('sync_ref_1');
        $job->handle();

        $sync->refresh();
        $this->assertSame('completed', $sync->status);
        $this->assertNotEmpty($sync->response);
        $decoded = json_decode($sync->response, true);
        $this->assertArrayHasKey(User::class, $decoded);
    }
}
