<?php

namespace App\Jobs;

use App\Models\AuditLog;
use App\Models\FailedAuditLog;
use App\Models\User;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Log;

/**
 * Volontairement synchrone (pas de ShouldQueue) : le serveur tourne comme
 * processus local sans worker de file d'attente supervisé — un job mis en
 * file ici ne s'exécuterait jamais. ::dispatch(...) (fourni par Dispatchable)
 * exécute donc directement handle() dans la requête courante.
 */
class LogAuditJob
{
    use Dispatchable;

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
        $this->recordId = $this->normalizeRecordId($recordId);
        $this->oldValues = $this->normalizeAuditPayload($oldValues);
        $this->newValues = $this->normalizeAuditPayload($newValues);
        $this->requestUrl = $requestUrl;
        $this->method = $method;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            $payload = [
                'user_id' => $this->userId,
                'username' => $this->userId ? User::find($this->userId)?->name : 'Unknown User',
                'action' => $this->action,
                'saved_code' => uniqid('audit_'),
                'table_class' => $this->tableClass ?? '',
                'request_url' => $this->requestUrl,
                'method' => $this->method,
                'record_id' => $this->normalizeRecordId($this->recordId),
                'old_values' => $this->normalizeAuditPayload($this->oldValues),
                'new_values' => $this->normalizeAuditPayload($this->newValues),
            ];

            foreach (['record_id', 'old_values', 'new_values'] as $key) {
                if (is_array($payload[$key])) {
                    $payload[$key] = json_encode($payload[$key], JSON_UNESCAPED_UNICODE);
                }
            }

            try {
                AuditLog::create($payload);
            } catch (\Exception $e) {
                FailedAuditLog::create([
                    'user_id' => $payload['user_id'],
                    'username' => $payload['username'],
                    'action' => $payload['action'],
                    'error_message' => $e->getMessage(),
                    'request_url' => $payload['request_url'],
                    'method' => $payload['method'],
                    'table_class' => $payload['table_class'],
                    'record_id' => $payload['record_id'],
                    'old_values' => $payload['old_values'],
                    'new_values' => $payload['new_values'],
                    'saved_code' => uniqid('fail_'),
                ]);

                return;
            }

            // Dispatch table sync after mutations only (not access audits).
            // AuditLog itself is synced by the scheduled full sync to avoid queue flooding.
            if (
                $this->action !== 'access'
                && $this->tableClass
                && class_exists($this->tableClass)
                && $this->requestUrl
            ) {
                $localPort = config('services.sync.local_port', env('LOCAL_PORT'));
                if ($localPort && str_contains($this->requestUrl, (string) $localPort)) {
                    DataSynchronJob::dispatch($this->tableClass);
                }
            }
        } catch (\Exception $e) {
            Log::error('Failed to log audit: '.$e->getMessage());
        }
    }

    private function normalizeAuditPayload($value)
    {
        if ($value === null) {
            return null;
        }

        if (is_string($value) || is_numeric($value) || is_bool($value)) {
            return $value;
        }

        if (is_object($value)) {
            if (method_exists($value, 'toArray')) {
                return json_encode($value->toArray());
            }

            if (method_exists($value, 'toJson')) {
                return $value->toJson();
            }

            if (method_exists($value, '__toString')) {
                return (string) $value;
            }

            return json_encode($value);
        }

        return json_encode($value);
    }

    private function normalizeRecordId($recordId)
    {
        if ($recordId === null) {
            return null;
        }

        if (is_string($recordId) || is_numeric($recordId) || is_bool($recordId)) {
            return $recordId;
        }

        if (is_array($recordId)) {
            $allScalars = collect($recordId)->every(fn ($item) => is_scalar($item));

            return $allScalars ? implode(',', $recordId) : json_encode($recordId);
        }

        if (is_object($recordId)) {
            if (method_exists($recordId, 'getKey')) {
                return $recordId->getKey();
            }

            if (method_exists($recordId, '__toString')) {
                return (string) $recordId;
            }

            return json_encode($recordId);
        }

        return (string) $recordId;
    }
}
