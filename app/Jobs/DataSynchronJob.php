<?php

namespace App\Jobs;

use App\Traits\SynchroTableDataIfIsConnectedTraitApi;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class DataSynchronJob implements ShouldQueue
{
    use Queueable, SynchroTableDataIfIsConnectedTraitApi;
    //  use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    protected $tableClass;
    public $tries = 1000; // nombre de tentatives
    public $backoff = 60; // attendre 60 sec entre les tentatives

    /**
     * Create a new job instance.
     */
    public function __construct($tableClass)
    {
        $this->tableClass = $tableClass;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        if (!$this->checkInternetConnectivity()) {
            $this->release(60);
            return;
        }
        $this->getDataFromServer($this->tableClass);
        usleep(100000); // pause de 100ms pour éviter les conflits de synchronisation
        $this->sendDataToSynchron($this->tableClass);
    }

    public function checkInternetConnectivity()
    {
        $connected = @fsockopen("www.google.com", 80);
        if ($connected) {
            fclose($connected);
            return true;
        }
        return false;
    }
}
