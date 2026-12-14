<?php

namespace App\Console\Commands;

use App\Models\FiscalPeriod;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Console\Command;

class EnsureFiscalPeriodsCommand extends Command
{
    protected $signature = 'fiscal:ensure-periods {--year= : Calendar year (defaults to current year)} {--tenant= : Optional tenant ID}';

    protected $description = 'Create monthly fiscal periods for a year per tenant (idempotent)';

    public function handle(): int
    {
        $year = (int) ($this->option('year') ?: now()->year);

        $query = Tenant::query();
        if ($tenantId = $this->option('tenant')) {
            $query->where('id', (int) $tenantId);
        }

        $created = 0;
        foreach ($query->get() as $tenant) {
            for ($month = 1; $month <= 12; $month++) {
                $start = Carbon::create($year, $month, 1)->startOfMonth();
                $end = $start->copy()->endOfMonth();

                $period = FiscalPeriod::withoutGlobalScopes()->firstOrCreate(
                    [
                        'tenant_id' => $tenant->id,
                        'starts_on' => $start->format('Y-m-d'),
                    ],
                    [
                        'name' => $start->format('Y-m'),
                        'ends_on' => $end->format('Y-m-d'),
                        'status' => 'open',
                    ]
                );

                if ($period->wasRecentlyCreated) {
                    $created++;
                }
            }
        }

        $this->info("Ensured fiscal periods for year {$year}. Newly created: {$created}.");

        return self::SUCCESS;
    }
}
