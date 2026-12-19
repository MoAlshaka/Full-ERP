<?php

namespace App\Services;

use App\Exceptions\MissingAccountMappingException;
use App\Models\Account;
use App\Models\AccountMapping;
use App\Models\Product;
use App\Support\TenantContext;

class AccountResolver
{
    /**
     * Required account determination keys and their ordered legacy COA fallback codes.
     */
    public const DEFAULT_LEGACY_CODES = [
        'revenue' => ['4100'],
        'ar' => ['1103'],
        'ap' => ['2101'],
        'cash' => ['1101'],
        'bank' => ['1102', '1101'],
        'vat_output' => ['2102'],
        'vat_input' => ['1105'],
        'inventory' => ['1104'],
        'cogs' => ['5100'],
        'inventory_adjustment' => ['5102', '5100'],
        'expense_default' => ['6300', '6200', '6100'],
        'labor_absorption' => ['2103'],
        'inventory_wip' => ['1106'],
        'inventory_raw' => ['1104'],
        'inventory_finished' => ['1104'],
        'retained_earnings' => ['3200'],
        'fixed_asset_cost' => ['1202', '1200'],
        'accumulated_depreciation' => ['1201'],
        'depreciation_expense' => ['5200'],
        'asset_disposal_gain' => ['4200'],
        'asset_disposal_loss' => ['5300'],
        'salary_expense' => ['5101', '6100'],
    ];

    /**
     * Per-request in-memory cache of resolved accounts.
     *
     * @var array<string, Account>
     */
    protected array $cache = [];

    /**
     * Keys skipped during the most recent installDefaultsForTenant(..., overwrite: true)
     * because the currently mapped account already has posted journal lines.
     *
     * @var array<int, array{key: string, account_code: string, target_code: string}>
     */
    protected array $lastSkippedKeys = [];

    public function getLastSkippedKeys(): array
    {
        return $this->lastSkippedKeys;
    }

    public function __construct(
        protected AccountingService $accountingService
    ) {}

    /**
     * Resolve an account for the given key and optional product/warehouse scope.
     *
     * Resolution order:
     * 1. (tenant, key, product.category_id, warehouseId)
     * 2. (tenant, key, product.category_id, null)
     * 3. (tenant, key, null, warehouseId)
     * 4. (tenant, key, null, null)
     * 5. Legacy COA code fallback (only when tenant has no explicit mappings configured)
     *
     * @throws MissingAccountMappingException
     */
    public function resolve(string $key, ?Product $product = null, ?int $warehouseId = null, ?int $tenantId = null): Account
    {
        $tenantId = $tenantId ?? $product?->tenant_id ?? TenantContext::optional();
        $categoryId = $product?->category_id ? (int) $product->category_id : null;
        $cacheKey = "{$tenantId}|{$key}|{$categoryId}|{$warehouseId}";

        if (isset($this->cache[$cacheKey])) {
            return $this->cache[$cacheKey];
        }

        if (!$tenantId) {
            throw new MissingAccountMappingException($key, self::DEFAULT_LEGACY_CODES[$key] ?? [], null);
        }

        // Build candidate scope hashes in strict priority order
        $candidates = [];
        if ($categoryId !== null && $warehouseId !== null) {
            $candidates[] = AccountMapping::makeScopeHash($key, $categoryId, $warehouseId);
        }
        if ($categoryId !== null) {
            $candidates[] = AccountMapping::makeScopeHash($key, $categoryId, null);
        }
        if ($warehouseId !== null) {
            $candidates[] = AccountMapping::makeScopeHash($key, null, $warehouseId);
        }
        $candidates[] = AccountMapping::makeScopeHash($key, null, null);

        $mappings = AccountMapping::withoutGlobalScopes()
            ->with('account')
            ->where('tenant_id', $tenantId)
            ->whereIn('scope_hash', $candidates)
            ->get()
            ->keyBy('scope_hash');

        foreach ($candidates as $hash) {
            $mapping = $mappings->get($hash);
            if ($mapping && $mapping->account) {
                return $this->cache[$cacheKey] = $mapping->account;
            }
        }

        // Check if this tenant has explicit account_mappings installed.
        // If mappings are installed and a key was removed, fail loudly instead of silently falling back.
        $hasTenantMappings = AccountMapping::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->exists();

        $fallbackCodes = self::DEFAULT_LEGACY_CODES[$key] ?? [];

        if (!$hasTenantMappings) {
            foreach ($fallbackCodes as $code) {
                $account = $this->findAccountByCode($tenantId, $code);
                if ($account) {
                    return $this->cache[$cacheKey] = $account;
                }
            }
        }

        throw new MissingAccountMappingException($key, $fallbackCodes, $tenantId);
    }

