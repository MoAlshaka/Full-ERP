<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tax_rates')) {
            Schema::create('tax_rates', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->index();
                $table->json('name');
                $table->decimal('rate', 8, 4)->default(0);
                $table->boolean('is_inclusive')->default(false);
                $table->foreignId('output_account_id')->nullable()->constrained('accounts')->nullOnDelete();
                $table->foreignId('input_account_id')->nullable()->constrained('accounts')->nullOnDelete();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        $itemTables = [
            'sales_invoice_items',
            'purchase_invoice_items',
            'sales_return_items',
            'purchase_return_items',
            'recurring_invoice_items',
        ];

        foreach ($itemTables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (!Schema::hasColumn($tableName, 'tax_rate_id')) {
                    $table->foreignId('tax_rate_id')->nullable()->constrained('tax_rates')->nullOnDelete();
                }
                if (!Schema::hasColumn($tableName, 'tax_base')) {
                    $table->decimal('tax_base', 15, 3)->default(0);
                }
                if (!Schema::hasColumn($tableName, 'tax_amount')) {
                    $table->decimal('tax_amount', 15, 3)->default(0);
                }
            });
        }
    }

    public function down(): void
    {
        $itemTables = [
            'sales_invoice_items',
            'purchase_invoice_items',
            'sales_return_items',
            'purchase_return_items',
            'recurring_invoice_items',
        ];

        foreach ($itemTables as $tableName) {
            if (Schema::hasColumn($tableName, 'tax_rate_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropConstrainedForeignId('tax_rate_id');
                    $table->dropColumn(['tax_base', 'tax_amount']);
                });
            }
        }

        Schema::dropIfExists('tax_rates');
    }
};
