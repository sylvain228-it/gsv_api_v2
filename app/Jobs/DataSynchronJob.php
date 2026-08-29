<?php

namespace App\Jobs;

use App\Traits\SynchroTableDataIfIsConnectedTraitApi;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Throwable;

class DataSynchronJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable, SynchroTableDataIfIsConnectedTraitApi;

    public const LOCAL_TO_SERVER_SYNC_LOCK = 'local-to-server-sync';

    public const LOCK_PREFIX = 'sync-table-';

    protected $tableClass;

    public $tries = 5;

    public $backoff = [10, 30, 60];

    public int $uniqueFor = 600;

    public int $timeout = 600;

    public int $maxExceptions = 5;

    /**
     * Create a new job instance.
     */
    public function __construct($tableClass)
    {
        $this->tableClass = $tableClass;
    }

    public function uniqueId(): string
    {
        return (string) $this->tableClass;
    }

    /**
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [
            (new WithoutOverlapping(self::LOCAL_TO_SERVER_SYNC_LOCK))
                ->releaseAfter(60)
                ->expireAfter(600),
        ];
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        if (! $this->checkInternetConnectivity()) {
            if ($this->attempts() >= $this->tries) {
                $this->fail(new \RuntimeException('No internet connectivity after max attempts'));

                return;
            }
            $this->release(60);

            return;
        }

        try {
            $this->getDataFromServer($this->tableClass);
            usleep(100000);
            $this->sendDataToSynchronStrict($this->tableClass);
        } catch (Throwable $e) {
            if ($this->isDatabaseLocked($e)) {
                if ($this->attempts() >= $this->tries) {
                    throw $e;
                }
                $this->release(30);

                return;
            }

            throw $e;
        }
    }

    private function isDatabaseLocked(Throwable $e): bool
    {
        $message = $e->getMessage();

        return str_contains($message, 'database is locked')
            || str_contains($message, 'General error: 5');
    }
}
