<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\PurchaseOrder;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Models\Unit;
use App\Rules\BelongsToTenant;
use App\Services\PurchaseService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class PurchaseOrderController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view purchases', only: ['index', 'show']),
            new Middleware('permission:manage purchase orders', only: ['create', 'store', 'destroy']),
        ];
    }

    public function __construct(
        protected PurchaseService $purchaseService
    ) {}

    public function index()
    {
        $orders = PurchaseOrder::with(['supplier', 'warehouse', 'user'])
            ->latest()
            ->paginate(15);

        return view('tenant.purchases.orders.index', compact('orders'));
    }

    public function create()
    {
        $suppliers = Supplier::where('status', 1)->get();
        $warehouses = Warehouse::where('status', 1)->get();
        $products = Product::where('status', 1)->get();
        $units = Unit::where('status', 1)->get();

        return view('tenant.purchases.orders.create', compact('suppliers', 'warehouses', 'products', 'units'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'supplier_id' => ['required', new BelongsToTenant('suppliers')],
            'warehouse_id' => ['required', new BelongsToTenant('warehouses')],
            'date' => 'required|date',
            'delivery_date' => 'nullable|date|after_or_equal:date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => ['required', new BelongsToTenant('products')],
            'items.*.unit_id' => ['nullable', new BelongsToTenant('units')],
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.cost_price' => 'required|numeric|min:0',
        ]);

        try {
            $this->purchaseService->createPurchaseOrder(
                array_merge($validated, ['notes' => $request->notes]),
                TenantContext::id(),
                auth()->id()
            );

            if ($request->ajax()) {
                return response()->json([
                    'message' => ___('Purchase Order created successfully.'),
                    'redirect' => route('tenant.purchase-orders.index'),
                ]);
            }

            return redirect()->route('tenant.purchase-orders.index')
                ->with('success', ___('Purchase Order created successfully.'));
        } catch (\Exception $e) {
            if ($request->ajax()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }
    }

    public function show(PurchaseOrder $purchaseOrder)
    {
        $purchaseOrder->load(['supplier', 'warehouse', 'items.product', 'items.unit', 'user']);

        return view('tenant.purchases.orders.show', compact('purchaseOrder'));
    }

    public function destroy(PurchaseOrder $purchaseOrder)
    {
        if ($purchaseOrder->status === 'completed') {
            return back()->with('error', ___('Completed Purchase Orders cannot be deleted.'));
        }

        $purchaseOrder->delete();

        return back()->with('success', ___('Purchase Order deleted successfully.'));
    }
}
