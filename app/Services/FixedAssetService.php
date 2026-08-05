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
        protected DocumentNumberService $documentNumberService
    ) {}

    /**
     * Create a new fixed asset.
     */
    public function createAsset(array $data)
    {
        return DB::transaction(function () use ($data) {
            $tenantId = TenantContext::id();

            $asset = FixedAsset::create([
                'tenant_id' => $tenantId,
                'asset_code' => $data['asset_code'] ?? $this->documentNumberService->nextFixedAsset($tenantId),
                'name' => $data['name'],
                'category_id' => $data['category_id'] ?? null,
                'location_id' => $data['location_id'] ?? null,
                'purchase_date' => $data['purchase_date'],
                'purchase_cost' => $data['purchase_cost'],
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

        $annualDepreciation = $asset->calculateAnnualDepreciation();

        if ($annualDepreciation <= 0) {
            return null;
        }

        return DB::transaction(function () use ($asset, $annualDepreciation, $year) {
            // Create depreciation entry
            $depreciation = FixedAssetDepreciation::create([
                'tenant_id' => $asset->tenant_id,
                'fixed_asset_id' => $asset->id,
                'depreciation_date' => now()->format('Y-m-d'),
                'amount' => $annualDepreciation,
                'notes' => ___('Depreciation for year ') . $year,
            ]);

            // Update asset accumulated depreciation
            $asset->update([
                'accumulated_depreciation' => $asset->calculateAccumulatedDepreciation(),
                'current_value' => $asset->calculateNetBookValue(),
            ]);

            // Record accounting entry
            $this->recordDepreciationEntry($asset, $annualDepreciation);

            return $depreciation;
        });
    }

    /**
     * Dispose of a fixed asset.
     */
    public function disposeAsset(FixedAsset $asset, array $data)
    {
        return DB::transaction(function () use ($asset, $data) {
            $asset->update([
                'is_active' => false,
                'disposal_date' => $data['disposal_date'] ?? now()->format('Y-m-d'),
                'disposal_reason' => $data['disposal_reason'],
                'disposal_value' => $data['disposal_value'] ?? 0,
            ]);

            // Record accounting entry for disposal
            $this->recordAssetDisposal($asset);

            return $asset;
        });
    }

    /**
     * Record accounting entry for asset purchase.
     */
    private function recordAssetPurchase(FixedAsset $asset)
    {
        $fixedAssetAccount = $this->accountingService->getAccountByCode('1200'); // Fixed Assets account
        $cashAccount = $this->accountingService->getAccountByCode('1101'); // Cash account

        $items = [
            [
                'account_id' => $fixedAssetAccount->id,
                'debit' => $asset->purchase_cost,
                'credit' => 0,
                'description' => ___('Purchase of fixed asset: ') . $asset->name
            ],
            [
                'account_id' => $cashAccount->id,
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
    private function recordDepreciationEntry(FixedAsset $asset, $amount)
    {
        $depreciationExpenseAccount = $this->accountingService->getAccountByCode('5200'); // Depreciation Expense
        $accumulatedDepreciationAccount = $this->accountingService->getAccountByCode('1201'); // Accumulated Depreciation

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
            now()->format('Y-m-d'),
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
        $netBookValue = $asset->calculateNetBookValue();
        $disposalValue = $asset->disposal_value ?? 0;
        $gainLoss = $disposalValue - $netBookValue;

        $fixedAssetAccount = $this->accountingService->getAccountByCode('1200');
        $accumulatedDepreciationAccount = $this->accountingService->getAccountByCode('1201');
        $cashAccount = $this->accountingService->getAccountByCode('1101');
        $gainLossAccount = $this->accountingService->getAccountByCode($gainLoss >= 0 ? '4200' : '5300'); // Gain on Disposal / Loss on Disposal

        $items = [];

        // Debit Accumulated Depreciation
        $items[] = [
            'account_id' => $accumulatedDepreciationAccount->id,
            'debit' => $asset->accumulated_depreciation,
            'credit' => 0,
            'description' => ___('Remove accumulated depreciation for: ') . $asset->name
        ];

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
