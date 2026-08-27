<?php

namespace App\Http\Controllers\Api\Admin\RolePermission;

use App\Http\Controllers\Controller;
use App\Jobs\LogAuditJob;
use App\Traits\ApiAppUtilityTrait;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Permission;

class PermissionController extends Controller
{
    use ApiAppUtilityTrait;

    public function index()
    {

        try {
            $permissions = Permission::where('guard_name', 'web')->where('is_deleted', 0)->get();
            $data = [
                'permissions' => $permissions,
                'status' => 200,
                'message' => 'succuss!',
            ];

            return response()->json($data, 200);
        } catch (Exception $e) {
            $data = [
                'status' => 500,
                'error' => 'Error'.$e->getMessage(),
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

            $permission = Permission::create(['name' => $request->name, 'guard_name' => 'web', 'saved_code' => uniqid('perm_')]);
            $data = ['status' => 201, 'message' => 'Permission créée.', 'data' => $permission];
            $this->dispatchTableSync(Permission::class);
            LogAuditJob::dispatch(
                Auth::id(),
                'create',
                Permission::class,
                $permission->id,
                null,
                $permission,
                request()->url(),
                request()->method(),
            );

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

            $oldName = $permission->name;
            $permission->update(['name' => $request->name, 'synced' => 0]);
            $data = ['status' => 201, 'message' => 'Permission mise à jour.'];
            $this->dispatchTableSync(Permission::class);
            LogAuditJob::dispatch(
                Auth::id(),
                'update',
                Permission::class,
                $permission->id,
                ['name' => $oldName],
                ['name' => $permission->name],
                request()->url(),
                request()->method(),
            );

            return response()->json($data, 201);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function destroy(int $id)
    {
        try {
            $permission = Permission::where('guard_name', 'web')->where('is_deleted', 0)->find($id);
            $permissionForAudit = $permission->only(['id', 'name']);
            $permission->update(['is_deleted' => 1, 'synced' => 0]);
            $this->dispatchTableSync(Permission::class);
            LogAuditJob::dispatch(
                Auth::id(),
                'delete',
                Permission::class,
                $permission->id,
                $permissionForAudit,
                null,
                request()->url(),
                request()->method(),
            );

            return response()->json(['message' => 'Permission supprimée.'], 200);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
