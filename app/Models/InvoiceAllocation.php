<?php

namespace App\Models;

use App\Traits\TenancyTrait;
use Illuminate\Database\Eloquent\Model;

class InvoiceAllocation extends Model
{
    use TenancyTrait;

    protected $guarded = ['id'];

    protected $casts = [
        'allocated_at' => 'date',
    ];
}
