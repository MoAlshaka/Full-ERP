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
                    $invoice->id,
                    $item->unit_id
                );

                // Calculate cost per base unit
                $costPerBaseUnit = $item->cost_price;
                if ($item->unit_id) {
                    $unit = \App\Models\Unit::find($item->unit_id);
                    if ($unit && $unit->base_unit_id) {
                        if ($unit->operator == '*') {
                            $costPerBaseUnit = $item->cost_price / $unit->operator_value;
                        } elseif ($unit->operator == '/') {
                            $costPerBaseUnit = $item->cost_price * $unit->operator_value;
                        }
                    }
                }

                // Update product cost price to the latest purchase price (converted to base unit)
                Product::where('id', $item->product_id)->update([
                    'cost_price' => $costPerBaseUnit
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

            // 5. Notify Tenant about the new purchase
            notifyTenant(
                $invoice->tenant_id,
                ___('New Purchase Invoice'),
                ___('Purchase from ') . $invoice->supplier->name . ___(' for amount ') . $invoice->total_amount . ___(' has been recorded.'),
                route('tenant.purchases.show', $invoice->id),
                'info'
            );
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

    /**
     * Process a purchase return and trigger inventory/financial impacts.
     */
    public function processReturn(\App\Models\PurchaseReturn $return)
    {
        if ($return->status === 'completed') {
            return;
        }

        DB::transaction(function () use ($return) {
            // 1. Update Inventory (Decrease)
            foreach ($return->items as $item) {
                $this->inventoryService->adjustStock(
                    $item->product_id,
                    $return->warehouse_id,
                    -$item->quantity, // Negative for return
                    'purchase_return',
                    ___('Purchase Return #') . $return->return_no,
                    $return->id
                );
            }

            // 2. Financial Impact: Decrease Supplier Balance
            $supplier = Supplier::find($return->supplier_id);
            if ($supplier) {
                $supplier->decrement('current_balance', $return->total_amount);
            }

            // 3. Accounting Integration
            $this->recordReturnAccountingEntry($return);

            // 4. Mark as Completed
            $return->update(['status' => 'completed']);
        });
    }

    /**
     * Record the accounting impact of a purchase return.
     */
    protected function recordReturnAccountingEntry(\App\Models\PurchaseReturn $return)
    {
        $items = [];
        
        // Debit: Accounts Payable (2101) - We owe them less
        $payableAcc = $this->accountingService->getAccountByCode('2101');
        $items[] = [
            'account_id' => $payableAcc->id,
            'debit' => $return->total_amount,
            'credit' => 0,
            'description' => ___('Purchase Return #') . $return->return_no
        ];

        // Credit: Inventory Account (1104) - Stock goes out
        $inventoryAcc = $this->accountingService->getAccountByCode('1104');
        $items[] = [
            'account_id' => $inventoryAcc->id,
            'debit' => 0,
            'credit' => $return->total_amount,
            'description' => ___('Stock decrease from Return #') . $return->return_no
        ];

        $this->accountingService->createEntry(
            $return->date,
            ___('Purchase Return #') . $return->return_no,
            $items,
            $return->return_no,
            'auto'
        );
    }
}
