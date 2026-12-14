<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\TenantSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class SettingsController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:manage settings', only: ['index', 'update']),
        ];
    }

    public function index()
    {
        $settings = [
            'company_name' => TenantSetting::get('company_name', Auth::user()->tenant->name),
            'company_email' => TenantSetting::get('company_email', Auth::user()->email),
            'company_phone' => TenantSetting::get('company_phone', ''),
            'company_address' => TenantSetting::get('company_address', ''),
            'currency' => TenantSetting::get('currency', 'SAR'),
            'tax_rate' => TenantSetting::get('tax_rate', '15'),
            'fiscal_lock_date' => TenantSetting::get('fiscal_lock_date', ''),
        ];

        return view('tenant.settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'company_name' => 'required|string',
            'company_email' => 'nullable|email',
            'company_phone' => 'nullable|string',
            'company_address' => 'nullable|string',
            'currency' => 'required|string|max:10',
            'tax_rate' => 'nullable|numeric|min:0|max:100',
            'fiscal_lock_date' => 'nullable|date',
        ]);

        foreach ($data as $key => $value) {
            TenantSetting::set($key, $value ?? '');
        }

        return redirect()->back()->with('success', ___('Settings updated successfully.'));
    }
}
