<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\SalesReturn;
use App\Models\SalesReturnItem;
use App\Models\Customer;
use App\Models\Warehouse;
use App\Models\Product;
use App\Models\SalesInvoice;
use Illuminate\Http\Request;
use App\Services\SalesService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;

class SalesReturnController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view sales returns', only: ['index', 'show']),
            new Middleware('permission:create sales returns', only: ['create', 'store']),
            new Middleware('permission:edit sales returns', only: ['edit', 'update']),
            new Middleware('permission:delete sales returns', only: ['destroy']),
        ];
    }
    protected SalesService $salesService;

    public function __construct(SalesService $salesService)
    {
        $this->salesService = $salesService;
    }

    public function index(Request $request)
    {
        $returns = SalesReturn::with(['customer', 'warehouse', 'items'])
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
        if (!$request->ajax()) abort(403);

        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'warehouse_id' => 'required|exists:warehouses,id',
            'date' => 'required|date',
            'return_no' => 'nullable|string|max:255',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
            'tax_amount' => 'nullable|numeric|min:0',
            'discount_amount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            'original_invoice_id' => 'nullable|exists:sales_invoices,id'
        ]);

        try {
            return DB::transaction(function () use ($validated) {
                $subtotal = collect($validated['items'])->sum(fn($i) => $i['quantity'] * $i['unit_price']);
                $totalAmount = $subtotal - ($validated['discount_amount'] ?? 0) + ($validated['tax_amount'] ?? 0);

                $tenantId = Auth::guard('admin')->check() ? Auth::guard('admin')->user()->tenant_id : Auth::user()->tenant_id;

                $return = SalesReturn::create([
                    'tenant_id' => $tenantId,
                    'customer_id' => $validated['customer_id'],
                    'warehouse_id' => $validated['warehouse_id'],
                    'original_invoice_id' => $validated['original_invoice_id'] ?? null,
                    'date' => $validated['date'],
                    'return_no' => $validated['return_no'] ?? ('RET-' . time()),
                    'total_amount' => $totalAmount,
                    'tax_amount' => $validated['tax_amount'] ?? 0,
                    'discount_amount' => $validated['discount_amount'] ?? 0,
                    'notes' => $validated['notes'],
                    'status' => 'draft' // Mark as draft then complete via service
                ]);

                foreach ($validated['items'] as $item) {
                    SalesReturnItem::create([
                        'sales_return_id' => $return->id,
                        'product_id' => $item['product_id'],
                        'quantity' => $item['quantity'],
                        'unit_price' => $item['unit_price'],
                        'subtotal' => $item['quantity'] * $item['unit_price']
                    ]);
                }

                // Immediately complete the return and restore stock
                $this->salesService->processReturn($return);

                return response()->json([
                    'message' => ___('Sales return processed successfully.'),
                    'redirect' => route('tenant.sales-returns.index')
                ]);
            });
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
