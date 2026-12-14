<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;

class DocumentNumberService
{
    /**
     * Generate the next sequential document number for a tenant.
     * Uses row locking and numeric suffix extraction to avoid lexicographical
     * overflow after 99999 and prevent custom non-numeric references from resetting sequences.
     */
    public function next(int $tenantId, string $modelClass, string $column, string $prefix, int $padLength = 5): string
    {
        /** @var Model $modelClass */
        $query = $modelClass::query();

        if (method_exists($modelClass, 'bootSoftDeletes')) {
            $query->withTrashed();
        }

        $numbers = $query
            ->where('tenant_id', $tenantId)
            ->where($column, 'like', $prefix . '%')
            ->lockForUpdate()
            ->pluck($column);

        $maxSequence = 0;
        $prefixLen = strlen($prefix);

        foreach ($numbers as $num) {
            if (!is_string($num) || !str_starts_with($num, $prefix)) {
                continue;
            }
            $suffix = substr($num, $prefixLen);
            if ($suffix !== '' && ctype_digit($suffix)) {
                $val = (int) $suffix;
                if ($val > $maxSequence) {
                    $maxSequence = $val;
                }
            }
        }

        $sequence = $maxSequence + 1;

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

    public function nextCreditNote(int $tenantId, string $prefix = 'CN-'): string
    {
        return $this->next($tenantId, \App\Models\SalesReturn::class, 'credit_note_no', $prefix);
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

    public function nextSalesOrder(int $tenantId, string $prefix = 'SO-'): string
    {
        return $this->next($tenantId, \App\Models\SalesOrder::class, 'order_no', $prefix);
    }

    public function nextDeliveryNote(int $tenantId, string $prefix = 'DN-'): string
    {
        return $this->next($tenantId, \App\Models\DeliveryNote::class, 'delivery_no', $prefix);
    }

    public function nextGoodsReceiptNote(int $tenantId, string $prefix = 'GRN-'): string
    {
        return $this->next($tenantId, \App\Models\GoodsReceiptNote::class, 'grn_no', $prefix);
    }
}
