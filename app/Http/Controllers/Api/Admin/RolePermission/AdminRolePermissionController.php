<?php

namespace App\Http\Controllers\Api\Admin\RolePermission;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Traits\ApiAppUtilityTrait;
use Exception;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;


class AdminRolePermissionController extends Controller
{
    use ApiAppUtilityTrait;
    public function __construct()
    {
        // dispatch data synchronization job for User table
        if (strpos(request()->url(), env('LOCAL_PORT'))) {
            \App\Jobs\DataSynchronJob::dispatch(Role::class);
        }
    }
    public function roles(int $id)
    {
        try {
            $adminData = User::find($id);
            $roles = Role::where('guard_name', 'web')->get();
            $adminRoles = $adminData->roles->pluck('name')->toArray();
            $data = [
                'status' => 200,
                'roles' =>  $roles,
                'adminRoles' =>  $adminRoles,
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
    public function updateRoles(Request $request, int $id)
    {
        try {
            $admin = User::find($id);
            $permissionsIds = json_decode($request->roles) ?? [];

            $permissionsNames = Role::whereIn('id', $permissionsIds)
                ->where('guard_name', 'web')
                ->pluck('name')
                ->toArray();
            $admin->syncRoles($permissionsNames);
            $data = [
                'status' => 201,
                'message' => 'succuss!',
            ];
            return response()->json($data, 201);
        } catch (Exception $e) {
            $data = [
                'status' => 500,
                'error' => 'Error' . $e->getMessage(),
                'message' => "Quelques choses s'est mal passées!",
            ];
            return response()->json($data, 500);
        }
    }
    public function permissions(int $id)
    {
        try {
            $adminData = User::find($id);
            $permissions = Permission::where('guard_name', 'web')->get();
            $adminPermissions = $adminData->permissions->pluck('name')->toArray();
            $data = [
                'status' => 200,
                'permissions' =>  $permissions,
                'adminPermissions' =>  $adminPermissions,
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
    public function updatePermissions(Request $request, int $id)
    {
        try {
            $admin = User::find($id);
            $permissionsIds = json_decode($request->permissions) ?? [];

            $permissionsNames = Permission::whereIn('id', $permissionsIds)
                ->where('guard_name', 'web')
                ->pluck('name')
                ->toArray();
            $admin->syncPermissions($permissionsNames);
            $data = [
                'status' => 201,
                'message' => 'succuss!',
            ];
            return response()->json($data, 201);
        } catch (Exception $e) {
            $data = [
                'status' => 500,
                'error' => 'Error' . $e->getMessage(),
                'message' => "Quelques choses s'est mal passées!",
            ];
            return response()->json($data, 500);
        }
    }
}
