<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\LogAuditJob;
use App\Models\Category;
use App\Traits\ApiAppUtilityTrait;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

use function Symfony\Component\Clock\now;

class CategoryApiController extends Controller
{
    use ApiAppUtilityTrait;

    public function index()
    {
        try {
            $categorys = Category::with('famille')->where('is_deleted', 0)->orderBy('name', 'ASC')->get();

            return response()->json([
                'status' => 200,
                'data' => $categorys,
                'message' => 'Liste des Categorys récupérée avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: '.$e->getMessage(),
                'message' => 'Une erreur est survenue lors de la récupération des Categorys.',
            ], 500);
        }
    }

    public function show($id)
    {
        try {
            $category = Category::with('famille')->where('is_deleted', 0)->find($id);
            if (! $category) {
                return response()->json([
                    'status' => 404,
                    'message' => 'Catégorie non trouvée',
                ], 404);
            }

            return response()->json([
                'status' => 200,
                'data' => $category,
                'message' => 'Category trouvé avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: '.$e->getMessage(),
                'message' => 'Impossible de trouver le catégorie.',
            ], 500);
        }
    }

    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'description' => 'nullable|string',
                'famille_id' => 'required|integer|exists:familles,id',
                'user_id' => 'required|integer|exists:users,id',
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
                $existing = Category::where('saved_code', $clientSavedCode)->first();
                if ($existing) {
                    return response()->json([
                        'status' => 201,
                        'message' => 'Category créé avec succès.',
                        'data' => ['id' => $existing->id, 'version' => $existing->version],
                    ], 201);
                }
            }
            $data['saved_code'] = $clientSavedCode ?: uniqid('cat_');
            $data['created_at'] = $data['created_at'] ?? now();
            $category = Category::create($data);
            // log audit
            LogAuditJob::dispatch(
                Auth::id(),
                'create',
                Category::class,
                $category->id,
                null,
                $category,
                request()->url(),
                request()->method(),
            );
            $this->dispatchTableSync(Category::class);

            return response()->json([
                'status' => 201,
                'message' => 'Category créé avec succès.',
                'data' => ['id' => $category->id, 'version' => $category->version],
            ], 201);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: '.$e->getMessage(),
                'message' => 'Échec de la création du catégorie.',
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'description' => 'nullable|string',
                'famille_id' => 'required|integer|exists:familles,id',
                'user_id' => 'required|integer|exists:users,id',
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
            $category = Category::where('is_deleted', 0)->find($id);
            if (! $category) {
                return response()->json([
                    'status' => 404,
                    'message' => 'Catégorie non trouvée',
                ], 404);
            }

            $data = $validator->validated();
            $baseVersion = $data['base_version'] ?? null;
            unset($data['base_version']);
            if ($baseVersion !== null && (int) $baseVersion !== (int) $category->version) {
                return response()->json([
                    'status' => 409,
                    'code' => 'version_conflict',
                    'message' => 'Conflit de version : cette catégorie a été modifiée entretemps.',
                    'server_data' => $category,
                ], 409);
            }
            $data['version'] = $category->version + 1;

            $oldVal = [];
            $newVal = [];
            foreach ($data as $key => $value) {
                $oldVal[$key] = $category->$key;
                $newVal[$key] = $value;
            }
            $data['synced'] = 0;
            $category->update($data);
            LogAuditJob::dispatch(
                Auth::id(),
                'update',
                Category::class,
                $category->id,
                $oldVal,
                $newVal,
                request()->url(),
                request()->method(),
            );
            $this->dispatchTableSync(Category::class);

            return response()->json([
                'status' => 200,
                'message' => 'Catégorie mis à jour avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: '.$e->getMessage(),
                'message' => 'Échec de la mise à jour du catégorie.',
            ], 500);
        }
    }

    public function destroy(int $id)
    {
        try {
            $category = Category::where('is_deleted', 0)->find($id);
            if (! $category) {
                return response()->json([
                    'status' => 404,
                    'message' => 'Catégorie non trouvée',
                ], 404);
            }
            if ($category->produits()->where('is_deleted', 0)->count() > 0) {
                return response()->json([
                    'status' => 409,
                    'message' => 'Impossible de supprimer cette catégorie car elle est associée à des produits.',
                ], 409);
            }
            LogAuditJob::dispatch(
                Auth::id(),
                'delete',
                Category::class,
                $category->id,
                $category,
                null,
                request()->url(),
                request()->method(),
            );
            $category->update(['is_deleted' => 1, 'synced' => 0]);
            $this->dispatchTableSync(Category::class);

            return response()->json([
                'status' => 200,
                'message' => 'Catégorie supprimée avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: '.$e->getMessage(),
                'message' => 'Échec de la suppression du catégorie.',
            ], 500);
        }
    }
}
