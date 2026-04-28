<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\Warehouse;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class InventoryController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view inventory', only: ['index', 'ledger', 'auditIndex']),
            new Middleware('permission:adjust stock', only: ['adjust']),
            new Middleware('permission:audit stock', only: ['auditStore']),
        ];
    }
    protected InventoryService $inventoryService;

    public function __construct(InventoryService $inventoryService)
    {
        $this->inventoryService = $inventoryService;
    }

    public function index(Request $request)
    {
        $query = Inventory::with(['product', 'warehouse']);

        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }

        if ($request->filled('search')) {
            $query->whereHas('product', function($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('sku', 'like', '%' . $request->search . '%');
            });
        }

        $inventories = $query->latest()->paginate(15);
        
        $warehouses = Warehouse::all();
        $products = Product::all(); // For adjustment modal

        return view('tenant.inventory.index', compact('inventories', 'warehouses', 'products'));
    }

    public function adjust(Request $request)
    {
        if(!$request->ajax()) abort(403);

        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'warehouse_id' => 'required|exists:warehouses,id',
            'quantity' => 'required|numeric', // Can be negative for subtraction
            'type' => 'required|string|in:adjustment,opening,damage,lost',
            'notes' => 'nullable|string'
        ]);

        $this->inventoryService->adjustStock(
            $validated['product_id'],
            $validated['warehouse_id'],
            $validated['quantity'],
            $validated['type'],
            $validated['notes']
        );

        return response()->json(['message' => ___('Stock adjusted successfully.')]);
    }

    public function ledger(Product $product, Request $request)
    {
        $query = \App\Models\InventoryMovement::with(['warehouse', 'user'])
            ->where('product_id', $product->id);

        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }

        $movements = $query->latest()->paginate(20);
        $warehouses = Warehouse::all();

        return view('tenant.inventory.ledger', compact('product', 'movements', 'warehouses'));
    }

    /**
     * Physical Inventory Audit (تسوية الجرد)
     */
    public function auditIndex(Request $request)
    {
        $warehouses = Warehouse::all();
        $selectedWarehouse = $request->warehouse_id;
        
        $inventories = [];
        if ($selectedWarehouse) {
            $inventories = Inventory::with('product')
                ->where('warehouse_id', $selectedWarehouse)
                ->get();
        }

        return view('tenant.inventory.audit', compact('warehouses', 'inventories', 'selectedWarehouse'));
    }

    public function auditStore(Request $request)
    {
        $request->validate([
            'warehouse_id' => 'required|exists:warehouses,id',
            'audit' => 'required|array',
            'audit.*.product_id' => 'required|exists:products,id',
            'audit.*.physical_qty' => 'required|numeric|min:0',
        ]);

        foreach ($request->audit as $item) {
            $currentQty = $this->inventoryService->getStock($item['product_id'], $request->warehouse_id);
            $difference = $item['physical_qty'] - $currentQty;

            if ($difference != 0) {
                $this->inventoryService->adjustStock(
                    $item['product_id'],
                    $request->warehouse_id,
                    $difference,
                    'adjustment',
                    ___('Audit Adjustment - Physical count reconcile')
                );
            }
        }

        return redirect()->route('tenant.inventory.audit')->with('success', ___('Inventory audit completed. Stock has been reconciled.'));
    }
}
