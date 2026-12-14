<?php

namespace App\Models;

use App\Traits\TenancyTrait;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class TaxRate extends Model
{
    use TenancyTrait, HasTranslations;

    public array $translatable = ['name'];

    protected $guarded = ['id'];

    protected $casts = [
        'rate' => 'decimal:4',
        'is_inclusive' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function outputAccount()
    {
        return $this->belongsTo(Account::class, 'output_account_id');
    }

    public function inputAccount()
    {
        return $this->belongsTo(Account::class, 'input_account_id');
    }
}
