<?php

namespace App\Console\Commands;

use App\Models\JournalItem;
use App\Models\PurchaseInvoice;
use App\Models\Tenant;
use App\Services\AccountResolver;
use App\Services\ArSubledgerService;
use Illuminate\Console\Command;

class ReconcileArApCommand extends Command
{
    protected $signature = 'ar:reconcile {--tenant= : Optional specific tenant ID} {--as-of= : Optional cutoff date (YYYY-MM-DD)}';

    protected $description = 'Reconcile AR (1103) GL control against AR Aging & Customer Statements, and AP (2101) against open purchase invoices';

    public function handle(AccountResolver $resolver, ArSubledgerService $arSubledger): int
    {
        $query = Tenant::query();
        if ($tenantId = $this->option('tenant')) {
            $query->where('id', (int) $tenantId);
        }
        $asOf = $this->option('as-of') ?: now()->format('Y-m-d');

        $tenants = $query->get();
        $hasMismatch = false;

        foreach ($tenants as $tenant) {
            try {
                $resolver->ar(null, null, (int) $tenant->id);
                $apAccount = $resolver->ap(null, null, (int) $tenant->id);
            } catch (\Throwable $e) {
                $this->warn("Tenant #{$tenant->id} ({$tenant->name}): skipped ({$e->getMessage()})");
                continue;
            }

            $ar = $arSubledger->reconcile((int) $tenant->id, $asOf);
            $arGl = $ar['gl_balance'];
            $arAging = $ar['aging_total'];
            $arStatements = $ar['statement_total'];
            $arDiff = $ar['gl_vs_aging_diff'];
            $stmtDiff = $ar['aging_vs_statement_diff'];

            $apGl = (float) JournalItem::where('account_id', $apAccount->id)
                ->whereHas('journalEntry', fn ($q) => $q->where('tenant_id', $tenant->id)->whereDate('date', '<=', $asOf))
                ->selectRaw('COALESCE(SUM(credit - debit), 0) as balance')
                ->value('balance');

            $apSubledger = (float) PurchaseInvoice::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->where('status', 'completed')
                ->whereDate('date', '<=', $asOf)
                ->sum('due_amount');

            $apDiff = round($apGl - $apSubledger, 3);

            if (abs($arDiff) > 0.01 || abs($stmtDiff) > 0.01 || abs($apDiff) > 0.01) {
                $hasMismatch = true;
                $this->error(
                    "Tenant #{$tenant->id} ({$tenant->name}): "
                    . "AR diff={$arDiff} (GL={$arGl}, Aging={$arAging}, Statements={$arStatements}, Unapplied={$ar['unapplied_credit_total']}) | "
                    . "AP diff={$apDiff} (GL={$apGl}, Open={$apSubledger})"
                );
                foreach ($ar['customer_discrepancies'] as $d) {
                    $this->warn("  - Customer #{$d['customer_id']} ({$d['customer_name']}): Statement={$d['statement_balance']} vs Aging={$d['aging_balance']} (diff={$d['diff']})");
                }
            } else {
                $this->info(
                    "Tenant #{$tenant->id} ({$tenant->name}): AR & AP reconciled "
                    . "(AR GL=Aging=Statements={$arGl}, Unapplied={$ar['unapplied_credit_total']}, AP={$apGl})"
                );
            }
        }

        return $hasMismatch ? self::FAILURE : self::SUCCESS;
    }
}
