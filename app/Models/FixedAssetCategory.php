<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\TenancyTrait;
use Illuminate\Database\Eloquent\Model;

class FixedAssetCategory extends Model
{
    use TenancyTrait, Auditable;

    protected $guarded = ['id'];

    public function assets()
    {
        return $this->hasMany(FixedAsset::class);
    }
}
