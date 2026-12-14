<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('production_orders')) {
            Schema::table('production_orders', function (Blueprint $table) {
                if (!Schema::hasColumn('production_orders', 'production_date')) {
                    $table->date('production_date')->nullable()->after('order_no');
                }
                if (!Schema::hasColumn('production_orders', 'produced_quantity')) {
                    $table->decimal('produced_quantity', 15, 3)->nullable()->after('quantity');
                }
                if (!Schema::hasColumn('production_orders', 'scrap_quantity')) {
                    $table->decimal('scrap_quantity', 15, 3)->default(0)->after('produced_quantity');
                }
            });

            DB::table('production_orders')
                ->whereNull('production_date')
                ->update(['production_date' => DB::raw('DATE(created_at)')]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('production_orders')) {
            Schema::table('production_orders', function (Blueprint $table) {
                foreach (['scrap_quantity', 'produced_quantity', 'production_date'] as $col) {
                    if (Schema::hasColumn('production_orders', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
