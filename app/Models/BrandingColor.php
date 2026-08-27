<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BrandingColor extends Model
{
    use HasFactory;

    protected $fillable = [
        'primary_color',
        'secondary_color',
        'success_color',
        'error_color',
        'btn_color',
        'table_row_color',
        'synced',
        'is_deleted',
        'saved_code',

        'created_at',
        'updated_at',
    ];
}
