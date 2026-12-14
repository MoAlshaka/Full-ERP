<?php

namespace App\Models;

use App\Traits\TenancyTrait;
use Illuminate\Database\Eloquent\Model;

class FiscalPeriod extends Model
{
    use TenancyTrait;

    protected $guarded = ['id'];

    protected $casts = [
        'starts_on' => 'date',
        'ends_on' => 'date',
        'closed_at' => 'datetime',
    ];

    public function closingEntry()
    {
        return $this->belongsTo(JournalEntry::class, 'closing_entry_id');
    }
}
