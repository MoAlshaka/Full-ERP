<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\RecurringInvoice;
use App\Models\Customer;
use App\Models\Warehouse;
use App\Rules\BelongsToTenant;
use App\Services\RecurringInvoiceService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class RecurringInvoiceController extends Controller implements HasMiddleware
{
    protected RecurringInvoiceService $recurringInvoiceService;

    public function __construct(RecurringInvoiceService $recurringInvoiceService)
    {
        $this->recurringInvoiceService = $recurringInvoiceService;
    }

    public static function middleware(): array
    {
        return [
            new Middleware('permission:view recurring invoices', only: ['index', 'show']),
            new Middleware('permission:create recurring invoices', only: ['create', 'store']),
            new Middleware('permission:edit recurring invoices', only: ['edit', 'update', 'toggleStatus', 'generateNow']),
            new Middleware('permission:delete recurring invoices', only: ['destroy']),
        ];
    }

    /**
     * Display a listing of recurring invoices.
     */
    public function index()
    {
        $invoices = RecurringInvoice::with('customer', 'warehouse')
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('tenant.recurring_invoices.index', compact('invoices'));
    }

    /**
     * Show the form for creating a new recurring invoice.
     */
    public function create()
    {
        $customers = Customer::where('status', 1)->get();
        $warehouses = Warehouse::where('status', 1)->get();

        return view('tenant.recurring_invoices.create', compact('customers', 'warehouses'));
    }

    /**
     * Store a newly created recurring invoice.
     */
    public function store(Request $request)
    {
        $request->validate([
            'customer_id' => ['required', new BelongsToTenant('customers')],
            'warehouse_id' => ['nullable', new BelongsToTenant('warehouses')],
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after:start_date',
            'frequency' => 'required|string|in:daily,weekly,bi_weekly,monthly,quarterly,semi_annually,annually',
            'day_of_month' => 'nullable|integer|min:1|max:31',
            'items' => 'required|array|min:1',
            'items.*.description' => 'required|string',
            'items.*.quantity' => 'required|numeric|min:0',
            'items.*.unit_price' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        $invoice = $this->recurringInvoiceService->createRecurringInvoice($request->all());

        return redirect()->route('tenant.recurring-invoices.index')
            ->with('success', ___('Recurring invoice created successfully.'));
    }

    /**
     * Display the specified recurring invoice.
     */
    public function show(RecurringInvoice $recurringInvoice)
    {
        $recurringInvoice->load('customer', 'warehouse', 'items.product', 'generatedInvoices');

        return view('tenant.recurring_invoices.show', compact('recurringInvoice'));
    }

    /**
     * Show the form for editing the specified recurring invoice.
     */
    public function edit(RecurringInvoice $recurringInvoice)
    {
        $customers = Customer::where('status', 1)->get();
        $warehouses = Warehouse::where('status', 1)->get();
        $recurringInvoice->load('items');

        return view('tenant.recurring_invoices.edit', compact('recurringInvoice', 'customers', 'warehouses'));
    }

    /**
     * Update the specified recurring invoice.
     */
    public function update(Request $request, RecurringInvoice $recurringInvoice)
    {
        $validated = $request->validate([
            'customer_id' => ['required', new BelongsToTenant('customers')],
            'warehouse_id' => ['nullable', new BelongsToTenant('warehouses')],
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'end_date' => 'nullable|date|after_or_equal:' . ($recurringInvoice->start_date?->format('Y-m-d') ?? 'today'),
            'frequency' => 'required|string|in:daily,weekly,bi_weekly,monthly,quarterly,semi_annually,annually',
            'day_of_month' => 'nullable|integer|min:1|max:31',
            'notes' => 'nullable|string',
        ]);

        $recurringInvoice->update($validated);

        return redirect()->route('tenant.recurring-invoices.index')
            ->with('success', ___('Recurring invoice updated successfully.'));
    }

    /**
     * Remove the specified recurring invoice.
     */
    public function destroy(RecurringInvoice $recurringInvoice)
    {
        $recurringInvoice->delete();

        return redirect()->route('tenant.recurring-invoices.index')
            ->with('success', ___('Recurring invoice deleted successfully.'));
    }

    /**
     * Toggle active status.
     */
    public function toggleStatus(RecurringInvoice $recurringInvoice)
    {
        $recurringInvoice->update(['is_active' => !$recurringInvoice->is_active]);

        return redirect()->route('tenant.recurring-invoices.index')
            ->with('success', ___('Status updated successfully.'));
    }

    /**
     * Generate invoice now.
     */
    public function generateNow(RecurringInvoice $recurringInvoice)
    {
        $invoice = $this->recurringInvoiceService->generateInvoice($recurringInvoice);

        if ($invoice) {
            return redirect()->route('tenant.sales.show', $invoice)
                ->with('success', ___('Invoice generated successfully.'));
        }

        return redirect()->route('tenant.recurring-invoices.show', $recurringInvoice)
            ->with('error', ___('Invoice cannot be generated at this time.'));
    }
}
