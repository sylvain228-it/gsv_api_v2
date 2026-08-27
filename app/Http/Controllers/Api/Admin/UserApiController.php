<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\LogAuditJob;
use App\Models\User;
use App\Traits\ApiAppUtilityTrait;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class UserApiController extends Controller
{
    use ApiAppUtilityTrait;

    public function index()
    {
        try {
            $users = User::where('is_deleted', 0)->orderBy('name', 'ASC')->get();

            return response()->json([
                'status' => 200,
                'data' => $users,
                'message' => 'Liste des Users récupérée avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: '.$e->getMessage(),
                'message' => 'Une erreur est survenue lors de la récupération des Users.',
            ], 500);
        }
    }

    public function show($id)
    {
        try {
            $user = User::where('is_deleted', 0)->find($id);
            if (! $user) {
                return response()->json([
                    'status' => 404,
                    'message' => 'User non trouvé.',
                ], 404);
            }

            return response()->json([
                'status' => 200,
                'data' => $user,
                'message' => 'User trouvé avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: '.$e->getMessage(),
                'message' => 'Impossible de trouver le utilisateur',
            ], 500);
        }
    }

    public function store(Request $request)
    {
        try {
            // Clé d'idempotence optionnelle générée par le client (retry après
            // timeout réseau) : vérifiée avant la validation pour qu'un retry ne
            // trébuche jamais sur les règles `unique:` de son propre enregistrement
            // déjà créé.
            $clientSavedCode = $request->input('saved_code');
            if ($clientSavedCode) {
                $existing = User::where('saved_code', $clientSavedCode)->first();
                if ($existing) {
                    return response()->json([
                        'status' => 201,
                        'message' => 'User créé avec succès.',
                        'data' => $existing,
                    ], 201);
                }
            }

            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'email' => 'nullable|email|unique:users,email',
                'phone' => 'required|string|max:20|unique:users,phone',
                'adresse' => 'nullable|string|max:500',
                'password' => 'required|string|min:6',
                'status' => 'required|in:active,inactive',
                'saved_code' => 'nullable|string|max:191',
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'status' => 422,
                    'errors' => $validator->errors(),
                    'message' => 'Validation des données échouée.',
                ], 422);
            }

            $data = $validator->validated();
            unset($data['saved_code']);
            $data['saved_code'] = $clientSavedCode ?: uniqid('us_');
            $data['password'] = Hash::make($data['password']);
            $user = User::create($data);
            $this->dispatchTableSync(User::class);
            LogAuditJob::dispatch(
                Auth::id(),
                'create',
                User::class,
                $user->id,
                null,
                $user->only(['name', 'phone', 'email', 'adresse', 'status']),
                request()->url(),
                request()->method(),
            );

            return response()->json([
                'status' => 201,
                'message' => 'User créé avec succès.',
                'data' => $user,
            ], 201);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: '.$e->getMessage(),
                'message' => 'Échec de la création du utilisateur',
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'sometimes|required|string|max:255',
                'email' => 'sometimes|nullable|email|unique:users,email,'.$id,
                'phone' => 'sometimes|required|string|max:20|unique:users,phone,'.$id,
                'adresse' => 'sometimes|nullable|string|max:500',
                'password' => 'sometimes|nullable|string|min:6',
                'status' => 'sometimes|required|in:active,inactive',
                'base_version' => 'nullable|integer|min:1',
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'status' => 422,
                    'errors' => $validator->errors(),
                    'message' => 'Validation des données échouée.',
                ], 422);
            }
            $user = User::where('is_deleted', 0)->find($id);
            if (! $user) {
                return response()->json([
                    'status' => 404,
                    'message' => 'User non trouvé.',
                ], 404);
            }

            $baseVersion = $request->input('base_version');
            if ($baseVersion !== null && (int) $baseVersion !== (int) $user->version) {
                return response()->json([
                    'status' => 409,
                    'code' => 'version_conflict',
                    'message' => 'Cet utilisateur a été modifié entre-temps.',
                    'server_data' => $user,
                ], 409);
            }

            $data = $validator->validated();
            unset($data['base_version']);
            if (
                (int) $id === (int) Auth::id() &&
                array_key_exists('status', $data) &&
                $data['status'] === 'inactive'
            ) {
                return response()->json([
                    'status' => 409,
                    'message' => 'Vous ne pouvez pas désactiver votre propre compte.',
                ], 409);
            }
            if (isset($data['password']) && ! empty($data['password'])) {
                $data['password'] = Hash::make($data['password']);
            } else {
                unset($data['password']);
            }
            $data['synced'] = 0;
            $data['version'] = $user->version + 1;

            $oldValues = $user->only(['name', 'phone', 'email', 'adresse', 'status']);
            $user->update($data);
            $freshUser = $user->fresh();

            $this->dispatchTableSync(User::class);
            LogAuditJob::dispatch(
                Auth::id(),
                'update',
                User::class,
                $freshUser->id,
                $oldValues,
                $freshUser->only(['name', 'phone', 'email', 'adresse', 'status']),
                request()->url(),
                request()->method(),
            );

            return response()->json([
                'status' => 200,
                'message' => 'User mis à jour avec succès.',
                'data' => $freshUser,
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: '.$e->getMessage(),
                'message' => 'Échec de la mise à jour du utilisateur',
            ], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $user = User::where('is_deleted', 0)->find($id);
            if (! $user) {
                return response()->json([
                    'status' => 404,
                    'message' => 'User non trouvé.',
                ], 404);
            }
            if ((int) $id === (int) Auth::id()) {
                return response()->json([
                    'status' => 409,
                    'message' => 'Vous ne pouvez pas supprimer votre propre compte.',
                ], 409);
            }
            if ($this->isLastSuperAdmin($user)) {
                return response()->json([
                    'status' => 409,
                    'message' => 'Impossible de supprimer le dernier compte super-admin.',
                ], 409);
            }
            $userForAudit = $user->only(['name', 'phone', 'email', 'adresse', 'status']);
            $user->update(['is_deleted' => 1, 'synced' => 0]);
            $this->dispatchTableSync(User::class);
            LogAuditJob::dispatch(
                Auth::id(),
                'delete',
                User::class,
                $user->id,
                $userForAudit,
                null,
                request()->url(),
                request()->method(),
            );

            return response()->json([
                'status' => 200,
                'message' => 'User supprimé avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: '.$e->getMessage(),
                'message' => 'Échec de la suppression du utilisateur',
            ], 500);
        }
    }
}
