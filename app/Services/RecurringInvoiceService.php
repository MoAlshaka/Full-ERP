<?php

namespace App\Services;

use App\Models\RecurringInvoice;
use App\Models\RecurringInvoiceItem;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceItem;
use App\Services\SalesService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class RecurringInvoiceService
{
    protected SalesService $salesService;

    public function __construct(SalesService $salesService)
    {
        $this->salesService = $salesService;
    }

    /**
     * Create a new recurring invoice.
     */
    public function createRecurringInvoice(array $data)
    {
        return DB::transaction(function () use ($data) {
            $tenantId = Auth::user()->tenant_id;

            $recurringInvoice = RecurringInvoice::create([
                'tenant_id' => $tenantId,
                'invoice_no' => $data['invoice_no'] ?? $this->generateInvoiceNo(),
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

            // Create items
            foreach ($data['items'] as $item) {
                RecurringInvoiceItem::create([
                    'tenant_id' => $tenantId,
                    'recurring_invoice_id' => $recurringInvoice->id,
                    'product_id' => $item['product_id'] ?? null,
                    'description' => $item['description'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'discount' => $item['discount'] ?? 0,
                    'unit_id' => $item['unit_id'] ?? null,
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

        return DB::transaction(function () use ($recurringInvoice) {
            $tenantId = $recurringInvoice->tenant_id;

            // Generate invoice number
            $invoiceNo = $this->generateSalesInvoiceNo($tenantId);

            // Create sales invoice
            $salesInvoice = SalesInvoice::create([
                'tenant_id' => $tenantId,
                'invoice_no' => $invoiceNo,
                'customer_id' => $recurringInvoice->customer_id,
                'warehouse_id' => $recurringInvoice->warehouse_id,
                'date' => now()->format('Y-m-d'),
                'due_date' => now()->addDays(30)->format('Y-m-d'),
                'subtotal' => $recurringInvoice->total_amount,
                'tax_amount' => 0,
                'discount_amount' => 0,
                'total_amount' => $recurringInvoice->total_amount,
                'paid_amount' => 0,
                'due_amount' => $recurringInvoice->total_amount,
                'status' => 'pending',
                'notes' => $recurringInvoice->description,
                'recurring_invoice_id' => $recurringInvoice->id,
            ]);

            // Create invoice items
            foreach ($recurringInvoice->items as $item) {
                SalesInvoiceItem::create([
                    'tenant_id' => $tenantId,
                    'invoice_id' => $salesInvoice->id,
                    'product_id' => $item->product_id,
                    'description' => $item->description,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'discount' => $item->discount,
                    'unit_id' => $item->unit_id,
                    'total' => ($item->quantity * $item->unit_price) - $item->discount,
                ]);
            }

            // Update next invoice date
            $recurringInvoice->update([
                'next_invoice_date' => $recurringInvoice->calculateNextDate()->format('Y-m-d')
            ]);

            // Check if should deactivate
            if ($recurringInvoice->end_date && $recurringInvoice->next_invoice_date > $recurringInvoice->end_date) {
                $recurringInvoice->update(['is_active' => false]);
            }

            return $salesInvoice;
        });
    }

    /**
     * Generate all due recurring invoices.
     */
    public function generateAllDueInvoices()
    {
        $dueInvoices = RecurringInvoice::where('is_active', true)
            ->where('next_invoice_date', '<=', now()->format('Y-m-d'))
            ->where(function ($query) {
                $query->whereNull('end_date')
                      ->orWhere('next_invoice_date', '<=', DB::raw('end_date'));
            })
            ->get();

        $generated = [];
        foreach ($dueInvoices as $recurringInvoice) {
            $invoice = $this->generateInvoice($recurringInvoice);
            if ($invoice) {
                $generated[] = $invoice;
            }
        }

        return $generated;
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

    /**
     * Generate unique recurring invoice number.
     */
    private function generateInvoiceNo()
    {
        $prefix = 'RI-';
        $lastInvoice = RecurringInvoice::where('invoice_no', 'like', $prefix . '%')
            ->orderBy('invoice_no', 'desc')
            ->first();

        if ($lastInvoice) {
            $lastNumber = (int) str_replace($prefix, '', $lastInvoice->invoice_no);
            return $prefix . str_pad($lastNumber + 1, 5, '0', STR_PAD_LEFT);
        }

        return $prefix . '00001';
    }

    /**
     * Generate unique sales invoice number.
     */
    private function generateSalesInvoiceNo($tenantId)
    {
        $prefix = 'INV-';
        $lastInvoice = SalesInvoice::where('tenant_id', $tenantId)
            ->where('invoice_no', 'like', $prefix . '%')
            ->orderBy('invoice_no', 'desc')
            ->first();

        if ($lastInvoice) {
            $lastNumber = (int) str_replace($prefix, '', $lastInvoice->invoice_no);
            return $prefix . str_pad($lastNumber + 1, 5, '0', STR_PAD_LEFT);
        }

        return $prefix . '00001';
    }
}
