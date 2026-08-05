<?php

namespace App\Services;

use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StockTransferService
{
    public function __construct(
        protected InventoryService $inventoryService,
        protected PeriodLockService $periodLockService
    ) {}

    public function createTransfer(array $data, ?int $tenantId = null): StockTransfer
    {
        $tenantId = $tenantId ?? TenantContext::id();
        $this->periodLockService->assertOpen($data['date'] ?? null);

        return DB::transaction(function () use ($data, $tenantId) {
            $transfer = StockTransfer::create([
                'tenant_id' => $tenantId,
                'from_warehouse_id' => $data['from_warehouse_id'],
                'to_warehouse_id' => $data['to_warehouse_id'],
                'user_id' => Auth::id(),
                'date' => $data['date'],
                'notes' => $data['notes'] ?? null,
                'status' => 'completed',
            ]);

            foreach ($data['items'] as $item) {
                StockTransferItem::create([
                    'stock_transfer_id' => $transfer->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                ]);

                $this->inventoryService->transferStock(
                    $item['product_id'],
                    $data['from_warehouse_id'],
                    $data['to_warehouse_id'],
                    $item['quantity'],
                    $data['notes'] ?? null,
                    $transfer->id
                );
            }

            return $transfer->load(['fromWarehouse', 'toWarehouse', 'items.product']);
        });
    }
}
