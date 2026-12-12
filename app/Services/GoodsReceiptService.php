<?php

namespace App\Services;

use App\Models\GoodsReceiptNote;
use App\Models\GoodsReceiptNoteItem;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseOrder;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class GoodsReceiptService
{
    public function __construct(
        protected InventoryService $inventoryService,
        protected PurchaseService $purchaseService,
        protected DocumentNumberService $documentNumberService,
        protected PeriodLockService $periodLockService
    ) {}

    /**
     * Receive goods against a Purchase Order (GRN) with partial/full tracking.
     * Prevents over-receiving beyond PO ordered quantities.
     */
    public function receiveFromPurchaseOrder(PurchaseOrder $po, array $items, ?string $date = null, ?string $notes = null): GoodsReceiptNote
    {
        $date = $date ?? now()->format('Y-m-d');
        $this->periodLockService->assertOpen($date);

        if (in_array($po->status, ['cancelled', 'completed'], true)) {
            throw new \RuntimeException(___('Cannot receive goods for a cancelled or already completed Purchase Order.'));
        }

        return DB::transaction(function () use ($po, $items, $date, $notes) {
            $lockedPo = PurchaseOrder::with('items')->lockForUpdate()->findOrFail($po->id);

            $grn = GoodsReceiptNote::create([
                'tenant_id' => $lockedPo->tenant_id,
                'grn_no' => $this->documentNumberService->nextGoodsReceiptNote($lockedPo->tenant_id),
                'purchase_order_id' => $lockedPo->id,
                'supplier_id' => $lockedPo->supplier_id,
                'warehouse_id' => $lockedPo->warehouse_id,
                'date' => $date,
                'status' => 'received',
                'notes' => $notes,
                'created_by' => Auth::id(),
            ]);

            foreach ($items as $row) {
                $qty = (float) $row['received_quantity'];
                if ($qty <= 0) {
                    continue;
                }

                $poItem = $lockedPo->items->firstWhere('product_id', $row['product_id']);
                if (!$poItem) {
                    throw new \RuntimeException(___('Product does not belong to this Purchase Order.'));
                }

                $remaining = (float) $poItem->quantity - (float) $poItem->received_quantity;
                if ($qty > $remaining + 0.0001) {
                    throw new \RuntimeException(___('Received quantity exceeds remaining Purchase Order quantity.'));
                }

                $unitId = $row['unit_id'] ?? $poItem->unit_id;

                GoodsReceiptNoteItem::create([
                    'goods_receipt_note_id' => $grn->id,
                    'product_id' => $row['product_id'],
                    'unit_id' => $unitId,
                    'ordered_quantity' => $poItem->quantity,
                    'received_quantity' => $qty,
                    'unit_cost' => $row['unit_cost'] ?? $poItem->cost_price ?? 0,
                ]);

                // Add stock immediately upon physical receipt
                $this->inventoryService->adjustStock(
                    $row['product_id'],
                    $lockedPo->warehouse_id,
                    $qty,
                    'grn',
                    ___('Goods Receipt Note #') . $grn->grn_no . ' (PO #' . $lockedPo->reference_no . ')',
                    $grn->id,
                    $unitId
                );

                $poItem->increment('received_quantity', $qty);
            }

            // Update PO status accurately (partial vs completed)
            $lockedPo->load('items');
            $allReceived = $lockedPo->items->every(fn ($i) => (float) $i->received_quantity + 0.0001 >= (float) $i->quantity);
            $lockedPo->update([
                'status' => $allReceived ? 'completed' : 'partial',
            ]);

            return $grn->load(['items.product', 'purchaseOrder']);
        });
    }

    /**
     * 3-Way Match: Verify invoice quantities against GRN received quantities and create Purchase Invoice.
     */
    public function createInvoiceFromGrn(GoodsReceiptNote $grn, array $overrides = []): PurchaseInvoice
    {
        if ($grn->status !== 'received') {
            throw new \RuntimeException(___('Only received GRNs can be invoiced.'));
        }

        $grn->loadMissing('items');

        // 3-Way Match validation if custom invoice items are supplied
        if (!empty($overrides['items'])) {
            $grnQtyByProduct = $grn->items->groupBy('product_id')->map(fn ($rows) => (float) $rows->sum('received_quantity'));
            foreach ($overrides['items'] as $invItem) {
                $allowed = (float) ($grnQtyByProduct[$invItem['product_id']] ?? 0);
                if ((float) $invItem['quantity'] > $allowed + 0.0001) {
                    throw new \RuntimeException(___('3-Way Match failed: invoiced quantity exceeds GRN received quantity.'));
                }
            }
        }

        $items = $overrides['items'] ?? $grn->items->map(fn ($item) => [
            'product_id' => $item->product_id,
            'unit_id' => $item->unit_id,
            'quantity' => $item->received_quantity,
            'cost_price' => $item->unit_cost,
        ])->all();

        return DB::transaction(function () use ($grn, $items, $overrides) {
            $invoice = $this->purchaseService->createDraftInvoice([
                'supplier_id' => $grn->supplier_id,
                'warehouse_id' => $grn->warehouse_id,
                'date' => $overrides['date'] ?? now()->format('Y-m-d'),
                'payment_method' => $overrides['payment_method'] ?? 'credit',
                'paid_amount' => $overrides['paid_amount'] ?? 0,
                'discount_amount' => $overrides['discount_amount'] ?? 0,
                'tax_amount' => $overrides['tax_amount'] ?? 0,
                'notes' => ___('3-Way Matched from GRN #') . $grn->grn_no,
                'items' => $items,
            ], $grn->tenant_id);

            $invoice->update([
                'purchase_order_id' => $grn->purchase_order_id,
                'goods_receipt_note_id' => $grn->id,
            ]);

            $grn->update(['status' => 'invoiced']);

            return $invoice->fresh(['items.product', 'supplier']);
        });
    }
}
