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

        DB::transaction(function () use ($docService) {
            // 1. Backfill ALL Purchase Invoices (draft, completed, voided) without a PUR- document number
            $purchases = DB::table('purchase_invoices')
                ->where(function ($q) {
                    $q->whereNull('reference_no')
                        ->orWhere('reference_no', '')
                        ->orWhere('reference_no', 'not like', 'PUR-%');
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

                // Keep linked auto journal entries and reversals synchronized
                if ($oldRef !== '') {
                    DB::table('journal_entries')
                        ->where('tenant_id', $row->tenant_id)
                        ->where('reference_no', $oldRef)
                        ->update(['reference_no' => $nextRef]);

                    DB::table('journal_entries')
                        ->where('tenant_id', $row->tenant_id)
                        ->where('reference_no', 'REV-' . $oldRef)
                        ->update(['reference_no' => 'REV-' . $nextRef]);
                }
            }

            // 2. Backfill ALL Sales Invoices (draft, completed, voided) without a SAL- or POS- document number
            $sales = DB::table('sales_invoices')
                ->where(function ($q) {
                    $q->whereNull('invoice_no')
                        ->orWhere('invoice_no', '')
                        ->orWhere(function ($q2) {
                            $q2->where('invoice_no', 'not like', 'SAL-%')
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

                // Keep linked sales, COGS, and reversal journal entries synchronized
                if ($oldInv !== '') {
                    foreach (['', 'COGS-', 'REV-', 'REV-COGS-'] as $prefix) {
                        DB::table('journal_entries')
                            ->where('tenant_id', $row->tenant_id)
                            ->where('reference_no', $prefix . $oldInv)
                            ->update(['reference_no' => $prefix . $nextInv]);
                    }
                }
            }
        });
    }

    public function down(): void
    {
        // Data backfill migration — no destructive rollback
    }
};
