<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\LogAuditJob;
use App\Models\Inventaire;
use App\Models\InventaireDetail;
use App\Models\Mouvement;
use App\Models\Produit;
use App\Models\User;
use App\Traits\ApiAppUtilityTrait;
use Exception;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

use function Symfony\Component\Clock\now;

class InventoryController extends Controller
{
    use ApiAppUtilityTrait;

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $user = User::find(Auth::id());
        if (! $user->can('inventory.view')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $data = Inventaire::where('is_deleted', 0)->with('user')->orderBy('created_at', 'desc')->get();

        return response()->json([
            'status' => 200,
            'data' => $data,
            'message' => 'Liste des inventaires récupérée avec succès.',
        ], 200);
    }

    public function export()
    {
        $user = User::find(Auth::id());
        if (! $user->can('inventory.export') && ! $user->can('data.export')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $data = Inventaire::where('is_deleted', 0)
            ->with(['user', 'details.produit'])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'status' => 200,
            'data' => $data,
            'message' => 'Liste des inventaires récupérée avec succès.',
        ], 200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $user = User::find(Auth::id());
        if (! $user->can('inventory.create')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        // Vérifié avant la validation : sur un retry idempotent (même
        // saved_code), l'inventaire (et ses lignes de détail) existe déjà et
        // ne doit pas être recréé — la `reference` du retry échouerait sinon
        // la règle `unique` avant même d'atteindre ce court-circuit.
        $clientSavedCode = $request->input('saved_code');
        if ($clientSavedCode) {
            $existing = Inventaire::where('saved_code', $clientSavedCode)->first();
            if ($existing) {
                return response()->json([
                    'status' => 201,
                    'message' => 'Inventaire créé avec succès',
                    'data' => $existing,
                ], 201);
            }
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'reference' => 'required|string|unique:inventaires,reference',
            'description' => 'nullable|string',
            'date' => 'required|date',
            // Clé d'idempotence optionnelle générée par le client (offline-first) :
            // évite de recréer un inventaire (et ses centaines de lignes de détail)
            // sur un retry après timeout réseau.
            'saved_code' => 'nullable|string|max:191',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => 422,
                'errors' => $validator->errors(),
                'message' => 'Validation des données échouée.',
            ], 422);
        }

        DB::beginTransaction();

