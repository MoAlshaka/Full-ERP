<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\Warehouse;
use App\Rules\BelongsToTenant;
use App\Services\QuotationService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class QuotationController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view quotations', only: ['index', 'show']),
            new Middleware('permission:create quotations', only: ['create', 'store', 'convert']),
            new Middleware('permission:edit quotations', only: ['edit', 'update']),
            new Middleware('permission:delete quotations', only: ['destroy']),
        ];
    }

    public function __construct(
        protected QuotationService $quotationService
    ) {}

    public function index()
    {
        $quotations = Quotation::with('customer')->latest()->paginate(15);

        return view('tenant.sales.quotations.index', compact('quotations'));
    }

    public function create()
    {
        $customers = Customer::where('status', 1)->get();
        $products = Product::where('status', 1)->get();
        $refNumber = $this->quotationService->nextReferenceNumber();

        return view('tenant.sales.quotations.create', compact('customers', 'products', 'refNumber'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'reference_number' => 'nullable|string|max:255',
            'customer_id' => ['required', new BelongsToTenant('customers')],
            'date' => 'required|date',
            'valid_until' => 'nullable|date|after_or_equal:date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => ['required', new BelongsToTenant('products')],
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'tax_amount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        try {
            $quotation = $this->quotationService->createQuotation($validated);

            return redirect()->route('tenant.quotations.show', $quotation)->with('success', ___('Quotation created successfully.'));
        } catch (\Exception $e) {
            return back()->withInput()->with('error', ___('An error occurred. ') . $e->getMessage());
        }
    }

    public function show(Quotation $quotation)
    {
        $quotation->load(['customer', 'items.product', 'salesInvoice']);
        $warehouses = Warehouse::where('status', 1)->get();

        return view('tenant.sales.quotations.show', compact('quotation', 'warehouses'));
    }

    public function edit(Quotation $quotation)
    {
        if ($quotation->status === 'converted') {
            return redirect()->route('tenant.quotations.show', $quotation)
                ->with('error', ___('Converted quotations cannot be edited.'));
        }

        $customers = Customer::where('status', 1)->get();
        $products = Product::where('status', 1)->get();
        $quotation->load('items');

        return view('tenant.sales.quotations.edit', compact('quotation', 'customers', 'products'));
    }

    public function update(Request $request, Quotation $quotation)
    {
        if ($quotation->status === 'converted') {
            return back()->with('error', ___('Converted quotations cannot be updated.'));
        }

        $request->validate([
            'status' => 'required|in:draft,sent,accepted,rejected',
        ]);

        $quotation->update(['status' => $request->status]);

        return back()->with('success', ___('Quotation status updated.'));
    }

    public function convert(Request $request, Quotation $quotation)
    {
        $validated = $request->validate([
            'warehouse_id' => ['required', new BelongsToTenant('warehouses')],
            'payment_method' => 'required|in:cash,credit,bank',
            'paid_amount' => 'nullable|numeric|min:0',
            'date' => 'nullable|date',
        ]);

        try {
            $invoice = $this->quotationService->convertToInvoice($quotation, $validated);

            return redirect()->route('tenant.sales.show', $invoice)
                ->with('success', ___('Quotation converted to draft sales invoice.'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function destroy(Quotation $quotation)
    {
        if ($quotation->status === 'converted') {
            return back()->with('error', ___('Converted quotations cannot be deleted.'));
        }

        $quotation->delete();

        return redirect()->route('tenant.quotations.index')->with('success', ___('Quotation deleted successfully.'));
    }
}
