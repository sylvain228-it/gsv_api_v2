<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProduitResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'code' => $this->code,
            'description' => $this->description,
            'price' => $this->price,
            'purchase_price' => $this->purchase_price,
            'unit' => $this->unit,
            'stock' => $this->stock,
            'seuil' => $this->seuil,
            'barcode' => $this->barcode,
            'famille_id' => $this->famille_id,
            'category_id' => $this->category_id,
            'supplyer_id' => $this->supplyer_id,
            'user_id' => $this->user_id,
            'version' => $this->version,
            // Données calculées (une seule fois) — appeler les méthodes pour éviter
            // que Laravel les considère comme des relations
            'initStock' => $this->initStock(),
            'inStock' => $this->inStock(),
            'outStock' => $this->outStock(),
            'totalStock' => $this->totalStock(),
            'variationStock' => $this->variationStock(),
            'totalStockValue' => $this->totalStockValue(),
            'stockAjust' => $this->stockAjusts(),
            // Relations
            'user' => $this->whenLoaded('user'),
            'category' => $this->whenLoaded('category'),
            'famille' => $this->whenLoaded('famille'),
            'supplyer' => $this->whenLoaded('supplyer'),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
