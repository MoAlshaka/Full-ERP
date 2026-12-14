<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class DocumentNumberService
{
    /**
     * Generate the next sequential document number for a tenant in O(1) time.
     * Locks the single row in document_sequences, increments next_value, and formats.
     */
    public function next(int $tenantId, string $modelClass, string $column, string $prefix, int $padLength = 5): string
    {
        /** @var Model $instance */
        $instance = new $modelClass();
        $key = substr($instance->getTable() . ':' . $column, 0, 64);

        $sequence = DB::transaction(function () use ($tenantId, $modelClass, $column, $key, $prefix) {
            $row = DB::table('document_sequences')
                ->where('tenant_id', $tenantId)
                ->where('key', $key)
                ->where('prefix', $prefix)
                ->lockForUpdate()
                ->first();

            if ($row) {
                $seq = (int) $row->next_value;
                DB::table('document_sequences')
                    ->where('id', $row->id)
                    ->update([
                        'next_value' => $seq + 1,
                        'updated_at' => now(),
                    ]);

                return $seq;
            }

            // First-time lazy seed for this (tenant, key, prefix)
            $initialMax = $this->seedMaxFromTable($tenantId, $modelClass, $column, $prefix);
            $seq = $initialMax + 1;

            try {
                DB::table('document_sequences')->insert([
                    'tenant_id' => $tenantId,
                    'key' => $key,
                    'prefix' => $prefix,
                    'next_value' => $seq + 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                return $seq;
            } catch (QueryException $e) {
                // Concurrent first-time insert won the race — lock and increment the existing row
                $row = DB::table('document_sequences')
                    ->where('tenant_id', $tenantId)
                    ->where('key', $key)
                    ->where('prefix', $prefix)
                    ->lockForUpdate()
                    ->first();

                $seq = (int) $row->next_value;
                DB::table('document_sequences')
                    ->where('id', $row->id)
                    ->update([
                        'next_value' => $seq + 1,
                        'updated_at' => now(),
                    ]);

                return $seq;
            }
        });

        return $prefix . str_pad((string) $sequence, $padLength, '0', STR_PAD_LEFT);
    }

    /**
     * One-time seed helper when a (tenant, key, prefix) row does not yet exist in document_sequences.
     */
    protected function seedMaxFromTable(int $tenantId, string $modelClass, string $column, string $prefix): int
    {
        $query = $modelClass::withoutGlobalScopes();
        if (method_exists($modelClass, 'bootSoftDeletes')) {
            $query->withTrashed();
        }

        $numbers = $query
            ->where('tenant_id', $tenantId)
            ->where($column, 'like', $prefix . '%')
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

        return $maxSequence;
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
