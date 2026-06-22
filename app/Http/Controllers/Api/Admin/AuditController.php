<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Traits\ApiAppUtilityTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuditController extends Controller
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
            AuditLog::class,
            null,
            null,
            null,
            request()->url(),
            request()->method(),
        );
    }
    public function index(Request $request)
    {
        $dateR = $this->getDateRange($request);
        $rowPerPage = request()->query('rowPerPage', 20);
        $query = request()->query('query', null);
        $requestAction = request()->query('reqAction', 'GET');
        $auditCount = AuditLog::where('is_deleted', 0)->count();
        $audits = AuditLog::where('is_deleted', 0)->orderByDesc('id')->paginate($rowPerPage);
        $searchResultCount = $auditCount;
        if ($dateR != null && $query == null) {
            $auditQuery = AuditLog::where('is_deleted', 0)
                ->whereBetween('created_at', [$dateR['start_date'], $dateR['end_date']])
                ->orderByDesc('id');
            if ($requestAction === "DELETE") {
                $auditQuery->update(['is_deleted' => 1, 'synced' => 0]);
            } else {
                $searchResultCount = $auditQuery->count();
                $audits = $auditQuery->paginate($rowPerPage);
            }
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
            if ($requestAction === "DELETE") {
                $auditQuery->update(['is_deleted' => 1, 'synced' => 0]);
            } else {
                $searchResultCount =  $auditQuery->count();
                $audits = $auditQuery->paginate($rowPerPage);
            }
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
            if ($requestAction === "DELETE") {
                $auditQuery->update(['is_deleted' => 1, 'synced' => 0]);
            } else {
                $searchResultCount = $auditQuery->count();
                $audits = $auditQuery->paginate($rowPerPage);
            }
        }


        return response()->json([
            'status' => 200,
            'data' => $audits,
            'total_data' => $auditCount,
            'search_result_count' => $searchResultCount,
            'date_range' => $dateR
        ]);
    }
}
