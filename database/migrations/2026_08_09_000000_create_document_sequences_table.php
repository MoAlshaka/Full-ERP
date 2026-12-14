<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('document_sequences')) {
            Schema::create('document_sequences', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id');
                $table->string('key', 64);
                $table->string('prefix', 32);
                $table->unsignedBigInteger('next_value')->default(1);
                $table->timestamps();

                $table->unique(['tenant_id', 'key', 'prefix'], 'document_sequences_tenant_key_prefix_unique');
            });
        }

        if (Schema::hasTable('journal_entries') && Schema::hasColumn('journal_entries', 'user_id')) {
            Schema::table('journal_entries', function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->nullable()->change();
            });
        }

        // Seed sequences from current maximums so no existing number is ever reused
        $sources = [
            ['sales_invoices', 'invoice_no', ['SAL-', 'POS-']],
            ['purchase_invoices', 'reference_no', ['PUR-']],
            ['sales_returns', 'return_no', ['RET-']],
            ['sales_returns', 'credit_note_no', ['CN-']],
            ['purchase_returns', 'return_no', ['PRET-']],
            ['production_orders', 'order_no', ['PROD-']],
            ['money_transfers', 'transfer_no', ['TRF-']],
            ['vouchers', 'voucher_no', ['RV-', 'PV-']],
            ['quotations', 'reference_number', ['QUO-']],
            ['expenses', 'reference_number', ['EXP-']],
            ['recurring_invoices', 'invoice_no', ['RI-']],
            ['purchase_orders', 'reference_no', ['PO-']],
            ['fixed_assets', 'asset_code', ['FA-']],
            ['journal_entries', 'reference_no', ['JE-']],
            ['sales_orders', 'order_no', ['SO-']],
            ['delivery_notes', 'delivery_no', ['DN-']],
            ['goods_receipt_notes', 'grn_no', ['GRN-']],
        ];

        $now = now();
        foreach ($sources as [$table, $column, $prefixes]) {
            if (!Schema::hasTable($table) || !Schema::hasColumn($table, $column) || !Schema::hasColumn($table, 'tenant_id')) {
                continue;
            }

            $key = $table . ':' . $column;

            foreach ($prefixes as $prefix) {
                $prefixLen = strlen($prefix);
                $rows = DB::table($table)
                    ->where($column, 'like', $prefix . '%')
                    ->select('tenant_id', $column)
                    ->get();

                $maxByTenant = [];
                foreach ($rows as $row) {
                    $num = (string) ($row->{$column} ?? '');
                    if (!str_starts_with($num, $prefix)) {
                        continue;
                    }
                    $suffix = substr($num, $prefixLen);
                    if ($suffix !== '' && ctype_digit($suffix)) {
                        $val = (int) $suffix;
                        $tid = (int) $row->tenant_id;
                        if (!isset($maxByTenant[$tid]) || $val > $maxByTenant[$tid]) {
                            $maxByTenant[$tid] = $val;
                        }
                    }
                }

                foreach ($maxByTenant as $tid => $maxVal) {
                    DB::table('document_sequences')->updateOrInsert(
                        ['tenant_id' => $tid, 'key' => $key, 'prefix' => $prefix],
                        ['next_value' => $maxVal + 1, 'created_at' => $now, 'updated_at' => $now]
                    );
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('document_sequences');
    }
};
