<?php

namespace App\Models;

use App\Traits\TenancyTrait;
use Illuminate\Database\Eloquent\Model;

class TenantSetting extends Model
{
    use TenancyTrait;

    protected $fillable = ['tenant_id', 'key', 'value'];

    /**
     * Helper to get a setting by key
     */
    public static function get($key, $default = null)
    {
        $setting = self::where('key', $key)->first();
        return $setting ? $setting->value : $default;
    }

    /**
     * Helper to set a setting
     */
    public static function set($key, $value)
    {
        return self::updateOrCreate(
            ['key' => $key, 'tenant_id' => auth()->user()->tenant_id ?? 0],
            ['value' => $value]
        );
    }
}
