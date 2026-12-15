<?php

namespace App\Services;

use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoiceItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnItem;
use App\Models\Supplier;
use App\Models\Product;
use App\Models\PurchaseOrderItem;
use Illuminate\Support\Facades\DB;

class PurchaseService
{
    public function __construct(
        protected InventoryService $inventoryService,
        protected AccountingService $accountingService,
        protected DocumentNumberService $documentNumberService,
        protected PeriodLockService $periodLockService
    ) {}

    /**
     * Complete a purchase invoice and trigger inventory/financial impacts.
     */
    public function completeInvoice(PurchaseInvoice $invoice)
    {
        DB::transaction(function () use ($invoice) {
            $lockedInvoice = PurchaseInvoice::with(['items', 'supplier'])
                ->lockForUpdate()
                ->findOrFail($invoice->id);

            if ($lockedInvoice->status === 'completed') {
                return;
            }

            if ($lockedInvoice->status === 'voided') {
                throw new \RuntimeException(___('Cannot complete a voided invoice.'));
            }

            $this->periodLockService->assertOpen($lockedInvoice->date);

            foreach ($lockedInvoice->items as $item) {
                $costPerBaseUnit = $this->costPerBaseUnit($item);

                $this->inventoryService->adjustStock(
                    $item->product_id,
                    $lockedInvoice->warehouse_id,
                    $item->quantity,
                    'purchase',
                    ___('Purchase Invoice #') . $lockedInvoice->reference_no,
                    $lockedInvoice->id,
                    $item->unit_id,
                    $costPerBaseUnit
                );
            }

            $this->recordAccountingEntry($lockedInvoice);

            $initialPaid = min(max(0.0, (float) $lockedInvoice->paid_amount), (float) $lockedInvoice->total_amount);
            $lockedInvoice->update(['status' => 'completed']);

            /** @var SettlementService $settlement */
            $settlement = app(SettlementService::class);
            $invoiceDate = $lockedInvoice->date instanceof \Carbon\CarbonInterface
                ? $lockedInvoice->date->format('Y-m-d')
                : (string) $lockedInvoice->date;

            if ($initialPaid > 0.0001) {
                $settlement->allocate($lockedInvoice, 'invoice_cash_payment', (int) $lockedInvoice->id, $initialPaid, $invoiceDate);
            } else {
                $settlement->recalculate($lockedInvoice);
            }

            notifyTenant(
                $lockedInvoice->tenant_id,
                ___('New Purchase Invoice'),
                ___('Purchase from ') . $lockedInvoice->supplier->name . ___(' for amount ') . $lockedInvoice->total_amount . ___(' has been recorded.'),
                route('tenant.purchases.show', $lockedInvoice->id),
                'info'
            );
        });

        $invoice->refresh();
    }

    protected function costPerBaseUnit($item): float
    {
        $costPerBaseUnit = (float) $item->cost_price;

        if ($item->unit_id) {
            $unit = \App\Models\Unit::find($item->unit_id);
            if ($unit && $unit->base_unit_id) {
                if ($unit->operator == '*') {
                    $costPerBaseUnit = $unit->operator_value != 0
                        ? $item->cost_price / $unit->operator_value
                        : $item->cost_price;
                } elseif ($unit->operator == '/') {
                    $costPerBaseUnit = $item->cost_price * $unit->operator_value;
                }
            }
        }

        return (float) $costPerBaseUnit;
    }

