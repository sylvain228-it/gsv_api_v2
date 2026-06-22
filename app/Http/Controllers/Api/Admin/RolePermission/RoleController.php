<?php

namespace App\Http\Controllers\Api\Admin\RolePermission;

use App\Http\Controllers\Controller;
use App\Traits\ApiAppUtilityTrait;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Exception;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Permission;

class RoleController extends Controller
{
    use ApiAppUtilityTrait;
    public function __construct()
    {
        // dispatch data synchronization job for User table
        if (strpos(request()->url(), env('LOCAL_PORT'))) {
            \App\Jobs\DataSynchronJob::dispatch(Role::class);
        }
    }
    public function index()
    {
        try {
            $roles = Role::where('guard_name', 'web')->where('is_deleted', 0)->get();
            $data = [
                'roles' => $roles,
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
                'permissions' => 'nullable|string',
            ]);
            if ($validator->fails()) {
                return response()->json(['status' => 422, 'errors' => $validator->errors()], 422);
            }
            if (Role::where('name', $request->name)->where('guard_name', 'web')->first()) {
                return response()->json(['message' => 'Ce rôle existe déjà'], 206);
            }
            $role = Role::create(['name' => $request->name, 'guard_name' => 'web', 'saved_code' => uniqid('rol_')]);
            if (!empty($request->permissions)) {
                $permissionString = json_decode($request->permissions);
                if (is_array($permissionString)) {
                    $role->syncPermissions($permissionString);
                }
            }

            $data = ['status' => 201, 'message' => 'Rôle créé avec succès.'];
            return response()->json($data, 201);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function edit($id)
    {
        $role = Role::where('is_deleted', 0)->find($id);
        $permissions = Permission::where('guard_name', 'web')->get();
        $rolePermissions = $role->permissions->pluck('name')->toArray();

        $data = [
            'status' => 200,
            'permissions' => $permissions,
            'rolePermissions' => $rolePermissions,
            'message' => 'Success'
        ];
        return response()->json($data, 200);
    }

    public function update(Request $request, $id)
    {
        try {
            $role = Role::where('guard_name', 'web')->where('is_deleted', 0)->find($id);

            $validator = Validator::make($request->all(), [
                'name' => 'required|string',
            ]);
            if ($validator->fails()) {
                return response()->json(['status' => 422, 'errors' => $validator->errors()], 422);
            }
            if (Role::where('name', $request->name)->where('guard_name', 'web')->whereNot('id', $id)->first()) {
                return response()->json(['message' => 'Ce rôle existe déjà'], 206);
            }

            $role->update(['name' => $request->name, 'synced' => 0]);
            if (!empty($request->permissions)) {
                $permissionString = json_decode($request->permissions);
                if (is_array($permissionString)) {
                    $role->syncPermissions($permissionString);
                }
            }
            $data = ['status' => 201, 'message' => 'Rôle mis à jour.'];
            return response()->json($data, 201);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $role = Role::where('guard_name', 'web')->where('is_deleted', 0)->find($id);
            $role->update(['is_deleted' => 1, 'synced' => 0]);

            return response()->json(['message' => 'Rôle supprimé.'], 200);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
