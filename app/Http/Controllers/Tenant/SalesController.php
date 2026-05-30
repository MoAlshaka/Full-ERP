<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceItem;
use App\Models\Customer;
use App\Models\Warehouse;
use App\Models\Product;
use App\Services\SalesService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class SalesController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view sales', only: ['index', 'show']),
            new Middleware('permission:create sale', only: ['create', 'store', 'complete']),
            new Middleware('permission:edit sale', only: ['edit', 'update']),
            new Middleware('permission:delete sale', only: ['destroy']),
        ];
    }
    protected SalesService $salesService;

    public function __construct(SalesService $salesService)
    {
        $this->salesService = $salesService;
    }

    public function index(Request $request)
    {
        $query = SalesInvoice::with(['customer', 'warehouse', 'items']);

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
        $delegates = \App\Models\Delegate::where('status', 1)->get();
        $units = \App\Models\Unit::where('status', 1)->get();

        return view('tenant.sales.create', compact('customers', 'warehouses', 'products', 'delegates', 'units'));
    }

    public function store(Request $request)
    {
        if (!$request->ajax()) abort(403);

        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'warehouse_id' => 'required|exists:warehouses,id',
            'delegate_id' => 'nullable|exists:delegates,id',
            'date' => 'required|date',
            'invoice_no' => 'nullable|string|max:255',
            'payment_method' => 'required|in:cash,credit',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.unit_id' => 'nullable|exists:units,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
            'tax_amount' => 'nullable|numeric|min:0',
            'discount_amount' => 'nullable|numeric|min:0',
            'paid_amount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            'action' => 'required|in:draft,complete'
        ]);

        try {
            return DB::transaction(function () use ($validated, $request) {
                // Calculate totals
                $finalTotal = collect($validated['items'])->sum(fn($i) => $i['quantity'] * $i['unit_price']) - ($validated['discount_amount'] ?? 0) + ($validated['tax_amount'] ?? 0);
                $dueAmount = max(0, $finalTotal - ($validated['paid_amount'] ?? 0));

                $tenantId = Auth::guard('admin')->check() ? Auth::guard('admin')->user()->tenant_id : Auth::user()->tenant_id;

                // Create Header
                $invoice = SalesInvoice::create([
                    'tenant_id' => $tenantId,
                    'customer_id' => $validated['customer_id'],
                    'delegate_id' => $validated['delegate_id'] ?? null,
                    'warehouse_id' => $validated['warehouse_id'],
                    'date' => $validated['date'],
                    'invoice_no' => $validated['invoice_no'] ?? ('SAL-' . time()),
                    'status' => 'draft',
                    'payment_status' => $dueAmount <= 0 ? 'paid' : ($validated['paid_amount'] > 0 ? 'partial' : 'unpaid'),
                    'payment_method' => $validated['payment_method'],
                    'total_amount' => $finalTotal,
                    'tax_amount' => $validated['tax_amount'] ?? 0,
                    'discount_amount' => $validated['discount_amount'] ?? 0,
                    'paid_amount' => $validated['paid_amount'] ?? 0,
                    'due_amount' => $dueAmount,
                    'notes' => $validated['notes']
                ]);

                // Create Items and track COGS
                foreach ($validated['items'] as $item) {
                    $product = Product::find($item['product_id']);
                    $costPrice = $product->cost_price;
                    if ($item['unit_id']) {
                        $unit = \App\Models\Unit::find($item['unit_id']);
                        if ($unit && $unit->base_unit_id) {
                            if ($unit->operator == '*') {
                                $costPrice = $product->cost_price * $unit->operator_value;
                            } elseif ($unit->operator == '/') {
                                $costPrice = $product->cost_price / $unit->operator_value;
                            }
                        }
                    }

                    SalesInvoiceItem::create([
                        'sales_invoice_id' => $invoice->id,
                        'product_id' => $item['product_id'],
                        'unit_id' => $item['unit_id'] ?? $product->unit_id,
                        'quantity' => $item['quantity'],
                        'unit_price' => $item['unit_price'],
                        'cost_price' => $costPrice,
                        'subtotal' => $item['quantity'] * $item['unit_price']
                    ]);
                }

                // If action is Complete, trigger the service
                if ($validated['action'] === 'complete') {
                    $this->salesService->completeInvoice($invoice);
                }

                return response()->json([
                    'message' => $validated['action'] === 'complete' ? ___('Invoice completed successfully.') : ___('Invoice saved as draft.'),
                    'redirect' => route('tenant.sales.index')
                ]);
            });
        } catch (\Exception $e) {
            return response()->json(['message' => ___('Error occurred:') . ' ' . $e->getMessage()], 500);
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
}