        try {

            /** =========================
             * 1. Création inventaire
             * ========================= */
            $inventory = Inventaire::create([
                'saved_code' => $clientSavedCode ?: uniqid('inv_'),
                'name' => $request->name,
                'reference' => $request->reference,
                'description' => $request->description,
                'date' => $request->date,
                'user_id' => Auth::id(),
                'synced' => 0,
            ]);

            /** =========================
             * 2. Chargement produits + agrégats bulk
             * ========================= */
            $products = Produit::where('is_deleted', 0)->orderByDesc('id')->get();
            $oldInventaire = Inventaire::where('is_deleted', 0)
                ->where('status', 'completed')
                ->whereNot('id', $inventory->id)
                ->orderByDesc('date')
                ->first();
            $inventaireDate = $inventory->date;
            $now = now();
            $userId = Auth::id();

            // Last mouvement before inventory date per product (one query)
            $lastMouvIds = Mouvement::where('is_deleted', 0)
                ->where('date', '<', $inventaireDate)
                ->select('produit_id', DB::raw('MAX(id) as max_id'))
                ->groupBy('produit_id')
                ->pluck('max_id');
            $lastMouvsByProduit = $lastMouvIds->isEmpty()
                ? collect()
                : Mouvement::whereIn('id', $lastMouvIds)->get()->keyBy('produit_id');

            // Initial stock mouvements (type=initial) keyed by produit_id
            $initialByProduit = Mouvement::where('is_deleted', 0)
                ->where('type', 'initial')
                ->get()
                ->keyBy('produit_id');

            // total_in / total_out aggregates
            $inQuery = Mouvement::where('is_deleted', 0)
                ->where('type', 'in')
                ->where('date', '<', $inventaireDate);
            $outQuery = Mouvement::where('is_deleted', 0)
                ->where('type', 'out')
                ->where('date', '<', $inventaireDate);

            if ($oldInventaire) {
                $inQuery->where('date', '>=', $oldInventaire->date);
                $outQuery->where('date', '>=', $oldInventaire->date);

                $inventoryMouvIds = Mouvement::where('is_deleted', 0)
                    ->where('type', 'inventory')
                    ->where('date', '>=', $oldInventaire->date)
                    ->select('produit_id', DB::raw('MAX(id) as max_id'))
                    ->groupBy('produit_id')
                    ->pluck('max_id');
                $inventoryMouvsByProduit = $inventoryMouvIds->isEmpty()
                    ? collect()
                    : Mouvement::whereIn('id', $inventoryMouvIds)->get()->keyBy('produit_id');
            } else {
                $inventoryMouvsByProduit = collect();
            }

            $totalInByProduit = $inQuery
                ->select('produit_id', DB::raw('SUM(quantity) as total'))
                ->groupBy('produit_id')
                ->pluck('total', 'produit_id');
            $totalOutByProduit = $outQuery
                ->select('produit_id', DB::raw('SUM(quantity) as total'))
                ->groupBy('produit_id')
                ->pluck('total', 'produit_id');

            /** =========================
             * 3. Détails inventaire (bulk insert)
             * ========================= */
            $rows = [];
            foreach ($products as $product) {
                $lastMouv = $lastMouvsByProduit->get($product->id);
                $stockSysteme = $lastMouv ? $lastMouv->new_stock : $product->stock;

                $totalIn = (float) ($totalInByProduit[$product->id] ?? 0);
                $totalOut = (float) ($totalOutByProduit[$product->id] ?? 0);

                $productInitialStock = 0;
                if ($oldInventaire) {
                    $invMouv = $inventoryMouvsByProduit->get($product->id);
                    $productInitialStock = $invMouv ? $invMouv->quantity : 0;
                } else {
                    $initMouv = $initialByProduit->get($product->id);
                    $productInitialStock = $initMouv ? $initMouv->quantity : 0;
                }

                $ecart = 0 - $stockSysteme;
                $valeurSysteme = $stockSysteme * $product->purchase_price;
                $ecartValeur = 0 - $valeurSysteme;

                $rows[] = [
                    'saved_code' => uniqid('invd_'),
                    'inventaire_id' => $inventory->id,
                    'user_id' => $userId,
                    'famille_id' => $product->famille_id,
                    'category_id' => $product->category_id,
                    'produit_id' => $product->id,
                    'produit_code' => $product->code,
                    'total_in' => $totalIn,
                    'total_out' => $totalOut,
                    'stock_initial' => $productInitialStock,
                    'stock_systeme' => $stockSysteme,
                    'stock_physique' => 0,
                    'ecart' => $ecart,
                    'status' => 'inventory',
                    'valeur_systeme' => $valeurSysteme,
                    'valeur_physique' => 0,
                    'ecart_valeur' => $ecartValeur,
                    'synced' => 0,
                    'is_deleted' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($rows, 500) as $chunk) {
                InventaireDetail::insert($chunk);
            }

            DB::commit();

            LogAuditJob::dispatch(
                Auth::id(),
                'create',
                Inventaire::class,
                $inventory->id,
                null,
                $inventory,
                request()->url(),
                request()->method(),
            );

            if (method_exists($this, 'dispatchTableSync')) {
                $this->dispatchTableSync(Inventaire::class, InventaireDetail::class);
            }

            return response()->json([
                'status' => 201,
                'message' => 'Inventaire créé avec succès',
                'data' => $inventory,
            ], 201);
        } catch (Exception $e) {

            DB::rollBack();
            Log::error('Error occurred while recording inventory and inventory details: ' . $e->getMessage());

            return response()->json([
                'status' => 500,
                'message' => 'Erreur création inventaire',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $user = User::find(Auth::id());
        if (! $user->can('inventory.view')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        // get inventaire by id
        $data = Inventaire::where('is_deleted', 0)->find($id);
        if (! $data) {
            return response()->json([
                'status' => 404,
                'message' => 'Inventaire non trouvé.',
            ], 404);
        }

        return response()->json([
            'status' => 200,
            'data' => $data,
            'message' => 'Inventaire récupéré avec succès.',
        ], 200);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $user = User::find(Auth::id());
        if (! $user->can('inventory.edit')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $inventory = Inventaire::where('is_deleted', 0)->find($id);
        if (! $inventory) {
            return response()->json([
                'status' => 404,
                'message' => 'Inventaire non trouvé.',
            ], 404);
        }
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'reference' => 'required|string|unique:inventaires,reference,' . $id,
            'description' => 'nullable|string',
            'date' => 'required|date',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => 422,
                'errors' => $validator->errors(),
                'message' => 'Validation des données échouée.',
            ], 422);
        }
        try {
            $oldVal = $inventory->only(['name', 'reference', 'description', 'date']);
            $inventory->update([
                'name' => $request->name,
                'reference' => $request->reference,
                'description' => $request->description,
                'date' => $request->date,
                'user_id' => Auth::id(),
                'synced' => 0,
            ]);

            LogAuditJob::dispatch(
                Auth::id(),
                'update',
                Inventaire::class,
                $inventory->id,
                $oldVal,
                $inventory->only(['name', 'reference', 'description', 'date']),
                request()->url(),
                request()->method(),
            );

            if (method_exists($this, 'dispatchTableSync')) {
                $this->dispatchTableSync(Inventaire::class);
            }

            return response()->json([
                'status' => 200,
                'message' => 'Inventaire modifié avec succès',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Erreur modification inventaire',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function reopen(string $id)
    {
        $user = User::find(Auth::id());
        if (! $user->can('inventory.edit')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $inventory = Inventaire::where('is_deleted', 0)->find($id);
        if (! $inventory) {
            return response()->json([
                'status' => 404,
                'message' => 'Inventaire non trouvé.',
            ], 404);
        }

        if ($inventory->status !== 'completed') {
            return response()->json([
                'status' => 400,
                'message' => 'Seuls les inventaires clôturés peuvent être réouverts.',
            ], 400);
        }

        $oldStatus = $inventory->status;
        $inventory->update([
            'status' => 'in_progress',
            'synced' => 0,
            'user_id' => Auth::id(),
        ]);

        LogAuditJob::dispatch(
            Auth::id(),
            'update',
            Inventaire::class,
            $inventory->id,
            ['status' => $oldStatus],
            ['status' => $inventory->status],
            request()->url(),
            request()->method(),
        );

        if (method_exists($this, 'dispatchTableSync')) {
            $this->dispatchTableSync(Inventaire::class);
        }

        return response()->json([
            'status' => 200,
            'message' => 'Inventaire réouvert avec succès',
        ], 200);
    }

    public function close(Request $request, int $id)
    {
        $user = User::find(Auth::id());
        if (! $user->can('inventory.close')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'status' => 'required|in:completed',
            'observations' => 'nullable|string',
            'end_date' => 'required',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => 422,
                'errors' => $validator->errors(),
                'message' => 'Validation des données échouée.',
            ], 422);
        }

        try {
            $mouvCreated = DB::transaction(function () use ($request, $id) {
                $inventory = Inventaire::where('is_deleted', 0)->where('id', $id)
                    ->where('status', '!=', 'completed')
                    ->first();

                if (! $inventory) {
                    throw new HttpResponseException(response()->json([
                        'status' => 404,
                        'message' => 'Inventaire non trouvé ou déjà clôturé.',
                    ], 404));
                }

                if (InventaireDetail::where('inventaire_id', $inventory->id)->where('status', 'inventory')->first()) {
                    throw new HttpResponseException(response()->json([
                        'status' => 403,
                        'message' => 'Tous les produits doivent être inventoriés avant de clôturer l\'inventaire.',
                    ], 403));
                }

                $inventory->update([
                    'observations' => $request->observations,
                    'end_date' => $request->end_date,
                    'synced' => 0,
                    'user_id' => Auth::id(),
                ]);

                $details = InventaireDetail::where('inventaire_id', $id)->where('is_deleted', 0)->get();
                $mouv = [];
                $stockUpdates = [];

                foreach ($details as $detail) {
                    $product = Produit::where('id', $detail->produit_id)->lockForUpdate()->first();
                    if ($product) {
                        $mouv[] = Mouvement::create([
                            'saved_code' => uniqid('mouv_'),
                            'produit_id' => $detail->produit_id,
                            'type' => 'inventory',
                            'ref' => 'INV_' . $inventory->id,
                            'quantity' => $detail->stock_physique,
                            'old_stock' => $product->stock,
                            'new_stock' => $detail->stock_physique,
                            'unit_price' => $product->purchase_price,
                            'unit' => $product->unit,
                            'motif' => "Inventaire : {$inventory->reference}",
                            'date' => $inventory->end_date,
                            'user_id' => Auth::id(),
                            'synced' => 0,
                        ]);

                        if ($detail->ecart != 0) {
                            $oldStock = $product->stock;
                            $signedQty = ($detail->ecart > 0 ? '+' : '') . $detail->ecart;
                            $newStock = $this->updateProductStock($product->id, 'ajust', $signedQty);
                            $mouv[] = Mouvement::create([
                                'saved_code' => uniqid('mouv_'),
                                'produit_id' => $detail->produit_id,
                                'type' => 'ajust',
                                'ref' => 'INV_' . $inventory->id . '_AD',
                                'unit' => $product->unit,
                                'quantity' => $detail->ecart,
                                'old_stock' => $oldStock,
                                'new_stock' => $newStock,
                                'unit_price' => $product->purchase_price,
                                'motif' => "Ajustement d'inventaire : {$inventory->reference}",
                                'date' => $inventory->end_date,
                                'user_id' => Auth::id(),
                                'synced' => 0,
                            ]);
                            $stockUpdates[] = ['produit_id' => $product->id, 'new_stock' => $newStock];
                        }
                    }
                }

                $inventory->status = 'completed';
                $inventory->synced = 0;
                $inventory->update();

                return [
                    'inventoryId' => $inventory->id,
                    'mouv' => $mouv,
                    'stockUpdates' => $stockUpdates,
                ];
            });

            LogAuditJob::dispatch(
                Auth::id(),
                'update',
                Inventaire::class,
                $mouvCreated['inventoryId'],
                ['status' => 'in_progress'],
                ['status' => 'completed'],
                request()->url(),
                request()->method(),
            );

            if ($mouvCreated['mouv'] !== []) {
                $mouvIds = array_map(fn($m) => $m->id, $mouvCreated['mouv']);
                LogAuditJob::dispatch(
                    Auth::id(),
                    'create',
                    Mouvement::class,
                    $mouvIds,
                    null,
                    $mouvCreated['mouv'],
                    request()->url(),
                    request()->method(),
                );
            }

            $this->dispatchTableSync(
                Inventaire::class,
                InventaireDetail::class,
                Produit::class,
                Mouvement::class,
            );

            return response()->json([
                'status' => 200,
                'message' => 'Inventaire clôturé avec succès',
                'stock_updates' => $mouvCreated['stockUpdates'],
            ], 200);
        } catch (HttpResponseException $e) {
            throw $e;
        } catch (Exception $e) {
            Log::error('Erreur clôture inventaire: ' . $e->getMessage() . 'Trace : ' . $e->getTraceAsString());

            return response()->json([
                'status' => 500,
                'message' => 'Erreur clôture inventaire',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(int $id)
    {
        $user = User::find(Auth::id());
        if (! $user->can('inventory.delete')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $inventory = Inventaire::where('is_deleted', 0)->with('details')
            ->where('id', $id)
            ->first();

        if (! $inventory) {
            return response()->json([
                'status' => 404,
                'message' => 'Inventaire non trouvé.',
            ], 404);
        }

        $inventoryForAudit = $inventory->replicate();
        $inventoryForAudit->setRelations($inventory->getRelations());

        try {
            $mouvCreated = DB::transaction(function () use ($inventory) {
                $details = $inventory->details()->get();
                $mouv = [];

                if ($inventory->status === 'completed') {
                    $ref = 'INV_' . $inventory->id;
                    Mouvement::where('type', 'inventory')->where('ref', $ref)->update(['is_deleted' => 1, 'synced' => 0]);
                    foreach ($details as $detail) {
                        $product = Produit::where('id', $detail->produit_id)->lockForUpdate()->first();
                        if ($product && $detail->ecart != 0) {
                            $oldStock = $product->stock;
                            $reverseEcart = -$detail->ecart;
                            $signedQty = ($reverseEcart > 0 ? '+' : '') . $reverseEcart;
                            $newStock = $this->updateProductStock($product->id, 'ajust', $signedQty);
                            $mouv[] = Mouvement::create([
                                'saved_code' => uniqid('mouv_'),
                                'produit_id' => $detail->produit_id,
                                'type' => 'ajust',
                                'ref' => 'INV_' . $inventory->id . '_AD',
                                'quantity' => $reverseEcart,
                                'unit' => $product->unit,
                                'old_stock' => $oldStock,
                                'new_stock' => $newStock,
                                'unit_price' => $product->purchase_price,
                                'motif' => "Annulation ajustement d'inventaire : {$inventory->reference}",
                                'date' => now(),
                                'user_id' => Auth::id(),
                                'synced' => 0,
                            ]);
                        }
                    }
                }

                InventaireDetail::where('inventaire_id', $inventory->id)->update(['is_deleted' => 1, 'synced' => 0]);
                $inventory->update(['is_deleted' => 1, 'synced' => 0]);

                return $mouv;
            });

            LogAuditJob::dispatch(
                Auth::id(),
                'delete',
                Inventaire::class,
                $inventoryForAudit->id,
                $inventoryForAudit,
                null,
                request()->url(),
                request()->method(),
            );

            if ($mouvCreated !== []) {
                $mouvIds = array_map(fn($m) => $m->id, $mouvCreated);
                LogAuditJob::dispatch(
                    Auth::id(),
                    'create',
                    Mouvement::class,
                    $mouvIds,
                    null,
                    $mouvCreated,
                    request()->url(),
                    request()->method(),
                );
            }

            $this->dispatchTableSync(
                Inventaire::class,
                InventaireDetail::class,
                Produit::class,
                Mouvement::class,
            );

            return response()->json([
                'status' => 200,
                'message' => 'Inventaire supprimé avec succès',
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Erreur lors de la suppression inventaire :: ' . $e->getMessage() . 'Trace : ' . $e->getTraceAsString());

            return response()->json([
                'message' => 'Erreur suppression inventaire',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function report(int $inventoryId)
    {
        $user = User::find(Auth::id());
        if (! $user->can('inventory.report')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $inventoryDetails = InventaireDetail::where('inventaire_id', $inventoryId)->where('is_deleted', 0)->with('produit')->get();
        if (! $inventoryDetails) {
            return response()->json([
                'status' => 404,
                'message' => 'Inventaire non trouvé.',
            ], 404);
        }

        return response()->json([
            'status' => 200,
            'details' => $inventoryDetails,
            'message' => 'Détails d\'inventaire récupérés avec succès.',
        ], 200);
    }
}
