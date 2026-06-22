<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $fillable = [
        'user_id',
        'username',
        'action',
        'table_class',
        'request_url',
        'method',
        'record_id',
        'old_values',
        'new_values',
        'synced',
        'saved_code',
        'is_deleted',
    ];
}
