<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\PurchaseInvoice;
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
use Illuminate\Support\Facades\DB;

class PurchaseController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view purchases', only: ['index', 'show']),
            new Middleware('permission:create purchase', only: ['create', 'store', 'complete']),
            new Middleware('permission:void purchase', only: ['void']),
        ];
    }

    public function __construct(
        protected PurchaseService $purchaseService
    ) {}

    public function index(Request $request)
    {
        $query = PurchaseInvoice::with(['supplier', 'warehouse', 'items.product']);

        if ($request->filled('search')) {
            $query->where('reference_no', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        $invoices = $query->latest()->paginate(15);
        $suppliers = Supplier::all();

        return view('tenant.purchases.index', compact('invoices', 'suppliers'));
    }

    public function create(Request $request)
    {
        $suppliers = Supplier::where('status', 1)->get();
        $warehouses = Warehouse::where('status', 1)->get();
        $products = Product::where('status', 1)->get();
        $units = Unit::where('status', 1)->get();
        $purchaseOrder = null;

        if ($request->has('po_id')) {
            $purchaseOrder = PurchaseOrder::with('items.product', 'items.unit')->findOrFail($request->po_id);
        }

        return view('tenant.purchases.create', compact('suppliers', 'warehouses', 'products', 'units', 'purchaseOrder'));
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
            'reference_no' => 'nullable|string|max:255',
            'external_reference' => 'nullable|string|max:255',
            'payment_method' => 'required|in:cash,credit',
            'items' => 'required|array|min:1',
            'items.*.product_id' => ['required', new BelongsToTenant('products')],
            'items.*.unit_id' => ['nullable', new BelongsToTenant('units')],
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.cost_price' => 'required|numeric|min:0',
            'tax_amount' => 'nullable|numeric|min:0',
            'discount_amount' => 'nullable|numeric|min:0',
            'paid_amount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            'po_id' => ['nullable', new BelongsToTenant('purchase_orders')],
            'action' => 'required|in:draft,complete',
        ]);

        try {
            DB::transaction(function () use ($validated) {
                $invoice = $this->purchaseService->createDraftInvoice($validated, TenantContext::id());

                if ($validated['action'] === 'complete') {
                    $this->purchaseService->completeInvoice($invoice);
                }
            });

            return response()->json([
                'message' => $validated['action'] === 'complete'
                    ? ___('Invoice completed successfully.')
                    : ___('Invoice saved as draft.'),
                'redirect' => route('tenant.purchases.index'),
            ]);
        } catch (\Illuminate\Database\QueryException $e) {
            \Illuminate\Support\Facades\Log::error('Purchase store DB error: ' . $e->getMessage());
            return response()->json(['message' => ___('A database error occurred while processing the invoice.')], 500);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function show(PurchaseInvoice $purchase)
    {
        $purchase->load(['supplier', 'warehouse', 'items.product', 'items.unit']);

        return view('tenant.purchases.show', compact('purchase'));
    }

    public function complete(PurchaseInvoice $purchase)
    {
        if ($purchase->status === 'completed') {
            return back()->with('error', ___('Already completed.'));
        }

        try {
            $this->purchaseService->completeInvoice($purchase);

            return back()->with('success', ___('Invoice completed and stock updated.'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function void(PurchaseInvoice $purchase)
    {
        try {
            $this->purchaseService->voidInvoice($purchase);

            return back()->with('success', ___('Invoice voided successfully.'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
