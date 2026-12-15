<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\InventoryService;
use App\Services\SalesService;
use Database\Seeders\StandardCOASeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AccountingAndAgingHttpTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $user;
    private Warehouse $warehouse;
    private Product $product;
    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
        ]);

        $this->tenant = Tenant::create([
            'name' => 'HTTP Audit Tenant',
            'domain' => 'http-audit.test',
            'status' => 'active',
            'subscription_starts_at' => now()->subDay(),
            'subscription_ends_at' => now()->addYear(),
        ]);

        setPermissionsTeamId($this->tenant->id);
        $role = Role::create(['name' => 'super-admin', 'tenant_id' => $this->tenant->id, 'guard_name' => 'web']);
        foreach (['view coa', 'manage accounting', 'view reports', 'view inventory', 'adjust stock'] as $perm) {
            $p = Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
            $role->givePermissionTo($p);
        }

        $this->user = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'is_owner' => true,
        ]);
        $this->user->assignRole($role);
        $this->actingAs($this->user);

        (new StandardCOASeeder())->seedForTenant($this->tenant->id);
        $this->artisan('accounts:install-mappings', ['--tenant' => $this->tenant->id])->assertExitCode(0);

        $this->warehouse = Warehouse::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'WH 1',
            'location' => 'Riyadh',
            'is_active' => true,
        ]);

        $this->product = Product::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Item 1',
            'sku' => 'HTTP-001',
            'cost_price' => 100,
            'sell_price' => 200,
            'reorder_level' => 1,
            'is_active' => true,
        ]);

        $this->customer = Customer::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Cust 1',
            'email' => 'cust1@http-audit.test',
            'phone' => '0500000001',
        ]);
    }

    public function test_aging_receivable_page_returns_200_and_nets_unallocated_returns(): void
    {
        app(InventoryService::class)->adjustStock($this->product->id, $this->warehouse->id, 10, 'purchase', 'Init', null, null, 100.0);

        $sales = app(SalesService::class);
        $inv = $sales->createDraftInvoice([
            'customer_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'date' => '2026-06-01',
            'payment_method' => 'credit',
            'paid_amount' => 0,
            'items' => [
                ['product_id' => $this->product->id, 'quantity' => 5, 'unit_price' => 200],
            ],
        ], $this->tenant->id);
        $sales->completeInvoice($inv);

        $sales->createAndProcessReturn([
            'customer_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'date' => '2026-06-02',
            'items' => [
                ['product_id' => $this->product->id, 'quantity' => 1, 'unit_price' => 200],
            ],
        ], $this->tenant->id);

        $response = $this->get(route('tenant.reports.aging-receivable'));
        $response->assertStatus(200);
        $response->assertSee('800.00');
    }

    public function test_account_mappings_page_returns_200_and_saves(): void
    {
        $response = $this->get(route('tenant.accounting.mappings.index'));
        $response->assertStatus(200);
        $response->assertSee('revenue');

        $revAcc = Account::where('tenant_id', $this->tenant->id)->where('code', '4100')->firstOrFail();

        $post = $this->post(route('tenant.accounting.mappings.update'), [
            'mappings' => ['revenue' => $revAcc->id],
        ]);
        $post->assertRedirect();
    }

    public function test_reset_is_a_noop_on_fresh_seeded_tenant(): void
    {
        $resolver = app(\App\Services\AccountResolver::class);

        // Pin canonical codes explicitly (not just before == after)
        $this->assertSame('1104', $resolver->inventoryRaw(null, null, $this->tenant->id)->code);
        $this->assertSame('3200', $resolver->retainedEarnings(null, null, $this->tenant->id)->code);

        $before = \App\Models\AccountMapping::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->id)
            ->whereNull('product_category_id')
            ->whereNull('warehouse_id')
            ->orderBy('key')
            ->pluck('account_id', 'key')
            ->all();

        $this->assertCount(16, $before);

        $this->post(route('tenant.accounting.mappings.install-defaults'))->assertRedirect();

        $after = \App\Models\AccountMapping::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->id)
            ->whereNull('product_category_id')
            ->whereNull('warehouse_id')
            ->orderBy('key')
            ->pluck('account_id', 'key')
            ->all();

        $this->assertSame($before, $after, 'Resetting a fresh seeded tenant must not change any mapping');
        $this->assertSame('1104', $resolver->inventoryRaw(null, null, $this->tenant->id)->code);
        $this->assertSame('3200', $resolver->retainedEarnings(null, null, $this->tenant->id)->code);
    }

    public function test_only_one_active_retained_earnings_account_exists(): void
    {
        $retainedAccounts = Account::where('tenant_id', $this->tenant->id)
            ->where('status', true)
            ->get()
            ->filter(fn (Account $a) => $a->getTranslation('name', 'ar', false) === 'الأرباح المرحلة');

        $this->assertCount(1, $retainedAccounts);
        $this->assertSame('3200', $retainedAccounts->first()->code);
    }

    public function test_consolidation_migration_handles_unposted_and_posted_3900_and_reset_guard(): void
    {
        // --- Branch A: Legacy tenant with 3900 having NO postings ---
        $tenantUnposted = Tenant::create([
            'name' => 'Legacy Unposted Tenant',
            'domain' => 'legacy-unposted.test',
            'status' => 'active',
        ]);
        (new StandardCOASeeder())->seedForTenant($tenantUnposted->id);
        $this->artisan('accounts:install-mappings', ['--tenant' => $tenantUnposted->id])->assertExitCode(0);

        $u3200 = Account::withoutGlobalScopes()->where('tenant_id', $tenantUnposted->id)->where('code', '3200')->firstOrFail();
        $u3200->update(['name' => ['ar' => 'احتياطيات وأرباح محتجزة', 'en' => 'Reserves']]);
        $u3900 = Account::withoutGlobalScopes()->create([
            'tenant_id' => $tenantUnposted->id,
            'parent_id' => $u3200->parent_id,
            'code' => '3900',
            'name' => ['ar' => 'الأرباح المرحلة', 'en' => 'Retained Earnings'],
            'type' => 'equity',
            'is_group' => false,
            'status' => true,
        ]);
        \App\Models\AccountMapping::withoutGlobalScopes()
            ->where('tenant_id', $tenantUnposted->id)
            ->where('key', 'retained_earnings')
            ->update(['account_id' => $u3900->id]);

        // --- Branch B: Legacy tenant with 3900 HAVING posted journal lines ---
        $tenantPosted = Tenant::create([
            'name' => 'Legacy Posted Tenant',
            'domain' => 'legacy-posted.test',
            'status' => 'active',
        ]);
        (new StandardCOASeeder())->seedForTenant($tenantPosted->id);
        $this->artisan('accounts:install-mappings', ['--tenant' => $tenantPosted->id])->assertExitCode(0);

        $p3200 = Account::withoutGlobalScopes()->where('tenant_id', $tenantPosted->id)->where('code', '3200')->firstOrFail();
        $p3200->update(['name' => ['ar' => 'احتياطيات وأرباح محتجزة', 'en' => 'Reserves']]);
        $p3900 = Account::withoutGlobalScopes()->create([
            'tenant_id' => $tenantPosted->id,
            'parent_id' => $p3200->parent_id,
            'code' => '3900',
            'name' => ['ar' => 'الأرباح المرحلة', 'en' => 'Retained Earnings'],
            'type' => 'equity',
            'is_group' => false,
            'status' => true,
        ]);
        \App\Models\AccountMapping::withoutGlobalScopes()
            ->where('tenant_id', $tenantPosted->id)
            ->where('key', 'retained_earnings')
            ->update(['account_id' => $p3900->id]);

        $pCash = Account::withoutGlobalScopes()->where('tenant_id', $tenantPosted->id)->where('code', '1101')->firstOrFail();
        $entry = \App\Models\JournalEntry::withoutGlobalScopes()->create([
            'tenant_id' => $tenantPosted->id,
            'date' => '2026-01-31',
            'reference_no' => 'CLOSE-LEGACY',
            'description' => 'Legacy close',
            'type' => 'auto',
            'user_id' => null,
        ]);
        \App\Models\JournalItem::create(['journal_entry_id' => $entry->id, 'account_id' => $pCash->id, 'debit' => 500, 'credit' => 0]);
        \App\Models\JournalItem::create(['journal_entry_id' => $entry->id, 'account_id' => $p3900->id, 'debit' => 0, 'credit' => 500]);

        // Run the consolidation migration directly on this seeded legacy state
        $migration = require database_path('migrations/2026_08_11_000000_consolidate_retained_earnings_to_3200.php');
        $migration->up();

        // Assert Branch A (unposted): 3900 removed, 3200 renamed to الأرباح المرحلة, retained_earnings points to 3200
        $this->assertNull(Account::withoutGlobalScopes()->where('tenant_id', $tenantUnposted->id)->where('code', '3900')->first());
        $this->assertSame('الأرباح المرحلة', $u3200->fresh()->getTranslation('name', 'ar', false));
        $uMapped = \App\Models\AccountMapping::withoutGlobalScopes()
            ->where('tenant_id', $tenantUnposted->id)
            ->where('key', 'retained_earnings')
            ->firstOrFail();
        $this->assertSame($u3200->id, (int) $uMapped->account_id);

        // Assert Branch B (posted): 3900 kept & renamed distinctly, 3200 renamed to الأرباح المرحلة, mapping stayed on 3900
        $p3900Fresh = Account::withoutGlobalScopes()->where('tenant_id', $tenantPosted->id)->where('code', '3900')->firstOrFail();
        $this->assertNotSame('الأرباح المرحلة', $p3900Fresh->getTranslation('name', 'ar', false));
        $this->assertSame('الأرباح المرحلة', $p3200->fresh()->getTranslation('name', 'ar', false));
        $pMapped = \App\Models\AccountMapping::withoutGlobalScopes()
            ->where('tenant_id', $tenantPosted->id)
            ->where('key', 'retained_earnings')
            ->firstOrFail();
        $this->assertSame($p3900->id, (int) $pMapped->account_id);

        // Assert Reset (overwrite: true) does NOT split balances by overwriting posted 3900 -> 3200
        $resolver = app(\App\Services\AccountResolver::class);
        $resolver->installDefaultsForTenant($tenantPosted->id, true);
        $pMappedAfterReset = \App\Models\AccountMapping::withoutGlobalScopes()
            ->where('tenant_id', $tenantPosted->id)
            ->where('key', 'retained_earnings')
            ->firstOrFail();
        $this->assertSame($p3900->id, (int) $pMappedAfterReset->account_id);
        $this->assertNotEmpty($resolver->getLastSkippedKeys());
        $this->assertSame('retained_earnings', $resolver->getLastSkippedKeys()[0]['key']);
    }

    public function test_reset_still_overwrites_an_edited_key(): void
    {
        $acc5101 = Account::where('tenant_id', $this->tenant->id)->where('code', '5101')->firstOrFail();
        $acc5102 = Account::where('tenant_id', $this->tenant->id)->where('code', '5102')->firstOrFail();

        $this->post(route('tenant.accounting.mappings.update'), [
            'mappings' => ['inventory_adjustment' => $acc5101->id],
        ])->assertRedirect();

        $this->assertSame(
            $acc5101->id,
            app(\App\Services\AccountResolver::class)->inventoryAdjustment(null, null, $this->tenant->id)->id
        );

        $this->post(route('tenant.accounting.mappings.install-defaults'))->assertRedirect();

        $this->assertSame(
            $acc5102->id,
            app(\App\Services\AccountResolver::class)->inventoryAdjustment(null, null, $this->tenant->id)->id
        );
    }

    public function test_inventory_adjust_insufficient_stock_returns_422_with_message(): void
    {
        app(InventoryService::class)->adjustStock($this->product->id, $this->warehouse->id, 2, 'purchase', 'Init', null, null, 100.0);

        $response = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->postJson(route('tenant.inventory.adjust'), [
                'product_id' => $this->product->id,
                'warehouse_id' => $this->warehouse->id,
                'quantity' => -5,
                'type' => 'damage',
                'notes' => 'Too much',
            ]);

        $response->assertStatus(422);
        $response->assertJsonStructure(['message']);
    }
}
