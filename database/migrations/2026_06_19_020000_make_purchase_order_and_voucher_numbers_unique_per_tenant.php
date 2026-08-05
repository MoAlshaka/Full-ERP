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
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropUnique(['reference_no']);
            $table->unique(['tenant_id', 'reference_no']);
        });

        Schema::table('vouchers', function (Blueprint $table) {
            $table->dropUnique(['voucher_no']);
            $table->unique(['tenant_id', 'voucher_no']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropUnique(['tenant_id', 'reference_no']);
            $table->unique('reference_no');
        });

        Schema::table('vouchers', function (Blueprint $table) {
            $table->dropUnique(['tenant_id', 'voucher_no']);
            $table->unique('voucher_no');
        });
    }
};
