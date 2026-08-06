<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
include __DIR__ . "/api/auth.php";
include __DIR__ . "/api/admin.php";

// synchronization routes
Route::post('/synchron-to-server', [App\Http\Controllers\Api\Synchron\SynchronToAndFromServerApi::class, 'synchronToServer']);
Route::post('/synchron-from-server', [App\Http\Controllers\Api\Synchron\SynchronToAndFromServerApi::class, 'synchronFromServer']);
Route::post('/mark-data-as-synced', [App\Http\Controllers\Api\Synchron\SynchronToAndFromServerApi::class, 'markDataAsSynced']);
