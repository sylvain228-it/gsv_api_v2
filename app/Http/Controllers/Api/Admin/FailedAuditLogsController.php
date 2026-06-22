<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\FailedAuditLog;
use App\Traits\ApiAppUtilityTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FailedAuditLogsController extends Controller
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
            FailedAuditLog::class,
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
        $failedAuditCount = FailedAuditLog::where('is_deleted', 0)->count();
        $failedAudits = FailedAuditLog::where('is_deleted', 0)->orderByDesc('id')->paginate($rowPerPage);
        $searchResultCount = $failedAuditCount;
        if ($dateR != null && $query == null) {
            $failedAuditQuery = FailedAuditLog::where('is_deleted', 0)
                ->whereBetween('created_at', [$dateR['start_date'], $dateR['end_date']])
                ->orderByDesc('id');
            if ($requestAction === "DELETE") {
                $failedAuditQuery->update(['is_deleted' => 1, 'synced' => 0]);
            } else {
                $searchResultCount = $failedAuditQuery->count();
                $failedAudits = $failedAuditQuery->paginate($rowPerPage);
            }
        } else if ($dateR == null && $query != null) {
            $failedAuditQuery = FailedAuditLog::where('is_deleted', 0)
                ->where(function ($q) use ($query) {
                    $q->where('username', 'like', "%$query%")
                        ->orWhere('action', 'like', "%$query%")
                        ->orWhere('error_message', 'like', "%$query%")
                        ->orWhere('request_url', 'like', "%$query%")
                        ->orWhere('method', 'like', "%$query%");
                })
                ->orderByDesc('id');
            if ($requestAction === "DELETE") {
                $failedAuditQuery->update(['is_deleted' => 1, 'synced' => 0]);
            } else {
                $searchResultCount =  $failedAuditQuery->count();
                $failedAudits = $failedAuditQuery->paginate($rowPerPage);
            }
        } else if ($dateR != null && $query != null) {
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
            if ($requestAction === "DELETE") {
                $failedAuditQuery->update(['is_deleted' => 1, 'synced' => 0]);
            } else {
                $searchResultCount = $failedAuditQuery->count();
                $failedAudits = $failedAuditQuery->paginate($rowPerPage);
            }
        }


        return response()->json([
            'status' => 200,
            'data' => $failedAudits,
            'total_data' => $failedAuditCount,
            'search_result_count' => $searchResultCount,
            'date_range' => $dateR
        ]);
    }
}
