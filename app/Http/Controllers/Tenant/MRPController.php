<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\BOM;
use App\Models\BOMItem;
use App\Models\Product;
use App\Models\ProductionOrder;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use App\Services\ManufacturingService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class MRPController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view boms', only: ['bomsIndex']),
            new Middleware('permission:manage boms', only: ['bomsCreate', 'bomsStore']),
            new Middleware('permission:view production', only: ['productionIndex', 'productionCreate']),
            new Middleware('permission:manage production', only: ['productionStore', 'productionComplete']),
        ];
    }
    protected ManufacturingService $mrpService;

    public function __construct(ManufacturingService $mrpService)
    {
        $this->mrpService = $mrpService;
    }

    /**
     * BOM Management
     */
    public function bomsIndex()
    {
        $boms = BOM::with('product')->where('tenant_id', Auth::user()->tenant_id)->get();
        return view('tenant.mrp.boms.index', compact('boms'));
    }

    public function bomsCreate()
    {
        $products = Product::where('tenant_id', Auth::user()->tenant_id)->get();
        return view('tenant.mrp.boms.create', compact('products'));
    }

    public function bomsStore(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id|unique:boms,product_id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.0001',
            'items.*.waste_percentage' => 'nullable|numeric|min:0|max:100',
        ]);

        return DB::transaction(function () use ($request) {
            $bom = BOM::create([
                'tenant_id' => Auth::user()->tenant_id,
                'product_id' => $request->product_id,
                'notes' => $request->notes
            ]);

            foreach ($request->items as $item) {
                BOMItem::create([
                    'bom_id' => $bom->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'waste_percentage' => $item['waste_percentage'] ?? 0
                ]);
            }

            return redirect()->route('tenant.mrp.boms.index')->with('success', ___('BOM created successfully.'));
        });
    }

    /**
     * Production Orders
     */
    public function productionIndex()
    {
        $orders = ProductionOrder::with('product', 'warehouse')
            ->where('tenant_id', Auth::user()->tenant_id)
            ->latest()
            ->get();
        return view('tenant.mrp.production.index', compact('orders'));
    }

    public function productionCreate()
    {
        // Only products that have a BOM can be manufactured
        $productIdsWithBOM = BOM::where('tenant_id', Auth::user()->tenant_id)->pluck('product_id');
        $products = Product::whereIn('id', $productIdsWithBOM)->get();
        $warehouses = Warehouse::where('tenant_id', Auth::user()->tenant_id)->get();

        return view('tenant.mrp.production.create', compact('products', 'warehouses'));
    }

    public function productionStore(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'warehouse_id' => 'required|exists:warehouses,id',
            'quantity' => 'required|numeric|min:0.001',
            'labor_cost_per_unit' => 'required|numeric|min:0',
        ]);

        ProductionOrder::create([
            'tenant_id' => Auth::user()->tenant_id,
            'order_no' => 'PROD-' . time(),
            'product_id' => $request->product_id,
            'warehouse_id' => $request->warehouse_id,
            'quantity' => $request->quantity,
            'labor_cost_per_unit' => $request->labor_cost_per_unit,
            'status' => 'pending'
        ]);

        return redirect()->route('tenant.mrp.production.index')->with('success', ___('Production Order created.'));
    }

    public function productionComplete(ProductionOrder $order)
    {
        try {
            $this->mrpService->completeOrder($order);
            return redirect()->back()->with('success', ___('Production completed and stock updated.'));
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
