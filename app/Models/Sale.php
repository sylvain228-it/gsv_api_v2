<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Sale extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'date',
        'due_date',
        'ref',
        'client_id',
        'user_id',
        'discount',
        'other_fees',
        'other_fees_description',
        'status',
        'pay_type',
        'pay_status',
        'subtotal',
        'tax',
        'total_amount',
        'paid',
        'balance',
        'synced',
        'is_deleted',
        'version',

        'saved_code',
        'created_at',
        'updated_at',
    ];

    //     Sale hasMany SaleDetail
    // Sale hasOne Invoice
    public function details()
    {
        return $this->hasMany(SaleDetail::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function client()
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
