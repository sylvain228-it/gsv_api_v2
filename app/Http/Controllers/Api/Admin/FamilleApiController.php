<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Famille;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class FamilleApiController extends Controller
{
    public function __construct()
    {
        // dispatch data synchronization job for Famille table
        if (strpos(request()->url(), env('LOCAL_PORT'))) {
            \App\Jobs\DataSynchronJob::dispatch(Famille::class);
        }
        \App\Jobs\LogAuditJob::dispatch(
            Auth::id(),
            'access',
            Famille::class,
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
            $familles = Famille::where('is_deleted', 0)->orderBy('name', 'ASC')->get();
            return response()->json([
                'status' => 200,
                'data' => $familles,
                'message' => 'Liste des familles récupérée avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: ' . $e->getMessage(),
                'message' => "Une erreur est survenue lors de la récupération des familles.",
            ], 500);
        }
    }

    public function show($id)
    {
        try {
            $famille = Famille::where('is_deleted', 0)->find($id);
            if (!$famille) {
                return response()->json([
                    'status' => 404,
                    'message' => 'Famille non trouvée',
                ], 404);
            }
            return response()->json([
                'status' => 200,
                'data' => $famille,
                'message' => 'Famille trouvé avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: ' . $e->getMessage(),
                'message' => "Impossible de trouver le famille.",
            ], 500);
        }
    }

    public function store(Request $request)
    {
        try {

            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'description' => 'nullable|string',
                'color' => 'required|string',
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'status' => 422,
                    'errors' => $validator->errors(),
                    'message' => 'Validation des données échouée.',
                ], 422);
            }
            $data = $validator->validated();
            $data['saved_code'] = uniqid('fam_');
            Famille::create($data);

            return response()->json([
                'status' => 201,
                'message' => 'Famille créé avec succès.',
            ], 201);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: ' . $e->getMessage(),
                'message' => "Échec de la création du famille.",
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'description' => 'nullable|string',
                'color' => 'required|string',
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'status' => 422,
                    'errors' => $validator->errors(),
                    'message' => 'Validation des données échouée.',
                ], 422);
            }
            $famille = Famille::where('is_deleted', 0)->find($id);
            if (!$famille) {
                return response()->json([
                    'status' => 404,
                    'message' => 'Famille non trouvé',
                ], 404);
            }


            $famille->update($validator->validated());

            return response()->json([
                'status' => 200,
                'message' => 'Famille mis à jour avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: ' . $e->getMessage(),
                'message' => "Échec de la mise à jour du famille.",
            ], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $famille = Famille::where('is_deleted', 0)->find($id);
            if (!$famille) {
                return response()->json([
                    'status' => 404,
                    'message' => 'Famille non trouvé',
                ], 404);
            }
            if ($famille->produits()->where('is_deleted', 0)->count() > 0) {
                return response()->json([
                    'status' => 400,
                    'message' => 'Impossible de supprimer cette famille car elle est associée à des produits.',
                ], 400);
            }

            $famille->update(['is_deleted' => 1, 'synced' => 0]);

            return response()->json([
                'status' => 200,
                'message' => 'Famille supprimé avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: ' . $e->getMessage(),
                'message' => "Échec de la suppression du famille.",
            ], 500);
        }
    }
}
