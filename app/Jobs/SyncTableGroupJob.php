<?php

namespace App\Jobs;

use App\Traits\SynchroTableDataIfIsConnectedTraitApi;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Throwable;

class SyncTableGroupJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable, SynchroTableDataIfIsConnectedTraitApi;

    /** @var array<int, string> */
    protected array $tableClasses;

    public $tries = 5;

    public $backoff = [10, 30, 60];

    public int $uniqueFor = 600;

    public int $timeout = 600;

    public int $maxExceptions = 5;

    /**
     * @param  array<int, string>  $tableClasses
     */
    public function __construct(array $tableClasses)
    {
        $this->tableClasses = array_values($tableClasses);
    }

    public function uniqueId(): string
    {
        return 'sync-group-'.md5(implode('|', $this->tableClasses));
    }

    /**
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [
            (new WithoutOverlapping(DataSynchronJob::LOCAL_TO_SERVER_SYNC_LOCK))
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
            foreach ($this->tableClasses as $tableClass) {
                $this->getDataFromServer($tableClass);
                usleep(100000);
                $this->sendDataToSynchronStrict($tableClass);
                usleep(100000);
            }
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
