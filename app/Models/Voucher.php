<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\TenancyTrait;
use Illuminate\Database\Eloquent\Model;

class Voucher extends Model
{
    use TenancyTrait, Auditable;

    protected $guarded = ['id'];

    public function safeAccount()
    {
        return $this->belongsTo(Account::class, 'safe_account_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function otherAccount()
    {
        return $this->belongsTo(Account::class, 'other_account_id');
    }
}
