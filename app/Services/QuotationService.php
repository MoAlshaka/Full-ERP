<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Quotation;
use App\Models\SalesInvoice;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;

class QuotationService
{
    public function __construct(
        protected DocumentNumberService $documentNumberService,
        protected SalesService $salesService
    ) {}

    public function nextReferenceNumber(?int $tenantId = null): string
    {
        $tenantId = $tenantId ?? TenantContext::id();

        return $this->documentNumberService->nextQuotation($tenantId);
    }

    public function createQuotation(array $data, ?int $tenantId = null): Quotation
    {
        $tenantId = $tenantId ?? TenantContext::id();
        $productIds = collect($data['items'])->pluck('product_id')->unique()->all();
        $products = Product::whereIn('id', $productIds)->get()->keyBy('id');

        return DB::transaction(function () use ($data, $tenantId, $products) {
            $subtotal = collect($data['items'])->sum(fn ($item) => $item['quantity'] * $item['unit_price']);
            $discount = (float) ($data['discount'] ?? 0);
            $tax = (float) ($data['tax_amount'] ?? 0);
            $total = $subtotal - $discount + $tax;

            $quotation = Quotation::create([
                'tenant_id' => $tenantId,
                'reference_number' => $data['reference_number'] ?? $this->nextReferenceNumber($tenantId),
                'customer_id' => $data['customer_id'],
                'date' => $data['date'],
                'valid_until' => $data['valid_until'] ?? null,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax_amount' => $tax,
                'total_amount' => $total,
                'notes' => $data['notes'] ?? null,
                'status' => 'draft',
            ]);

            foreach ($data['items'] as $item) {
                $product = $products->get($item['product_id']);
                $itemTotal = $item['quantity'] * $item['unit_price'];

                $quotation->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_id' => $item['unit_id'] ?? $product->unit_id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total' => $itemTotal,
                ]);
            }

            return $quotation->load(['customer', 'items.product']);
        });
    }

    /**
     * Convert an accepted/sent quotation into a draft sales invoice.
     */
    public function convertToInvoice(Quotation $quotation, array $options): SalesInvoice
    {
        if (!in_array($quotation->status, ['sent', 'accepted'], true)) {
            throw new \RuntimeException(___('Only sent or accepted quotations can be converted.'));
        }

        if ($quotation->status === 'converted' || $quotation->salesInvoice()->exists()) {
            throw new \RuntimeException(___('This quotation has already been converted.'));
        }

        if ($quotation->valid_until && now()->startOfDay()->gt($quotation->valid_until)) {
            throw new \RuntimeException(___('Cannot convert an expired quotation.'));
        }

        $quotation->loadMissing('items.product');

        if ($quotation->items->isEmpty()) {
            throw new \RuntimeException(___('Quotation has no items to convert.'));
        }

        $tenantId = $quotation->tenant_id;

        return DB::transaction(function () use ($quotation, $options, $tenantId) {
            $items = $quotation->items->map(fn ($item) => [
                'product_id' => $item->product_id,
                'unit_id' => $item->unit_id ?? $item->product?->unit_id,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
            ])->all();

            $invoice = $this->salesService->createDraftInvoice([
                'customer_id' => $quotation->customer_id,
                'warehouse_id' => $options['warehouse_id'],
                'payment_method' => $options['payment_method'],
                'paid_amount' => $options['paid_amount'] ?? 0,
                'discount_amount' => $quotation->discount,
                'tax_amount' => $quotation->tax_amount,
                'date' => $options['date'] ?? now()->format('Y-m-d'),
                'notes' => $quotation->notes,
                'quotation_id' => $quotation->id,
                'items' => $items,
            ], $tenantId);

            $quotation->update(['status' => 'converted']);

            return $invoice->fresh(['items.product', 'customer', 'quotation']);
        });
    }
}
