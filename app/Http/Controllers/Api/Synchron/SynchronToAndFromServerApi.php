<?php

namespace App\Http\Controllers\Api\Synchron;

use App\Http\Controllers\Controller;
use App\Traits\SynchroTableDataIfIsConnectedTraitApi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class SynchronToAndFromServerApi extends Controller
{
    use SynchroTableDataIfIsConnectedTraitApi;

    protected function resolveAllowedModel(mixed $model): ?string
    {
        if (! is_string($model) || $model === '') {
            return null;
        }

        if (! in_array($model, self::allowedSyncModels(), true)) {
            return null;
        }

        return $model;
    }

    //synchronize data to server
    public function synchronToServer(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'model' => 'required|string',
            'data' => 'required|string',
            'secret_key' => 'required|string',
        ]);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'Validation failed', 'errors' => $validator->errors()], 422);
        }
        $dataValidate = $validator->validated();
        $model = $this->resolveAllowedModel(json_decode($dataValidate['model'], true));
        $data = json_decode($dataValidate['data'], true);
        $secret_key = $dataValidate['secret_key'];
        if ($secret_key !== config('services.sync.secret_key', env('API_SECRET_KEY'))) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }
        if (! $model || empty($data)) {
            Log::error('Model or data is missing or not allowed in sync request.', [
                'model' => $dataValidate['model'] ?? null,
                'data_count' => is_array($data) ? count($data) : 0,
            ]);

            return response()->json(['success' => false, 'message' => 'Model and data are required'], 400);
        }

        Log::info('Received sync-to-server request', [
            'model' => $model,
            'record_count' => count($data),
        ]);

        try {
            DB::transaction(function () use ($model, $data) {
                $relationCache = $this->preloadRelationMaps($model, $data);
                foreach ($data as $item) {
                    $item['synced'] = 1;
                    $item = $this->resolveSyncRelations($model, $item, $relationCache);
                    $result = $this->updateOrCreateWithTrashed($model, $this->syncMatchAttributes($model, $item), $item);
                    if ($result->is_deleted) {
                        $result->delete();
                    }
                }
            });

            return response()->json(['success' => true, 'message' => 'Data synchronized to server successfully']);
        } catch (\Exception $e) {
            Log::error('Failed to synchronize data to server for model: '.$model.'. Error: '.$e->getMessage());

            return response()->json(['success' => false, 'message' => 'Failed to synchronize data to server']);
        }
    }

    // synchronize data from server
    public function synchronFromServer(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'model' => 'required|string',
            'secret_key' => 'required|string',
            'limit' => 'nullable|integer|min:1|max:500',
            'offset' => 'nullable|integer|min:0',
        ]);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'Validation failed', 'errors' => $validator->errors()], 422);
        }
        $dataValidate = $validator->validated();
        $model = $this->resolveAllowedModel(json_decode($dataValidate['model'], true));
        $secret_key = $dataValidate['secret_key'];
        $limit = (int) ($dataValidate['limit'] ?? 200);
        $offset = (int) ($dataValidate['offset'] ?? 0);

        if ($secret_key !== config('services.sync.secret_key', env('API_SECRET_KEY'))) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }
        if (! $model) {
            return response()->json(['success' => false, 'message' => 'Model is required'], 400);
        }
        try {
            $records = $model::where('synced', 0)
                ->orderBy('id')
                ->offset($offset)
                ->limit($limit)
                ->get();
            $serverData = $this->prepareDataForSync($model, $records);

            return response()->json(['success' => true, 'data' => $serverData]);
        } catch (\Exception $e) {
            Log::error('Failed to synchronize data from server for model: '.$model.'. Error: '.$e->getMessage());

            return response()->json(['success' => false, 'message' => 'Failed to synchronize data from server']);
        }
    }

    public function markDataAsSynced(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'model' => 'required|string',
            'ids' => 'required|string',
            'secret_key' => 'required|string',
        ]);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'Validation failed', 'errors' => $validator->errors()], 422);
        }
        $dataValidate = $validator->validated();
        $model = $this->resolveAllowedModel(json_decode($dataValidate['model'], true));
        $ids = json_decode($dataValidate['ids'], true);
        $secret_key = $dataValidate['secret_key'];
        if ($secret_key !== config('services.sync.secret_key', env('API_SECRET_KEY'))) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }
        if (! $model || empty($ids)) {
            return response()->json(['success' => false, 'message' => 'Model and ids are required'], 400);
        }
        try {
            $model::whereIn('id', $ids)->update(['synced' => 1]);
            $model::whereIn('id', $ids)->where('is_deleted', 1)->delete();

            return response()->json(['success' => true, 'message' => 'Data marked as synced successfully']);
        } catch (\Exception $e) {
            Log::error('Failed to mark data as synced for model: '.$model.'. Error: '.$e->getMessage());

            return response()->json(['success' => false, 'message' => 'Failed to mark data as synced']);
        }
    }
}
