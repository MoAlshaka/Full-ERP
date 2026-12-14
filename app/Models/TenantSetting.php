<?php

namespace App\Models;

use App\Traits\TenancyTrait;
use Illuminate\Database\Eloquent\Model;

class TenantSetting extends Model
{
    use TenancyTrait;

    protected $guarded = ['id'];

    /**
     * Helper to get a setting by key
     */
    public static function get($key, $default = null)
    {
        $setting = self::where('key', $key)->first();
        return $setting ? $setting->value : $default;
    }

    /**
     * Helper to set a setting (requires an active tenant context; never writes tenant_id = 0).
     */
    public static function set($key, $value, ?int $tenantId = null)
    {
        $resolvedTenantId = $tenantId ?? \App\Support\TenantContext::id();

        return self::updateOrCreate(
            ['key' => $key, 'tenant_id' => $resolvedTenantId],
            ['value' => $value]
        );
    }
}
