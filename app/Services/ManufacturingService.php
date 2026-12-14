<?php

namespace App\Services;

use App\Models\BOM;
use App\Models\BOMItem;
use App\Models\Product;
use App\Models\ProductionOrder;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;

class ManufacturingService
{
    public function __construct(
        protected InventoryService $inventoryService,
        protected DocumentNumberService $documentNumberService,
        protected PeriodLockService $periodLockService,
        protected ?AccountingService $accountingService = null
    ) {
        $this->accountingService = $accountingService ?? app(AccountingService::class);
    }

    /**
     * Create a bill of materials with items.
     */
    public function createBom(array $data, ?int $tenantId = null): BOM
    {
        $tenantId = $tenantId ?? TenantContext::id();

        return DB::transaction(function () use ($data, $tenantId) {
            $bom = BOM::create([
                'tenant_id' => $tenantId,
                'product_id' => $data['product_id'],
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['items'] as $item) {
                BOMItem::create([
                    'bom_id' => $bom->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'waste_percentage' => $item['waste_percentage'] ?? 0,
                ]);
            }

            return $bom->load(['product', 'items.product']);
        });
    }

    /**
     * Create a production order.
     */
    public function createProductionOrder(array $data, ?int $tenantId = null): ProductionOrder
    {
        $tenantId = $tenantId ?? TenantContext::id();

        return ProductionOrder::create([
            'tenant_id' => $tenantId,
            'order_no' => $data['order_no'] ?? $this->documentNumberService->nextProductionOrder($tenantId),
            'product_id' => $data['product_id'],
            'warehouse_id' => $data['warehouse_id'],
            'quantity' => $data['quantity'],
            'labor_cost_per_unit' => $data['labor_cost_per_unit'],
            'status' => 'pending',
        ]);
    }

    /**
     * Complete a production order:
     * 1. Check raw materials.
     * 2. Deduct raw materials (with waste).
     * 3. Add finished good.
     * 4. Record movements.
     */
    public function completeOrder(ProductionOrder $order)
    {
        if ($order->status == 'completed') return false;

        $this->periodLockService->assertOpen(now()->format('Y-m-d'));

        return DB::transaction(function () use ($order) {
            $lockedOrder = ProductionOrder::lockForUpdate()->findOrFail($order->id);
            if ($lockedOrder->status === 'completed') {
                return false;
            }

            $bom = BOM::with('items.product')->where('product_id', $lockedOrder->product_id)->first();
            if (!$bom) {
                throw new \Exception(___('No BOM found for this product.'));
            }

            $totalMaterialCost = 0.0;

            foreach ($bom->items as $item) {
                $wasteFactor = 1 - ((float) $item->waste_percentage / 100);
                if ($wasteFactor <= 0) {
                    throw new \Exception(___('Invalid waste percentage (must be less than 100%).'));
                }

                // Quantity required = (Unit Qty * Order Qty) / (1 - waste%)
                $requiredQty = ($item->quantity * $lockedOrder->quantity) / $wasteFactor;

                // Deduct raw material stock using InventoryService
                $this->inventoryService->adjustStock(
                    $item->product_id,
                    $lockedOrder->warehouse_id,
                    -$requiredQty,
                    'manufacturing_out',
                    ___('Raw materials for Production Order #') . $lockedOrder->order_no,
                    $lockedOrder->id
                );

                // Calculate material cost impact
                $totalMaterialCost += ((float) ($item->product?->cost_price ?? 0) * $requiredQty);
            }

            $totalLaborCost = (float) $lockedOrder->quantity * (float) $lockedOrder->labor_cost_per_unit;
            $totalProductionCost = $totalMaterialCost + $totalLaborCost;

            // Update finished good Weighted Average Cost (WAC) before adding stock
            $finishedProduct = Product::lockForUpdate()->find($lockedOrder->product_id);
            if ($finishedProduct && (float) $lockedOrder->quantity > 0) {
                $existingQty = max(0, (float) $this->inventoryService->getStock($finishedProduct->id, $lockedOrder->warehouse_id));
                $oldCost = (float) $finishedProduct->cost_price;
                $unitManufacturedCost = $totalProductionCost / (float) $lockedOrder->quantity;
                $newTotalQty = $existingQty + (float) $lockedOrder->quantity;
                $newWac = $newTotalQty > 0
                    ? (($existingQty * $oldCost) + ((float) $lockedOrder->quantity * $unitManufacturedCost)) / $newTotalQty
                    : $unitManufacturedCost;

                $finishedProduct->update(['cost_price' => round($newWac, 3)]);
            }

            // Add finished good stock using InventoryService
            $this->inventoryService->adjustStock(
                $lockedOrder->product_id,
                $lockedOrder->warehouse_id,
                $lockedOrder->quantity,
                'manufacturing_in',
                ___('Finished goods from Production Order #') . $lockedOrder->order_no,
                $lockedOrder->id
            );

            // Update order status and total cost
            $lockedOrder->update([
                'status' => 'completed',
                'total_cost' => $totalProductionCost,
            ]);

            // Record Manufacturing GL Entry (Capitalize Finished Goods vs Raw Materials + Labor)
            $this->recordManufacturingAccountingEntry($lockedOrder, $totalMaterialCost, $totalLaborCost);

            // Notify Tenant about production completion
            notifyTenant(
                $lockedOrder->tenant_id,
                ___('Production Order Completed'),
                ___('Production of ') . $lockedOrder->quantity . ' ' . ($lockedOrder->product?->name ?? '') . ___(' has been finished successfully.'),
                route('tenant.mrp.production.index'),
                'success'
            );

            return $lockedOrder;
        });
    }

    /**
     * Record GL entry for completed production order (Dr Finished Goods Inventory / Cr Raw Materials Inventory & Labor).
     */
    protected function recordManufacturingAccountingEntry(ProductionOrder $order, float $materialCost, float $laborCost): void
    {
        $totalCost = $materialCost + $laborCost;
        if ($totalCost <= 0 || !$this->accountingService) {
            return;
        }

        /** @var AccountResolver $resolver */
        $resolver = app(AccountResolver::class);
        $tenantId = (int) $order->tenant_id;
        $warehouseId = $order->warehouse_id ? (int) $order->warehouse_id : null;

        try {
            $inventoryAcc = $resolver->inventory($order->product, $warehouseId, $tenantId);
        } catch (\App\Exceptions\MissingAccountMappingException $e) {
            if (\App\Models\AccountMapping::withoutGlobalScopes()->where('tenant_id', $tenantId)->exists()) {
                throw $e;
            }
            return;
        }

        $items = [
            [
                'account_id' => $inventoryAcc->id,
                'debit' => $totalCost,
                'credit' => 0,
                'description' => ___('Finished goods capitalized for Production Order #') . $order->order_no,
            ],
        ];

        if ($materialCost > 0) {
            $items[] = [
                'account_id' => $inventoryAcc->id,
                'debit' => 0,
                'credit' => $materialCost,
                'description' => ___('Raw materials consumed for Production Order #') . $order->order_no,
            ];
        }

        if ($laborCost > 0) {
            try {
                $laborCreditAcc = $resolver->laborAbsorption($order->product, $warehouseId, $tenantId);
            } catch (\App\Exceptions\MissingAccountMappingException $e) {
                if (\App\Models\AccountMapping::withoutGlobalScopes()->where('tenant_id', $tenantId)->exists()) {
                    throw $e;
                }
                return;
            }

            $items[] = [
                'account_id' => $laborCreditAcc->id,
                'debit' => 0,
                'credit' => $laborCost,
                'description' => ___('Direct labor absorbed for Production Order #') . $order->order_no,
            ];
        }

        $this->accountingService->createEntry(
            now()->format('Y-m-d'),
            ___('Production Order #') . $order->order_no,
            $items,
            $order->order_no,
            'auto'
        );
    }
}
