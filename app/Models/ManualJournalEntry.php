<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\TenancyTrait;
use Illuminate\Database\Eloquent\Model;

class ManualJournalEntry extends Model
{
    use TenancyTrait, Auditable;

    protected $guarded = ['id'];

    public function journalEntry()
    {
        return $this->belongsTo(JournalEntry::class);
    }
}
