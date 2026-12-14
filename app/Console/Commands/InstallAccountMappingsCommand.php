<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\AccountResolver;
use Illuminate\Console\Command;

class InstallAccountMappingsCommand extends Command
{
    protected $signature = 'accounts:install-mappings {--tenant= : Optional specific tenant ID}';

    protected $description = 'Install default account determination mappings for all tenants (idempotent)';

    public function handle(AccountResolver $resolver): int
    {
        $query = Tenant::query();
        if ($tenantId = $this->option('tenant')) {
            $query->where('id', (int) $tenantId);
        }

        $tenants = $query->get();
        $totalInserted = 0;

        foreach ($tenants as $tenant) {
            $inserted = $resolver->installDefaultsForTenant((int) $tenant->id);
            $totalInserted += $inserted;
            $this->line("Tenant #{$tenant->id} ({$tenant->name}): {$inserted} mapping(s) installed.");
        }

        $this->info("Done. Total mappings inserted: {$totalInserted}.");

        return self::SUCCESS;
    }
}
