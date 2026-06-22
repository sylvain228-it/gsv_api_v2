<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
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
    public function __construct()
    {
        // dispatch data synchronization job for User table
        if (strpos(request()->url(), env('LOCAL_PORT'))) {
            \App\Jobs\DataSynchronJob::dispatch(User::class);
        }
        \App\Jobs\LogAuditJob::dispatch(
            Auth::id(),
            'access',
            User::class,
            null,
            null,
            null,
            request()->url(),
            request()->method(),
        );
    }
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
                'error' => 'Error: ' . $e->getMessage(),
                'message' => "Une erreur est survenue lors de la récupération des Users.",
            ], 500);
        }
    }

    public function show($id)
    {
        try {
            $user = User::where('is_deleted', 0)->find($id);
            if (!$user) {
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
                'error' => 'Error: ' . $e->getMessage(),
                'message' => "Impossible de trouver le utilisateur",
            ], 500);
        }
    }

    public function store(Request $request)
    {
        try {

            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'email' => 'nullable|email|unique:users,email',
                'phone' => 'required|string|max:20|unique:users,phone',
                'adresse' => 'nullable|string|max:500',
                'password' => 'required|string|min:6',
                'status' => 'required|in:active,inactive',
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'status' => 422,
                    'errors' => $validator->errors(),
                    'message' => 'Validation des données échouée.',
                ], 422);
            }
            $data = $validator->validated();
            $data['saved_code'] = uniqid('us_');
            $data['password'] = Hash::make($data['password']);
            User::create($data);

            return response()->json([
                'status' => 201,
                'message' => 'User créé avec succès.',
            ], 201);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: ' . $e->getMessage(),
                'message' => "Échec de la création du utilisateur",
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'sometimes|required|string|max:255',
                'email' => 'sometimes|nullable|email|unique:users,email,' . $id,
                'phone' => 'sometimes|required|string|max:20|unique:users,phone,' . $id,
                'adresse' => 'sometimes|nullable|string|max:500',
                'password' => 'sometimes|nullable|string|min:6',
                'status' => 'sometimes|required|in:active,inactive',
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'status' => 422,
                    'errors' => $validator->errors(),
                    'message' => 'Validation des données échouée.',
                ], 422);
            }
            $user = User::where('is_deleted', 0)->find($id);
            if (!$user) {
                return response()->json([
                    'status' => 404,
                    'message' => 'User non trouvé.',
                ], 404);
            }
            $data = $validator->validated();
            if (isset($data['password']) && !empty($data['password'])) {
                $data['password'] = Hash::make($data['password']);
            } else {
                unset($data['password']);
            }

            $user->update($data);

            return response()->json([
                'status' => 200,
                'message' => 'User mis à jour avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: ' . $e->getMessage(),
                'message' => "Échec de la mise à jour du utilisateur",
            ], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $user = User::where('is_deleted', 0)->find($id);
            if (!$user) {
                return response()->json([
                    'status' => 404,
                    'message' => 'User non trouvé.',
                ], 404);
            }
            $user->update(['is_deleted' => 1, 'synced' => 0]);

            return response()->json([
                'status' => 200,
                'message' => 'User supprimé avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: ' . $e->getMessage(),
                'message' => "Échec de la suppression du utilisateur",
            ], 500);
        }
    }
}
