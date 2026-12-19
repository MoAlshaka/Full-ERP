<?php

namespace App\Services;

use App\Models\FixedAsset;
use App\Models\FixedAssetDepreciation;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;

class FixedAssetService
{
    public function __construct(
        protected AccountingService $accountingService,
        protected DocumentNumberService $documentNumberService,
        protected PeriodLockService $periodLockService
    ) {}

    /**
     * Create a new fixed asset.
     */
    public function createAsset(array $data)
    {
        return DB::transaction(function () use ($data) {
            $this->periodLockService->assertOpen($data['purchase_date']);
            $tenantId = TenantContext::id();

            $asset = FixedAsset::create([
                'tenant_id' => $tenantId,
                'asset_code' => $data['asset_code'] ?? $this->documentNumberService->nextFixedAsset($tenantId),
                'name' => $data['name'],
                'category_id' => $data['category_id'] ?? null,
                'location_id' => $data['location_id'] ?? null,
                'purchase_date' => $data['purchase_date'],
                'purchase_cost' => $data['purchase_cost'],
                'payment_method' => in_array(($data['payment_method'] ?? 'cash'), ['cash', 'bank'], true)
                    ? ($data['payment_method'] ?? 'cash')
                    : 'cash',
                'salvage_value' => $data['salvage_value'] ?? 0,
                'useful_life_years' => $data['useful_life_years'] ?? 5,
                'depreciation_start_date' => $data['depreciation_start_date'] ?? $data['purchase_date'],
                'depreciation_method' => $data['depreciation_method'] ?? 'straight_line',
                'serial_number' => $data['serial_number'] ?? null,
                'barcode' => $data['barcode'] ?? null,
                'notes' => $data['notes'] ?? null,
                'is_active' => true,
            ]);

            // Record accounting entry for asset purchase
            $this->recordAssetPurchase($asset);

            return $asset;
        });
    }

