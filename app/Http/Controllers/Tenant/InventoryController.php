<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\Warehouse;
use App\Rules\BelongsToTenant;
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
            'product_id' => ['required', new BelongsToTenant('products')],
            'warehouse_id' => ['required', new BelongsToTenant('warehouses')],
            'quantity' => 'required|numeric|not_in:0', // Can be negative for subtraction
            'type' => 'required|string|in:adjustment,opening,damage,lost',
            'notes' => 'nullable|string'
        ]);

        $qty = (float) $validated['quantity'];
        $adjustmentType = $qty < 0 ? 'subtract' : 'add';

        try {
            $this->inventoryService->createAdjustment([
                'product_id' => (int) $validated['product_id'],
                'warehouse_id' => (int) $validated['warehouse_id'],
                'adjustment_type' => $adjustmentType,
                'quantity' => abs($qty),
                'movement_type' => $validated['type'],
                'notes' => $validated['notes'] ?? null,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => [
                    'quantity' => [$e->getMessage()],
                ],
            ], 422);
        }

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
            'warehouse_id' => ['required', new BelongsToTenant('warehouses')],
            'audit' => 'required|array',
            'audit.*.product_id' => ['required', new BelongsToTenant('products')],
            'audit.*.physical_qty' => 'required|numeric|min:0',
        ]);

        $this->inventoryService->reconcileAudit((int) $request->warehouse_id, $request->audit);

        return redirect()->route('tenant.inventory.audit')->with('success', ___('Inventory audit completed. Stock has been reconciled.'));
    }
}
