<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\Warehouse;
use App\Models\Inventory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class StockAdjustmentController extends Controller implements HasMiddleware
{
    protected \App\Services\InventoryService $inventoryService;

    public function __construct(\App\Services\InventoryService $inventoryService)
    {
        $this->inventoryService = $inventoryService;
    }

    public static function middleware(): array
    {
        return [
            new Middleware('permission:view inventory', only: ['index', 'show']),
            new Middleware('permission:adjust stock', only: ['create', 'store']),
            new Middleware('permission:edit stock adjustment', only: ['edit', 'update']),
            new Middleware('permission:delete stock adjustment', only: ['destroy']),
        ];
    }

    public function index()
    {
        $adjustments = InventoryMovement::with(['product', 'warehouse', 'user'])
            ->where('type', 'adjustment')
            ->latest()
            ->paginate(15);

        return view('tenant.inventory.adjustments.index', compact('adjustments'));
    }

    public function create()
    {
        $products = Product::where('status', 1)->get();
        $warehouses = Warehouse::where('status', 1)->get();
        $units = \App\Models\Unit::where('status', 1)->get();
        return view('tenant.inventory.adjustments.create', compact('products', 'warehouses', 'units'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'warehouse_id' => 'required|exists:warehouses,id',
            'product_id' => 'required|exists:products,id',
            'unit_id' => 'nullable|exists:units,id',
            'adjustment_type' => 'required|in:add,subtract',
            'quantity' => 'required|numeric|min:0.01',
            'notes' => 'nullable|string|max:255',
        ]);

        try {
            $qty = $request->adjustment_type === 'subtract' ? -$request->quantity : $request->quantity;

            // Check stock if subtracting
            if ($qty < 0) {
                $baseQty = $request->unit_id ? $this->inventoryService->convertToBaseUnit(abs($qty), $request->unit_id) : abs($qty);
                $currentStock = $this->inventoryService->getStock($request->product_id, $request->warehouse_id);
                if ($currentStock < $baseQty) {
                    return back()->with('error', ___('Insufficient stock for this adjustment. Available: ') . $currentStock);
                }
            }

            $this->inventoryService->adjustStock(
                $request->product_id,
                $request->warehouse_id,
                $qty,
                'adjustment',
                $request->notes,
                null,
                $request->unit_id
            );

            // Notify Tenant about stock adjustment
            $product = Product::find($request->product_id);
            notifyTenant(
                auth()->user()->tenant_id,
                ___('Stock Adjustment'),
                ___('Stock for product ') . $product->name . ___(' has been adjusted (') . ($qty > 0 ? '+' : '') . $qty . ___(').'),
                route('tenant.inventory.index'),
                'warning'
            );

            return redirect()->route('tenant.adjustments.index')->with('success', ___('Stock adjusted successfully.'));
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', ___('An error occurred while saving the adjustment.'));
        }
    }
}
