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
            $mappingsByHash = AccountMapping::withoutGlobalScopes()
                ->with('account')
                ->where('tenant_id', $tenant->id)
                ->whereHas('account')
                ->get()
                ->keyBy('scope_hash');

            $missing = [];
            $drifted = [];
            foreach ($requiredKeys as $key) {
                $defaultHash = AccountMapping::makeScopeHash($key, null, null);
                $mapping = $mappingsByHash->get($defaultHash);
                if (!$mapping) {
                    $missing[] = $key;
                    continue;
                }

                $expectedCodes = AccountResolver::DEFAULT_LEGACY_CODES[$key] ?? [];
                $actualCode = (string) ($mapping->account?->code ?? '');
                if (!empty($expectedCodes) && !in_array($actualCode, $expectedCodes, true)) {
                    $drifted[] = "{$key}={$actualCode} (default: {$expectedCodes[0]})";
                }
            }

            // Detect duplicate active postable account names (Arabic or English) within the tenant
            $activeAccounts = \App\Models\Account::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->where('is_group', false)
                ->where('status', true)
                ->get();

            $duplicateNames = [];
            foreach (['ar', 'en'] as $locale) {
                $byName = [];
                foreach ($activeAccounts as $acc) {
                    $label = trim((string) $acc->getTranslation('name', $locale, false));
                    if ($label === '') {
                        continue;
                    }
                    $byName[$label][] = $acc->code;
                }
                foreach ($byName as $label => $codes) {
                    if (count($codes) > 1) {
                        $duplicateNames[] = "[{$locale}] {$label} (" . implode(', ', $codes) . ")";
                    }
                }
            }

            if (!empty($missing)) {
                $hasErrors = true;
                $this->error("Tenant #{$tenant->id} ({$tenant->name}) is missing mappings: " . implode(', ', $missing));
            }
            if (!empty($duplicateNames)) {
                $hasErrors = true;
                $this->error("Tenant #{$tenant->id} ({$tenant->name}) has duplicate active account names: " . implode('; ', $duplicateNames));
            }
            if (!empty($drifted)) {
                $this->warn("Tenant #{$tenant->id} ({$tenant->name}) custom/drifted mappings: " . implode(', ', $drifted));
            }
            if (empty($missing) && empty($duplicateNames)) {
                $this->info("Tenant #{$tenant->id} ({$tenant->name}): OK");
            }
        }

        return $hasErrors ? self::FAILURE : self::SUCCESS;
    }
}
