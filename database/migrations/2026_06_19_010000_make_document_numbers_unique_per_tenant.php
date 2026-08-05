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
        Schema::table('money_transfers', function (Blueprint $table) {
            $table->dropUnique(['transfer_no']);
            $table->unique(['tenant_id', 'transfer_no']);
        });

        Schema::table('production_orders', function (Blueprint $table) {
            $table->dropUnique(['order_no']);
            $table->unique(['tenant_id', 'order_no']);
        });

        Schema::table('quotations', function (Blueprint $table) {
            $table->dropUnique(['reference_number']);
            $table->unique(['tenant_id', 'reference_number']);
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->dropUnique(['reference_number']);
            $table->unique(['tenant_id', 'reference_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('money_transfers', function (Blueprint $table) {
            $table->dropUnique(['tenant_id', 'transfer_no']);
            $table->unique('transfer_no');
        });

        Schema::table('production_orders', function (Blueprint $table) {
            $table->dropUnique(['tenant_id', 'order_no']);
            $table->unique('order_no');
        });

        Schema::table('quotations', function (Blueprint $table) {
            $table->dropUnique(['tenant_id', 'reference_number']);
            $table->unique('reference_number');
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->dropUnique(['tenant_id', 'reference_number']);
            $table->unique('reference_number');
        });
    }
};
