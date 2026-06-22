<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FailedAuditLog extends Model
{
    protected $fillable = [
        'user_id',
        'username',
        'action',
        'error_message',
        'request_url',
        'method',
        'synced',
        'saved_code',
        'is_deleted',
    ];
}
