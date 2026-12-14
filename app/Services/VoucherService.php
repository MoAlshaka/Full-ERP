<?php

namespace App\Services;

use App\Models\Voucher;
use App\Models\Customer;
use App\Models\Supplier;
use App\Models\Account;
use App\Models\SalesInvoice;
use App\Models\PurchaseInvoice;
use Illuminate\Support\Facades\DB;
use App\Support\TenantContext;

class VoucherService
{
    public function __construct(
        protected AccountingService $accountingService,
        protected DocumentNumberService $documentNumberService,
        protected PeriodLockService $periodLockService
    ) {}

    /**
     * Process a financial voucher and its accounting impact.
     */
    public function processVoucher(array $data)
    {
        $this->periodLockService->assertOpen($data['date'] ?? now()->format('Y-m-d'));

        return DB::transaction(function () use ($data) {
            $tenantId = TenantContext::id();

            $voucher = Voucher::create([
                'tenant_id' => $tenantId,
                'voucher_no' => $data['voucher_no'] ?? $this->documentNumberService->nextVoucher($tenantId, $data['type']),
                'date' => $data['date'] ?? now()->format('Y-m-d'),
                'type' => $data['type'],
                'amount' => $data['amount'],
                'safe_account_id' => $data['safe_account_id'],
                'customer_id' => $data['customer_id'] ?? null,
                'supplier_id' => $data['supplier_id'] ?? null,
                'other_account_id' => $data['other_account_id'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            // 2. Allocate voucher to open invoices via SettlementService & derive entity balance
            $this->allocateVoucherToOpenInvoices($voucher);
            $this->updateEntityBalance($voucher);

            // 3. Record Accounting Entry
            $this->recordAccountingEntry($voucher);

            // 4. Notify Tenant about the new voucher
            $typeName = $voucher->type == 'receipt' ? ___('Receipt Voucher') : ___('Payment Voucher');
            notifyTenant(
                $voucher->tenant_id,
                $typeName . ___(' Processed'),
                $typeName . ' #' . $voucher->voucher_no . ___(' for amount ') . $voucher->amount . ___(' has been recorded.'),
                route('tenant.vouchers.index'),
                $voucher->type == 'receipt' ? 'success' : 'info'
            );

            return $voucher;
        });
    }

    protected function updateEntityBalance(Voucher $voucher)
    {
        /** @var SettlementService $settlement */
        $settlement = app(SettlementService::class);

        if ($voucher->customer_id) {
            $settlement->recomputeCustomerBalance((int) $voucher->customer_id, (int) $voucher->tenant_id);
        } elseif ($voucher->supplier_id) {
            $settlement->recomputeSupplierBalance((int) $voucher->supplier_id, (int) $voucher->tenant_id);
        }
    }

    /**
     * Auto-allocate customer receipt vouchers to open Sales Invoices (FIFO)
     * and supplier payment vouchers to open Purchase Invoices (FIFO)
     * through SettlementService so invoice_allocations is the single source of truth.
     */
    protected function allocateVoucherToOpenInvoices(Voucher $voucher): void
    {
        $remaining = (float) $voucher->amount;
        if ($remaining <= 0) {
            return;
        }

        /** @var SettlementService $settlement */
        $settlement = app(SettlementService::class);
        $date = $voucher->date instanceof \Carbon\CarbonInterface
            ? $voucher->date->format('Y-m-d')
            : (string) $voucher->date;

        if ($voucher->customer_id && $voucher->type === 'receipt') {
            $invoices = SalesInvoice::where('tenant_id', $voucher->tenant_id)
                ->where('customer_id', $voucher->customer_id)
                ->where('status', 'completed')
                ->where('due_amount', '>', 0)
                ->orderBy('date')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($invoices as $invoice) {
                if ($remaining <= 0.0001) {
                    break;
                }
                $open = $settlement->openAmount($invoice);
                if ($open <= 0.0001) {
                    continue;
                }
                $apply = min($remaining, $open);
                $settlement->allocate($invoice, 'receipt_voucher', (int) $voucher->id, $apply, $date);
                $remaining -= $apply;
            }
        } elseif ($voucher->supplier_id && $voucher->type === 'payment') {
            $invoices = PurchaseInvoice::where('tenant_id', $voucher->tenant_id)
                ->where('supplier_id', $voucher->supplier_id)
                ->where('status', 'completed')
                ->where('due_amount', '>', 0)
                ->orderBy('date')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($invoices as $invoice) {
                if ($remaining <= 0.0001) {
                    break;
                }
                $open = $settlement->openAmount($invoice);
                if ($open <= 0.0001) {
                    continue;
                }
                $apply = min($remaining, $open);
                $settlement->allocate($invoice, 'payment_voucher', (int) $voucher->id, $apply, $date);
                $remaining -= $apply;
            }
        }
    }

    protected function recordAccountingEntry(Voucher $voucher)
    {
        $items = [];
        $description = ($voucher->type == 'receipt' ? ___('Receipt Voucher #') : ___('Payment Voucher #')) . $voucher->voucher_no;

        // Determine destination/source account for the entity via AccountResolver
        /** @var AccountResolver $resolver */
        $resolver = app(AccountResolver::class);
        $tenantId = (int) $voucher->tenant_id;

        $targetAccountId = null;
        if ($voucher->customer_id) {
            $targetAccountId = $resolver->ar(null, null, $tenantId)->id;
        } elseif ($voucher->supplier_id) {
            $targetAccountId = $resolver->ap(null, null, $tenantId)->id;
        } else {
            $targetAccountId = $voucher->other_account_id;
        }

        if ($voucher->type == 'receipt') {
            // Receipt: Debit Safe, Credit Target
            $items[] = [
                'account_id' => $voucher->safe_account_id,
                'debit' => $voucher->amount,
                'credit' => 0,
                'description' => $description
            ];
            $items[] = [
                'account_id' => $targetAccountId,
                'debit' => 0,
                'credit' => $voucher->amount,
                'description' => $description
            ];
        } else {
            // Payment: Debit Target, Credit Safe
            $items[] = [
                'account_id' => $targetAccountId,
                'debit' => $voucher->amount,
                'credit' => 0,
                'description' => $description
            ];
            $items[] = [
                'account_id' => $voucher->safe_account_id,
                'debit' => 0,
                'credit' => $voucher->amount,
                'description' => $description
            ];
        }

        $this->accountingService->createEntry(
            $voucher->date,
            $description,
            $items,
            $voucher->voucher_no,
            'auto'
        );
    }
}
