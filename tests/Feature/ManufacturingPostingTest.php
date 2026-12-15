<?php

namespace Tests\Feature;

use App\Exceptions\MissingAccountMappingException;
use App\Models\Account;
use App\Models\AccountMapping;
use App\Models\BOM;
use App\Models\BOMItem;
use App\Models\InventoryMovement;
use App\Models\JournalEntry;
use App\Models\Product;
use App\Models\ProductionOrder;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\AccountResolver;
use App\Services\InventoryService;
use App\Services\ManufacturingService;
use Database\Seeders\StandardCOASeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManufacturingPostingTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $user;
    private Warehouse $warehouse;
    private Product $raw;
    private Product $finished;
    private ManufacturingService $mfg;
    private InventoryService $inv;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'MFG Tenant',
            'domain' => 'mfg.test',
            'status' => 'active',
        ]);

        $this->user = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'is_owner' => true,
        ]);

        $this->actingAs($this->user);

        (new StandardCOASeeder())->seedForTenant($this->tenant->id);
        $this->artisan('accounts:install-mappings', ['--tenant' => $this->tenant->id])->assertExitCode(0);

        $this->warehouse = Warehouse::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Factory WH',
            'location' => 'Jeddah',
            'is_active' => true,
        ]);

        $this->raw = Product::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Steel Sheet',
            'sku' => 'RAW-001',
            'cost_price' => 10,
            'sell_price' => 15,
            'reorder_level' => 5,
            'is_active' => true,
        ]);

        $this->finished = Product::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Cabinet',
            'sku' => 'FIN-001',
            'cost_price' => 0,
            'sell_price' => 100,
            'reorder_level' => 2,
            'is_active' => true,
        ]);

        $bom = BOM::create([
            'tenant_id' => $this->tenant->id,
            'product_id' => $this->finished->id,
        ]);

        BOMItem::create([
            'bom_id' => $bom->id,
            'product_id' => $this->raw->id,
            'quantity' => 2,
            'waste_percentage' => 0,
        ]);

        $this->mfg = app(ManufacturingService::class);
        $this->inv = app(InventoryService::class);
    }

    public function test_insufficient_components_throws_and_changes_nothing(): void
    {
        // Only 5 units of raw material in stock, BOM needs 2 * 10 = 20
        $this->inv->adjustStock($this->raw->id, $this->warehouse->id, 5, 'purchase', 'Init', null, null, 10.0);

        $order = $this->mfg->createProductionOrder([
            'order_no' => 'PO-INSUFF-1',
            'production_date' => '2026-05-01',
            'product_id' => $this->finished->id,
            'warehouse_id' => $this->warehouse->id,
            'quantity' => 10,
            'labor_cost_per_unit' => 5,
        ], $this->tenant->id);

        try {
            $this->mfg->completeOrder($order);
            $this->fail('Expected RuntimeException for insufficient component stock');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('Steel Sheet', $e->getMessage());
            $this->assertStringContainsString('5', $e->getMessage());
        }

        // Neither component stock nor finished goods stock changed
        $this->assertEqualsWithDelta(5.0, $this->inv->getStock($this->raw->id, $this->warehouse->id), 0.001);
        $this->assertEqualsWithDelta(0.0, $this->inv->getStock($this->finished->id, $this->warehouse->id), 0.001);
        $this->assertSame('pending', $order->fresh()->status);
    }

    public function test_labour_is_never_credited_to_cash(): void
    {
        $this->inv->adjustStock($this->raw->id, $this->warehouse->id, 30, 'purchase', 'Init', null, null, 10.0);

        // First verify normal completion never touches 1101
        $order = $this->mfg->createProductionOrder([
            'order_no' => 'PO-NOCASH-1',
            'production_date' => '2026-05-02',
            'product_id' => $this->finished->id,
            'warehouse_id' => $this->warehouse->id,
            'quantity' => 5,
            'labor_cost_per_unit' => 8,
        ], $this->tenant->id);

        $this->mfg->completeOrder($order);

        $entries = JournalEntry::with('items.account')
            ->whereIn('reference_no', ['PO-NOCASH-1-WIP', 'PO-NOCASH-1'])
            ->get();
        $touchedCodes = $entries->flatMap->items->map(fn ($i) => $i->account->code)->all();
        $this->assertNotContains('1101', $touchedCodes);
        $this->assertContains('2103', $touchedCodes);

        // Also verify removing labor_absorption mapping throws MissingAccountMappingException instead of falling back to 1101
        AccountMapping::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->id)
            ->where('key', 'labor_absorption')
            ->delete();
        app(AccountResolver::class)->clearCache();

        $order2 = $this->mfg->createProductionOrder([
            'order_no' => 'PO-NOCASH-2',
            'production_date' => '2026-05-03',
            'product_id' => $this->finished->id,
            'warehouse_id' => $this->warehouse->id,
            'quantity' => 2,
            'labor_cost_per_unit' => 8,
        ], $this->tenant->id);

        $this->expectException(MissingAccountMappingException::class);
        $this->mfg->completeOrder($order2);
    }

    public function test_production_entry_balances_and_uses_wip(): void
    {
        // Configure inventory_raw to 1107 to verify distinct raw materials vs finished goods posting
        $acc1107 = Account::where('tenant_id', $this->tenant->id)->where('code', '1107')->firstOrFail();
        AccountMapping::withoutGlobalScopes()->updateOrCreate(
            [
                'tenant_id' => $this->tenant->id,
                'scope_hash' => AccountMapping::makeScopeHash('inventory_raw', null, null),
            ],
            [
                'key' => 'inventory_raw',
                'product_category_id' => null,
                'warehouse_id' => null,
                'account_id' => $acc1107->id,
            ]
        );
        app(AccountResolver::class)->clearCache($this->tenant->id);

        $this->inv->adjustStock($this->raw->id, $this->warehouse->id, 50, 'purchase', 'Init', null, null, 12.0);

        $order = $this->mfg->createProductionOrder([
            'order_no' => 'PO-WIP-1',
            'production_date' => '2026-05-05',
            'product_id' => $this->finished->id,
            'warehouse_id' => $this->warehouse->id,
            'quantity' => 5,
            'labor_cost_per_unit' => 6,
        ], $this->tenant->id);

        $this->mfg->completeOrder($order);

        $wipEntry = JournalEntry::with('items.account')->where('reference_no', 'PO-WIP-1-WIP')->firstOrFail();
        $finishEntry = JournalEntry::with('items.account')->where('reference_no', 'PO-WIP-1')->firstOrFail();
        $this->assertSame('2026-05-05', substr((string) $wipEntry->date, 0, 10));
        $this->assertSame('2026-05-05', substr((string) $finishEntry->date, 0, 10));

        // Both entries are individually balanced
        $this->assertEqualsWithDelta((float) $wipEntry->items->sum('debit'), (float) $wipEntry->items->sum('credit'), 0.001);
        $this->assertEqualsWithDelta((float) $finishEntry->items->sum('debit'), (float) $finishEntry->items->sum('credit'), 0.001);

        // 1106 WIP debited on issue and credited on completion (nets to 0)
        $wipDebits = $wipEntry->items->filter(fn ($i) => $i->account->code === '1106' && (float) $i->debit > 0);
        $wipCredits = $finishEntry->items->filter(fn ($i) => $i->account->code === '1106' && (float) $i->credit > 0);
        $this->assertGreaterThan(0, $wipDebits->count());
        $this->assertGreaterThan(0, $wipCredits->count());
        $this->assertEqualsWithDelta((float) $wipDebits->sum('debit'), (float) $wipCredits->sum('credit'), 0.001);

        // Raw materials (1107) credited and Finished goods (1104) debited are distinct accounts
        $rawCredit = $wipEntry->items->first(fn ($i) => $i->account->code === '1107' && (float) $i->credit > 0);
        $finDebit = $finishEntry->items->first(fn ($i) => $i->account->code === '1104' && (float) $i->debit > 0);
        $this->assertNotNull($rawCredit);
        $this->assertNotNull($finDebit);
        $this->assertNotSame($rawCredit->account_id, $finDebit->account_id);
    }

    public function test_production_entry_balances_under_shipped_defaults_without_self_offset(): void
    {
        $this->inv->adjustStock($this->raw->id, $this->warehouse->id, 50, 'purchase', 'Init', null, null, 12.0);

        // Zero-labor production order MUST still post raw material consumption and finished goods receipt via WIP
        $zeroLabor = $this->mfg->createProductionOrder([
            'order_no' => 'PO-ZERO-LABOR-1',
            'production_date' => '2026-05-06',
            'product_id' => $this->finished->id,
            'warehouse_id' => $this->warehouse->id,
            'quantity' => 1,
            'labor_cost_per_unit' => 0,
        ], $this->tenant->id);

        $this->mfg->completeOrder($zeroLabor);

        $wipEntry = JournalEntry::with('items.account')->where('reference_no', 'PO-ZERO-LABOR-1-WIP')->firstOrFail();
        $finishEntry = JournalEntry::with('items.account')->where('reference_no', 'PO-ZERO-LABOR-1')->firstOrFail();

        // 2 raw units @ 12 = 24
        $this->assertEqualsWithDelta(24.0, (float) $wipEntry->items->sum('debit'), 0.001);
        $this->assertEqualsWithDelta(24.0, (float) $wipEntry->items->sum('credit'), 0.001);
        $this->assertEqualsWithDelta(24.0, (float) $finishEntry->items->sum('debit'), 0.001);
        $this->assertEqualsWithDelta(24.0, (float) $finishEntry->items->sum('credit'), 0.001);

        // Neither single entry both debits and credits 1104
        $this->assertCount(0, $wipEntry->items->filter(fn ($i) => $i->account->code === '1104' && (float) $i->debit > 0));
        $this->assertCount(1, $wipEntry->items->filter(fn ($i) => $i->account->code === '1104' && (float) $i->credit > 0));
        $this->assertCount(1, $finishEntry->items->filter(fn ($i) => $i->account->code === '1104' && (float) $i->debit > 0));
        $this->assertCount(0, $finishEntry->items->filter(fn ($i) => $i->account->code === '1104' && (float) $i->credit > 0));
    }

    public function test_partial_production_values_only_what_was_produced(): void
    {
        // Warehouse avg cost for raw = 15 (distinct from product->cost_price 10)
        $this->inv->adjustStock($this->raw->id, $this->warehouse->id, 50, 'purchase', 'Init', null, null, 15.0);

        // Planned 10, complete for 8 produced (and 2 scrapped, or 8 produced directly)
        $order = $this->mfg->createProductionOrder([
            'order_no' => 'PO-PARTIAL-1',
            'production_date' => '2026-05-08',
            'product_id' => $this->finished->id,
            'warehouse_id' => $this->warehouse->id,
            'quantity' => 10,
            'labor_cost_per_unit' => 5,
        ], $this->tenant->id);

        // Complete for 8 of 10 planned
        $this->mfg->completeOrder($order, 8.0, 0.0);

        $order->refresh();
        $this->assertEqualsWithDelta(8.0, (float) $order->produced_quantity, 0.001);

        // Consumed material = 8 * 2 = 16 units @ 15 = 240; labor = 8 * 5 = 40; total = 280
        // Per-unit cost = 280 / 8 = 35; finished goods value = 35 * 8 = 280
        $expectedTotal = (16 * 15.0) + (8 * 5.0);
        $expectedUnitCost = $expectedTotal / 8.0;

        $this->assertEqualsWithDelta($expectedTotal, (float) $order->total_cost, 0.001);
        $this->assertEqualsWithDelta(8.0, $this->inv->getStock($this->finished->id, $this->warehouse->id), 0.001);
        $this->assertEqualsWithDelta($expectedUnitCost, $this->inv->getWarehouseAvgCost($this->finished->id, $this->warehouse->id), 0.001);

        $inMovement = InventoryMovement::where('type', 'manufacturing_in')
            ->where('reference_id', $order->id)
            ->firstOrFail();
        $this->assertEqualsWithDelta($expectedTotal, (float) $inMovement->value, 0.001);
        $this->assertEqualsWithDelta($expectedUnitCost, (float) $inMovement->unit_cost, 0.001);
    }
}
