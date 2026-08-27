<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

use function Symfony\Component\Clock\now;

class Produit extends Model
{
    use HasFactory, SoftDeletes;

    // protected $appends = [
    //     'intStock',
    //     'outStock',
    //     'totalStock',
    //     'restStock',
    //     'variationStock',
    // ];

    protected $fillable = [
        'famille_id',
        'category_id',
        'supplyer_id',
        'user_id',
        'code',
        'name',
        'description',
        'price',
        'purchase_price',
        'unit',
        'stock',
        'seuil',
        'barcode',
        'synced',
        'is_deleted',
        'saved_code',
        'version',

        'created_at',
        'updated_at',
    ];

    // Relations
    public function saleDetails()
    {
        return $this->hasMany(SaleDetail::class);
    }

    public function invoiceDetails()
    {
        return $this->hasMany(InvoiceDetail::class);
    }

    public function inventaireDetails()
    {
        return $this->hasMany(InventaireDetail::class);
    }

    public function famille()
    {
        return $this->belongsTo(Famille::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function supplyer()
    {
        return $this->belongsTo(Supplyer::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function mouvements()
    {
        return $this->hasMany(Mouvement::class);
    }

    public function initStock()
    {
        $initial = $this->lastInventaire();
        if (! $initial) {
            $mouv = $this->mouvements()->where('type', 'initial')->first();
            if ($mouv) {
                return $mouv->quantity;
            }

            return 0;
        }
        $mouv = $this->mouvements()->where('type', 'inventory')->where('date', '>=', $this->initStockDate())->first();
        if ($mouv) {
            return $mouv->quantity;
        }

        return 0;
    }

    public function initStockDate()
    {
        $initial = $this->lastInventaire();
        if (! $initial) {
            $mouv = $this->mouvements()->where('type', 'initial')->first();
            if ($mouv) {
                return $mouv->created_at;
            }

            return now();
        }

        return $initial->created_at;
    }

    public function inStock()
    {
        return $this->mouvements()->where('type', 'in')->where('date', '>=', $this->initStockDate())->sum('quantity');
    }

    public function outStock()
    {
        return $this->mouvements()->where('type', 'out')->where('date', '>=', $this->initStockDate())->sum('quantity');
    }

    public function stockAjusts()
    {
        return $this->mouvements()->where('type', 'ajust')->where('date', '>=', $this->initStockDate())->sum('quantity');
    }

    public function totalStock()
    {
        return $this->initStock() + $this->inStock() + $this->stockAjusts();
    }

    public function variationStock()
    {
        return $this->inStock() - $this->outStock() + $this->stockAjusts();
    }

    public function totalStockValue()
    {
        return $this->stock * $this->purchase_price;
    }

    public function lastInventaire()
    {
        return Inventaire::where('is_deleted', 0)
            ->where('status', 'completed')
            ->whereHas('details', function ($query) {
                $query->where('produit_id', $this->id)->where('is_deleted', 0);
            })
            ->orderByDesc('date')
            ->first();
    }
}
