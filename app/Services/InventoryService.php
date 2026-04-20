<?php

namespace App\Services;

use App\Models\Inventory;
use App\Models\InventoryMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class InventoryService
{
    /**
     * Adjust stock for a product in a warehouse.
     * 
     * @param int $productId
     * @param int $warehouseId
     * @param float $quantity The change amount (positive for in, negative for out)
     * @param string $type opening, adjustment, sales, purchase, transfer
     * @param string|null $notes
     * @param int|null $referenceId
     * @return void
     */
    public function adjustStock($productId, $warehouseId, $quantity, $type, $notes = null, $referenceId = null)
    {
        DB::transaction(function () use ($productId, $warehouseId, $quantity, $type, $notes, $referenceId) {
            $tenantId = Auth::guard('admin')->check() ? Auth::guard('admin')->user()->tenant_id : Auth::user()->tenant_id;

            // 1. Record the movement
            InventoryMovement::create([
                'tenant_id' => $tenantId,
                'product_id' => $productId,
                'warehouse_id' => $warehouseId,
                'quantity' => $quantity,
                'type' => $type,
                'reference_id' => $referenceId,
                'user_id' => Auth::id(),
                'notes' => $notes
            ]);

            // 2. Update the balance in inventories table
            $inventory = Inventory::where('product_id', $productId)
                ->where('warehouse_id', $warehouseId)
                ->first();

            if ($inventory) {
                $inventory->quantity += $quantity;
                $inventory->save();
            } else {
                Inventory::create([
                    'tenant_id' => $tenantId,
                    'product_id' => $productId,
                    'warehouse_id' => $warehouseId,
                    'quantity' => $quantity
                ]);
            }
        });
    }

    /**
     * Get current balance of a product across all warehouses or a specific one.
     */
    public function getStock($productId, $warehouseId = null)
    {
        $query = Inventory::where('product_id', $productId);
        
        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
            return $query->sum('quantity');
        }

        return $query->sum('quantity');
    }

    /**
     * Transfer stock between warehouses.
     */
    public function transferStock($productId, $fromWarehouseId, $toWarehouseId, $quantity, $notes = null, $referenceId = null)
    {
        DB::transaction(function () use ($productId, $fromWarehouseId, $toWarehouseId, $quantity, $notes, $referenceId) {
            // 1. Move OUT from source warehouse
            $this->adjustStock($productId, $fromWarehouseId, -$quantity, 'transfer', ___('Transfer Out:') . ' ' . $notes, $referenceId);
            
            // 2. Move IN to destination warehouse
            $this->adjustStock($productId, $toWarehouseId, $quantity, 'transfer', ___('Transfer In:') . ' ' . $notes, $referenceId);
        });
    }
}
