<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inventaire;
use App\Models\InventaireDetail;
use App\Models\Mouvement;
use App\Models\Produit;
use App\Models\User;
use App\Traits\ApiAppUtilityTrait;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

use function Symfony\Component\Clock\now;

class InventoryController extends Controller
{
    use ApiAppUtilityTrait;
    public function __construct()
    {
        // dispatch data synchronization job for Inventaire table
        if (strpos(request()->url(), env('LOCAL_PORT'))) {
            \App\Jobs\DataSynchronJob::dispatch(Inventaire::class);
            \App\Jobs\DataSynchronJob::dispatch(InventaireDetail::class);
        }
        \App\Jobs\LogAuditJob::dispatch(
            Auth::id(),
            'access',
            Inventaire::class,
            null,
            null,
            null,
            request()->url(),
            request()->method(),
        );
    }
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $user = User::find(Auth::id());
        if (!$user->can('inventory.view')) {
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
        if (!$user->can('inventory.export') && !$user->can('data.export')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $data = Inventaire::where('is_deleted', 0)->with(['user', 'details.produit'])->orderBy('created_at', 'desc')->get();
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
        if (!$user->can('inventory.create')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'name'        => 'required|string|max:255',
            'reference'   => 'required|string|unique:inventaires,reference',
            'description' => 'nullable|string',
            'date'        => 'required|date',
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
                'saved_code'  => uniqid('inv_'),
                'name'        => $request->name,
                'reference'   => $request->reference,
                'description' => $request->description,
                'date'        => $request->date,
                'user_id'     => Auth::id(),
                'synced'      => 0,
            ]);

            /** =========================
             * 2. Chargement produits
             * ========================= */
            $products = Produit::where('is_deleted', 0)->orderByDesc('id')->get();
            $oldInventaire = Inventaire::where('is_deleted', 0)->where('status', 'completed')->whereNot('id', $inventory->id)->orderByDesc('date')->first();
            $actualInventaire = Inventaire::find($inventory->id);
            // get product quantity from product's last mouvement where mouvement date < inventory start date
            foreach ($products as $product) {
                $mouv = Mouvement::where('produit_id', $product->id)->where('date', '<', $actualInventaire->date)->orderByDesc('date')->first();
                if ($mouv) {
                    $product->stock = $mouv->new_stock;
                }
            }

            foreach ($products as $product) {

                // calculs stock
                $productInitialStock = 0;
                $totalIn  = $product->mouvements()->where('type', 'in')->where('date', '<', $actualInventaire->date)->sum('quantity');
                $totalOut = $product->mouvements()->where('type', 'out')->where('date', '<', $actualInventaire->date)->sum('quantity');
                $mouv = Mouvement::where('produit_id', $product->id)->where('type', 'initial')->first();
                if ($mouv) {
                    $productInitialStock = $mouv->quantity;
                }
                // Si un inventaire précédent existe, calculer le stock système à partir de ce dernier
                if ($oldInventaire) {
                    $totalIn  = $product->mouvements()->where('type', 'in')->where('date', '>=', $oldInventaire->date)->where('date', '<', $actualInventaire->date)->sum('quantity');
                    $totalOut = $product->mouvements()->where('type', 'out')->where('date', '>=', $oldInventaire->date)->where('date', '<', $actualInventaire->date)->sum('quantity');
                    $mouv = Mouvement::where('produit_id', $product->id)->where('date', '>=', $oldInventaire->date)->where('type', 'inventory')->orderByDesc('id')->first();
                    if ($mouv) {
                        $productInitialStock = $mouv->quantity;
                    }
                }

                $stockSysteme = $product->stock;
                $ecart        = 0 - $stockSysteme;

                $valeurSysteme = $stockSysteme * $product->purchase_price;
                $ecartValeur = 0 - $valeurSysteme;

                /** =========================
                 * 3. Détails inventaire
                 * ========================= */
                InventaireDetail::create([
                    'saved_code'        => uniqid('invd_'),
                    'inventaire_id'     => $inventory->id,
                    'user_id'           => Auth::id(),
                    'famille_id'        => $product->famille_id,
                    'category_id'       => $product->category_id,
                    'produit_id'        => $product->id,
                    'produit_code'      => $product->code,
                    'total_in'          => $totalIn,
                    'total_out'         => $totalOut,
                    'stock_initial'     => $productInitialStock,
                    'stock_systeme'     => $stockSysteme,
                    'stock_physique'    => 0,
                    'ecart'             => $ecart,
                    'status'            => 'inventory',
                    'valeur_systeme'    => $valeurSysteme,
                    'valeur_physique'   => 0,
                    'ecart_valeur'      => $ecartValeur,
                    'synced'            => 0,
                ]);
            }


            DB::commit();
            // \App\Jobs\InventoryDetailsRecordJob::dispatch($inventory->id);

            return response()->json([
                'status'    => 201,
                'message'   => 'Inventaire créé avec succès',
            ], 201);
        } catch (Exception $e) {

            DB::rollBack();
            Log::error("Error occurred while recording inventory and inventory details: " . $e->getMessage());
            return response()->json([
                'status'  => 500,
                'message' => 'Erreur création inventaire',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }


    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $user = User::find(Auth::id());
        if (!$user->can('inventory.view')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        // get inventaire by id
        $data = Inventaire::where('is_deleted', 0)->find($id);
        if (!$data) {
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
        if (!$user->can('inventory.edit')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $inventory = Inventaire::where('is_deleted', 0)->find($id);
        if (!$inventory) {
            return response()->json([
                'status' => 404,
                'message' => 'Inventaire non trouvé.',
            ], 404);
        }
        $validator = Validator::make($request->all(), [
            'name'        => 'required|string|max:255',
            'reference'   => 'required|string|unique:inventaires,reference,' . $id,
            'description' => 'nullable|string',
            'date'        => 'required|date',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => 422,
                'errors' => $validator->errors(),
                'message' => 'Validation des données échouée.',
            ], 422);
        }
        try {

            /** =========================
             * 1. Création inventaire
             * ========================= */
            $inventory->update([
                'name'        => $request->name,
                'reference'   => $request->reference,
                'description' => $request->description,
                'date'        => $request->date,
                'user_id'     => Auth::id(),
                'synced'      => 0,
            ]);

            DB::commit();

            return response()->json([
                'status'    => 200,
                'message'   => 'Inventaire modifié avec succès',
            ], 200);
        } catch (Exception $e) {

            DB::rollBack();

            return response()->json([
                'status'  => 500,
                'message' => 'Erreur modification inventaire',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    public function close(Request $request, int $id)
    {
        $user = User::find(Auth::id());
        if (!$user->can('inventory.close')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'status'        => 'required|in:completed',
            'observations'  => 'nullable|string',
            'end_date'      => 'required',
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
             * 1. Inventaire
             * ========================= */
            $inventory = Inventaire::where('is_deleted', 0)->where('id', $id)
                ->where('status', '!=', 'completed')
                ->first();
            if (!$inventory) {
                return response()->json([
                    'status' => 404,
                    'message' => 'Inventaire non trouvé ou déjà clôturé.',
                ], 404);
            }
            if (InventaireDetail::where('inventaire_id', $inventory->id)->where("status", 'inventory')->first()) {
                return response()->json([
                    'status' => 403,
                    'message' => 'Tous les produits doivent être inventoriés avant de clôturer l\'inventaire.',
                ], 403);
            }


            $inventory->update([
                'observations' => $request->observations,
                'end_date'     => $request->end_date,
                'synced'       => 0,
                'user_id'     => Auth::id(),
            ]);

            // inv close dispa heretch job to update stock and create mouvements
            $details =  InventaireDetail::where('inventaire_id', $id)->where('is_deleted', 0)->get();

            foreach ($details as $detail) {
                $product = Produit::find($detail->produit_id);
                // create ajust mouvement
                if ($product) {

                    Mouvement::create([
                        'saved_code'     => uniqid('mouv_'),
                        'produit_id'     => $detail->produit_id,
                        'type'           => 'inventory',
                        'ref'            => "INV_" . $inventory->id,
                        'quantity'       => $detail->stock_physique,
                        'old_stock'      => $product->stock,
                        'new_stock'      => $detail->stock_physique,
                        'unit_price'    => $product->purchase_price,
                        'unit'          =>  $product->unit,
                        'motif'          => "Inventaire : {$inventory->reference}",
                        'date' => $inventory->end_date,
                        'user_id'        => Auth::id(),
                        'synced'         => 0,
                    ]);

                    if ($detail->ecart != 0) {
                        $newStock = $product->stock + $detail->ecart; /* mouvements continuaient lors de l'inventaire */
                        // ajuster le stock du produit
                        Mouvement::create([
                            'saved_code'     => uniqid('mouv_'),
                            'produit_id'     => $detail->produit_id,
                            'type'           => 'ajust',
                            'ref'            => "INV_" . $inventory->id . '_AD',
                            'unit'          =>  $product->unit,
                            'quantity'       => $detail->ecart,
                            'old_stock'      => $product->stock,
                            'new_stock'      => $newStock,
                            'unit_price'    => $product->purchase_price,
                            'motif'          => "Ajustement d'inventaire : {$inventory->reference}",
                            'date' => $inventory->end_date,
                            'user_id'        => Auth::id(),
                            'synced'         => 0,
                        ]);
                        // update stock produit
                        $product->stock = $newStock;
                        $product->synced = 0;
                        $product->update();
                    }
                }
            }


            $inventory->status = "completed";
            $inventory->synced = 0;
            $inventory->update();

            // \App\Jobs\InventoryDetailsRecordJob::dispatch($inventory->id, 'close');

            DB::commit();

            return response()->json([
                'status'  => 200,
                'message' => 'Inventaire clôturé avec succès',
            ], 200);
        } catch (Exception $e) {

            DB::rollBack();
            Log::error('Erreur clôture inventaire: ' . $e->getMessage() . "Trace : " . $e->getTraceAsString());

            return response()->json([
                'status'  => 500,
                'message' => 'Erreur clôture inventaire',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(int $id)
    {
        $user = User::find(Auth::id());
        if (!$user->can('inventory.delete')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        try {

            /** =========================
             * 1. Inventaire
             * ========================= */
            DB::beginTransaction();
            $inventory = Inventaire::where('is_deleted', 0)->with('details')
                ->where('id', $id)
                ->first();
            if (!$inventory) {
                return response()->json([
                    'status' => 404,
                    'message' => 'Inventaire non trouvé.',
                ], 404);
            }
            $details = $inventory->details()->get();

            // \App\Jobs\InventoryDetailsRecordJob::dispatch($inventory->id, 'delete');
            if ($inventory->status === "completed") {
                // Si l'inventaire est déjà complété, il faut aussi supprimer les mouvements d'inventaire associés
                $ref = "INV_" . $inventory->id;
                Mouvement::where('type', 'inventory')->where('ref', $ref)->update(['is_deleted' => 1, 'synced' => 0]);
                foreach ($details as $detail) {
                    $product = Produit::find($detail->produit_id);
                    if ($product) {
                        if ($detail->ecart != 0) {
                            $newStock = $product->stock - $detail->ecart;
                            // ajuster le stock du produit
                            Mouvement::create([
                                'saved_code'     => uniqid('mouv_'),
                                'produit_id'     => $detail->produit_id,
                                'type'           => 'ajust',
                                'ref'            => "INV_" . $inventory->id . "_AD",
                                'quantity'       => $detail->ecart,
                                'unit'          =>  $product->unit,
                                'old_stock'      => $product->stock,
                                'new_stock'      => $newStock,
                                'unit_price'    => $product->purchase_price,
                                'motif'          => "Annulation ajustement d'inventaire : {$inventory->reference}",
                                'date' => now(),
                                'user_id'        => Auth::id(),
                                'synced'         => 0,
                            ]);
                            // update stock produit
                            $product->stock = $newStock;
                            $product->synced = 0;
                            $product->update();
                        }
                    }
                }
            }

            // Supprimer les détails d'inventaire associés
            InventaireDetail::where('inventaire_id', $inventory->id)->update(['is_deleted' => 1, 'synced' => 0]);
            // Marquer l'inventaire comme supprimé
            $inventory->update(['is_deleted' => 1, 'synced' => 0]);


            DB::commit();
            return response()->json([
                'status'  => 200,
                'message' => 'Inventaire supprimé avec succès',
            ], 200);
        } catch (\Throwable $e) {

            DB::rollBack();
            Log::error("Erreur lors de la suppression inventaire :: " . $e->getMessage() . "Trace : " . $e->getTraceAsString());
            return response()->json([
                'message' => 'Erreur suppression inventaire',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    public function report(int $inventoryId)
    {
        $user = User::find(Auth::id());
        if (!$user->can('inventory.report')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $inventoryDetails = InventaireDetail::where('inventaire_id', $inventoryId)->where('is_deleted', 0)->with('produit')->get();
        if (!$inventoryDetails) {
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
