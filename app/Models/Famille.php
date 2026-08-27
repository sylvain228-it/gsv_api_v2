<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Famille extends Model
{
    use HasFactory;

    //
    protected $fillable = [
        'name',
        'description',
        'synced',
        'color',
        'is_deleted',
        'version',

        'saved_code',
        'created_at',
        'updated_at',
    ];

    public function produits()
    {
        return $this->hasMany(Produit::class);
    }
}