    /**
     * Void a completed purchase invoice.
     */
    public function voidInvoice(PurchaseInvoice $invoice): void
    {
        if ($invoice->status !== 'completed') {
            throw new \RuntimeException(___('Only completed invoices can be voided.'));
        }

        if ($invoice->returns()->exists()) {
            throw new \RuntimeException(___('Cannot void an invoice that has returns.'));
        }

        $this->periodLockService->assertOpen($invoice->date);
        $invoice->loadMissing('items');

        DB::transaction(function () use ($invoice) {
            foreach ($invoice->items as $item) {
                $qtyBase = $this->inventoryService->convertToBaseUnit($item->quantity, $item->unit_id);
                $stock = $this->inventoryService->getStock($item->product_id, $invoice->warehouse_id);

                if ($stock < $qtyBase) {
                    throw new \RuntimeException(
                        ___('Cannot void purchase: insufficient stock remaining for product ID') . ' ' . $item->product_id
                    );
                }

                $this->inventoryService->adjustStock(
                    $item->product_id,
                    $invoice->warehouse_id,
                    -$item->quantity,
                    'purchase',
                    ___('Void Purchase Invoice #') . $invoice->reference_no,
                    $invoice->id,
                    $item->unit_id
                );
            }

            $this->accountingService->reverseEntriesByReference(
                $invoice->reference_no,
                $invoice->date,
                ___('Void Purchase Invoice #') . $invoice->reference_no
            );

            $invoice->update(['status' => 'voided']);

            /** @var SettlementService $settlement */
            $settlement = app(SettlementService::class);
            $settlement->deallocate('invoice_cash_payment', (int) $invoice->id, (int) $invoice->tenant_id);
            if ($invoice->supplier_id) {
                $settlement->recomputeSupplierBalance((int) $invoice->supplier_id, (int) $invoice->tenant_id);
            }
        });
    }

