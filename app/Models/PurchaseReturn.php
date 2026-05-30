<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\TenancyTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseReturn extends Model
{
    use HasFactory, TenancyTrait, Auditable;

    protected $fillable = [
        'tenant_id',
        'supplier_id',
        'warehouse_id',
        'original_invoice_id',
        'date',
        'return_no',
        'total_amount',
        'tax_amount',
        'discount_amount',
        'notes',
        'status',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function items()
    {
        return $this->hasMany(PurchaseReturnItem::class);
    }

    public function originalInvoice()
    {
        return $this->belongsTo(PurchaseInvoice::class, 'original_invoice_id');
    }
}
