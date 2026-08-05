<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;
use RuntimeException;

class TenantContext
{
    /**
     * Resolve the current tenant ID from the authenticated tenant user.
     */
    public static function id(): int
    {
        $tenantId = Auth::guard('web')->user()?->tenant_id;

        if (!$tenantId) {
            throw new RuntimeException('Tenant context is required.');
        }

        return (int) $tenantId;
    }

    /**
     * Resolve tenant ID when optional (e.g. artisan commands).
     */
    public static function optional(): ?int
    {
        $tenantId = Auth::guard('web')->user()?->tenant_id;

        return $tenantId ? (int) $tenantId : null;
    }
}
