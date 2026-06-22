<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceSetting extends Model
{
    //
    protected $fillable = [
        'brand_info',
        'brand_info_post',
        'client_info',
        'tva_applied',
        'currency',
        'footer_note',
        'terms_conditions',
        'synced',

        'saved_code',
        'created_at',
        'updated_at',
    ];
}
