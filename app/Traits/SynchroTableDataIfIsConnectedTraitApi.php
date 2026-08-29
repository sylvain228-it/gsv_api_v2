<?php

namespace App\Traits;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Client;
use App\Models\FailedAuditLog;
use App\Models\Famille;
use App\Models\Inventaire;
use App\Models\InventaireDetail;
use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\Mouvement;
use App\Models\Produit;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\Supplyer;
use App\Models\Synchron;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

trait SynchroTableDataIfIsConnectedTraitApi
{
    protected int $syncChunkSize = 200;

    protected int $httpTimeout = 60;

    protected int $httpConnectTimeout = 5;

    public function checkInternetConnectivity(): bool
    {
        $apiUrl = config('services.sync.api_url', env('API_URL'));
        if (! $apiUrl) {
            return false;
        }

        $host = parse_url($apiUrl, PHP_URL_HOST);
        $port = parse_url($apiUrl, PHP_URL_PORT)
            ?: (parse_url($apiUrl, PHP_URL_SCHEME) === 'https' ? 443 : 80);

        if (! $host) {
            return false;
        }

        $connected = @fsockopen($host, (int) $port, $errno, $errstr, 3);
        if ($connected) {
            fclose($connected);

            return true;
        }

        return false;
    }

    public function sendDataToSynchron(string $tableClass)
    {
        return $this->sendDataToSynchronInternal($tableClass, strict: false);
    }

    public function sendDataToSynchronStrict(string $tableClass): void
    {
        $this->sendDataToSynchronInternal($tableClass, strict: true);
    }

    private function sendDataToSynchronInternal(string $tableClass, bool $strict)
    {
        Log::info('Starting data synchronization for table: '.$tableClass);

        $totalSent = 0;
        $hasMore = true;

        while ($hasMore) {
            $localDataToServer = $tableClass::where('synced', 0)
                ->orderBy('id')
                ->limit($this->syncChunkSize)
                ->get();

            if ($localDataToServer->isEmpty()) {
                $hasMore = false;
                break;
            }

            $payload = $this->prepareDataForSync($tableClass, $localDataToServer);
            Log::info('Sending sync chunk for table: '.$tableClass, [
                'count' => $localDataToServer->count(),
            ]);

            try {
                $response = Http::timeout($this->httpTimeout)
                    ->connectTimeout($this->httpConnectTimeout)
                    ->post(rtrim(config('services.sync.api_url', env('API_URL')), '/').'/synchron-to-server', [
                        'model' => json_encode($tableClass),
                        'data' => json_encode($payload),
                        'secret_key' => config('services.sync.secret_key', env('API_SECRET_KEY')),
                    ]);

                if ($response->successful()) {
                    $data = $response->json();
                    if (! empty($data['success'])) {
                        $ids = $localDataToServer->pluck('id');
                        $tableClass::whereIn('id', $ids)->update(['synced' => 1]);
                        $tableClass::whereIn('id', $ids)->where('is_deleted', 1)->delete();
                        $totalSent += $localDataToServer->count();
                        continue;
                    }
                    Log::error('Failed to sync data to server for table: '.$tableClass, [
                        'message' => $data['message'] ?? null,
                    ]);

                    if ($strict) {
                        throw new \RuntimeException(
                            'Failed to sync data to server for table: '.$tableClass
                            .': '.($data['message'] ?? 'unknown error')
                        );
                    }

                    return $totalSent > 0;
                }

                Log::error('Failed to synchronize data to server for table: '.$tableClass, [
                    'http_status' => $response->status(),
                ]);

                if ($strict) {
                    throw new \RuntimeException(
                        'Failed to synchronize data to server for table: '.$tableClass
                        .' (HTTP '.$response->status().')'
                    );
                }

                return $totalSent > 0;
            } catch (\RuntimeException $e) {
                throw $e;
            } catch (\Exception $e) {
                Log::error('Failed to send data to server for table: '.$tableClass.'. Error: '.$e->getMessage());

                if ($strict) {
                    throw new \RuntimeException(
                        'Failed to send data to server for table: '.$tableClass.'. Error: '.$e->getMessage(),
                        0,
                        $e
                    );
                }

                return $totalSent > 0;
            }
        }

        if ($totalSent === 0) {
            Log::info('No local data to synchronize to server for table: '.$tableClass);
        }

        return $totalSent > 0;
    }

