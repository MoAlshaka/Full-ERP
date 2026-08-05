<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            [
                'label' => ___('Total Tenants'),
                'value' => Tenant::count(),
                'icon' => 'fas fa-building',
                'color' => 'primary',
                'trend' => '+12%',
            ],
            [
                'label' => ___('Total Users'),
                'value' => User::count(),
                'icon' => 'fas fa-users',
                'color' => 'success',
                'trend' => '+5%',
            ],
            [
                'label' => ___('Active Plans'),
                'value' => Tenant::where('status', 'active')->count(),
                'icon' => 'fas fa-gem',
                'color' => 'purple',
                'trend' => ___('Stable'),
            ],
            [
                'label' => ___('Platform Revenue'),
                'value' => '$12,450',
                'icon' => 'fas fa-wallet',
                'color' => 'info',
                'trend' => '+18%',
            ],
        ];

        $recentTenants = Tenant::with('plan')->latest()->take(5)->get();

        return view('admin.dashboard', compact('stats', 'recentTenants'));
    }
}
