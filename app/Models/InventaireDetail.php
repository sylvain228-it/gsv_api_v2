<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InventaireDetail extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'inventaire_id',
        'produit_id',
        'produit_code',
        'famille_id',
        'category_id',
        'user_id',
        'stock_initial',
        'total_in',
        'total_out',
        'stock_systeme',
        'stock_physique',
        'ecart',
        'valeur_systeme',
        'valeur_physique',
        'ecart_valeur',
        'is_deleted',
        'status',
        'raison',
        'synced',
        'saved_code',
        'created_at',
        'updated_at',
    ];

    public function produit()
    {
        return $this->belongsTo(Produit::class, 'produit_id');
    }

    public function inventaire()
    {
        return $this->belongsTo(Inventaire::class);
    }
}
