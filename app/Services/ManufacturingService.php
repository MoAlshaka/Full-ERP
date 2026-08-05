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
        protected PeriodLockService $periodLockService
    ) {}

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
            $bom = BOM::where('product_id', $order->product_id)->first();
            if (!$bom) throw new \Exception(___('No BOM found for this product.'));

            $totalMaterialCost = 0;

            foreach ($bom->items as $item) {
                // Quantity required = (Unit Qty * Order Qty) / (1 - waste%)
                // Example: requirement 1 unit, waste 10% -> need 1 / 0.9 = 1.11 units
                $requiredQty = ($item->quantity * $order->quantity) / (1 - ($item->waste_percentage / 100));
                
                // Deduct stock using InventoryService
                $this->inventoryService->adjustStock(
                    $item->product_id,
                    $order->warehouse_id,
                    -$requiredQty,
                    'manufacturing_out',
                    ___('Raw materials for Production Order #') . $order->order_no,
                    $order->id
                );
                
                // Calculate cost impact
                $totalMaterialCost += ($item->product->cost_price * $requiredQty);
            }

            // Add finished good stock using InventoryService
            $this->inventoryService->adjustStock(
                $order->product_id,
                $order->warehouse_id,
                $order->quantity,
                'manufacturing_in',
                ___('Finished goods from Production Order #') . $order->order_no,
                $order->id
            );

            // Update order status and cost
            $totalLaborCost = $order->quantity * $order->labor_cost_per_unit;
            $order->update([
                'status' => 'completed',
                'total_cost' => $totalMaterialCost + $totalLaborCost
            ]);

            // Notify Tenant about production completion
            notifyTenant(
                $order->tenant_id,
                ___('Production Order Completed'),
                ___('Production of ') . $order->quantity . ' ' . $order->product->name . ___(' has been finished successfully.'),
                route('tenant.mrp.production.index'),
                'success'
            );

            return $order;
        });
    }
}
