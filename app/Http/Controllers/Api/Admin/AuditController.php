<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Traits\ApiAppUtilityTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuditController extends Controller
{
    use ApiAppUtilityTrait;

    public function index(Request $request)
    {
        if (!Auth::check()) {
            return response()->json([
                'status' => 401,
                'success' => false,
                'message' => 'Unauthorized',
            ], 401);
        }

        $dateR = $this->getDateRange($request);
        $rowPerPage = request()->query('rowPerPage', 20);
        $query = request()->query('query', null);
        $auditCount = AuditLog::where('is_deleted', 0)->count();
        $audits = AuditLog::where('is_deleted', 0)->orderByDesc('id')->paginate($rowPerPage);
        $searchResultCount = $auditCount;
        if ($dateR != null && $query == null) {
            $auditQuery = AuditLog::where('is_deleted', 0)
                ->whereBetween('created_at', [$dateR['start_date'], $dateR['end_date']])
                ->orderByDesc('id');
            $searchResultCount = $auditQuery->count();
            $audits = $auditQuery->paginate($rowPerPage);
        } else if ($dateR == null && $query != null) {
            $auditQuery = AuditLog::where('is_deleted', 0)
                ->where(function ($q) use ($query) {
                    $q->where('username', 'like', "%$query%")
                        ->orWhere('action', 'like', "%$query%")
                        ->orWhere('table_class', 'like', "%$query%")
                        ->orWhere('request_url', 'like', "%$query%")
                        ->orWhere('method', 'like', "%$query%");
                })
                ->orderByDesc('id');
            $searchResultCount = $auditQuery->count();
            $audits = $auditQuery->paginate($rowPerPage);
        } else if ($dateR != null && $query != null) {
            $auditQuery = AuditLog::where('is_deleted', 0)
                ->whereBetween('created_at', [$dateR['start_date'], $dateR['end_date']])
                ->where(function ($q) use ($query) {
                    $q->where('username', 'like', "%$query%")
                        ->orWhere('action', 'like', "%$query%")
                        ->orWhere('table_class', 'like', "%$query%")
                        ->orWhere('request_url', 'like', "%$query%")
                        ->orWhere('method', 'like', "%$query%");
                })
                ->orderByDesc('id');
            $searchResultCount = $auditQuery->count();
            $audits = $auditQuery->paginate($rowPerPage);
        }

        return response()->json([
            'status' => 200,
            'data' => $audits,
            'total_data' => $auditCount,
            'search_result_count' => $searchResultCount,
            'date_range' => $dateR
        ]);
    }

    public function destroyByFilter(Request $request)
    {
        $user = User::find(Auth::id());
        if (!$user || (!$user->can('data.delete') && !$user->can('users.delete'))) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $dateR = $this->getDateRange($request);
        $query = request()->query('query', null);

        $auditQuery = AuditLog::where('is_deleted', 0);

        if ($dateR != null) {
            $auditQuery->whereBetween('created_at', [$dateR['start_date'], $dateR['end_date']]);
        }

        if ($query != null) {
            $auditQuery->where(function ($q) use ($query) {
                $q->where('username', 'like', "%$query%")
                    ->orWhere('action', 'like', "%$query%")
                    ->orWhere('table_class', 'like', "%$query%")
                    ->orWhere('request_url', 'like', "%$query%")
                    ->orWhere('method', 'like', "%$query%");
            });
        }

        $updated = $auditQuery->update(['is_deleted' => 1, 'synced' => 0]);
        $this->dispatchTableSync(AuditLog::class);
        return response()->json([
            'status' => 200,
            'success' => true,
            'deleted_count' => $updated,
            'message' => 'Journaux d\'audit supprimés avec succès.',
        ], 200);
    }

    public function destroy(string $id)
    {
        $user = User::find(Auth::id());
        if (!$user || (!$user->can('data.delete') && !$user->can('users.delete'))) {
            return response()->json([
                'status' => 403,
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $audit = AuditLog::where('is_deleted', 0)->find($id);
        if (!$audit) {
            return response()->json([
                'status' => 404,
                'message' => 'Journal d\'audit non trouvé.',
            ], 404);
        }

        $audit->update(['is_deleted' => 1, 'synced' => 0]);
        $this->dispatchTableSync(AuditLog::class);
        return response()->json([
            'status' => 200,
            'success' => true,
            'message' => 'Journal d\'audit supprimé avec succès.',
        ], 200);
    }
}
