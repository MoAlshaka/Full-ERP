<?php

namespace App\Models;

use Illuminate\Notifications\DatabaseNotification as LaravelDatabaseNotification;

class DatabaseNotification extends LaravelDatabaseNotification
{
    /**
     * Notifications use UUID string primary keys assigned on creation;
     * do not guard 'id' or Laravel will strip it and trigger SQL 1364.
     */
    protected $guarded = [];

    /**
     * Scope a query to only include notifications for a specific tenant.
     */
    public function scopeForTenant($query, $tenantId)
    {
        return $query->where('tenant_id', $tenantId);
    }
}
