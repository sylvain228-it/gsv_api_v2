<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class LogAuditJob implements ShouldQueue
{
    use Queueable;

    protected $userId;
    protected $action;
    protected $tableClass;
    protected $recordId;
    protected $oldValues;
    protected $newValues;
    protected $requestUrl;
    protected $method;

    /**
     * Create a new job instance.
     */
    public function __construct($userId, $action, $tableClass = null, $recordId = null, $oldValues = null, $newValues = null, $requestUrl = null, $method = null)
    {
        $this->userId = $userId;
        $this->action = $action;
        $this->tableClass = $tableClass;
        $this->recordId = $recordId;
        $this->oldValues = $oldValues;
        $this->newValues = $newValues;
        $this->requestUrl = $requestUrl;
        $this->method = $method;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            \App\Models\AuditLog::create([
                'user_id' => $this->userId,
                'username' => $this->userId ? \App\Models\User::find($this->userId)->name : 'Unknown User',
                'action' => $this->action,
                'saved_code' => uniqid('audit_'),
                'table_class' => $this->tableClass ?? '',
                'request_url' => $this->requestUrl,
                'method' => $this->method,
                'record_id' => $this->recordId,
                'old_values' => $this->oldValues ? json_encode($this->oldValues) : null,
                'new_values' => $this->newValues ? json_encode($this->newValues) : null,
            ]);
            // dispatch sync
            if ($this->requestUrl && strpos($this->requestUrl, env('LOCAL_PORT'))) {
                \App\Jobs\DataSynchronJob::dispatch(\App\Models\AuditLog::class);
            }
        } catch (\Exception $e) {
            // Log the error or handle it as needed
            \Illuminate\Support\Facades\Log::error('Failed to log audit: ' . $e->getMessage());
        }
    }
}
