<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;

    //
    protected $fillable = [
        'famille_id',
        'user_id',
        'name',
        'description',
        'synced',
        'is_deleted',
        'version',

        'saved_code',
        'created_at',
        'updated_at',
    ];

    public function famille()
    {
        return $this->belongsTo(Famille::class);
    }

    public function produits()
    {
        return $this->hasMany(Produit::class);
    }
}
