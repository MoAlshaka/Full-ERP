<?php

namespace App\Console\Commands;

use App\Models\Inventory;
use App\Models\JournalItem;
use App\Models\Tenant;
use App\Services\AccountResolver;
use Illuminate\Console\Command;

class ReconcileInventoryCommand extends Command
{
    protected $signature = 'inventory:reconcile {--tenant= : Optional specific tenant ID}';

    protected $description = 'Compare Inventory GL control account (1104) against sum of inventories.quantity * inventories.avg_cost';

    public function handle(AccountResolver $resolver): int
    {
        $query = Tenant::query();
        if ($tenantId = $this->option('tenant')) {
            $query->where('id', (int) $tenantId);
        }

        $tenants = $query->get();
        $hasMismatch = false;

        foreach ($tenants as $tenant) {
            try {
                $invAccount = $resolver->inventory(null, null, (int) $tenant->id);
            } catch (\Throwable $e) {
                $this->warn("Tenant #{$tenant->id} ({$tenant->name}): skipped ({$e->getMessage()})");
                continue;
            }

            $glBalance = (float) JournalItem::where('account_id', $invAccount->id)
                ->whereHas('journalEntry', fn ($q) => $q->where('tenant_id', $tenant->id))
                ->selectRaw('COALESCE(SUM(debit - credit), 0) as balance')
                ->value('balance');

            $stockValue = (float) Inventory::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->selectRaw('COALESCE(SUM(quantity * avg_cost), 0) as total_val')
                ->value('total_val');

            $diff = round($glBalance - $stockValue, 3);

            if (abs($diff) > 0.01) {
                $hasMismatch = true;
                $this->error("Tenant #{$tenant->id} ({$tenant->name}): Inventory mismatch diff={$diff} (GL={$glBalance}, Stock={$stockValue})");
            } else {
                $this->info("Tenant #{$tenant->id} ({$tenant->name}): Inventory reconciled (GL={$glBalance}, Stock={$stockValue})");
            }
        }

        return $hasMismatch ? self::FAILURE : self::SUCCESS;
    }
}
