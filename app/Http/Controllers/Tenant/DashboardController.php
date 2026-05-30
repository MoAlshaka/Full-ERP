<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\Lead;
use App\Models\ProductionOrder;
use App\Models\PurchaseInvoice;
use App\Models\SalesInvoice;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            // Dashboard should be accessible by all authenticated tenant users
        ];
    }

    protected \App\Services\ProductService $productService;

    public function __construct(\App\Services\ProductService $productService)
    {
        $this->productService = $productService;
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

        // 6. Top 5 Products (Current Month)
        $topProducts = DB::table('sales_invoice_items')
            ->join('sales_invoices', 'sales_invoices.id', '=', 'sales_invoice_items.sales_invoice_id')
            ->join('products', 'products.id', '=', 'sales_invoice_items.product_id')
            ->where('sales_invoices.tenant_id', $tenantId)
            ->whereMonth('sales_invoices.date', $now->month)
            ->whereYear('sales_invoices.date', $now->year)
            ->select('products.name', DB::raw('SUM(sales_invoice_items.quantity) as total_qty'), DB::raw('SUM(sales_invoice_items.subtotal) as total_sales'))
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('total_sales')
            ->limit(5)
            ->get();

        // 7. Top 5 Customers (Current Month)
        $topCustomers = DB::table('sales_invoices')
            ->join('customers', 'customers.id', '=', 'sales_invoices.customer_id')
            ->where('sales_invoices.tenant_id', $tenantId)
            ->whereMonth('sales_invoices.date', $now->month)
            ->whereYear('sales_invoices.date', $now->year)
            ->select('customers.name', DB::raw('SUM(sales_invoices.total_amount) as total_sales'), DB::raw('COUNT(sales_invoices.id) as total_invoices'))
            ->groupBy('customers.id', 'customers.name')
            ->orderByDesc('total_sales')
            ->limit(5)
            ->get();

        // 8. Low Stock Alerts (Using ProductService)
        $lowStockProducts = $this->productService->getLowStockProducts(10);

        return view('tenant.dashboard', compact(
            'totalSales',
            'totalPurchases',
            'activeLeads',
            'totalEmployees',
            'months',
            'salesData',
            'purchasesData',
            'recentLogs',
            'leadsCount',
            'productionCount',
            'topProducts',
            'topCustomers',
            'lowStockProducts'
        ));
    }
}
