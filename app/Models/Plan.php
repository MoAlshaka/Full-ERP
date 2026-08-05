<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'price',
        'duration_in_months',
        'status',
    ];

    protected $casts = [
        'status' => 'boolean',
        'price'  => 'decimal:2',
    ];

    /**
     * A plan can have many tenants.
     */
    public function tenants()
    {
        return $this->hasMany(Tenant::class);
    }

    /**
     * Scope to only active plans.
     */
    public function scopeActive($query)
    {
        return $query->where('status', true);
    }
}
