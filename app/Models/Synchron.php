<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Synchron extends Model
{
    protected $fillable = [
        'user_id',
        'status',
        'name',
        'response',
        'reference',
        'synced',
        'saved_code',
        'is_deleted',
    ];
}
