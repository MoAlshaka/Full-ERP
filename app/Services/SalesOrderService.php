<?php

namespace App\Services;

use App\Models\DeliveryNote;
use App\Models\DeliveryNoteItem;
use App\Models\Quotation;
use App\Models\SalesInvoice;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SalesOrderService
{
    public function __construct(
        protected InventoryService $inventoryService,
        protected SalesService $salesService,
        protected DocumentNumberService $documentNumberService,
        protected PeriodLockService $periodLockService
    ) {}

    /**
     * Create a new Sales Order.
     */
    public function createOrder(array $data, ?int $tenantId = null): SalesOrder
    {
        $tenantId = $tenantId ?? TenantContext::id();
        $date = $data['date'] ?? now()->format('Y-m-d');
        $this->periodLockService->assertOpen($date);

        $subtotal = collect($data['items'])->sum(fn ($i) => (float) $i['quantity'] * (float) $i['unit_price']);
        $discount = (float) ($data['discount_amount'] ?? 0);
        $tax = (float) ($data['tax_amount'] ?? 0);
        $total = max(0, $subtotal - $discount + $tax);

        return DB::transaction(function () use ($data, $tenantId, $date, $subtotal, $discount, $tax, $total) {
            $order = SalesOrder::create([
                'tenant_id' => $tenantId,
                'order_no' => $data['order_no'] ?? $this->documentNumberService->nextSalesOrder($tenantId),
                'customer_id' => $data['customer_id'],
                'warehouse_id' => $data['warehouse_id'],
                'quotation_id' => $data['quotation_id'] ?? null,
                'delegate_id' => $data['delegate_id'] ?? null,
                'date' => $date,
                'expected_delivery_date' => $data['expected_delivery_date'] ?? null,
                'status' => $data['status'] ?? 'confirmed',
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'tax_amount' => $tax,
                'total_amount' => $total,
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            foreach ($data['items'] as $item) {
                SalesOrderItem::create([
                    'sales_order_id' => $order->id,
                    'product_id' => $item['product_id'],
                    'unit_id' => $item['unit_id'] ?? null,
                    'quantity' => $item['quantity'],
                    'delivered_quantity' => 0,
                    'unit_price' => $item['unit_price'],
                    'subtotal' => (float) $item['quantity'] * (float) $item['unit_price'],
                ]);
            }

            return $order->load(['items.product', 'customer', 'warehouse']);
        });
    }

    /**
     * Convert an accepted/open Quotation into a Sales Order.
     */
    public function createFromQuotation(Quotation $quotation, int $warehouseId): SalesOrder
    {
        if ($quotation->status === 'converted') {
            throw new \RuntimeException(___('This quotation has already been converted.'));
        }

        if ($quotation->valid_until && now()->gt($quotation->valid_until)) {
            throw new \RuntimeException(___('Cannot convert an expired quotation.'));
        }

        $quotation->loadMissing('items');

        return DB::transaction(function () use ($quotation, $warehouseId) {
            $order = $this->createOrder([
                'customer_id' => $quotation->customer_id,
                'warehouse_id' => $warehouseId,
                'quotation_id' => $quotation->id,
                'date' => now()->format('Y-m-d'),
                'discount_amount' => $quotation->discount_amount ?? 0,
                'tax_amount' => $quotation->tax_amount ?? 0,
                'notes' => $quotation->notes,
                'items' => $quotation->items->map(fn ($item) => [
                    'product_id' => $item->product_id,
                    'unit_id' => $item->unit_id,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                ])->all(),
            ], $quotation->tenant_id);

            $quotation->update(['status' => 'converted']);

            return $order;
        });
    }

    /**
     * Dispatch a Delivery Note against a Sales Order (physical goods issue).
     * Supports partial or full deliveries and updates Sales Order status.
     */
    public function dispatchDeliveryNote(SalesOrder $order, array $items, ?string $date = null, ?string $notes = null): DeliveryNote
    {
        $date = $date ?? now()->format('Y-m-d');
        $this->periodLockService->assertOpen($date);

        if (in_array($order->status, ['cancelled', 'delivered', 'invoiced'], true)) {
            throw new \RuntimeException(___('Cannot dispatch goods for a cancelled or already fulfilled Sales Order.'));
        }

        return DB::transaction(function () use ($order, $items, $date, $notes) {
            $lockedOrder = SalesOrder::with('items')->lockForUpdate()->findOrFail($order->id);

            $deliveryNote = DeliveryNote::create([
                'tenant_id' => $lockedOrder->tenant_id,
                'delivery_no' => $this->documentNumberService->nextDeliveryNote($lockedOrder->tenant_id),
                'sales_order_id' => $lockedOrder->id,
                'customer_id' => $lockedOrder->customer_id,
                'warehouse_id' => $lockedOrder->warehouse_id,
                'date' => $date,
                'status' => 'dispatched',
                'notes' => $notes,
                'created_by' => Auth::id(),
            ]);

            foreach ($items as $row) {
                $qty = (float) $row['quantity'];
                if ($qty <= 0) {
                    continue;
                }

                $orderItem = $lockedOrder->items->firstWhere('product_id', $row['product_id']);
                if (!$orderItem) {
                    throw new \RuntimeException(___('Product does not belong to this Sales Order.'));
                }

                $remaining = (float) $orderItem->quantity - (float) $orderItem->delivered_quantity;
                if ($qty > $remaining + 0.0001) {
                    throw new \RuntimeException(___('Delivery quantity exceeds remaining Sales Order quantity.'));
                }

                $unitId = $row['unit_id'] ?? $orderItem->unit_id;
                $baseQty = $unitId ? $this->inventoryService->convertToBaseUnit($qty, $unitId) : $qty;
                $available = $this->inventoryService->getStock($row['product_id'], $lockedOrder->warehouse_id);
                if ($available < $baseQty) {
                    throw new \RuntimeException(___('Insufficient stock for Delivery Note. Available: ') . $available);
                }

                DeliveryNoteItem::create([
                    'delivery_note_id' => $deliveryNote->id,
                    'product_id' => $row['product_id'],
                    'unit_id' => $unitId,
                    'quantity' => $qty,
                ]);

                $this->inventoryService->adjustStock(
                    $row['product_id'],
                    $lockedOrder->warehouse_id,
                    -$qty,
                    'delivery',
                    ___('Delivery Note #') . $deliveryNote->delivery_no . ' (SO #' . $lockedOrder->order_no . ')',
                    $deliveryNote->id,
                    $unitId
                );

                $orderItem->increment('delivered_quantity', $qty);
            }

            // Re-evaluate Sales Order delivery status
            $lockedOrder->load('items');
            $allDelivered = $lockedOrder->items->every(fn ($i) => (float) $i->delivered_quantity + 0.0001 >= (float) $i->quantity);
            $lockedOrder->update([
                'status' => $allDelivered ? 'delivered' : 'partial_delivered',
            ]);

            return $deliveryNote->load(['items.product', 'salesOrder']);
        });
    }

    /**
     * Convert a Sales Order into a Draft Sales Invoice linked by sales_order_id.
     */
    public function convertToInvoice(SalesOrder $order, string $paymentMethod = 'credit', float $paidAmount = 0): SalesInvoice
    {
        if ($order->status === 'cancelled') {
            throw new \RuntimeException(___('Cannot invoice a cancelled Sales Order.'));
        }

        $order->loadMissing('items');

        return DB::transaction(function () use ($order, $paymentMethod, $paidAmount) {
            $invoice = $this->salesService->createDraftInvoice([
                'customer_id' => $order->customer_id,
                'warehouse_id' => $order->warehouse_id,
                'quotation_id' => $order->quotation_id,
                'delegate_id' => $order->delegate_id,
                'date' => now()->format('Y-m-d'),
                'payment_method' => $paymentMethod,
                'paid_amount' => $paidAmount,
                'discount_amount' => $order->discount_amount,
                'tax_amount' => $order->tax_amount,
                'notes' => ___('Converted from Sales Order #') . $order->order_no,
                'items' => $order->items->map(fn ($item) => [
                    'product_id' => $item->product_id,
                    'unit_id' => $item->unit_id,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                ])->all(),
            ], $order->tenant_id);

            $invoice->update(['sales_order_id' => $order->id]);
            $order->update(['status' => 'invoiced']);

            return $invoice->fresh(['items.product', 'customer']);
        });
    }
}