    /**
     * Clear cached resolutions (all or for a specific tenant).
     */
    public function clearCache(?int $tenantId = null): void
    {
        if ($tenantId === null) {
            $this->cache = [];
            return;
        }

        $prefix = "{$tenantId}|";
        foreach (array_keys($this->cache) as $key) {
            if (str_starts_with($key, $prefix)) {
                unset($this->cache[$key]);
            }
        }
    }

    /**
     * Install default mappings for a tenant from its existing COA codes.
     * When $overwrite is true, resets existing default mappings back to the standard COA accounts
     * EXCEPT when the currently mapped account is different from the target and already has posted
     * journal lines (preventing silent balance splits across two accounts).
     * Returns the number of inserted or updated mapping rows.
     */
    public function installDefaultsForTenant(int $tenantId, bool $overwrite = false): int
    {
        \Database\Seeders\StandardCOASeeder::ensureVatAccountsForTenant($tenantId);

        $affected = 0;
        $this->lastSkippedKeys = [];

        foreach (self::DEFAULT_LEGACY_CODES as $key => $codes) {
            $scopeHash = AccountMapping::makeScopeHash($key, null, null);

            $existing = AccountMapping::withoutGlobalScopes()
                ->with('account')
                ->where('tenant_id', $tenantId)
                ->where('scope_hash', $scopeHash)
                ->first();

            if ($existing && !$overwrite) {
                continue;
            }

            $account = null;
            foreach ($codes as $code) {
                $account = $this->findAccountByCode($tenantId, $code);
                if ($account) {
                    break;
                }
            }

            if (!$account) {
                continue;
            }

            // Safety guard: never overwrite a mapping whose currently mapped account already has posted journal lines
            if ($existing && (int) $existing->account_id !== (int) $account->id) {
                $hasPostings = \Illuminate\Support\Facades\DB::table('journal_items')
                    ->where('account_id', $existing->account_id)
                    ->exists();

                if ($hasPostings) {
                    $this->lastSkippedKeys[] = [
                        'key' => $key,
                        'account_code' => (string) ($existing->account?->code ?? $existing->account_id),
                        'target_code' => (string) $account->code,
                    ];
                    continue;
                }
            }

            AccountMapping::withoutGlobalScopes()->updateOrCreate(
                [
                    'tenant_id' => $tenantId,
                    'scope_hash' => $scopeHash,
                ],
                [
                    'key' => $key,
                    'product_category_id' => null,
                    'warehouse_id' => null,
                    'account_id' => $account->id,
                ]
            );
            $affected++;
        }

        $this->clearCache($tenantId);

        return $affected;
    }

    protected function findAccountByCode(int $tenantId, string $code): ?Account
    {
        if (TenantContext::optional() === $tenantId) {
            return $this->accountingService->getAccountByCode($code);
        }

        return Account::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('code', $code)
            ->first();
    }

    // Convenience methods for all 12 standard keys

    public function revenue(?Product $product = null, ?int $warehouseId = null, ?int $tenantId = null): Account
    {
        return $this->resolve('revenue', $product, $warehouseId, $tenantId);
    }

    public function ar(?Product $product = null, ?int $warehouseId = null, ?int $tenantId = null): Account
    {
        return $this->resolve('ar', $product, $warehouseId, $tenantId);
    }

    public function ap(?Product $product = null, ?int $warehouseId = null, ?int $tenantId = null): Account
    {
        return $this->resolve('ap', $product, $warehouseId, $tenantId);
    }

