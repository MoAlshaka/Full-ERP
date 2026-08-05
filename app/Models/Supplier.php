<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\TenancyTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    use HasFactory, TenancyTrait, Auditable;

    protected $guarded = ['id'];

    public function invoices()
    {
        return $this->hasMany(PurchaseInvoice::class);
    }
}
