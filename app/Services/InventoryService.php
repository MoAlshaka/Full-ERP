<?php

namespace App\Services;

use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\Unit;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    public function __construct(
        protected PeriodLockService $periodLockService
    ) {}

    /**
     * Convert quantity to base unit using unit's operator and value.
     */
    public function convertToBaseUnit($quantity, $unitId)
    {
        $unit = Unit::find($unitId);
        if (!$unit || !$unit->base_unit_id) {
            return $quantity;
        }

        if ($unit->operator == '*') {
            return $quantity * $unit->operator_value;
        } elseif ($unit->operator == '/') {
            return $quantity / $unit->operator_value;
        }

        return $quantity;
    }

    /**
     * Adjust stock for a product in a warehouse.
     *
     * @param int $productId
     * @param int $warehouseId
     * @param float $quantity The change amount (positive for in, negative for out)
     * @param string $type opening, adjustment, sales, purchase, transfer
     * @param string|null $notes
     * @param int|null $referenceId
     * @param int|null $unitId
     * @return void
     */
    public function adjustStock($productId, $warehouseId, $quantity, $type, $notes = null, $referenceId = null, $unitId = null)
    {
        // Convert to base unit if unitId is provided
        $baseQuantity = $unitId ? $this->convertToBaseUnit($quantity, $unitId) : $quantity;

        DB::transaction(function () use ($productId, $warehouseId, $quantity, $baseQuantity, $type, $notes, $referenceId) {
            $tenantId = TenantContext::optional();

            if (!$tenantId) {
                throw new \Exception('Tenant ID is required for stock adjustment');
            }

            // 1. Record the movement (using original quantity for history, but baseQuantity for stock)
            InventoryMovement::create([
                'tenant_id' => $tenantId,
                'product_id' => $productId,
                'warehouse_id' => $warehouseId,
                'quantity' => $baseQuantity, // We store base unit quantity in movement records for consistency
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
                $inventory->quantity += $baseQuantity;
                $inventory->save();
            } else {
                Inventory::create([
                    'tenant_id' => $tenantId,
                    'product_id' => $productId,
                    'warehouse_id' => $warehouseId,
                    'quantity' => $baseQuantity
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
     * Get total stock of a product across all warehouses.
     * This is an alias for getStock without warehouse parameter.
     */
    public function getProductTotalStock($productId)
    {
        return $this->getStock($productId);
    }

    /**
     * Transfer stock between warehouses.
     */
    public function transferStock($productId, $fromWarehouseId, $toWarehouseId, $quantity, $notes = null, $referenceId = null)
    {
        DB::transaction(function () use ($productId, $fromWarehouseId, $toWarehouseId, $quantity, $notes, $referenceId) {
            $available = $this->getStock($productId, $fromWarehouseId);
            if ($available < $quantity) {
                throw new \Exception(___('Insufficient stock in source warehouse. Available: ') . $available);
            }

            // 1. Move OUT from source warehouse
            $this->adjustStock($productId, $fromWarehouseId, -$quantity, 'transfer', ___('Transfer Out:') . ' ' . $notes, $referenceId);

            // 2. Move IN to destination warehouse
            $this->adjustStock($productId, $toWarehouseId, $quantity, 'transfer', ___('Transfer In:') . ' ' . $notes, $referenceId);
        });
    }

    /**
     * Create a stock adjustment with validation, GL entry, and tenant notification.
     */
    public function createAdjustment(array $data): void
    {
        $date = $data['date'] ?? now()->format('Y-m-d');
        $this->periodLockService->assertOpen($date);

        $qty = $data['adjustment_type'] === 'subtract' ? -abs($data['quantity']) : abs($data['quantity']);
        $baseQty = !empty($data['unit_id'])
            ? $this->convertToBaseUnit(abs($qty), $data['unit_id'])
            : abs($qty);
        $signedBaseQty = $qty < 0 ? -$baseQty : $baseQty;

        DB::transaction(function () use ($data, $qty, $baseQty, $signedBaseQty, $date) {
            if ($qty < 0) {
                $currentStock = $this->getStock($data['product_id'], $data['warehouse_id']);

                if ($currentStock < $baseQty) {
                    throw new \Exception(___('Insufficient stock for this adjustment. Available: ') . $currentStock);
                }
            }

            $this->adjustStock(
                $data['product_id'],
                $data['warehouse_id'],
                $qty,
                'adjustment',
                $data['notes'] ?? null,
                null,
                $data['unit_id'] ?? null
            );

            $product = Product::find($data['product_id']);
            if ($product) {
                $this->recordInventoryAdjustmentAccountingEntry(
                    $product,
                    $signedBaseQty,
                    $date,
                    $data['notes'] ?? ___('Stock Adjustment')
                );

                notifyTenant(
                    TenantContext::id(),
                    ___('Stock Adjustment'),
                    ___('Stock for product ') . $product->name . ___(' has been adjusted (') . ($qty > 0 ? '+' : '') . $qty . ___(').'),
                    route('tenant.inventory.index'),
                    'warning'
                );
            }
        });
    }

    /**
     * Reconcile physical inventory counts against system stock atomically with GL posting.
     */
    public function reconcileAudit(int $warehouseId, array $auditRows): int
    {
        $date = now()->format('Y-m-d');
        $this->periodLockService->assertOpen($date);

        return DB::transaction(function () use ($warehouseId, $auditRows, $date) {
            $adjustments = 0;

            foreach ($auditRows as $item) {
                $currentQty = $this->getStock($item['product_id'], $warehouseId);
                $difference = $item['physical_qty'] - $currentQty;

                if ($difference != 0) {
                    $this->adjustStock(
                        $item['product_id'],
                        $warehouseId,
                        $difference,
                        'adjustment',
                        ___('Audit Adjustment - Physical count reconcile')
                    );

                    $product = Product::find($item['product_id']);
                    if ($product) {
                        $this->recordInventoryAdjustmentAccountingEntry(
                            $product,
                            (float) $difference,
                            $date,
                            ___('Audit Adjustment - Physical count reconcile')
                        );
                    }

                    $adjustments++;
                }
            }

            return $adjustments;
        });
    }

    /**
     * Post balanced GL entry for inventory gain/loss adjustments.
     */
    protected function recordInventoryAdjustmentAccountingEntry(Product $product, float $signedBaseQty, string $date, string $reason): void
    {
        $amount = abs($signedBaseQty) * (float) $product->cost_price;
        if ($amount <= 0) {
            return;
        }

        /** @var AccountingService $accounting */
        $accounting = app(AccountingService::class);
        /** @var AccountResolver $resolver */
        $resolver = app(AccountResolver::class);
        $tenantId = (int) $product->tenant_id;

        try {
            $inventoryAcc = $resolver->inventory($product, null, $tenantId);
            $adjustmentAcc = $resolver->inventoryAdjustment($product, null, $tenantId);
        } catch (\App\Exceptions\MissingAccountMappingException $e) {
            if (\App\Models\AccountMapping::withoutGlobalScopes()->where('tenant_id', $tenantId)->exists()) {
                throw $e;
            }
            return;
        }

        $description = $reason . ' - ' . $product->name;

        if ($signedBaseQty > 0) {
            // Inventory Gain: Dr Inventory (1104) / Cr Inventory Adjustment (5102)
            $items = [
                ['account_id' => $inventoryAcc->id, 'debit' => $amount, 'credit' => 0, 'description' => $description],
                ['account_id' => $adjustmentAcc->id, 'debit' => 0, 'credit' => $amount, 'description' => $description],
            ];
        } else {
            // Inventory Loss/Shrinkage: Dr Inventory Adjustment (5102) / Cr Inventory (1104)
            $items = [
                ['account_id' => $adjustmentAcc->id, 'debit' => $amount, 'credit' => 0, 'description' => $description],
                ['account_id' => $inventoryAcc->id, 'debit' => 0, 'credit' => $amount, 'description' => $description],
            ];
        }

        $accounting->createEntry(
            $date,
            $description,
            $items,
            'ADJ-' . $product->id . '-' . now()->format('YmdHis'),
            'auto'
        );
    }
}
