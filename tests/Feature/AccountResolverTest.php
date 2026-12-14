<?php

namespace Tests\Feature;

use App\Exceptions\MissingAccountMappingException;
use App\Models\Account;
use App\Models\AccountMapping;
use App\Models\Category;
use App\Models\Customer;
use App\Models\InventoryMovement;
use App\Models\JournalEntry;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\AccountResolver;
use App\Services\InventoryService;
use App\Services\SalesService;
use Database\Seeders\StandardCOASeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AccountResolverTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;
    protected User $owner;
    protected Warehouse $warehouse;
    protected Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create(['name' => 'Resolver Test Co']);
        $this->owner = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'is_owner' => true,
        ]);

        Auth::login($this->owner);
        setPermissionsTeamId($this->tenant->id);

        StandardCOASeeder::seedForTenant($this->tenant->id);

        $this->warehouse = Warehouse::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->customer = Customer::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Resolver Customer',
            'current_balance' => 0,
            'status' => true,
        ]);
    }

    public function test_default_mapping_reproduces_current_behaviour(): void
    {
        $this->artisan('accounts:install-mappings')->assertExitCode(0);
        // Idempotent second run inserts nothing
        $this->artisan('accounts:install-mappings')->assertExitCode(0);

        $product = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
            'cost_price' => 40,
            'selling_price' => 100,
        ]);

        $inventory = app(InventoryService::class);
        $inventory->adjustStock($product->id, $this->warehouse->id, 20, 'opening', 'Seed');

        $salesService = app(SalesService::class);
        $invoice = $salesService->createDraftInvoice([
            'customer_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'date' => '2026-12-14',
            'payment_method' => 'credit',
            'paid_amount' => 0,
            'tax_amount' => 15,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 100],
            ],
        ], $this->tenant->id);

        $salesService->completeInvoice($invoice);

        $saleEntry = JournalEntry::with('items.account')
            ->where('reference_no', $invoice->invoice_no)
            ->firstOrFail();

        $cogsEntry = JournalEntry::with('items.account')
            ->where('reference_no', 'COGS-' . $invoice->invoice_no)
            ->firstOrFail();

        $saleCodes = $saleEntry->items->pluck('account.code')->sort()->values()->all();
        $cogsCodes = $cogsEntry->items->pluck('account.code')->sort()->values()->all();

        $this->assertEquals(['1103', '2102', '4100'], $saleCodes);
        $this->assertEquals(['1104', '5100'], $cogsCodes);
    }

    public function test_category_override_routes_revenue_to_the_mapped_account(): void
    {
        $this->artisan('accounts:install-mappings')->assertExitCode(0);

        $category = Category::create([
            'tenant_id' => $this->tenant->id,
            'name' => ['ar' => 'إلكترونيات', 'en' => 'Electronics'],
            'status' => true,
        ]);

        $revenueParent = Account::where('tenant_id', $this->tenant->id)->where('code', '4000')->first();
        $altRevenue = Account::create([
            'tenant_id' => $this->tenant->id,
            'parent_id' => $revenueParent?->id,
            'code' => '4110',
            'name' => ['ar' => 'إيرادات الإلكترونيات', 'en' => 'Electronics Revenue'],
            'type' => 'revenue',
            'is_group' => false,
            'status' => true,
        ]);

        AccountMapping::create([
            'tenant_id' => $this->tenant->id,
            'key' => 'revenue',
            'product_category_id' => $category->id,
            'warehouse_id' => null,
            'account_id' => $altRevenue->id,
        ]);

        app(AccountResolver::class)->clearCache($this->tenant->id);

        $product = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
            'category_id' => $category->id,
            'cost_price' => 50,
            'selling_price' => 200,
        ]);

        app(InventoryService::class)->adjustStock($product->id, $this->warehouse->id, 10, 'opening', 'Seed');

        $salesService = app(SalesService::class);
        $invoice = $salesService->createDraftInvoice([
            'customer_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'date' => '2026-12-14',
            'payment_method' => 'credit',
            'paid_amount' => 0,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 200],
            ],
        ], $this->tenant->id);

        $salesService->completeInvoice($invoice);

        $saleEntry = JournalEntry::with('items.account')
            ->where('reference_no', $invoice->invoice_no)
            ->firstOrFail();

        $credited4110 = $saleEntry->items->first(fn ($i) => $i->account->code === '4110' && (float) $i->credit > 0);
        $any4100 = $saleEntry->items->first(fn ($i) => $i->account->code === '4100');

        $this->assertNotNull($credited4110, 'Expected journal entry to credit category-overridden account 4110.');
        $this->assertEquals(400.0, (float) $credited4110->credit);
        $this->assertNull($any4100, 'Expected no journal line on default revenue account 4100.');
    }

    public function test_missing_mapping_throws_a_named_exception(): void
    {
        $this->artisan('accounts:install-mappings')->assertExitCode(0);

        // Remove the revenue mapping for this tenant
        AccountMapping::where('tenant_id', $this->tenant->id)
            ->where('key', 'revenue')
            ->delete();
        app(AccountResolver::class)->clearCache($this->tenant->id);

        $product = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
            'cost_price' => 30,
            'selling_price' => 100,
        ]);

        app(InventoryService::class)->adjustStock($product->id, $this->warehouse->id, 10, 'opening', 'Seed');

        $salesService = app(SalesService::class);
        $invoice = $salesService->createDraftInvoice([
            'customer_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'date' => '2026-12-14',
            'payment_method' => 'credit',
            'paid_amount' => 0,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 100],
            ],
        ], $this->tenant->id);

        $movementsBefore = InventoryMovement::where('product_id', $product->id)->count();
        $entriesBefore = JournalEntry::count();

        try {
            $salesService->completeInvoice($invoice);
            $this->fail('Expected MissingAccountMappingException was not thrown.');
        } catch (MissingAccountMappingException $e) {
            $this->assertStringContainsString('revenue', $e->getMessage());
        }

        $this->assertEquals($entriesBefore, JournalEntry::count(), 'No journal entry should be written on missing mapping.');
        $this->assertEquals($movementsBefore, InventoryMovement::where('product_id', $product->id)->count(), 'No stock movement should be written on missing mapping.');
        $this->assertEquals('draft', $invoice->fresh()->status);
    }

    public function test_verify_command_fails_when_a_mapping_is_missing(): void
    {
        $this->artisan('accounts:install-mappings')->assertExitCode(0);
        $this->artisan('accounts:verify')->assertExitCode(0);

        AccountMapping::where('tenant_id', $this->tenant->id)
            ->where('key', 'cogs')
            ->delete();

        $exitCode = Artisan::call('accounts:verify');
        $output = Artisan::output();

        $this->assertEquals(1, $exitCode);
        $this->assertStringContainsString('Resolver Test Co', $output);
        $this->assertStringContainsString('cogs', $output);
    }
}
