<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoiceItem;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Models\Product;
use App\Services\PurchaseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class PurchaseController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view purchases', only: ['index', 'show']),
            new Middleware('permission:create purchase', only: ['create', 'store', 'complete']),
            new Middleware('permission:edit purchase', only: ['edit', 'update']),
            new Middleware('permission:delete purchase', only: ['destroy']),
        ];
    }
    protected PurchaseService $purchaseService;

    public function __construct(PurchaseService $purchaseService)
    {
        $this->purchaseService = $purchaseService;
    }

    public function index(Request $request)
    {
        $query = PurchaseInvoice::with(['supplier', 'warehouse', 'items']);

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
        $units = \App\Models\Unit::where('status', 1)->get();
        $purchaseOrder = null;

        if ($request->has('po_id')) {
            $purchaseOrder = \App\Models\PurchaseOrder::with('items.product', 'items.unit')->findOrFail($request->po_id);
        }

        return view('tenant.purchases.create', compact('suppliers', 'warehouses', 'products', 'units', 'purchaseOrder'));
    }

    public function store(Request $request)
    {
        if (!$request->ajax()) abort(403);

        $validated = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'warehouse_id' => 'required|exists:warehouses,id',
            'date' => 'required|date',
            'reference_no' => 'nullable|string|max:255',
            'payment_method' => 'required|in:cash,credit',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.unit_id' => 'nullable|exists:units,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.cost_price' => 'required|numeric|min:0',
            'tax_amount' => 'nullable|numeric|min:0',
            'discount_amount' => 'nullable|numeric|min:0',
            'paid_amount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            'po_id' => 'nullable|exists:purchase_orders,id',
            'action' => 'required|in:draft,complete'
        ]);

        try {
            return DB::transaction(function () use ($validated, $request) {
                // 1. Calculate totals
                $calc = $this->purchaseService->calculateTotals(
                    $validated['items'],
                    0, // We could add literal tax rates later
                    $validated['discount_amount'] ?? 0,
                    $validated['paid_amount'] ?? 0
                );

                // Use the calculated tax amount instead of user input for safety or mix them
                $totalTax = $validated['tax_amount'] ?? 0;
                $finalTotal = collect($validated['items'])->sum(fn($i) => $i['quantity'] * $i['cost_price']) - ($validated['discount_amount'] ?? 0) + $totalTax;
                $dueAmount = max(0, $finalTotal - ($validated['paid_amount'] ?? 0));

                $tenantId = Auth::guard('admin')->check() ? Auth::guard('admin')->user()->tenant_id : Auth::user()->tenant_id;

                // 2. Create Header
                $invoice = PurchaseInvoice::create([
                    'tenant_id' => $tenantId,
                    'supplier_id' => $validated['supplier_id'],
                    'warehouse_id' => $validated['warehouse_id'],
                    'date' => $validated['date'],
                    'reference_no' => $validated['reference_no'] ?? ('PUR-' . time()),
                    'status' => 'draft', // Hardcode draft first, then complete later if action is complete
                    'payment_status' => $dueAmount <= 0 ? 'paid' : ($validated['paid_amount'] > 0 ? 'partial' : 'unpaid'),
                    'payment_method' => $validated['payment_method'],
                    'total_amount' => $finalTotal,
                    'tax_amount' => $totalTax,
                    'discount_amount' => $validated['discount_amount'] ?? 0,
                    'paid_amount' => $validated['paid_amount'] ?? 0,
                    'due_amount' => $dueAmount,
                    'notes' => $validated['notes']
                ]);

                // 3. Create Items
                foreach ($validated['items'] as $item) {
                    PurchaseInvoiceItem::create([
                        'purchase_invoice_id' => $invoice->id,
                        'product_id' => $item['product_id'],
                        'unit_id' => $item['unit_id'] ?? null,
                        'quantity' => $item['quantity'],
                        'cost_price' => $item['cost_price'],
                        'subtotal' => $item['quantity'] * $item['cost_price']
                    ]);
                }

                // 4. If action is Complete, trigger the service
                if ($validated['action'] === 'complete') {
                    $this->purchaseService->completeInvoice($invoice);
                }

                // 5. Link with PO if exists
                if (!empty($validated['po_id'])) {
                    $po = \App\Models\PurchaseOrder::find($validated['po_id']);
                    if ($po) {
                        $po->update(['status' => 'completed']);
                        // Update received quantities in PO items (optional but good for tracking)
                        foreach ($validated['items'] as $item) {
                            $poItem = $po->items()->where('product_id', $item['product_id'])->first();
                            if ($poItem) {
                                $poItem->increment('received_quantity', $item['quantity']);
                            }
                        }
                    }
                }

                return response()->json([
                    'message' => $validated['action'] === 'complete' ? ___('Invoice completed successfully.') : ___('Invoice saved as draft.'),
                    'redirect' => route('tenant.purchases.index')
                ]);
            });
        } catch (\Exception $e) {
            return response()->json(['message' => ___('Error occurred:') . ' ' . $e->getMessage()], 500);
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

        $this->purchaseService->completeInvoice($purchase);
        return back()->with('success', ___('Invoice completed and stock updated.'));
    }
}