    public function cash(?Product $product = null, ?int $warehouseId = null, ?int $tenantId = null): Account
    {
        return $this->resolve('cash', $product, $warehouseId, $tenantId);
    }

    public function bank(?Product $product = null, ?int $warehouseId = null, ?int $tenantId = null): Account
    {
        return $this->resolve('bank', $product, $warehouseId, $tenantId);
    }

    public function vatOutput(?Product $product = null, ?int $warehouseId = null, ?int $tenantId = null): Account
    {
        return $this->resolve('vat_output', $product, $warehouseId, $tenantId);
    }

    public function vatInput(?Product $product = null, ?int $warehouseId = null, ?int $tenantId = null): Account
    {
        return $this->resolve('vat_input', $product, $warehouseId, $tenantId);
    }

    public function inventory(?Product $product = null, ?int $warehouseId = null, ?int $tenantId = null): Account
    {
        return $this->resolve('inventory', $product, $warehouseId, $tenantId);
    }

    public function cogs(?Product $product = null, ?int $warehouseId = null, ?int $tenantId = null): Account
    {
        return $this->resolve('cogs', $product, $warehouseId, $tenantId);
    }

    public function inventoryAdjustment(?Product $product = null, ?int $warehouseId = null, ?int $tenantId = null): Account
    {
        return $this->resolve('inventory_adjustment', $product, $warehouseId, $tenantId);
    }

    public function expenseDefault(?Product $product = null, ?int $warehouseId = null, ?int $tenantId = null): Account
    {
        return $this->resolve('expense_default', $product, $warehouseId, $tenantId);
    }

    public function laborAbsorption(?Product $product = null, ?int $warehouseId = null, ?int $tenantId = null): Account
    {
        return $this->resolve('labor_absorption', $product, $warehouseId, $tenantId);
    }

    public function inventoryWip(?Product $product = null, ?int $warehouseId = null, ?int $tenantId = null): Account
    {
        return $this->resolve('inventory_wip', $product, $warehouseId, $tenantId);
    }

    public function inventoryRaw(?Product $product = null, ?int $warehouseId = null, ?int $tenantId = null): Account
    {
        return $this->resolve('inventory_raw', $product, $warehouseId, $tenantId);
    }

    public function inventoryFinished(?Product $product = null, ?int $warehouseId = null, ?int $tenantId = null): Account
    {
        return $this->resolve('inventory_finished', $product, $warehouseId, $tenantId);
    }

    public function retainedEarnings(?Product $product = null, ?int $warehouseId = null, ?int $tenantId = null): Account
    {
        return $this->resolve('retained_earnings', $product, $warehouseId, $tenantId);
    }

    public function fixedAssetCost(?Product $product = null, ?int $warehouseId = null, ?int $tenantId = null): Account
    {
        return $this->resolve('fixed_asset_cost', $product, $warehouseId, $tenantId);
    }

    public function accumulatedDepreciation(?Product $product = null, ?int $warehouseId = null, ?int $tenantId = null): Account
    {
        return $this->resolve('accumulated_depreciation', $product, $warehouseId, $tenantId);
    }

    public function depreciationExpense(?Product $product = null, ?int $warehouseId = null, ?int $tenantId = null): Account
    {
        return $this->resolve('depreciation_expense', $product, $warehouseId, $tenantId);
    }

    public function assetDisposalGain(?Product $product = null, ?int $warehouseId = null, ?int $tenantId = null): Account
    {
        return $this->resolve('asset_disposal_gain', $product, $warehouseId, $tenantId);
    }

    public function assetDisposalLoss(?Product $product = null, ?int $warehouseId = null, ?int $tenantId = null): Account
    {
        return $this->resolve('asset_disposal_loss', $product, $warehouseId, $tenantId);
    }

    public function salaryExpense(?Product $product = null, ?int $warehouseId = null, ?int $tenantId = null): Account
    {
        return $this->resolve('salary_expense', $product, $warehouseId, $tenantId);
    }
}
