<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Carbon\Carbon;

class InventoryReportController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view reports', only: ['movement', 'stock']),
        ];
    }

    public function movement(Request $request)
    {
        $products = Product::where('status', 1)->get();
        $warehouses = Warehouse::where('status', 1)->get();

        $fromDate = $request->get('from', date('Y-m-01'));
        $toDate   = $request->get('to', date('Y-m-d'));
        $productId = $request->get('product_id');
        $warehouseId = $request->get('warehouse_id');

        $movements = collect();
        $openingBalance = 0;
        $runningBalance = 0;

        if ($productId) {
            $query = InventoryMovement::with(['product', 'warehouse', 'user'])
                ->where('product_id', $productId);

            if ($warehouseId) {
                $query->where('warehouse_id', $warehouseId);
            }

            // Calculate opening balance before fromDate
            $openingBalance = (clone $query)->whereDate('created_at', '<', $fromDate)->sum('quantity');
            $runningBalance = $openingBalance;

            // Get transactions in period
            $movements = $query->whereBetween('created_at', [
                Carbon::parse($fromDate)->startOfDay(),
                Carbon::parse($toDate)->endOfDay()
            ])
                ->orderBy('created_at')
                ->get()
                ->map(function ($m) use (&$runningBalance) {
                    $runningBalance += $m->quantity;
                    $m->running_balance = $runningBalance;
                    return $m;
                });
        }

        return view('tenant.reports.inventory_movement', compact(
            'products',
            'warehouses',
            'movements',
            'openingBalance',
            'fromDate',
            'toDate',
            'productId',
            'warehouseId'
        ));
    }
}
