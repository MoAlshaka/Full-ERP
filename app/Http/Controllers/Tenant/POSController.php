<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Warehouse;
use App\Rules\BelongsToTenant;
use App\Services\SalesService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class POSController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:manage pos', only: ['index', 'searchProducts', 'store']),
        ];
    }

    public function __construct(
        protected SalesService $salesService
    ) {}

    public function index()
    {
        $customers = Customer::where('status', 1)->get();
        $warehouses = Warehouse::where('status', 1)->get();
        $products = Product::where('status', 1)->latest()->take(20)->get();

        return view('tenant.pos.index', compact('customers', 'warehouses', 'products'));
    }

    public function searchProducts(Request $request)
    {
        $query = Product::where('status', 1);

        if ($request->filled('q')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->q . '%')
                    ->orWhere('sku', 'like', '%' . $request->q . '%')
                    ->orWhere('barcode', 'like', '%' . $request->q . '%');
            });
        }

        return response()->json($query->take(20)->get());
    }

    public function store(Request $request)
    {
        if (!$request->ajax()) {
            abort(403);
        }

        $validated = $request->validate([
            'customer_id' => ['required', new BelongsToTenant('customers')],
            'warehouse_id' => ['required', new BelongsToTenant('warehouses')],
            'payment_method' => 'required|in:cash,credit',
            'items' => 'required|array|min:1',
            'items.*.id' => ['required', new BelongsToTenant('products')],
            'items.*.qty' => 'required|numeric|min:0.01',
            'items.*.price' => 'required|numeric|min:0',
            'discount_amount' => 'nullable|numeric|min:0',
            'tax_amount' => 'nullable|numeric|min:0',
            'paid_amount' => 'nullable|numeric|min:0',
        ]);

        try {
            $invoice = $this->salesService->createPosSale($validated, TenantContext::id());

            return response()->json([
                'success' => true,
                'message' => ___('Sale completed successfully.'),
                'invoice_id' => $invoice->id,
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
