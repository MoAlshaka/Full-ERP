<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\TenancyTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class Product extends Model
{
    use HasFactory, TenancyTrait, Auditable, HasTranslations;

    public $translatable = ['name', 'description'];

    protected $guarded = ['id'];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }
    public function inventories()
    {
        return $this->hasMany(Inventory::class);
    }

    public function getTotalStockAttribute()
    {
        // Use cached relationship to avoid N+1 queries
        if ($this->relationLoaded('inventories')) {
            return $this->inventories->sum('quantity');
        }
        return $this->inventories()->sum('quantity');
    }

    public function isLowStock()
    {
        return $this->total_stock <= $this->reorder_level;
    }
}
