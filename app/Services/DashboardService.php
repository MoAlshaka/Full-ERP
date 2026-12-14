<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\Lead;
use App\Models\ProductionOrder;
use App\Models\PurchaseInvoice;
use App\Models\SalesInvoice;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public function __construct(
        protected ProductService $productService
    ) {}

    public function getDashboardData(int $tenantId): array
    {
        $now = Carbon::now();
        $leadsCount = Lead::where('tenant_id', $tenantId)->count();
        $chartData = $this->getChartData($tenantId);

        return [
            'totalSales' => (float) SalesInvoice::where('tenant_id', $tenantId)
                ->where('status', 'completed')
                ->whereMonth('date', $now->month)
                ->whereYear('date', $now->year)
                ->sum('total_amount'),
            'totalPurchases' => (float) PurchaseInvoice::where('tenant_id', $tenantId)
                ->where('status', 'completed')
                ->whereMonth('date', $now->month)
                ->whereYear('date', $now->year)
                ->sum('total_amount'),
            'activeLeads' => $leadsCount,
            'totalEmployees' => Employee::where('tenant_id', $tenantId)->count(),
            'months' => $chartData['months'],
            'salesData' => $chartData['sales'],
            'purchasesData' => $chartData['purchases'],
            'recentLogs' => AuditLog::where('tenant_id', $tenantId)
                ->with('user')
                ->latest()
                ->take(6)
                ->get(),
            'leadsCount' => $leadsCount,
            'productionCount' => ProductionOrder::where('tenant_id', $tenantId)->count(),
            'topProducts' => $this->getTopProducts($tenantId, $now),
            'topCustomers' => $this->getTopCustomers($tenantId, $now),
            'lowStockProducts' => $this->productService->getLowStockProducts(10),
        ];
    }

    protected function getChartData(int $tenantId): array
    {
        $months = [];
        $monthKeys = [];

        for ($i = 5; $i >= 0; $i--) {
            $monthDate = Carbon::now()->subMonths($i);
            $months[] = $monthDate->format('M Y');
            $monthKeys[] = $monthDate->format('Y-n');
        }

        $startDate = Carbon::now()->subMonths(5)->startOfMonth()->format('Y-m-d');

        $salesByMonth = $this->aggregateMonthlyTotals(SalesInvoice::query()->where('tenant_id', $tenantId)->where('status', 'completed'), $startDate);
        $purchasesByMonth = $this->aggregateMonthlyTotals(PurchaseInvoice::query()->where('tenant_id', $tenantId)->where('status', 'completed'), $startDate);

        return [
            'months' => $months,
            'sales' => collect($monthKeys)->map(fn ($key) => (float) ($salesByMonth[$key] ?? 0))->all(),
            'purchases' => collect($monthKeys)->map(fn ($key) => (float) ($purchasesByMonth[$key] ?? 0))->all(),
        ];
    }

    protected function aggregateMonthlyTotals($query, string $startDate): array
    {
        $driver = DB::getDriverName();

        if ($driver === 'sqlite') {
            return $query
                ->where('date', '>=', $startDate)
                ->get(['date', 'total_amount'])
                ->groupBy(fn ($row) => Carbon::parse($row->date)->format('Y-n'))
                ->map(fn ($group) => (float) $group->sum('total_amount'))
                ->all();
        }

        return $query
            ->where('date', '>=', $startDate)
            ->selectRaw('YEAR(date) as year, MONTH(date) as month, SUM(total_amount) as total')
            ->groupBy('year', 'month')
            ->get()
            ->mapWithKeys(fn ($row) => ["{$row->year}-{$row->month}" => (float) $row->total])
            ->all();
    }

    protected function getTopProducts(int $tenantId, Carbon $now): Collection
    {
        $locale = app()->getLocale();

        return DB::table('sales_invoice_items')
            ->join('sales_invoices', 'sales_invoices.id', '=', 'sales_invoice_items.sales_invoice_id')
            ->join('products', 'products.id', '=', 'sales_invoice_items.product_id')
            ->where('sales_invoices.tenant_id', $tenantId)
            ->where('sales_invoices.status', 'completed')
            ->whereMonth('sales_invoices.date', $now->month)
            ->whereYear('sales_invoices.date', $now->year)
            ->select(
                'products.name',
                DB::raw('SUM(sales_invoice_items.quantity) as total_qty'),
                DB::raw('SUM(sales_invoice_items.subtotal) as total_sales')
            )
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('total_sales')
            ->limit(5)
            ->get()
            ->map(function ($row) use ($locale) {
                $decoded = is_string($row->name) ? json_decode($row->name, true) : null;
                if (is_array($decoded)) {
                    $row->name = $decoded[$locale] ?? $decoded['ar'] ?? $decoded['en'] ?? reset($decoded);
                }

                return $row;
            });
    }

    protected function getTopCustomers(int $tenantId, Carbon $now): Collection
    {
        return DB::table('sales_invoices')
            ->join('customers', 'customers.id', '=', 'sales_invoices.customer_id')
            ->where('sales_invoices.tenant_id', $tenantId)
            ->where('sales_invoices.status', 'completed')
            ->whereMonth('sales_invoices.date', $now->month)
            ->whereYear('sales_invoices.date', $now->year)
            ->select(
                'customers.name',
                DB::raw('SUM(sales_invoices.total_amount) as total_sales'),
                DB::raw('COUNT(sales_invoices.id) as total_invoices')
            )
            ->groupBy('customers.id', 'customers.name')
            ->orderByDesc('total_sales')
            ->limit(5)
            ->get();
    }
}
