<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales_invoices', function (Blueprint $table) {
            $table->unsignedBigInteger('delegate_id')->nullable()->after('customer_id');
            $table->foreign('delegate_id')->references('id')->on('delegates')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('sales_invoices', function (Blueprint $table) {
            $table->dropForeign(['delegate_id']);
            $table->dropColumn('delegate_id');
        });
    }
};
