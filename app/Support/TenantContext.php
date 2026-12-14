<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;
use RuntimeException;

class TenantContext
{
    /**
     * Explicit tenant override for background jobs / CLI / scoped execution.
     */
    private static ?int $overrideTenantId = null;

    /**
     * Execute a callback within an explicit tenant context without logging in a user,
     * and always restore the previous tenant context afterwards.
     */
    public static function runFor(int $tenantId, callable $callback): mixed
    {
        $previousOverride = self::$overrideTenantId;
        $previousTeamId = function_exists('getPermissionsTeamId') ? getPermissionsTeamId() : null;

        self::$overrideTenantId = $tenantId;
        if (function_exists('setPermissionsTeamId')) {
            setPermissionsTeamId($tenantId);
        }

        try {
            return $callback();
        } finally {
            self::$overrideTenantId = $previousOverride;
            if (function_exists('setPermissionsTeamId')) {
                setPermissionsTeamId($previousTeamId);
            }
        }
    }

    /**
     * Resolve the current tenant ID from the explicit override or authenticated tenant user.
     */
    public static function id(): int
    {
        $tenantId = self::optional();

        if (!$tenantId) {
            throw new RuntimeException('Tenant context is required.');
        }

        return $tenantId;
    }

    /**
     * Resolve tenant ID when optional (e.g. artisan commands).
     */
    public static function optional(): ?int
    {
        if (self::$overrideTenantId !== null) {
            return self::$overrideTenantId;
        }

        $tenantId = Auth::guard('web')->user()?->tenant_id;

        return $tenantId ? (int) $tenantId : null;
    }
}
