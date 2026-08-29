<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreOrUpdateProduitApi;
use App\Http\Resources\ProduitResource;
use App\Jobs\LogAuditJob;
use App\Models\Mouvement;
use App\Models\Produit;
use App\Models\User;
use App\Traits\ApiAppUtilityTrait;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

use function Symfony\Component\Clock\now;

class ProduitApiController extends Controller
{
    use ApiAppUtilityTrait;

    public function index(Request $request)
    {
        $user = User::find(Auth::id());
        if (! $user->can('products.view')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $rowPerPage = request()->query('rowPerPage', 20);
        $query = request()->query('query', null);
        $familleId = request()->query('famille_id', null);
        $filterkeyword = request()->query('filterkeyword', null);  // 'low_stock': "Stock faible" | 'out_of_stock': "Rupture de stock" |'top_10_best_seller':
        $productCount = Produit::where('is_deleted', 0)->count();
        $dateR = $this->getDateRange($request);
        $outOfStockProducts = Produit::where('is_deleted', 0)->where('stock', '<=', 0)->count();
        $lowStockProducts = Produit::where('is_deleted', 0)->whereColumn('stock', '<=', 'seuil')->count();
        $isAll = request()->query('isAll', 0);
        if ($isAll == 1) {
            $produits = Produit::where('is_deleted', 0)->orderBy('name', 'ASC')->get();

            return response()->json([
                'status' => 200,
                'data' => $produits,
                'total_data' => $productCount,
                'search_result_count' => $productCount,
                'out_of_stock_products' => $outOfStockProducts,
                'low_stock_products' => $lowStockProducts,
                'message' => 'Liste des produits récupérée avec succès.',
            ]);
        }
        try {

            if ($familleId == null && $filterkeyword == null && $query == null) {
                $searchResultCount = $productCount;
                $produits = Produit::where('is_deleted', 0)->orderBy('name', 'ASC')->paginate($rowPerPage);
            } elseif ($filterkeyword != null && $filterkeyword !== '') {
                if ($filterkeyword === 'low_stock') {
                    $produitQuery = Produit::where('is_deleted', 0)->whereColumn('stock', '<=', 'seuil')->orderBy('name', 'ASC');
                    $searchResultCount = $produitQuery->count();
                    $produits = $produitQuery->paginate($rowPerPage);
                } elseif ($filterkeyword === 'out_of_stock') {
                    $produitQuery = Produit::where('is_deleted', 0)->where('stock', '<=', 0)->orderBy('name', 'ASC');
                    $searchResultCount = $produitQuery->count();
                    $produits = $produitQuery->paginate($rowPerPage);
                } elseif ($filterkeyword === 'top_10_best_seller') {
                    $dateR = $this->getDateRange($request, true);
                    $startDate = $dateR['start_date'];
                    $endDate = $dateR['end_date'];
                    $searchResultCount = 10;
                    $produits = Produit::where('is_deleted', 0)
                        ->when($familleId != null, function ($query) use ($familleId) {
                            return $query->where('famille_id', $familleId);
                        })
                        ->withCount(['saleDetails' => function ($query) use ($startDate, $endDate) {
                            $query->whereBetween('created_at', [$startDate, $endDate]);
                        }])

                        ->orderByDesc('sale_details_count')
                        ->paginate(10);
                }
            } elseif ($familleId != null && $query == null) {
                $produitQuery = Produit::where('is_deleted', 0)->where('famille_id', $familleId)->orderBy('name', 'ASC');
                $searchResultCount = $produitQuery->count();
                $produits = $produitQuery->paginate($rowPerPage);
            } elseif ($familleId == null && $query != null) {
                $produitQuery = Produit::where('is_deleted', 0)
                    ->where(function ($q) use ($query) {
                        $q->where('name', 'LIKE', "%$query%")
                            ->orWhere('code', 'LIKE', "%$query%")
                            ->orWhere('barcode', 'LIKE', "%$query%");
                    })
                    ->orderBy('name', 'ASC');
                $searchResultCount = $produitQuery->count();
                $produits = $produitQuery->paginate($rowPerPage);
            } else {

                $produitQuery = Produit::where('is_deleted', 0)
                    ->where('famille_id', $familleId)
                    ->where(function ($q) use ($query) {
                        $q->where('name', 'LIKE', "%$query%")
                            ->orWhere('code', 'LIKE', "%$query%")
                            ->orWhere('barcode', 'LIKE', "%$query%");
                    })
                    ->orderBy('name', 'ASC');
                $searchResultCount = $produitQuery->count();
                $produits = $produitQuery->paginate($rowPerPage);
            }

            $totalValue = Produit::where('is_deleted', 0)->sum(DB::raw('stock * purchase_price'));

            return response()->json([
                'status' => 200,
                'data' => $produits,
                'total_data' => $productCount,
                'total_value' => $totalValue,
                'search_result_count' => $searchResultCount,
                'date_range' => $dateR,
                'out_of_stock_products' => $outOfStockProducts,
                'low_stock_products' => $lowStockProducts,
                'message' => 'Liste des produits récupérée avec succès.',
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: ' . $e->getMessage(),
                'message' => 'Une erreur est survenue lors de la récupération des produits.',
            ], 500);
        }
    }

    public function export(Request $request)
    {
        $user = User::find(Auth::id());
        if (! $user->can('products.export') && ! $user->can('data.export')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $query = request()->query('query', null);
        $familleId = request()->query('famille_id', null);
        $filterkeyword = request()->query('filterkeyword', null);  // 'low_stock': "Stock faible" | 'out_of_stock': "Rupture de stock" |'top_10_best_seller':
        $dateR = $this->getDateRange($request);
        try {

            if ($familleId == null && $filterkeyword == null && $query == null) {
                $produits = Produit::where('is_deleted', 0)->orderBy('name', 'ASC')->get();
            } elseif ($filterkeyword != null && $filterkeyword !== '') {
                if ($filterkeyword === 'low_stock') {
                    $produits = Produit::where('is_deleted', 0)->whereColumn('stock', '<=', 'seuil')->orderBy('name', 'ASC')->get();
                } elseif ($filterkeyword === 'out_of_stock') {
                    $produits = Produit::where('is_deleted', 0)->where('stock', '<=', 0)->orderBy('name', 'ASC')->get();
                } elseif ($filterkeyword === 'top_10_best_seller') {
                    $dateR = $this->getDateRange($request, true);
                    $startDate = $dateR['start_date'];
                    $endDate = $dateR['end_date'];
                    $produits = Produit::where('is_deleted', 0)
                        ->when($familleId != null, function ($query) use ($familleId) {
                            return $query->where('famille_id', $familleId);
                        })
                        ->withCount(['saleDetails' => function ($query) use ($startDate, $endDate) {
                            $query->whereBetween('created_at', [$startDate, $endDate]);
                        }])

                        ->orderByDesc('sale_details_count')->get();
                }
            } elseif ($familleId != null && $query == null) {
                $produits = Produit::where('is_deleted', 0)->where('famille_id', $familleId)->orderBy('name', 'ASC')->get();
            } elseif ($familleId == null && $query != null) {
                $produits = Produit::where('is_deleted', 0)
                    ->where(function ($q) use ($query) {
                        $q->where('name', 'LIKE', "%$query%")
                            ->orWhere('code', 'LIKE', "%$query%")
                            ->orWhere('barcode', 'LIKE', "%$query%");
                    })
                    ->orderBy('name', 'ASC')->get();
            } else {

                $produits = Produit::where('is_deleted', 0)
                    ->where('famille_id', $familleId)
                    ->where(function ($q) use ($query) {
                        $q->where('name', 'LIKE', "%$query%")
                            ->orWhere('code', 'LIKE', "%$query%")
                            ->orWhere('barcode', 'LIKE', "%$query%");
                    })
                    ->orderBy('name', 'ASC')->get();
            }

            $produits->load(['famille', 'category', 'supplyer', 'user']);

            return response()->json([
                'status' => 200,
                'data' => $produits,
                'message' => 'Liste des produits récupérée avec succès.',
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: ' . $e->getMessage(),
                'message' => 'Une erreur est survenue lors de la récupération des produits.',
            ], 500);
        }
    }

    public function show(string $id)
    {
        $produit = Produit::with(['famille', 'category', 'supplyer', 'user'])->where('is_deleted', 0)->find($id);
        if (! $produit) {
            return response()->json([
                'status' => 404,
                'error' => 'Produit non trouvé',
                'message' => 'Produit non trouvé',
            ], 404);
        }
        try {
            return response()->json([
                'status' => 200,
                'data' => new ProduitResource($produit),
                'message' => 'Produit trouvé avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: ' . $e->getMessage(),
                'message' => 'Impossible de trouver le produit.',
            ], 500);
        }
    }

    public function store(StoreOrUpdateProduitApi $request)
    {
        $data = $request->validated();
        $userId = Auth::id();
        try {
            $data['user_id'] = $userId;

            // Idempotence pour les retries client après timeout (mode offline-first) :
            // si le client a déjà envoyé ce saved_code et que le produit existe,
            // on renvoie l'enregistrement existant au lieu d'en créer un doublon.
            $clientSavedCode = $data['saved_code'] ?? null;
            unset($data['saved_code']);
            if ($clientSavedCode) {
                $existing = Produit::where('saved_code', $clientSavedCode)->first();
                if ($existing) {
                    return response()->json([
                        'status' => 201,
                        'message' => 'Produit créé avec succès.',
                        'data' => [
                            'id' => $existing->id,
                            'updated_at' => $existing->updated_at,
                            'version' => $existing->version,
                        ],
                    ], 201);
                }
            }
            $data['saved_code'] = $clientSavedCode ?: uniqid('prod_');

            $produit = Produit::create($data);
            $mouvRef = $this->generateUniqueRefs(Mouvement::class, 'ref', 'MOU');
            Mouvement::create([
                'saved_code' => uniqid('mouv_'),
                'user_id' => $data['user_id'],
                'produit_id' => $produit->id,
                'unit' => $data['unit'],
                'type' => 'initial',
                'ref' => $mouvRef,
                'quantity' => $data['stock'],
                'new_stock' => $data['stock'],
                'unit_price' => $produit->purchase_price,
                'old_stock' => 0,
                'motif' => 'Stock initial du produit',
                'date' => now(),
                'synced' => 0,
            ]);

            LogAuditJob::dispatch(
                Auth::id(),
                'create',
                Produit::class,
                $produit->id,
                null,
                $produit,
                request()->url(),
                request()->method(),
            );

            $this->dispatchTableSync(Produit::class);

            return response()->json([
                'status' => 201,
                'message' => 'Produit créé avec succès.',
                'data' => [
                    'id' => $produit->id,
                    'updated_at' => $produit->updated_at,
                    'version' => $produit->version,
                ],
            ], 201);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: ' . $e->getMessage(),
                'message' => 'Échec de la création du produit.',
            ], 500);
        }
    }

