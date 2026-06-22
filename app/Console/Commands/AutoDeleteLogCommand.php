<?php

namespace App\Console\Commands;

use App\Jobs\AutoDeleteLogMointhly;
use Illuminate\Console\Command;

class AutoDeleteLogCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'auto-delete-run';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Suppression des logs daté de 1 mois';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        AutoDeleteLogMointhly::dispatch();
        $this->info('Suppression lancée.');
    }
}
