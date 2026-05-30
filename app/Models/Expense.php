<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\TenancyTrait;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    use TenancyTrait, Auditable;

    protected $guarded = ['id'];

    protected $casts = [
        'date' => 'date',
    ];

    public function category()
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
