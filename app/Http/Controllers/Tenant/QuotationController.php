<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Quotation;
use App\Models\Customer;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;

class QuotationController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view quotations', only: ['index', 'show']),
            new Middleware('permission:create quotations', only: ['create', 'store']),
            new Middleware('permission:edit quotations', only: ['edit', 'update']),
            new Middleware('permission:delete quotations', only: ['destroy']),
        ];
    }

    public function index()
    {
        $quotations = Quotation::with('customer')->latest()->paginate(15);
        return view('tenant.sales.quotations.index', compact('quotations'));
    }

    public function create()
    {
        $customers = Customer::all();
        $products = Product::where('status', 1)->get();
        // Generate next ref number
        $lastQ = Quotation::latest('id')->first();
        $nextId = $lastQ ? $lastQ->id + 1 : 1;
        $refNumber = 'QT-' . str_pad($nextId, 6, '0', STR_PAD_LEFT);

        return view('tenant.sales.quotations.create', compact('customers', 'products', 'refNumber'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'date' => 'required|date',
            'valid_until' => 'nullable|date|after_or_equal:date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);

        try {
            DB::beginTransaction();

            $subtotal = 0;
            foreach ($request->items as $item) {
                $subtotal += ($item['quantity'] * $item['unit_price']);
            }

            $discount = $request->discount ?? 0;
            $tax = $request->tax_amount ?? 0;
            $total = $subtotal - $discount + $tax;

            $quotation = Quotation::create([
                'reference_number' => $request->reference_number,
                'customer_id' => $request->customer_id,
                'date' => $request->date,
                'valid_until' => $request->valid_until,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax_amount' => $tax,
                'total_amount' => $total,
                'notes' => $request->notes,
                'status' => 'draft',
            ]);

            foreach ($request->items as $item) {
                $product = Product::find($item['product_id']);
                $itemTotal = $item['quantity'] * $item['unit_price'];

                $quotation->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total' => $itemTotal,
                ]);
            }

            DB::commit();

            return redirect()->route('tenant.quotations.show', $quotation)->with('success', ___('Quotation created successfully.'));
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', ___('An error occurred. ') . $e->getMessage());
        }
    }

    public function show(Quotation $quotation)
    {
        $quotation->load(['customer', 'items.product']);
        return view('tenant.sales.quotations.show', compact('quotation'));
    }

    public function edit(Quotation $quotation)
    {
        $customers = Customer::all();
        $products = Product::where('status', 1)->get();
        $quotation->load('items');

        return view('tenant.sales.quotations.edit', compact('quotation', 'customers', 'products'));
    }

    public function update(Request $request, Quotation $quotation)
    {
        $request->validate([
            'status' => 'required|in:draft,sent,accepted,rejected',
        ]);

        $quotation->update([
            'status' => $request->status
        ]);

        return back()->with('success', ___('Quotation status updated.'));
    }

    public function destroy(Quotation $quotation)
    {
        $quotation->delete();
        return redirect()->route('tenant.quotations.index')->with('success', ___('Quotation deleted successfully.'));
    }
}
