<?php

namespace App\Services;

use App\Models\SalesInvoice;
use App\Models\SalesInvoiceItem;
use App\Models\Customer;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class SalesService
{
    protected InventoryService $inventoryService;
    protected AccountingService $accountingService;

    public function __construct(InventoryService $inventoryService, AccountingService $accountingService)
    {
        $this->inventoryService = $inventoryService;
        $this->accountingService = $accountingService;
    }

    /**
     * Complete a sales invoice and trigger inventory/financial impacts.
     */
    public function completeInvoice(SalesInvoice $invoice)
    {
        if ($invoice->status === 'completed') {
            return;
        }

        // 1. Pre-validation: Check stock availability
        foreach ($invoice->items as $item) {
            $quantityInBaseUnit = $this->inventoryService->convertToBaseUnit($item->quantity, $item->unit_id);
            $currentStock = $this->inventoryService->getStock($item->product_id, $invoice->warehouse_id);
            if ($currentStock < $quantityInBaseUnit) {
                $product = $item->product;
                throw new \Exception(___('Insufficient stock for product:') . ' ' . $product->name . ' (' . ___('Available:') . ' ' . $currentStock . ')');
            }
        }

        DB::transaction(function () use ($invoice) {
            // 2. Update Inventory for each item
            foreach ($invoice->items as $item) {
                $this->inventoryService->adjustStock(
                    $item->product_id,
                    $invoice->warehouse_id,
                    -$item->quantity, // Negative for deduction
                    'sales',
                    ___('Sales Invoice #') . $invoice->invoice_no,
                    $invoice->id,
                    $item->unit_id
                );
            }

            // 3. Financial Impact: Update Customer Balance if it's a Credit sale
            if ($invoice->due_amount > 0) {
                $customer = Customer::find($invoice->customer_id);
                $customer->increment('current_balance', $invoice->due_amount);
            }

            // 4. Accounting Integration: Create Journal Entry
            $this->recordSalesAccountingEntry($invoice);

            // 5. Mark as Completed
            $invoice->update(['status' => 'completed']);

            // 6. Notify Tenant about the new sale
            notifyTenant(
                $invoice->tenant_id, 
                ___('New Sales Invoice'), 
                ___('Invoice #') . $invoice->invoice_no . ___(' has been completed for ') . $invoice->customer->name,
                route('tenant.sales.show', $invoice->id),
                'success'
            );

            // 7. Check for Low Stock after adjustment and notify if needed
            foreach ($invoice->items as $item) {
                $product = $item->product;
                $currentStock = $this->inventoryService->getProductTotalStock($product->id);
                if ($currentStock <= $product->reorder_level) {
                    notifyTenant(
                        $invoice->tenant_id,
                        ___('Low Stock Alert'),
                        ___('Product ') . $product->name . ___(' is low on stock. Current quantity: ') . $currentStock,
                        route('tenant.products.index'),
                        'warning'
                    );
                }
            }
        });
    }

    /**
     * Record the accounting impact of a sale (Revenue and COGS).
     */
    protected function recordSalesAccountingEntry(SalesInvoice $invoice)
    {
        $items = [];
        $totalCost = $invoice->items->sum(fn($i) => $i->cost_price * $i->quantity);

        // --- 1. Revenue & Payment Part ---
        
        // Credit: Sales Revenue (4100)
        $revenueAcc = $this->accountingService->getAccountByCode('4100');
        $items[] = [
            'account_id' => $revenueAcc->id,
            'debit' => 0,
            'credit' => $invoice->total_amount,
            'description' => ___('Sales Revenue from Invoice #') . $invoice->invoice_no
        ];

        // Debit portion: Cash (1101) if paid
        if ($invoice->paid_amount > 0) {
            $cashAcc = $this->accountingService->getAccountByCode('1101');
            $items[] = [
                'account_id' => $cashAcc->id,
                'debit' => $invoice->paid_amount,
                'credit' => 0,
                'description' => ___('Cash payment for Sale #') . $invoice->invoice_no
            ];
        }

        // Debit portion: Accounts Receivable (1103) if due
        if ($invoice->due_amount > 0) {
            $arAcc = $this->accountingService->getAccountByCode('1103');
            $items[] = [
                'account_id' => $arAcc->id,
                'debit' => $invoice->due_amount,
                'credit' => 0,
                'description' => ___('Credit sale #') . $invoice->invoice_no
            ];
        }

        $this->accountingService->createEntry(
            $invoice->date,
            ___('Sales Invoice #') . $invoice->invoice_no,
            $items,
            $invoice->invoice_no,
            'auto'
        );

        // --- 2. COGS & Inventory Part ---
        
        $cogsItems = [];
        // Debit: COGS (5100)
        $cogsAcc = $this->accountingService->getAccountByCode('5100');
        $cogsItems[] = [
            'account_id' => $cogsAcc->id,
            'debit' => $totalCost,
            'credit' => 0,
            'description' => ___('Cost of Goods Sold for Sale #') . $invoice->invoice_no
        ];

        // Credit: Inventory (1104)
        $invAcc = $this->accountingService->getAccountByCode('1104');
        $cogsItems[] = [
            'account_id' => $invAcc->id,
            'debit' => 0,
            'credit' => $totalCost,
            'description' => ___('Inventory reduction for Sale #') . $invoice->invoice_no
        ];

        $this->accountingService->createEntry(
            $invoice->date,
            ___('COGS for Sale #') . $invoice->invoice_no,
            $cogsItems,
            'COGS-' . $invoice->invoice_no,
            'auto'
        );
    }

    /**
     * Process a sales return and trigger inventory/financial impacts.
     */
    public function processReturn(\App\Models\SalesReturn $return)
    {
        DB::transaction(function () use ($return) {
            // 1. Restore Inventory for each item
            foreach ($return->items as $item) {
                $this->inventoryService->adjustStock(
                    $item->product_id,
                    $return->warehouse_id,
                    $item->quantity, // Positive for restoration
                    'sales_return',
                    ___('Sales Return #') . $return->return_no,
                    $return->id
                );
            }

            // 2. Financial Impact: Decrease Customer Balance (Debit reversal)
            $customer = Customer::find($return->customer_id);
            $customer->decrement('current_balance', $return->total_amount);

            // 3. Accounting Integration: Return Entry
            $this->recordReturnAccountingEntry($return);

            // 4. Mark as Completed
            $return->update(['status' => 'completed']);
        });
    }

    protected function recordReturnAccountingEntry(\App\Models\SalesReturn $return)
    {
        $items = [];
        
        // Debit: Sales Revenue (4100) - reversing revenue
        $revAcc = $this->accountingService->getAccountByCode('4100');
        $items[] = [
            'account_id' => $revAcc->id,
            'debit' => $return->total_amount,
            'credit' => 0,
            'description' => ___('Reverse revenue for Return #') . $return->return_no
        ];

        // Credit: AR (1103) - decreasing balance
        $arAcc = $this->accountingService->getAccountByCode('1103');
        $items[] = [
            'account_id' => $arAcc->id,
            'debit' => 0,
            'credit' => $return->total_amount,
            'description' => ___('Decrease customer balance for Return #') . $return->return_no
        ];

        $this->accountingService->createEntry(
            $return->date,
            ___('Sales Return #') . $return->return_no,
            $items,
            $return->return_no,
            'auto'
        );
    }
}
