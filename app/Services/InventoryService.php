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
    public function adjustStock($productId, $warehouseId, $quantity, $type, $notes = null, $referenceId = null, $unitId = null, ?float $unitCost = null, bool $allowNegative = false): InventoryMovement
    {
        // Convert to base unit if unitId is provided
        $baseQuantity = (float) ($unitId ? $this->convertToBaseUnit($quantity, $unitId) : $quantity);

        return DB::transaction(function () use ($productId, $warehouseId, $baseQuantity, $type, $notes, $referenceId, $unitCost, $allowNegative) {
            $tenantId = TenantContext::optional();

            if (!$tenantId) {
                throw new \Exception('Tenant ID is required for stock adjustment');
            }

            // 1. Lock or create the (product_id, warehouse_id) inventory row
            $inventory = Inventory::withoutGlobalScopes()
                ->where('product_id', $productId)
                ->where('warehouse_id', $warehouseId)
                ->lockForUpdate()
                ->first();

            $product = Product::withoutGlobalScopes()->find($productId);

            if (!$inventory) {
                $initialCost = $unitCost !== null ? $unitCost : (float) ($product?->cost_price ?? 0);
                try {
                    $inventory = Inventory::withoutGlobalScopes()->create([
                        'tenant_id' => $tenantId,
                        'product_id' => $productId,
                        'warehouse_id' => $warehouseId,
                        'quantity' => 0,
                        'avg_cost' => round($initialCost, 4),
                    ]);
                } catch (\Illuminate\Database\QueryException $e) {
                    // Concurrent first-time insert won the race — re-read with lock
                }

                $inventory = Inventory::withoutGlobalScopes()
                    ->where('product_id', $productId)
                    ->where('warehouse_id', $warehouseId)
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            // 2. Resolve movement unit cost & update per-warehouse moving average on inward receipts
            $currentAvg = (float) $inventory->avg_cost;
            if ($currentAvg <= 0 && (float) $inventory->quantity > 0 && $product && (float) $product->cost_price > 0) {
                $currentAvg = (float) $product->cost_price;
            }
            $effectiveUnitCost = $unitCost !== null
                ? $unitCost
                : ($currentAvg > 0 ? $currentAvg : (float) ($product?->cost_price ?? 0));

            if ($baseQuantity > 0) {
                $oldQty = max(0.0, (float) $inventory->quantity);
                if ($unitCost !== null) {
                    $newTotalQty = $oldQty + $baseQuantity;
                    $newAvg = $newTotalQty > 0
                        ? (($oldQty * $currentAvg) + ($baseQuantity * $effectiveUnitCost)) / $newTotalQty
                        : $effectiveUnitCost;
                    $inventory->avg_cost = round($newAvg, 4);
                } elseif ($currentAvg <= 0 && $effectiveUnitCost > 0) {
                    $inventory->avg_cost = round($effectiveUnitCost, 4);
                }
            }

            $currentQty = (float) $inventory->quantity;
            $resultingQty = $currentQty + $baseQuantity;

            if (!$allowNegative && $baseQuantity < 0 && $resultingQty < -0.0001) {
                $productName = $product?->name ?? ('#' . $productId);
                throw new \RuntimeException(
                    ___('Insufficient stock for product:') . ' ' . $productName
                    . ' (Warehouse #' . $warehouseId
                    . ', ' . ___('Requested:') . ' ' . round(abs($baseQuantity), 3)
                    . ', ' . ___('Available:') . ' ' . round($currentQty, 3) . ')'
                );
            }

            $inventory->quantity = $resultingQty;
            $inventory->save();

            // 3. Keep products.cost_price synchronized as a reporting cache across warehouses
            if ($product && $baseQuantity > 0 && $unitCost !== null) {
                $totals = Inventory::withoutGlobalScopes()
                    ->where('product_id', $productId)
                    ->where('quantity', '>', 0)
                    ->get(['quantity', 'avg_cost']);

                $totalQty = (float) $totals->sum('quantity');
                if ($totalQty > 0) {
                    $totalVal = (float) $totals->sum(fn ($r) => (float) $r->quantity * (float) $r->avg_cost);
                    Product::withoutGlobalScopes()
                        ->where('id', $productId)
                        ->update(['cost_price' => round($totalVal / $totalQty, 2)]);
                }
            }

            // 4. Record the valued movement
            return InventoryMovement::create([
                'tenant_id' => $tenantId,
                'product_id' => $productId,
                'warehouse_id' => $warehouseId,
                'quantity' => $baseQuantity,
                'unit_cost' => round($effectiveUnitCost, 4),
                'value' => round($baseQuantity * $effectiveUnitCost, 3),
                'type' => $type,
                'reference_id' => $referenceId,
                'user_id' => Auth::id(),
                'notes' => $notes,
            ]);
        });
    }

    /**
     * Get the current per-warehouse moving average cost for a product.
     */
    public function getWarehouseAvgCost(int $productId, int $warehouseId): float
    {
        $inv = Inventory::withoutGlobalScopes()
            ->where('product_id', $productId)
            ->where('warehouse_id', $warehouseId)
            ->first();

        if ($inv && (float) $inv->avg_cost > 0) {
            return (float) $inv->avg_cost;
        }

        $product = Product::withoutGlobalScopes()->find($productId);

        return (float) ($product?->cost_price ?? 0);
    }

    /**
     * Lock the (product_id, warehouse_id) inventory row inside an active transaction
     * and return its current quantity.
     */
    public function getLockedStock(int $productId, int $warehouseId): float
    {
        $row = Inventory::withoutGlobalScopes()
            ->where('product_id', $productId)
            ->where('warehouse_id', $warehouseId)
            ->lockForUpdate()
            ->first();

        return (float) ($row?->quantity ?? 0);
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
            $available = $this->getLockedStock((int) $productId, (int) $fromWarehouseId);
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
                $currentStock = $this->getLockedStock((int) $data['product_id'], (int) $data['warehouse_id']);

                if ($currentStock < $baseQty) {
                    throw new \Exception(___('Insufficient stock for this adjustment. Available: ') . $currentStock);
                }
            }

            $movementType = in_array($data['movement_type'] ?? 'adjustment', ['adjustment', 'opening', 'damage', 'lost'], true)
                ? ($data['movement_type'] ?? 'adjustment')
                : 'adjustment';

            $movement = $this->adjustStock(
                $data['product_id'],
                $data['warehouse_id'],
                $qty,
                $movementType,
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
                    $data['notes'] ?? ___('Stock Adjustment'),
                    abs((float) $movement->value),
                    (int) $data['warehouse_id'],
                    $movementType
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
                $currentQty = $this->getLockedStock((int) $item['product_id'], $warehouseId);
                $difference = $item['physical_qty'] - $currentQty;

                if ($difference != 0) {
                    $movement = $this->adjustStock(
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
                            ___('Audit Adjustment - Physical count reconcile'),
                            abs((float) $movement->value),
                            $warehouseId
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
    protected function recordInventoryAdjustmentAccountingEntry(Product $product, float $signedBaseQty, string $date, string $reason, ?float $movementValue = null, ?int $warehouseId = null, string $movementType = 'adjustment'): void
    {
        $amount = $movementValue !== null ? $movementValue : abs($signedBaseQty) * (float) $product->cost_price;
        if ($amount <= 0) {
            return;
        }

        /** @var AccountingService $accounting */
        $accounting = app(AccountingService::class);
        /** @var AccountResolver $resolver */
        $resolver = app(AccountResolver::class);
        $tenantId = (int) $product->tenant_id;

        try {
            $inventoryAcc = $resolver->inventory($product, $warehouseId, $tenantId);
            if ($movementType === 'opening') {
                // Opening stock balances post against Equity (3100 Capital / Opening Equity), never P&L (5102)
                $adjustmentAcc = \App\Models\Account::withoutGlobalScopes()
                    ->where('tenant_id', $tenantId)
                    ->where('code', '3100')
                    ->first()
                    ?? $resolver->retainedEarnings($product, $warehouseId, $tenantId);
            } else {
                $adjustmentAcc = $resolver->inventoryAdjustment($product, $warehouseId, $tenantId);
            }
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
