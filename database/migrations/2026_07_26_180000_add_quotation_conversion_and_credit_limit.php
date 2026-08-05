<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales_invoices', function (Blueprint $table) {
            if (!Schema::hasColumn('sales_invoices', 'quotation_id')) {
                $table->foreignId('quotation_id')->nullable()->constrained('quotations')->nullOnDelete();
            }
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->decimal('credit_limit', 15, 3)->nullable()->after('current_balance');
        });

        // Allow 'converted' status (sqlite stores enums as strings; mysql needs alter)
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE quotations MODIFY COLUMN status ENUM('draft','sent','accepted','rejected','converted') NOT NULL DEFAULT 'draft'");
        }
    }

    public function down(): void
    {
        Schema::table('sales_invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('quotation_id');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn('credit_limit');
        });

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE quotations MODIFY COLUMN status ENUM('draft','sent','accepted','rejected') NOT NULL DEFAULT 'draft'");
        }
    }
};
