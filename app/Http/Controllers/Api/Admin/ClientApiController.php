<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\LogAuditJob;
use App\Models\Client;
use App\Models\User;
use App\Traits\ApiAppUtilityTrait;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class ClientApiController extends Controller
{
    use ApiAppUtilityTrait;

    public function index()
    {
        $user = User::find(Auth::id());
        if (! $user->can('clients.view')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }
        $rowPerPage = request()->query('rowPerPage', 20);
        $query = request()->query('query', null);
        $clientType = request()->query('client_type', null);
        $clientCount = Client::count();
        $isAll = request()->query('isAll', 0);
        try {
            if ($isAll == 1) {
                $clients = Client::where('is_deleted', 0)->orderBy('name', 'ASC')->get();

                return response()->json([
                    'status' => 200,
                    'data' => $clients,
                    'total_data' => $clientCount,
                    'search_result_count' => $clientCount,
                    'message' => 'Liste des clients récupérée avec succès.',
                ]);
            }
            $searchResultCount = $clientCount;
            if ($clientType == null && $query == null) {
                $clients = Client::where('is_deleted', 0)->orderBy('name', 'ASC')->paginate($rowPerPage);
            } elseif ($clientType != null && $query == null) {
                $clientQuery = Client::where('is_deleted', 0)->where('type', $clientType)->orderBy('name', 'ASC');
                $clients = $clientQuery->paginate($rowPerPage);
                $searchResultCount = $clientQuery->count();
            } elseif ($clientType == null && $query != null) {
                $clientQuery = Client::where('is_deleted', 0)
                    ->where(function ($q) use ($query) {
                        $q->where('name', 'LIKE', "%$query%")
                            ->orWhere('phone', 'LIKE', "%$query%")
                            ->orWhere('email', 'LIKE', "%$query%");
                    })
                    ->orderBy('name', 'ASC');
                $searchResultCount = $clientQuery->count();
                $clients = $clientQuery->paginate($rowPerPage);
            } else {
                $clientQuery = Client::where('is_deleted', 0)
                    ->where('type', $clientType)
                    ->where(function ($q) use ($query) {
                        $q->where('name', 'LIKE', "%$query%")
                            ->orWhere('phone', 'LIKE', "%$query%")
                            ->orWhere('email', 'LIKE', "%$query%");
                    })
                    ->orderBy('name', 'ASC');

                $clients = $clientQuery->paginate($rowPerPage);
                $searchResultCount = $clientQuery->count();
            }

            return response()->json([
                'status' => 200,
                'data' => $clients,
                'total_data' => $clientCount,
                'search_result_count' => $searchResultCount,
                'message' => 'Liste des clients récupérée avec succès.',
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: '.$e->getMessage(),
                'message' => 'Une erreur est survenue lors de la récupération des clients.',
            ], 500);
        }
    }

    public function export()
    {
        $user = User::find(Auth::id());
        if (! $user->can('clients.export') && ! $user->can('data.export')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }
        $query = request()->query('query', null);
        $clientType = request()->query('client_type', null);
        try {
            if ($clientType == null && $query == null) {
                $clients = Client::where('is_deleted', 0)->orderBy('name', 'ASC')->get();
            } elseif ($clientType != null && $query == null) {
                $clients = Client::where('is_deleted', 0)->where('type', $clientType)->orderBy('name', 'ASC')->get();
            } elseif ($clientType == null && $query != null) {
                $clients = Client::where('is_deleted', 0)
                    ->where(function ($q) use ($query) {
                        $q->where('name', 'LIKE', "%$query%")
                            ->orWhere('phone', 'LIKE', "%$query%")
                            ->orWhere('email', 'LIKE', "%$query%");
                    })
                    ->orderBy('name', 'ASC')->get();
            } else {
                $clients = Client::where('is_deleted', 0)
                    ->where('type', $clientType)
                    ->where(function ($q) use ($query) {
                        $q->where('name', 'LIKE', "%$query%")
                            ->orWhere('phone', 'LIKE', "%$query%")
                            ->orWhere('email', 'LIKE', "%$query%");
                    })
                    ->orderBy('name', 'ASC')->get();
            }

            return response()->json([
                'status' => 200,
                'data' => $clients,
                'message' => 'Liste des clients récupérée avec succès.',
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: '.$e->getMessage(),
                'message' => 'Une erreur est survenue lors de la récupération des clients.',
            ], 500);
        }
    }

    public function show(string $id)
    {
        $user = User::find(Auth::id());
        if (! $user->can('clients.view')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        try {
            $client = Client::where('is_deleted', 0)->find($id);
            if (! $client) {
                return response()->json([
                    'status' => 404,
                    'message' => 'Client non trouvé',
                ], 404);
            }

            return response()->json([
                'status' => 200,
                'data' => $client,
                'message' => 'Client trouvé avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: '.$e->getMessage(),
                'message' => 'Impossible de trouver le client.',
            ], 500);
        }
    }

    public function store(Request $request)
    {
        $user = User::find(Auth::id());
        if (! $user->can('clients.create')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }
        try {
            // Vérifié avant la validation : sur un retry idempotent (même
            // saved_code), l'enregistrement existe déjà et ses champs uniques
            // (téléphone/email) ne doivent pas être revalidés contre lui-même.
            $clientSavedCode = $request->input('saved_code');
            if ($clientSavedCode) {
                $existing = Client::where('saved_code', $clientSavedCode)->first();
                if ($existing) {
                    return response()->json([
                        'status' => 201,
                        'message' => 'Client créé avec succès.',
                        'data' => ['id' => $existing->id, 'version' => $existing->version],
                    ], 201);
                }
            }

            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'email' => 'nullable|email|unique:clients,email',
                'phone' => 'required|string|max:20|unique:clients,phone',
                'adresse' => 'nullable|string|max:500',
                'type' => 'nullable|in:detail,grossiste',
                // Clé d'idempotence optionnelle générée par le client (offline-first).
                'saved_code' => 'nullable|string|max:191',
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'status' => 422,
                    'errors' => $validator->errors(),
                    'message' => 'Validation des données échouée.',
                ], 422);
            }
            $data = $validator->validated();
            unset($data['saved_code']);
            $data['saved_code'] = $clientSavedCode ?: uniqid('cli_');
            $client = Client::create($data);
            $this->dispatchTableSync(Client::class);
            LogAuditJob::dispatch(
                Auth::id(),
                'create',
                Client::class,
                $client->id,
                null,
                $client,
                request()->url(),
                request()->method(),
            );

            return response()->json([
                'status' => 201,
                'message' => 'Client créé avec succès.',
                'data' => ['id' => $client->id, 'version' => $client->version],
            ], 201);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: '.$e->getMessage(),
                'message' => 'Échec de la création du client.',
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        $user = User::find(Auth::id());
        if (! $user->can('clients.edit')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        try {
            $validator = Validator::make($request->all(), [
                'name' => 'sometimes|required|string|max:255',
                'email' => 'sometimes|nullable|email|unique:clients,email,'.$id,
                'phone' => 'sometimes|nullable|string|max:20|unique:clients,phone,'.$id,
                'adresse' => 'sometimes|nullable|string|max:500',
                // Version vue par le client avant modification, pour détecter un
                // conflit avec une écriture concurrente.
                'base_version' => 'nullable|integer|min:1',
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'status' => 422,
                    'errors' => $validator->errors(),
                    'message' => 'Validation des données échouée.',
                ], 422);
            }
            $data = $validator->validated();
            $client = Client::where('is_deleted', 0)->find($id);
            if (! $client) {
                return response()->json([
                    'status' => 404,
                    'message' => 'Client non trouvé',
                ], 404);
            }

            $baseVersion = $data['base_version'] ?? null;
            unset($data['base_version']);
            if ($baseVersion !== null && (int) $baseVersion !== (int) $client->version) {
                return response()->json([
                    'status' => 409,
                    'code' => 'version_conflict',
                    'message' => 'Conflit de version : ce client a été modifié entretemps.',
                    'server_data' => $client,
                ], 409);
            }
            $data['version'] = $client->version + 1;

            $oldValues = $client->only(['name', 'email', 'phone', 'adresse']);
            $data['synced'] = 0;
            $client->update($data);
            $this->dispatchTableSync(Client::class);
            LogAuditJob::dispatch(
                Auth::id(),
                'update',
                Client::class,
                $client->id,
                $oldValues,
                $client->only(['name', 'email', 'phone', 'adresse']),
                request()->url(),
                request()->method(),
            );

            return response()->json([
                'status' => 200,
                'message' => 'Client mis à jour avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: '.$e->getMessage(),
                'message' => 'Échec de la mise à jour du client.',
            ], 500);
        }
    }

    public function destroy($id)
    {
        $user = User::find(Auth::id());
        if (! $user->can('clients.delete')) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        try {
            $client = Client::where('is_deleted', 0)->find($id);
            if (! $client) {
                return response()->json([
                    'status' => 404,
                    'message' => 'Client non trouvé',
                ], 404);
            }
            if ($client->invoices()->where('is_deleted', 0)->count() > 0) {
                return response()->json([
                    'status' => 409,
                    'message' => 'Impossible de supprimer ce client car il est associé à des factures.',
                ], 409);
            }
            $clientForAudit = $client->only(['id', 'name', 'email', 'phone', 'adresse']);
            $client->update(['is_deleted' => 1, 'synced' => 0]);
            $this->dispatchTableSync(Client::class);
            LogAuditJob::dispatch(
                Auth::id(),
                'delete',
                Client::class,
                $client->id,
                $clientForAudit,
                null,
                request()->url(),
                request()->method(),
            );

            return response()->json([
                'status' => 200,
                'message' => 'Client supprimé avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: '.$e->getMessage(),
                'message' => 'Échec de la suppression du client.',
            ], 500);
        }
    }
}
