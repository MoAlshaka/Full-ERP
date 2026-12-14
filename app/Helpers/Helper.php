<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;

/**
 * Translate a message and add missing translation keys to language files.
 *
 * @param $key
 * @param array $replace
 * @return string|array|null
 */
if (!function_exists('___')) {
    function ___($key, array $replace = [])
    {
        $trans_slug = Str::slug($key, '_');

        if (Lang::has('lang.' . $trans_slug)) {

            return trans('lang.' . $trans_slug, $replace, app()->getLocale());
        }

        /* Add Language key to all files if not exist (local development only) */
        if (!app()->environment('local')) {
            foreach ($replace as $placeholder => $value) {
                $key = str_replace(':' . $placeholder, $value, $key);
            }

            return $key;
        }

        $allLanguages = File::directories(base_path('resources/lang'));
        foreach ($allLanguages as $language) {
            $filePath = $language . '/' . 'lang.php';

            if (File::exists($filePath)) {
                $translations = include $filePath;
            } else {
                $translations = [];
            }

            if (!array_key_exists($trans_slug, $translations)) {
                $translations[$trans_slug] = $key;
                File::put($filePath, "<?php\n\nreturn " . var_export($translations, true) . ";\n");
            }
        }

        foreach ($replace as $placeholder => $value) {
            $key = str_replace(':' . $placeholder, $value, $key);
        }

        return $key;
    }
}

/**
 * get full image url
 */
if (!function_exists('getImageUrl')) {
    function getImageUrl($image)
    {
        if (filter_var($image, FILTER_VALIDATE_URL)) {
            return $image;
        }
        if (Str::contains($image, 'images/')) {
            $directory = 'storage/';
        } else {
            $directory = 'storage/images/';
        }
        return $image ? asset($directory . $image) : null;
    }
}


/**
 * Store Image
 */
if (!function_exists('storeImage')) {
    function storeImage($image, $path)
    {
        $imageName = time() . '.' . $image->getClientOriginalExtension();
        $image->move(public_path($path), $imageName);
        return $imageName;
    }
}
/**
 * Check if the current route matches the given route or pattern.
 *
 * @param string|array $routes The route(s) or pattern(s) to check.
 * @param string $class The class to return if the route matches.
 * @return string
 */
if (!function_exists('isActiveRoute')) {
    function isActiveRoute($routes, $class = 'active', $slug = null)
    {
        $routes = (array)$routes; // Ensure $routes is an array
        foreach ($routes as $route) {
            // Check if the route name matches and if the slug matches (if passed)
            if (request()->routeIs($route)) {
                // Check if the slug is provided and matches the current route slug
                if ($slug && request()->route('slug') != $slug) {
                    return ''; // Return the class if both match
                }
                // If no slug is provided, just check if the route matches
                return $class;
            }
        }
        return '';
    }
}

/**
 * get current business type from the url
 */


/**
 * get current business type record from the url
 */
/**
 * Resolve the current tenant model or a specific tenant attribute/setting.
 */
if (!function_exists('tenant')) {
    function tenant(?string $key = null)
    {
        $user = auth()->user();
        $tenant = $user && method_exists($user, 'tenant') ? $user->tenant : null;

        if ($key === null) {
            return $tenant;
        }

        $settingMap = [
            'name' => 'company_name',
            'address' => 'company_address',
            'phone' => 'company_phone',
            'email' => 'company_email',
        ];

        if (isset($settingMap[$key])) {
            $settingVal = \App\Models\TenantSetting::get($settingMap[$key]);
            if ($settingVal !== null && $settingVal !== '') {
                return $settingVal;
            }
        }

        if ($tenant && isset($tenant->{$key}) && $tenant->{$key} !== '') {
            return $tenant->{$key};
        }

        return \App\Models\TenantSetting::get($key);
    }
}

/**
 * Get the current tenant's configured display currency.
 */
if (!function_exists('tenantCurrency')) {
    function tenantCurrency(): string
    {
        $code = \App\Models\TenantSetting::get('currency', 'SAR');

        return (string) ___($code);
    }
}

/**
 * Notify all users in a tenant.
 */
if (!function_exists('notifyTenant')) {
    function notifyTenant($tenantId, $title, $message, $actionUrl = null, $type = 'info')
    {
        if (app()->environment('testing')) {
            return;
        }

        try {
            \App\Jobs\NotifyTenantJob::dispatch($tenantId, $title, $message, $actionUrl, $type);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Tenant notification dispatch failed: ' . $e->getMessage(), [
                'tenant_id' => $tenantId,
                'title' => $title,
            ]);
        }
    }
}