    /**
     * Record the accounting impact of a purchase.
     */
    protected function recordAccountingEntry(PurchaseInvoice $invoice)
    {
        $invoice->loadMissing('items.product');
        /** @var AccountResolver $resolver */
        $resolver = app(AccountResolver::class);
        $tenantId = (int) $invoice->tenant_id;
        $warehouseId = $invoice->warehouse_id ? (int) $invoice->warehouse_id : null;
        $firstProduct = $invoice->items->first()?->product;

        $invoice->loadMissing('items.product');
        $items = [];
        $taxAmount = (float) $invoice->tax_amount;
        $netInventory = (float) $invoice->total_amount - $taxAmount;

        // Resolve inventory account per line (respects product category overrides)
        $invByAccount = [];
        $lineSum = 0.0;
        foreach ($invoice->items as $line) {
            $lineAmt = (float) ($line->tax_base ?? $line->subtotal ?? ((float) $line->quantity * (float) $line->cost_price));
            if ($lineAmt <= 0) {
                continue;
            }
            $invAcc = $resolver->inventory($line->product, $warehouseId, $tenantId);
            $invByAccount[$invAcc->id] = ($invByAccount[$invAcc->id] ?? 0.0) + $lineAmt;
            $lineSum += $lineAmt;
        }

        if (empty($invByAccount)) {
            $inventoryAcc = $resolver->inventory($firstProduct, $warehouseId, $tenantId);
            $invByAccount[$inventoryAcc->id] = $netInventory;
        } elseif (abs($lineSum - $netInventory) > 0.0001 && $lineSum > 0) {
            $ratio = $netInventory / $lineSum;
            $allocated = 0.0;
            $keys = array_keys($invByAccount);
            foreach ($keys as $idx => $accId) {
                if ($idx === count($keys) - 1) {
                    $invByAccount[$accId] = round($netInventory - $allocated, 3);
                } else {
                    $invByAccount[$accId] = round($invByAccount[$accId] * $ratio, 3);
                    $allocated += $invByAccount[$accId];
                }
            }
        }

        foreach ($invByAccount as $accId => $amount) {
            if ($amount <= 0) {
                continue;
            }
            $items[] = [
                'account_id' => $accId,
                'debit' => $amount,
                'credit' => 0,
                'description' => ___('Stock increase from Purchase #') . $invoice->reference_no
            ];
        }

        if ($taxAmount > 0) {
            \Database\Seeders\StandardCOASeeder::ensureVatAccountsForTenant($invoice->tenant_id);
            cache()->forget("account_{$invoice->tenant_id}_1105");
            $resolver->clearCache($tenantId);
            try {
                $vatRecoverable = $resolver->vatInput(null, $warehouseId, $tenantId);
                $items[] = [
                    'account_id' => $vatRecoverable->id,
                    'debit' => $taxAmount,
                    'credit' => 0,
                    'description' => ___('VAT on Purchase #') . $invoice->reference_no
                ];
            } catch (\App\Exceptions\MissingAccountMappingException $e) {
                if (\App\Models\AccountMapping::withoutGlobalScopes()->where('tenant_id', $tenantId)->exists()) {
                    throw $e;
                }
                $items[0]['debit'] += $taxAmount;
            }
        }

        $effectivePaid = min(max(0, (float) $invoice->paid_amount), (float) $invoice->total_amount);
        $effectiveDue = max(0, (float) $invoice->total_amount - $effectivePaid);

        if ($effectivePaid > 0) {
            $cashAcc = $invoice->payment_method === 'bank'
                ? $resolver->bank(null, $warehouseId, $tenantId)
                : $resolver->cash(null, $warehouseId, $tenantId);
            $items[] = [
                'account_id' => $cashAcc->id,
                'debit' => 0,
                'credit' => $effectivePaid,
                'description' => ___('Payment for Purchase #') . $invoice->reference_no
            ];
        }

        if ($effectiveDue > 0) {
            $payableAcc = $resolver->ap(null, $warehouseId, $tenantId);
            $items[] = [
                'account_id' => $payableAcc->id,
                'debit' => 0,
                'credit' => $effectiveDue,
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
    public function calculateTotals(array $items, $taxRate = 0, $discount = 0, $paidAmount = 0, $taxAmountOverride = null): array
    {
        $subtotal = collect($items)->sum(fn ($item) => $item['quantity'] * $item['cost_price']);
        $taxAmount = $taxAmountOverride ?? (($subtotal - $discount) * ($taxRate / 100));
        $totalAmount = max(0, ($subtotal - $discount) + $taxAmount);
        $effectivePaid = min(max(0, (float) $paidAmount), $totalAmount);
        $dueAmount = max(0, $totalAmount - $effectivePaid);

        return [
            'subtotal' => $subtotal,
            'total_amount' => $totalAmount,
            'tax_amount' => $taxAmount,
            'paid_amount' => $effectivePaid,
            'due_amount' => $dueAmount,
            'payment_status' => $dueAmount <= 0 ? 'paid' : ($effectivePaid > 0 ? 'partial' : 'unpaid'),
        ];
    }

    /**
     * Create a draft purchase invoice with line items.
     */
    public function createDraftInvoice(array $data, int $tenantId): PurchaseInvoice
    {
        $totals = $this->calculateTotals(
            $data['items'],
            0,
            (float) ($data['discount_amount'] ?? 0),
            (float) ($data['paid_amount'] ?? 0),
            isset($data['tax_amount']) ? (float) $data['tax_amount'] : null
        );

        return DB::transaction(function () use ($data, $tenantId, $totals) {
            $invoice = PurchaseInvoice::create([
                'tenant_id' => $tenantId,
                'supplier_id' => $data['supplier_id'],
                'warehouse_id' => $data['warehouse_id'],
                'date' => $data['date'],
                'reference_no' => !empty($data['reference_no']) ? $data['reference_no'] : $this->documentNumberService->nextPurchaseReference($tenantId),
                'external_reference' => !empty($data['external_reference']) ? $data['external_reference'] : null,
                'status' => 'draft',
                'payment_status' => $totals['payment_status'],
                'payment_method' => $data['payment_method'],
                'total_amount' => $totals['total_amount'],
                'tax_amount' => $totals['tax_amount'],
                'discount_amount' => $data['discount_amount'] ?? 0,
                'paid_amount' => $data['paid_amount'] ?? 0,
                'due_amount' => $totals['due_amount'],
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['items'] as $item) {
                PurchaseInvoiceItem::create([
                    'purchase_invoice_id' => $invoice->id,
                    'product_id' => $item['product_id'],
                    'unit_id' => $item['unit_id'] ?? null,
                    'quantity' => $item['quantity'],
                    'cost_price' => $item['cost_price'],
                    'subtotal' => $item['quantity'] * $item['cost_price'],
                ]);
            }

            if (!empty($data['po_id'])) {
                $this->fulfillPurchaseOrder((int) $data['po_id'], $data['items']);
            }

            return $invoice->load(['items.product', 'supplier']);
        });
    }

    /**
     * Create and immediately process a purchase return.
     */
    public function createAndProcessReturn(array $data, int $tenantId): PurchaseReturn
    {
        $subtotal = collect($data['items'])->sum(fn ($item) => $item['quantity'] * $item['unit_price']);
        $totalAmount = $subtotal - ($data['discount_amount'] ?? 0) + ($data['tax_amount'] ?? 0);

        return DB::transaction(function () use ($data, $tenantId, $totalAmount) {
            $return = PurchaseReturn::create([
                'tenant_id' => $tenantId,
                'supplier_id' => $data['supplier_id'],
                'warehouse_id' => $data['warehouse_id'],
                'original_invoice_id' => $data['original_invoice_id'] ?? null,
                'date' => $data['date'],
                'return_no' => $data['return_no'] ?? $this->documentNumberService->nextPurchaseReturn($tenantId),
                'total_amount' => $totalAmount,
                'tax_amount' => $data['tax_amount'] ?? 0,
                'discount_amount' => $data['discount_amount'] ?? 0,
                'notes' => $data['notes'] ?? null,
                'status' => 'draft',
            ]);

            foreach ($data['items'] as $item) {
                PurchaseReturnItem::create([
                    'purchase_return_id' => $return->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'subtotal' => $item['quantity'] * $item['unit_price'],
                    'total' => $item['quantity'] * $item['unit_price'],
                ]);
            }

            $this->processReturn($return);

            return $return->fresh(['items.product', 'supplier']);
        });
    }

    /**
     * Create a purchase order with line items.
     */
    public function createPurchaseOrder(array $data, int $tenantId, ?int $userId = null): PurchaseOrder
    {
        $totalAmount = collect($data['items'])->sum(fn ($item) => $item['quantity'] * $item['cost_price']);

        return DB::transaction(function () use ($data, $tenantId, $userId, $totalAmount) {
            $order = PurchaseOrder::create([
                'tenant_id' => $tenantId,
                'supplier_id' => $data['supplier_id'],
                'warehouse_id' => $data['warehouse_id'],
                'reference_no' => $data['reference_no'] ?? $this->documentNumberService->nextPurchaseOrder($tenantId),
                'date' => $data['date'],
                'delivery_date' => $data['delivery_date'] ?? null,
                'status' => 'pending',
                'total_amount' => $totalAmount,
                'notes' => $data['notes'] ?? null,
                'user_id' => $userId ?? auth()->id(),
            ]);

            foreach ($data['items'] as $item) {
                PurchaseOrderItem::create([
                    'purchase_order_id' => $order->id,
                    'product_id' => $item['product_id'],
                    'unit_id' => $item['unit_id'] ?? null,
                    'quantity' => $item['quantity'],
                    'cost_price' => $item['cost_price'],
                    'subtotal' => $item['quantity'] * $item['cost_price'],
                ]);
            }

            return $order->load(['supplier', 'warehouse', 'items.product']);
        });
    }

    /**
     * Mark a purchase order as fulfilled and update received quantities.
     */
    public function fulfillPurchaseOrder(int $purchaseOrderId, array $items): void
    {
        $po = PurchaseOrder::find($purchaseOrderId);

        if (!$po) {
            return;
        }

        $po->update(['status' => 'completed']);

        foreach ($items as $item) {
            $poItem = $po->items()->where('product_id', $item['product_id'])->first();

            if ($poItem) {
                $poItem->increment('received_quantity', $item['quantity']);
            }
        }
    }

    /**
     * Process a purchase return and trigger inventory/financial impacts.
     */
    public function processReturn(\App\Models\PurchaseReturn $return)
    {
        if ($return->status === 'completed') {
            return;
        }

        $this->periodLockService->assertOpen($return->date);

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
        $return->loadMissing('items.product');
        /** @var AccountResolver $resolver */
        $resolver = app(AccountResolver::class);
        $tenantId = (int) $return->tenant_id;
        $warehouseId = $return->warehouse_id ? (int) $return->warehouse_id : null;
        $firstProduct = $return->items->first()?->product;

        $items = [];
        $taxAmount = (float) $return->tax_amount;
        $netAmount = (float) $return->total_amount - $taxAmount;

        $payableAcc = $resolver->ap(null, $warehouseId, $tenantId);
        $items[] = [
            'account_id' => $payableAcc->id,
            'debit' => $return->total_amount,
            'credit' => 0,
            'description' => ___('Purchase Return #') . $return->return_no
        ];

        $return->loadMissing('items.product');
        $invByAccount = [];
        $lineSum = 0.0;
        $targetNet = $netAmount > 0 ? $netAmount : (float) $return->total_amount;

        foreach ($return->items as $line) {
            $lineAmt = (float) ($line->tax_base ?? $line->subtotal ?? ((float) $line->quantity * (float) $line->cost_price));
            if ($lineAmt <= 0) {
                continue;
            }
            $invAcc = $resolver->inventory($line->product, $warehouseId, $tenantId);
            $invByAccount[$invAcc->id] = ($invByAccount[$invAcc->id] ?? 0.0) + $lineAmt;
            $lineSum += $lineAmt;
        }

        if (empty($invByAccount)) {
            $inventoryAcc = $resolver->inventory($firstProduct, $warehouseId, $tenantId);
            $invByAccount[$inventoryAcc->id] = $targetNet;
        } elseif (abs($lineSum - $targetNet) > 0.0001 && $lineSum > 0) {
            $ratio = $targetNet / $lineSum;
            $allocated = 0.0;
            $keys = array_keys($invByAccount);
            foreach ($keys as $idx => $accId) {
                if ($idx === count($keys) - 1) {
                    $invByAccount[$accId] = round($targetNet - $allocated, 3);
                } else {
                    $invByAccount[$accId] = round($invByAccount[$accId] * $ratio, 3);
                    $allocated += $invByAccount[$accId];
                }
            }
        }

        foreach ($invByAccount as $accId => $amount) {
            if ($amount <= 0) {
                continue;
            }
            $items[] = [
                'account_id' => $accId,
                'debit' => 0,
                'credit' => $amount,
                'description' => ___('Stock decrease from Return #') . $return->return_no
            ];
        }

        if ($taxAmount > 0) {
            try {
                $vatRecoverable = $resolver->vatInput(null, $warehouseId, $tenantId);
                $items[] = [
                    'account_id' => $vatRecoverable->id,
                    'debit' => 0,
                    'credit' => $taxAmount,
                    'description' => ___('Reverse VAT on Purchase Return #') . $return->return_no
                ];
            } catch (\App\Exceptions\MissingAccountMappingException $e) {
                if (\App\Models\AccountMapping::withoutGlobalScopes()->where('tenant_id', $tenantId)->exists()) {
                    throw $e;
                }
                $items[1]['credit'] += $taxAmount;
            }
        }

        $this->accountingService->createEntry(
            $return->date,
            ___('Purchase Return #') . $return->return_no,
            $items,
            $return->return_no,
            'auto'
        );
    }
}
