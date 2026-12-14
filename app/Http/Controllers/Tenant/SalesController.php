<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Delegate;
use App\Models\Product;
use App\Models\SalesInvoice;
use App\Models\Unit;
use App\Models\Warehouse;
use App\Rules\BelongsToTenant;
use App\Services\SalesService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;

class SalesController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view sales', only: ['index', 'show']),
            new Middleware('permission:create sale', only: ['create', 'store', 'complete']),
            new Middleware('permission:void sale', only: ['void']),
        ];
    }

    public function __construct(
        protected SalesService $salesService
    ) {}

    public function index(Request $request)
    {
        $query = SalesInvoice::with(['customer', 'warehouse', 'items.product']);

        if ($request->filled('search')) {
            $query->where('invoice_no', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        $invoices = $query->latest()->paginate(15);
        $customers = Customer::all();

        return view('tenant.sales.index', compact('invoices', 'customers'));
    }

    public function create()
    {
        $customers = Customer::where('status', 1)->get();
        $warehouses = Warehouse::where('status', 1)->get();
        $products = Product::where('status', 1)->get();
        $delegates = Delegate::where('status', 1)->get();
        $units = Unit::where('status', 1)->get();

        return view('tenant.sales.create', compact('customers', 'warehouses', 'products', 'delegates', 'units'));
    }

    public function store(Request $request)
    {
        if (!$request->ajax()) {
            abort(403);
        }

        $validated = $request->validate([
            'customer_id' => ['required', new BelongsToTenant('customers')],
            'warehouse_id' => ['required', new BelongsToTenant('warehouses')],
            'delegate_id' => ['nullable', new BelongsToTenant('delegates')],
            'date' => 'required|date',
            'invoice_no' => 'nullable|string|max:255',
            'external_reference' => 'nullable|string|max:255',
            'payment_method' => 'required|in:cash,credit',
            'items' => 'required|array|min:1',
            'items.*.product_id' => ['required', new BelongsToTenant('products')],
            'items.*.unit_id' => ['nullable', new BelongsToTenant('units')],
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
            'tax_amount' => 'nullable|numeric|min:0',
            'discount_amount' => 'nullable|numeric|min:0',
            'paid_amount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            'action' => 'required|in:draft,complete',
        ]);

        try {
            DB::transaction(function () use ($validated) {
                $invoice = $this->salesService->createDraftInvoice($validated, TenantContext::id());

                if ($validated['action'] === 'complete') {
                    $this->salesService->completeInvoice($invoice);
                }
            });

            return response()->json([
                'message' => $validated['action'] === 'complete'
                    ? ___('Invoice completed successfully.')
                    : ___('Invoice saved as draft.'),
                'redirect' => route('tenant.sales.index'),
            ]);
        } catch (\Illuminate\Database\QueryException $e) {
            \Illuminate\Support\Facades\Log::error('Sales store DB error: ' . $e->getMessage());
            return response()->json(['message' => ___('A database error occurred while processing the invoice.')], 500);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function show(SalesInvoice $sale)
    {
        $sale->load(['customer', 'warehouse', 'items.product']);

        return view('tenant.sales.show', compact('sale'));
    }

    public function complete(SalesInvoice $sale)
    {
        if ($sale->status === 'completed') {
            return back()->with('error', ___('Already completed.'));
        }

        try {
            $this->salesService->completeInvoice($sale);

            return back()->with('success', ___('Invoice completed and stock deducted.'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function void(SalesInvoice $sale)
    {
        try {
            $this->salesService->voidInvoice($sale);

            return back()->with('success', ___('Invoice voided successfully.'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
