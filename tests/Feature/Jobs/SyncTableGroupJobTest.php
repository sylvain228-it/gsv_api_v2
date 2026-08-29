<?php

namespace Tests\Feature\Jobs;

use App\Jobs\DataSynchronJob;
use App\Jobs\SyncTableGroupJob;
use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Traits\ApiAppUtilityTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SyncTableGroupJobTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.sync.api_url' => 'https://sync.test/api',
            'services.sync.secret_key' => 'test-secret',
        ]);
    }

    public function test_stops_group_when_parent_table_sync_fails(): void
    {
        $invoice = Invoice::factory()->create(['synced' => 0]);
        $detail = InvoiceDetail::factory()->create([
            'invoice_id' => $invoice->id,
            'synced' => 0,
        ]);

        Http::fake(function ($request) {
            if (str_contains($request->url(), 'synchron-from-server')) {
                return Http::response(['success' => true, 'data' => []], 200);
            }

            if (str_contains($request->url(), 'synchron-to-server')) {
                $model = (string) ($request->data()['model'] ?? '');
                if (str_contains($model, 'InvoiceDetail')) {
                    throw new \RuntimeException('InvoiceDetail must not sync when Invoice failed');
                }

                return Http::response(['success' => false, 'message' => 'timeout'], 500);
            }

            return Http::response(['success' => true], 200);
        });

        $job = $this->makeSyncJobWithConnectivity([Invoice::class, InvoiceDetail::class]);

        $this->expectException(\RuntimeException::class);

        try {
            $job->handle();
        } finally {
            $invoice->refresh();
            $detail->refresh();
            $this->assertSame(0, $invoice->synced);
            $this->assertSame(0, $detail->synced);
        }
    }

    public function test_syncs_child_after_parent_succeeds(): void
    {
        $invoice = Invoice::factory()->create(['synced' => 0]);
        $detail = InvoiceDetail::factory()->create([
            'invoice_id' => $invoice->id,
            'synced' => 0,
        ]);

        Http::fake(function ($request) {
            if (str_contains($request->url(), 'synchron-from-server')) {
                return Http::response(['success' => true, 'data' => []], 200);
            }

            if (str_contains($request->url(), 'synchron-to-server')) {
                return Http::response(['success' => true], 200);
            }

            return Http::response(['success' => true], 200);
        });

        $job = $this->makeSyncJobWithConnectivity([Invoice::class, InvoiceDetail::class]);

        $job->handle();

        $invoice->refresh();
        $detail->refresh();
        $this->assertSame(1, $invoice->synced);
        $this->assertSame(1, $detail->synced);
    }

    public function test_dispatch_table_sync_uses_group_job_for_multiple_tables(): void
    {
        Queue::fake();
        config(['services.sync.local_port' => '8002']);
        $this->app->instance('request', Request::create('http://127.0.0.1:8002/api/test', 'POST'));

        $helper = new class
        {
            use ApiAppUtilityTrait;
        };

        $helper->dispatchTableSync(Invoice::class, InvoiceDetail::class);

        Queue::assertPushed(SyncTableGroupJob::class);
        Queue::assertNotPushed(DataSynchronJob::class);
    }

    public function test_dispatch_table_sync_uses_single_job_for_one_table(): void
    {
        Queue::fake();
        config(['services.sync.local_port' => '8002']);
        $this->app->instance('request', Request::create('http://127.0.0.1:8002/api/test', 'POST'));

        $helper = new class
        {
            use ApiAppUtilityTrait;
        };

        $helper->dispatchTableSync(Invoice::class);

        Queue::assertPushed(DataSynchronJob::class);
        Queue::assertNotPushed(SyncTableGroupJob::class);
    }

    /**
     * @param  array<int, string>  $tableClasses
     */
    private function makeSyncJobWithConnectivity(array $tableClasses): SyncTableGroupJob
    {
        return new class($tableClasses) extends SyncTableGroupJob
        {
            public function checkInternetConnectivity(): bool
            {
                return true;
            }
        };
    }
}
