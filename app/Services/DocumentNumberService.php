<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;

class DocumentNumberService
{
    /**
     * Generate the next sequential document number for a tenant.
     */
    public function next(int $tenantId, string $modelClass, string $column, string $prefix, int $padLength = 5): string
    {
        /** @var Model $modelClass */
        $lastNumber = $modelClass::query()
            ->where('tenant_id', $tenantId)
            ->where($column, 'like', $prefix . '%')
            ->orderByDesc($column)
            ->value($column);

        if ($lastNumber) {
            $sequence = (int) str_replace($prefix, '', $lastNumber) + 1;
        } else {
            $sequence = 1;
        }

        return $prefix . str_pad((string) $sequence, $padLength, '0', STR_PAD_LEFT);
    }

    public function nextSalesInvoice(int $tenantId, string $prefix = 'SAL-'): string
    {
        return $this->next($tenantId, \App\Models\SalesInvoice::class, 'invoice_no', $prefix);
    }

    public function nextPosInvoice(int $tenantId): string
    {
        return $this->next($tenantId, \App\Models\SalesInvoice::class, 'invoice_no', 'POS-');
    }

    public function nextPurchaseReference(int $tenantId, string $prefix = 'PUR-'): string
    {
        return $this->next($tenantId, \App\Models\PurchaseInvoice::class, 'reference_no', $prefix);
    }

    public function nextSalesReturn(int $tenantId, string $prefix = 'RET-'): string
    {
        return $this->next($tenantId, \App\Models\SalesReturn::class, 'return_no', $prefix);
    }

    public function nextPurchaseReturn(int $tenantId, string $prefix = 'PRET-'): string
    {
        return $this->next($tenantId, \App\Models\PurchaseReturn::class, 'return_no', $prefix);
    }

    public function nextProductionOrder(int $tenantId, string $prefix = 'PROD-'): string
    {
        return $this->next($tenantId, \App\Models\ProductionOrder::class, 'order_no', $prefix);
    }

    public function nextMoneyTransfer(int $tenantId, string $prefix = 'TRF-'): string
    {
        return $this->next($tenantId, \App\Models\MoneyTransfer::class, 'transfer_no', $prefix);
    }

    public function nextVoucher(int $tenantId, string $type): string
    {
        $prefix = $type === 'receipt' ? 'RV-' : 'PV-';

        return $this->next($tenantId, \App\Models\Voucher::class, 'voucher_no', $prefix);
    }

    public function nextQuotation(int $tenantId, string $prefix = 'QUO-'): string
    {
        return $this->next($tenantId, \App\Models\Quotation::class, 'reference_number', $prefix);
    }

    public function nextExpense(int $tenantId, string $prefix = 'EXP-'): string
    {
        return $this->next($tenantId, \App\Models\Expense::class, 'reference_number', $prefix);
    }

    public function nextRecurringInvoice(int $tenantId, string $prefix = 'RI-'): string
    {
        return $this->next($tenantId, \App\Models\RecurringInvoice::class, 'invoice_no', $prefix);
    }

    public function nextPurchaseOrder(int $tenantId, string $prefix = 'PO-'): string
    {
        return $this->next($tenantId, \App\Models\PurchaseOrder::class, 'reference_no', $prefix);
    }

    public function nextFixedAsset(int $tenantId, string $prefix = 'FA-'): string
    {
        return $this->next($tenantId, \App\Models\FixedAsset::class, 'asset_code', $prefix);
    }

    public function nextJournalEntry(int $tenantId, string $prefix = 'JE-'): string
    {
        return $this->next($tenantId, \App\Models\JournalEntry::class, 'reference_no', $prefix);
    }
}
