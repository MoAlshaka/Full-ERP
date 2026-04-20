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
        Schema::create('purchase_invoices', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('supplier_id');
            $table->unsignedBigInteger('warehouse_id');
            $table->date('date');
            $table->string('reference_no')->nullable();
            $table->string('status')->default('draft'); // draft, completed, cancelled
            $table->string('payment_status')->default('unpaid'); // unpaid, partial, paid
            $table->string('payment_method')->default('cash'); // cash, credit
            $table->decimal('total_amount', 15, 3)->default(0);
            $table->decimal('tax_amount', 15, 3)->default(0);
            $table->decimal('discount_amount', 15, 3)->default(0);
            $table->decimal('paid_amount', 15, 3)->default(0);
            $table->decimal('due_amount', 15, 3)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('tenant_id');
            $table->foreign('supplier_id')->references('id')->on('suppliers')->onDelete('cascade');
            $table->foreign('warehouse_id')->references('id')->on('warehouses')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchase_invoices');
    }
};
