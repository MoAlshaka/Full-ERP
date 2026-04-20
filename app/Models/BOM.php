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
}
