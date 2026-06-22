<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventaireDetail;
use App\Models\Produit;
use App\Models\User;
use App\Traits\ApiAppUtilityTrait;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class InventoryDetailsController extends Controller
{
    use ApiAppUtilityTrait;
    public function __construct()
    {
        // dispatch data synchronization job for InventaireDetail table
        if (strpos(request()->url(), env('LOCAL_PORT'))) {
            \App\Jobs\DataSynchronJob::dispatch(InventaireDetail::class);
        }
        \App\Jobs\LogAuditJob::dispatch(
            Auth::id(),
            'access',
            InventaireDetail::class,
            null,
            null,
            null,
            request()->url(),
            request()->method(),
        );
    }
    public function index(int $inventaireId)
    {
        $user = User::find(Auth::id());
        if (!$user->can('inventory_details.view')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $rowPerPage = request()->query('rowPerPage', 20);
        $isAll = request()->query('isAll', 0);
        $query = request()->query('query', null);
        $familleId = request()->query('famille_id', null);
        $invDCount = InventaireDetail::where('is_deleted', 0)->where('inventaire_id', $inventaireId)->count();
        try {
            if ($isAll == 1) {
                $invDs = InventaireDetail::where('is_deleted', 0)->where('inventaire_id', $inventaireId)
                    ->with(['produit'])
                    ->orderByDesc('updated_at')
                    ->get();
                return response()->json([
                    'status' => 200,
                    'data' => $invDs,
                    'total_data' => $invDCount,
                    'search_result_count' => $invDCount,
                    'message' => 'Liste des détails inventaire récupérée avec succès.',
                ]);
            }

            if ($familleId == null && $query == null) {
                $searchResultCount = $invDCount;
                $invDs = InventaireDetail::where('is_deleted', 0)->where('inventaire_id', $inventaireId)
                    ->with(['produit'])
                    ->orderByDesc('updated_at')
                    ->paginate($rowPerPage);
            } else if ($familleId != null && $query == null) {
                $invDQuery = InventaireDetail::where('is_deleted', 0)->where('inventaire_id', $inventaireId)
                    ->whereHas('produit', function ($q) use ($familleId) {
                        $q->where('famille_id', $familleId);
                    })
                    ->with(['produit']);
                $searchResultCount = $invDQuery->count();
                $invDs = $invDQuery->paginate($rowPerPage);
            } else if ($familleId == null && $query != null) {
                $invDQuery = InventaireDetail::where('is_deleted', 0)->where('inventaire_id', $inventaireId)
                    ->whereHas('produit', function ($q) use ($query) {
                        $q->where('name', 'LIKE', "%$query%")
                            ->orWhere('code', 'LIKE', "%$query%")
                            ->orWhere('barcode', 'LIKE', "%$query%");
                    })
                    ->with(['produit']);
                $searchResultCount = $invDQuery->count();
                $invDs = $invDQuery->paginate($rowPerPage);
            } else {
                $invDQuery = InventaireDetail::where('is_deleted', 0)->where('inventaire_id', $inventaireId)
                    ->whereHas('produit', function ($q) use ($familleId, $query) {
                        $q->where('famille_id', $familleId)
                            ->where(function ($subQ) use ($query) {
                                $subQ->where('name', 'LIKE', "%$query%")
                                    ->orWhere('code', 'LIKE', "%$query%")
                                    ->orWhere('barcode', 'LIKE', "%$query%");
                            });
                    })
                    ->with(['produit']);
                $searchResultCount = $invDQuery->count();
                $invDs = $invDQuery->paginate($rowPerPage);
            }

            return response()->json([
                'status' => 200,
                'data' => $invDs,
                'total_data' => $invDCount,
                'search_result_count' => $searchResultCount,
                'message' => 'Liste des détails inventaire récupérée avec succès.',
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: ' . $e->getMessage(),
                'message' => "Une erreur est survenue lors de la récupération des produits.",
            ], 500);
        }
    }

    public function detailsInventory(Request $request, int $inventaireId, int $detailsId)
    {
        $user = User::find(Auth::id());
        if (!$user->can('inventory_details.edit')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $detail = InventaireDetail::where('is_deleted', 0)->find($detailsId);
        if (!$detail || $detail->inventaire_id != $inventaireId) {
            return response()->json([
                'status' => 404,
                'message' => 'Détail d\'inventaire non trouvé pour cet inventaire.',
            ], 404);
        }
        $validator =  Validator::make($request->all(), [
            'stock_physique' => 'required|numeric',
            'valeur_physique' => 'nullable|numeric',
            'ecart' => 'nullable|integer',
            'ecart_valeur' => 'nullable|numeric',
            'raison' => 'nullable|string',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => 422,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }
        try {
            $stockPhysique = (int) $request->input('stock_physique');
            $unitValue = $detail->produit?->purchase_price ?? 0;
            $valeurPhysique = $stockPhysique * $unitValue;
            $ecart = $stockPhysique - $detail->stock_systeme;

            $detail->stock_physique = $stockPhysique;
            $detail->valeur_physique = $valeurPhysique;
            $detail->ecart = $ecart;
            $detail->ecart_valeur = $valeurPhysique - $detail->valeur_systeme;
            $detail->raison = $request->input('raison');
            $detail->status = "inventoried";
            $detail->synced = 0;

            $detail->update();

            return response()->json([
                'status' => 200,
                'data' => $detail,
                'message' => 'Détail d\'inventaire mis à jour avec succès.',
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Une erreur est survenue lors de la mise à jour du détail d\'inventaire.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function updateStock(Request $request)
    {
        $user = User::find(Auth::id());
        if (!$user->can('inventory_details.edit')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'inventaire_id' => 'required|integer',
            'items' => 'required|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 400,
                'message' => 'Payload invalide',
                'errors' => $validator->errors(),
            ], 400);
        }

        $inventaireId = $request->input('inventaire_id');
        $items = $request->input('items', []);

        $results = [];

        foreach ($items as $index => $item) {
            $rowIndex = $item['row'] ?? $index; // optional row index from client

            // validate per-item minimal fields
            if (!isset($item['code'])) {
                $results[] = [
                    'code' => null,
                    'row' => $rowIndex,
                    'status' => 'error',
                    'message' => 'Champ code manquant',
                ];
                continue;
            }

            $code = (string) $item['code'];
            $stockPhysique = $item['stock_physique'] ?? null;
            $ecart = $item['ecart'] ?? null;
            $raison = $item['raison'] ?? null;

            // basic numeric checks
            if ($stockPhysique !== null && !is_numeric($stockPhysique)) {
                $results[] = [
                    'code' => $code,
                    'row' => $rowIndex,
                    'status' => 'error',
                    'message' => 'stock_physique non numérique',
                ];
                continue;
            }

            if ($ecart !== null && !is_numeric($ecart)) {
                $results[] = [
                    'code' => $code,
                    'row' => $rowIndex,
                    'status' => 'error',
                    'message' => 'ecart non numérique',
                ];
                continue;
            }

            // find product by code
            $product = Produit::where('code', $code)->first();
            if (!$product) {
                $results[] = [
                    'code' => $code,
                    'row' => $rowIndex,
                    'status' => 'error',
                    'message' => 'Produit introuvable',
                ];
                continue;
            }

            // find inventory detail row
            $invDetail = InventaireDetail::where('produit_code', $code)
                ->where('inventaire_id', $inventaireId)
                ->first();

            if (!$invDetail) {
                $results[] = [
                    'code' => $code,
                    'row' => $rowIndex,
                    'status' => 'error',
                    'message' => 'Détail d\'inventaire introuvable pour cet inventaire_id',
                ];
                continue;
            }

            // update line in an atomic transaction (per-line)
            try {
                DB::transaction(function () use ($invDetail, $stockPhysique, $ecart, $raison) {
                    if ($stockPhysique === null && $ecart !== null) {
                        $stockPhysique = $invDetail->stock_systeme + (int) $ecart;
                    }

                    if ($stockPhysique !== null) {
                        $unitValue = $invDetail->produit?->purchase_price ?? 0;
                        $stockPhysique = (int) $stockPhysique;
                        $valeurPhysique = $stockPhysique * $unitValue;

                        $invDetail->stock_physique = $stockPhysique;
                        $invDetail->valeur_physique = $valeurPhysique;
                        $invDetail->ecart = $stockPhysique - $invDetail->stock_systeme;
                        $invDetail->ecart_valeur = $valeurPhysique - $invDetail->valeur_systeme;
                    }
                    if ($raison !== null) {
                        $invDetail->raison = $raison;
                    }
                    $invDetail->status = "inventoried";
                    $invDetail->synced = 0;
                    $invDetail->save();
                });

                $results[] = [
                    'code' => $code,
                    'row' => $rowIndex,
                    'status' => 'success',
                    'message' => 'Mis à jour',
                ];
            } catch (\Exception $e) {
                Log::error('Inventory update error: ' . $e->getMessage());
                $results[] = [
                    'code' => $code,
                    'row' => $rowIndex,
                    'status' => 'error',
                    'message' => 'Erreur serveur lors de la mise à jour',
                ];
            }
        }

        return response()->json([
            'status' => 200,
            'message' => 'Traitement terminé',
            'results' => $results,
        ], 200);
    }
}
