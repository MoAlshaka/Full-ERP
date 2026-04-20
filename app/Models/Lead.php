<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\TenancyTrait;
use Illuminate\Database\Eloquent\Model;

class Lead extends Model
{
    use TenancyTrait, Auditable;

    protected $guarded = ['id'];

    public function deals()
    {
        return $this->hasMany(Deal::class);
    }
}
