<?php

namespace App\Http\Controllers\Api\Admin\RolePermission;

use App\Http\Controllers\Controller;
use App\Jobs\LogAuditJob;
use App\Traits\ApiAppUtilityTrait;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    use ApiAppUtilityTrait;

    public function index()
    {
        try {
            $roles = Role::with('permissions')->where('guard_name', 'web')->where('is_deleted', 0)->get();
            $data = [
                'roles' => $roles,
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
                'permissions' => 'nullable|string',
                // Clé d'idempotence optionnelle générée par le client (retry après
                // timeout réseau) : évite de dupliquer le rôle sur retry.
                'saved_code' => 'nullable|string|max:191',
            ]);
            if ($validator->fails()) {
                return response()->json(['status' => 422, 'errors' => $validator->errors()], 422);
            }

            $clientSavedCode = $request->input('saved_code');
            if ($clientSavedCode) {
                $existing = Role::with('permissions')->where('saved_code', $clientSavedCode)->first();
                if ($existing) {
                    return response()->json([
                        'status' => 201,
                        'message' => 'Rôle créé avec succès.',
                        'data' => $existing,
                    ], 201);
                }
            }

            if (Role::where('name', $request->name)->where('guard_name', 'web')->first()) {
                return response()->json(['message' => 'Ce rôle existe déjà'], 206);
            }

            $role = DB::transaction(function () use ($request, $clientSavedCode) {
                $role = Role::create([
                    'name' => $request->name,
                    'guard_name' => 'web',
                    'saved_code' => $clientSavedCode ?: uniqid('rol_'),
                ]);
                if (! empty($request->permissions)) {
                    $permissionString = json_decode($request->permissions);
                    if (is_array($permissionString)) {
                        $role->syncPermissions($permissionString);
                    }
                }

                return $role;
            });

            $freshRole = $role->fresh()->load('permissions');
            $data = [
                'status' => 201,
                'message' => 'Rôle créé avec succès.',
                'data' => $freshRole,
            ];
            $this->dispatchTableSync(Role::class);
            LogAuditJob::dispatch(
                Auth::id(),
                'create',
                Role::class,
                $freshRole->id,
                null,
                $freshRole,
                request()->url(),
                request()->method(),
            );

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
            'message' => 'Success',
        ];
        $this->dispatchTableSync(Role::class);

        return response()->json($data, 200);
    }

    public function update(Request $request, $id)
    {
        try {
            $role = Role::where('guard_name', 'web')->where('is_deleted', 0)->find($id);
            if (! $role) {
                return response()->json(['status' => 404, 'message' => 'Rôle non trouvé.'], 404);
            }

            $validator = Validator::make($request->all(), [
                'name' => 'required|string',
                'base_version' => 'nullable|integer|min:1',
            ]);
            if ($validator->fails()) {
                return response()->json(['status' => 422, 'errors' => $validator->errors()], 422);
            }

            if ($role->name === 'super-admin') {
                return response()->json([
                    'status' => 409,
                    'message' => 'Les permissions du rôle super-admin ne peuvent pas être modifiées.',
                ], 409);
            }

            $baseVersion = $request->input('base_version');
            if ($baseVersion !== null && (int) $baseVersion !== (int) $role->version) {
                return response()->json([
                    'status' => 409,
                    'code' => 'version_conflict',
                    'message' => 'Ce rôle a été modifié entre-temps.',
                    'server_data' => $role->load('permissions'),
                ], 409);
            }

            if (Role::where('name', $request->name)->where('guard_name', 'web')->whereNot('id', $id)->first()) {
                return response()->json(['message' => 'Ce rôle existe déjà'], 206);
            }

            $oldRole = $role->load('permissions')->replicate();
            $oldRole->setRelations($role->getRelations());

            DB::transaction(function () use ($request, $role) {
                $role->update(['name' => $request->name, 'version' => $role->version + 1, 'synced' => 0]);
                if (! empty($request->permissions)) {
                    $permissionString = json_decode($request->permissions);
                    if (is_array($permissionString)) {
                        $role->syncPermissions($permissionString);
                    }
                }
            });

            $freshRole = $role->fresh()->load('permissions');
            $data = [
                'status' => 200,
                'message' => 'Rôle mis à jour.',
                'data' => $freshRole,
            ];
            $this->dispatchTableSync(Role::class);
            LogAuditJob::dispatch(
                Auth::id(),
                'update',
                Role::class,
                $freshRole->id,
                $oldRole,
                $freshRole,
                request()->url(),
                request()->method(),
            );

            return response()->json($data, 200);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $role = Role::where('guard_name', 'web')->where('is_deleted', 0)->find($id);
            if (! $role) {
                return response()->json(['status' => 404, 'message' => 'Rôle non trouvé.'], 404);
            }
            if ($role->name === 'super-admin') {
                return response()->json([
                    'status' => 409,
                    'message' => 'Le rôle super-admin ne peut pas être supprimé.',
                ], 409);
            }
            $roleForAudit = $role->load('permissions')->replicate();
            $roleForAudit->setRelations($role->getRelations());
            $role->update(['is_deleted' => 1, 'synced' => 0]);
            $this->dispatchTableSync(Role::class);
            LogAuditJob::dispatch(
                Auth::id(),
                'delete',
                Role::class,
                $role->id,
                $roleForAudit,
                null,
                request()->url(),
                request()->method(),
            );

            return response()->json(['message' => 'Rôle supprimé.'], 200);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
