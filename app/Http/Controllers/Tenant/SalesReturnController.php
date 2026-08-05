<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Product;
use App\Models\SalesInvoice;
use App\Models\SalesReturn;
use App\Models\Warehouse;
use App\Rules\BelongsToTenant;
use App\Services\SalesService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class SalesReturnController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view sales returns', only: ['index', 'show']),
            new Middleware('permission:create sales returns', only: ['create', 'store']),
        ];
    }

    public function __construct(
        protected SalesService $salesService
    ) {}

    public function index(Request $request)
    {
        $returns = SalesReturn::with(['customer', 'warehouse', 'items.product'])
            ->latest()
            ->paginate(15);
        $customers = Customer::all();

        return view('tenant.sales_returns.index', compact('returns', 'customers'));
    }

    public function create(Request $request)
    {
        $customers = Customer::where('status', 1)->get();
        $warehouses = Warehouse::where('status', 1)->get();
        $products = Product::where('status', 1)->get();

        $original_invoice = null;
        if ($request->filled('invoice_id')) {
            $original_invoice = SalesInvoice::with('items')->find($request->invoice_id);
        }

        return view('tenant.sales_returns.create', compact('customers', 'warehouses', 'products', 'original_invoice'));
    }

    public function store(Request $request)
    {
        if (!$request->ajax()) {
            abort(403);
        }

        $validated = $request->validate([
            'customer_id' => ['required', new BelongsToTenant('customers')],
            'warehouse_id' => ['required', new BelongsToTenant('warehouses')],
            'date' => 'required|date',
            'return_no' => 'nullable|string|max:255',
            'items' => 'required|array|min:1',
            'items.*.product_id' => ['required', new BelongsToTenant('products')],
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
            'tax_amount' => 'nullable|numeric|min:0',
            'discount_amount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            'original_invoice_id' => ['nullable', new BelongsToTenant('sales_invoices')],
        ]);

        try {
            $this->salesService->createAndProcessReturn($validated, TenantContext::id());

            return response()->json([
                'message' => ___('Sales return processed successfully.'),
                'redirect' => route('tenant.sales-returns.index'),
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => ___('Error occurred:') . ' ' . $e->getMessage()], 500);
        }
    }

    public function show(SalesReturn $sales_return)
    {
        $sales_return->load(['customer', 'warehouse', 'items.product', 'originalInvoice']);

        return view('tenant.sales_returns.show', compact('sales_return'));
    }
}
