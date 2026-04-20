<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BOMItem extends Model
{
    protected $table = 'bom_items';
    protected $guarded = ['id'];

    public function bom()
    {
        return $this->belongsTo(BOM::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
