<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use Database\Seeders\StandardCOASeeder;
use Illuminate\Console\Command;

class EnsureVatAccountsCommand extends Command
{
    protected $signature = 'coa:ensure-vat {--tenant= : Optional tenant ID}';

    protected $description = 'Ensure VAT Payable (2102) and VAT Recoverable (1105) exist for tenants';

    public function handle(): int
    {
        $query = Tenant::query();

        if ($this->option('tenant')) {
            $query->where('id', $this->option('tenant'));
        }

        $count = 0;
        $query->each(function (Tenant $tenant) use (&$count) {
            StandardCOASeeder::ensureVatAccountsForTenant($tenant->id);
            $count++;
            $this->line("Ensured VAT accounts for tenant #{$tenant->id} ({$tenant->name})");
        });

        $this->info("Done. Processed {$count} tenant(s).");

        return Command::SUCCESS;
    }
}
