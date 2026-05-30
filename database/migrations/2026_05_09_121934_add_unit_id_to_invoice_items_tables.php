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
        $tables = [
            'sales_invoice_items',
            'purchase_invoice_items',
            'sales_return_items',
            'purchase_return_items',
            'quotation_items'
        ];

        foreach ($tables as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->unsignedBigInteger('unit_id')->nullable()->after('product_id');
                $table->foreign('unit_id')->references('id')->on('units')->onDelete('set null');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tables = [
            'sales_invoice_items',
            'purchase_invoice_items',
            'sales_return_items',
            'purchase_return_items',
            'quotation_items'
        ];

        foreach ($tables as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropForeign(['unit_id']);
                $table->dropColumn('unit_id');
            });
        }
    }
};
