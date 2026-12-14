<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\TenancyTrait;
use Illuminate\Database\Eloquent\Model;

class SalesInvoice extends Model
{
    use TenancyTrait, Auditable;

    protected $guarded = ['id'];

    protected $casts = [
        'date' => 'date',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function items()
    {
        return $this->hasMany(SalesInvoiceItem::class, 'sales_invoice_id');
    }

    public function delegate()
    {
        return $this->belongsTo(Delegate::class);
    }

    public function recurringInvoice()
    {
        return $this->belongsTo(RecurringInvoice::class);
    }

    public function quotation()
    {
        return $this->belongsTo(Quotation::class);
    }

    public function returns()
    {
        return $this->hasMany(SalesReturn::class, 'original_invoice_id');
    }
}
