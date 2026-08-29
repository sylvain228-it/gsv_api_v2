<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\LogAuditJob;
use App\Models\Inventaire;
use App\Models\InventaireDetail;
use App\Models\User;
use App\Traits\ApiAppUtilityTrait;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class InventoryDetailsController extends Controller
{
    use ApiAppUtilityTrait;

    public function index(int $inventaireId)
    {
        $user = User::find(Auth::id());
        if (! $user->can('inventory_details.view')) {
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
            } elseif ($familleId != null && $query == null) {
                $invDQuery = InventaireDetail::where('is_deleted', 0)->where('inventaire_id', $inventaireId)
                    ->whereHas('produit', function ($q) use ($familleId) {
                        $q->where('famille_id', $familleId);
                    })
                    ->with(['produit']);
                $searchResultCount = $invDQuery->count();
                $invDs = $invDQuery->paginate($rowPerPage);
            } elseif ($familleId == null && $query != null) {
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
                'error' => 'Error: '.$e->getMessage(),
                'message' => 'Une erreur est survenue lors de la récupération des produits.',
            ], 500);
        }
    }

    public function detailsInventory(Request $request, int $inventaireId, int $detailsId)
    {
        $user = User::find(Auth::id());
        if (! $user->can('inventory_details.edit')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $detail = InventaireDetail::where('is_deleted', 0)->find($detailsId);
        if (! $detail || $detail->inventaire_id != $inventaireId) {
            return response()->json([
                'status' => 404,
                'message' => 'Détail d\'inventaire non trouvé pour cet inventaire.',
            ], 404);
        }
        $validator = Validator::make($request->all(), [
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
            $oldValues = $detail->only(['stock_physique', 'valeur_physique', 'ecart', 'ecart_valeur', 'raison', 'status']);

            $stockPhysique = (int) $request->input('stock_physique');
            $unitValue = $detail->produit?->purchase_price ?? 0;
            $valeurPhysique = $stockPhysique * $unitValue;
            $ecart = $stockPhysique - $detail->stock_systeme;

            $detail->stock_physique = $stockPhysique;
            $detail->valeur_physique = $valeurPhysique;
            $detail->ecart = $ecart;
            $detail->ecart_valeur = $valeurPhysique - $detail->valeur_systeme;
            $detail->raison = $request->input('raison');
            $detail->status = 'inventoried';
            $detail->synced = 0;

            $detail->update();

            LogAuditJob::dispatch(
                Auth::id(),
                'update',
                InventaireDetail::class,
                $detail->id,
                $oldValues,
                $detail->only(['stock_physique', 'valeur_physique', 'ecart', 'ecart_valeur', 'raison', 'status']),
                request()->url(),
                request()->method(),
            );

            $this->dispatchTableSync(Inventaire::class, InventaireDetail::class);

            return response()->json([
                'status' => 200,
                'data' => $detail,
                'message' => 'Détail d\'inventaire mis à jour avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Une erreur est survenue lors de la mise à jour du détail d\'inventaire.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
