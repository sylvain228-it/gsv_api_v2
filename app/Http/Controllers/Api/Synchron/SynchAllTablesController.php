<?php

namespace App\Http\Controllers\Api\Synchron;

use App\Http\Controllers\Controller;

use App\Models\Synchron;
use App\Traits\ApiAppUtilityTrait;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;


class SynchAllTablesController extends Controller
{
    use ApiAppUtilityTrait;
    public function __construct()
    {
        // dispatch data synchronization job for Synchron table
        if (strpos(request()->url(), env('LOCAL_PORT'))) {
            \App\Jobs\DataSynchronJob::dispatch(Synchron::class);
        }
    }
    public function synchronAllTables()
    {
        if (strpos(request()->url(), env('LOCAL_PORT'))) {
            try {
                $syncRef = uniqid('sync_');
                Synchron::create([
                    'user_id' => Auth::id(),
                    'name' => "all_tables",
                    'reference' => $syncRef,
                    'response' => json_encode([]),
                    'synced' => 0,
                    'saved_code' => uniqid('sync_'),
                ]);
                \App\Jobs\SynchAllTablesJob::dispatch($syncRef);
            } catch (Exception $e) {
                Log::error("Erreur lors du lancement de la synchronisation de toutes les tables: " . $e->getMessage());
            }
        }
    }
    public function index()
    {
        try {
            $data = Synchron::orderByDesc('id')->first();
            $date = null;
            $status = null;
            if ($data) {
                $date = $data->created_at;
                $status = $data->status;
            }
            return response()->json([
                'status' => 200,
                'date' => $date,
                'state' => $status,
                'message' => 'Last synchron récupéré avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: ' . $e->getMessage(),
                'message' => "Une erreur est survenue lors de la récupération.",
            ], 500);
        }
    }
}
