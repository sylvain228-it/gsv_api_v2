<?php

namespace App\Jobs;

use App\Models\AuditLog;
use App\Models\Synchron;
use App\Traits\SynchroTableDataIfIsConnectedTraitApi;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use App\Models\BrandingColor;
use App\Models\BrandingInfo;
use App\Models\Category;
use App\Models\Client;
use App\Models\FailedAuditLog;
use App\Models\Famille;
use App\Models\Inventaire;
use App\Models\InventaireDetail;
use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\InvoiceSetting;
use App\Models\Mouvement;
use App\Models\Produit;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\Supplyer;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class SynchAllTablesJob implements ShouldQueue
{
    use Queueable, SynchroTableDataIfIsConnectedTraitApi;
    protected string $syncRef;

    /**
     * Create a new job instance.
     */
    public function __construct(string $syncRef)
    {
        $this->syncRef = $syncRef;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $allTableClass = [
            User::class,
            BrandingInfo::class,
            BrandingColor::class,
            InvoiceSetting::class,
            Famille::class,
            Category::class,
            Supplyer::class,
            Client::class,
            Produit::class,
            Sale::class,
            SaleDetail::class,
            Mouvement::class,
            Invoice::class,
            InvoiceDetail::class,
            Inventaire::class,
            InventaireDetail::class,
            Role::class,
            Permission::class,
            Synchron::class,
            AuditLog::class,
            FailedAuditLog::class,
        ];
        $sync = Synchron::where('reference', $this->syncRef)->first();
        try {
            if ($sync) {
                foreach ($allTableClass as $class) {
                    try {
                        /* $response = [
                           { 'table' => string,
                            'sent' => boolean,
                            'received' => boolean,}
                        ];
                        */
                        $toSerResp = $this->sendDataToSynchron($class);
                        $sync = Synchron::where('reference', $this->syncRef)->first();
                        $response = json_decode($sync->response ?? '[]', true);
                        $response[$class][] = ['sent' => $toSerResp];
                        $sync->response = json_encode($response);
                        $sync->synced = 0;
                        $sync->update();
                        //pause de 100ms pour éviter les conflits de synchronisation
                        usleep(100000);

                        $fromSerResp = $this->getDataFromServer($class);
                        $response[$class][] = ['received' => $fromSerResp];
                        $sync->response = json_encode($response);
                        $sync->synced = 0;
                        $sync->update();
                    } catch (Exception $e) {
                        if ($sync) {
                            $response = json_decode($sync->response ?? '[]', true);
                            $response[$class][] = ['error' => $e->getMessage()];
                            $sync->response = json_encode($response);
                            $sync->synced = 0;
                            $sync->update();
                        }
                        Log::error("Erreur lors de la synchronisation de toutes les tables: " . $e->getMessage());
                    }
                }
                $sync->status = "completed";
                $sync->response = json_encode([$response]);
                $sync->synced = 0;
                $sync->update();
                $this->sendDataToSynchron(Synchron::class);
            }
        } catch (Exception $e) {
            if ($sync) {
                $response = json_decode($sync->response ?? '[]', true);
                $response['error'] = $e->getMessage();
                $sync->status = "failed";
                $sync->response = json_encode($response);
                $sync->synced = 0;
                $sync->update();
            }
            Log::error("Erreur lors de la récupération du synchron: " . $e->getMessage());
        }
    }
}
