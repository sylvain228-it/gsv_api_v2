<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\LogAuditJob;
use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\Mouvement;
use App\Models\Produit;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\User;
use App\Traits\ApiAppUtilityTrait;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class OrderController extends Controller
{
    use ApiAppUtilityTrait;

    public function index(Request $request)
    {
        $user = User::find(Auth::id());
        if (! $user->can('orders.view')) {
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
            $pendingOrdersCount = Sale::where('is_deleted', 0)->where('status', 'pending')->count();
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
            } elseif ($dateR == null && $query == null && $getPending != null) {
                $salesQuery = Sale::where('is_deleted', 0)->where('status', 'pending')
                    ->when(($userId != null), function ($query) use ($userId) {
                        return $query->where('user_id', $userId);
                    })->when(($clientId != null), function ($query) use ($clientId) {
                        return $query->where('client_id', $clientId);
                    })->orderByDesc('id');
                $searchResultCount = $salesQuery->count();
                $sales = $salesQuery->paginate($rowPerPage);
                $totalRevenu = $salesQuery->sum('paid');
            } elseif ($dateR != null && $query == null) {
                $salesQuery = Sale::where('is_deleted', 0)
                    ->when(($getPending != null && $getPending == 1), function ($query) {
                        return $query->where('status', 'pending');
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
            } elseif ($dateR == null && $query != null) {
                $salesQuery = Sale::where('is_deleted', 0)
                    ->when(($getPending != null && $getPending == 1), function ($query) {
                        return $query->where('status', 'pending');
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
                        return $query->where('status', 'pending');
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
                'date_range' => $dateR,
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
        if (! $user->can('orders.export') && ! $user->can('data.export')) {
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
            } elseif ($dateR == null && $query == null && $getPending != null) {
                $sales = Sale::where('is_deleted', 0)->where('status', 'pending')
                    ->when(($userId != null), function ($query) use ($userId) {
                        return $query->where('user_id', $userId);
                    })->when(($clientId != null), function ($query) use ($clientId) {
                        return $query->where('client_id', $clientId);
                    })->orderByDesc('id')->get();
            } elseif ($dateR != null && $query == null) {
                $sales = Sale::where('is_deleted', 0)
                    ->when(($getPending != null && $getPending == 1), function ($query) {
                        return $query->where('status', 'pending');
                    })->when(($userId != null), function ($query) use ($userId) {
                        return $query->where('user_id', $userId);
                    })->when(($clientId != null), function ($query) use ($clientId) {
                        return $query->where('client_id', $clientId);
                    })
                    ->whereBetween('date', [$dateR['start_date'], $dateR['end_date']])
                    ->orderByDesc('id')->get();
            } elseif ($dateR == null && $query != null) {
                $sales = Sale::where('is_deleted', 0)
                    ->when(($getPending != null && $getPending == 1), function ($query) {
                        return $query->where('status', 'pending');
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
                        return $query->where('status', 'pending');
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

        if (! $sale) {
            return response()->json(['status' => 404], 404);
        }

        return response()->json([
            'status' => 200,
            'data' => $sale,
        ]);
    }

    public function getByRef(string $ref)
    {
        $user = User::find(Auth::id());
        if (! $user || ! $user->can('orders.view')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $sale = Sale::where('is_deleted', 0)->where('ref', $ref)->first();

        return response()->json([
            'status' => 200,
            'data' => $sale,
        ]);
    }

    public function store(Request $request)
    {
        $user = User::find(Auth::id());
        if (! $user->can('orders.create')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'date' => 'required|date',
            'due_date' => 'nullable|date',
            'client_id' => 'required|integer|exists:clients,id',
            'discount' => 'nullable|numeric',
            'other_fees' => 'nullable|numeric',
            'other_fees_description' => 'nullable|string',
            'status' => 'required|string',
            'pay_type' => 'required|string',
            'pay_status' => 'required|string',
            'subtotal' => 'required|numeric',
            'tax' => 'required|numeric',
            'total_amount' => 'required|numeric',
            'paid' => 'required|numeric',
            'balance' => 'required|numeric',
            'cart_content' => 'required|string',
            // Clé d'idempotence optionnelle générée par le client (retry après
            // timeout réseau) : évite de dupliquer la vente, la facture, les
            // lignes et la sortie de stock associées.
            'saved_code' => 'nullable|string|max:191',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 422,
                'errors' => $validator->errors(),
            ], 422);
        }

        $clientSavedCode = $request->input('saved_code');
        if ($clientSavedCode) {
            $existingSale = Sale::where('saved_code', $clientSavedCode)->first();
            if ($existingSale) {
                $invoice = Invoice::with(['details.produit', 'client', 'sale'])->where('sale_id', $existingSale->id)->first();
                $stockUpdates = SaleDetail::where('sale_id', $existingSale->id)->with('produit')
                    ->get()
                    ->map(fn ($d) => ['produit_id' => $d->produit_id, 'new_stock' => $d->produit->stock ?? 0])
                    ->values();

                return response()->json([
                    'status' => 201,
                    'message' => 'Vente créée avec succès',
                    'invoice' => $invoice,
                    'stock_updates' => $stockUpdates,
                ], 201);
            }
        }

        $items = json_decode($request->cart_content, true);
        $request->merge(['items' => $items]);
        $authUserId = Auth::id();

        try {
            $result = DB::transaction(function () use ($request, $authUserId, $clientSavedCode) {
                $invoice_number = $this->generateUniqueRefs(Invoice::class, 'invoice_number', 'FAC');
                $ref = $this->generateUniqueRefs(Sale::class, 'ref', 'VEN');

                $sale = Sale::create([
                    'saved_code' => $clientSavedCode ?: uniqid('sal_'),
                    'client_id' => $request->client_id,
                    'date' => $request->date,
                    'due_date' => $request->due_date,
                    'discount' => $request->discount,
                    'other_fees' => $request->other_fees,
                    'other_fees_description' => $request->other_fees_description,
                    'subtotal' => $request->subtotal,
                    'tax' => $request->tax,
                    'total_amount' => $request->total_amount,
                    'pay_type' => $request->pay_type,
                    'pay_status' => $request->pay_status,
                    'status' => $request->status,
                    'ref' => $ref,
                    'paid' => $request->paid,
                    'balance' => $request->balance,
                    'user_id' => $authUserId,
                    'synced' => 0,
                ]);

                $invoice = Invoice::create([
                    'saved_code' => uniqid('invo_'),
                    'sale_id' => $sale->id,
                    'client_id' => $sale->client_id,
                    'user_id' => $authUserId,
                    'invoice_number' => $invoice_number,
                    'date' => $sale->date,
                    'due_date' => $sale->due_date,
                    'discount' => $sale->discount,
                    'other_fees' => $request->other_fees ?? 0,
                    'other_fees_description' => $request->other_fees_description ?? null,
                    'subtotal' => $sale->subtotal,
                    'tax' => $sale->tax,
                    'total' => $sale->total_amount,
                    'paid' => $sale->paid,
                    'total_paid' => $sale->paid,
                    'balance' => $sale->balance,
                    'pay_type' => $sale->pay_type,
                    'type' => 'sale',
                    'synced' => 0,
                ]);

                $mouv = [];
                $stockUpdates = [];
                foreach ($request->items as $item) {
                    $produit = Produit::where('id', $item['produit']['id'])->lockForUpdate()->first();
                    if (! $produit) {
                        continue;
                    }
                    if ($produit->stock < $item['quantity']) {
                        throw new HttpResponseException(response()->json([
                            'status' => 422,
                            'message' => "Stock insuffisant pour le produit {$produit->name}.",
                        ], 422));
                    }
                    $prodId = $item['produit']['id'];
                    $prodUnit = $item['produit']['unit'];
                    $detail = SaleDetail::create([
                        'saved_code' => uniqid('sald_'),
                        'sale_id' => $sale->id,
                        'produit_id' => $prodId,
                        'unit' => $prodUnit,
                        'quantity' => $item['quantity'],
                        'unit_price' => $item['price'],
                        'discount' => $item['discount'] * $item['quantity'],
                        'total_price' => ($item['price'] - $item['discount']) * $item['quantity'],
                        'synced' => 0,
                    ]);
                    $mouvRef = $this->generateUniqueRefs(Mouvement::class, 'ref', 'MOU');
                    $oldStock = $produit->stock;
                    $newStock = $this->updateProductStock($prodId, 'out', $item['quantity']);
                    $mouv[] = Mouvement::create([
                        'saved_code' => uniqid('mouv_'),
                        'produit_id' => $prodId,
                        'type' => 'out',
                        'ref' => $mouvRef,
                        'unit' => $prodUnit,
                        'unit_price' => $item['produit']['price'],
                        'quantity' => $item['quantity'],
                        'old_stock' => $oldStock,
                        'new_stock' => $newStock,
                        'motif' => "Vente : Commande N° {$sale->ref}",
                        'date' => $sale->date,
                        'user_id' => $authUserId,
                        'synced' => 0,
                    ]);
                    $stockUpdates[] = ['produit_id' => $prodId, 'new_stock' => $newStock];

                    InvoiceDetail::create([
                        'saved_code' => uniqid('invod_'),
                        'invoice_id' => $invoice->id,
                        'produit_id' => $prodId,
                        'unit' => $prodUnit,
                        'quantity' => $item['quantity'],
                        'unit_price' => $item['price'],
                        'discount' => $item['discount'] * $item['quantity'],
                        'total' => $detail->total_price,
                        'synced' => 0,
                    ]);
                }

                return [
                    'invoice_number' => $invoice_number,
                    'sale' => $sale,
                    'mouv' => $mouv,
                    'stockUpdates' => $stockUpdates,
                ];
            });

            $mouvIds = array_map(fn ($m) => $m->id, $result['mouv']);
            LogAuditJob::dispatch(
                Auth::id(),
                'create',
                Mouvement::class,
                $mouvIds,
                null,
                $result['mouv'],
                request()->url(),
                request()->method(),
            );
            $result['sale']->load('details');
            LogAuditJob::dispatch(
                Auth::id(),
                'create',
                Sale::class,
                $result['sale']->id,
                null,
                $result['sale'],
                request()->url(),
                request()->method(),
            );

            $invoice = Invoice::with(['details.produit', 'client', 'sale'])->where('invoice_number', $result['invoice_number'])->first();
            LogAuditJob::dispatch(
                Auth::id(),
                'create',
                Invoice::class,
                $invoice->id,
                null,
                $invoice,
                request()->url(),
                request()->method(),
            );

            $this->synchSalesAndInvoices();

            return response()->json([
                'status' => 201,
                'message' => 'Vente créée avec succès',
                'invoice' => $invoice,
                'stock_updates' => $result['stockUpdates'],
            ], 201);
        } catch (HttpResponseException $e) {
            throw $e;
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function updateStatus(Request $request, string $id)
    {
        $user = User::find(Auth::id());
        if (! $user->can('orders.edit')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'status' => 'required|string',
            'base_version' => 'nullable|integer|min:1',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => 422,
                'errors' => $validator->errors(),
            ], 422);
        }

        $sale = Sale::where('is_deleted', 0)->find($id);
        if (! $sale) {
            return response()->json(['status' => 404, 'message' => 'Commande non trouvée'], 404);
        }

        $baseVersion = $request->input('base_version');
        if ($baseVersion !== null && (int) $baseVersion !== (int) $sale->version) {
            return response()->json([
                'status' => 409,
                'code' => 'version_conflict',
                'message' => 'Cette commande a été modifiée entre-temps.',
                'server_data' => $sale,
            ], 409);
        }

        if ($request->status === 'cancelled') {
            return $this->destroy($id);
        }

        try {
            $auditData = DB::transaction(function () use ($sale, $request) {
                $oldStatus = $sale->status;
                $sale->update([
                    'status' => $request->status,
                    'version' => $sale->version + 1,
                    'synced' => 0,
                ]);

                return [
                    'oldStatus' => $oldStatus,
                    'newStatus' => $request->status,
                    'saleId' => $sale->id,
                ];
            });

            LogAuditJob::dispatch(
                Auth::id(),
                'update',
                Sale::class,
                $auditData['saleId'],
                ['status' => $auditData['oldStatus']],
                ['status' => $auditData['newStatus']],
                request()->url(),
                request()->method(),
            );
            $this->synchSalesAndInvoices();

            return response()->json([
                'status' => 200,
                'message' => 'Statut mis à jour',
                'sale' => $sale->fresh(),
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function assignClient(Request $request, string $id)
    {
        $user = User::find(Auth::id());
        if (! $user->can('orders.edit')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $sale = Sale::where('is_deleted', 0)->find($id);
        if (! $sale) {
            return response()->json(['status' => 404, 'message' => 'Commande non trouvée'], 404);
        }

        $validator = Validator::make($request->all(), [
            'client_id' => 'required|integer|exists:clients,id',
            'base_version' => 'nullable|integer|min:1',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => 422,
                'errors' => $validator->errors(),
            ], 422);
        }

        $baseVersion = $request->input('base_version');
        if ($baseVersion !== null && (int) $baseVersion !== (int) $sale->version) {
            return response()->json([
                'status' => 409,
                'code' => 'version_conflict',
                'message' => 'Cette commande a été modifiée entre-temps.',
                'server_data' => $sale,
            ], 409);
        }

        try {
            $oldSaleForAudit = $sale->replicate();
            DB::transaction(function () use ($sale, $request) {
                $sale->update([
                    'client_id' => $request->client_id,
                    'version' => $sale->version + 1,
                    'synced' => 0,
                ]);
            });
            $sale->load('client');
            // log Audit
            LogAuditJob::dispatch(
                Auth::id(),
                'update',
                Sale::class,
                $sale->id,
                $oldSaleForAudit,
                $sale,
                request()->url(),
                request()->method(),
            );

            return response()->json([
                'status' => 200,
                'message' => 'Client assigné avec succès',
                'sale' => $sale->fresh(),
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // delete sale
    public function destroy($id)
    {
        $user = User::find(Auth::id());
        if (! $user->can('orders.cancel')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $sale = Sale::where('is_deleted', 0)->find($id);
        if (! $sale) {
            return response()->json(['status' => 404, 'message' => 'Commande non trouvée'], 404);
        }

        $sale->load('details');
        $saleForAudit = $sale->replicate();
        $saleForAudit->setRelations($sale->getRelations());

        try {
            $auditData = DB::transaction(function () use ($sale) {
                $invoiceForAudit = null;
                $invoice = Invoice::where('sale_id', $sale->id)->first();
                if ($invoice) {
                    $invoice->load('details');
                    $invoiceForAudit = $invoice->replicate();
                    $invoiceForAudit->setRelations($invoice->getRelations());
                    InvoiceDetail::where('invoice_id', $invoice->id)->update(['is_deleted' => 1, 'synced' => 0]);
                    $invoice->update(['is_deleted' => 1, 'synced' => 0]);
                }

                $mouv = [];
                $stockUpdates = [];
                foreach ($sale->details as $detail) {
                    $mouvRef = $this->generateUniqueRefs(Mouvement::class, 'ref', 'MOU');
                    $produit = Produit::where('id', $detail->produit_id)->lockForUpdate()->first();
                    if (! $produit) {
                        continue;
                    }
                    $oldStock = $produit->stock;
                    $newStock = $this->updateProductStock($detail->produit_id, 'in', $detail->quantity);
                    $mouv[] = Mouvement::create([
                        'saved_code' => uniqid('mouv_'),
                        'produit_id' => $detail->produit_id,
                        'unit' => $detail->unit,
                        'type' => 'in',
                        'ref' => $mouvRef,
                        'quantity' => $detail->quantity,
                        'old_stock' => $oldStock,
                        'new_stock' => $newStock,
                        'unit_price' => $detail->unit_price,
                        'motif' => "Suppression commande {$sale->ref}",
                        'date' => now(),
                        'user_id' => Auth::id(),
                        'synced' => 0,
                    ]);
                    $stockUpdates[] = ['produit_id' => $detail->produit_id, 'new_stock' => $newStock];
                }

                $sale->update(['is_deleted' => 1, 'synced' => 0]);

                return [
                    'invoiceForAudit' => $invoiceForAudit,
                    'mouv' => $mouv,
                    'stockUpdates' => $stockUpdates,
                ];
            });

            LogAuditJob::dispatch(
                $user->id,
                'delete',
                Sale::class,
                $saleForAudit->id,
                $saleForAudit,
                null,
                request()->url(),
                request()->method(),
            );

            if ($auditData['invoiceForAudit']) {
                LogAuditJob::dispatch(
                    $user->id,
                    'delete',
                    Invoice::class,
                    $auditData['invoiceForAudit']->id,
                    $auditData['invoiceForAudit'],
                    null,
                    request()->url(),
                    request()->method(),
                );
            }

            if ($auditData['mouv'] !== []) {
                $mouvIds = array_map(fn ($m) => $m->id, $auditData['mouv']);
                LogAuditJob::dispatch(
                    Auth::id(),
                    'create',
                    Mouvement::class,
                    $mouvIds,
                    null,
                    $auditData['mouv'],
                    request()->url(),
                    request()->method(),
                );
            }

            $this->synchSalesAndInvoices();

            return response()->json([
                'status' => 200,
                'message' => 'Commande supprimée avec succès',
                'stock_updates' => $auditData['stockUpdates'],
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