    public function import(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'data' => 'required|string',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => 422,
                'errors' => $validator->errors(),
                'message' => 'Validation des données échouée.',
            ], 422);
        }
        try {
            DB::beginTransaction();
            $produitsList = json_decode($request->data, true);
            $userId = Auth::id();
            $created = 0;
            $updated = 0;
            foreach ($produitsList as $item) {
                $item['user_id'] = $userId;
                $existingProd = Produit::where('code', $item['code'])->first();
                if ($existingProd) {
                    $updated++;
                    $existingProd->update($item);
                    $existingProd->refresh();
                    $existMouv = Mouvement::where('produit_id', $existingProd->id)->where('type', 'initial')->first();
                    if ($existMouv) {
                        $existMouv->old_stock = $existMouv->quantity;
                        $existMouv->new_stock = $existingProd->stock;
                        $existMouv->quantity = $existingProd->stock;
                        $existMouv->date = now();
                        $existMouv->user_id = $userId;
                        $existMouv->synced = 0;
                        $existMouv->update();
                    } else {
                        $mouvRef = $this->generateUniqueRefs(Mouvement::class, 'ref', 'MOU');
                        Mouvement::create([
                            'user_id' => $userId,
                            'produit_id' => $existingProd->id,
                            'unit' => $item['unit'],
                            'type' => 'initial',
                            'ref' => $mouvRef,
                            'quantity' => $item['stock'],
                            'new_stock' => $item['stock'],
                            'unit_price' => $item['purchase_price'],
                            'old_stock' => 0,
                            'motif' => 'Stock initial du produit',
                            'saved_code' => uniqid('mouv_'),
                            'date' => now(),
                            'synced' => 0,
                        ]);
                    }
                } else {
                    $created++;
                    $item['saved_code'] = uniqid('prod_');
                    $item['created_at'] = now();
                    $item['updated_at'] = now();
                    $produit = Produit::create($item);

                    LogAuditJob::dispatch(
                        Auth::id(),
                        'create',
                        Produit::class,
                        $produit->id,
                        null,
                        $produit,
                        request()->url(),
                        request()->method(),
                    );

                    $mouvRef = $this->generateUniqueRefs(Mouvement::class, 'ref', 'MOU');
                    Mouvement::create([
                        'user_id' => $userId,
                        'produit_id' => $produit->id,
                        'unit' => $item['unit'],
                        'type' => 'initial',
                        'ref' => $mouvRef,
                        'quantity' => $item['stock'],
                        'new_stock' => $item['stock'],
                        'unit_price' => $item['purchase_price'],
                        'old_stock' => 0,
                        'motif' => 'Stock initial du produit',
                        'date' => now(),
                        'saved_code' => uniqid('mouv_'),
                        'synced' => 0,
                    ]);
                }
            }
            DB::commit();
            $this->dispatchTableSync(Produit::class);

            return response()->json([
                'status' => 201,
                'created' => $created,
                'updated' => $updated,
                'message' => 'Produit créé avec succès.',
            ], 201);
        } catch (Exception $e) {
            DB::rollBack();

            return response()->json([
                'status' => 500,
                'error' => 'Error: ' . $e->getMessage(),
                'message' => 'Échec de la création du produit.',
            ], 500);
        }
    }

    public function update(StoreOrUpdateProduitApi $request, string $id)
    {
        $data = $request->validated();
        $produit = Produit::where('is_deleted', 0)->find($id);
        if (! $produit) {
            return response()->json([
                'status' => 404,
                'error' => 'Produit non trouvé',
                'message' => 'Produit non trouvé',
            ], 404);
        }
        try {
            // Contrôle de concurrence optimiste : le client envoie la version
            // qu'il a vue en dernier. Si elle diffère de la version actuelle en
            // base, une autre écriture a eu lieu entretemps : on refuse d'écraser
            // silencieusement (un timestamp seul n'a pas la granularité suffisante
            // pour deux écritures rapprochées dans la même seconde).
            $baseVersion = $data['base_version'] ?? null;
            unset($data['base_version']);
            if ($baseVersion !== null && (int) $baseVersion !== (int) $produit->version) {
                return response()->json([
                    'status' => 409,
                    'code' => 'version_conflict',
                    'message' => 'Conflit de version : ce produit a été modifié entretemps.',
                    'server_data' => new ProduitResource($produit->load(['famille', 'category', 'supplyer', 'user'])),
                ], 409);
            }
            $data['version'] = $produit->version + 1;

            $mouv = Mouvement::where('produit_id', $produit->id)->whereNot('type', 'initial')->first();
            if ($mouv) {
                $data['stock'] = $produit->stock;
            }
            $oldVal = [];
            $newVal = [];
            foreach ($data as $key => $value) {
                $oldVal[$key] = $produit->$key;
                $newVal[$key] = $value;
            }
            LogAuditJob::dispatch(
                Auth::id(),
                'update',
                Produit::class,
                $produit->id,
                $oldVal,
                $newVal,
                request()->url(),
                request()->method(),
            );
            $data['synced'] = 0;
            $produit->update($data);
            $this->dispatchTableSync(Produit::class);

            return response()->json([
                'status' => 200,
                'message' => 'Produit mis à jour avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: ' . $e->getMessage(),
                'message' => 'Échec de la mise à jour du produit.',
            ], 500);
        }
    }

    public function updateUnit(Request $request, string $id)
    {
        $produit = Produit::where('is_deleted', 0)->find($id);
        if (! $produit) {
            return response()->json([
                'status' => 404,
                'error' => 'Produit non trouvé',
                'message' => 'Produit non trouvé',
            ], 404);
        }
        try {
            $data = $request->validate([
                'unit' => ['required', 'string', 'max:100'],
            ]);
            $oldVal = ['unit' => $produit->unit];
            $newVal = ['unit' => $data['unit']];
            $data['synced'] = 0;
            $produit->update($data);
            LogAuditJob::dispatch(
                Auth::id(),
                'update',
                Produit::class,
                $produit->id,
                $oldVal,
                $newVal,
                request()->url(),
                request()->method(),
            );
            $this->dispatchTableSync(Produit::class);

            return response()->json([
                'status' => 200,
                'message' => 'Unité du produit mis à jour avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: ' . $e->getMessage(),
                'message' => 'Échec de la mise à jour unité du produit.',
            ], 500);
        }
    }

    public function destroy(string $id)
    {
        $produit = Produit::where('is_deleted', 0)->find($id);
        if (! $produit) {
            return response()->json([
                'status' => 404,
                'error' => 'Produit non trouvé',
                'message' => 'Produit non trouvé',
            ], 404);
        }

        if ($produit->invoiceDetails()->exists()) {
            return response()->json([
                'status' => 409,
                'message' => 'Impossible de supprimer ce produit car il est associé à des factures.',
            ], 409);
        }

        try {
            DB::transaction(function () use ($produit) {
                $produit->update(['is_deleted' => 1, 'synced' => 0]);
            });

            LogAuditJob::dispatch(
                Auth::id(),
                'delete',
                Produit::class,
                $produit->id,
                $produit,
                null,
                request()->url(),
                request()->method(),
            );

            $this->dispatchTableSync(Produit::class);

            return response()->json([
                'status' => 200,
                'message' => 'Produit supprimé définitivement avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => $e->getMessage(),
                'message' => 'Échec de la suppression du produit.',
            ], 500);
        }
    }

    public function getLowStockProducts()
    {
        try {
            $produits = Produit::where('is_deleted', 0)->whereColumn('stock', '<=', 'seuil')->get();

            return response()->json([
                'status' => 200,
                'data' => $produits,
                'message' => 'Liste des produits avec un stock faible récupérée avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: ' . $e->getMessage(),
                'message' => 'Une erreur est survenue lors de la récupération des produits avec un stock faible.',
            ], 500);
        }
    }

    public function getOutOfStockProducts()
    {
        try {
            $produits = Produit::where('is_deleted', 0)->where('stock', '<=', 0)->get();

            return response()->json([
                'status' => 200,
                'data' => $produits,
                'message' => 'Liste des produits en rupture de stock récupérée avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: ' . $e->getMessage(),
                'message' => 'Une erreur est survenue lors de la récupération des produits en rupture de stock.',
            ], 500);
        }
    }

    public function getTotalProductsQuantityByFamily()
    {
        try {
            $familiesData = DB::table('produits')
                ->join('familles', 'produits.famille_id', '=', 'familles.id')
                ->select(
                    'familles.name',
                    'familles.color',
                    DB::raw('COUNT(produits.id) as total_products'),
                    DB::raw('SUM(produits.stock) as total_stock')
                )->where('produits.is_deleted', 0)
                ->where('familles.is_deleted', 0)
                ->groupBy('familles.id', 'familles.name', 'familles.color')
                ->get();

            return response()->json([
                'status' => 200,
                'data' => $familiesData,
                'message' => 'Products quantity by family retrieved successfully',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'An error occurred while retrieving data',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