    public function getDataFromServer(string $tableClass)
    {
        try {
            $offset = 0;
            $anyImported = false;

            while (true) {
                $response = Http::timeout($this->httpTimeout)
                    ->connectTimeout($this->httpConnectTimeout)
                    ->post(rtrim(config('services.sync.api_url', env('API_URL')), '/').'/synchron-from-server', [
                        'model' => json_encode($tableClass),
                        'secret_key' => config('services.sync.secret_key', env('API_SECRET_KEY')),
                        'limit' => $this->syncChunkSize,
                        'offset' => $offset,
                    ]);

                if (! $response->successful()) {
                    Log::error('Failed to synchronize data from server for table: '.$tableClass, [
                        'http_status' => $response->status(),
                    ]);

                    return $anyImported;
                }

                $data = $response->json();
                if (empty($data['success'])) {
                    Log::error('Failed to synchronize data from server for table: '.$tableClass, [
                        'message' => $data['message'] ?? null,
                    ]);

                    return $anyImported;
                }

                $serverData = $data['data'] ?? [];
                if (count($serverData) === 0) {
                    if (! $anyImported) {
                        Log::info('No server data to synchronize for table: '.$tableClass);
                    }

                    return $anyImported;
                }

                $ids = DB::transaction(function () use ($tableClass, $serverData) {
                    $importedIds = [];
                    $relationCache = $this->preloadRelationMaps($tableClass, $serverData);

                    foreach ($serverData as $item) {
                        $item['synced'] = 1;
                        $item = $this->resolveSyncRelations($tableClass, $item, $relationCache);
                        $result = $this->updateOrCreateWithTrashed(
                            $tableClass,
                            $this->syncMatchAttributes($tableClass, $item),
                            $item
                        );
                        if (($item['is_deleted'] ?? 0) == 1) {
                            $result->delete();
                        }
                        $importedIds[] = $result->id;
                    }

                    return $importedIds;
                });

                try {
                    $markResponse = Http::timeout($this->httpTimeout)
                        ->connectTimeout($this->httpConnectTimeout)
                        ->post(rtrim(config('services.sync.api_url', env('API_URL')), '/').'/mark-data-as-synced', [
                            'model' => json_encode($tableClass),
                            'ids' => json_encode($ids),
                            'secret_key' => config('services.sync.secret_key', env('API_SECRET_KEY')),
                        ]);

                    if ($markResponse->successful() && ! empty($markResponse->json()['success'])) {
                        $anyImported = true;
                        Log::info('Data synchronized from server chunk for table: '.$tableClass, [
                            'count' => count($ids),
                        ]);
                    } else {
                        Log::error('Failed to mark data as synced on server for table: '.$tableClass);
                    }
                } catch (Exception $e) {
                    Log::error('Failed to mark data as synced on server for table: '.$tableClass.'. Error: '.$e->getMessage());
                }

                if (count($serverData) < $this->syncChunkSize) {
                    return $anyImported;
                }

                // After marking synced, next batch is still offset 0 of remaining synced=0 rows
                $offset = 0;
            }
        } catch (Exception $e) {
            Log::error('Failed to synchronize data from server for table: '.$tableClass.'. Error: '.$e->getMessage());

            return false;
        }
    }

    protected function prepareDataForSync(string $tableClass, $records): array
    {
        $relationCache = $this->preloadRelationMapsFromRecords($tableClass, $records);

        return $records->map(function ($record) use ($tableClass, $relationCache) {
            return $this->appendRelationSavedCodes($tableClass, $record->toArray(), $relationCache);
        })->values()->all();
    }

    protected function preloadRelationMapsFromRecords(string $tableClass, $records): array
    {
        $cache = [];
        foreach ($this->syncRelationMap($tableClass) as $foreignKey => $relatedClass) {
            $ids = $records->pluck($foreignKey)->filter()->unique()->values()->all();
            if ($ids === []) {
                $cache[$relatedClass] = [];
                continue;
            }
            $cache[$relatedClass] = $relatedClass::whereIn('id', $ids)
                ->pluck('saved_code', 'id')
                ->all();
        }

        return $cache;
    }

    protected function preloadRelationMaps(string $tableClass, array $items): array
    {
        $cache = [];
        foreach ($this->syncRelationMap($tableClass) as $foreignKey => $relatedClass) {
            $codeKey = $this->relationSavedCodeKey($relatedClass);
            $codes = collect($items)->pluck($codeKey)->filter()->unique()->values()->all();
            if ($codes === []) {
                $cache[$relatedClass] = [];
                continue;
            }
            $cache[$relatedClass] = $relatedClass::whereIn('saved_code', $codes)
                ->pluck('id', 'saved_code')
                ->all();
        }

        return $cache;
    }

    protected function appendRelationSavedCodes(string $tableClass, array $item, array $relationCache = []): array
    {
        foreach ($this->syncRelationMap($tableClass) as $foreignKey => $relatedClass) {
            if (empty($item[$foreignKey])) {
                continue;
            }

            $code = $relationCache[$relatedClass][$item[$foreignKey]]
                ?? $relatedClass::where('id', $item[$foreignKey])->value('saved_code');

            if ($code) {
                $item[$this->relationSavedCodeKey($relatedClass)] = $code;
            }
        }

        return $item;
    }

    protected function resolveSyncRelations(string $tableClass, array $item, array $relationCache = []): array
    {
        foreach ($this->syncRelationMap($tableClass) as $foreignKey => $relatedClass) {
            $codeKey = $this->relationSavedCodeKey($relatedClass);
            if (! empty($item[$codeKey])) {
                $relatedId = $relationCache[$relatedClass][$item[$codeKey]]
                    ?? $relatedClass::where('saved_code', $item[$codeKey])->value('id');
                if (! $relatedId) {
                    throw new \RuntimeException(
                        "Sync relation missing for {$tableClass}: {$codeKey}={$item[$codeKey]} (FK {$foreignKey})"
                    );
                }
                $item[$foreignKey] = $relatedId;
            }
            unset($item[$codeKey]);
        }

        return $item;
    }

