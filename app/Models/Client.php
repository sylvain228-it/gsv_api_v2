<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    //
    protected $fillable = [
        'name',
        'user_id',
        'phone',
        'email',
        'adresse',
        'type',
        'synced',
        'is_deleted',

        'saved_code',
        'created_at',
        'updated_at',
    ];

    public function orders()
    {
        return $this->hasMany(Sale::class);
    }
    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }
}
