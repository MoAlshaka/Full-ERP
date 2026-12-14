<?php

namespace App\Services;

use App\Models\RecurringInvoice;
use App\Models\RecurringInvoiceItem;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceItem;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RecurringInvoiceService
{
    protected SalesService $salesService;
    protected DocumentNumberService $documentNumberService;

    public function __construct(SalesService $salesService, DocumentNumberService $documentNumberService)
    {
        $this->salesService = $salesService;
        $this->documentNumberService = $documentNumberService;
    }

    /**
     * Create a new recurring invoice.
     */
    public function createRecurringInvoice(array $data)
    {
        return DB::transaction(function () use ($data) {
            $tenantId = TenantContext::id();

            $recurringInvoice = RecurringInvoice::create([
                'tenant_id' => $tenantId,
                'invoice_no' => $data['invoice_no'] ?? $this->documentNumberService->nextRecurringInvoice($tenantId),
                'customer_id' => $data['customer_id'],
                'warehouse_id' => $data['warehouse_id'] ?? null,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'start_date' => $data['start_date'],
                'next_invoice_date' => $data['start_date'],
                'end_date' => $data['end_date'] ?? null,
                'frequency' => $data['frequency'] ?? 'monthly',
                'day_of_month' => $data['day_of_month'] ?? null,
                'total_amount' => $this->calculateTotal($data['items']),
                'notes' => $data['notes'] ?? null,
                'is_active' => true,
            ]);

            foreach ($data['items'] as $item) {
                $rate = !empty($item['tax_rate_id'])
                    ? \App\Models\TaxRate::withoutGlobalScopes()->find($item['tax_rate_id'])
                    : null;
                $calc = app(TaxService::class)->line(
                    (float) $item['quantity'],
                    (float) $item['unit_price'],
                    (float) ($item['discount'] ?? 0),
                    $rate
                );

                RecurringInvoiceItem::create([
                    'tenant_id' => $tenantId,
                    'recurring_invoice_id' => $recurringInvoice->id,
                    'product_id' => $item['product_id'] ?? null,
                    'description' => $item['description'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'discount' => $item['discount'] ?? 0,
                    'unit_id' => $item['unit_id'] ?? null,
                    'tax_rate_id' => $item['tax_rate_id'] ?? null,
                    'tax_base' => $calc['base'],
                    'tax_amount' => $calc['tax'],
                ]);
            }

            return $recurringInvoice;
        });
    }

    /**
     * Generate invoice from recurring template.
     */
    public function generateInvoice(RecurringInvoice $recurringInvoice)
    {
        if (!$recurringInvoice->shouldGenerateToday()) {
            return null;
        }

        if (!$recurringInvoice->warehouse_id) {
            throw new \Exception(___('Warehouse is required to generate a sales invoice.'));
        }

        return DB::transaction(function () use ($recurringInvoice) {
            $tenantId = $recurringInvoice->tenant_id;
            $recurringInvoice->load('items.product');

            $invoiceNo = $this->documentNumberService->nextSalesInvoice($tenantId);
            $taxService = app(TaxService::class);
            $computedItems = [];
            $totalTax = 0.0;
            $grandTotal = 0.0;

            foreach ($recurringInvoice->items as $item) {
                $rate = $item->tax_rate_id
                    ? \App\Models\TaxRate::withoutGlobalScopes()->find($item->tax_rate_id)
                    : null;
                $calc = $taxService->line(
                    (float) $item->quantity,
                    (float) $item->unit_price,
                    (float) ($item->discount ?? 0),
                    $rate
                );
                $computedItems[] = ['item' => $item, 'calc' => $calc];
                $totalTax += $calc['tax'];
                $grandTotal += $calc['total'];
            }

            $totalAmount = $totalTax > 0 ? round($grandTotal, 3) : (float) $recurringInvoice->total_amount;

            $salesInvoice = SalesInvoice::create([
                'tenant_id' => $tenantId,
                'invoice_no' => $invoiceNo,
                'customer_id' => $recurringInvoice->customer_id,
                'warehouse_id' => $recurringInvoice->warehouse_id,
                'date' => now()->format('Y-m-d'),
                'status' => 'draft',
                'payment_status' => 'unpaid',
                'payment_method' => 'credit',
                'total_amount' => $totalAmount,
                'tax_amount' => round($totalTax, 3),
                'discount_amount' => 0,
                'paid_amount' => 0,
                'due_amount' => $totalAmount,
                'notes' => $recurringInvoice->description,
                'recurring_invoice_id' => $recurringInvoice->id,
            ]);

            foreach ($computedItems as $row) {
                $item = $row['item'];
                $calc = $row['calc'];
                $product = $item->product;

                SalesInvoiceItem::create([
                    'sales_invoice_id' => $salesInvoice->id,
                    'product_id' => $item->product_id,
                    'unit_id' => $item->unit_id ?? $product?->unit_id,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'cost_price' => $product->cost_price ?? 0,
                    'subtotal' => $calc['base'],
                    'tax_rate_id' => $item->tax_rate_id,
                    'tax_base' => $calc['base'],
                    'tax_amount' => $calc['tax'],
                ]);
            }

            $recurringInvoice->update([
                'next_invoice_date' => $recurringInvoice->calculateNextDate()->format('Y-m-d'),
            ]);

            if ($recurringInvoice->end_date && $recurringInvoice->next_invoice_date > $recurringInvoice->end_date) {
                $recurringInvoice->update(['is_active' => false]);
            }

            $salesInvoice->load(['items.product', 'customer']);
            $this->salesService->completeInvoice($salesInvoice);

            return $salesInvoice->fresh(['items.product', 'customer']);
        });
    }

    /**
     * Generate all due recurring invoices.
     */
    public function generateAllDueInvoices(?int $tenantId = null): array
    {
        $query = RecurringInvoice::query();

        if ($tenantId) {
            $query->where('tenant_id', $tenantId);
        } elseif (!Auth::check()) {
            $query->withoutGlobalScopes();
        }

        $dueInvoices = $query
            ->where('is_active', true)
            ->whereDate('next_invoice_date', '<=', now())
            ->get()
            ->filter(fn (RecurringInvoice $invoice) => $invoice->shouldGenerateToday());

        $generated = [];
        $previousUser = Auth::user();

        foreach ($dueInvoices as $recurringInvoice) {
            $this->authenticateTenantContext($recurringInvoice->tenant_id);

            $invoice = $this->generateInvoice($recurringInvoice);
            if ($invoice) {
                $generated[] = $invoice;
            }
        }

        if ($previousUser) {
            Auth::login($previousUser);
            setPermissionsTeamId($previousUser->tenant_id);
        } else {
            Auth::logout();
        }

        return $generated;
    }

    /**
     * Authenticate as tenant owner for background invoice generation.
     */
    protected function authenticateTenantContext(int $tenantId): void
    {
        $user = User::where('tenant_id', $tenantId)
            ->where('is_owner', true)
            ->first();

        if (!$user) {
            $user = User::where('tenant_id', $tenantId)->first();
        }

        if ($user) {
            Auth::login($user);
            setPermissionsTeamId($tenantId);
        }
    }

    /**
     * Calculate total from items.
     */
    private function calculateTotal($items)
    {
        return collect($items)->sum(function ($item) {
            return ($item['quantity'] * $item['unit_price']) - ($item['discount'] ?? 0);
        });
    }
}
