<?php

use App\Services\DocumentNumberService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('purchase_invoices', 'external_reference')) {
            Schema::table('purchase_invoices', function (Blueprint $table) {
                $table->string('external_reference')->nullable()->after('reference_no');
            });
        }

        if (!Schema::hasColumn('sales_invoices', 'external_reference')) {
            Schema::table('sales_invoices', function (Blueprint $table) {
                $table->string('external_reference')->nullable()->after('invoice_no');
            });
        }

        // Backfill missing/blank document numbers on existing purchase & sales invoices
        /** @var DocumentNumberService $docService */
        $docService = app(DocumentNumberService::class);

        $missingPurchases = DB::table('purchase_invoices')
            ->whereNull('reference_no')
            ->orWhere('reference_no', '')
            ->orderBy('id')
            ->get(['id', 'tenant_id']);

        foreach ($missingPurchases as $row) {
            $nextRef = $docService->nextPurchaseReference((int) $row->tenant_id);
            DB::table('purchase_invoices')
                ->where('id', $row->id)
                ->update(['reference_no' => $nextRef]);
        }

        $missingSales = DB::table('sales_invoices')
            ->whereNull('invoice_no')
            ->orWhere('invoice_no', '')
            ->orderBy('id')
            ->get(['id', 'tenant_id']);

        foreach ($missingSales as $row) {
            $nextInv = $docService->nextSalesInvoice((int) $row->tenant_id);
            DB::table('sales_invoices')
                ->where('id', $row->id)
                ->update(['invoice_no' => $nextInv]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('sales_invoices', 'external_reference')) {
            Schema::table('sales_invoices', function (Blueprint $table) {
                $table->dropColumn('external_reference');
            });
        }

        if (Schema::hasColumn('purchase_invoices', 'external_reference')) {
            Schema::table('purchase_invoices', function (Blueprint $table) {
                $table->dropColumn('external_reference');
            });
        }
    }
};
