<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\BOM;
use App\Models\Product;
use App\Models\ProductionOrder;
use App\Models\Warehouse;
use App\Rules\BelongsToTenant;
use App\Services\ManufacturingService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;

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

    public function __construct(
        protected ManufacturingService $mrpService
    ) {}

    public function bomsIndex()
    {
        $boms = BOM::with(['product', 'items.product'])->latest()->paginate(15);

        return view('tenant.mrp.boms.index', compact('boms'));
    }

    public function bomsCreate()
    {
        $products = Product::where('status', 1)->get();

        return view('tenant.mrp.boms.create', compact('products'));
    }

    public function bomsStore(Request $request)
    {
        $tenantId = TenantContext::id();

        $request->validate([
            'product_id' => [
                'required',
                new BelongsToTenant('products'),
                Rule::unique('boms', 'product_id')->where(fn ($query) => $query->where('tenant_id', $tenantId)),
            ],
            'items' => 'required|array|min:1',
            'items.*.product_id' => ['required', 'different:product_id', new BelongsToTenant('products')],
            'items.*.quantity' => 'required|numeric|min:0.0001',
            'items.*.waste_percentage' => 'nullable|numeric|min:0|max:99.99',
            'notes' => 'nullable|string',
        ]);

        $this->mrpService->createBom($request->only(['product_id', 'items', 'notes']), $tenantId);

        return redirect()->route('tenant.mrp.boms.index')->with('success', ___('BOM created successfully.'));
    }

    public function productionIndex()
    {
        $orders = ProductionOrder::with('product', 'warehouse')
            ->latest()
            ->paginate(15);

        return view('tenant.mrp.production.index', compact('orders'));
    }

    public function productionCreate()
    {
        $productIdsWithBOM = BOM::pluck('product_id');
        $products = Product::whereIn('id', $productIdsWithBOM)->where('status', 1)->get();
        $warehouses = Warehouse::where('status', 1)->get();

        return view('tenant.mrp.production.create', compact('products', 'warehouses'));
    }

    public function productionStore(Request $request)
    {
        $validated = $request->validate([
            'product_id' => ['required', new BelongsToTenant('products')],
            'warehouse_id' => ['required', new BelongsToTenant('warehouses')],
            'quantity' => 'required|numeric|min:0.001',
            'labor_cost_per_unit' => 'required|numeric|min:0',
            'production_date' => 'nullable|date',
        ]);

        $this->mrpService->createProductionOrder($validated, TenantContext::id());

        return redirect()->route('tenant.mrp.production.index')->with('success', ___('Production Order created.'));
    }

    public function productionComplete(Request $request, ProductionOrder $order)
    {
        try {
            $producedQty = $request->filled('produced_quantity') ? (float) $request->input('produced_quantity') : null;
            $scrapQty = $request->filled('scrap_quantity') ? (float) $request->input('scrap_quantity') : 0.0;

            $this->mrpService->completeOrder($order, $producedQty, $scrapQty);

            return redirect()->back()->with('success', ___('Production completed and stock updated.'));
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
