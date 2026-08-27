<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BrandingInfo extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'activity',
        'email',
        'nif',
        'agr',
        'rccm',
        'phone',
        's_phone',
        't_phone',
        'fix',
        'adresse',
        's_adresse',
        'bp',
        'app_name',
        'logo',
        'sign',
        'synced',
        'is_deleted',

        'saved_code',
        'created_at',
        'updated_at',
    ];
}
