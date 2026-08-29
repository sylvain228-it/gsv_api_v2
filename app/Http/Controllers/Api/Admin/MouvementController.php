<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\LogAuditJob;
use App\Models\Inventaire;
use App\Models\Mouvement;
use App\Models\Produit;
use App\Models\User;
use App\Traits\ApiAppUtilityTrait;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class MouvementController extends Controller
{
    use ApiAppUtilityTrait;

    public function index(Request $request)
    {
        $user = User::find(Auth::id());
        if (! $user->can('mouvements.view')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        try {
            $dateR = $this->getDateRange($request);
            $rowPerPage = request()->query('rowPerPage', 20);
            $query = request()->query('query', null);
            $filterkeyword = request()->query('filterkeyword', null);
            $mouvBaseQuery = Mouvement::where('is_deleted', 0);
            $mouvCount = (clone $mouvBaseQuery)->count();
            $isAll = request()->query('isAll', 0);
            $totalInValue = (clone $mouvBaseQuery)->where('type', 'in')->sum(DB::raw('unit_price * quantity'));
            $totalOutValue = (clone $mouvBaseQuery)->where('type', 'out')->sum(DB::raw('unit_price * quantity'));
            $totalRevenu = (clone $mouvBaseQuery)->where('type', 'out')->sum(DB::raw('unit_price * quantity'));
            if ($isAll == 1) {
                $mouvs = (clone $mouvBaseQuery)->orderByDesc('id')->get();
                $searchResultCount = $mouvCount;

                return response()->json([
                    'status' => 200,
                    'data' => $mouvs,
                    'total_in_value' => $totalInValue,
                    'total_out_value' => $totalOutValue,
                    'total_data' => $mouvCount,
                    'total_revenu' => $totalRevenu,
                    'search_result_count' => $searchResultCount,
                    'message' => 'Liste des mouvements récupérée avec succès.',
                ]);
            }
            $mouvQuery = null;
            if ($dateR == null && $query == null) {
                $mouvQuery = (clone $mouvBaseQuery)
                    ->when($filterkeyword != null, function ($query) use ($filterkeyword) {
                        return $query->where('type', $filterkeyword);
                    })->orderByDesc('id');
                $searchResultCount = $mouvQuery->count();
                $totalInValue = (clone $mouvQuery)->where('type', 'in')->sum(DB::raw('unit_price * quantity'));
                $totalOutValue = (clone $mouvQuery)->where('type', 'out')->sum(DB::raw('unit_price * quantity'));
                $totalRevenu = (clone $mouvQuery)->where('type', 'out')->sum(DB::raw('unit_price * quantity'));
                $mouvs = $mouvQuery->paginate($rowPerPage);
            } elseif ($dateR != null && $query == null) {
                $mouvQuery = (clone $mouvBaseQuery)
                    ->when($filterkeyword != null, function ($query) use ($filterkeyword) {
                        return $query->where('type', $filterkeyword);
                    })
                    ->whereBetween('date', [$dateR['start_date'], $dateR['end_date']])
                    ->orderByDesc('id');
                $searchResultCount = $mouvQuery->count();
                $totalInValue = (clone $mouvQuery)->where('type', 'in')->sum(DB::raw('unit_price * quantity'));
                $totalOutValue = (clone $mouvQuery)->where('type', 'out')->sum(DB::raw('unit_price * quantity'));
                $totalRevenu = (clone $mouvQuery)->where('type', 'out')->sum(DB::raw('unit_price * quantity'));
                $mouvs = $mouvQuery->paginate($rowPerPage);
            } elseif ($dateR == null && $query != null) {
                $mouvQuery = (clone $mouvBaseQuery)
                    ->when($filterkeyword != null, function ($query) use ($filterkeyword) {
                        return $query->where('type', $filterkeyword);
                    })
                    ->where(function ($q) use ($query) {
                        $q->where('ref', 'like', "%$query%")
                            ->orWhereHas('produit', function ($q2) use ($query) {
                                $q2->where('name', 'like', "%$query%");
                            });
                    })
                    ->orderByDesc('id');

                $searchResultCount = $mouvQuery->count();
                $totalInValue = (clone $mouvQuery)->where('type', 'in')->sum(DB::raw('unit_price * quantity'));
                $totalOutValue = (clone $mouvQuery)->where('type', 'out')->sum(DB::raw('unit_price * quantity'));
                $totalRevenu = (clone $mouvQuery)->where('type', 'out')->sum(DB::raw('unit_price * quantity'));
                $mouvs = $mouvQuery->paginate($rowPerPage);
            } else {
                $mouvQuery = (clone $mouvBaseQuery)
                    ->when($filterkeyword != null, function ($query) use ($filterkeyword) {
                        return $query->where('type', $filterkeyword);
                    })
                    ->whereBetween('date', [$dateR['start_date'], $dateR['end_date']])
                    ->where(function ($q) use ($query) {
                        $q->where('ref', 'like', "%$query%")
                            ->orWhereHas('produit', function ($q2) use ($query) {
                                $q2->where('name', 'like', "%$query%");
                            });
                    })
                    ->orderByDesc('id');

                $searchResultCount = $mouvQuery->count();
                $totalInValue = (clone $mouvQuery)->where('type', 'in')->sum(DB::raw('unit_price * quantity'));
                $totalOutValue = (clone $mouvQuery)->where('type', 'out')->sum(DB::raw('unit_price * quantity'));
                $totalRevenu = (clone $mouvQuery)->where('type', 'out')->sum(DB::raw('unit_price * quantity'));
                $mouvs = $mouvQuery->paginate($rowPerPage);
            }
            // if ($mouvQuery != null) {
            //     foreach ($mouvQuery->get() as $m) {
            //         if ($m->type === 'in') {
            //             $totalInValue += $m->unit_price * $m->quantity;
            //         }
            //         if ($m->type === 'out') {
            //             $totalOutValue += $m->unit_price * $m->quantity;
            //         }
            //     }
            // }

            $mouvs->load('produit');

            return response()->json([
                'status' => 200,
                'data' => $mouvs,
                'total_data' => $mouvCount,
                'total_revenu' => $totalRevenu,
                'search_result_count' => $searchResultCount,
                'total_in_value' => $totalInValue,
                'total_out_value' => $totalOutValue,
                'date_range' => $dateR,
            ]);
        } catch (Exception $e) {
            DB::rollBack();

            return response()->json([
                'status' => 500,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function export(Request $request)
    {
        $user = User::find(Auth::id());
        if (! $user->can('mouvements.export') && ! $user->can('data.export')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        try {
            $dateR = $this->getDateRange($request);
            $query = request()->query('query', null);
            $filterkeyword = request()->query('filterkeyword', null);
            if ($dateR == null && $query == null) {
                $mouvs = Mouvement::where('is_deleted', 0)
                    ->when($filterkeyword != null, function ($query) use ($filterkeyword) {
                        return $query->where('type', $filterkeyword);
                    })->orderByDesc('id')->get();
            } elseif ($dateR != null && $query == null) {
                $mouvs = Mouvement::where('is_deleted', 0)
                    ->when($filterkeyword != null, function ($query) use ($filterkeyword) {
                        return $query->where('type', $filterkeyword);
                    })
                    ->whereBetween('date', [$dateR['start_date'], $dateR['end_date']])
                    ->orderByDesc('id')->get();
            } elseif ($dateR == null && $query != null) {
                $mouvs = Mouvement::where('is_deleted', 0)
                    ->when($filterkeyword != null, function ($query) use ($filterkeyword) {
                        return $query->where('type', $filterkeyword);
                    })
                    ->where(function ($q) use ($query) {
                        $q->where('ref', 'like', "%$query%")
                            ->orWhereHas('produit', function ($q2) use ($query) {
                                $q2->where('name', 'like', "%$query%");
                            });
                    })
                    ->orderByDesc('id')->get();
            } else {
                $mouvs = Mouvement::where('is_deleted', 0)
                    ->when($filterkeyword != null, function ($query) use ($filterkeyword) {
                        return $query->where('type', $filterkeyword);
                    })
                    ->whereBetween('date', [$dateR['start_date'], $dateR['end_date']])
                    ->where(function ($q) use ($query) {
                        $q->where('ref', 'like', "%$query%")
                            ->orWhereHas('produit', function ($q2) use ($query) {
                                $q2->where('name', 'like', "%$query%");
                            });
                    })
                    ->orderByDesc('id')->get();
            }

            $mouvs->load(['produit', 'user']);

            return response()->json([
                'status' => 200,
                'data' => $mouvs,
            ]);
        } catch (Exception $e) {
            DB::rollBack();

            return response()->json([
                'status' => 500,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function show(string $id)
    {
        $user = User::find(Auth::id());
        if (! $user->can('mouvements.view')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $mouv = Mouvement::where('is_deleted', 0)->with('produit')->find($id);
        if (! $mouv) {
            return response()->json([
                'status' => 404,
                'error' => 'Mouvement non trouvé',
                'message' => 'Mouvement non trouvé',
            ], 404);
        }
        try {
            return response()->json([
                'status' => 200,
                'data' => $mouv,
                'message' => 'Donné trouvée avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: ' . $e->getMessage(),
                'message' => 'Impossible de trouver cet élément.',
            ], 500);
        }
    }

    public function store(Request $request)
    {
        $user = User::find(Auth::id());
        if (! $user->can('mouvements.create')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        // Vérifié avant la validation : sur un retry idempotent (même
        // saved_code), le mouvement existe déjà et ne doit pas ré-appliquer
        // son effet sur le stock une seconde fois.
        $clientSavedCode = $request->input('saved_code');
        if ($clientSavedCode) {
            $existing = Mouvement::where('saved_code', $clientSavedCode)->first();
            if ($existing) {
                return response()->json([
                    'status' => 201,
                    'message' => 'Mouvement créé avec succès.',
                    'data' => [
                        'id' => $existing->id,
                        'old_stock' => $existing->old_stock,
                        'new_stock' => $existing->new_stock,
                    ],
                ], 201);
            }
        }

        $validator = Validator::make($request->all(), [
            'produit_id' => 'required|integer|exists:produits,id',
            'type' => 'required|string|in:in,out,ajust',
            'quantity' => 'required|numeric',
            'motif' => 'nullable|string',
            'date' => 'required|date',
            'user_id' => 'required|integer|exists:users,id',
            // Clé d'idempotence optionnelle générée par le client (offline-first).
            'saved_code' => 'nullable|string|max:191',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => 422,
                'errors' => $validator->errors(),
            ], 422);
        }
        $data = $validator->validated();
        unset($data['saved_code']);
        $allowSymbols = ['+', '-'];
        $rawQuantity = $request->input('quantity');
        if ($data['type'] === 'ajust' && ! in_array(substr((string) $rawQuantity, 0, 1), $allowSymbols)) {
            return response()->json([
                'status' => 422,
                'error' => 'Pour les ajustements, la quantité doit commencer par + ou -',
                'message' => 'Pour les ajustements, la quantité doit commencer par + ou -',
            ], 422);
        }

        DB::beginTransaction();

        try {
            $produit = Produit::where('id', $data['produit_id'])->lockForUpdate()->first();
            if (! $produit) {
                DB::rollBack();

                return response()->json([
                    'status' => 404,
                    'error' => 'Produit non trouvé',
                    'message' => 'Produit non trouvé',
                ], 404);
            }

            if ($data['type'] === 'out' && $produit->stock < $data['quantity']) {
                DB::rollBack();

                return response()->json([
                    'status' => 422,
                    'error' => 'Stock insuffisant',
                    'message' => 'Stock insuffisant',
                ], 422);
            }

            $quantityForStock = $data['type'] === 'ajust' ? (string) $rawQuantity : $data['quantity'];
            $oldStock = $produit->stock;
            $newStock = $this->updateProductStock($produit->id, $data['type'], $quantityForStock);
            $qtyToStore = $data['type'] === 'ajust'
                ? abs((int) $rawQuantity)
                : abs((int) $data['quantity']);

            $ref = $this->generateUniqueRefs(Mouvement::class, 'ref', 'MOU');
            $mouvement = Mouvement::create([
                'saved_code' => $clientSavedCode ?: uniqid('mouv_'),
                'user_id' => $data['user_id'],
                'produit_id' => $data['produit_id'],
                'type' => $data['type'],
                'ref' => $ref,
                'quantity' => $qtyToStore,
                'unit_price' => $data['type'] == 'out' ? $produit->price : $produit->purchase_price,
                'old_stock' => $oldStock,
                'new_stock' => $newStock,
                'motif' => $data['motif'],
                'date' => $data['date'],
                'synced' => 0,
            ]);

            DB::commit();
            LogAuditJob::dispatch(
                Auth::id(),
                'create',
                Mouvement::class,
                $mouvement->id,
                null,
                $mouvement,
                request()->url(),
                request()->method(),
            );
            $this->dispatchTableSync(Produit::class);
            $this->dispatchTableSync(Mouvement::class);

            return response()->json([
                'status' => 201,
                'message' => 'Mouvement créé avec succès.',
                'data' => [
                    'id' => $mouvement->id,
                    'old_stock' => $mouvement->old_stock,
                    'new_stock' => $mouvement->new_stock,
                ],
            ], 201);
        } catch (Exception $e) {
            DB::rollBack();

            return response()->json([
                'status' => 500,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function mouvementsByProduct(string $produit_id)
    {
        $user = User::find(Auth::id());
        if (! $user->can('mouvements.view')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        try {
            $mouv = Mouvement::where('is_deleted', 0)->with('produit')->where('produit_id', $produit_id)
                ->orderBy('date', 'desc')
                ->get();

            return response()->json([
                'status' => 200,
                'data' => $mouv,
                'message' => 'Liste des mouvements récupérée avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: ' . $e->getMessage(),
                'message' => 'Une erreur est survenue lors de la récupération des mouvements.',
            ], 500);
        }
    }

    public function mouvementsByProductAfterOrEqualLastInventory(string $produit_id, string $inventaireId)
    {
        $user = User::find(Auth::id());
        if (! $user->can('mouvements.view')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $inv = Inventaire::find($inventaireId);
        if (! $inv) {
            return response()->json([
                'status' => 404,
                'message' => 'Inventaire non trouvé.',
            ], 404);
        }
        $date_inventaire = $inv->date;

        try {
            $mouv = Mouvement::where('is_deleted', 0)->where('produit_id', $produit_id)
                ->where('date', '>=', $date_inventaire)
                ->orderBy('date', 'desc')
                ->get();

            return response()->json([
                'status' => 200,
                'data' => $mouv,
                'message' => 'Liste des mouvements récupérée avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: ' . $e->getMessage(),
                'message' => 'Une erreur est survenue lors de la récupération des mouvements.',
            ], 500);
        }
    }

    public function allMouvementsAfterOrEqualLastInventory(string $inventaireId)
    {
        $user = User::find(Auth::id());
        if (! $user || ! $user->can('mouvements.view')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $inv = Inventaire::find($inventaireId);
        if (! $inv) {
            return response()->json([
                'status' => 404,
                'message' => 'Inventaire non trouvé.',
            ], 404);
        }
        $date_inventaire = $inv->date;

        try {
            $mouv = Mouvement::where('is_deleted', 0)->where('date', '>=', $date_inventaire)
                ->orderBy('date', 'desc')
                ->get();

            return response()->json([
                'status' => 200,
                'data' => $mouv,
                'message' => 'Liste des mouvements récupérée avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: ' . $e->getMessage(),
                'message' => 'Une erreur est survenue lors de la récupération des mouvements.',
            ], 500);
        }
    }
}
