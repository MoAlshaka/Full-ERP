<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\Warehouse;
use App\Rules\BelongsToTenant;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class StockAdjustmentController extends Controller implements HasMiddleware
{
    public function __construct(
        protected InventoryService $inventoryService
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware('permission:view inventory', only: ['index']),
            new Middleware('permission:adjust stock', only: ['create', 'store']),
        ];
    }

    public function index()
    {
        $adjustments = InventoryMovement::with(['product', 'warehouse', 'user'])
            ->whereIn('type', ['adjustment', 'opening', 'damage', 'lost'])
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
        $validated = $request->validate([
            'warehouse_id' => ['required', new BelongsToTenant('warehouses')],
            'product_id' => ['required', new BelongsToTenant('products')],
            'unit_id' => ['nullable', new BelongsToTenant('units')],
            'adjustment_type' => 'required|in:add,subtract',
            'quantity' => 'required|numeric|min:0.01',
            'notes' => 'nullable|string|max:255',
        ]);

        try {
            $this->inventoryService->createAdjustment($validated);

            return redirect()->route('tenant.adjustments.index')->with('success', ___('Stock adjusted successfully.'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
