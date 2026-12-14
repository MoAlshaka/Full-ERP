<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('inventory_movements', 'unit_cost')) {
            Schema::table('inventory_movements', function (Blueprint $table) {
                $table->decimal('unit_cost', 15, 4)->default(0)->after('quantity');
                $table->decimal('value', 15, 3)->default(0)->after('unit_cost');
            });
        }

        if (!Schema::hasColumn('inventories', 'avg_cost')) {
            Schema::table('inventories', function (Blueprint $table) {
                $table->decimal('avg_cost', 15, 4)->default(0)->after('quantity');
            });
        }

        // Merge any duplicate (product_id, warehouse_id) rows before adding unique index
        $duplicates = DB::table('inventories')
            ->select('product_id', 'warehouse_id', DB::raw('MIN(id) as keep_id'), DB::raw('SUM(quantity) as total_qty'), DB::raw('COUNT(*) as cnt'))
            ->groupBy('product_id', 'warehouse_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicates as $dup) {
            DB::table('inventories')
                ->where('id', $dup->keep_id)
                ->update(['quantity' => $dup->total_qty]);

            DB::table('inventories')
                ->where('product_id', $dup->product_id)
                ->where('warehouse_id', $dup->warehouse_id)
                ->where('id', '!=', $dup->keep_id)
                ->delete();
        }

        Schema::table('inventories', function (Blueprint $table) {
            $table->unique(['product_id', 'warehouse_id'], 'inventories_product_warehouse_unique');
        });

        // Backfill inventories.avg_cost and inventory_movements.unit_cost / value from products.cost_price
        $productCosts = DB::table('products')->pluck('cost_price', 'id');

        foreach ($productCosts as $productId => $costPrice) {
            $cost = (float) ($costPrice ?? 0);
            if ($cost <= 0) {
                continue;
            }

            DB::table('inventories')
                ->where('product_id', $productId)
                ->where('avg_cost', 0)
                ->update(['avg_cost' => round($cost, 4)]);

            DB::table('inventory_movements')
                ->where('product_id', $productId)
                ->where('unit_cost', 0)
                ->update([
                    'unit_cost' => round($cost, 4),
                    'value' => DB::raw('ROUND(quantity * ' . round($cost, 4) . ', 3)'),
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('inventories', function (Blueprint $table) {
            $table->dropUnique('inventories_product_warehouse_unique');
        });

        if (Schema::hasColumn('inventories', 'avg_cost')) {
            Schema::table('inventories', function (Blueprint $table) {
                $table->dropColumn('avg_cost');
            });
        }

        if (Schema::hasColumn('inventory_movements', 'unit_cost')) {
            Schema::table('inventory_movements', function (Blueprint $table) {
                $table->dropColumn(['unit_cost', 'value']);
            });
        }
    }
};
