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
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    use ApiAppUtilityTrait;
    public function __construct()
    {
        // dispatch data synchronization job for Sale table
        if (strpos(request()->url(), env('LOCAL_PORT'))) {
            $this->synchSalesAndInvoices();
        }
        \App\Jobs\LogAuditJob::dispatch(
            Auth::id(),
            'access',
            Sale::class,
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
        if (!$user->can('orders.view')) {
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
            $userId = request()->query('user_id', null);
            $clientId = request()->query('client_id', null);
            $getPending = request()->query('getPending', null);
            $saleCount = Sale::where('is_deleted', 0)->count();
            $pendingOrdersCount = Sale::where('is_deleted', 0)->where("status", 'pending')->count();
            $isAll = request()->query('isAll', 0);
            $totalRevenu = Sale::where('is_deleted', 0)->sum('paid');
            if ($isAll == 1) {
                $sales = Sale::where('is_deleted', 0)->orderByDesc('id')->get();
                return response()->json([
                    'status' => 200,
                    'data' => $sales,
                    'total_data' => $saleCount,
                    'total_revenu' => $totalRevenu,
                    'search_result_count' => $saleCount,
                ]);
            }

            if ($dateR == null && $query == null && $getPending == null) {
                $salesQuery = Sale::where('is_deleted', 0)
                    ->when(($userId != null), function ($query) use ($userId) {
                        return $query->where('user_id', $userId);
                    })->when(($clientId != null), function ($query) use ($clientId) {
                        return $query->where('client_id', $clientId);
                    })->orderByDesc('id');
                $searchResultCount = $salesQuery->count();
                $sales = $salesQuery->paginate($rowPerPage);
                $totalRevenu = $salesQuery->sum('paid');
            } else if ($dateR == null && $query == null && $getPending != null) {
                $salesQuery = Sale::where('is_deleted', 0)->where('status', 'pending')
                    ->when(($userId != null), function ($query) use ($userId) {
                        return $query->where('user_id', $userId);
                    })->when(($clientId != null), function ($query) use ($clientId) {
                        return $query->where('client_id', $clientId);
                    })->orderByDesc('id');
                $searchResultCount = $salesQuery->count();
                $sales = $salesQuery->paginate($rowPerPage);
                $totalRevenu = $salesQuery->sum('paid');
            } else if ($dateR != null && $query == null) {
                $salesQuery = Sale::where('is_deleted', 0)
                    ->when(($getPending != null && $getPending == 1), function ($query) {
                        return $query->where('status', "pending");
                    })->when(($userId != null), function ($query) use ($userId) {
                        return $query->where('user_id', $userId);
                    })->when(($clientId != null), function ($query) use ($clientId) {
                        return $query->where('client_id', $clientId);
                    })
                    ->whereBetween('date', [$dateR['start_date'], $dateR['end_date']])
                    ->orderByDesc('id');
                $searchResultCount = $salesQuery->count();
                $sales = $salesQuery->paginate($rowPerPage);
                $totalRevenu = $salesQuery->sum('paid');
            } else if ($dateR == null && $query != null) {
                $salesQuery = Sale::where('is_deleted', 0)
                    ->when(($getPending != null && $getPending == 1), function ($query) {
                        return $query->where('status', "pending");
                    })->when(($userId != null), function ($query) use ($userId) {
                        return $query->where('user_id', $userId);
                    })->when(($clientId != null), function ($query) use ($clientId) {
                        return $query->where('client_id', $clientId);
                    })
                    ->where(function ($q) use ($query) {
                        $q->where('ref', 'like', "%$query%")
                            ->orWhereHas('client', function ($q2) use ($query) {
                                $q2->where('name', 'like', "%$query%");
                            });
                    })
                    ->orderByDesc('id');

                $searchResultCount = $salesQuery->count();
                $sales = $salesQuery->paginate($rowPerPage);
                $totalRevenu = $salesQuery->sum('paid');
            } else {
                $salesQuery = Sale::where('is_deleted', 0)
                    ->when(($getPending != null && $getPending == 1), function ($query) {
                        return $query->where('status', "pending");
                    })->when(($userId != null), function ($query) use ($userId) {
                        return $query->where('user_id', $userId);
                    })->when(($clientId != null), function ($query) use ($clientId) {
                        return $query->where('client_id', $clientId);
                    })
                    ->whereBetween('date', [$dateR['start_date'], $dateR['end_date']])
                    ->where(function ($q) use ($query) {
                        $q->where('ref', 'like', "%$query%")
                            ->orWhereHas('client', function ($q2) use ($query) {
                                $q2->where('name', 'like', "%$query%");
                            });
                    })
                    ->orderByDesc('id');

                $searchResultCount = $salesQuery->count();
                $sales = $salesQuery->paginate($rowPerPage);
                $totalRevenu = $salesQuery->sum('paid');
            }


            $sales->load('client');
            return response()->json([
                'status' => 200,
                'data' => $sales,
                'total_data' => $saleCount,
                'total_revenu' => $totalRevenu,
                'search_result_count' => $searchResultCount,
                'pending_orders_count' => $pendingOrdersCount,
                'date_range' => $dateR
            ]);
        } catch (\Exception $e) {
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
        if (!$user->can('orders.export') && !$user->can('data.export')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        try {
            $dateR = $this->getDateRange($request);
            $query = request()->query('query', null);
            $userId = request()->query('user_id', null);
            $clientId = request()->query('client_id', null);
            $getPending = request()->query('getPending', null);
            if ($dateR == null && $query == null && $getPending == null) {
                $sales = Sale::where('is_deleted', 0)
                    ->when(($userId != null), function ($query) use ($userId) {
                        return $query->where('user_id', $userId);
                    })->when(($clientId != null), function ($query) use ($clientId) {
                        return $query->where('client_id', $clientId);
                    })->orderByDesc('id')->get();
            } else if ($dateR == null && $query == null && $getPending != null) {
                $sales = Sale::where('is_deleted', 0)->where('status', 'pending')
                    ->when(($userId != null), function ($query) use ($userId) {
                        return $query->where('user_id', $userId);
                    })->when(($clientId != null), function ($query) use ($clientId) {
                        return $query->where('client_id', $clientId);
                    })->orderByDesc('id')->get();
            } else if ($dateR != null && $query == null) {
                $sales = Sale::where('is_deleted', 0)
                    ->when(($getPending != null && $getPending == 1), function ($query) {
                        return $query->where('status', "pending");
                    })->when(($userId != null), function ($query) use ($userId) {
                        return $query->where('user_id', $userId);
                    })->when(($clientId != null), function ($query) use ($clientId) {
                        return $query->where('client_id', $clientId);
                    })
                    ->whereBetween('date', [$dateR['start_date'], $dateR['end_date']])
                    ->orderByDesc('id')->get();
            } else if ($dateR == null && $query != null) {
                $sales = Sale::where('is_deleted', 0)
                    ->when(($getPending != null && $getPending == 1), function ($query) {
                        return $query->where('status', "pending");
                    })->when(($userId != null), function ($query) use ($userId) {
                        return $query->where('user_id', $userId);
                    })->when(($clientId != null), function ($query) use ($clientId) {
                        return $query->where('client_id', $clientId);
                    })
                    ->where(function ($q) use ($query) {
                        $q->where('ref', 'like', "%$query%")
                            ->orWhereHas('client', function ($q2) use ($query) {
                                $q2->where('name', 'like', "%$query%");
                            });
                    })
                    ->orderByDesc('id')->get();
            } else {
                $sales = Sale::where('is_deleted', 0)
                    ->when(($getPending != null && $getPending == 1), function ($query) {
                        return $query->where('status', "pending");
                    })->when(($userId != null), function ($query) use ($userId) {
                        return $query->where('user_id', $userId);
                    })->when(($clientId != null), function ($query) use ($clientId) {
                        return $query->where('client_id', $clientId);
                    })
                    ->whereBetween('date', [$dateR['start_date'], $dateR['end_date']])
                    ->where(function ($q) use ($query) {
                        $q->where('ref', 'like', "%$query%")
                            ->orWhereHas('client', function ($q2) use ($query) {
                                $q2->where('name', 'like', "%$query%");
                            });
                    })
                    ->orderByDesc('id')->get();
            }
            $sales->load(['client', 'details.produit', 'user']);
            return response()->json([
                'status' => 200,
                'data' => $sales,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status' => 500,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function show(int $id)
    {
        $sale = Sale::where('is_deleted', 0)->with(['user', 'client', 'details.produit'])->where('id', $id)->first();

        if (!$sale) {
            return response()->json(['status' => 404], 404);
        }

        return response()->json([
            'status' => 200,
            'data' => $sale,
        ]);
    }
    public function getByRef(string $ref)
    {
        $sale = Sale::where('is_deleted', 0)->where('ref', $ref)->first();

        return response()->json([
            'status' => 200,
            'data' => $sale,
        ]);
    }


    public function store(Request $request)
    {
        $user = User::find(Auth::id());
        if (!$user->can('orders.create')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        DB::beginTransaction();
        $validator = Validator::make($request->all(), [
            'date'         => 'required|date',
            'due_date'     => 'nullable|date',
            'client_id'    => 'required|integer|exists:clients,id',
            'user_id'      => 'required|integer|exists:users,id',
            'discount'     => 'nullable|numeric',
            'other_fees'     => 'nullable|numeric',
            'other_fees_description' => 'nullable|string',
            'status'       => 'required|string',
            'pay_type'     => 'required|string',
            'pay_status'   => 'required|string',
            'subtotal'     => 'required|numeric',
            'tax'          => 'required|numeric',
            'total_amount' => 'required|numeric',
            'paid'         => 'required|numeric',
            'balance'      => 'required|numeric',
            'cart_content'        => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 422,
                'errors' => $validator->errors(),
            ], 422);
        }
        $items = json_decode($request->cart_content, true);
        $request->merge(['items' => $items]);
        $invoice_number = $this->generateUniqueRefs(Invoice::class, 'invoice_number', 'FAC');
        $ref = $this->generateUniqueRefs(Sale::class, 'ref', 'VEN');

        try {
            //  CREATE SALE
            $sale = Sale::create([
                'saved_code'   => uniqid('sal_'),
                'client_id'    => $request->client_id,
                'date'         => $request->date,
                'due_date'     => $request->due_date,
                'discount'     => $request->discount,
                'other_fees'     => $request->other_fees,
                'other_fees_description'     => $request->other_fees_description,
                'subtotal'     => $request->subtotal,
                'tax'          => $request->tax,
                'total_amount' => $request->total_amount,
                'pay_type'     => $request->pay_type,
                'pay_status'   => $request->pay_status,
                'status'       => $request->status,
                'ref'          => $ref,
                'paid'         => $request->paid,
                'balance'      => $request->balance,
                'user_id'      => $request->user_id,
                'synced'       => 0,
            ]);

            // INVOICE
            $invoice = Invoice::create([
                'saved_code'   => uniqid('invo_'),
                'sale_id'   => $sale->id,
                'client_id' => $sale->client_id,
                'user_id'   => $request->user_id,
                'invoice_number' => $invoice_number,
                'date'      => $sale->date,
                'due_date'  => $sale->due_date,
                'discount'  => $sale->discount,
                'other_fees'     => $request->other_fees ?? 0,
                'other_fees_description'     => $request->other_fees_description ?? null,
                'subtotal'  => $sale->subtotal,
                'tax'       => $sale->tax,
                'total'     => $sale->total_amount,
                'paid'      => $sale->paid,
                'total_paid' => $sale->paid,
                'balance'   => $sale->balance,
                'pay_type'  => $sale->pay_type,
                'type'      => 'sale',
                'synced'    => 0,
            ]);

            // SALE DETAILS + MOUVEMENTS
            $mouv = [];
            foreach ($request->items as $item) {
                $produit = Produit::find($item['produit']['id']);
                if (!$produit) continue; // skip if product not found;
                if ($produit->stock < $item['quantity']) {
                    DB::rollBack();
                    return response()->json([
                        'status' => 422,
                        'message' => "Stock insuffisant pour le produit {$produit->name}.",
                    ], 422);
                }
                $prodId = $item['produit']['id'];
                $prodUnit = $item['produit']['unit'];
                $detail = SaleDetail::create([
                    'saved_code'   => uniqid('sald_'),
                    'sale_id'     => $sale->id,
                    'produit_id'  => $prodId,
                    'unit'        => $prodUnit,
                    'quantity'    => $item['quantity'],
                    'unit_price'  => $item['price'],
                    'discount'    => $item['discount'] * $item['quantity'],
                    'total_price' => ($item['price'] - $item['discount']) * $item['quantity'],
                    'synced'      => 0,
                ]);
                $mouvRef = $this->generateUniqueRefs(Mouvement::class, 'ref', 'MOU');
                $mouv[] =  Mouvement::create([
                    'saved_code'   => uniqid('mouv_'),
                    'produit_id'     => $prodId,
                    'type'           => 'out',
                    'ref'            => $mouvRef,
                    'unit'          => $prodUnit,
                    'unit_price'   => $item['produit']['price'],
                    'quantity'       => $item['quantity'],
                    'old_stock'      => $produit->stock,
                    'new_stock'      => $produit->stock - $item['quantity'],
                    'motif'          => "Vente : Commande N° {$sale->ref}",
                    'date' => $sale->date,
                    'user_id'        => $request->user_id,
                    'synced'         => 0,
                ]);
                $produit->stock -= $item['quantity'];
                $produit->synced = 0;
                $produit->update();

                // INVOICE DETAILS
                InvoiceDetail::create([
                    'saved_code'   => uniqid('invod_'),
                    'invoice_id' => $invoice->id,
                    'produit_id' => $prodId,
                    'unit'       => $prodUnit,
                    'quantity'   => $item['quantity'],
                    'unit_price' => $item['price'],
                    'discount'   => $item['discount'] * $item['quantity'],
                    'total'      => $detail->total_price,
                    'synced'     => 0,
                ]);
            }

            $mouvIds = array_map(function ($m) {
                return $m->id;
            }, $mouv);
            // log Audit for movement creation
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
            $sale->load('details');
            // log Audit for sale creation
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

            DB::commit();
            $invoice = Invoice::with(['details.produit', 'client'])->where('invoice_number', $invoice_number)->first();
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

            return response()->json([
                'status' => 201,
                'message' => 'Vente créée avec succès',
                'invoice' => $invoice,
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status' => 500,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function updateStatus(Request $request, string $id)
    {
        $user = User::find(Auth::id());
        if (!$user->can('orders.edit')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        if ($request->status === 'cancelled') {
            return $this->destroy($id);
        }

        DB::beginTransaction();

        try {
            $sale = Sale::where('is_deleted', 0)->find($id);
            if (!$sale) {
                return response()->json(['status' => 404, 'message' => 'Commande non trouvée'], 404);
            }
            $oldStatus = $sale->status;

            $sale->update([
                'status' => $request->status,
                'synced' => 0,
            ]);
            $newStatus = $request->status;
            // log Audit
            \App\Jobs\LogAuditJob::dispatch(
                Auth::id(),
                'update',
                Sale::class,
                $sale->id,
                ['status' => $oldStatus],
                ['status' => $newStatus],
                request()->url(),
                request()->method(),
            );
            DB::commit();

            return response()->json([
                'status' => 200,
                'message' => 'Statut mis à jour',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function assignClient(Request $request, string $id)
    {
        $user = User::find(Auth::id());
        if (!$user->can('orders.edit')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $sale = Sale::where('is_deleted', 0)->find($id);
        if (!$sale) {
            return response()->json(['status' => 404, 'message' => 'Commande non trouvée'], 404);
        }

        $newSale = $sale->update([
            'client_id' => $request->client_id,
            'synced' => 0,
        ]);
        // log Audit
        $sale->load('client');
        \App\Jobs\LogAuditJob::dispatch(
            Auth::id(),
            'update',
            Sale::class,
            $sale->id,
            $sale,
            $newSale,
            request()->url(),
            request()->method(),
        );



        return response()->json([
            'status' => 200,
            'message' => 'Client assigné avec succès',
        ]);
    }

    // delete sale
    public function destroy($id)
    {
        $user = User::find(Auth::id());
        if (!$user->can('orders.cancel')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        DB::beginTransaction();

        try {
            $sale = Sale::where('is_deleted', 0)->find($id);
            if (!$sale) {
                return response()->json(['status' => 404, 'message' => 'Commande non trouvée'], 404);
            }
            // log Audit
            $sale->load('details');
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


            $invoice = Invoice::where('sale_id', $sale->id)->first();
            if ($invoice) {
                $invDetailsQuery = InvoiceDetail::where('invoice_id', $invoice->id);
                $invDetailsQuery->update(['is_deleted' => 1, 'synced' => 0]);
                $invoice->load('details');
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
            }

            $mouv = [];
            foreach ($sale->details as $detail) {
                $mouvRef = $this->generateUniqueRefs(Mouvement::class, 'ref', 'MOU');
                $produit = Produit::find($detail->produit_id);
                if (!$produit) {
                    continue; // skip if product not found
                }
                $mouv[] = Mouvement::create([
                    'saved_code'   => uniqid('mouv_'),
                    'produit_id' => $detail->produit_id,
                    'unit' => $detail->unit,
                    'type' => 'in',
                    'ref' => $mouvRef,
                    'quantity' => $detail->quantity,
                    'old_stock' => $produit->stock,
                    'new_stock' => $produit->stock + $detail->quantity,
                    'unit_price' => $detail->unit_price,
                    'motif' => "Suppression commande {$sale->ref}",
                    'date' => now(),
                    'user_id' => Auth::id(),
                    'synced' => 0,
                ]);
                $produit->stock += $detail->quantity;
                $produit->synced = 0;
                $produit->update();
            }
            $sale->update(['is_deleted' => 1, 'synced' => 0]);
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

            DB::commit();

            return response()->json([
                'status' => 200,
                'message' => 'Commande supprimée avec succès',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
