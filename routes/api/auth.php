<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\UpdateUserProfileController;
use Illuminate\Support\Facades\Route;

Route::post('login', [AuthApiController::class, 'login']);

Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('get-user-data', [AuthApiController::class, 'getUserInfo']);
    Route::post('change-password', [AuthApiController::class, 'changePassword']);

    // [] client
    Route::post('update-user-profile', [UpdateUserProfileController::class, 'updateProfile']);
});
Route::middleware('auth:sanctum')->group(function () {
    Route::post('logout', [AuthApiController::class, 'logout']);
});
