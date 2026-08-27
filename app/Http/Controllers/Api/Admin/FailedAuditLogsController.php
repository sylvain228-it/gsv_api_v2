<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\FailedAuditLog;
use App\Models\User;
use App\Traits\ApiAppUtilityTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FailedAuditLogsController extends Controller
{
    use ApiAppUtilityTrait;

    public function index(Request $request)
    {
        $dateR = $this->getDateRange($request);
        $rowPerPage = request()->query('rowPerPage', 20);
        $query = request()->query('query', null);
        $requestAction = request()->query('reqAction', 'GET');

        if ($requestAction === 'DELETE') {
            $user = User::find(Auth::id());
            if (! $user || (! $user->can('data.delete') && ! $user->can('users.delete'))) {
                return response()->json([
                    'status' => 403,
                    'success' => false,
                    'message' => 'Unauthorized',
                ], 403);
            }
        }

        $failedAuditCount = FailedAuditLog::where('is_deleted', 0)->count();
        $failedAudits = FailedAuditLog::where('is_deleted', 0)->orderByDesc('id')->paginate($rowPerPage);
        $searchResultCount = $failedAuditCount;
        if ($dateR != null && $query == null) {
            $failedAuditQuery = FailedAuditLog::where('is_deleted', 0)
                ->whereBetween('created_at', [$dateR['start_date'], $dateR['end_date']])
                ->orderByDesc('id');
            if ($requestAction === 'DELETE') {
                $failedAuditQuery->update(['is_deleted' => 1, 'synced' => 0]);
            } else {
                $searchResultCount = $failedAuditQuery->count();
                $failedAudits = $failedAuditQuery->paginate($rowPerPage);
            }
        } elseif ($dateR == null && $query != null) {
            $failedAuditQuery = FailedAuditLog::where('is_deleted', 0)
                ->where(function ($q) use ($query) {
                    $q->where('username', 'like', "%$query%")
                        ->orWhere('action', 'like', "%$query%")
                        ->orWhere('error_message', 'like', "%$query%")
                        ->orWhere('request_url', 'like', "%$query%")
                        ->orWhere('method', 'like', "%$query%");
                })
                ->orderByDesc('id');
            if ($requestAction === 'DELETE') {
                $failedAuditQuery->update(['is_deleted' => 1, 'synced' => 0]);
            } else {
                $searchResultCount = $failedAuditQuery->count();
                $failedAudits = $failedAuditQuery->paginate($rowPerPage);
            }
        } elseif ($dateR != null && $query != null) {
            $failedAuditQuery = FailedAuditLog::where('is_deleted', 0)
                ->whereBetween('created_at', [$dateR['start_date'], $dateR['end_date']])
                ->where(function ($q) use ($query) {
                    $q->where('username', 'like', "%$query%")
                        ->orWhere('action', 'like', "%$query%")
                        ->orWhere('error_message', 'like', "%$query%")
                        ->orWhere('request_url', 'like', "%$query%")
                        ->orWhere('method', 'like', "%$query%");
                })
                ->orderByDesc('id');
            if ($requestAction === 'DELETE') {
                $failedAuditQuery->update(['is_deleted' => 1, 'synced' => 0]);
            } else {
                $searchResultCount = $failedAuditQuery->count();
                $failedAudits = $failedAuditQuery->paginate($rowPerPage);
            }
        }

        $this->dispatchTableSync(FailedAuditLog::class);

        return response()->json([
            'status' => 200,
            'data' => $failedAudits,
            'total_data' => $failedAuditCount,
            'search_result_count' => $searchResultCount,
            'date_range' => $dateR,
        ]);
    }

    public function destroy(string $id)
    {
        $user = User::find(Auth::id());
        if (! $user || (! $user->can('data.delete') && ! $user->can('users.delete'))) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $failedAudit = FailedAuditLog::where('is_deleted', 0)->find($id);
        if (! $failedAudit) {
            return response()->json([
                'status' => 404,
                'message' => 'Journal d\'échec non trouvé.',
            ], 404);
        }

        $failedAudit->update(['is_deleted' => 1, 'synced' => 0]);
        $this->dispatchTableSync(FailedAuditLog::class);

        return response()->json([
            'status' => 200,
            'success' => true,
            'message' => 'Journal d\'échec supprimé avec succès.',
        ], 200);
    }

    /**
     * Rejoue l'écriture d'un audit qui avait échoué, depuis le payload
     * conservé au moment de l'échec. Succès -> supprime (soft) le
     * FailedAuditLog ; échec -> laisse la ligne disponible pour un nouvel
     * essai, avec le message d'erreur mis à jour.
     */
    public function retry(string $id)
    {
        $user = User::find(Auth::id());
        if (! $user || (! $user->can('data.delete') && ! $user->can('users.delete'))) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $failedAudit = FailedAuditLog::where('is_deleted', 0)->find($id);
        if (! $failedAudit) {
            return response()->json([
                'status' => 404,
                'message' => 'Journal d\'échec non trouvé.',
            ], 404);
        }

        try {
            $audit = AuditLog::create([
                'user_id' => $failedAudit->user_id,
                'username' => $failedAudit->username,
                'action' => $failedAudit->action,
                'saved_code' => uniqid('audit_'),
                'table_class' => $failedAudit->table_class ?? '',
                'request_url' => $failedAudit->request_url,
                'method' => $failedAudit->method,
                'record_id' => $failedAudit->record_id,
                'old_values' => $failedAudit->old_values,
                'new_values' => $failedAudit->new_values,
            ]);
        } catch (\Exception $e) {
            $failedAudit->update(['error_message' => $e->getMessage(), 'synced' => 0]);

            return response()->json([
                'status' => 500,
                'success' => false,
                'message' => 'Le réessai a échoué : '.$e->getMessage(),
            ], 500);
        }

        $failedAudit->update(['is_deleted' => 1, 'synced' => 0]);
        $this->dispatchTableSync(FailedAuditLog::class);

        return response()->json([
            'status' => 200,
            'success' => true,
            'message' => 'Audit réécrit avec succès.',
            'data' => $audit,
        ], 200);
    }
}
