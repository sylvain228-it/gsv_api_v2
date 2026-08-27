<?php

namespace App\Http\Controllers\Api\Admin\RolePermission;

use App\Http\Controllers\Controller;
use App\Jobs\LogAuditJob;
use App\Models\User;
use App\Traits\ApiAppUtilityTrait;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AdminRolePermissionController extends Controller
{
    use ApiAppUtilityTrait;

    public function roles(int $id)
    {
        try {
            $adminData = User::find($id);
            $roles = Role::where('guard_name', 'web')->get();
            $adminRoles = $adminData->roles->pluck('name')->toArray();
            $data = [
                'status' => 200,
                'roles' => $roles,
                'adminRoles' => $adminRoles,
                'user_version' => $adminData->version,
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

    public function updateRoles(Request $request, int $id)
    {
        try {
            $validator = Validator::make($request->all(), [
                'roles' => 'required|string',
                'base_version' => 'nullable|integer|min:1',
            ]);
            if ($validator->fails()) {
                return response()->json(['status' => 422, 'errors' => $validator->errors()], 422);
            }

            if ((int) $id === (int) Auth::id()) {
                return response()->json([
                    'status' => 409,
                    'message' => 'Vous ne pouvez pas modifier vos propres rôles.',
                ], 409);
            }

            $admin = User::find($id);
            if (! $admin) {
                return response()->json(['status' => 404, 'message' => 'Utilisateur non trouvé.'], 404);
            }

            $baseVersion = $request->input('base_version');
            if ($baseVersion !== null && (int) $baseVersion !== (int) $admin->version) {
                return response()->json([
                    'status' => 409,
                    'code' => 'version_conflict',
                    'message' => 'Cet utilisateur a été modifié entre-temps.',
                    'server_data' => $admin,
                ], 409);
            }

            $oldRoles = $admin->roles->pluck('name')->toArray();
            $permissionsIds = json_decode($request->roles) ?? [];

            $permissionsNames = Role::whereIn('id', $permissionsIds)
                ->where('guard_name', 'web')
                ->pluck('name')
                ->toArray();

            if ($this->isLastSuperAdmin($admin) && ! in_array('super-admin', $permissionsNames, true)) {
                return response()->json([
                    'status' => 409,
                    'message' => 'Impossible de retirer le rôle super-admin au dernier administrateur système.',
                ], 409);
            }

            $admin->syncRoles($permissionsNames);
            $admin->update(['version' => $admin->version + 1]);
            $data = [
                'status' => 200,
                'message' => 'succès',
                'user_version' => $admin->version,
            ];
            $this->dispatchTableSync(User::class);
            LogAuditJob::dispatch(
                Auth::id(),
                'update',
                User::class,
                $admin->id,
                ['roles' => $oldRoles],
                ['roles' => $permissionsNames],
                request()->url(),
                request()->method(),
            );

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

    public function permissions(int $id)
    {
        try {
            $adminData = User::find($id);
            $permissions = Permission::where('guard_name', 'web')->get();
            $adminPermissions = $adminData->permissions->pluck('name')->toArray();
            $data = [
                'status' => 200,
                'permissions' => $permissions,
                'adminPermissions' => $adminPermissions,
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
            $this->dispatchTableSync(Permission::class);

            return response()->json($data, 201);
        } catch (Exception $e) {
            $data = [
                'status' => 500,
                'error' => 'Error'.$e->getMessage(),
                'message' => "Quelques choses s'est mal passées!",
            ];

            return response()->json($data, 500);
        }
    }
}
