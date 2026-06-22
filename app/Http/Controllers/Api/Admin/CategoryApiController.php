<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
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
    public function __construct()
    {
        if (strpos(request()->url(), env('LOCAL_PORT'))) {
            \App\Jobs\DataSynchronJob::dispatch(Category::class);
        }
        // log audit
        \App\Jobs\LogAuditJob::dispatch(
            Auth::id(),
            'access',
            Category::class,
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
            $categorys = Category::with('famille')->where('is_deleted', 0)->orderBy('name', 'ASC')->get();
            return response()->json([
                'status' => 200,
                'data' => $categorys,
                'message' => 'Liste des Categorys récupérée avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: ' . $e->getMessage(),
                'message' => "Une erreur est survenue lors de la récupération des Categorys.",
            ], 500);
        }
    }

    public function show($id)
    {
        try {
            $category = Category::with('famille')->where('is_deleted', 0)->find($id);
            if (!$category) {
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
                'error' => 'Error: ' . $e->getMessage(),
                'message' => "Impossible de trouver le catégorie.",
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
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'status' => 422,
                    'errors' => $validator->errors(),
                    'message' => 'Validation des données échouée.',
                ], 422);
            }

            $data = $validator->validated();
            $data['saved_code'] = uniqid('cat_'); // generate unique saved_code
            $data['created_at'] = $data['created_at'] ?? now();
            $category = Category::create($data);
            // log audit
            \App\Jobs\LogAuditJob::dispatch(
                Auth::id(),
                'create',
                Category::class,
                $category->id,
                null,
                $category,
                request()->url(),
                request()->method(),
            );

            return response()->json([
                'status' => 201,
                'message' => 'Category créé avec succès.',
            ], 201);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: ' . $e->getMessage(),
                'message' => "Échec de la création du catégorie.",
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
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'status' => 422,
                    'errors' => $validator->errors(),
                    'message' => 'Validation des données échouée.',
                ], 422);
            }
            $category = Category::where('is_deleted', 0)->find($id);
            if (!$category) {
                return response()->json([
                    'status' => 404,
                    'message' => 'Catégorie non trouvée',
                ], 404);
            }




            $oldVal = [];
            $newVal = [];
            foreach ($validator->validated() as $key => $value) {
                $oldVal[$key] = $category->$key;
                $newVal[$key] = $value;
            }
            $category->update($validator->validated());
            \App\Jobs\LogAuditJob::dispatch(
                Auth::id(),
                'update',
                Category::class,
                $category->id,
                $oldVal,
                $newVal,
                request()->url(),
                request()->method(),
            );

            return response()->json([
                'status' => 200,
                'message' => 'Catégorie mis à jour avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: ' . $e->getMessage(),
                'message' => "Échec de la mise à jour du catégorie.",
            ], 500);
        }
    }

    public function destroy(int $id)
    {
        try {
            $category = Category::where('is_deleted', 0)->find($id);
            if (!$category) {
                return response()->json([
                    'status' => 404,
                    'message' => 'Catégorie non trouvée',
                ], 404);
            }
            if ($category->produits()->where('is_deleted', 0)->count() > 0) {
                return response()->json([
                    'status' => 400,
                    'message' => 'Impossible de supprimer cette catégorie car elle est associée à des produits.',
                ], 400);
            }
            \App\Jobs\LogAuditJob::dispatch(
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

            return response()->json([
                'status' => 200,
                'message' => 'Catégorie supprimée avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: ' . $e->getMessage(),
                'message' => "Échec de la suppression du catégorie.",
            ], 500);
        }
    }
}
