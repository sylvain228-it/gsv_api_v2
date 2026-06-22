<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;

abstract class Controller
{
    public function __construct()
    {
        \App\Jobs\LogAuditJob::dispatch(
            Auth::id(),
            'access',
            "",
            null,
            null,
            null,
            request()->url(),
            request()->method(),
        );
    }
}
