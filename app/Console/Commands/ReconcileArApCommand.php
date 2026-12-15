<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\AccountResolver;
use App\Services\ApSubledgerService;
use App\Services\ArSubledgerService;
use Illuminate\Console\Command;

class ReconcileArApCommand extends Command
{
    protected $signature = 'ar:reconcile {--tenant= : Optional specific tenant ID} {--as-of= : Optional cutoff date (YYYY-MM-DD)}';

    protected $description = 'Reconcile AR (1103) and AP (2101) GL controls against Aging & Statements';

    public function handle(AccountResolver $resolver, ArSubledgerService $arSubledger, ApSubledgerService $apSubledger): int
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
                $resolver->ap(null, null, (int) $tenant->id);
            } catch (\Throwable $e) {
                $this->warn("Tenant #{$tenant->id} ({$tenant->name}): skipped ({$e->getMessage()})");
                continue;
            }

            $ar = $arSubledger->reconcile((int) $tenant->id, $asOf);
            $ap = $apSubledger->reconcile((int) $tenant->id, $asOf);

            $arOk = abs($ar['gl_vs_aging_diff']) <= 0.01 && abs($ar['aging_vs_statement_diff']) <= 0.01;
            $apOk = abs($ap['gl_vs_aging_diff']) <= 0.01 && abs($ap['aging_vs_statement_diff']) <= 0.01;

            if (!$arOk || !$apOk) {
                $hasMismatch = true;
                $this->error(
                    "Tenant #{$tenant->id} ({$tenant->name}): "
                    . "AR diff={$ar['gl_vs_aging_diff']} (GL={$ar['gl_balance']}, Aging={$ar['aging_total']}, Statements={$ar['statement_total']}, Unapplied={$ar['unapplied_credit_total']}) | "
                    . "AP diff={$ap['gl_vs_aging_diff']} (GL={$ap['gl_balance']}, Aging={$ap['aging_total']}, Statements={$ap['statement_total']}, Unapplied={$ap['unapplied_payment_total']})"
                );
                foreach ($ar['customer_discrepancies'] as $d) {
                    $this->warn("  - Customer #{$d['customer_id']} ({$d['customer_name']}): Statement={$d['statement_balance']} vs Aging={$d['aging_balance']} (diff={$d['diff']})");
                }
                foreach ($ap['supplier_discrepancies'] as $d) {
                    $this->warn("  - Supplier #{$d['supplier_id']} ({$d['supplier_name']}): Statement={$d['statement_balance']} vs Aging={$d['aging_balance']} (diff={$d['diff']})");
                }
            } else {
                $this->info(
                    "Tenant #{$tenant->id} ({$tenant->name}): AR & AP reconciled "
                    . "(AR GL=Aging=Statements={$ar['gl_balance']}, Unapplied={$ar['unapplied_credit_total']} | "
                    . "AP GL=Aging=Statements={$ap['gl_balance']}, Unapplied={$ap['unapplied_payment_total']})"
                );
            }
        }

        return $hasMismatch ? self::FAILURE : self::SUCCESS;
    }
}
