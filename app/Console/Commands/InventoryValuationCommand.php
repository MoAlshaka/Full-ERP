<?php

namespace App\Console\Commands;

use App\Models\Inventory;
use App\Models\InventoryMovement;
use Illuminate\Console\Command;

class InventoryValuationCommand extends Command
{
    protected $signature = 'inventory:valuation {--tenant= : Optional specific tenant ID}';

    protected $description = 'Print per-product, per-warehouse quantity, avg_cost, valuation and movement ledger diff';

    public function handle(): int
    {
        $query = Inventory::withoutGlobalScopes()->with(['product', 'warehouse']);
        if ($tenantId = $this->option('tenant')) {
            $query->where('tenant_id', (int) $tenantId);
        }

        $rows = [];
        foreach ($query->get() as $inv) {
            $balanceValue = round((float) $inv->quantity * (float) $inv->avg_cost, 3);
            $ledgerValue = round((float) InventoryMovement::withoutGlobalScopes()
                ->where('product_id', $inv->product_id)
                ->where('warehouse_id', $inv->warehouse_id)
                ->sum('value'), 3);

            $rows[] = [
                $inv->tenant_id,
                $inv->product_id,
                $inv->warehouse_id,
                number_format((float) $inv->quantity, 3),
                number_format((float) $inv->avg_cost, 4),
                number_format($balanceValue, 3),
                number_format($balanceValue - $ledgerValue, 3),
            ];
        }

        $this->table(
            ['Tenant', 'Product', 'Warehouse', 'Qty', 'Avg Cost', 'Value', 'Ledger Diff'],
            $rows
        );

        return self::SUCCESS;
    }
}
