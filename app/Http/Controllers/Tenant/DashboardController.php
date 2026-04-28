<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\SalesInvoice;
use App\Models\PurchaseInvoice;
use App\Models\Lead;
use App\Models\Employee;
use App\Models\AuditLog;
use App\Models\ProductionOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class DashboardController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            // Dashboard should be accessible by all authenticated tenant users
        ];
    }

    public function index()
    {
        $tenantId = Auth::user()->tenant_id;
        $now = Carbon::now();

        // 1. Stats Cards (Current Month)
        $totalSales = SalesInvoice::where('tenant_id', $tenantId)
            ->whereMonth('date', $now->month)
            ->whereYear('date', $now->year)
            ->sum('total_amount');

        $totalPurchases = PurchaseInvoice::where('tenant_id', $tenantId)
            ->whereMonth('date', $now->month)
            ->whereYear('date', $now->year)
            ->sum('total_amount');

        $activeLeads = Lead::where('tenant_id', $tenantId)->count();
        $totalEmployees = Employee::where('tenant_id', $tenantId)->count();

        // 2. Chart Data: Sales vs Purchases (Last 6 Months)
        $months = [];
        $salesData = [];
        $purchasesData = [];

        for ($i = 5; $i >= 0; $i--) {
            $monthDate = Carbon::now()->subMonths($i);
            $months[] = $monthDate->format('M Y');
            
            $salesData[] = SalesInvoice::where('tenant_id', $tenantId)
                ->whereMonth('date', $monthDate->month)
                ->whereYear('date', $monthDate->year)
                ->sum('total_amount');
                
            $purchasesData[] = PurchaseInvoice::where('tenant_id', $tenantId)
                ->whereMonth('date', $monthDate->month)
                ->whereYear('date', $monthDate->year)
                ->sum('total_amount');
        }

        // 3. Leads Data
        $leadsCount = Lead::where('tenant_id', $tenantId)->count();

        // 4. Production Orders
        $productionCount = ProductionOrder::where('tenant_id', $tenantId)->count();

        // 5. Recent Activity
        $recentLogs = AuditLog::where('tenant_id', $tenantId)
            ->with('user')
            ->latest()
            ->take(6)
            ->get();

        return view('tenant.dashboard', compact(
            'totalSales', 'totalPurchases', 'activeLeads', 'totalEmployees',
            'months', 'salesData', 'purchasesData', 'recentLogs', 'leadsCount', 'productionCount'
        ));
    }
}
