<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnItem;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Models\Product;
use App\Models\PurchaseInvoice;
use App\Services\PurchaseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class PurchaseReturnController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view purchases', only: ['index', 'show']),
            new Middleware('permission:create purchase returns', only: ['create', 'store']),
            new Middleware('permission:edit purchase returns', only: ['edit', 'update']),
            new Middleware('permission:delete purchase returns', only: ['destroy']),
        ];
    }
    protected PurchaseService $purchaseService;

    public function __construct(PurchaseService $purchaseService)
    {
        $this->purchaseService = $purchaseService;
    }

    public function index(Request $request)
    {
        $returns = PurchaseReturn::with(['supplier', 'warehouse', 'items'])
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
        if (!$request->ajax()) abort(403);

        $validated = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'warehouse_id' => 'required|exists:warehouses,id',
            'date' => 'required|date',
            'return_no' => 'nullable|string|max:255',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0', // This is cost_price in purchasing context
            'tax_amount' => 'nullable|numeric|min:0',
            'discount_amount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            'original_invoice_id' => 'nullable|exists:purchase_invoices,id'
        ]);

        try {
            return DB::transaction(function () use ($validated) {
                $subtotal = collect($validated['items'])->sum(fn($i) => $i['quantity'] * $i['unit_price']);
                $totalAmount = $subtotal - ($validated['discount_amount'] ?? 0) + ($validated['tax_amount'] ?? 0);

                $tenantId = Auth::guard('admin')->check() ? Auth::guard('admin')->user()->tenant_id : Auth::user()->tenant_id;

                $return = PurchaseReturn::create([
                    'tenant_id' => $tenantId,
                    'supplier_id' => $validated['supplier_id'],
                    'warehouse_id' => $validated['warehouse_id'],
                    'original_invoice_id' => $validated['original_invoice_id'] ?? null,
                    'date' => $validated['date'],
                    'return_no' => $validated['return_no'] ?? ('PRET-' . time()),
                    'total_amount' => $totalAmount,
                    'tax_amount' => $validated['tax_amount'] ?? 0,
                    'discount_amount' => $validated['discount_amount'] ?? 0,
                    'notes' => $validated['notes'],
                    'status' => 'draft'
                ]);

                foreach ($validated['items'] as $item) {
                    PurchaseReturnItem::create([
                        'purchase_return_id' => $return->id,
                        'product_id' => $item['product_id'],
                        'quantity' => $item['quantity'],
                        'unit_price' => $item['unit_price'],
                        'subtotal' => $item['quantity'] * $item['unit_price'],
                        'total' => $item['quantity'] * $item['unit_price'] // Adding simple total for now
                    ]);
                }

                // Immediately complete the return and decrease stock
                $this->purchaseService->processReturn($return);

                return response()->json([
                    'message' => ___('Purchase return processed successfully.'),
                    'redirect' => route('tenant.purchase-returns.index')
                ]);
            });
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
