<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\TenancyTrait;
use Illuminate\Database\Eloquent\Model;

class SalesReturn extends Model
{
    use TenancyTrait, Auditable;

    protected $guarded = ['id'];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function originalInvoice()
    {
        return $this->belongsTo(SalesInvoice::class, 'original_invoice_id');
    }

    public function items()
    {
        return $this->hasMany(SalesReturnItem::class);
    }
}
