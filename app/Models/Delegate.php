<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\TenancyTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Delegate extends Model
{
    use HasFactory, TenancyTrait, Auditable;

    protected $fillable = [
        'tenant_id',
        'name',
        'phone',
        'commission_type',
        'commission_value',
        'status',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function salesInvoices()
    {
        return $this->hasMany(SalesInvoice::class);
    }
}
