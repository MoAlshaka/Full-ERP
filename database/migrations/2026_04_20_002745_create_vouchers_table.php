<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->date('date');
            $table->string('voucher_no')->unique();
            $table->enum('type', ['receipt', 'payment']);
            $table->decimal('amount', 15, 3);
            $table->unsignedBigInteger('safe_account_id'); // The safe/bank moving the money
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->unsignedBigInteger('supplier_id')->nullable();
            $table->unsignedBigInteger('other_account_id')->nullable(); // For general ledger targets
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('tenant_id');
            $table->foreign('safe_account_id')->references('id')->on('accounts');
            $table->foreign('customer_id')->references('id')->on('customers');
            $table->foreign('supplier_id')->references('id')->on('suppliers');
            $table->foreign('other_account_id')->references('id')->on('accounts');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vouchers');
    }
};
