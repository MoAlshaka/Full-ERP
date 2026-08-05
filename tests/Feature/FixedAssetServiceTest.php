<?php

namespace Tests\Feature;

use App\Services\FixedAssetService;
use App\Models\FixedAsset;
use App\Models\FixedAssetDepreciation;
use App\Models\FixedAssetCategory;
use App\Models\Account;
use App\Models\User;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class FixedAssetServiceTest extends TestCase
{
    use RefreshDatabase;

    protected FixedAssetService $fixedAssetService;
    protected User $user;
    protected Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create();
        $this->user = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'is_owner' => true,
        ]);

        Auth::login($this->user);
        setPermissionsTeamId($this->tenant->id);

        $this->fixedAssetService = app(FixedAssetService::class);
    }

    /**
     * Test creating a new fixed asset.
     */
    public function test_create_fixed_asset()
    {
        // Create required accounting accounts
        Account::factory()->create([
            'tenant_id' => $this->tenant->id,
            'code' => '1200',
            'name' => 'Fixed Assets',
            'type' => 'asset',
        ]);

        Account::factory()->create([
            'tenant_id' => $this->tenant->id,
            'code' => '1101',
            'name' => 'Cash',
            'type' => 'asset',
        ]);

        $category = FixedAssetCategory::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Office Equipment Category',
            'code' => 'FAC-001',
            'description' => 'Office assets',
        ]);

        $data = [
            'name' => 'Office Equipment',
            'category_id' => $category->id,
            'purchase_date' => '2026-01-15',
            'purchase_cost' => 10000,
            'salvage_value' => 1000,
            'useful_life_years' => 5,
            'depreciation_method' => 'straight_line',
        ];

        $asset = $this->fixedAssetService->createAsset($data);

        $this->assertInstanceOf(FixedAsset::class, $asset);
        $this->assertEquals($this->tenant->id, $asset->tenant_id);
        $this->assertEquals('Office Equipment', $asset->name);
        $this->assertEquals(10000, $asset->purchase_cost);
        $this->assertEquals(1000, $asset->salvage_value);
        $this->assertEquals(5, $asset->useful_life_years);
        $this->assertTrue($asset->is_active);
    }

    /**
     * Test calculating depreciation for an asset.
     */
    public function test_calculate_depreciation()
    {
        // Create required accounting accounts
        Account::create([
            'tenant_id' => $this->tenant->id,
            'code' => '5200',
            'name' => ['ar' => 'Depreciation Expense', 'en' => 'Depreciation Expense'],
            'type' => 'expense',
            'is_group' => false,
            'status' => true,
        ]);

        Account::create([
            'tenant_id' => $this->tenant->id,
            'code' => '1201',
            'name' => ['ar' => 'Accumulated Depreciation', 'en' => 'Accumulated Depreciation'],
            'type' => 'asset',
            'is_group' => false,
            'status' => true,
        ]);

        $asset = FixedAsset::create([
            'tenant_id' => $this->tenant->id,
            'asset_code' => 'FA-0001',
            'name' => 'Office Equipment',
            'purchase_date' => '2025-01-01',
            'purchase_cost' => 10000,
            'salvage_value' => 1000,
            'useful_life_years' => 5,
            'depreciation_method' => 'straight_line',
            'depreciation_start_date' => '2025-01-01',
            'is_active' => true,
        ]);

        $depreciation = $this->fixedAssetService->calculateDepreciation($asset);

        $this->assertInstanceOf(FixedAssetDepreciation::class, $depreciation);
        $this->assertEquals(1800, $depreciation->amount); // (10000 - 1000) / 5 = 1800

        $asset->refresh();
        $this->assertEquals(1800, $asset->accumulated_depreciation);
        $this->assertEquals(8200, $asset->current_value); // 10000 - 1800
    }

    /**
     * Test calculating depreciation for fully depreciated asset returns null.
     */
    public function test_calculate_depreciation_for_fully_depreciated_asset_returns_null()
    {
        $asset = FixedAsset::create([
            'tenant_id' => $this->tenant->id,
            'asset_code' => 'FA-0004',
            'name' => 'Fully Depreciated Equipment',
            'purchase_date' => '2018-01-01',
            'purchase_cost' => 10000,
            'salvage_value' => 1000,
            'useful_life_years' => 5,
            'depreciation_method' => 'straight_line',
            'depreciation_start_date' => '2018-01-01',
            'accumulated_depreciation' => 9000,
            'is_active' => true,
        ]);

        $depreciation = $this->fixedAssetService->calculateDepreciation($asset);

        $this->assertNull($depreciation);
    }

    /**
     * Test calculating depreciation for inactive asset returns null.
     */
    public function test_calculate_depreciation_for_inactive_asset_returns_null()
    {
        $asset = FixedAsset::create([
            'tenant_id' => $this->tenant->id,
            'asset_code' => 'FA-0005',
            'name' => 'Inactive Asset',
            'purchase_date' => '2020-01-01',
            'purchase_cost' => 10000,
            'salvage_value' => 1000,
            'useful_life_years' => 5,
            'depreciation_method' => 'straight_line',
            'depreciation_start_date' => '2020-01-01',
            'is_active' => false,
        ]);

        $depreciation = $this->fixedAssetService->calculateDepreciation($asset);

        $this->assertNull($depreciation);
    }

    /**
     * Test disposing of a fixed asset.
     */
    public function test_dispose_fixed_asset()
    {
        // Create required accounting accounts
        Account::create([
            'tenant_id' => $this->tenant->id,
            'code' => '1200',
            'name' => ['ar' => 'Fixed Assets', 'en' => 'Fixed Assets'],
            'type' => 'asset',
            'is_group' => false,
            'status' => true,
        ]);

        Account::create([
            'tenant_id' => $this->tenant->id,
            'code' => '1201',
            'name' => ['ar' => 'Accumulated Depreciation', 'en' => 'Accumulated Depreciation'],
            'type' => 'asset',
            'is_group' => false,
            'status' => true,
        ]);

        Account::create([
            'tenant_id' => $this->tenant->id,
            'code' => '1101',
            'name' => ['ar' => 'Cash', 'en' => 'Cash'],
            'type' => 'asset',
            'is_group' => false,
            'status' => true,
        ]);

        Account::create([
            'tenant_id' => $this->tenant->id,
            'code' => '4200',
            'name' => ['ar' => 'Gain on Disposal', 'en' => 'Gain on Disposal'],
            'type' => 'revenue',
            'is_group' => false,
            'status' => true,
        ]);

        Account::create([
            'tenant_id' => $this->tenant->id,
            'code' => '5300',
            'name' => ['ar' => 'Loss on Disposal', 'en' => 'Loss on Disposal'],
            'type' => 'expense',
            'is_group' => false,
            'status' => true,
        ]);

        $asset = FixedAsset::create([
            'tenant_id' => $this->tenant->id,
            'asset_code' => 'FA-0006',
            'name' => 'Disposal Asset',
            'purchase_date' => '2024-01-01',
            'purchase_cost' => 10000,
            'salvage_value' => 1000,
            'useful_life_years' => 5,
            'depreciation_method' => 'straight_line',
            'depreciation_start_date' => '2024-01-01',
            'accumulated_depreciation' => 3000,
            'is_active' => true,
        ]);

        $data = [
            'disposal_date' => '2026-06-15',
            'disposal_reason' => 'Sold',
            'disposal_value' => 8000,
        ];

        $result = $this->fixedAssetService->disposeAsset($asset, $data);

        $this->assertInstanceOf(FixedAsset::class, $result);
        $this->assertFalse($result->is_active);
        $this->assertEquals('Sold', $result->disposal_reason);
        $this->assertEquals(8000, $result->disposal_value);
    }

    /**
     * Test asset code generation.
     */
    public function test_asset_code_generation()
    {
        // Create required accounting accounts
        Account::create([
            'tenant_id' => $this->tenant->id,
            'code' => '1200',
            'name' => ['ar' => 'Fixed Assets', 'en' => 'Fixed Assets'],
            'type' => 'asset',
            'is_group' => false,
            'status' => true,
        ]);

        Account::create([
            'tenant_id' => $this->tenant->id,
            'code' => '1101',
            'name' => ['ar' => 'Cash', 'en' => 'Cash'],
            'type' => 'asset',
            'is_group' => false,
            'status' => true,
        ]);

        $category = FixedAssetCategory::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Asset Code Category',
            'code' => 'FAC-002',
            'description' => 'Generated asset code category',
        ]);

        // First asset should get FA-00001
        $data1 = [
            'name' => 'Asset 1',
            'category_id' => $category->id,
            'purchase_date' => '2026-01-15',
            'purchase_cost' => 1000,
        ];

        $asset1 = $this->fixedAssetService->createAsset($data1);
        $this->assertEquals('FA-00001', $asset1->asset_code);

        // Second asset should get FA-00002
        $data2 = [
            'name' => 'Asset 2',
            'category_id' => $category->id,
            'purchase_date' => '2026-01-16',
            'purchase_cost' => 2000,
        ];

        $asset2 = $this->fixedAssetService->createAsset($data2);
        $this->assertEquals('FA-00002', $asset2->asset_code);
    }

    /**
     * Test creating asset with custom asset code.
     */
    public function test_create_asset_with_custom_code()
    {
        Account::create([
            'tenant_id' => $this->tenant->id,
            'code' => '1200',
            'name' => ['ar' => 'Fixed Assets', 'en' => 'Fixed Assets'],
            'type' => 'asset',
            'is_group' => false,
            'status' => true,
        ]);

        Account::create([
            'tenant_id' => $this->tenant->id,
            'code' => '1101',
            'name' => ['ar' => 'Cash', 'en' => 'Cash'],
            'type' => 'asset',
            'is_group' => false,
            'status' => true,
        ]);

        $category = FixedAssetCategory::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Custom Asset Category',
            'code' => 'FAC-003',
            'description' => 'Custom asset category',
        ]);

        $data = [
            'asset_code' => 'CUSTOM-001',
            'name' => 'Custom Asset',
            'category_id' => $category->id,
            'purchase_date' => '2026-01-15',
            'purchase_cost' => 1000,
        ];

        $asset = $this->fixedAssetService->createAsset($data);

        $this->assertEquals('CUSTOM-001', $asset->asset_code);
    }
}
