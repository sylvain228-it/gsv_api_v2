<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Inventaire extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'reference',
        'name',
        'description',
        'date',
        'end_date',
        'user_id',
        'status',
        'observations',
        'synced',
        'is_deleted',

        'saved_code',
        'created_at',
        'updated_at',
    ];

    public function details()
    {
        return $this->hasMany(InventaireDetail::class, 'inventaire_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
