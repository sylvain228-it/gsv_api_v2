<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Supplyer;
use App\Traits\ApiAppUtilityTrait;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class SupplyerApiController extends Controller
{
    use ApiAppUtilityTrait;
    public function __construct()
    {
        // dispatch data synchronization job for Supplyer table
        if (strpos(request()->url(), env('LOCAL_PORT'))) {
            \App\Jobs\DataSynchronJob::dispatch(Supplyer::class);
        }
        \App\Jobs\LogAuditJob::dispatch(
            Auth::id(),
            'access',
            Supplyer::class,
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
            $supplyers = Supplyer::where('is_deleted', 0)->orderBy('name', 'ASC')->get();
            return response()->json([
                'status' => 200,
                'data' => $supplyers,
                'message' => 'Liste des Supplyers récupérée avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: ' . $e->getMessage(),
                'message' => "Une erreur est survenue lors de la récupération des Supplyers.",
            ], 500);
        }
    }

    public function show($id)
    {
        try {
            $supplyer = Supplyer::where('is_deleted', 0)->find($id);
            if (!$supplyer) {
                return response()->json([
                    'status' => 404,
                    'message' => 'Fournisseur non trouvé.',
                ], 404);
            }
            return response()->json([
                'status' => 200,
                'data' => $supplyer,
                'message' => 'Supplyer trouvé avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: ' . $e->getMessage(),
                'message' => "Impossible de trouver le fournisseur.",
            ], 500);
        }
    }

    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'email' => 'nullable|email|unique:supplyers,email',
                'phone' => 'nullable|string|max:20|unique:supplyers,phone',
                'adresse' => 'nullable|string|max:500',
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'status' => 422,
                    'errors' => $validator->errors(),
                    'message' => 'Validation des données échouée.',
                ], 422);
            }
            $data = $validator->validated();
            $data['saved_code'] = uniqid('sup_');
            Supplyer::create($data);

            return response()->json([
                'status' => 201,
                'message' => 'Supplyer créé avec succès.',
            ], 201);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: ' . $e->getMessage(),
                'message' => "Échec de la création du fournisseur.",
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'sometimes|required|string|max:255',
                'email' => 'sometimes|nullable|email|unique:supplyers,email,' . $id,
                'phone' => 'sometimes|nullable|string|max:20|unique:supplyers,phone,' . $id,
                'adresse' => 'sometimes|nullable|string|max:500',
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'status' => 422,
                    'errors' => $validator->errors(),
                    'message' => 'Validation des données échouée.',
                ], 422);
            }
            $data = $validator->validated();
            $supplyer = Supplyer::where('is_deleted', 0)->find($id);
            if (!$supplyer) {
                return response()->json([
                    'status' => 404,
                    'message' => 'Fournisseur non trouvé.',
                ], 404);
            }
            $supplyer->update($data);

            return response()->json([
                'status' => 200,
                'message' => 'Supplyer mis à jour avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: ' . $e->getMessage(),
                'message' => "Échec de la mise à jour du fournisseur.",
            ], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $supplyer = Supplyer::where('is_deleted', 0)->find($id);
            if (!$supplyer) {
                return response()->json([
                    'status' => 404,
                    'message' => 'Fournisseur non trouvé.',
                ], 404);
            }
            if ($supplyer->produits()->where('is_deleted', 0)->count() > 0) {
                return response()->json([
                    'status' => 400,
                    'message' => 'Impossible de supprimer ce fournisseur car il est associé à des produits.',
                ], 400);
            }
            $supplyer->update(['is_deleted' => 1, 'synced' => 0]);

            return response()->json([
                'status' => 200,
                'message' => 'Supplyer supprimé avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: ' . $e->getMessage(),
                'message' => "Échec de la suppression du fournisseur.",
            ], 500);
        }
    }
}
