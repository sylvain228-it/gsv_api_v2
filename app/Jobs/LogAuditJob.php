<?php

namespace App\Jobs;

use App\Models\AuditLog;
use App\Models\FailedAuditLog;
use App\Models\User;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Volontairement synchrone (pas de ShouldQueue) : le serveur tourne comme
 * processus local sans worker de file d'attente supervisé — un job mis en
 * file ici ne s'exécuterait jamais. ::dispatch(...) (fourni par Dispatchable)
 * exécute donc directement handle() dans la requête courante.
 */
class LogAuditJob
{
    use Dispatchable;

    private const STRING_COLUMN_LIMIT = 255;

    private const TEXT_COLUMN_LIMIT = 65535;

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
            foreach ($this->expandBulkEntries() as $entry) {
                $this->writeSingleAudit(
                    $entry['record_id'],
                    $entry['old_values'],
                    $entry['new_values'],
                );
            }
        } catch (\Exception $e) {
            Log::error('Failed to log audit: '.$e->getMessage());
        }
    }

    /**
     * @return array<int, array{record_id: mixed, old_values: mixed, new_values: mixed}>
     */
    private function expandBulkEntries(): array
    {
        if (! $this->isBulkAudit()) {
            return [[
                'record_id' => $this->recordId,
                'old_values' => $this->oldValues,
                'new_values' => $this->newValues,
            ]];
        }

        $ids = array_values($this->recordId);
        $entries = [];

        foreach ($ids as $index => $id) {
            $entries[] = [
                'record_id' => $id,
                'old_values' => $this->valueAtBulkIndex($this->oldValues, $index),
                'new_values' => $this->valueAtBulkIndex($this->newValues, $index),
            ];
        }

        return $entries;
    }

    private function isBulkAudit(): bool
    {
        if (! is_array($this->recordId) || count($this->recordId) <= 1) {
            return false;
        }

        return collect($this->recordId)->every(fn ($item) => is_scalar($item));
    }

    private function valueAtBulkIndex($values, int $index)
    {
        if ($values === null) {
            return null;
        }

        if (is_array($values) && array_key_exists($index, $values)) {
            return $values[$index];
        }

        if ($values instanceof \Illuminate\Support\Collection && $values->has($index)) {
            return $values->get($index);
        }

        return $values;
    }

    private function writeSingleAudit($recordId, $oldValues, $newValues): void
    {
        $payload = $this->buildPayload($recordId, $oldValues, $newValues);
        $payload = $this->fitAuditColumnLimits($payload);

        try {
            AuditLog::create($payload);
        } catch (\Exception $e) {
            $this->writeFailedAudit($payload, $e);
        }
    }

    private function buildPayload($recordId, $oldValues, $newValues): array
    {
        $payload = [
            'user_id' => $this->userId,
            'username' => $this->userId ? User::find($this->userId)?->name : 'Unknown User',
            'action' => $this->action,
            'saved_code' => uniqid('audit_'),
            'table_class' => $this->tableClass ?? '',
            'request_url' => $this->requestUrl,
            'method' => $this->method,
            'record_id' => $this->normalizeRecordId($recordId),
            'old_values' => $this->normalizeAuditPayload($oldValues),
            'new_values' => $this->normalizeAuditPayload($newValues),
        ];

        foreach (['record_id', 'old_values', 'new_values'] as $key) {
            if (is_array($payload[$key])) {
                $payload[$key] = json_encode($payload[$key], JSON_UNESCAPED_UNICODE);
            }
        }

        return $payload;
    }

    private function writeFailedAudit(array $payload, \Exception $e): void
    {
        FailedAuditLog::create($this->fitAuditColumnLimits([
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
        ]));
    }

    private function fitAuditColumnLimits(array $payload): array
    {
        foreach (['record_id', 'table_class', 'action', 'username', 'request_url', 'method'] as $key) {
            if (array_key_exists($key, $payload) && $payload[$key] !== null) {
                $payload[$key] = $this->limitString((string) $payload[$key], self::STRING_COLUMN_LIMIT);
            }
        }

        foreach (['old_values', 'new_values', 'error_message'] as $key) {
            if (array_key_exists($key, $payload) && $payload[$key] !== null) {
                $payload[$key] = $this->limitString((string) $payload[$key], self::TEXT_COLUMN_LIMIT);
            }
        }

        return $payload;
    }

    private function limitString(string $value, int $limit): string
    {
        if (strlen($value) <= $limit) {
            return $value;
        }

        $suffix = '...[truncated]';
        $maxLength = max(0, $limit - strlen($suffix));

        return Str::limit($value, $maxLength, $suffix);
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
