<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\LogAuditJob;
use App\Models\Famille;
use App\Traits\ApiAppUtilityTrait;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class FamilleApiController extends Controller
{
    use ApiAppUtilityTrait;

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
                'error' => 'Error: '.$e->getMessage(),
                'message' => 'Une erreur est survenue lors de la récupération des familles.',
            ], 500);
        }
    }

    public function show($id)
    {
        try {
            $famille = Famille::where('is_deleted', 0)->find($id);
            if (! $famille) {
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
                'error' => 'Error: '.$e->getMessage(),
                'message' => 'Impossible de trouver le famille.',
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
                // Clé d'idempotence optionnelle générée par le client (offline-first) :
                // volontairement pas de règle "unique", sinon un retry après timeout
                // avec le même saved_code échouerait la validation au lieu de renvoyer
                // l'enregistrement déjà créé.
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

            $clientSavedCode = $data['saved_code'] ?? null;
            unset($data['saved_code']);
            if ($clientSavedCode) {
                $existing = Famille::where('saved_code', $clientSavedCode)->first();
                if ($existing) {
                    return response()->json([
                        'status' => 201,
                        'message' => 'Famille créé avec succès.',
                        'data' => ['id' => $existing->id, 'version' => $existing->version],
                    ], 201);
                }
            }
            $data['saved_code'] = $clientSavedCode ?: uniqid('fam_');

            $famille = Famille::create($data);
            $this->dispatchTableSync(Famille::class);
            LogAuditJob::dispatch(
                Auth::id(),
                'create',
                Famille::class,
                $famille->id,
                null,
                $famille,
                request()->url(),
                request()->method(),
            );

            return response()->json([
                'status' => 201,
                'message' => 'Famille créé avec succès.',
                'data' => ['id' => $famille->id, 'version' => $famille->version],
            ], 201);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: '.$e->getMessage(),
                'message' => 'Échec de la création du famille.',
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
            $famille = Famille::where('is_deleted', 0)->find($id);
            if (! $famille) {
                return response()->json([
                    'status' => 404,
                    'message' => 'Famille non trouvé',
                ], 404);
            }
            $data = $validator->validated();

            $baseVersion = $data['base_version'] ?? null;
            unset($data['base_version']);
            if ($baseVersion !== null && (int) $baseVersion !== (int) $famille->version) {
                return response()->json([
                    'status' => 409,
                    'code' => 'version_conflict',
                    'message' => 'Conflit de version : cette famille a été modifiée entretemps.',
                    'server_data' => $famille,
                ], 409);
            }
            $data['version'] = $famille->version + 1;

            $oldValues = $famille->only(['name', 'description', 'color']);
            $data['synced'] = 0;
            $famille->update($data);
            $this->dispatchTableSync(Famille::class);
            LogAuditJob::dispatch(
                Auth::id(),
                'update',
                Famille::class,
                $famille->id,
                $oldValues,
                $famille->only(['name', 'description', 'color']),
                request()->url(),
                request()->method(),
            );

            return response()->json([
                'status' => 200,
                'message' => 'Famille mis à jour avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: '.$e->getMessage(),
                'message' => 'Échec de la mise à jour du famille.',
            ], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $famille = Famille::where('is_deleted', 0)->find($id);
            if (! $famille) {
                return response()->json([
                    'status' => 404,
                    'message' => 'Famille non trouvé',
                ], 404);
            }
            if ($famille->produits()->where('is_deleted', 0)->count() > 0) {
                return response()->json([
                    'status' => 409,
                    'message' => 'Impossible de supprimer cette famille car elle est associée à des produits.',
                ], 409);
            }

            $familleForAudit = $famille->only(['id', 'name', 'description', 'color']);
            $famille->update(['is_deleted' => 1, 'synced' => 0]);
            $this->dispatchTableSync(Famille::class);
            LogAuditJob::dispatch(
                Auth::id(),
                'delete',
                Famille::class,
                $famille->id,
                $familleForAudit,
                null,
                request()->url(),
                request()->method(),
            );

            return response()->json([
                'status' => 200,
                'message' => 'Famille supprimé avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: '.$e->getMessage(),
                'message' => 'Échec de la suppression du famille.',
            ], 500);
        }
    }
}
