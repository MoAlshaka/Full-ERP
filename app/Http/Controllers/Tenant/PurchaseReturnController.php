<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseReturn;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Rules\BelongsToTenant;
use App\Services\PurchaseService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class PurchaseReturnController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view purchases', only: ['index', 'show']),
            new Middleware('permission:create purchase returns', only: ['create', 'store']),
        ];
    }

    public function __construct(
        protected PurchaseService $purchaseService
    ) {}

    public function index(Request $request)
    {
        $returns = PurchaseReturn::with(['supplier', 'warehouse', 'items.product'])
            ->latest()
            ->paginate(15);
        $suppliers = Supplier::all();

        return view('tenant.purchase_returns.index', compact('returns', 'suppliers'));
    }

    public function create(Request $request)
    {
        $suppliers = Supplier::where('status', 1)->get();
        $warehouses = Warehouse::where('status', 1)->get();
        $products = Product::where('status', 1)->get();

        $original_invoice = null;
        if ($request->filled('invoice_id')) {
            $original_invoice = PurchaseInvoice::with('items')->find($request->invoice_id);
        }

        return view('tenant.purchase_returns.create', compact('suppliers', 'warehouses', 'products', 'original_invoice'));
    }

    public function store(Request $request)
    {
        if (!$request->ajax()) {
            abort(403);
        }

        $validated = $request->validate([
            'supplier_id' => ['required', new BelongsToTenant('suppliers')],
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
            'original_invoice_id' => ['nullable', new BelongsToTenant('purchase_invoices')],
        ]);

        try {
            $this->purchaseService->createAndProcessReturn($validated, TenantContext::id());

            return response()->json([
                'message' => ___('Purchase return processed successfully.'),
                'redirect' => route('tenant.purchase-returns.index'),
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => ___('Error occurred:') . ' ' . $e->getMessage()], 500);
        }
    }

    public function show(PurchaseReturn $purchase_return)
    {
        $purchase_return->load(['supplier', 'warehouse', 'items.product', 'originalInvoice']);

        return view('tenant.purchase_returns.show', compact('purchase_return'));
    }
}
