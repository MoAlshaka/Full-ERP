<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_allocations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->string('source_type', 32); // receipt_voucher, payment_voucher, credit_note, invoice_cash_payment
            $table->unsignedBigInteger('source_id');
            $table->string('invoice_type', 16); // sales, purchase
            $table->unsignedBigInteger('invoice_id');
            $table->decimal('amount', 15, 3);
            $table->date('allocated_at');
            $table->timestamps();

            $table->index(['tenant_id', 'invoice_type', 'invoice_id'], 'inv_alloc_invoice_idx');
            $table->index(['tenant_id', 'source_type', 'source_id'], 'inv_alloc_source_idx');
        });

        Schema::table('sales_returns', function (Blueprint $table) {
            if (!Schema::hasColumn('sales_returns', 'credit_note_no')) {
                $table->string('credit_note_no')->nullable()->after('return_no');
                $table->date('credit_note_date')->nullable()->after('credit_note_no');
                $table->unique(['tenant_id', 'credit_note_no']);
            }
        });
    }

    public function down(): void
    {
        Schema::table('sales_returns', function (Blueprint $table) {
            if (Schema::hasColumn('sales_returns', 'credit_note_no')) {
                $table->dropUnique(['tenant_id', 'credit_note_no']);
                $table->dropColumn(['credit_note_no', 'credit_note_date']);
            }
        });

        Schema::dropIfExists('invoice_allocations');
    }
};
