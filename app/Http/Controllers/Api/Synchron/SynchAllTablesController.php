<?php

namespace App\Http\Controllers\Api\Synchron;

use App\Http\Controllers\Controller;
use App\Jobs\SynchAllTablesJob;
use App\Models\Synchron;
use App\Traits\ApiAppUtilityTrait;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class SynchAllTablesController extends Controller
{
    use ApiAppUtilityTrait;

    public function synchronAllTables()
    {
        if (! $this->isLocalInstance()) {
            return response()->json([
                'status' => 403,
                'message' => 'Synchronisation globale disponible uniquement sur l\'instance locale.',
            ], 403);
        }

        $pending = Synchron::query()
            ->where('name', 'all_tables')
            ->where(function ($q) {
                $q->where('status', 'in_progress')
                    ->orWhereNull('status');
            })
            ->where('created_at', '>', now()->subHours(2))
            ->exists();

        if ($pending) {
            return response()->json([
                'status' => 409,
                'message' => 'Une synchronisation globale est déjà en cours.',
            ], 409);
        }

        try {
            $syncRef = uniqid('sync_');
            Synchron::create([
                'user_id' => Auth::id(),
                'name' => 'all_tables',
                'reference' => $syncRef,
                'response' => json_encode([]),
                'synced' => 0,
                'saved_code' => uniqid('sync_'),
                'status' => 'in_progress',
            ]);
            SynchAllTablesJob::dispatch($syncRef);

            return response()->json([
                'status' => 202,
                'sync_ref' => $syncRef,
                'message' => 'Synchronisation lancée.',
            ], 202);
        } catch (Exception $e) {
            Log::error('Erreur lors du lancement de la synchronisation de toutes les tables: ' . $e->getMessage());

            return response()->json([
                'status' => 500,
                'message' => 'Impossible de lancer la synchronisation.',
            ], 500);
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
                'message' => 'synchronisation récupérée avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Une erreur est survenue lors de la récupération.',
            ], 500);
        }
    }
}
