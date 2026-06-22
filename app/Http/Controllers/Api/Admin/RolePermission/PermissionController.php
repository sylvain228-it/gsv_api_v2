<?php

namespace App\Http\Controllers\Api\Admin\RolePermission;

use App\Http\Controllers\Controller;
use App\Traits\ApiAppUtilityTrait;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Exception;
use Illuminate\Support\Facades\Validator;

class PermissionController extends Controller
{
    use ApiAppUtilityTrait;
    public function __construct()
    {
        // dispatch data synchronization job for User table
        if (strpos(request()->url(), env('LOCAL_PORT'))) {
            \App\Jobs\DataSynchronJob::dispatch(Permission::class);
        }
    }
    public function index()
    {

        try {
            $permissions = Permission::where('guard_name', 'web')->get();
            $data = [
                'permissions' => $permissions,
                'status' => 200,
                'message' => 'succuss!',
            ];
            return response()->json($data, 200);
        } catch (Exception $e) {
            $data = [
                'status' => 500,
                'error' => 'Error' . $e->getMessage(),
                'message' => "Quelques choses s'est mal passées!",
            ];
            return response()->json($data, 500);
        }
    }

    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string',
            ]);
            if ($validator->fails()) {
                return response()->json(['status' => 422, 'errors' => $validator->errors()], 422);
            }
            if (Permission::where('name', $request->name)->where('guard_name', 'web')->first()) {
                return response()->json(['message' => 'Cette permission existe déjà'], 206);
            }

            Permission::create(['name' => $request->name, 'guard_name' => 'web', 'saved_code' => uniqid('perm_')]);
            $data = ['status' => 201, 'message' => 'Permission créée.', 'permission'];
            return response()->json($data, 201);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function update(Request $request, int $id)
    {
        try {
            $permission = Permission::where('guard_name', 'web')->where('is_deleted', 0)->find($id);

            $validator = Validator::make($request->all(), [
                'name' => 'required|string',
            ]);
            if ($validator->fails()) {
                return response()->json(['status' => 422, 'errors' => $validator->errors()], 422);
            }
            if (Permission::where('name', $request->name)->where('guard_name', 'web')->whereNot('id', $id)->first()) {
                return response()->json(['message' => 'Cette permission existe déjà'], 206);
            }

            $permission->update(['name' => $request->name, 'synced' => 0]);
            $data = ['status' => 201, 'message' => 'Permission mise à jour.'];
            return response()->json($data, 201);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function destroy(int $id)
    {
        try {
            $permission = Permission::where('guard_name', 'web')->where('is_deleted', 0)->find($id);
            $permission->update(['is_deleted' => 1, 'synced' => 0]);

            return response()->json(['message' => 'Permission supprimée.'], 200);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
