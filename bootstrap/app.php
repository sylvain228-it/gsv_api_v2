<?php

use App\Models\FailedAuditLog;
use App\Models\User;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $e) {
            // save it to database

            $userId = null;
            $username = null;
            if (Auth::check()) {
                $user = User::find(Auth::id());
                if ($user) {
                    $userId = $user->id;
                    $username = $user->name;
                }
            }
            $errorData = [
                'user_id' => $userId,
                'username' => $username,
                'action' => request()->getMethod(),
                'error_message' => $e->getMessage(),
                'request_url' => request()->getPathInfo(),
                'method' => request()->getMethod(),
                'synced' => 0,
                'saved_code' => uniqid('fal_'),
                'is_deleted' => 0,
            ];
            FailedAuditLog::create($errorData);
        });
    })->create();
