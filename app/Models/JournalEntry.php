<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\TenancyTrait;
use Illuminate\Database\Eloquent\Model;

class JournalEntry extends Model
{
    use TenancyTrait, Auditable;

    protected $guarded = ['id'];

    public function items()
    {
        return $this->hasMany(JournalItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
