<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\TenancyTrait;
use Illuminate\Database\Eloquent\Model;

class Quotation extends Model
{
    use TenancyTrait, Auditable;

    protected $guarded = ['id'];

    protected $casts = [
        'date' => 'date',
        'valid_until' => 'date',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function items()
    {
        return $this->hasMany(QuotationItem::class);
    }

    public function salesInvoice()
    {
        return $this->hasOne(SalesInvoice::class);
    }
}
