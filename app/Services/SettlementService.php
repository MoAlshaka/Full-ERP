<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\InvoiceAllocation;
use App\Models\PurchaseInvoice;
use App\Models\SalesInvoice;
use App\Models\Supplier;
use Illuminate\Support\Facades\DB;

class SettlementService
{
    /**
     * Allocate a payment/credit source against an open sales or purchase invoice.
     */
    public function allocate(SalesInvoice|PurchaseInvoice $invoice, string $sourceType, int $sourceId, float $amount, string $date): InvoiceAllocation
    {
        if ($amount <= 0) {
            throw new \RuntimeException(___('Allocation amount must be greater than zero.'));
        }

        return DB::transaction(function () use ($invoice, $sourceType, $sourceId, $amount, $date) {
            $locked = $this->lockInvoice($invoice);
            $open = $this->openAmount($locked);

            if ($amount > $open + 0.0001) {
                throw new \RuntimeException(
                    "Over-allocation rejected: attempted to allocate {$amount} against open amount {$open}."
                );
            }

            $allocation = InvoiceAllocation::withoutGlobalScopes()->create([
                'tenant_id' => $locked->tenant_id,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'invoice_type' => $this->invoiceType($locked),
                'invoice_id' => $locked->id,
                'amount' => round($amount, 3),
                'allocated_at' => $date,
            ]);

            $this->recalculate($locked);

            return $allocation;
        });
    }

    /**
     * Recompute paid_amount, due_amount, and payment_status from invoice_allocations only.
     * Also updates the derived Customer/Supplier current_balance cache.
     */
    public function recalculate(SalesInvoice|PurchaseInvoice $invoice): void
    {
        DB::transaction(function () use ($invoice) {
            $locked = $this->lockInvoice($invoice);
            $type = $this->invoiceType($locked);

            $allocated = (float) InvoiceAllocation::withoutGlobalScopes()
                ->where('tenant_id', $locked->tenant_id)
                ->where('invoice_type', $type)
                ->where('invoice_id', $locked->id)
                ->sum('amount');

            $total = (float) $locked->total_amount;
            $paid = min($total, round($allocated, 3));
            $due = max(0.0, round($total - $paid, 3));
            $status = $due <= 0.0001 ? 'paid' : ($paid > 0.0001 ? 'partial' : 'unpaid');

            $locked->update([
                'paid_amount' => $paid,
                'due_amount' => $due,
                'payment_status' => $status,
            ]);

            if ($locked instanceof SalesInvoice && $locked->customer_id) {
                $this->recomputeCustomerBalance((int) $locked->customer_id, (int) $locked->tenant_id);
            } elseif ($locked instanceof PurchaseInvoice && $locked->supplier_id) {
                $this->recomputeSupplierBalance((int) $locked->supplier_id, (int) $locked->tenant_id);
            }
        });
    }

    /**
     * Remove all allocations created by a source (e.g. voucher reversal) and recalculate affected invoices.
     */
    public function deallocate(string $sourceType, int $sourceId, ?int $tenantId = null): void
    {
        DB::transaction(function () use ($sourceType, $sourceId, $tenantId) {
            $query = InvoiceAllocation::withoutGlobalScopes()
                ->where('source_type', $sourceType)
                ->where('source_id', $sourceId);

            if ($tenantId !== null) {
                $query->where('tenant_id', $tenantId);
            }

            $allocations = $query->get();

            if ($allocations->isEmpty()) {
                return;
            }

            InvoiceAllocation::withoutGlobalScopes()
                ->whereIn('id', $allocations->pluck('id')->all())
                ->delete();

            foreach ($allocations->unique(fn ($a) => $a->invoice_type . ':' . $a->invoice_id) as $alloc) {
                $invoice = $alloc->invoice_type === 'sales'
                    ? SalesInvoice::withoutGlobalScopes()->find($alloc->invoice_id)
                    : PurchaseInvoice::withoutGlobalScopes()->find($alloc->invoice_id);

                if ($invoice) {
                    $this->recalculate($invoice);
                }
            }
        });
    }

    /**
     * Compute the remaining open (unsettled) amount on an invoice from its allocations.
     */
    public function openAmount(SalesInvoice|PurchaseInvoice $invoice): float
    {
        $type = $this->invoiceType($invoice);

        $allocated = (float) InvoiceAllocation::withoutGlobalScopes()
            ->where('tenant_id', $invoice->tenant_id)
            ->where('invoice_type', $type)
            ->where('invoice_id', $invoice->id)
            ->sum('amount');

        return max(0.0, round((float) $invoice->total_amount - $allocated, 3));
    }

    /**
     * Derive Customer::current_balance from completed sales invoices' open due_amount.
     */
    public function recomputeCustomerBalance(int $customerId, int $tenantId): float
    {
        $balance = (float) SalesInvoice::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('customer_id', $customerId)
            ->where('status', 'completed')
            ->sum('due_amount');

        Customer::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('id', $customerId)
            ->update(['current_balance' => round($balance, 3)]);

        return round($balance, 3);
    }

    /**
     * Derive Supplier::current_balance from completed purchase invoices' open due_amount.
     */
    public function recomputeSupplierBalance(int $supplierId, int $tenantId): float
    {
        $balance = (float) PurchaseInvoice::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('supplier_id', $supplierId)
            ->where('status', 'completed')
            ->sum('due_amount');

        Supplier::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('id', $supplierId)
            ->update(['current_balance' => round($balance, 3)]);

        return round($balance, 3);
    }

    protected function lockInvoice(SalesInvoice|PurchaseInvoice $invoice): SalesInvoice|PurchaseInvoice
    {
        $class = get_class($invoice);

        return $class::withoutGlobalScopes()->lockForUpdate()->findOrFail($invoice->id);
    }

    protected function invoiceType(SalesInvoice|PurchaseInvoice $invoice): string
    {
        return $invoice instanceof SalesInvoice ? 'sales' : 'purchase';
    }
}
