<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\JournalEntry;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\InventoryService;
use App\Services\PurchaseService;
use App\Services\SalesService;
use Database\Seeders\StandardCOASeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class InventoryValuationTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;
    protected User $owner;
    protected Warehouse $warehouse;
    protected Supplier $supplier;
    protected Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create(['name' => 'Valuation Co']);
        $this->owner = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'is_owner' => true,
        ]);

        Auth::login($this->owner);
        setPermissionsTeamId($this->tenant->id);
        StandardCOASeeder::seedForTenant($this->tenant->id);

        $this->warehouse = Warehouse::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->supplier = Supplier::create(['tenant_id' => $this->tenant->id, 'name' => 'Val Supplier', 'status' => true]);
        $this->customer = Customer::create(['tenant_id' => $this->tenant->id, 'name' => 'Val Customer', 'status' => true]);
    }

    public function test_movement_value_matches_balance(): void
    {
        $purchases = app(PurchaseService::class);
        $sales = app(SalesService::class);
        $inventory = app(InventoryService::class);

        $product = Product::factory()->create(['tenant_id' => $this->tenant->id, 'cost_price' => 0, 'selling_price' => 200]);

        $poInv = $purchases->createDraftInvoice([
            'supplier_id' => $this->supplier->id,
            'warehouse_id' => $this->warehouse->id,
            'date' => '2026-12-01',
            'payment_method' => 'credit',
            'items' => [['product_id' => $product->id, 'quantity' => 10, 'cost_price' => 100]],
        ], $this->tenant->id);
        $purchases->completeInvoice($poInv);

        $saleInv = $sales->createDraftInvoice([
            'customer_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'date' => '2026-12-02',
            'payment_method' => 'credit',
            'items' => [['product_id' => $product->id, 'quantity' => 4, 'unit_price' => 200]],
        ], $this->tenant->id);
        $sales->completeInvoice($saleInv);

        $inventory->createAdjustment([
            'product_id' => $product->id,
            'warehouse_id' => $this->warehouse->id,
            'adjustment_type' => 'subtract',
            'quantity' => 1,
            'date' => '2026-12-03',
            'notes' => 'Damaged unit',
        ]);

        $inv = Inventory::where('product_id', $product->id)->where('warehouse_id', $this->warehouse->id)->firstOrFail();
        $balanceValue = (float) $inv->quantity * (float) $inv->avg_cost;
        $ledgerValue = (float) InventoryMovement::where('product_id', $product->id)
            ->where('warehouse_id', $this->warehouse->id)
            ->sum('value');

        $this->assertEqualsWithDelta($balanceValue, $ledgerValue, 0.01);
        $this->assertEquals(500.0, round($balanceValue, 2));
    }

    public function test_inventory_account_equals_stock_value(): void
    {
        $purchases = app(PurchaseService::class);
        $sales = app(SalesService::class);

        $product = Product::factory()->create(['tenant_id' => $this->tenant->id, 'cost_price' => 0, 'selling_price' => 150]);

        $p1 = $purchases->createDraftInvoice([
            'supplier_id' => $this->supplier->id,
            'warehouse_id' => $this->warehouse->id,
            'date' => '2026-12-01',
            'payment_method' => 'credit',
            'items' => [['product_id' => $product->id, 'quantity' => 10, 'cost_price' => 80]],
        ], $this->tenant->id);
        $purchases->completeInvoice($p1);

        $s1 = $sales->createDraftInvoice([
            'customer_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'date' => '2026-12-02',
            'payment_method' => 'credit',
            'items' => [['product_id' => $product->id, 'quantity' => 3, 'unit_price' => 150]],
        ], $this->tenant->id);
        $sales->completeInvoice($s1);

        $exitCode = Artisan::call('inventory:reconcile', ['--tenant' => $this->tenant->id]);
        $this->assertEquals(0, $exitCode, Artisan::output());
    }

    public function test_cogs_uses_the_average_at_posting_not_at_draft(): void
    {
        $purchases = app(PurchaseService::class);
        $sales = app(SalesService::class);

        $product = Product::factory()->create(['tenant_id' => $this->tenant->id, 'cost_price' => 100, 'selling_price' => 250]);

        // Initial purchase: 10 units @ 100
        $p1 = $purchases->createDraftInvoice([
            'supplier_id' => $this->supplier->id,
            'warehouse_id' => $this->warehouse->id,
            'date' => '2026-12-01',
            'payment_method' => 'credit',
            'items' => [['product_id' => $product->id, 'quantity' => 10, 'cost_price' => 100]],
        ], $this->tenant->id);
        $purchases->completeInvoice($p1);

        // Draft sale created Monday when avg_cost = 100
        $draftSale = $sales->createDraftInvoice([
            'customer_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'date' => '2026-12-02',
            'payment_method' => 'credit',
            'items' => [['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 250]],
        ], $this->tenant->id);

        // Wednesday purchase: 10 units @ 200 -> new warehouse avg_cost = 150
        $p2 = $purchases->createDraftInvoice([
            'supplier_id' => $this->supplier->id,
            'warehouse_id' => $this->warehouse->id,
            'date' => '2026-12-03',
            'payment_method' => 'credit',
            'items' => [['product_id' => $product->id, 'quantity' => 10, 'cost_price' => 200]],
        ], $this->tenant->id);
        $purchases->completeInvoice($p2);

        // Complete draft sale Friday -> COGS MUST be 2 * 150 = 300 (NOT 2 * 100 = 200)
        $sales->completeInvoice($draftSale);

        $cogsEntry = JournalEntry::with('items.account')
            ->where('reference_no', 'COGS-' . $draftSale->invoice_no)
            ->firstOrFail();

        $cogsDebit = $cogsEntry->items->first(fn ($i) => $i->account->code === '5100');
        $this->assertEquals(300.0, (float) $cogsDebit->debit);
    }

    public function test_second_receipt_updates_the_average_per_warehouse(): void
    {
        $purchases = app(PurchaseService::class);
        $product = Product::factory()->create(['tenant_id' => $this->tenant->id, 'cost_price' => 0]);

        $p1 = $purchases->createDraftInvoice([
            'supplier_id' => $this->supplier->id,
            'warehouse_id' => $this->warehouse->id,
            'date' => '2026-12-01',
            'payment_method' => 'credit',
            'items' => [['product_id' => $product->id, 'quantity' => 10, 'cost_price' => 100]],
        ], $this->tenant->id);
        $purchases->completeInvoice($p1);

        $p2 = $purchases->createDraftInvoice([
            'supplier_id' => $this->supplier->id,
            'warehouse_id' => $this->warehouse->id,
            'date' => '2026-12-02',
            'payment_method' => 'credit',
            'items' => [['product_id' => $product->id, 'quantity' => 10, 'cost_price' => 200]],
        ], $this->tenant->id);
        $purchases->completeInvoice($p2);

        $inv = Inventory::where('product_id', $product->id)->where('warehouse_id', $this->warehouse->id)->firstOrFail();
        $this->assertEquals(150.0, (float) $inv->avg_cost);
    }

    public function test_zero_cost_product_still_writes_a_valued_movement(): void
    {
        $inventory = app(InventoryService::class);
        $sales = app(SalesService::class);

        $product = Product::factory()->create(['tenant_id' => $this->tenant->id, 'cost_price' => 0, 'selling_price' => 50]);
        $inventory->adjustStock($product->id, $this->warehouse->id, 5, 'opening', 'Free sample', null, null, 0.0);

        $sale = $sales->createDraftInvoice([
            'customer_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'date' => '2026-12-05',
            'payment_method' => 'cash',
            'paid_amount' => 100,
            'items' => [['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 50]],
        ], $this->tenant->id);
        $sales->completeInvoice($sale);

        $movement = InventoryMovement::where('product_id', $product->id)->where('type', 'sales')->firstOrFail();
        $this->assertEquals(0.0, (float) $movement->unit_cost);
        $this->assertEquals(0.0, (float) $movement->value);

        $exitCode = Artisan::call('inventory:reconcile', ['--tenant' => $this->tenant->id]);
        $this->assertEquals(0, $exitCode, Artisan::output());
    }
}
