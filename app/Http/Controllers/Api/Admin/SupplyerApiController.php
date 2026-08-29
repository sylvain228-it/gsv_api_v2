<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\LogAuditJob;
use App\Models\Supplyer;
use App\Traits\ApiAppUtilityTrait;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class SupplyerApiController extends Controller
{
    use ApiAppUtilityTrait;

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
                'message' => 'Une erreur est survenue lors de la récupération des Supplyers.',
            ], 500);
        }
    }

    public function show($id)
    {
        try {
            $supplyer = Supplyer::where('is_deleted', 0)->find($id);
            if (! $supplyer) {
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
                'message' => 'Impossible de trouver le fournisseur.',
            ], 500);
        }
    }

    public function store(Request $request)
    {
        try {
            // Vérifié avant la validation : sur un retry idempotent (même
            // saved_code), l'enregistrement existe déjà et ses champs uniques
            // (téléphone/email) ne doivent pas être revalidés contre lui-même.
            $clientSavedCode = $request->input('saved_code');
            if ($clientSavedCode) {
                $existing = Supplyer::where('saved_code', $clientSavedCode)->first();
                if ($existing) {
                    return response()->json([
                        'status' => 201,
                        'message' => 'Supplyer créé avec succès.',
                        'data' => ['id' => $existing->id, 'version' => $existing->version],
                    ], 201);
                }
            }

            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'email' => 'nullable|email|unique:supplyers,email',
                'phone' => 'required|string|max:20|unique:supplyers,phone',
                'adresse' => 'nullable|string|max:500',
                // Clé d'idempotence optionnelle générée par le client (offline-first).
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
            $data['saved_code'] = $clientSavedCode ?: uniqid('sup_');
            $supplyer = Supplyer::create($data);
            LogAuditJob::dispatch(
                Auth::id(),
                'create',
                Supplyer::class,
                $supplyer->id,
                null,
                $supplyer,
                request()->url(),
                request()->method(),
            );

            $this->dispatchTableSync(Supplyer::class);
            return response()->json([
                'status' => 201,
                'message' => 'Supplyer créé avec succès.',
                'data' => ['id' => $supplyer->id, 'version' => $supplyer->version],
            ], 201);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: ' . $e->getMessage(),
                'message' => 'Échec de la création du fournisseur.',
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'sometimes|required|string|max:255',
                'email' => 'sometimes|nullable|email|unique:supplyers,email,' . $id,
                'phone' => 'sometimes|required|string|max:20|unique:supplyers,phone,' . $id,
                'adresse' => 'sometimes|nullable|string|max:500',
                // Version vue par le client avant modification, pour détecter un
                // conflit avec une écriture concurrente.
                'base_version' => 'nullable|integer|min:1',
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
            if (! $supplyer) {
                return response()->json([
                    'status' => 404,
                    'message' => 'Fournisseur non trouvé.',
                ], 404);
            }

            $baseVersion = $data['base_version'] ?? null;
            unset($data['base_version']);
            if ($baseVersion !== null && (int) $baseVersion !== (int) $supplyer->version) {
                return response()->json([
                    'status' => 409,
                    'code' => 'version_conflict',
                    'message' => 'Conflit de version : ce fournisseur a été modifié entretemps.',
                    'server_data' => $supplyer,
                ], 409);
            }
            $data['version'] = $supplyer->version + 1;

            $oldValues = $supplyer->only(['name', 'email', 'phone', 'adresse']);
            $data['synced'] = 0;
            $supplyer->update($data);
            LogAuditJob::dispatch(
                Auth::id(),
                'update',
                Supplyer::class,
                $supplyer->id,
                $oldValues,
                $supplyer->only(['name', 'email', 'phone', 'adresse']),
                request()->url(),
                request()->method(),
            );
            $this->dispatchTableSync(Supplyer::class);

            return response()->json([
                'status' => 200,
                'message' => 'Supplyer mis à jour avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: ' . $e->getMessage(),
                'message' => 'Échec de la mise à jour du fournisseur.',
            ], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $supplyer = Supplyer::where('is_deleted', 0)->find($id);
            if (! $supplyer) {
                return response()->json([
                    'status' => 404,
                    'message' => 'Fournisseur non trouvé.',
                ], 404);
            }
            if ($supplyer->produits()->where('is_deleted', 0)->count() > 0) {
                return response()->json([
                    'status' => 409,
                    'message' => 'Impossible de supprimer ce fournisseur car il est associé à des produits.',
                ], 409);
            }
            $supplyerForAudit = $supplyer->only(['id', 'name', 'email', 'phone', 'adresse']);
            $supplyer->update(['is_deleted' => 1, 'synced' => 0]);
            LogAuditJob::dispatch(
                Auth::id(),
                'delete',
                Supplyer::class,
                $supplyer->id,
                $supplyerForAudit,
                null,
                request()->url(),
                request()->method(),
            );
            $this->dispatchTableSync(Supplyer::class);

            return response()->json([
                'status' => 200,
                'message' => 'Supplyer supprimé avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: ' . $e->getMessage(),
                'message' => 'Échec de la suppression du fournisseur.',
            ], 500);
        }
    }
}
