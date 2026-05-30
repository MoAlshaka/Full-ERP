<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Customer;
use App\Models\Warehouse;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceItem;
use App\Services\SalesService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class POSController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:manage pos', only: ['index', 'create', 'store', 'complete']),
        ];
    }
    protected SalesService $salesService;

    public function __construct(SalesService $salesService)
    {
        $this->salesService = $salesService;
    }

    public function index()
    {
        $customers = Customer::where('status', 1)->get();
        $warehouses = Warehouse::where('status', 1)->get();
        // Load initial products (top 20)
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

        $products = $query->take(20)->get();
        return response()->json($products);
    }

    public function store(Request $request)
    {
        if (!$request->ajax()) abort(403);

        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'warehouse_id' => 'required|exists:warehouses,id',
            'payment_method' => 'required|in:cash,credit',
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|exists:products,id',
            'items.*.qty' => 'required|numeric|min:0.01',
            'items.*.price' => 'required|numeric|min:0',
            'discount_amount' => 'nullable|numeric|min:0',
            'tax_amount' => 'nullable|numeric|min:0',
            'paid_amount' => 'nullable|numeric|min:0',
        ]);

        try {
            return DB::transaction(function () use ($validated) {
                $subtotal = collect($validated['items'])->sum(fn($i) => $i['qty'] * $i['price']);
                $totalAmount = $subtotal - ($validated['discount_amount'] ?? 0) + ($validated['tax_amount'] ?? 0);
                $dueAmount = max(0, $totalAmount - ($validated['paid_amount'] ?? 0));

                $tenantId = Auth::guard('admin')->check() ? Auth::guard('admin')->user()->tenant_id : Auth::user()->tenant_id;

                // Create Invoice (Directly Completed for POS)
                $invoice = SalesInvoice::create([
                    'tenant_id' => $tenantId,
                    'customer_id' => $validated['customer_id'],
                    'warehouse_id' => $validated['warehouse_id'],
                    'date' => now()->format('Y-m-d'),
                    'invoice_no' => 'POS-' . time(),
                    'status' => 'draft', // Draft first to add items
                    'payment_status' => $dueAmount <= 0 ? 'paid' : ($validated['paid_amount'] > 0 ? 'partial' : 'unpaid'),
                    'payment_method' => $validated['payment_method'],
                    'total_amount' => $totalAmount,
                    'tax_amount' => $validated['tax_amount'] ?? 0,
                    'discount_amount' => $validated['discount_amount'] ?? 0,
                    'paid_amount' => $validated['paid_amount'] ?? 0,
                    'due_amount' => $dueAmount,
                ]);

                foreach ($validated['items'] as $item) {
                    $product = Product::find($item['id']);
                    SalesInvoiceItem::create([
                        'sales_invoice_id' => $invoice->id,
                        'product_id' => $item['id'],
                        'quantity' => $item['qty'],
                        'unit_price' => $item['price'],
                        'cost_price' => $product->cost_price,
                        'subtotal' => $item['qty'] * $item['price']
                    ]);
                }

                // Complete through service (Deducts stock and updates customer balance)
                $this->salesService->completeInvoice($invoice);

                return response()->json([
                    'success' => true,
                    'message' => ___('Sale completed successfully.'),
                    'invoice_id' => $invoice->id
                ]);
            });
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