    protected function syncRelationMap(string $tableClass): array
    {
        return [
            Category::class => [
                'famille_id' => Famille::class,
                'user_id' => User::class,
            ],
            Client::class => [
                'user_id' => User::class,
            ],
            Produit::class => [
                'famille_id' => Famille::class,
                'category_id' => Category::class,
                'supplyer_id' => Supplyer::class,
                'user_id' => User::class,
            ],
            Sale::class => [
                'client_id' => Client::class,
                'user_id' => User::class,
            ],
            SaleDetail::class => [
                'sale_id' => Sale::class,
                'produit_id' => Produit::class,
            ],
            Invoice::class => [
                'sale_id' => Sale::class,
                'client_id' => Client::class,
                'user_id' => User::class,
            ],
            InvoiceDetail::class => [
                'invoice_id' => Invoice::class,
                'produit_id' => Produit::class,
            ],
            Mouvement::class => [
                'produit_id' => Produit::class,
                'user_id' => User::class,
            ],
            Inventaire::class => [
                'user_id' => User::class,
            ],
            InventaireDetail::class => [
                'inventaire_id' => Inventaire::class,
                'produit_id' => Produit::class,
                'famille_id' => Famille::class,
                'category_id' => Category::class,
                'user_id' => User::class,
            ],
            \App\Models\Cart::class => [
                'user_id' => User::class,
                'client_id' => Client::class,
            ],
            Synchron::class => [
                'user_id' => User::class,
            ],
            AuditLog::class => [
                'user_id' => User::class,
            ],
            FailedAuditLog::class => [
                'user_id' => User::class,
            ],
        ][$tableClass] ?? [];
    }

    protected function relationSavedCodeKey(string $relatedClass): string
    {
        return strtolower(class_basename($relatedClass)).'_saved_code';
    }

    protected function syncMatchAttributes(string $model, array $item): array
    {
        if ($model === Role::class) {
            if (! empty($item['saved_code'])) {
                $existingBySavedCode = Role::where('saved_code', $item['saved_code'])->first();
                if ($existingBySavedCode) {
                    $duplicateByNaturalKey = Role::where('name', $item['name'] ?? null)
                        ->where('guard_name', $item['guard_name'] ?? null)
                        ->where('saved_code', '<>', $item['saved_code'])
                        ->first();

                    if ($duplicateByNaturalKey) {
                        return array_filter([
                            'name' => $item['name'] ?? null,
                            'guard_name' => $item['guard_name'] ?? null,
                        ], fn ($value) => $value !== null);
                    }

                    return ['saved_code' => $item['saved_code']];
                }
            }

            return array_filter([
                'name' => $item['name'] ?? null,
                'guard_name' => $item['guard_name'] ?? null,
            ], fn ($value) => $value !== null);
        }

        if ($model === Permission::class) {
            if (! empty($item['saved_code']) && Permission::where('saved_code', $item['saved_code'])->exists()) {
                return ['saved_code' => $item['saved_code']];
            }

            return array_filter([
                'name' => $item['name'] ?? null,
                'guard_name' => $item['guard_name'] ?? null,
                'saved_code' => $item['saved_code'] ?? null,
            ], fn ($value) => $value !== null);
        }

        return array_filter(['saved_code' => $item['saved_code'] ?? null], fn ($value) => $value !== null);
    }

    protected function updateOrCreateWithTrashed(string $model, array $attributes, array $values)
    {
        $attributes = array_filter($attributes, fn ($value) => $value !== null);

        if (empty($attributes)) {
            return $model::create($values);
        }

        if (in_array(SoftDeletes::class, class_uses_recursive($model))) {
            $instance = $model::withTrashed()->updateOrCreate($attributes, $values);
            if (method_exists($instance, 'trashed') && ! $instance->trashed() && isset($values['is_deleted']) && $values['is_deleted'] == 0) {
                $instance->restore();
            }

            return $instance;
        }

        return $model::updateOrCreate($attributes, $values);
    }

    /**
     * @return list<string>
     */
    public static function allowedSyncModels(): array
    {
        return [
            User::class,
            \App\Models\BrandingInfo::class,
            \App\Models\BrandingColor::class,
            \App\Models\InvoiceSetting::class,
            Famille::class,
            Category::class,
            Supplyer::class,
            Client::class,
            Produit::class,
            \App\Models\Cart::class,
            Sale::class,
            SaleDetail::class,
            Mouvement::class,
            Invoice::class,
            InvoiceDetail::class,
            Inventaire::class,
            InventaireDetail::class,
            Role::class,
            Permission::class,
            Synchron::class,
            AuditLog::class,
            FailedAuditLog::class,
        ];
    }
}