    /**
     * Update an existing fixed asset.
     */
    public function updateAsset(FixedAsset $asset, array $data): FixedAsset
    {
        $asset->update([
            'name' => $data['name'],
            'category_id' => $data['category_id'] ?? null,
            'location_id' => $data['location_id'] ?? null,
            'salvage_value' => $data['salvage_value'] ?? 0,
            'useful_life_years' => $data['useful_life_years'],
            'serial_number' => $data['serial_number'] ?? null,
            'barcode' => $data['barcode'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);

        return $asset;
    }

    /**
     * Calculate and record depreciation for an asset.
     */
    public function calculateDepreciation(FixedAsset $asset, $year = null)
    {
        $year = $year ?? now()->year;

        if ($asset->isFullyDepreciated() || !$asset->is_active) {
            return null;
        }

        // Prevent duplicate depreciation for the same calendar year
        if ($asset->depreciationEntries()->whereYear('depreciation_date', $year)->exists()) {
            return null;
        }

        $depreciableRemaining = max(
            0,
            (float) $asset->purchase_cost - (float) $asset->salvage_value - (float) $asset->calculateAccumulatedDepreciation()
        );
        $annualDepreciation = min((float) $asset->calculateAnnualDepreciation(), $depreciableRemaining);

        if ($annualDepreciation <= 0) {
            return null;
        }

        $depreciationDate = now()->format('Y-m-d');
        $this->periodLockService->assertOpen($depreciationDate);

        return DB::transaction(function () use ($asset, $annualDepreciation, $year, $depreciationDate) {
            // Create depreciation entry
            $depreciation = FixedAssetDepreciation::create([
                'tenant_id' => $asset->tenant_id,
                'fixed_asset_id' => $asset->id,
                'depreciation_date' => $depreciationDate,
                'amount' => $annualDepreciation,
                'notes' => ___('Depreciation for year ') . $year,
            ]);

            // Update asset accumulated depreciation
            $asset->update([
                'accumulated_depreciation' => $asset->calculateAccumulatedDepreciation(),
                'current_value' => $asset->calculateNetBookValue(),
            ]);

            // Record accounting entry
            $this->recordDepreciationEntry($asset, $annualDepreciation, $depreciationDate);

            return $depreciation;
        });
    }

    /**
     * Dispose of a fixed asset.
     */
    public function disposeAsset(FixedAsset $asset, array $data)
    {
        if (!$asset->is_active) {
            throw new \Exception(___('Fixed asset is already disposed.'));
        }

        $disposalDate = $data['disposal_date'] ?? now()->format('Y-m-d');
        $this->periodLockService->assertOpen($disposalDate);

        return DB::transaction(function () use ($asset, $data, $disposalDate) {
            $asset->update([
                'is_active' => false,
                'disposal_date' => $disposalDate,
                'disposal_reason' => $data['disposal_reason'] ?? null,
                'disposal_value' => $data['disposal_value'] ?? 0,
            ]);

            // Record accounting entry for disposal
            $this->recordAssetDisposal($asset);

            return $asset;
        });
    }

    /**
     * Resolve a mapping key for the tenant, falling back to legacy literal codes
     * ONLY when the tenant has no account_mappings rows at all.
     */
    private function resolveAccount(string $key, int $tenantId, array $legacyCodes)
    {
        /** @var AccountResolver $resolver */
        $resolver = app(AccountResolver::class);

        try {
            return $resolver->resolve($key, null, null, $tenantId);
        } catch (\App\Exceptions\MissingAccountMappingException $e) {
            $hasMappings = \App\Models\AccountMapping::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->exists();

            if ($hasMappings) {
                throw $e;
            }

            foreach ($legacyCodes as $code) {
                $account = $this->accountingService->getAccountByCode($code);
                if ($account) {
                    return $account;
                }
            }

            return null;
        }
    }

    /**
     * Resolve the leaf Fixed Assets account via AccountResolver (1202 preferred, fallback to 1200).
     */
    private function resolveFixedAssetAccount(?int $tenantId = null)
    {
        $tenantId = $tenantId ?? TenantContext::id();
        $account = $this->resolveAccount('fixed_asset_cost', $tenantId, ['1202', '1200']);

        if (!$account) {
            throw new \Exception(___('Fixed Assets account (1202/1200) is missing from Chart of Accounts.'));
        }

        return $account;
    }

    /**
     * Record accounting entry for asset purchase.
     */
    private function recordAssetPurchase(FixedAsset $asset)
    {
        $tenantId = (int) ($asset->tenant_id ?? TenantContext::id());
        $fixedAssetAccount = $this->resolveFixedAssetAccount($tenantId);

        $isBank = strtolower((string) ($asset->payment_method ?? 'cash')) === 'bank';
        $paymentAccount = $isBank
            ? $this->resolveAccount('bank', $tenantId, ['1102', '1101'])
            : $this->resolveAccount('cash', $tenantId, ['1101']);

        if (!$paymentAccount) {
            throw new \Exception(___($isBank ? 'Bank account (1102) is missing from Chart of Accounts.' : 'Cash account (1101) is missing from Chart of Accounts.'));
        }

        $items = [
            [
                'account_id' => $fixedAssetAccount->id,
                'debit' => $asset->purchase_cost,
                'credit' => 0,
                'description' => ___('Purchase of fixed asset: ') . $asset->name
            ],
            [
                'account_id' => $paymentAccount->id,
                'debit' => 0,
                'credit' => $asset->purchase_cost,
                'description' => ___('Payment for fixed asset: ') . $asset->name
            ]
        ];

        $this->accountingService->createEntry(
            $asset->purchase_date,
            ___('Fixed Asset Purchase: ') . $asset->name,
            $items,
            $asset->asset_code,
            'auto'
        );
    }

    /**
     * Record accounting entry for depreciation.
     */
    private function recordDepreciationEntry(FixedAsset $asset, $amount, ?string $date = null)
    {
        $tenantId = (int) ($asset->tenant_id ?? TenantContext::id());
        $depreciationExpenseAccount = $this->resolveAccount('depreciation_expense', $tenantId, ['5200']);
        $accumulatedDepreciationAccount = $this->resolveAccount('accumulated_depreciation', $tenantId, ['1201']);

        if (!$depreciationExpenseAccount || !$accumulatedDepreciationAccount) {
            throw new \Exception(___('Depreciation accounts (5200/1201) are missing from Chart of Accounts.'));
        }

        $items = [
            [
                'account_id' => $depreciationExpenseAccount->id,
                'debit' => $amount,
                'credit' => 0,
                'description' => ___('Depreciation expense for: ') . $asset->name
            ],
            [
                'account_id' => $accumulatedDepreciationAccount->id,
                'debit' => 0,
                'credit' => $amount,
                'description' => ___('Accumulated depreciation for: ') . $asset->name
            ]
        ];

        $this->accountingService->createEntry(
            $date ?? now()->format('Y-m-d'),
            ___('Depreciation: ') . $asset->name,
            $items,
            'DEP-' . $asset->asset_code,
            'auto'
        );
    }

    /**
     * Record accounting entry for asset disposal.
     */
    private function recordAssetDisposal(FixedAsset $asset)
    {
        $tenantId = (int) ($asset->tenant_id ?? TenantContext::id());
        $accumulatedDepreciation = (float) $asset->calculateAccumulatedDepreciation();
        $netBookValue = (float) $asset->purchase_cost - $accumulatedDepreciation;
        $disposalValue = (float) ($asset->disposal_value ?? 0);
        $gainLoss = $disposalValue - $netBookValue;

        $fixedAssetAccount = $this->resolveFixedAssetAccount($tenantId);
        $accumulatedDepreciationAccount = $this->resolveAccount('accumulated_depreciation', $tenantId, ['1201']);
        $isBank = strtolower((string) ($asset->payment_method ?? 'cash')) === 'bank';
        $cashAccount = $isBank
            ? $this->resolveAccount('bank', $tenantId, ['1102', '1101'])
            : $this->resolveAccount('cash', $tenantId, ['1101']);

        $gainLossAccount = null;
        if ($gainLoss != 0) {
            $gainLossAccount = $gainLoss > 0
                ? $this->resolveAccount('asset_disposal_gain', $tenantId, ['4200'])
                : $this->resolveAccount('asset_disposal_loss', $tenantId, ['5300']);
        }

        if (!$accumulatedDepreciationAccount || !$cashAccount || ($gainLoss != 0 && !$gainLossAccount)) {
            throw new \Exception(___('Required disposal accounts (1201/1101/4200/5300) are missing from Chart of Accounts.'));
        }

        $items = [];

        // Debit Accumulated Depreciation (only if > 0)
        if ($accumulatedDepreciation > 0) {
            $items[] = [
                'account_id' => $accumulatedDepreciationAccount->id,
                'debit' => $accumulatedDepreciation,
                'credit' => 0,
                'description' => ___('Remove accumulated depreciation for: ') . $asset->name
            ];
        }

        // Credit Fixed Asset
        $items[] = [
            'account_id' => $fixedAssetAccount->id,
            'debit' => 0,
            'credit' => $asset->purchase_cost,
            'description' => ___('Remove fixed asset: ') . $asset->name
        ];

        // Debit Cash (if disposal value)
        if ($disposalValue > 0) {
            $items[] = [
                'account_id' => $cashAccount->id,
                'debit' => $disposalValue,
                'credit' => 0,
                'description' => ___('Cash received from disposal: ') . $asset->name
            ];
        }

        // Record Gain or Loss
        if ($gainLoss != 0) {
            $items[] = [
                'account_id' => $gainLossAccount->id,
                'debit' => $gainLoss > 0 ? 0 : abs($gainLoss),
                'credit' => $gainLoss > 0 ? abs($gainLoss) : 0,
                'description' => ___($gainLoss > 0 ? 'Gain on disposal: ' : 'Loss on disposal: ') . $asset->name
            ];
        }

        $this->accountingService->createEntry(
            $asset->disposal_date,
            ___('Fixed Asset Disposal: ') . $asset->name,
            $items,
            'DISP-' . $asset->asset_code,
            'auto'
        );
    }
}
