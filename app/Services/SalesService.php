<?php

namespace App\Services;

use App\Models\Product;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceItem;
use App\Models\SalesReturn;
use App\Models\SalesReturnItem;
use App\Models\Customer;
use App\Models\Unit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SalesService
{
    protected InventoryService $inventoryService;
    protected AccountingService $accountingService;
    protected DocumentNumberService $documentNumberService;
    protected PeriodLockService $periodLockService;

    public function __construct(
        InventoryService $inventoryService,
        AccountingService $accountingService,
        DocumentNumberService $documentNumberService,
        PeriodLockService $periodLockService
    ) {
        $this->inventoryService = $inventoryService;
        $this->accountingService = $accountingService;
        $this->documentNumberService = $documentNumberService;
        $this->periodLockService = $periodLockService;
    }

    /**
     * Calculate invoice totals from line items.
     */
    public function calculateInvoiceTotals(array $items, float $discountAmount = 0, float $taxAmount = 0, float $paidAmount = 0, string $quantityKey = 'quantity', string $priceKey = 'unit_price'): array
    {
        $subtotal = collect($items)->sum(fn ($item) => ($item[$quantityKey] ?? 0) * ($item[$priceKey] ?? 0));
        $totalAmount = max(0, $subtotal - $discountAmount + $taxAmount);
        $effectivePaid = min(max(0, $paidAmount), $totalAmount);
        $dueAmount = max(0, $totalAmount - $effectivePaid);

        return [
            'subtotal' => $subtotal,
            'total_amount' => $totalAmount,
            'paid_amount' => $effectivePaid,
            'due_amount' => $dueAmount,
            'payment_status' => $dueAmount <= 0 ? 'paid' : ($effectivePaid > 0 ? 'partial' : 'unpaid'),
        ];
    }

    /**
     * Calculate cost price adjusted for unit conversion.
     */
    public function calculateLineCostPrice(Product $product, ?int $unitId): float
    {
        $costPrice = (float) $product->cost_price;

        if (!$unitId) {
            return $costPrice;
        }

        $unit = Unit::find($unitId);

        if (!$unit || !$unit->base_unit_id) {
            return $costPrice;
        }

        if ($unit->operator === '*') {
            return $costPrice * $unit->operator_value;
        }

        if ($unit->operator === '/') {
            return $unit->operator_value != 0 ? $costPrice / $unit->operator_value : $costPrice;
        }

        return $costPrice;
    }

    /**
     * Create a draft sales invoice with line items.
     */
    public function createDraftInvoice(array $data, int $tenantId): SalesInvoice
    {
        /** @var TaxService $taxService */
        $taxService = app(TaxService::class);

        $taxRateIds = collect($data['items'])->pluck('tax_rate_id')->filter()->unique()->all();
        $taxRates = !empty($taxRateIds)
            ? \App\Models\TaxRate::withoutGlobalScopes()->whereIn('id', $taxRateIds)->get()->keyBy('id')
            : collect();

        $hasLineTaxes = !empty($taxRateIds);
        $computedLines = [];
        $lineTaxSum = 0.0;
        $lineTotalSum = 0.0;

        foreach ($data['items'] as $idx => $item) {
            $rate = !empty($item['tax_rate_id']) ? $taxRates->get($item['tax_rate_id']) : null;
            $calc = $taxService->line(
                (float) ($item['quantity'] ?? 0),
                (float) ($item['unit_price'] ?? 0),
                (float) ($item['discount'] ?? 0),
                $rate
            );
            $computedLines[$idx] = $calc;
            $lineTaxSum += $calc['tax'];
            $lineTotalSum += $calc['total'];
        }

        $discountAmount = (float) ($data['discount_amount'] ?? 0);
        $taxAmount = $hasLineTaxes ? round($lineTaxSum, 3) : (float) ($data['tax_amount'] ?? 0);
        $paidAmount = (float) ($data['paid_amount'] ?? 0);

        if ($hasLineTaxes) {
            $totalAmount = max(0.0, round($lineTotalSum - $discountAmount, 3));
            $effectivePaid = min(max(0.0, $paidAmount), $totalAmount);
            $dueAmount = max(0.0, round($totalAmount - $effectivePaid, 3));
            $totals = [
                'subtotal' => round(collect($computedLines)->sum('base'), 3),
                'total_amount' => $totalAmount,
                'paid_amount' => $effectivePaid,
                'due_amount' => $dueAmount,
                'payment_status' => $dueAmount <= 0.0001 ? 'paid' : ($effectivePaid > 0.0001 ? 'partial' : 'unpaid'),
            ];
        } else {
            $totals = $this->calculateInvoiceTotals($data['items'], $discountAmount, $taxAmount, $paidAmount);
        }

        $productIds = collect($data['items'])->pluck('product_id')->unique()->all();
        $products = Product::whereIn('id', $productIds)->get()->keyBy('id');

        return DB::transaction(function () use ($data, $tenantId, $totals, $products, $taxAmount, $computedLines) {
            $invoice = SalesInvoice::create([
                'tenant_id' => $tenantId,
                'customer_id' => $data['customer_id'],
                'delegate_id' => $data['delegate_id'] ?? null,
                'warehouse_id' => $data['warehouse_id'],
                'quotation_id' => $data['quotation_id'] ?? null,
                'date' => $data['date'] ?? now()->format('Y-m-d'),
                'invoice_no' => !empty($data['invoice_no']) ? $data['invoice_no'] : $this->documentNumberService->nextSalesInvoice($tenantId),
                'external_reference' => !empty($data['external_reference']) ? $data['external_reference'] : null,
                'status' => 'draft',
                'payment_status' => $totals['payment_status'],
                'payment_method' => $data['payment_method'],
                'total_amount' => $totals['total_amount'],
                'tax_amount' => $taxAmount,
                'discount_amount' => $data['discount_amount'] ?? 0,
                'paid_amount' => $totals['paid_amount'],
                'due_amount' => $totals['due_amount'],
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['items'] as $idx => $item) {
                $product = $products->get($item['product_id']);
                $resolvedUnitId = $item['unit_id'] ?? $product?->unit_id;
                $calc = $computedLines[$idx];

                SalesInvoiceItem::create([
                    'sales_invoice_id' => $invoice->id,
                    'product_id' => $item['product_id'],
                    'unit_id' => $resolvedUnitId,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'cost_price' => $product ? $this->calculateLineCostPrice($product, $resolvedUnitId) : 0,
                    'subtotal' => $calc['base'],
                    'tax_rate_id' => $item['tax_rate_id'] ?? null,
                    'tax_base' => $calc['base'],
                    'tax_amount' => $calc['tax'],
                ]);
            }

            return $invoice->load(['items.product', 'items.taxRate', 'customer']);
        });
    }

    /**
     * Create and complete a POS sale.
     */
    public function createPosSale(array $data, int $tenantId): SalesInvoice
    {
        $items = collect($data['items'])->map(fn ($item) => [
            'product_id' => $item['id'],
            'quantity' => $item['qty'],
            'unit_price' => $item['price'],
        ])->all();

        $invoice = $this->createDraftInvoice([
            'customer_id' => $data['customer_id'],
            'warehouse_id' => $data['warehouse_id'],
            'payment_method' => $data['payment_method'],
            'discount_amount' => $data['discount_amount'] ?? 0,
            'tax_amount' => $data['tax_amount'] ?? 0,
            'paid_amount' => $data['paid_amount'] ?? 0,
            'invoice_no' => $this->documentNumberService->nextPosInvoice($tenantId),
            'items' => $items,
        ], $tenantId);

        $this->completeInvoice($invoice);

        return $invoice->fresh(['items.product', 'customer']);
    }

    /**
     * Create and immediately process a sales return.
     */
    public function createAndProcessReturn(array $data, int $tenantId): SalesReturn
    {
        $subtotal = collect($data['items'])->sum(fn ($item) => $item['quantity'] * $item['unit_price']);
        $totalAmount = $subtotal - ($data['discount_amount'] ?? 0) + ($data['tax_amount'] ?? 0);

        return DB::transaction(function () use ($data, $tenantId, $totalAmount) {
            $return = SalesReturn::create([
                'tenant_id' => $tenantId,
                'customer_id' => $data['customer_id'],
                'warehouse_id' => $data['warehouse_id'],
                'original_invoice_id' => $data['original_invoice_id'] ?? null,
                'date' => $data['date'],
                'return_no' => $data['return_no'] ?? $this->documentNumberService->nextSalesReturn($tenantId),
                'total_amount' => $totalAmount,
                'tax_amount' => $data['tax_amount'] ?? 0,
                'discount_amount' => $data['discount_amount'] ?? 0,
                'notes' => $data['notes'] ?? null,
                'status' => 'draft',
            ]);

            foreach ($data['items'] as $item) {
                SalesReturnItem::create([
                    'sales_return_id' => $return->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'subtotal' => $item['quantity'] * $item['unit_price'],
                ]);
            }

            $this->processReturn($return);

            return $return->fresh(['items.product', 'customer']);
        });
    }

    /**
     * Complete a sales invoice and trigger inventory/financial impacts.
     */
    public function completeInvoice(SalesInvoice $invoice)
    {
        DB::transaction(function () use ($invoice) {
            $lockedInvoice = SalesInvoice::with(['items.product', 'customer'])
                ->lockForUpdate()
                ->findOrFail($invoice->id);

            if ($lockedInvoice->status === 'completed') {
                return;
            }

            if ($lockedInvoice->status === 'voided') {
                throw new \RuntimeException(___('Cannot complete a voided invoice.'));
            }

            $this->periodLockService->assertOpen($lockedInvoice->date);

            // Credit limit enforcement inside transaction with locked customer row
            if ($lockedInvoice->due_amount > 0 && $lockedInvoice->customer_id) {
                $customer = Customer::lockForUpdate()->find($lockedInvoice->customer_id);
                $limit = (float) ($customer->credit_limit ?? 0);
                if ($limit > 0 && (($customer->current_balance + $lockedInvoice->due_amount) > $limit)) {
                    throw new \RuntimeException(
                        ___('Customer credit limit exceeded. Limit:') . ' ' . number_format($limit, 2)
                        . ' / ' . ___('Balance:') . ' ' . number_format($customer->current_balance, 2)
                    );
                }
            }

            // 1. Lock inventory rows (ordered by product_id to avoid deadlocks) and validate availability
            $requiredByProduct = [];
            $productMap = [];
            foreach ($lockedInvoice->items as $item) {
                $quantityInBaseUnit = (float) $this->inventoryService->convertToBaseUnit($item->quantity, $item->unit_id);
                $requiredByProduct[$item->product_id] = ($requiredByProduct[$item->product_id] ?? 0.0) + $quantityInBaseUnit;
                $productMap[$item->product_id] = $item->product;
            }
            ksort($requiredByProduct);

            foreach ($requiredByProduct as $productId => $requiredQty) {
                $currentStock = $this->inventoryService->getLockedStock((int) $productId, (int) $lockedInvoice->warehouse_id);
                if ($currentStock < $requiredQty) {
                    $product = $productMap[$productId];
                    throw new \Exception(___('Insufficient stock for product:') . ' ' . ($product?->name ?? ('#' . $productId)) . ' (' . ___('Available:') . ' ' . $currentStock . ')');
                }
            }

            // 2. Update Inventory for each item at current per-warehouse avg_cost and capture movement values
            $movementCostByItemId = [];
            foreach ($lockedInvoice->items as $item) {
                $movement = $this->inventoryService->adjustStock(
                    $item->product_id,
                    $lockedInvoice->warehouse_id,
                    -$item->quantity, // Negative for deduction
                    'sales',
                    ___('Sales Invoice #') . $lockedInvoice->invoice_no,
                    $lockedInvoice->id,
                    $item->unit_id
                );
                $movementCostByItemId[$item->id] = abs((float) $movement->value);
            }

            // 3. Accounting Integration: Create Journal Entry using posting-time movement values for COGS
            $this->recordSalesAccountingEntry($lockedInvoice, $movementCostByItemId);

            // 4. Mark as Completed and record initial cash/bank settlement allocation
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

            // 6. Notify Tenant about the new sale
            notifyTenant(
                $lockedInvoice->tenant_id,
                ___('New Sales Invoice'),
                ___('Invoice #') . $lockedInvoice->invoice_no . ___(' has been completed for ') . $lockedInvoice->customer->name,
                route('tenant.sales.show', $lockedInvoice->id),
                'success'
            );

            // 7. Check for Low Stock after adjustment and notify if needed
            foreach ($lockedInvoice->items as $item) {
                $product = $item->product;
                $currentStock = $this->inventoryService->getProductTotalStock($product->id);
                if ($currentStock <= $product->reorder_level) {
                    notifyTenant(
                        $lockedInvoice->tenant_id,
                        ___('Low Stock Alert'),
                        ___('Product ') . $product->name . ___(' is low on stock. Current quantity: ') . $currentStock,
                        route('tenant.products.index'),
                        'warning'
                    );
                }
            }
        });

        $invoice->refresh();
    }

    /**
     * Void a completed sales invoice: restore stock, reverse GL, adjust customer balance.
     */
    public function voidInvoice(SalesInvoice $invoice): void
    {
        if ($invoice->status !== 'completed') {
            throw new \RuntimeException(___('Only completed invoices can be voided.'));
        }

        if ($invoice->returns()->exists()) {
            throw new \RuntimeException(___('Cannot void an invoice that has returns.'));
        }

        $this->periodLockService->assertOpen($invoice->date);

        $invoice->loadMissing(['items', 'customer']);

        DB::transaction(function () use ($invoice) {
            foreach ($invoice->items as $item) {
                $this->inventoryService->adjustStock(
                    $item->product_id,
                    $invoice->warehouse_id,
                    $item->quantity,
                    'sales',
                    ___('Void Sales Invoice #') . $invoice->invoice_no,
                    $invoice->id,
                    $item->unit_id
                );
            }

            $this->accountingService->reverseEntriesByReference(
                [$invoice->invoice_no, 'COGS-' . $invoice->invoice_no],
                $invoice->date,
                ___('Void Sales Invoice #') . $invoice->invoice_no
            );

            $invoice->update(['status' => 'voided']);

            /** @var SettlementService $settlement */
            $settlement = app(SettlementService::class);
            $settlement->deallocate('invoice_cash_payment', (int) $invoice->id, (int) $invoice->tenant_id);
            if ($invoice->customer_id) {
                $settlement->recomputeCustomerBalance((int) $invoice->customer_id, (int) $invoice->tenant_id);
            }
        });
    }

    /**
     * Record the accounting impact of a sale (Revenue and COGS).
     */
    protected function recordSalesAccountingEntry(SalesInvoice $invoice, array $movementCostByItemId = [])
    {
        $invoice->loadMissing('items.product');
        /** @var AccountResolver $resolver */
        $resolver = app(AccountResolver::class);
        $tenantId = (int) $invoice->tenant_id;
        $warehouseId = $invoice->warehouse_id ? (int) $invoice->warehouse_id : null;

        $items = [];
        $totalCost = !empty($movementCostByItemId)
            ? array_sum($movementCostByItemId)
            : $invoice->items->sum(fn($i) => $i->cost_price * $i->quantity);
        $taxAmount = (float) $invoice->tax_amount;
        $netRevenue = (float) $invoice->total_amount - $taxAmount;

        // --- 1. Revenue & Payment Part ---

        // Resolve revenue account(s) per line item (supports category/warehouse overrides)
        $revenueByAccount = [];
        $grossSubtotal = (float) $invoice->items->sum('subtotal');

        if ($invoice->items->isEmpty()) {
            $revAcc = $resolver->revenue(null, $warehouseId, $tenantId);
            $revenueByAccount[$revAcc->id] = $netRevenue;
        } else {
            foreach ($invoice->items as $line) {
                $revAcc = $resolver->revenue($line->product, $warehouseId, $tenantId);
                $share = $grossSubtotal > 0
                    ? $netRevenue * ((float) $line->subtotal / $grossSubtotal)
                    : ($netRevenue / max(1, $invoice->items->count()));
                $revenueByAccount[$revAcc->id] = ($revenueByAccount[$revAcc->id] ?? 0.0) + $share;
            }
        }

        // Normalize rounding remainder onto the first revenue line so total revenue credits equal $netRevenue exactly
        $firstRevKey = array_key_first($revenueByAccount);
        $sumAllocatedRev = array_sum($revenueByAccount);
        if ($firstRevKey !== null && abs($netRevenue - $sumAllocatedRev) > 0.00001) {
            $revenueByAccount[$firstRevKey] += ($netRevenue - $sumAllocatedRev);
        }

        foreach ($revenueByAccount as $accountId => $creditAmount) {
            $items[] = [
                'account_id' => $accountId,
                'debit' => 0,
                'credit' => $creditAmount,
                'description' => ___('Sales Revenue from Invoice #') . $invoice->invoice_no
            ];
        }

        // Credit: VAT Payable per distinct VAT output account (derived from line tax_rates when present)
        $invoice->loadMissing('items.taxRate');
        if ($taxAmount > 0) {
            \Database\Seeders\StandardCOASeeder::ensureVatAccountsForTenant($invoice->tenant_id);
            cache()->forget("account_{$invoice->tenant_id}_2102");
            $resolver->clearCache($tenantId);

            $lineTaxSum = (float) $invoice->items->sum('tax_amount');
            if ($lineTaxSum > 0.0001) {
                $vatByAccount = [];
                foreach ($invoice->items as $line) {
                    $lt = (float) $line->tax_amount;
                    if ($lt <= 0) {
                        continue;
                    }
                    $vatAccId = $line->taxRate?->output_account_id
                        ?: $resolver->vatOutput(null, $warehouseId, $tenantId)->id;
                    $vatByAccount[$vatAccId] = ($vatByAccount[$vatAccId] ?? 0.0) + $lt;
                }
                foreach ($vatByAccount as $vatAccId => $vatAmt) {
                    $items[] = [
                        'account_id' => $vatAccId,
                        'debit' => 0,
                        'credit' => round($vatAmt, 3),
                        'description' => ___('VAT on Sale #') . $invoice->invoice_no
                    ];
                }
            } else {
                try {
                    $vatPayable = $resolver->vatOutput(null, $warehouseId, $tenantId);
                    $items[] = [
                        'account_id' => $vatPayable->id,
                        'debit' => 0,
                        'credit' => $taxAmount,
                        'description' => ___('VAT on Sale #') . $invoice->invoice_no
                    ];
                } catch (\App\Exceptions\MissingAccountMappingException $e) {
                    if (\App\Models\AccountMapping::withoutGlobalScopes()->where('tenant_id', $tenantId)->exists()) {
                        throw $e;
                    }
                    $items[0]['credit'] += $taxAmount;
                }
            }
        }

        // Clamp effective paid/due so overpayment never causes an unbalanced journal entry
        $effectivePaid = min(max(0, (float) $invoice->paid_amount), (float) $invoice->total_amount);
        $effectiveDue = max(0, (float) $invoice->total_amount - $effectivePaid);

        // Debit portion: Bank or Cash if paid
        if ($effectivePaid > 0) {
            $cashAcc = $invoice->payment_method === 'bank'
                ? $resolver->bank(null, $warehouseId, $tenantId)
                : $resolver->cash(null, $warehouseId, $tenantId);
            $items[] = [
                'account_id' => $cashAcc->id,
                'debit' => $effectivePaid,
                'credit' => 0,
                'description' => ___('Cash payment for Sale #') . $invoice->invoice_no
            ];
        }

        // Debit portion: Accounts Receivable (ar) if due
        if ($effectiveDue > 0) {
            $arAcc = $resolver->ar(null, $warehouseId, $tenantId);
            $items[] = [
                'account_id' => $arAcc->id,
                'debit' => $effectiveDue,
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
        if ($totalCost <= 0) {
            return;
        }

        $cogsByAccount = [];
        $invByAccount = [];
        foreach ($invoice->items as $line) {
            $lineCost = array_key_exists($line->id, $movementCostByItemId)
                ? (float) $movementCostByItemId[$line->id]
                : (float) $line->cost_price * (float) $line->quantity;
            if ($lineCost <= 0) {
                continue;
            }
            $cogsAcc = $resolver->cogs($line->product, $warehouseId, $tenantId);
            $invAcc = $resolver->inventory($line->product, $warehouseId, $tenantId);
            $cogsByAccount[$cogsAcc->id] = ($cogsByAccount[$cogsAcc->id] ?? 0.0) + $lineCost;
            $invByAccount[$invAcc->id] = ($invByAccount[$invAcc->id] ?? 0.0) + $lineCost;
        }

        $cogsItems = [];
        foreach ($cogsByAccount as $accountId => $amount) {
            $cogsItems[] = [
                'account_id' => $accountId,
                'debit' => $amount,
                'credit' => 0,
                'description' => ___('Cost of Goods Sold for Sale #') . $invoice->invoice_no
            ];
        }

        foreach ($invByAccount as $accountId => $amount) {
            $cogsItems[] = [
                'account_id' => $accountId,
                'debit' => 0,
                'credit' => $amount,
                'description' => ___('Inventory reduction for Sale #') . $invoice->invoice_no
            ];
        }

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
        if ($return->status === 'completed') {
            return;
        }

        $this->periodLockService->assertOpen($return->date);

        DB::transaction(function () use ($return) {
            $lockedReturn = \App\Models\SalesReturn::with('items')->lockForUpdate()->findOrFail($return->id);
            if ($lockedReturn->status === 'completed') {
                return;
            }

            // 1. Restore Inventory for each item (preserving unit_id if set)
            foreach ($lockedReturn->items as $item) {
                $this->inventoryService->adjustStock(
                    $item->product_id,
                    $lockedReturn->warehouse_id,
                    $item->quantity, // Positive for restoration
                    'sales_return',
                    ___('Sales Return #') . $lockedReturn->return_no,
                    $lockedReturn->id,
                    $item->unit_id ?? null
                );
            }

            // 2. Credit Note numbering & open-item allocation against original invoice
            /** @var SettlementService $settlement */
            $settlement = app(SettlementService::class);

            $creditNoteNo = $lockedReturn->credit_note_no
                ?: $this->documentNumberService->nextCreditNote((int) $lockedReturn->tenant_id);
            $returnDate = $lockedReturn->date instanceof \Carbon\CarbonInterface
                ? $lockedReturn->date->format('Y-m-d')
                : (string) $lockedReturn->date;

            $arCredit = (float) $lockedReturn->total_amount;
            $cashCredit = 0.0;
            $settlementPaymentMethod = 'cash';

            if ($lockedReturn->original_invoice_id) {
                $originalInvoice = SalesInvoice::withoutGlobalScopes()
                    ->lockForUpdate()
                    ->find($lockedReturn->original_invoice_id);

                if ($originalInvoice) {
                    $settlementPaymentMethod = $originalInvoice->payment_method ?: 'cash';
                    $openOnOriginal = $settlement->openAmount($originalInvoice);

                    if ((float) $lockedReturn->total_amount > (float) $originalInvoice->total_amount + 0.0001) {
                        throw new \RuntimeException(___('Return amount exceeds original invoice total.'));
                    }

                    $arCredit = min((float) $lockedReturn->total_amount, $openOnOriginal);
                    $cashCredit = max(0.0, round((float) $lockedReturn->total_amount - $arCredit, 3));

                    if ($arCredit > 0.0001) {
                        $settlement->allocate($originalInvoice, 'credit_note', (int) $lockedReturn->id, $arCredit, $returnDate);
                    }
                }
            } elseif ($lockedReturn->customer_id) {
                // FIFO-allocate credit note against the customer's open completed sales invoices
                $remainingReturn = (float) $lockedReturn->total_amount;
                $allocatedTotal = 0.0;

                $openInvoices = SalesInvoice::withoutGlobalScopes()
                    ->where('tenant_id', $lockedReturn->tenant_id)
                    ->where('customer_id', $lockedReturn->customer_id)
                    ->where('status', 'completed')
                    ->where('due_amount', '>', 0)
                    ->orderBy('date')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                foreach ($openInvoices as $openInv) {
                    if ($remainingReturn <= 0.0001) {
                        break;
                    }
                    $openAmt = $settlement->openAmount($openInv);
                    if ($openAmt <= 0.0001) {
                        continue;
                    }
                    $toApply = min($remainingReturn, $openAmt);
                    $settlement->allocate($openInv, 'credit_note', (int) $lockedReturn->id, $toApply, $returnDate);
                    $allocatedTotal += $toApply;
                    $remainingReturn = round($remainingReturn - $toApply, 3);
                }

                // If any unallocated remainder exists beyond open invoices, keep customer balance reduced
                if ($remainingReturn > 0.0001) {
                    $customer = Customer::find($lockedReturn->customer_id);
                    if ($customer) {
                        $customer->decrement('current_balance', $remainingReturn);
                    }
                }
            }

            // 3. Accounting Integration: Return Entry (splits credit between AR and Cash/Bank based on settlement)
            $this->recordReturnAccountingEntry($lockedReturn, $arCredit, $cashCredit, $settlementPaymentMethod);

            // 4. Mark as Completed with Credit Note metadata
            $lockedReturn->update([
                'status' => 'completed',
                'credit_note_no' => $creditNoteNo,
                'credit_note_date' => $returnDate,
            ]);
        });
    }

    protected function recordReturnAccountingEntry(\App\Models\SalesReturn $return, ?float $arCredit = null, float $cashCredit = 0.0, string $paymentMethod = 'cash')
    {
        $return->loadMissing(['items.product', 'originalInvoice.items']);
        /** @var AccountResolver $resolver */
        $resolver = app(AccountResolver::class);
        $tenantId = (int) $return->tenant_id;
        $warehouseId = $return->warehouse_id ? (int) $return->warehouse_id : null;
        $firstProduct = $return->items->first()?->product;

        $netRevenue = (float) $return->total_amount - (float) $return->tax_amount;
        $taxAmount = (float) $return->tax_amount;

        $items = [];

        // Debit: Sales Revenue per line (respects product category overrides)
        $revByAccount = [];
        $lineTotal = 0.0;
        foreach ($return->items as $line) {
            $lineNet = (float) ($line->tax_base ?? $line->subtotal ?? ((float) $line->quantity * (float) $line->unit_price));
            if ($lineNet <= 0) {
                continue;
            }
            $revAcc = $resolver->revenue($line->product, $warehouseId, $tenantId);
            $revByAccount[$revAcc->id] = ($revByAccount[$revAcc->id] ?? 0.0) + $lineNet;
            $lineTotal += $lineNet;
        }

        $targetNet = $netRevenue > 0 ? $netRevenue : (float) $return->total_amount;
        if (empty($revByAccount)) {
            $revAcc = $resolver->revenue($firstProduct, $warehouseId, $tenantId);
            $revByAccount[$revAcc->id] = $targetNet;
        } elseif (abs($lineTotal - $targetNet) > 0.0001 && $lineTotal > 0) {
            $ratio = $targetNet / $lineTotal;
            $allocated = 0.0;
            $keys = array_keys($revByAccount);
            foreach ($keys as $idx => $accId) {
                if ($idx === count($keys) - 1) {
                    $revByAccount[$accId] = round($targetNet - $allocated, 3);
                } else {
                    $revByAccount[$accId] = round($revByAccount[$accId] * $ratio, 3);
                    $allocated += $revByAccount[$accId];
                }
            }
        }

        foreach ($revByAccount as $accId => $amount) {
            if ($amount <= 0) {
                continue;
            }
            $items[] = [
                'account_id' => $accId,
                'debit' => $amount,
                'credit' => 0,
                'description' => ___('Reverse revenue for Return #') . $return->return_no
            ];
        }

        if ($taxAmount > 0) {
            try {
                $vatPayable = $resolver->vatOutput(null, $warehouseId, $tenantId);
                $items[] = [
                    'account_id' => $vatPayable->id,
                    'debit' => $taxAmount,
                    'credit' => 0,
                    'description' => ___('Reverse VAT for Return #') . $return->return_no
                ];
            } catch (\App\Exceptions\MissingAccountMappingException $e) {
                if (\App\Models\AccountMapping::withoutGlobalScopes()->where('tenant_id', $tenantId)->exists()) {
                    throw $e;
                }
                $items[0]['debit'] += $taxAmount;
            }
        }

        // Credit split: unpaid portion credits AR (1103), paid portion credits Cash (1101) or Bank (1102)
        $arAmount = $arCredit !== null ? $arCredit : (float) $return->total_amount;
        if ($arAmount > 0.0001) {
            $arAcc = $resolver->ar(null, $warehouseId, $tenantId);
            $items[] = [
                'account_id' => $arAcc->id,
                'debit' => 0,
                'credit' => $arAmount,
                'description' => ___('Decrease customer balance for Return #') . $return->return_no
            ];
        }

        if ($cashCredit > 0.0001) {
            $refundAcc = $paymentMethod === 'bank'
                ? $resolver->bank(null, $warehouseId, $tenantId)
                : $resolver->cash(null, $warehouseId, $tenantId);
            $items[] = [
                'account_id' => $refundAcc->id,
                'debit' => 0,
                'credit' => $cashCredit,
                'description' => ___('Refund for Return #') . $return->return_no
            ];
        }

        $this->accountingService->createEntry(
            $return->date,
            ___('Sales Return #') . $return->return_no,
            $items,
            $return->return_no,
            'auto'
        );

        // Reverse COGS per line (respects product category overrides)
        $originalItems = $return->originalInvoice?->items?->keyBy('product_id');
        $invByAccount = [];
        $cogsByAccount = [];

        foreach ($return->items as $line) {
            if ($originalItems && $originalItems->has($line->product_id)) {
                $unitCost = (float) $originalItems->get($line->product_id)->cost_price;
            } else {
                $prod = $line->product ?? Product::find($line->product_id);
                $unitCost = $prod ? $this->calculateLineCostPrice($prod, $line->unit_id ?? null) : 0.0;
            }

            $lineCost = round($unitCost * (float) $line->quantity, 3);
            if ($lineCost <= 0) {
                continue;
            }

            $invAcc = $resolver->inventory($line->product, $warehouseId, $tenantId);
            $cogsAcc = $resolver->cogs($line->product, $warehouseId, $tenantId);
            $invByAccount[$invAcc->id] = ($invByAccount[$invAcc->id] ?? 0.0) + $lineCost;
            $cogsByAccount[$cogsAcc->id] = ($cogsByAccount[$cogsAcc->id] ?? 0.0) + $lineCost;
        }

        if (!empty($invByAccount)) {
            $cogsItems = [];
            foreach ($invByAccount as $accId => $amount) {
                $cogsItems[] = [
                    'account_id' => $accId,
                    'debit' => round($amount, 3),
                    'credit' => 0,
                    'description' => ___('Restore inventory for Return #') . $return->return_no
                ];
            }
            foreach ($cogsByAccount as $accId => $amount) {
                $cogsItems[] = [
                    'account_id' => $accId,
                    'debit' => 0,
                    'credit' => round($amount, 3),
                    'description' => ___('Reverse COGS for Return #') . $return->return_no
                ];
            }

            $this->accountingService->createEntry(
                $return->date,
                ___('COGS reversal for Return #') . $return->return_no,
                $cogsItems,
                'COGS-' . $return->return_no,
                'auto'
            );
        }
    }

    /**
     * Resolve return cost from original invoice lines when possible.
     */
    protected function resolveReturnCost(\App\Models\SalesReturn $return): float
    {
        $totalCost = 0.0;
        $originalItems = $return->originalInvoice?->items?->keyBy('product_id');

        foreach ($return->items as $item) {
            $unitCost = null;

            if ($originalItems && $originalItems->has($item->product_id)) {
                $unitCost = (float) $originalItems->get($item->product_id)->cost_price;
            } else {
                $product = Product::find($item->product_id);
                $unitCost = $product ? $this->calculateLineCostPrice($product, $item->unit_id ?? null) : 0;
            }

            $totalCost += $unitCost * (float) $item->quantity;
        }

        return $totalCost;
    }
}
