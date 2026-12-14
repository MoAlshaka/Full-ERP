<?php

use App\Services\DocumentNumberService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        /** @var DocumentNumberService $docService */
        $docService = app(DocumentNumberService::class);

        // 1. Backfill Purchase Invoices that have empty reference_no OR draft invoices with non-standard text (e.g. ZZ-TEST-1212-PI)
        $purchases = DB::table('purchase_invoices')
            ->where(function ($q) {
                $q->whereNull('reference_no')
                    ->orWhere('reference_no', '')
                    ->orWhere(function ($q2) {
                        $q2->where('status', 'draft')
                            ->where('reference_no', 'not like', 'PUR-%');
                    });
            })
            ->orderBy('id')
            ->get(['id', 'tenant_id', 'reference_no', 'external_reference']);

        foreach ($purchases as $row) {
            $oldRef = trim((string) ($row->reference_no ?? ''));
            $nextRef = $docService->nextPurchaseReference((int) $row->tenant_id);

            $update = ['reference_no' => $nextRef];
            if ($oldRef !== '' && empty($row->external_reference)) {
                $update['external_reference'] = $oldRef;
            }

            DB::table('purchase_invoices')->where('id', $row->id)->update($update);
        }

        // 2. Backfill Sales Invoices that have empty invoice_no OR draft invoices with non-standard text (e.g. ZZ-TEST-1212-SALE)
        $sales = DB::table('sales_invoices')
            ->where(function ($q) {
                $q->whereNull('invoice_no')
                    ->orWhere('invoice_no', '')
                    ->orWhere(function ($q2) {
                        $q2->where('status', 'draft')
                            ->where('invoice_no', 'not like', 'SAL-%')
                            ->where('invoice_no', 'not like', 'POS-%');
                    });
            })
            ->orderBy('id')
            ->get(['id', 'tenant_id', 'invoice_no', 'external_reference']);

        foreach ($sales as $row) {
            $oldInv = trim((string) ($row->invoice_no ?? ''));
            $nextInv = $docService->nextSalesInvoice((int) $row->tenant_id);

            $update = ['invoice_no' => $nextInv];
            if ($oldInv !== '' && empty($row->external_reference)) {
                $update['external_reference'] = $oldInv;
            }

            DB::table('sales_invoices')->where('id', $row->id)->update($update);
        }
    }

    public function down(): void
    {
        // Data backfill migration — no destructive rollback
    }
};
