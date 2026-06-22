<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\Mouvement;
use App\Models\Produit;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\User;
use App\Traits\ApiAppUtilityTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class InvoiceController extends Controller
{
    use ApiAppUtilityTrait;
    public function __construct()
    {
        // dispatch data synchronization job for Invoice table
        if (strpos(request()->url(), env('LOCAL_PORT'))) {
            $this->synchSalesAndInvoices();
        }
        \App\Jobs\LogAuditJob::dispatch(
            Auth::id(),
            'access',
            Invoice::class,
            null,
            null,
            null,
            request()->url(),
            request()->method(),
        );
    }
    public function index(Request $request)
    {
        $user = User::find(Auth::id());
        if (!$user->can('invoices.view')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $dateR = $this->getDateRange($request);
        $rowPerPage = request()->query('rowPerPage', 20);
        $query = request()->query('query', null);
        $invoiceCount = Invoice::where('is_deleted', 0)->count();
        $isAll = request()->query('isAll', 0);
        $totalRevenu = Invoice::where('is_deleted', 0)->where('sale_id', '!=', null)->sum('paid');
        if ($isAll == 1) {
            $invoices = Invoice::where('is_deleted', 0)->orderByDesc('id')->get();
            return response()->json([
                'status' => 200,
                'data' => $invoices,
                'total_data' => $invoiceCount,
                'total_revenu' => $totalRevenu,
                'search_result_count' => $invoiceCount,
                'message' => 'Liste des factures récupérée avec succès.',
            ]);
        }
        if ($dateR == null && $query == null) {
            $searchResultCount = $invoiceCount;
            $invoices = Invoice::where('is_deleted', 0)->orderByDesc('id')->paginate($rowPerPage);
        } else if ($dateR != null && $query == null) {
            $invoicesQuery = Invoice::where('is_deleted', 0)
                ->whereBetween('date', [$dateR['start_date'], $dateR['end_date']])
                ->orderByDesc('id');
            $searchResultCount = $invoicesQuery->count();
            $invoices = $invoicesQuery->paginate($rowPerPage);
            $totalRevenu = $invoicesQuery->where('sale_id', '!=', null)->sum('paid');
        } else if ($dateR == null && $query != null) {
            $invoicesQuery = Invoice::where('is_deleted', 0)
                ->where(function ($q) use ($query) {
                    $q->where('invoice_number', 'like', "%$query%")
                        ->orWhereHas('client', function ($q2) use ($query) {
                            $q2->where('name', 'like', "%$query%");
                        });
                })
                ->orderByDesc('id');
            $searchResultCount =  $invoicesQuery->count();
            $invoices = $invoicesQuery->paginate($rowPerPage);
            $totalRevenu = $invoicesQuery->where('sale_id', '!=', null)->sum('paid');
        } else {
            $invoicesQuery = Invoice::where('is_deleted', 0)
                ->whereBetween('date', [$dateR['start_date'], $dateR['end_date']])
                ->where(function ($q) use ($query) {
                    $q->where('invoice_number', 'like', "%$query%")
                        ->orWhereHas('client', function ($q2) use ($query) {
                            $q2->where('name', 'like', "%$query%");
                        });
                })
                ->orderByDesc('id');
            $searchResultCount = $invoicesQuery->count();
            $invoices = $invoicesQuery->paginate($rowPerPage);
            $totalRevenu = $invoicesQuery->where('sale_id', '!=', null)->sum('paid');
        }


        $invoices->load('client');
        return response()->json([
            'status' => 200,
            'data' => $invoices,
            'total_data' => $invoiceCount,
            'total_revenu' => $totalRevenu,
            'search_result_count' => $searchResultCount,
            'date_range' => $dateR
        ]);
    }
    public function export(Request $request)
    {
        $user = User::find(Auth::id());
        if (!$user->can('invoices.export') && !$user->can('data.export')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $dateR = $this->getDateRange($request);
        $query = request()->query('query', null);
        if ($dateR == null && $query == null) {
            $invoices = Invoice::where('is_deleted', 0)->orderByDesc('id')->get();
        } else if ($dateR != null && $query == null) {
            $invoices = Invoice::where('is_deleted', 0)
                ->whereBetween('date', [$dateR['start_date'], $dateR['end_date']])
                ->orderByDesc('id')->get();
        } else if ($dateR == null && $query != null) {
            $invoices = Invoice::where('is_deleted', 0)
                ->where(function ($q) use ($query) {
                    $q->where('invoice_number', 'like', "%$query%")
                        ->orWhereHas('client', function ($q2) use ($query) {
                            $q2->where('name', 'like', "%$query%");
                        });
                })
                ->orderByDesc('id')->get();
        } else {
            $invoices = Invoice::where('is_deleted', 0)
                ->whereBetween('date', [$dateR['start_date'], $dateR['end_date']])
                ->where(function ($q) use ($query) {
                    $q->where('invoice_number', 'like', "%$query%")
                        ->orWhereHas('client', function ($q2) use ($query) {
                            $q2->where('name', 'like', "%$query%");
                        });
                })
                ->orderByDesc('id')->get();
        }

        $invoices->load(['client', 'user', 'details.produit']);
        return response()->json([
            'status' => 200,
            'data' => $invoices
        ]);
    }
    public function show(string $id)
    {
        $invoice = Invoice::where('is_deleted', 0)->with(['user', 'client', 'details.produit', 'sale'])->where('id', $id)->first();

        if (!$invoice) {
            return response()->json(['status' => 404], 404);
        }

        return response()->json([
            'status' => 200,
            'data' => $invoice,
        ]);
    }
    // get invoice by invoice_number
    public function getByInvoiceNumber(string $invoice_number)
    {
        $invoice = Invoice::where('is_deleted', 0)->with(['user', 'client', 'details.produit', 'sale'])->where('invoice_number', $invoice_number)->first();
        return response()->json([
            'status' => 200,
            'data' => $invoice,
        ]);
    }
    // by sale id
    public function getInvoiceBySaleId(int $sale_id)
    {
        $invoice = Invoice::where('is_deleted', 0)->with(['user', 'client', 'details.produit', 'sale'])->where('sale_id', $sale_id)->orderByDesc('created_at')->first();
        return response()->json([
            'status' => 200,
            'data' => $invoice,
        ]);
    }
    public function store(Request $request)
    {
        $user = User::find(Auth::id());
        if (!$user->can('invoices.create')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }
        $request->validate([
            'invoice' => 'required|string',
            'sale'    => 'required|string',
        ]);

        $invoiceData = json_decode($request->invoice, true);
        $saleData    = json_decode($request->sale, true);

        DB::beginTransaction();

        $oldSale = Sale::where('ref', $saleData['ref'])->where('balance', '>', 0)->first();
        if (!$oldSale) {
            return response()->json([
                'status' => 404,
                'success' => false,
                'message' => 'Vente non trouvée',
            ], 404);
        }
        try {
            if ($oldSale->total_amount == $oldSale->paid) {
                return response()->json([
                    'status' => 400,
                    'success' => false,
                    'message' => 'La vente est déjà réglée, impossible de créer une facture',
                ], 400);
            }
            /** ==========================
             * 1. Création de la facture
             * ========================== */
            $invoiceNumber = $this->generateUniqueRefs(Invoice::class, 'invoice_number', 'FAC');

            $invoice = Invoice::create([
                'saved_code'     => uniqid('invo_'),
                'sale_id'        => $oldSale->id,
                'client_id'      => $invoiceData['client_id'],
                'user_id'        => Auth::id(),
                'invoice_number' => $invoiceNumber,
                'discount'       => $invoiceData['discount'],
                'other_fees'     => $invoiceData['other_fees'] ?? 0,
                'other_fees_description'     => $invoiceData['other_fees_description'] ?? null,
                'date'           => $invoiceData['date'],
                'due_date'       => $invoiceData['due_date'],
                'subtotal'       => $invoiceData['subtotal'],
                'tax'            => $invoiceData['tax'],
                'total'          => $invoiceData['total'],
                'paid'           => $invoiceData['paid'],
                'total_paid'      => $invoiceData['total_paid'],
                'balance'        => $invoiceData['balance'],
                'pay_type'       => $invoiceData['pay_type'],
                'type'           => $invoiceData['type'],
                'synced'         => 0,
            ]);

            /** ==========================
             * 2. Mise à jour de la vente
             * ========================== */
            $sale = Sale::where('ref', $saleData['ref'])->first();
            $oldSaleUpdate = [
                'pay_type'    => $oldSale->pay_type,
                'pay_status'  => $oldSale->pay_status,
                'status'      => $oldSale->status,
                'paid'        => $oldSale->paid,
                'balance'     => $oldSale->balance,
                'synced'      => 0,
            ];
            $newSaleUpdate = [
                'pay_type'    => $saleData['pay_type'],
                'pay_status'  => $saleData['pay_status'],
                'status'      => $saleData['status'],
                'paid'        => $saleData['paid'],
                'balance'     => $saleData['balance'],
                'synced'      => 0,
            ];
            $sale->update($newSaleUpdate);

            //  * 3. Récupération des détails de vente
            $details = SaleDetail::where('sale_id', $oldSale->id)->get();

            //  * 4. Création des détails de facture
            foreach ($details as $detail) {
                InvoiceDetail::create([
                    'saved_code'  => uniqid('inved_'),
                    'invoice_id'  => $invoice->id,
                    'produit_id'  => $detail->produit_id,
                    'unit'        => $detail->unit,
                    'quantity'    => $detail->quantity,
                    'unit_price'  => $detail->unit_price,
                    'discount'    => $detail->discount,
                    'total'       => $detail->total_price,
                    'synced'      => 0,
                ]);
            }

            DB::commit();
            $invoice = Invoice::with(['details.produit', 'client'])->where('invoice_number', $invoiceNumber)->first();
            // log Audit for invoice creation
            \App\Jobs\LogAuditJob::dispatch(
                Auth::id(),
                'create',
                Invoice::class,
                $invoice->id,
                null,
                $invoice,
                request()->url(),
                request()->method(),
            );
            $sale->load('details');
            \App\Jobs\LogAuditJob::dispatch(
                Auth::id(),
                'update',
                Sale::class,
                $sale->id,
                $oldSaleUpdate,
                $newSaleUpdate,
                request()->url(),
                request()->method(),
            );
            return response()->json([
                'status' => 201,
                'success' => true,
                'invoice' => $invoice,
            ], 201);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error creating invoice: ' . $e->getMessage(), ['stack' => $e->getTraceAsString()]);
            return response()->json([
                'status' => 500,
                'success' => false,
                'message' => 'Erreur lors de la création de la facture',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }




    public function directSell(Request $request)
    {
        $user = User::find(Auth::id());
        if (!$user->can('invoices.create')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }
        $request->validate([
            'sale'          => 'required|string',
            'invoice'       => 'required|string',
            'cart_contents' => 'required|string',
        ]);


        DB::beginTransaction();
        try {
            $saleData   = json_decode($request->sale, true);
            $invoiceData = json_decode($request->invoice, true);
            $cartItems  = json_decode($request->cart_contents, true);
            $saleRef = $this->generateUniqueRefs(Sale::class, 'ref', 'VEN');
            $invoiceNumber = $this->generateUniqueRefs(Invoice::class, 'invoice_number', 'FAC');

            /** ======================
             * 1. Création de la vente
             * ====================== */

            $sale = Sale::create([
                'saved_code'   => uniqid('sale_'),
                'client_id'    => $saleData['client_id'],
                'discount'     => $saleData['discount'],
                'other_fees'     => $saleData['other_fees'] ?? 0,
                'other_fees_description'     => $saleData['other_fees_description'] ?? null,
                'date'         => $saleData['date'],
                'due_date'     => $saleData['due_date'],
                'subtotal'     => $saleData['subtotal'],
                'tax'          => $saleData['tax'],
                'total_amount' => $saleData['total_amount'],
                'pay_type'     => $saleData['pay_type'],
                'pay_status'   => $saleData['pay_status'],
                'status'       => $saleData['status'],
                'ref'          => $saleRef,
                'paid'         => $saleData['paid'],
                'balance'      => $saleData['balance'],
                'user_id'      => Auth::id(),
                'synced'       => 0,
            ]);


            /** ======================
             * 2. Création de la facture
             * ====================== */
            $invoice = Invoice::create([
                'saved_code'     => uniqid('invo_'),
                'sale_id'        => $sale->id,
                'client_id'      => $invoiceData['client_id'],
                'user_id'        => Auth::id(),
                'invoice_number' => $invoiceNumber,
                'discount'       => $invoiceData['discount'],
                'other_fees'     => $invoiceData['other_fees'] ?? 0,
                'other_fees_description'     => $invoiceData['other_fees_description'] ?? null,
                'date'           => $invoiceData['date'],
                'due_date'       => $invoiceData['due_date'],
                'subtotal'       => $invoiceData['subtotal'],
                'tax'            => $invoiceData['tax'],
                'total'          => $invoiceData['total'],
                'paid'           => $invoiceData['paid'],
                'total_paid'     => $invoiceData['total_paid'],
                'balance'        => $invoiceData['balance'],
                'pay_type'       => $invoiceData['pay_type'],
                'type'           => $invoiceData['type'],
                'synced'         => 0,
            ]);


            /** =================================
             * 3. Sale details + mouvements
             * ================================= */
            $mouvementsToCreate = [];
            foreach ($cartItems as $item) {

                $produit = Produit::find($item['produit']['id']);
                if (!$produit) continue;
                if ($produit->stock < $item['quantity']) {
                    DB::rollBack();
                    return response()->json([
                        'status' => 422,
                        'success' => false,
                        'message' => "Stock insuffisant pour le produit {$produit->name}.",
                    ], 422);
                }
                $totalPrice = ($item['price'] - $item['discount']) * $item['quantity'];
                $prodId = $item['produit']['id'];
                $prodUnit = $item['produit']['unit'];

                SaleDetail::create([
                    'saved_code'   => uniqid('sald_'),
                    'sale_id'      => $sale->id,
                    'produit_id'   => $prodId,
                    'unit'         => $prodUnit,
                    'quantity'     => $item['quantity'],
                    'unit_price'   => $item['price'],
                    'discount'     => $item['discount'] * $item['quantity'],
                    'total_price'  => $totalPrice,
                    'synced'       => 0,
                ]);
                $ref = $this->generateUniqueRefs(Mouvement::class, 'ref', 'MOU');
                $mouvementsToCreate[] = Mouvement::create([
                    'saved_code'     => uniqid('mouv_'),
                    'user_id'        => Auth::id(),
                    'produit_id'     => $prodId,
                    'type'           => 'out',
                    'unit'          => $prodUnit,
                    'quantity'       => $item['quantity'],
                    'unit_price'   => $item['produit']['price'],
                    'ref'            => $ref,
                    'old_stock'      => $produit->stock,
                    'new_stock'      => $produit->stock - $item['quantity'],
                    'motif'          => "Vente directe : Commande N° {$sale->ref}",
                    'date' => $sale->date,
                    'synced'         => 0,
                ]);
                /** ======================
                 * 4. Invoice details
                 * ====================== */
                InvoiceDetail::create([
                    'saved_code'  => uniqid('inved_'),
                    'invoice_id'  => $invoice->id,
                    'produit_id'  => $prodId,
                    'unit'        => $prodUnit,
                    'quantity'    => $item['quantity'],
                    'unit_price'  => $item['price'],
                    'discount'    => $item['discount'] * $item['quantity'],
                    'total'       => $totalPrice,
                    'synced'      => 0,
                ]);
                $produit->stock -= $item['quantity'];
                $produit->synced = 0;
                $produit->update();
            }
            $mouvIds = array_map(function ($mouv) {
                return $mouv->id;
            }, $mouvementsToCreate);
            // log Audit for mouvements
            \App\Jobs\LogAuditJob::dispatch(
                Auth::id(),
                'create',
                Mouvement::class,
                $mouvIds,
                null,
                $mouvementsToCreate,
                request()->url(),
                request()->method(),
            );

            DB::commit();
            $invoice = Invoice::with(['details.produit', 'client'])->where('invoice_number', $invoiceNumber)->first();
            // log Audit for direct sell
            \App\Jobs\LogAuditJob::dispatch(
                Auth::id(),
                'create',
                Invoice::class,
                $invoice->id,
                null,
                $invoice,
                request()->url(),
                request()->method(),
            );

            $sale->load('details');
            \App\Jobs\LogAuditJob::dispatch(
                Auth::id(),
                'create',
                Sale::class,
                $sale->id,
                null,
                $sale,
                request()->url(),
                request()->method(),
            );
            return response()->json([
                'status' => 201,
                'success' => true,
                'invoice' => $invoice,
            ], 201);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'status' => 500,
                'success' => false,
                'message' => 'Erreur vente directe',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    public function storeProforma(Request $request)
    {
        $request->validate([
            'invoice'       => 'required|string',
            'cart_contents' => 'required|string',
        ]);

        $invoiceData = json_decode($request->input('invoice'), true);
        $cartItems  = json_decode($request->input('cart_contents'), true);
        $user = User::find(Auth::id());
        if (!$user->can('invoices.proforma.create')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        DB::beginTransaction();
        $invoiceNumber = $this->generateUniqueRefs(Invoice::class, 'invoice_number', 'FAC');

        try {

            /** =========================
             * 1. Création de la proforma
             * ========================= */
            $invoice = Invoice::create([
                'saved_code'     => uniqid('invo_'),
                'invoice_number' => $invoiceNumber,
                'date'           => $invoiceData['date'],
                'due_date'       => $invoiceData['due_date'],
                'discount'       => $invoiceData['discount'],
                'other_fees'     => $invoiceData['other_fees'] ?? 0,
                'other_fees_description'     => $invoiceData['other_fees_description'] ?? null,
                'client_id'      => $invoiceData['client_id'],
                'user_id'        => Auth::id(),
                'subtotal'       => $invoiceData['subtotal'],
                'tax'            => $invoiceData['tax'],
                'total'          => $invoiceData['total'],
                'paid'           => $invoiceData['paid'],
                'total_paid'     => $invoiceData['total_paid'],
                'balance'        => $invoiceData['balance'],
                'pay_type'       => $invoiceData['pay_type'],
                'pay_mod'        => $invoiceData['pay_mod'] ?? null,
                'requirement'       => $invoiceData['requirement'] ?? null,
                'delev_add'      => $invoiceData['delev_add'] ?? null,
                'delev_date'     => $invoiceData['delev_date'] ?? null,
                'type'           => 'proforma',
                'synced'         => 0,
            ]);

            /** =========================
             * 2. Invoice details
             * ========================= */
            foreach ($cartItems as $item) {

                $totalPrice = ($item['price'] - $item['discount']) * $item['quantity'];

                InvoiceDetail::create([
                    'saved_code'  => uniqid('inved_'),
                    'invoice_id'  => $invoice->id,
                    'produit_id'  => $item['produit']['id'],
                    'unit'        => $item['produit']['unit'],
                    'quantity'    => $item['quantity'],
                    'unit_price'  => $item['price'],
                    'discount'    => $item['discount'] * $item['quantity'],
                    'total'       => $totalPrice,
                    'synced'      => 0,
                ]);
            }

            DB::commit();
            $invoice = Invoice::with(['details.produit', 'client'])->where('invoice_number', $invoiceNumber)->first();
            // log Audit for proforma creation
            \App\Jobs\LogAuditJob::dispatch(
                Auth::id(),
                'create',
                Invoice::class,
                $invoice->id,
                null,
                $invoice,
                request()->url(),
                request()->method(),
            );
            return response()->json([
                'status' => 201,
                'success' => true,
                'invoice' => $invoice,
            ], 201);
        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status' => 500,
                'success' => false,
                'message' => 'Erreur création proforma',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    public function updateInvoiceProforma(Request $request, $id)
    {
        $request->validate([
            'invoice'       => 'required|string',
            'cart_contents' => 'required|string',
        ]);

        $invoiceData = json_decode($request->input('invoice'), true);
        $cartItems  = json_decode($request->input('cart_contents'), true);
        $invoice = Invoice::where('type', 'proforma')->find($id);

        if (!$invoice) {
            return response()->json([
                'status' => 404,
                'success' => false,
                'message' => 'Proforma non trouvée',
            ], 404);
        }

        $user = User::find(Auth::id());
        if (!$user->can('invoices.proforma.edit')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }
        DB::beginTransaction();

        try {



            /** =========================
             * 1. Update invoice
             * ========================= */
            $newInv =  $invoice->update([
                'date'           => $invoiceData['date'],
                'due_date'       => $invoiceData['due_date'],
                'discount'       => $invoiceData['discount'],
                'other_fees'     => $invoiceData['other_fees'] ?? 0,
                'other_fees_description'     => $invoiceData['other_fees_description'] ?? null,
                'client_id'      => $invoiceData['client_id'],
                'subtotal'       => $invoiceData['subtotal'],
                'tax'            => $invoiceData['tax'],
                'total'          => $invoiceData['total'],
                'total_paid'     => $invoiceData['total_paid'],
                'balance'        => $invoiceData['balance'],
                'pay_type'       => $invoiceData['pay_type'],
                'pay_mod'        => $invoiceData['pay_mod'] ?? null,
                'requirement'       => $invoiceData['requirement'] ?? null,
                'delev_add'      => $invoiceData['delev_add'] ?? null,
                'delev_date'     => $invoiceData['delev_date'] ?? null,
                'updated_at' => now(),
                'synced'         => 0,
            ]);

            /** =========================
             * 2. Reset invoice_details
             * ========================= */
            foreach ($cartItems as $item) {
                $totalPrice = ($item['price'] - $item['discount']) * $item['quantity'];

                InvoiceDetail::updateOrCreate(
                    [
                        'invoice_id' => $invoice->id,
                        'produit_id'  => $item['produit']['id'],
                    ],
                    [
                        'saved_code'  => uniqid('inved_'),
                        'unit'        => $item['produit']['unit'],
                        'quantity'    => $item['quantity'],
                        'unit_price'  => $item['price'],
                        'discount'    => $item['discount'] * $item['quantity'],
                        'total'       => $totalPrice,
                        'synced'      => 0,
                    ]
                );
            }

            DB::commit();
            $invoice = Invoice::with(['details.produit', 'client'])->find($invoice->id);
            // log Audit for proforma update
            \App\Jobs\LogAuditJob::dispatch(
                Auth::id(),
                'update',
                Invoice::class,
                $invoice->id,
                $invoice,
                $newInv,
                request()->url(),
                request()->method(),
            );

            return response()->json([
                'status' => 200,
                'success' => true,
                'invoice' => $invoice,
                'message' => 'Proforma mise à jour avec succès',
            ], 200);
        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status' => 500,
                'success' => false,
                'error'   => $e->getMessage(),
            ], 500);
        }
    }
    public function emptyInvoice()
    {
        $user = User::find(Auth::id());

        if (!$user->can('invoices.empty')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }
        $invoiceNumber = $this->generateUniqueRefs(Invoice::class, 'invoice_number', 'FAC');

        $invoice = Invoice::create([
            'saved_code'     => uniqid('invo_'),
            'invoice_number' => $invoiceNumber,
            'date'           => now(),
            'discount'       => 0,
            'client_id'      => 1,
            'user_id'        => $user->id,
            'subtotal'       => 0,
            'tax'            => 0,
            'total'          => 0,
            'paid'           => 0,
            'total_paid'     => 0,
            'balance'        => 0,
            'pay_type'       => 'credit',
            'type'           => 'empty',
            'synced'         => 0,
        ]);

        $invoice = Invoice::where('invoice_number', $invoiceNumber)->first();
        // log Audit for empty invoice creation
        \App\Jobs\LogAuditJob::dispatch(
            Auth::id(),
            'create',
            Invoice::class,
            $invoice->id,
            null,
            $invoice,
            request()->url(),
            request()->method(),
        );
        return response()->json([
            'status' => 201,
            'success' => true,
            'data' => $invoice,
        ], 201);
    }

    public function copyInvoiceProforma(string $id)
    {
        $oldInvoice = Invoice::with('details')->find($id);
        if (!$oldInvoice) {
            return response()->json([
                'status' => 404,
                'success' => false,
                'message' => 'Proforma non trouvée',
            ], 404);
        }
        DB::beginTransaction();

        try {


            $invoiceNumber = $this->generateUniqueRefs(Invoice::class, 'invoice_number', 'FAC');
            $user = User::find(Auth::id());
            if (!$user->can('invoices.proforma.create')) {
                return response()->json([
                    'status' => 403,
                    'success' => false,
                    'message' => 'Unauthorized',
                ], 403);
            }
            /** =========================
             * 1. Nouvelle proforma
             * ========================= */
            $newInvoice = Invoice::create([
                'saved_code'     => uniqid('invo_'),
                'invoice_number' => $invoiceNumber,
                'date'           => now(),
                'due_date'       => $oldInvoice->due_date,
                'discount'       => $oldInvoice->discount,
                'other_fees'     => $oldInvoice->other_fees ?? 0,
                'other_fees_description'     => $oldInvoice->other_fees_description ?? null,
                'client_id'      => $oldInvoice->client_id,
                'user_id'        => Auth::id(),
                'subtotal'       => $oldInvoice->subtotal,
                'tax'            => $oldInvoice->tax,
                'total'          => $oldInvoice->total,
                'paid'           => 0,
                'total_paid'     => 0,
                'balance'        => $oldInvoice->total,
                'pay_type'       => $oldInvoice->pay_type,
                'pay_mod'        => $oldInvoice->pay_mod,
                'requirement'       => $oldInvoice->requirement,
                'delev_add'      => $oldInvoice->delev_add,
                'delev_date'     => $oldInvoice->delev_date,
                'type'           => 'proforma',
                'synced'         => 0,
            ]);



            /** =========================
             * 2. Copier les détails
             * ========================= */
            foreach ($oldInvoice->details as $detail) {
                InvoiceDetail::create([
                    'saved_code' => uniqid('inved_'),
                    'invoice_id' => $newInvoice->id,
                    'produit_id' => $detail->produit_id,
                    'unit'       => $detail->unit,
                    'quantity'   => $detail->quantity,
                    'unit_price' => $detail->unit_price,
                    'discount'   => $detail->discount,
                    'total'      => $detail->total,
                    'synced'     => 0,
                ]);
            }
            $newInvoice->load('details');

            // log Audit for invoice creation
            \App\Jobs\LogAuditJob::dispatch(
                Auth::id(),
                'create',
                Invoice::class,
                $newInvoice->id,
                null,
                $newInvoice,
                request()->url(),
                request()->method(),
            );

            DB::commit();
            $invoice = Invoice::with(['details.produit', 'client'])->find($newInvoice->id);
            return response()->json([
                'success' => true,
                'invoice'    => $invoice,
                'message' => 'Proforma copiée avec succès',
            ], 201);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    public function destroy(string $id)
    {
        DB::beginTransaction();

        try {
            $user = User::find(Auth::id());
            $invoice = Invoice::where('is_deleted', 0)->find($id);

            if (!$invoice) {
                return response()->json([
                    'status' => 404,
                    'success' => false,
                    'message' => 'Proforma non trouvée ou ne peut pas être supprimée',
                ], 404);
            }
            if ($invoice->type == 'proforma') {
                if (!$user->can('invoices.proforma.delete')) {
                    return response()->json([
                        'status' => 403,
                        'success' => false,
                        'message' => 'Unauthorized',
                    ], 403);
                }
            }

            if (!$user->can('invoices.delete')) {
                return response()->json([
                    'status' => 403,
                    'success' => false,
                    'message' => 'Unauthorized',
                ], 403);
            }
            /** =========================
             * 1. Supprimer les détails
             * ========================= */
            $invDetails =   InvoiceDetail::where('invoice_id', $invoice->id)->get();
            if ($invoice->type == 'direct' || $invoice->type == 'sale') {

                //  create mouvment for each detail
                $mouv = [];
                foreach ($invDetails as $detail) {
                    $produit = Produit::find($detail->produit_id);
                    if (!$produit) continue;
                    $ref = $this->generateUniqueRefs(Mouvement::class, 'ref', 'MOU');
                    $mouv[] = Mouvement::create([
                        'saved_code'     => uniqid('mouv_'),
                        'user_id'        => Auth::id(),
                        'produit_id'     => $detail->produit_id,
                        'type'           => 'in',
                        'quantity'       => $detail->quantity,
                        'unit_price'   => $detail->unit_price,
                        'ref'            => $ref,
                        'old_stock'      => $produit->stock,
                        'new_stock'      => $produit->stock + $detail->quantity,
                        'motif'          => "Annulation commande : N° {$invoice->invoice_number}",
                        'date' => now(),
                        'synced'         => 0,
                    ]);
                    // update product stock
                    $produit->update([
                        'stock' => $produit->stock + $detail->quantity,
                        'synced' => 0,
                    ]);
                }

                // log Audit for movement creation
                $mouvIds = array_map(function ($m) {
                    return $m->id;
                }, $mouv);
                \App\Jobs\LogAuditJob::dispatch(
                    Auth::id(),
                    'create',
                    Mouvement::class,
                    $mouvIds,
                    null,
                    $mouv,
                    request()->url(),
                    request()->method(),
                );

                // delete sale and sale details
                $sale = Sale::where('id', $invoice->sale_id)->first();
                if ($sale) {
                    $saleDetailsQuery = SaleDetail::where('sale_id', $sale->id);
                    $sale->load('details');
                    $saleDetailsQuery->update(['is_deleted' => 1, 'synced' => 0]);
                    \App\Jobs\LogAuditJob::dispatch(
                        $user->id,
                        'delete',
                        Sale::class,
                        $sale->id,
                        $sale,
                        null,
                        request()->url(),
                        request()->method(),
                    );
                    $sale->update(['is_deleted' => 1, 'synced' => 0]);
                }
            }

            if ($invDetails->count() > 0) {
                $invoice->load('details');
                InvoiceDetail::where('invoice_id', $invoice->id)->update(['is_deleted' => 1, 'synced' => 0]);
            }
            \App\Jobs\LogAuditJob::dispatch(
                $user->id,
                'delete',
                Invoice::class,
                $invoice->id,
                $invoice,
                null,
                request()->url(),
                request()->method(),
            );
            $invoice->update(['is_deleted' => 1, 'synced' => 0]);

            DB::commit();

            return response()->json([
                'status' => 200,
                'success' => true,
                'message' => 'Proforma supprimée avec succès',
            ], 200);
        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Impossible de supprimer la proforma',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }
}
