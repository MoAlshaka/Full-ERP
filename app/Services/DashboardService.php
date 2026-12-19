<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\Lead;
use App\Models\ProductionOrder;
use App\Models\PurchaseInvoice;
use App\Models\SalesInvoice;
use App\Models\TenantSetting;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public function __construct(
        protected ProductService $productService,
        protected AccountingService $accountingService,
        protected AccountResolver $accountResolver
    ) {}

    public function getDashboardData(int $tenantId): array
    {
        $now = Carbon::now();
        $asOfDate = $now->format('Y-m-d');
        $firstOfMonth = $now->copy()->startOfMonth()->format('Y-m-d');
        $lastOfMonth = $now->copy()->endOfMonth()->format('Y-m-d');

        $prevMonth = $now->copy()->startOfMonth()->subMonth();
        $prevFirst = $prevMonth->copy()->startOfMonth()->format('Y-m-d');
        $prevLast = $prevMonth->copy()->endOfMonth()->format('Y-m-d');

        $leadsCount = Lead::where('tenant_id', $tenantId)->count();
        $chartData = $this->getChartData($tenantId, $now);

        // Task 7 & 8: Revenue & Operating Expenses from the GL (Profit & Loss)
        $plCurrent = TenantContext::runFor($tenantId, fn () => $this->accountingService->getProfitAndLoss($firstOfMonth, $lastOfMonth));
        $plPrev = TenantContext::runFor($tenantId, fn () => $this->accountingService->getProfitAndLoss($prevFirst, $prevLast));

        $monthRevenue = round((float) ($plCurrent['total_revenue'] ?? 0), 2);
        $monthRevenuePrev = round((float) ($plPrev['total_revenue'] ?? 0), 2);
        $monthRevenueChange = $monthRevenuePrev > 0.001
            ? round((($monthRevenue - $monthRevenuePrev) / $monthRevenuePrev) * 100, 1)
            : null;

        $operatingExpenses = round((float) ($plCurrent['total_expenses'] ?? 0), 2);

        // Task 8: Purchases card reads directly from the chart's last month point (one source!)
        $purchasesSeries = $chartData['purchases'];
        $totalPurchases = round((float) end($purchasesSeries), 2);
        $purchasesPrev = count($purchasesSeries) >= 2 ? round((float) $purchasesSeries[count($purchasesSeries) - 2], 2) : 0.0;
        $purchasesChange = $purchasesPrev > 0.001
            ? round((($totalPurchases - $purchasesPrev) / $purchasesPrev) * 100, 1)
            : null;

        // Task 9: Active production orders (pending or in_progress only)
        $activeProductionCount = ProductionOrder::where('tenant_id', $tenantId)
            ->whereIn('status', ['pending', 'in_progress'])
            ->count();

        // Task 10: Five financial cards directly from the ledger via getAccountBalance()
        $financialCards = $this->getLedgerFinancialCards($tenantId, $asOfDate);

        // Task 11: Split negative stock errors from normal low-stock alerts
        $lowStockProducts = TenantContext::runFor($tenantId, fn () => $this->productService->getLowStockProducts(10));
        $negativeStockProducts = TenantContext::runFor($tenantId, fn () => $this->productService->getNegativeStockProducts(10));

        // Task 12: Sample data flag
        $isDemoData = (bool) TenantContext::runFor($tenantId, fn () => TenantSetting::get('demo_data', false));

        return [
            'asOfDate' => $asOfDate,
            'isDemoData' => $isDemoData,
            'monthRevenue' => $monthRevenue,
            'monthRevenuePrev' => $monthRevenuePrev,
            'monthRevenueChange' => $monthRevenueChange,
            'totalSales' => $monthRevenue, // kept for backward compatibility
            'totalPurchases' => $totalPurchases,
            'purchasesPrev' => $purchasesPrev,
            'purchasesChange' => $purchasesChange,
            'operatingExpenses' => $operatingExpenses,
            'financialCards' => $financialCards,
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
            'productionCount' => $activeProductionCount,
            'topProducts' => $this->getTopProducts($tenantId, $now),
            'topCustomers' => $this->getTopCustomers($tenantId, $now),
            'lowStockProducts' => $lowStockProducts,
            'negativeStockProducts' => $negativeStockProducts,
        ];
    }

    /**
     * Resolve and sum ledger balances for the 5 executive financial cards.
     * Returns null for any card whose required mapping key is missing so the UI shows a dash.
     */
    protected function getLedgerFinancialCards(int $tenantId, string $asOfDate): array
    {
        $sumKeys = function (array $keys, bool $requireAll = true) use ($tenantId, $asOfDate): ?float {
            $accountIds = [];
            foreach ($keys as $key) {
                try {
                    $acc = $this->accountResolver->resolve($key, null, null, $tenantId);
                    $accountIds[$acc->id] = $acc->id;
                } catch (\Throwable $e) {
                    if ($requireAll) {
                        return null;
                    }
                }
            }

            if (empty($accountIds)) {
                return null;
            }

            $total = 0.0;
            foreach ($accountIds as $accountId) {
                $total += (float) $this->accountingService->getAccountBalance($accountId, $asOfDate, $tenantId);
            }

            return round($total, 2);
        };

        $singleKey = function (string $key) use ($tenantId, $asOfDate): ?float {
            try {
                $acc = $this->accountResolver->resolve($key, null, null, $tenantId);
                return round((float) $this->accountingService->getAccountBalance($acc->id, $asOfDate, $tenantId), 2);
            } catch (\Throwable $e) {
                return null;
            }
        };

        $vatOutput = $singleKey('vat_output');
        $vatInput = $singleKey('vat_input');
        $vatPosition = ($vatOutput !== null && $vatInput !== null)
            ? round($vatOutput - $vatInput, 2)
            : null;

        return [
            'cash' => $sumKeys(['cash', 'bank'], true),
            'receivables' => $singleKey('ar'),
            'payables' => $singleKey('ap'),
            'inventory_value' => $sumKeys(['inventory', 'inventory_raw', 'inventory_finished', 'inventory_wip'], true),
            'vat_position' => $vatPosition,
        ];
    }

    protected function getChartData(int $tenantId, ?Carbon $now = null): array
    {
        $baseMonth = ($now ? $now->copy() : Carbon::now())->startOfMonth();
        $months = [];
        $monthKeys = [];

        for ($i = 5; $i >= 0; $i--) {
            $monthDate = $baseMonth->copy()->subMonths($i);
            $months[] = $monthDate->format('M Y');
            $monthKeys[] = $monthDate->format('Y-n');
        }

        $startDate = $baseMonth->copy()->subMonths(5)->startOfMonth()->format('Y-m-d');

        $salesByMonth = $this->aggregateMonthlyTotals(
            SalesInvoice::query()->where('tenant_id', $tenantId)->where('status', 'completed'),
            $startDate
        );
        $purchasesByMonth = $this->aggregateMonthlyTotals(
            PurchaseInvoice::query()->where('tenant_id', $tenantId)->where('status', 'completed'),
            $startDate
        );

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
