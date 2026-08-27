<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Mouvement extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'produit_id',
        'type',
        'ref',
        'quantity',
        'unit',
        'unit_price',
        'unit_price',
        'old_stock',
        'new_stock',
        'motif',
        'date',
        'synced',
        'is_deleted',

        'saved_code',
        'created_at',
        'updated_at',
    ];

    public function produit()
    {
        return $this->belongsTo(Produit::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
