<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\TenancyTrait;
use Illuminate\Database\Eloquent\Model;

class BOM extends Model
{
    use TenancyTrait, Auditable;
    
    protected $table = 'boms';
    protected $guarded = ['id'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function items()
    {
        return $this->hasMany(BOMItem::class, 'bom_id');
    }

    /**
     * Estimated production cost based on component quantities and product cost prices.
     */
    public function getEstimatedCostAttribute(): float
    {
        return (float) $this->items->sum(function ($item) {
            $wasteFactor = 1 - (($item->waste_percentage ?? 0) / 100);
            $quantity = $wasteFactor > 0 ? $item->quantity / $wasteFactor : $item->quantity;

            return $quantity * ($item->product?->cost_price ?? 0);
        });
    }
}
