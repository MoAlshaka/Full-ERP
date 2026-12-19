<?php

namespace Tests\Feature;

use App\Exceptions\MissingAccountMappingException;
use App\Models\Account;
use App\Models\AccountMapping;
use App\Models\Department;
use App\Models\Employee;
use App\Models\FixedAsset;
use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\JournalEntry;
use App\Models\JournalItem;
use App\Models\Product;
use App\Models\ProductionOrder;
use App\Models\PurchaseInvoice;
use App\Models\SalesInvoice;
use App\Models\Tenant;
use App\Models\TenantSetting;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\AccountingService;
use App\Services\AccountResolver;
use App\Services\DashboardService;
use App\Services\FixedAssetService;
use App\Services\HrService;
use App\Services\InventoryService;
use App\Services\ProductService;
use App\Support\RetainedEarningsConsolidation;
use Carbon\Carbon;
use Database\Seeders\StandardCOASeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TwelveTasksBriefTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $user;
    private Warehouse $warehouse;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
        ]);

        $this->tenant = Tenant::create([
            'name' => 'Brief Test Tenant',
            'domain' => 'brief-test.test',
            'status' => 'active',
            'subscription_starts_at' => now()->subDay(),
            'subscription_ends_at' => now()->addYear(),
        ]);

        setPermissionsTeamId($this->tenant->id);
        $role = Role::create(['name' => 'super-admin', 'tenant_id' => $this->tenant->id, 'guard_name' => 'web']);
        foreach (['view coa', 'manage accounting', 'view reports', 'create voucher', 'view inventory', 'adjust stock'] as $perm) {
            $role->givePermissionTo(Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']));
        }

        $this->user = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'is_owner' => true,
        ]);
        $this->user->assignRole($role);
        $this->actingAs($this->user);

        StandardCOASeeder::seedForTenant($this->tenant->id);
        app(AccountResolver::class)->installDefaultsForTenant($this->tenant->id, false);

        $this->warehouse = Warehouse::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'WH Brief',
            'location' => 'Riyadh',
            'is_active' => true,
        ]);

        $this->product = Product::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Item Brief',
            'sku' => 'BRF-001',
            'cost_price' => 50,
            'sell_price' => 100,
            'reorder_level' => 5,
            'status' => 1,
        ]);
    }

    private function createCustomAccount(string $code, string $type, string $nameEn, string $nameAr): Account
    {
        return Account::create([
            'tenant_id' => $this->tenant->id,
            'code' => $code,
            'name' => ['en' => $nameEn, 'ar' => $nameAr],
            'type' => $type,
            'is_group' => false,
            'status' => true,
        ]);
    }

    private function remap(string $key, Account $account): void
    {
        AccountMapping::withoutGlobalScopes()->updateOrCreate(
            [
                'tenant_id' => $this->tenant->id,
                'scope_hash' => AccountMapping::makeScopeHash($key, null, null),
            ],
            [
                'key' => $key,
                'product_category_id' => null,
                'warehouse_id' => null,
                'account_id' => $account->id,
            ]
        );
        app(AccountResolver::class)->clearCache($this->tenant->id);
    }

    // --- Task 1 Tests ---

    public function test_task1_payroll_respects_remapped_cash_account(): void
    {
        $customCash = $this->createCustomAccount('1191', 'asset', 'Petty Cash', 'عهدة نقدية');
        $this->remap('cash', $customCash);

        $dept = Department::create(['tenant_id' => $this->tenant->id, 'name' => 'OPS']);
        $emp = Employee::create([
            'tenant_id' => $this->tenant->id,
            'department_id' => $dept->id,
            'name' => 'Ahmed',
            'email' => 'ahmed@brief.test',
            'basic_salary' => 3000,
            'hire_date' => '2026-01-01',
            'status' => 'active',
        ]);

        $hr = app(HrService::class);
        $payroll = $hr->processPayroll([
            'employee_id' => $emp->id,
            'month' => 6,
            'year' => 2026,
            'skip_attendance_deduction' => true,
        ]);
        $hr->payPayroll($payroll, 'cash');

        $entry = JournalEntry::with('items.account')->where('reference_no', 'PAY-' . $payroll->id)->firstOrFail();
        $creditLine = $entry->items->first(fn ($i) => (float) $i->credit > 0);
        $this->assertSame($customCash->id, $creditLine->account_id);
        $this->assertNotContains('1101', $entry->items->pluck('account.code')->all());
    }

    public function test_task1_fixed_asset_bought_by_bank_credits_bank_not_cash(): void
    {
        $customBank = $this->createCustomAccount('1188', 'asset', 'SNB Bank', 'بنك الأهلي');
        $this->remap('bank', $customBank);

        $asset = app(FixedAssetService::class)->createAsset([
            'name' => 'Delivery Van',
            'purchase_date' => '2026-06-10',
            'purchase_cost' => 50000,
            'payment_method' => 'bank',
            'useful_life_years' => 5,
        ]);

        $entry = JournalEntry::with('items.account')->where('reference_no', $asset->asset_code)->firstOrFail();
        $creditLine = $entry->items->first(fn ($i) => (float) $i->credit > 0);
        $this->assertSame($customBank->id, $creditLine->account_id);
        $this->assertNotContains('1101', $entry->items->pluck('account.code')->all());
    }

    public function test_task1_disposal_gain_and_loss_use_resolver(): void
    {
        $customGain = $this->createCustomAccount('4299', 'revenue', 'Other Disposal Gain', 'أرباح استبعاد خاصة');
        $this->remap('asset_disposal_gain', $customGain);

        $fa = app(FixedAssetService::class);
        $assetGain = $fa->createAsset([
            'name' => 'Machine A',
            'purchase_date' => '2025-01-01',
            'purchase_cost' => 10000,
            'payment_method' => 'cash',
            'useful_life_years' => 5,
        ]);
        $fa->disposeAsset($assetGain, ['disposal_date' => '2026-06-01', 'disposal_value' => 12000]);

        $gainEntry = JournalEntry::with('items.account')->where('reference_no', 'DISP-' . $assetGain->asset_code)->firstOrFail();
        $this->assertEqualsWithDelta((float) $gainEntry->items->sum('debit'), (float) $gainEntry->items->sum('credit'), 0.001);
        $this->assertContains('4299', $gainEntry->items->pluck('account.code')->all());

        $assetLoss = $fa->createAsset([
            'name' => 'Machine B',
            'purchase_date' => '2025-01-01',
            'purchase_cost' => 10000,
            'payment_method' => 'cash',
            'useful_life_years' => 5,
        ]);
        $fa->disposeAsset($assetLoss, ['disposal_date' => '2026-06-01', 'disposal_value' => 4000]);

        $lossEntry = JournalEntry::with('items.account')->where('reference_no', 'DISP-' . $assetLoss->asset_code)->firstOrFail();
        $this->assertEqualsWithDelta((float) $lossEntry->items->sum('debit'), (float) $lossEntry->items->sum('credit'), 0.001);
        $this->assertContains('5300', $lossEntry->items->pluck('account.code')->all());
    }

    public function test_task1_missing_key_throws_when_tenant_has_mappings_and_falls_back_when_empty(): void
    {
        $assetService = app(FixedAssetService::class);

        // Tenant with mappings but missing fixed_asset_cost -> throws MissingAccountMappingException naming key
        AccountMapping::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->id)
            ->where('key', 'fixed_asset_cost')
            ->delete();
        app(AccountResolver::class)->clearCache($this->tenant->id);

        try {
            $assetService->createAsset([
                'name' => 'Fail Asset',
                'purchase_date' => '2026-06-10',
                'purchase_cost' => 1000,
                'useful_life_years' => 5,
            ]);
            $this->fail('Expected MissingAccountMappingException');
        } catch (MissingAccountMappingException $e) {
            $this->assertStringContainsString('fixed_asset_cost', $e->getMessage());
        }

        // Tenant with NO mappings at all -> falls back to legacy codes and posts
        AccountMapping::withoutGlobalScopes()->where('tenant_id', $this->tenant->id)->delete();
        app(AccountResolver::class)->clearCache($this->tenant->id);

        $fallbackAsset = $assetService->createAsset([
            'name' => 'Legacy Fallback Asset',
            'purchase_date' => '2026-06-10',
            'purchase_cost' => 1000,
            'useful_life_years' => 5,
        ]);
        $this->assertNotNull($fallbackAsset->id);
        $this->assertDatabaseHas('journal_entries', ['reference_no' => $fallbackAsset->asset_code]);
    }

    public function test_task1_voucher_create_includes_remapped_bank_and_excludes_control_accounts(): void
    {
        $customBank = $this->createCustomAccount('1199', 'asset', 'Al Rajhi Bank', 'مصرف الراجحي');
        $this->remap('bank', $customBank);

        $response = $this->get(route('tenant.vouchers.create'));
        $response->assertStatus(200);
        $safes = $response->viewData('safes');
        $codes = $safes->pluck('code')->all();

        $this->assertContains('1199', $codes);
        $this->assertNotContains('1103', $codes);
        $this->assertNotContains('2101', $codes);
    }

    // --- Task 3 Test ---

    public function test_task3_cash_flow_reports_unreconciled_instead_of_plug(): void
    {
        $accounting = app(AccountingService::class);
        $cashAcc = Account::where('tenant_id', $this->tenant->id)->where('code', '1101')->firstOrFail();
        $revAcc = Account::where('tenant_id', $this->tenant->id)->where('code', '4100')->firstOrFail();
        $expAcc = Account::where('tenant_id', $this->tenant->id)->where('code', '6300')->firstOrFail();
        $capAcc = Account::where('tenant_id', $this->tenant->id)->where('code', '3100')->firstOrFail();

        // Clean scenario -> unreconciled is 0.0 and reconciled is true
        $accounting->createEntry('2026-07-05', 'Sale', [
            ['account_id' => $cashAcc->id, 'debit' => 100, 'credit' => 0],
            ['account_id' => $revAcc->id, 'debit' => 0, 'credit' => 100],
        ], 'T3-CLEAN');

        $cfClean = $accounting->getCashFlowStatement('2026-07-01', '2026-07-31');
        $this->assertTrue($cfClean['indirect']['reconciled']);
        $this->assertEqualsWithDelta(0.0, $cfClean['indirect']['unreconciled'], 0.001);

        // Compound entry mixing Cash (1101), Fixed Asset (1202 -> investing), and Expense (6300 -> operating)
        // causes an explicit unreconciled difference (NO NON-CASH plug row!)
        $fixedAcc = Account::where('tenant_id', $this->tenant->id)->where('code', '1202')->firstOrFail();
        $accounting->createEntry('2026-07-10', 'Mixed asset + expense cash payment', [
            ['account_id' => $fixedAcc->id, 'debit' => 500, 'credit' => 0],
            ['account_id' => $expAcc->id, 'debit' => 75, 'credit' => 0],
            ['account_id' => $cashAcc->id, 'debit' => 0, 'credit' => 575],
        ], 'T3-MIXED');

        $cfMixed = $accounting->getCashFlowStatement('2026-07-01', '2026-07-31');
        $this->assertFalse($cfMixed['indirect']['reconciled']);
        $this->assertEqualsWithDelta(75.0, $cfMixed['indirect']['unreconciled'], 0.001);
        $this->assertNotContains('NON-CASH', array_column($cfMixed['indirect']['adjustments'], 'code'));
    }

    // --- Task 4 Test ---

    public function test_task4_mappings_reset_renders_persistent_skipped_panel(): void
    {
        // Clean tenant: no skipped panel
        $clean = $this->followingRedirects()->post(route('tenant.accounting.mappings.install-defaults'));
        $clean->assertStatus(200);
        $clean->assertDontSee('mappings-skipped-panel');

        // Posted mapping: remap expense_default to 6100 and post an entry on it
        $acc6100 = Account::where('tenant_id', $this->tenant->id)->where('code', '6100')->firstOrFail();
        $cashAcc = Account::where('tenant_id', $this->tenant->id)->where('code', '1101')->firstOrFail();
        $this->remap('expense_default', $acc6100);

        app(AccountingService::class)->createEntry('2026-07-10', 'Posted exp', [
            ['account_id' => $acc6100->id, 'debit' => 10, 'credit' => 0],
            ['account_id' => $cashAcc->id, 'debit' => 0, 'credit' => 10],
        ], 'T4-EXP');

        $resp = $this->followingRedirects()->post(route('tenant.accounting.mappings.install-defaults'));
        $resp->assertStatus(200);
        $resp->assertSee('mappings-skipped-panel');
        $resp->assertSee('expense_default');
        $resp->assertSee('6100');
    }

    // --- Task 5 Test ---

    public function test_task5_consolidation_is_idempotent_and_all_three_migrations_delegate(): void
    {
        $m1 = file_get_contents(database_path('migrations/2026_08_11_000000_consolidate_retained_earnings_to_3200.php'));
        $m2 = file_get_contents(database_path('migrations/2026_08_12_000000_ensure_3200_canonical_name_and_clear_cache.php'));
        $m3 = file_get_contents(database_path('migrations/2026_08_13_000000_cleanup_unposted_3900_accounts.php'));

        foreach ([$m1, $m2, $m3] as $src) {
            $this->assertStringContainsString('RetainedEarningsConsolidation::run()', $src);
        }

        RetainedEarningsConsolidation::run();
        $countAfterFirst = Account::withoutGlobalScopes()->where('tenant_id', $this->tenant->id)->count();
        RetainedEarningsConsolidation::run();
        $countAfterSecond = Account::withoutGlobalScopes()->where('tenant_id', $this->tenant->id)->count();

        $this->assertSame($countAfterFirst, $countAfterSecond);
    }

    // --- Tasks 7, 8, 9, 10 Tests ---

    public function test_tasks_7_8_9_10_dashboard_ledger_cards_active_orders_and_march_31_labels(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 3, 31, 12, 0, 0));

        try {
            $cashAcc = Account::where('tenant_id', $this->tenant->id)->where('code', '1101')->firstOrFail();
            $revAcc = Account::where('tenant_id', $this->tenant->id)->where('code', '4100')->firstOrFail();
            $expAcc = Account::where('tenant_id', $this->tenant->id)->where('code', '6300')->firstOrFail();

            // Previous month (Feb 2026): revenue 100
            app(AccountingService::class)->createEntry('2026-02-15', 'Feb rev', [
                ['account_id' => $cashAcc->id, 'debit' => 100, 'credit' => 0],
                ['account_id' => $revAcc->id, 'debit' => 0, 'credit' => 100],
            ], 'T7-FEB');

            // Current month (Mar 2026): revenue 150 (+50.0%) and expense 40
            app(AccountingService::class)->createEntry('2026-03-10', 'Mar rev', [
                ['account_id' => $cashAcc->id, 'debit' => 150, 'credit' => 0],
                ['account_id' => $revAcc->id, 'debit' => 0, 'credit' => 150],
            ], 'T7-MAR');
            app(AccountingService::class)->createEntry('2026-03-12', 'Mar exp', [
                ['account_id' => $expAcc->id, 'debit' => 40, 'credit' => 0],
                ['account_id' => $cashAcc->id, 'debit' => 0, 'credit' => 40],
            ], 'T8-EXP');

            // 9 completed + 6 pending production orders -> active count must be 6
            for ($i = 1; $i <= 9; $i++) {
                ProductionOrder::create([
                    'tenant_id' => $this->tenant->id,
                    'order_no' => "COMP-{$i}",
                    'product_id' => $this->product->id,
                    'warehouse_id' => $this->warehouse->id,
                    'quantity' => 1,
                    'labor_cost_per_unit' => 0,
                    'status' => 'completed',
                ]);
            }
            for ($i = 1; $i <= 6; $i++) {
                ProductionOrder::create([
                    'tenant_id' => $this->tenant->id,
                    'order_no' => "PEND-{$i}",
                    'product_id' => $this->product->id,
                    'warehouse_id' => $this->warehouse->id,
                    'quantity' => 1,
                    'labor_cost_per_unit' => 0,
                    'status' => 'pending',
                ]);
            }

            $data = app(DashboardService::class)->getDashboardData($this->tenant->id);

            $this->assertEqualsWithDelta(150.0, $data['monthRevenue'], 0.001);
            $this->assertEqualsWithDelta(50.0, $data['monthRevenueChange'], 0.1);
            $this->assertEqualsWithDelta(40.0, $data['operatingExpenses'], 0.001);
            $this->assertSame(6, $data['productionCount']);
            $this->assertCount(6, array_unique($data['months']));
            $this->assertEqualsWithDelta($data['totalPurchases'], end($data['purchasesData']), 0.001);

            // Financial cards equal ledger balances
            $this->assertEqualsWithDelta(210.0, $data['financialCards']['cash'], 0.001);
        } finally {
            Carbon::setTestNow();
        }
    }

    // --- Task 11 Test ---

    public function test_task11_adjust_stock_blocks_negative_and_splits_stock_errors(): void
    {
        $inv = app(InventoryService::class);
        $inv->adjustStock($this->product->id, $this->warehouse->id, 2, 'purchase', 'Init', null, null, 50.0);

        // Default allowNegative=false throws and writes no movement row
        $beforeCount = InventoryMovement::where('product_id', $this->product->id)->count();
        try {
            $inv->adjustStock($this->product->id, $this->warehouse->id, -5, 'adjustment', 'Too much');
            $this->fail('Expected RuntimeException for negative stock');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('Item Brief', $e->getMessage());
        }
        $this->assertSame($beforeCount, InventoryMovement::where('product_id', $this->product->id)->count());

        // With allowNegative=true succeeds and product moves into negativeStockProducts, NOT lowStockProducts
        $inv->adjustStock($this->product->id, $this->warehouse->id, -5, 'opening', 'Allow negative', null, null, null, true);

        $ps = app(ProductService::class);
        $lowIds = $ps->getLowStockProducts()->pluck('id')->all();
        $negIds = $ps->getNegativeStockProducts()->pluck('id')->all();

        $this->assertNotContains($this->product->id, $lowIds);
        $this->assertContains($this->product->id, $negIds);
    }

    // --- Task 12 Banner Test ---

    public function test_task12_demo_banner_only_renders_for_demo_tenant(): void
    {
        // Normal tenant has no banner
        $normal = $this->get(route('tenant.dashboard'));
        $normal->assertStatus(200);
        $normal->assertDontSee('demo-data-banner');

        // Demo tenant shows banner
        TenantSetting::set('demo_data', '1', $this->tenant->id);
        $demo = $this->get(route('tenant.dashboard'));
        $demo->assertStatus(200);
        $demo->assertSee('demo-data-banner');
    }
}
