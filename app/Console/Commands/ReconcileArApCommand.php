<?php

namespace App\Console\Commands;

use App\Models\JournalItem;
use App\Models\PurchaseInvoice;
use App\Models\SalesInvoice;
use App\Models\Tenant;
use App\Services\AccountResolver;
use Illuminate\Console\Command;

class ReconcileArApCommand extends Command
{
    protected $signature = 'ar:reconcile {--tenant= : Optional specific tenant ID}';

    protected $description = 'Reconcile AR (1103) and AP (2101) GL control accounts against open completed invoices';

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
                $arAccount = $resolver->ar(null, null, (int) $tenant->id);
                $apAccount = $resolver->ap(null, null, (int) $tenant->id);
            } catch (\Throwable $e) {
                $this->warn("Tenant #{$tenant->id} ({$tenant->name}): skipped ({$e->getMessage()})");
                continue;
            }

            $arGl = (float) JournalItem::where('account_id', $arAccount->id)
                ->whereHas('journalEntry', fn ($q) => $q->where('tenant_id', $tenant->id))
                ->selectRaw('COALESCE(SUM(debit - credit), 0) as balance')
                ->value('balance');

            $arSubledger = (float) SalesInvoice::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->where('status', 'completed')
                ->sum('due_amount');

            $arDiff = round($arGl - $arSubledger, 3);

            $apGl = (float) JournalItem::where('account_id', $apAccount->id)
                ->whereHas('journalEntry', fn ($q) => $q->where('tenant_id', $tenant->id))
                ->selectRaw('COALESCE(SUM(credit - debit), 0) as balance')
                ->value('balance');

            $apSubledger = (float) PurchaseInvoice::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->where('status', 'completed')
                ->sum('due_amount');

            $apDiff = round($apGl - $apSubledger, 3);

            if (abs($arDiff) > 0.01 || abs($apDiff) > 0.01) {
                $hasMismatch = true;
                $this->error("Tenant #{$tenant->id} ({$tenant->name}): AR diff={$arDiff} (GL={$arGl}, Open={$arSubledger}) | AP diff={$apDiff} (GL={$apGl}, Open={$apSubledger})");
            } else {
                $this->info("Tenant #{$tenant->id} ({$tenant->name}): AR & AP reconciled (AR={$arGl}, AP={$apGl})");
            }
        }

        return $hasMismatch ? self::FAILURE : self::SUCCESS;
    }
}
