<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invoice extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'sale_id',
        'client_id',
        'user_id',
        'invoice_number',
        'date',
        'due_date',
        'subtotal',
        'discount',
        'other_fees',
        'other_fees_description',
        'tax',
        'total',
        'paid',
        'total_paid',
        'balance',
        'pay_type',
        'requirement',
        'type',
        'synced',
        'is_deleted',
        'version',

        'pay_mod',
        'delev_add',
        'delev_date',
        'saved_code',
        'created_at',
        'updated_at',
    ];

    // Invoice hasMany InvoiceDetail
    public function details()
    {
        return $this->hasMany(InvoiceDetail::class);
    }

    public function sale()
    {
        return $this->belongsTo(Sale::class);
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
