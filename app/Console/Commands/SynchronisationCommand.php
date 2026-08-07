<?php

namespace App\Console\Commands;

use App\Jobs\SynchAllTablesJob;
use App\Models\Synchron;
use App\Models\User;
use Illuminate\Console\Command;

class SynchronisationCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sync:run';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Synchronisation des donnees';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $pending = Synchron::query()
            ->where('name', 'all_tables')
            ->where(function ($q) {
                $q->where('status', 'in_progress')
                    ->orWhereNull('status');
            })
            ->where('created_at', '>', now()->subHours(2))
            ->exists();

        if ($pending) {
            $this->warn('Une synchronisation globale est deja en cours.');

            return self::SUCCESS;
        }

        $syncRef = uniqid('sync_');
        $userId = User::query()->value('id');

        if (! $userId) {
            $this->error('Synchronisation impossible: aucun utilisateur trouve.');

            return self::FAILURE;
        }

        Synchron::create([
            'user_id' => $userId,
            'name' => 'all_tables',
            'reference' => $syncRef,
            'response' => json_encode([]),
            'synced' => 0,
            'saved_code' => uniqid('sync_'),
            'status' => 'in_progress',
        ]);

        // ShouldBeUnique + WithoutOverlapping on SynchAllTablesJob prevent concurrent runs.
        SynchAllTablesJob::dispatch($syncRef);
        $this->info('Synchronisation lancee.');

        return self::SUCCESS;
    }
}
