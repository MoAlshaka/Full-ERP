<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class PurchaseOrderController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view purchases', only: ['index', 'show']),
            new Middleware('permission:manage purchase orders', only: ['create', 'store', 'edit', 'update', 'destroy']),
        ];
    }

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
        $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'warehouse_id' => 'required|exists:warehouses,id',
            'date' => 'required|date',
            'delivery_date' => 'nullable|date|after_or_equal:date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.cost_price' => 'required|numeric|min:0',
        ]);

        try {
            DB::beginTransaction();

            $totalAmount = 0;
            foreach ($request->items as $item) {
                $totalAmount += $item['quantity'] * $item['cost_price'];
            }

            // Generate Reference Number
            $ref = 'PO-' . date('Ymd') . '-' . strtoupper(\Illuminate\Support\Str::random(4));

            $order = PurchaseOrder::create([
                'tenant_id' => auth()->user()->tenant_id,
                'supplier_id' => $request->supplier_id,
                'warehouse_id' => $request->warehouse_id,
                'reference_no' => $ref,
                'date' => $request->date,
                'delivery_date' => $request->delivery_date,
                'status' => 'pending',
                'total_amount' => $totalAmount,
                'notes' => $request->notes,
                'user_id' => auth()->id(),
            ]);

            foreach ($request->items as $item) {
                PurchaseOrderItem::create([
                    'purchase_order_id' => $order->id,
                    'product_id' => $item['product_id'],
                    'unit_id' => $item['unit_id'] ?? null,
                    'quantity' => $item['quantity'],
                    'cost_price' => $item['cost_price'],
                    'subtotal' => $item['quantity'] * $item['cost_price'],
                ]);
            }

            DB::commit();

            if ($request->ajax()) {
                return response()->json([
                    'message' => ___('Purchase Order created successfully.'),
                    'redirect' => route('tenant.purchase-orders.index')
                ]);
            }

            return redirect()->route('tenant.purchase-orders.index')->with('success', ___('Purchase Order created successfully.'));
        } catch (\Exception $e) {
            DB::rollBack();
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
        $purchaseOrder->delete();
        return back()->with('success', ___('Purchase Order deleted successfully.'));
    }
}
