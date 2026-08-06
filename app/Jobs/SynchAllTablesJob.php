<?php

namespace App\Jobs;

use App\Models\AuditLog;
use App\Models\BrandingColor;
use App\Models\BrandingInfo;
use App\Models\Cart;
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
use App\Models\Synchron;
use App\Models\User;
use App\Traits\SynchroTableDataIfIsConnectedTraitApi;
use Exception;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class SynchAllTablesJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable, SynchroTableDataIfIsConnectedTraitApi;

    public const LOCK_KEY = 'sync-all-tables';

    protected string $syncRef;

    public int $timeout = 3600;

    public int $tries = 1;

    public int $uniqueFor = 3600;

    /**
     * Create a new job instance.
     */
    public function __construct(string $syncRef)
    {
        $this->syncRef = $syncRef;
    }

    public function uniqueId(): string
    {
        return self::LOCK_KEY;
    }

    /**
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [
            (new WithoutOverlapping(self::LOCK_KEY))
                ->releaseAfter(120)
                ->expireAfter(3600),
        ];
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
            Cart::class,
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
        $response = [];

        try {
            if (! $sync) {
                return;
            }

            foreach ($allTableClass as $class) {
                try {
                    $toSerResp = $this->sendDataToSynchron($class);
                    $response[$class][] = ['sent' => $toSerResp];
                    $sync->response = json_encode($response);
                    $sync->synced = 0;
                    $sync->save();

                    usleep(100000);

                    $fromSerResp = $this->getDataFromServer($class);
                    $response[$class][] = ['received' => $fromSerResp];
                    $sync->response = json_encode($response);
                    $sync->synced = 0;
                    $sync->save();
                } catch (Exception $e) {
                    $response[$class][] = ['error' => $e->getMessage()];
                    $sync->response = json_encode($response);
                    $sync->synced = 0;
                    $sync->save();
                    Log::error('Erreur lors de la synchronisation de toutes les tables: '.$e->getMessage());
                }
            }

            $sync->status = 'completed';
            $sync->response = json_encode($response);
            $sync->synced = 0;
            $sync->save();
            $this->sendDataToSynchron(Synchron::class);
        } catch (Exception $e) {
            if ($sync) {
                $response['error'] = $e->getMessage();
                $sync->status = 'failed';
                $sync->response = json_encode($response);
                $sync->synced = 0;
                $sync->save();
            }
            Log::error('Erreur lors de la récupération du synchron: '.$e->getMessage());
        }
    }
}
