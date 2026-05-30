<?php

namespace App\Services;

use App\Models\Voucher;
use App\Models\Customer;
use App\Models\Supplier;
use App\Models\Account;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class VoucherService
{
    protected AccountingService $accountingService;

    public function __construct(AccountingService $accountingService)
    {
        $this->accountingService = $accountingService;
    }

    /**
     * Process a financial voucher and its accounting impact.
     */
    public function processVoucher(array $data)
    {
        return DB::transaction(function () use ($data) {
            $tenantId = Auth::guard('admin')->check() ? Auth::guard('admin')->user()->tenant_id : Auth::user()->tenant_id;

            // 1. Create the Voucher record
            $voucher = Voucher::create([
                'tenant_id' => $tenantId,
                'voucher_no' => $data['voucher_no'] ?? (($data['type'] == 'receipt' ? 'RV-' : 'PV-') . time()),
                'date' => $data['date'] ?? now()->format('Y-m-d'),
                'type' => $data['type'],
                'amount' => $data['amount'],
                'safe_account_id' => $data['safe_account_id'],
                'customer_id' => $data['customer_id'] ?? null,
                'supplier_id' => $data['supplier_id'] ?? null,
                'other_account_id' => $data['other_account_id'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            // 2. Update Customer/Supplier balances if applicable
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
        if ($voucher->customer_id) {
            $customer = Customer::find($voucher->customer_id);
            if ($voucher->type == 'receipt') {
                $customer->decrement('current_balance', $voucher->amount);
            } else {
                $customer->increment('current_balance', $voucher->amount);
            }
        } elseif ($voucher->supplier_id) {
            $supplier = Supplier::find($voucher->supplier_id);
            if ($voucher->type == 'receipt') {
                $supplier->increment('current_balance', $voucher->amount);
            } else {
                $supplier->decrement('current_balance', $voucher->amount);
            }
        }
    }

    protected function recordAccountingEntry(Voucher $voucher)
    {
        $items = [];
        $description = ($voucher->type == 'receipt' ? ___('Receipt Voucher #') : ___('Payment Voucher #')) . $voucher->voucher_no;

        // Determine destination/source account for the entity
        $targetAccountId = null;
        if ($voucher->customer_id) {
            $targetAccountId = $this->accountingService->getAccountByCode('1103')->id; // AR
        } elseif ($voucher->supplier_id) {
            $targetAccountId = $this->accountingService->getAccountByCode('2101')->id; // AP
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
