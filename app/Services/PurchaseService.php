<?php

namespace App\Services;

use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoiceItem;
use App\Models\Supplier;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class PurchaseService
{
    protected InventoryService $inventoryService;
    protected AccountingService $accountingService;

    public function __construct(InventoryService $inventoryService, AccountingService $accountingService)
    {
        $this->inventoryService = $inventoryService;
        $this->accountingService = $accountingService;
    }

    /**
     * Complete a purchase invoice and trigger inventory/financial impacts.
     */
    public function completeInvoice(PurchaseInvoice $invoice)
    {
        if ($invoice->status === 'completed') {
            return;
        }

        DB::transaction(function () use ($invoice) {
            // 1. Update Inventory for each item
            foreach ($invoice->items as $item) {
                $this->inventoryService->adjustStock(
                    $item->product_id,
                    $invoice->warehouse_id,
                    $item->quantity,
                    'purchase',
                    ___('Purchase Invoice #') . $invoice->reference_no,
                    $invoice->id
                );

                // Update product cost price to the latest purchase price
                Product::where('id', $item->product_id)->update([
                    'cost_price' => $item->cost_price
                ]);
            }

            // 2. Financial Impact: Update Supplier Balance if it's a Credit purchase
            if ($invoice->due_amount > 0) {
                $supplier = Supplier::find($invoice->supplier_id);
                $supplier->increment('current_balance', $invoice->due_amount);
            }

            // 3. Accounting Integration: Create Journal Entry
            $this->recordAccountingEntry($invoice);

            // 4. Mark as Completed
            $invoice->update(['status' => 'completed']);
        });
    }

    /**
     * Record the accounting impact of a purchase.
     */
    protected function recordAccountingEntry(PurchaseInvoice $invoice)
    {
        $items = [];
        
        // Debit: Inventory Account (1104)
        $inventoryAcc = $this->accountingService->getAccountByCode('1104');
        $items[] = [
            'account_id' => $inventoryAcc->id,
            'debit' => $invoice->total_amount,
            'credit' => 0,
            'description' => ___('Stock increase from Purchase #') . $invoice->reference_no
        ];

        // Credit portion: Cash (1101) or Bank (1102) if paid
        if ($invoice->paid_amount > 0) {
            $cashAcc = $this->accountingService->getAccountByCode('1101');
            $items[] = [
                'account_id' => $cashAcc->id,
                'debit' => 0,
                'credit' => $invoice->paid_amount,
                'description' => ___('Payment for Purchase #') . $invoice->reference_no
            ];
        }

        // Credit portion: Accounts Payable (2101) if due
        if ($invoice->due_amount > 0) {
            $payableAcc = $this->accountingService->getAccountByCode('2101');
            $items[] = [
                'account_id' => $payableAcc->id,
                'debit' => 0,
                'credit' => $invoice->due_amount,
                'description' => ___('Credit purchase from #') . $invoice->reference_no
            ];
        }

        $this->accountingService->createEntry(
            $invoice->date,
            ___('Purchase Invoice #') . $invoice->reference_no,
            $items,
            $invoice->reference_no,
            'auto'
        );
    }

    /**
     * Calculate summary totals for an invoice.
     */
    public function calculateTotals(array $items, $taxRate = 0, $discount = 0, $paidAmount = 0)
    {
        $subtotal = collect($items)->sum(fn($i) => $i['quantity'] * $i['cost_price']);
        $taxAmount = ($subtotal - $discount) * ($taxRate / 100);
        $totalAmount = ($subtotal - $discount) + $taxAmount;
        $dueAmount = max(0, $totalAmount - $paidAmount);

        return [
            'total_amount' => $totalAmount,
            'tax_amount' => $taxAmount,
            'due_amount' => $dueAmount,
            'subtotal' => $subtotal
        ];
    }
}
