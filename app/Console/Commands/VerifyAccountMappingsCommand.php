<?php

namespace App\Console\Commands;

use App\Models\AccountMapping;
use App\Models\Tenant;
use App\Services\AccountResolver;
use Illuminate\Console\Command;

class VerifyAccountMappingsCommand extends Command
{
    protected $signature = 'accounts:verify {--tenant= : Optional specific tenant ID}';

    protected $description = 'Verify all required default account mappings exist for every tenant';

    public function handle(): int
    {
        $query = Tenant::query();
        if ($tenantId = $this->option('tenant')) {
            $query->where('id', (int) $tenantId);
        }

        $tenants = $query->get();
        $requiredKeys = array_keys(AccountResolver::DEFAULT_LEGACY_CODES);
        $hasErrors = false;

        foreach ($tenants as $tenant) {
            $existingHashes = AccountMapping::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->whereHas('account')
                ->pluck('scope_hash')
                ->flip();

            $missing = [];
            foreach ($requiredKeys as $key) {
                $defaultHash = AccountMapping::makeScopeHash($key, null, null);
                if (!$existingHashes->has($defaultHash)) {
                    $missing[] = $key;
                }
            }

            if (!empty($missing)) {
                $hasErrors = true;
                $this->error("Tenant #{$tenant->id} ({$tenant->name}) is missing mappings: " . implode(', ', $missing));
            } else {
                $this->info("Tenant #{$tenant->id} ({$tenant->name}): OK");
            }
        }

        return $hasErrors ? self::FAILURE : self::SUCCESS;
    }
}
