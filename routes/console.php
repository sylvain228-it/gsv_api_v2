<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Toutes les 24h
Schedule::command('sync:run')->daily();

// chaque 1er du mois
Schedule::command('auto-delete-run')->monthly();
