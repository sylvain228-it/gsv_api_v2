<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class AutoDeleteLogMointhly implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // delete audits logs and failed audit logs older than 30 days
        $thresholdDate = now()->subDays(30);
        $deletedAudit = \App\Models\AuditLog::where('created_at', '<', $thresholdDate)->chunkById(500, function ($logs) {
            foreach ($logs as $log) {
                $log->update(['is_deleted' => 1, 'synced' => 0]);
            }
        });
        $deletedFailed = \App\Models\FailedAuditLog::where('created_at', '<', $thresholdDate)->chunkById(500, function ($logs) {
            foreach ($logs as $log) {
                $log->update(['is_deleted' => 1, 'synced' => 0]);
            }
        });
        Log::info("Nettoyage logs : {$deletedAudit} audit(s) et {$deletedFailed} failed(s) supprimés.");
    }
}
