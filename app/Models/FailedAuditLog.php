<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FailedAuditLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'username',
        'action',
        'error_message',
        'request_url',
        'method',
        'table_class',
        'record_id',
        'old_values',
        'new_values',
        'synced',
        'saved_code',
        'is_deleted',
    ];
}
