<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Tenant extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'subscription_starts_at' => 'datetime',
        'subscription_ends_at'   => 'datetime',
    ];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * Check if the tenant's subscription is currently active (not expired).
     */
    public function isSubscriptionActive(): bool
    {
        if (is_null($this->subscription_ends_at)) {
            return true; // No end date = lifetime / no restriction
        }
        return Carbon::now()->lessThanOrEqualTo($this->subscription_ends_at);
    }
}
