<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\TenancyTrait;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use TenancyTrait, Auditable;

    protected $guarded = ['id'];

    public function invoices()
    {
        return $this->hasMany(SalesInvoice::class);
    }
}
