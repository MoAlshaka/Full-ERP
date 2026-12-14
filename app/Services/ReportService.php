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
     * Get sales analysis line items for export (chunked to avoid full-table memory hydration).
     */
    public function getSalesAnalysis($fromDate, $toDate, $groupBy = 'date'): Collection
    {
        $rows = collect();

        SalesInvoice::with(['customer', 'items.product.category', 'delegate'])
            ->where('status', 'completed')
            ->whereBetween('date', [$fromDate, $toDate])
            ->orderBy('id')
            ->chunkById(500, function ($invoices) use ($groupBy, $rows) {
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
            });

        return $rows;
    }

    /**
     * Build aggregated sales analysis for the on-screen report using SQL aggregation.
     */
    public function getSalesAnalysisSummary(string $fromDate, string $toDate, string $groupBy = 'date'): array
    {
        $baseQuery = SalesInvoice::query()
            ->where('sales_invoices.status', 'completed')
            ->whereBetween('sales_invoices.date', [$fromDate, $toDate]);

        $totals = (clone $baseQuery)
            ->selectRaw('COALESCE(SUM(sales_invoices.total_amount), 0) as total_sales, COALESCE(SUM(sales_invoices.tax_amount), 0) as total_tax')
            ->first();

        $totalSales = (float) ($totals->total_sales ?? 0);
        $totalTax = (float) ($totals->total_tax ?? 0);
        $totalNet = $totalSales - $totalTax;

        if ($groupBy === 'date') {
            $reportData = (clone $baseQuery)
                ->selectRaw('sales_invoices.date as group_key, COUNT(*) as cnt, COALESCE(SUM(sales_invoices.total_amount), 0) as total, COALESCE(SUM(sales_invoices.tax_amount), 0) as tax')
                ->groupBy('sales_invoices.date')
                ->get()
                ->map(function ($row) {
                    $total = (float) $row->total;
                    $tax = (float) $row->tax;

                    return [
                        'label' => Carbon::parse($row->group_key)->format('d/m/Y'),
                        'count' => (int) $row->cnt,
                        'net' => $total - $tax,
                        'tax' => $tax,
                        'total' => $total,
                    ];
                })
                ->sortBy('label')
                ->values();
        } elseif ($groupBy === 'customer') {
            $reportData = (clone $baseQuery)
                ->leftJoin('customers', 'customers.id', '=', 'sales_invoices.customer_id')
                ->selectRaw('sales_invoices.customer_id, customers.name as customer_name, COUNT(*) as cnt, COALESCE(SUM(sales_invoices.total_amount), 0) as total, COALESCE(SUM(sales_invoices.tax_amount), 0) as tax')
                ->groupBy('sales_invoices.customer_id', 'customers.name')
                ->orderByDesc('total')
                ->get()
                ->map(function ($row) {
                    $total = (float) $row->total;
                    $tax = (float) $row->tax;

                    return [
                        'label' => $row->customer_name ?: ___('Walk-in Customer'),
                        'count' => (int) $row->cnt,
                        'net' => $total - $tax,
                        'tax' => $tax,
                        'total' => $total,
                    ];
                })
                ->values();
        } elseif ($groupBy === 'delegate') {
            $reportData = (clone $baseQuery)
                ->leftJoin('users', 'users.id', '=', 'sales_invoices.delegate_id')
                ->selectRaw('sales_invoices.delegate_id, users.name as delegate_name, COUNT(*) as cnt, COALESCE(SUM(sales_invoices.total_amount), 0) as total, COALESCE(SUM(sales_invoices.tax_amount), 0) as tax')
                ->groupBy('sales_invoices.delegate_id', 'users.name')
                ->orderByDesc('total')
                ->get()
                ->map(function ($row) {
                    $total = (float) $row->total;
                    $tax = (float) $row->tax;

                    return [
                        'label' => $row->delegate_name ?: ___('Direct Sale'),
                        'count' => (int) $row->cnt,
                        'net' => $total - $tax,
                        'tax' => $tax,
                        'total' => $total,
                    ];
                })
                ->values();
        } else {
            $reportData = (clone $baseQuery)
                ->join('sales_invoice_items', 'sales_invoice_items.sales_invoice_id', '=', 'sales_invoices.id')
                ->leftJoin('products', 'products.id', '=', 'sales_invoice_items.product_id')
                ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
                ->selectRaw('COALESCE(products.category_id, 0) as category_id, categories.name as category_name, COALESCE(SUM(sales_invoice_items.quantity), 0) as qty, COALESCE(SUM(sales_invoice_items.subtotal), 0) as subtotal')
                ->groupBy('products.category_id', 'categories.name')
                ->orderByDesc('subtotal')
                ->get()
                ->map(function ($row) {
                    $subtotal = (float) $row->subtotal;

                    return [
                        'label' => $row->category_name ?: ___('Uncategorized'),
                        'count' => (float) $row->qty,
                        'net' => $subtotal,
                        'tax' => 0,
                        'total' => $subtotal,
                    ];
                })
                ->values();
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

        $aging = $customers->map(function ($customer) use ($asOf, $asOfDate) {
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

            // Net any completed sales returns that were not yet allocated via invoice_allocations
            $returns = \App\Models\SalesReturn::where('customer_id', $customer->id)
                ->where('status', 'completed')
                ->where('date', '<=', $asOfDate)
                ->get(['id', 'total_amount']);

            if ($returns->isNotEmpty()) {
                $allocatedByReturn = \App\Models\InvoiceAllocation::where('settlement_type', 'credit_note')
                    ->whereIn('settlement_id', $returns->pluck('id')->all())
                    ->selectRaw('settlement_id, COALESCE(SUM(amount), 0) as allocated')
                    ->groupBy('settlement_id')
                    ->pluck('allocated', 'settlement_id');

                $unallocatedCredit = 0.0;
                foreach ($returns as $ret) {
                    $alloc = (float) ($allocatedByReturn[$ret->id] ?? 0);
                    $rem = max(0.0, (float) $ret->total_amount - $alloc);
                    $unallocatedCredit += $rem;
                }

                if ($unallocatedCredit > 0.0001) {
                    // Apply unallocated credit FIFO starting from oldest bucket
                    foreach (['over_90', 'days_61_90', 'days_31_60', 'days_1_30', 'current'] as $bKey) {
                        if ($unallocatedCredit <= 0.0001) {
                            break;
                        }
                        $deduct = min($buckets[$bKey], $unallocatedCredit);
                        $buckets[$bKey] = round($buckets[$bKey] - $deduct, 3);
                        $total = round($total - $deduct, 3);
                        $unallocatedCredit = round($unallocatedCredit - $deduct, 3);
                    }
                }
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
