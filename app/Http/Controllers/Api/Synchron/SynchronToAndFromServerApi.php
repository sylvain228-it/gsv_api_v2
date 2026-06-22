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

    //synchronize data to server
    public function synchronToServer(Request $request)
    {
        Log::info("Received request to synchronize data to server. Request data: " . json_encode($request->all()));
        // get table name from request
        $validator = Validator::make($request->all(), [
            'model' => 'required|string',
            'data' => 'required|string',
            'secret_key' => 'required|string',
        ]);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'Validation failed', 'errors' => $validator->errors()], 422);
        }
        $dataValidate = $validator->validated();
        $model = json_decode($dataValidate['model'], true);
        $data = json_decode($dataValidate['data'], true);
        $secret_key = $dataValidate['secret_key'];
        if ($secret_key !== env('API_SECRET_KEY')) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }
        if (empty($model) || empty($data)) {
            // Log the error for debugging
            Log::error("Model or data is missing in the request. Model: " . json_encode($model) . ", Data: " . json_encode($data));
            return response()->json(['success' => false, 'message' => 'Model and data are required'], 400);
        }

        // transaction to save data to server
        try {
            DB::beginTransaction();
            foreach ($data as $item) {
                $item['synced'] = 1; // mark as synced
                $item = $this->resolveSyncRelations($model, $item);
                $result = $this->updateOrCreateWithTrashed($model, $this->syncMatchAttributes($model, $item), $item);
                if ($result->is_deleted) {
                    $result->delete();
                }
            }
            DB::commit();
            return response()->json(['success' => true, 'message' => 'Data synchronized to server successfully']);
        } catch (\Exception $e) {
            Log::error("Failed to synchronize data to server for model: $model. Error: " . $e->getMessage());
            DB::rollback();
            return response()->json(['success' => false, 'message' => 'Failed to synchronize data to server. Error: ' . $e->getMessage()]);
        }
    }

    // synchronize data from server
    public function synchronFromServer(Request $request)
    {
        // get table name from request
        $validator = Validator::make($request->all(), [
            'model' => 'required|string',
            'secret_key' => 'required|string',
        ]);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'Validation failed', 'errors' => $validator->errors()], 422);
        }
        $dataValidate = $validator->validated();
        $model = json_decode($dataValidate['model'], true);
        $secret_key = $dataValidate['secret_key'];
        if ($secret_key !== env('API_SECRET_KEY')) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }
        if (empty($model)) {
            return response()->json(['success' => false, 'message' => 'Model is required'], 400);
        }
        try {
            $serverData = $this->prepareDataForSync($model, $model::where('synced', 0)->get());
            return response()->json(['success' => true, 'data' => $serverData]);
        } catch (\Exception $e) {
            Log::error("Failed to synchronize data from server for model: $model. Error: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Failed to synchronize data from server. Error: ' . $e->getMessage()]);
        }
    }

    public function markDataAsSynced(Request $request)
    {
        // get table name and data ids from request
        $validator = Validator::make($request->all(), [
            'model' => 'required|string',
            'ids' => 'required|string',
            'secret_key' => 'required|string',
        ]);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'Validation failed', 'errors' => $validator->errors()], 422);
        }
        $dataValidate = $validator->validated();
        $model = json_decode($dataValidate['model'], true);
        $ids = json_decode($dataValidate['ids'], true);
        $secret_key = $dataValidate['secret_key'];
        if ($secret_key !== env('API_SECRET_KEY')) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }
        if (empty($model) || empty($ids)) {
            return response()->json(['success' => false, 'message' => 'Model and ids are required'], 400);
        }
        try {
            $model::whereIn('id', $ids)->update(['synced' => 1]);
            $model::whereIn('id', $ids)->where('is_deleted', 1)->delete();

            return response()->json(['success' => true, 'message' => 'Data marked as synced successfully']);
        } catch (\Exception $e) {
            Log::error("Failed to mark data as synced for model: $model. Error: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Failed to mark data as synced. Error: ' . $e->getMessage()]);
        }
    }
}
