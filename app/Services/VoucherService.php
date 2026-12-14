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

            // 2. Update Customer/Supplier balances & allocate FIFO to open invoices
            $this->updateEntityBalance($voucher);
            $this->allocateVoucherToOpenInvoices($voucher);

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
        if ($voucher->customer_id) {
            $customer = Customer::find($voucher->customer_id);
            if ($customer) {
                if ($voucher->type == 'receipt') {
                    $customer->decrement('current_balance', $voucher->amount);
                } else {
                    $customer->increment('current_balance', $voucher->amount);
                }
            }
        } elseif ($voucher->supplier_id) {
            $supplier = Supplier::find($voucher->supplier_id);
            if ($supplier) {
                if ($voucher->type == 'receipt') {
                    $supplier->increment('current_balance', $voucher->amount);
                } else {
                    $supplier->decrement('current_balance', $voucher->amount);
                }
            }
        }
    }

    /**
     * Auto-allocate customer receipt vouchers to open Sales Invoices (FIFO)
     * and supplier payment vouchers to open Purchase Invoices (FIFO)
     * so AR/AP Aging reports reconcile with voucher settlements.
     */
    protected function allocateVoucherToOpenInvoices(Voucher $voucher): void
    {
        $remaining = (float) $voucher->amount;
        if ($remaining <= 0) {
            return;
        }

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
                $due = (float) $invoice->due_amount;
                $apply = min($remaining, $due);
                $newPaid = (float) $invoice->paid_amount + $apply;
                $newDue = max(0, $due - $apply);

                $invoice->update([
                    'paid_amount' => $newPaid,
                    'due_amount' => $newDue,
                    'payment_status' => $newDue <= 0.0001 ? 'paid' : 'partial',
                ]);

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
                $due = (float) $invoice->due_amount;
                $apply = min($remaining, $due);
                $newPaid = (float) $invoice->paid_amount + $apply;
                $newDue = max(0, $due - $apply);

                $invoice->update([
                    'paid_amount' => $newPaid,
                    'due_amount' => $newDue,
                    'payment_status' => $newDue <= 0.0001 ? 'paid' : 'partial',
                ]);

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
