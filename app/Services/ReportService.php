<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Delegate;
use App\Models\InventoryMovement;
use App\Models\PurchaseInvoice;
use App\Models\SalesInvoice;
use App\Models\Supplier;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;
use Mpdf\Mpdf;

class ReportService
{
    /**
     * Generate PDF report
     */
    public function generatePDF($view, $data, $filename)
    {
        $html = view($view, $data)->render();

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'orientation' => 'L',
            'margin_left' => 10,
            'margin_right' => 10,
            'margin_top' => 10,
            'margin_bottom' => 10,
            'default_font' => 'dejavusans',
        ]);

        if (app()->getLocale() == 'ar') {
            $mpdf->SetDirectionality('rtl');
            $mpdf->SetRTL(true);
        }

        $mpdf->WriteHTML($html);

        return $mpdf->Output($filename . '.pdf', 'D');
    }

    /**
     * Generate Excel report
     */
    public function generateExcel($export, $filename)
    {
        return Excel::download($export, $filename . '.xlsx');
    }

    /**
     * Get sales analysis line items for export.
     */
    public function getSalesAnalysis($fromDate, $toDate, $groupBy = 'date'): Collection
    {
        $invoices = SalesInvoice::with(['customer', 'items.product.category', 'delegate'])
            ->where('status', 'completed')
            ->whereBetween('date', [$fromDate, $toDate])
            ->get();

        $rows = collect();

        foreach ($invoices as $invoice) {
            foreach ($invoice->items as $item) {
                $groupName = match ($groupBy) {
                    'customer' => $invoice->customer?->name ?? ___('Walk-in Customer'),
                    'delegate' => $invoice->delegate?->name ?? ___('Direct Sale'),
                    'category' => $item->product?->category?->name ?? ___('Uncategorized'),
                    default => $invoice->date,
                };

                $rows->push([
                    'date' => $invoice->date,
                    'invoice_no' => $invoice->invoice_no,
                    'customer_name' => $invoice->customer?->name,
                    'product_name' => $item->product?->name,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'subtotal' => $item->subtotal,
                    'group_name' => $groupName,
                ]);
            }
        }

        return $rows;
    }

    /**
     * Build aggregated sales analysis for the on-screen report.
     */
    public function getSalesAnalysisSummary(string $fromDate, string $toDate, string $groupBy = 'date'): array
    {
        $relations = ['customer', 'items.product.category'];
        if ($groupBy === 'delegate') {
            $relations[] = 'delegate';
        }

        $invoices = SalesInvoice::with($relations)
            ->where('status', 'completed')
            ->whereBetween('date', [$fromDate, $toDate])
            ->get();

        $totalSales = $invoices->sum('total_amount');
        $totalTax = $invoices->sum('tax_amount');
        $totalNet = $totalSales - $totalTax;

        if ($groupBy === 'date') {
            $reportData = $invoices->groupBy('date')->map(function ($group, $date) {
                return [
                    'label' => Carbon::parse($date)->format('d/m/Y'),
                    'count' => $group->count(),
                    'net' => $group->sum('total_amount') - $group->sum('tax_amount'),
                    'tax' => $group->sum('tax_amount'),
                    'total' => $group->sum('total_amount'),
                ];
            })->sortBy('label')->values();
        } elseif ($groupBy === 'customer') {
            $reportData = $invoices->groupBy('customer_id')->map(function ($group) {
                $customer = $group->first()->customer;

                return [
                    'label' => $customer ? $customer->name : ___('Walk-in Customer'),
                    'count' => $group->count(),
                    'net' => $group->sum('total_amount') - $group->sum('tax_amount'),
                    'tax' => $group->sum('tax_amount'),
                    'total' => $group->sum('total_amount'),
                ];
            })->sortByDesc('total')->values();
        } elseif ($groupBy === 'delegate') {
            $reportData = $invoices->groupBy('delegate_id')->map(function ($group) {
                $delegate = $group->first()->delegate;

                return [
                    'label' => $delegate ? $delegate->name : ___('Direct Sale'),
                    'count' => $group->count(),
                    'net' => $group->sum('total_amount') - $group->sum('tax_amount'),
                    'tax' => $group->sum('tax_amount'),
                    'total' => $group->sum('total_amount'),
                ];
            })->sortByDesc('total')->values();
        } else {
            $allItems = $invoices->flatMap->items;
            $reportData = $allItems->groupBy(fn ($item) => $item->product?->category_id ?? 0)->map(function ($group) {
                $category = $group->first()->product?->category;

                return [
                    'label' => $category ? $category->name : ___('Uncategorized'),
                    'count' => $group->sum('quantity'),
                    'net' => $group->sum('subtotal'),
                    'tax' => 0,
                    'total' => $group->sum('subtotal'),
                ];
            })->sortByDesc('total')->values();
        }

        return compact('reportData', 'totalSales', 'totalTax', 'totalNet');
    }

    /**
     * Build inventory movement report with running balance.
     */
    public function getInventoryMovementReport(
        string $fromDate,
        string $toDate,
        ?int $productId = null,
        ?int $warehouseId = null
    ): array {
        $movements = collect();
        $openingBalance = 0;

        if ($productId) {
            $query = InventoryMovement::with(['product', 'warehouse', 'user'])
                ->where('product_id', $productId);

            if ($warehouseId) {
                $query->where('warehouse_id', $warehouseId);
            }

            $openingBalance = (clone $query)->whereDate('created_at', '<', $fromDate)->sum('quantity');
            $runningBalance = $openingBalance;

            $movements = $query->whereBetween('created_at', [
                Carbon::parse($fromDate)->startOfDay(),
                Carbon::parse($toDate)->endOfDay(),
            ])
                ->orderBy('created_at')
                ->get()
                ->map(function ($movement) use (&$runningBalance) {
                    $runningBalance += $movement->quantity;
                    $movement->running_balance = $runningBalance;

                    return $movement;
                });
        }

        return compact('movements', 'openingBalance');
    }

    /**
     * Build accounts receivable aging buckets.
     */
    public function getAgingReceivableSummary(string $asOfDate): array
    {
        $asOf = Carbon::parse($asOfDate);

        $customers = Customer::whereHas('invoices', function ($query) use ($asOfDate) {
            $query->where('status', 'completed')
                ->whereIn('payment_status', ['unpaid', 'partial'])
                ->where('date', '<=', $asOfDate);
        })->with(['invoices' => function ($query) use ($asOfDate) {
            $query->where('status', 'completed')
                ->whereIn('payment_status', ['unpaid', 'partial'])
                ->where('date', '<=', $asOfDate);
        }])->get();

        $aging = $customers->map(function ($customer) use ($asOf) {
            $buckets = ['current' => 0, 'days_1_30' => 0, 'days_31_60' => 0, 'days_61_90' => 0, 'over_90' => 0];
            $total = 0;

            foreach ($customer->invoices as $invoice) {
                $outstanding = $invoice->due_amount;
                if ($outstanding <= 0) {
                    continue;
                }

                $daysPast = Carbon::parse($invoice->date)->diffInDays($asOf);
                $total += $outstanding;
                $bucket = match (true) {
                    $daysPast <= 0 => 'current',
                    $daysPast <= 30 => 'days_1_30',
                    $daysPast <= 60 => 'days_31_60',
                    $daysPast <= 90 => 'days_61_90',
                    default => 'over_90',
                };
                $buckets[$bucket] += $outstanding;
            }

            return array_merge($buckets, [
                'customer' => $customer,
                'total' => $total,
                'invoices' => $customer->invoices,
            ]);
        })->filter(fn ($row) => $row['total'] > 0)->sortByDesc('total')->values();

        $grandTotals = [
            'current' => $aging->sum('current'),
            'days_1_30' => $aging->sum('days_1_30'),
            'days_31_60' => $aging->sum('days_31_60'),
            'days_61_90' => $aging->sum('days_61_90'),
            'over_90' => $aging->sum('over_90'),
            'total' => $aging->sum('total'),
        ];

        return compact('aging', 'grandTotals');
    }

    /**
     * Build accounts payable aging buckets.
     */
    public function getAgingPayableSummary(string $asOfDate): array
    {
        $asOf = Carbon::parse($asOfDate);

        $suppliers = Supplier::whereHas('invoices', function ($query) use ($asOfDate) {
            $query->where('status', 'completed')
                ->whereIn('payment_status', ['unpaid', 'partial'])
                ->where('date', '<=', $asOfDate);
        })->with(['invoices' => function ($query) use ($asOfDate) {
            $query->where('status', 'completed')
                ->whereIn('payment_status', ['unpaid', 'partial'])
                ->where('date', '<=', $asOfDate);
        }])->get();

        $aging = $suppliers->map(function ($supplier) use ($asOf) {
            $buckets = ['current' => 0, 'days_1_30' => 0, 'days_31_60' => 0, 'days_61_90' => 0, 'over_90' => 0];
            $total = 0;

            foreach ($supplier->invoices as $invoice) {
                $outstanding = $invoice->due_amount ?? ($invoice->total_amount - ($invoice->paid_amount ?? 0));
                if ($outstanding <= 0) {
                    continue;
                }

                $daysPast = Carbon::parse($invoice->date)->diffInDays($asOf);
                $total += $outstanding;
                $bucket = match (true) {
                    $daysPast <= 0 => 'current',
                    $daysPast <= 30 => 'days_1_30',
                    $daysPast <= 60 => 'days_31_60',
                    $daysPast <= 90 => 'days_61_90',
                    default => 'over_90',
                };
                $buckets[$bucket] += $outstanding;
            }

            return array_merge($buckets, [
                'supplier' => $supplier,
                'total' => $total,
                'invoices' => $supplier->invoices,
            ]);
        })->filter(fn ($row) => $row['total'] > 0)->sortByDesc('total')->values();

        $grandTotals = [
            'current' => $aging->sum('current'),
            'days_1_30' => $aging->sum('days_1_30'),
            'days_31_60' => $aging->sum('days_31_60'),
            'days_61_90' => $aging->sum('days_61_90'),
            'over_90' => $aging->sum('over_90'),
            'total' => $aging->sum('total'),
        ];

        return compact('aging', 'grandTotals');
    }

    /**
     * Build delegate commission summary for the on-screen report.
     */
    public function getDelegateCommissionSummary(
        string $fromDate,
        string $toDate,
        ?int $delegateId = null,
        bool $showAll = false
    ): array {
        $delegates = Delegate::orderBy('name')->get();

        $query = Delegate::with(['salesInvoices' => function ($relation) use ($fromDate, $toDate) {
            $relation->where('status', 'completed')
                ->whereBetween('date', [$fromDate, $toDate]);
        }]);

        if ($delegateId) {
            $query->where('id', $delegateId);
        }

        $delegateStats = $query->get()->map(function ($delegate) {
            $invoices = $delegate->salesInvoices;
            $totalSales = $invoices->sum('total_amount');
            $totalPaid = $invoices->sum('paid_amount');
            $invoiceCount = $invoices->count();

            $commission = $delegate->commission_type === 'percentage'
                ? ($totalSales * $delegate->commission_value) / 100
                : $invoiceCount * $delegate->commission_value;

            return [
                'id' => $delegate->id,
                'name' => $delegate->name,
                'phone' => $delegate->phone,
                'commission_type' => $delegate->commission_type,
                'commission_value' => $delegate->commission_value,
                'invoice_count' => $invoiceCount,
                'total_sales' => $totalSales,
                'total_paid' => $totalPaid,
                'commission' => round($commission, 2),
                'status' => $delegate->status,
                'invoices' => $invoices,
            ];
        })->filter(fn ($row) => $showAll || $row['invoice_count'] > 0);

        return compact('delegateStats', 'delegates');
    }

    /**
     * Get inventory movement data for export.
     */
    public function getInventoryMovement($fromDate, $toDate, $productId = null, $warehouseId = null): Collection
    {
        $query = InventoryMovement::with(['product', 'warehouse', 'user'])
            ->whereBetween('created_at', [
                Carbon::parse($fromDate)->startOfDay(),
                Carbon::parse($toDate)->endOfDay(),
            ]);

        if ($productId) {
            $query->where('product_id', $productId);
        }

        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }

        return $query->orderBy('created_at')->get()->map(function ($movement) {
            return [
                'created_at' => $movement->created_at?->format('Y-m-d H:i:s'),
                'product_name' => $movement->product?->name,
                'sku' => $movement->product?->sku,
                'warehouse_name' => $movement->warehouse?->name,
                'type' => $movement->type,
                'quantity' => $movement->quantity,
                'reference_id' => $movement->reference_id,
                'user_name' => $movement->user?->name,
                'notes' => $movement->notes,
            ];
        });
    }

    /**
     * Get aging receivable data.
     */
    public function getAgingReceivable(): Collection
    {
        return SalesInvoice::with('customer')
            ->where('status', 'completed')
            ->whereIn('payment_status', ['unpaid', 'partial'])
            ->where('due_amount', '>', 0)
            ->get()
            ->map(function ($invoice) {
                return [
                    'customer_name' => $invoice->customer?->name,
                    'invoice_no' => $invoice->invoice_no,
                    'date' => $invoice->date,
                    'total_amount' => $invoice->total_amount,
                    'paid_amount' => $invoice->paid_amount,
                    'balance' => $invoice->due_amount,
                    'days_overdue' => Carbon::parse($invoice->date)->diffInDays(now()),
                ];
            });
    }

    /**
     * Get aging payable data.
     */
    public function getAgingPayable(): Collection
    {
        return PurchaseInvoice::with('supplier')
            ->where('status', 'completed')
            ->whereIn('payment_status', ['unpaid', 'partial'])
            ->where('due_amount', '>', 0)
            ->get()
            ->map(function ($invoice) {
                return [
                    'supplier_name' => $invoice->supplier?->name,
                    'reference_no' => $invoice->reference_no,
                    'date' => $invoice->date,
                    'total_amount' => $invoice->total_amount,
                    'paid_amount' => $invoice->paid_amount,
                    'balance' => $invoice->due_amount,
                    'days_overdue' => Carbon::parse($invoice->date)->diffInDays(now()),
                ];
            });
    }

    /**
     * Get delegate commission data.
     */
    public function getDelegateCommission($fromDate, $toDate, $delegateId = null): Collection
    {
        $query = SalesInvoice::with(['delegate', 'customer'])
            ->where('status', 'completed')
            ->whereBetween('date', [$fromDate, $toDate]);

        if ($delegateId) {
            $query->where('delegate_id', $delegateId);
        }

        return $query->get()->map(function ($invoice) {
            $delegate = $invoice->delegate;
            $commission = 0.0;
            if ($delegate) {
                $commission = $delegate->commission_type === 'fixed'
                    ? (float) $delegate->commission_value
                    : (float) $invoice->total_amount * ((float) $delegate->commission_value / 100);
            }

            return [
                'delegate_name' => $delegate?->name,
                'customer_name' => $invoice->customer?->name,
                'invoice_no' => $invoice->invoice_no,
                'date' => $invoice->date,
                'total_amount' => $invoice->total_amount,
                'commission' => $commission,
            ];
        });
    }

    /**
     * Get customer statement data.
     */
    public function getCustomerStatement($customerId, $fromDate, $toDate): Collection
    {
        return SalesInvoice::with('customer')
            ->where('customer_id', $customerId)
            ->whereBetween('date', [$fromDate, $toDate])
            ->orderBy('date')
            ->get();
    }

    /**
     * Get supplier statement data.
     */
    public function getSupplierStatement($supplierId, $fromDate, $toDate): Collection
    {
        return PurchaseInvoice::with('supplier')
            ->where('supplier_id', $supplierId)
            ->whereBetween('date', [$fromDate, $toDate])
            ->orderBy('date')
            ->get();
    }

    /**
     * VAT / tax summary: output tax (sales) vs input tax (purchases).
     */
    public function getTaxReportSummary(string $fromDate, string $toDate): array
    {
        $sales = SalesInvoice::where('status', 'completed')
            ->whereBetween('date', [$fromDate, $toDate])
            ->get(['total_amount', 'tax_amount']);

        $salesReturns = \App\Models\SalesReturn::where('status', 'completed')
            ->whereBetween('date', [$fromDate, $toDate])
            ->get(['total_amount', 'tax_amount']);

        $purchases = PurchaseInvoice::where('status', 'completed')
            ->whereBetween('date', [$fromDate, $toDate])
            ->get(['total_amount', 'tax_amount']);

        $purchaseReturns = \App\Models\PurchaseReturn::where('status', 'completed')
            ->whereBetween('date', [$fromDate, $toDate])
            ->get(['total_amount', 'tax_amount']);

        $outputTax = (float) $sales->sum('tax_amount') - (float) $salesReturns->sum('tax_amount');
        $inputTax = (float) $purchases->sum('tax_amount') - (float) $purchaseReturns->sum('tax_amount');
        $salesNet = (float) $sales->sum(fn ($i) => $i->total_amount - $i->tax_amount)
            - (float) $salesReturns->sum(fn ($r) => $r->total_amount - $r->tax_amount);
        $purchasesNet = (float) $purchases->sum(fn ($i) => $i->total_amount - $i->tax_amount)
            - (float) $purchaseReturns->sum(fn ($r) => $r->total_amount - $r->tax_amount);

        return [
            'sales_count' => $sales->count(),
            'sales_returns_count' => $salesReturns->count(),
            'sales_net' => $salesNet,
            'output_tax' => $outputTax,
            'sales_gross' => $salesNet + $outputTax,
            'purchases_count' => $purchases->count(),
            'purchase_returns_count' => $purchaseReturns->count(),
            'purchases_net' => $purchasesNet,
            'input_tax' => $inputTax,
            'purchases_gross' => $purchasesNet + $inputTax,
            'net_vat' => $outputTax - $inputTax,
        ];
    }
}
