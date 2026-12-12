<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Scope SKU and Return Numbers per tenant instead of globally
        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['sku']);
            $table->unique(['tenant_id', 'sku']);
        });

        Schema::table('sales_returns', function (Blueprint $table) {
            $table->dropUnique(['return_no']);
            $table->unique(['tenant_id', 'return_no']);
        });

        Schema::table('purchase_returns', function (Blueprint $table) {
            $table->dropUnique(['return_no']);
            $table->unique(['tenant_id', 'return_no']);
        });
    }

    public function down(): void
    {
        Schema::table('purchase_returns', function (Blueprint $table) {
            $table->dropUnique(['tenant_id', 'return_no']);
            $table->unique('return_no');
        });

        Schema::table('sales_returns', function (Blueprint $table) {
            $table->dropUnique(['tenant_id', 'return_no']);
            $table->unique('return_no');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['tenant_id', 'sku']);
            $table->unique('sku');
        });
    }
};
