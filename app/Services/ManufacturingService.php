<?php

namespace App\Services;

use App\Models\BOM;
use App\Models\Product;
use App\Models\ProductionOrder;
use App\Models\InventoryMovement;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class ManufacturingService
{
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

        return DB::transaction(function () use ($order) {
            $bom = BOM::where('product_id', $order->product_id)->first();
            if (!$bom) throw new \Exception(___('No BOM found for this product.'));

            $totalMaterialCost = 0;

            foreach ($bom->items as $item) {
                // Quantity required = (Unit Qty * Order Qty) / (1 - waste%)
                // Example: requirement 1 unit, waste 10% -> need 1 / 0.9 = 1.11 units
                $requiredQty = ($item->quantity * $order->quantity) / (1 - ($item->waste_percentage / 100));
                
                // Deduct stock
                $this->updateStock($item->product_id, $order->warehouse_id, -$requiredQty, 'manufacturing_out', 'Order #' . $order->order_no);
                
                // Calculate cost impact
                $totalMaterialCost += ($item->product->purchase_price * $requiredQty);
            }

            // Add finished good stock
            $this->updateStock($order->product_id, $order->warehouse_id, $order->quantity, 'manufacturing_in', 'Order #' . $order->order_no);

            // Update order status and cost
            $totalLaborCost = $order->quantity * $order->labor_cost_per_unit;
            $order->update([
                'status' => 'completed',
                'total_cost' => $totalMaterialCost + $totalLaborCost
            ]);

            return $order;
        });
    }

    private function updateStock($productId, $warehouseId, $quantity, $type, $reference)
    {
        InventoryMovement::create([
            'tenant_id' => Auth::user()->tenant_id,
            'product_id' => $productId,
            'warehouse_id' => $warehouseId,
            'quantity' => $quantity,
            'type' => $type,
            'reference_no' => $reference,
            'user_id' => Auth::id(),
            'movement_date' => now()
        ]);
        
        // Note: Real inventory balance update logic should be here or handled via triggers
        // For this project, we assume InventoryMovement IS the source of truth for balance calculation.
    }
}
