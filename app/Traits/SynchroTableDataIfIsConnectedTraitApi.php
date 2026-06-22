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
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

trait SynchroTableDataIfIsConnectedTraitApi
{

    public function sendDataToSynchron(string $tableClass)
    {
        // get model class from table name
        Log::info("Starting data synchronization for table: " . $tableClass);

        $localDataToServer = $tableClass::where("synced", 0)->get();
        Log::info("Starting data synchronization to server for table: " . $tableClass . ". Local data count: " . $localDataToServer->count());
        if (count($localDataToServer) > 0) {
            $payload = $this->prepareDataForSync($tableClass, $localDataToServer);
            // send data to server using api
            try {
                $response = Http::post(env('API_URL') . '/synchron-to-server', [
                    'model' => json_encode($tableClass),
                    'data' => json_encode($payload),
                    'secret_key' => env('API_SECRET_KEY'),
                ]);
                if ($response->successful()) {
                    $data = $response->json();
                    Log::info("Data synchronization to server response for table: " . $tableClass . ". Response: " . json_encode($response));
                    if ($data['success']) {
                        Log::info("Data synchronized to server successfully for table: " . $tableClass);
                        // update local data as synced
                        $tableClass::whereIn('id', $localDataToServer->pluck('id'))->update(['synced' => 1]);
                        $tableClass::whereIn('id', $localDataToServer->pluck('id'))->where('is_deleted', 1)->delete();
                        return true;
                    }
                    Log::error("Failed to sync data to server for table: " . $tableClass . ". Error: " . $data['message']);
                } else {
                    Log::error("Failed to synchronize data to server for table: " . $tableClass . ". HTTP Status: " . $response->status() . ". Response: " . json_encode($response));
                }
            } catch (\Exception $e) {
                Log::error("Failed to send data to server for table: " . $tableClass . ". Error: " . $e->getMessage());
            }
        } else {
            Log::info("No local data to synchronize to server for table: " . $tableClass);
        }
        return false;
    }

    public function getDataFromServer(string $tableClass)
    {

        try {
            $response = Http::post(env('API_URL') . '/synchron-from-server', [
                'model' => json_encode($tableClass),
                'secret_key' => env('API_SECRET_KEY'),
            ]);
            if ($response->successful()) {
                $data = $response->json();
                if ($data['success']) {
                    $serverData = $data['data'];
                    if (count($serverData) > 0) {
                        // save server data to local database
                        $ids = [];
                        foreach ($serverData as $item) {
                            $item['synced'] = 1; // mark as synced
                            $item = $this->resolveSyncRelations($tableClass, $item);
                            $result = $this->updateOrCreateWithTrashed($tableClass, $this->syncMatchAttributes($tableClass, $item), $item);
                            if ($item['is_deleted'] == 1) {
                                $result->delete();
                            }
                            $ids[] = $result->id;
                        }
                        // mark server data as synced by sending request to server
                        try {
                            $markResponse = Http::post(env('API_URL') . '/mark-data-as-synced', [
                                'model' => json_encode($tableClass),
                                'ids' => json_encode($ids),
                                'secret_key' => env('API_SECRET_KEY'),
                            ]);
                            if ($markResponse->successful()) {
                                $markData = $markResponse->json();
                                if ($markData['success']) {
                                    Log::info("Data synchronized from server and marked as synced successfully for table: " . $tableClass);
                                    return true;
                                } else {
                                    Log::error("Failed to mark data as synced on server for table: " . $tableClass . ". Error: " . $markData['message']);
                                }
                            } else {
                                Log::error("Failed to mark data as synced on server for table: " . $tableClass . ". HTTP Status: " . $markResponse->status());
                            }
                        } catch (Exception $e) {
                            Log::error("Failed to mark data as synced on server for table: " . $tableClass . ". Error: " . $e->getMessage());
                        }
                    } else {
                        Log::info("No server data to synchronize for table: " . $tableClass);
                    }
                } else {
                    Log::error("Failed to synchronize data from server for table: " . $tableClass . ". Error: " . $data['message']);
                }
            } else {
                Log::error("Failed to synchronize data from server for table: " . $tableClass . ". HTTP Status: " . $response->status());
            }
            return false;
        } catch (Exception $e) {
            Log::error("Failed to synchronize data from server for table: " . $tableClass . ". Error: " . $e->getMessage());
            return false;
        }
    }

    protected function prepareDataForSync(string $tableClass, $records): array
    {
        return $records->map(function ($record) use ($tableClass) {
            return $this->appendRelationSavedCodes($tableClass, $record->toArray());
        })->values()->all();
    }

    protected function appendRelationSavedCodes(string $tableClass, array $item): array
    {
        foreach ($this->syncRelationMap($tableClass) as $foreignKey => $relatedClass) {
            if (empty($item[$foreignKey])) {
                continue;
            }

            $code = $relatedClass::where('id', $item[$foreignKey])->value('saved_code');
            if ($code) {
                $item[$this->relationSavedCodeKey($relatedClass)] = $code;
            }
        }

        return $item;
    }

    protected function resolveSyncRelations(string $tableClass, array $item): array
    {
        foreach ($this->syncRelationMap($tableClass) as $foreignKey => $relatedClass) {
            $codeKey = $this->relationSavedCodeKey($relatedClass);
            if (!empty($item[$codeKey])) {
                $relatedId = $relatedClass::where('saved_code', $item[$codeKey])->value('id');
                if ($relatedId) {
                    $item[$foreignKey] = $relatedId;
                }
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
        return strtolower(class_basename($relatedClass)) . '_saved_code';
    }

    protected function syncMatchAttributes(string $model, array $item): array
    {
        if ($model === Role::class) {
            if (!empty($item['saved_code'])) {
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
                        ], fn($value) => $value !== null);
                    }

                    return ['saved_code' => $item['saved_code']];
                }
            }

            return array_filter([
                'name' => $item['name'] ?? null,
                'guard_name' => $item['guard_name'] ?? null,
            ], fn($value) => $value !== null);
        }

        if ($model === Permission::class) {
            if (!empty($item['saved_code']) && Permission::where('saved_code', $item['saved_code'])->exists()) {
                return ['saved_code' => $item['saved_code']];
            }

            return array_filter([
                'name' => $item['name'] ?? null,
                'guard_name' => $item['guard_name'] ?? null,
                'saved_code' => $item['saved_code'] ?? null,
            ], fn($value) => $value !== null);
        }

        return array_filter(['saved_code' => $item['saved_code'] ?? null], fn($value) => $value !== null);
    }

    protected function updateOrCreateWithTrashed(string $model, array $attributes, array $values)
    {
        $attributes = array_filter($attributes, fn($value) => $value !== null);

        if (empty($attributes)) {
            return $model::create($values);
        }

        if (in_array(SoftDeletes::class, class_uses_recursive($model))) {
            $instance = $model::withTrashed()->updateOrCreate($attributes, $values);
            if (method_exists($instance, 'trashed') && !$instance->trashed() && isset($values['is_deleted']) && $values['is_deleted'] == 0) {
                $instance->restore();
            }
            return $instance;
        }

        return $model::updateOrCreate($attributes, $values);
    }
}
