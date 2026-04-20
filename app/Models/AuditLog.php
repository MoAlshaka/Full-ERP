<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    // Optionally we can use TenancyTrait here if we want strictly scoped logs
    // But since logs are often viewed comprehensively by super-admins, we might not always want it globally scoped.
    // However, for Tenant portal, it is required.
    use \App\Traits\TenancyTrait;

    protected $guarded = ['id'];

    const UPDATED_AT = null; // No need for updated_at in logs

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
