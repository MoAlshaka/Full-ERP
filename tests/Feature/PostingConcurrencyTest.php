<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\JournalEntry;
use App\Models\Product;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceItem;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\InventoryService;
use App\Services\SalesService;
use Database\Seeders\StandardCOASeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostingConcurrencyTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $user;
    private Warehouse $warehouse;
    private Product $product;
    private Customer $customer;
    private SalesService $salesService;
    private InventoryService $inventoryService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Concurrency Tenant',
            'domain' => 'concurrency.test',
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
            'name' => 'Main Warehouse',
            'location' => 'Riyadh',
            'is_active' => true,
        ]);

        $this->product = Product::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Widget X',
            'sku' => 'CONC-001',
            'cost_price' => 20,
            'sell_price' => 50,
            'reorder_level' => 2,
            'is_active' => true,
        ]);

        $this->customer = Customer::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Customer A',
            'email' => 'cust@concurrency.test',
            'phone' => '0500000000',
        ]);

        $this->salesService = app(SalesService::class);
        $this->inventoryService = app(InventoryService::class);
    }

    private function createDraftSale(string $invoiceNo, float $qty, float $price = 50): SalesInvoice
    {
        $total = $qty * $price;
        $invoice = SalesInvoice::create([
            'tenant_id' => $this->tenant->id,
            'customer_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'date' => '2026-04-10',
            'invoice_no' => $invoiceNo,
            'subtotal' => $total,
            'tax_amount' => 0,
            'discount_amount' => 0,
            'total_amount' => $total,
            'paid_amount' => 0,
            'due_amount' => $total,
            'payment_method' => 'credit',
            'payment_status' => 'unpaid',
            'status' => 'draft',
        ]);

        SalesInvoiceItem::create([
            'sales_invoice_id' => $invoice->id,
            'product_id' => $this->product->id,
            'quantity' => $qty,
            'unit_price' => $price,
            'cost_price' => 20,
            'subtotal' => $total,
        ]);

        return $invoice->fresh('items');
    }

    public function test_completing_twice_writes_one_posting(): void
    {
        $this->inventoryService->adjustStock($this->product->id, $this->warehouse->id, 10, 'purchase', 'Init', null, null, 20.0);

        $invoice = $this->createDraftSale('SAL-IDEMP-01', 4);
        // Simulate a stale in-memory copy held by a second concurrent worker
        $staleCopy = SalesInvoice::find($invoice->id);

        $this->salesService->completeInvoice($invoice);
        $this->salesService->completeInvoice($staleCopy);

        $this->assertSame(
            1,
            JournalEntry::where('reference_no', 'SAL-IDEMP-01')->count()
        );
        $this->assertSame(
            1,
            JournalEntry::where('reference_no', 'COGS-SAL-IDEMP-01')->count()
        );
        $this->assertSame(
            1,
            InventoryMovement::where('type', 'sales')->where('reference_id', $invoice->id)->count()
        );
        $this->assertEqualsWithDelta(6.0, $this->inventoryService->getStock($this->product->id, $this->warehouse->id), 0.001);
    }

    public function test_availability_is_checked_inside_the_transaction(): void
    {
        $this->inventoryService->adjustStock($this->product->id, $this->warehouse->id, 5, 'purchase', 'Init', null, null, 20.0);

        $inv1 = $this->createDraftSale('SAL-RACE-01', 5);
        $inv2 = $this->createDraftSale('SAL-RACE-02', 5);

        $this->salesService->completeInvoice($inv1);

        $threw = false;
        try {
            $this->salesService->completeInvoice($inv2);
        } catch (\Throwable $e) {
            $threw = true;
        }

        $this->assertTrue($threw, 'Second invoice should throw insufficient stock');
        $this->assertEqualsWithDelta(0.0, $this->inventoryService->getStock($this->product->id, $this->warehouse->id), 0.001);
        $this->assertSame('draft', $inv2->fresh()->status);
    }

    public function test_inventories_has_a_unique_product_warehouse_index(): void
    {
        Inventory::create([
            'tenant_id' => $this->tenant->id,
            'product_id' => $this->product->id,
            'warehouse_id' => $this->warehouse->id,
            'quantity' => 5,
            'avg_cost' => 20,
        ]);

        $this->expectException(QueryException::class);

        Inventory::create([
            'tenant_id' => $this->tenant->id,
            'product_id' => $this->product->id,
            'warehouse_id' => $this->warehouse->id,
            'quantity' => 3,
            'avg_cost' => 20,
        ]);
    }

    public function test_stock_never_goes_negative(): void
    {
        $this->inventoryService->adjustStock($this->product->id, $this->warehouse->id, 10, 'purchase', 'Init', null, null, 20.0);

        // Complete a sale of 7
        $inv = $this->createDraftSale('SAL-NONNEG-01', 7);
        $this->salesService->completeInvoice($inv);

        // Try an over-subtraction adjustment of 5 (only 3 left) -> must throw
        try {
            $this->inventoryService->createAdjustment([
                'product_id' => $this->product->id,
                'warehouse_id' => $this->warehouse->id,
                'adjustment_type' => 'subtract',
                'quantity' => 5,
                'date' => '2026-04-11',
                'notes' => 'Over subtract',
            ]);
            $this->fail('Expected insufficient stock exception');
        } catch (\Throwable $e) {
            // expected
        }

        // Return 2 units
        $this->salesService->createAndProcessReturn([
            'customer_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'original_invoice_id' => $inv->id,
            'date' => '2026-04-12',
            'items' => [
                ['product_id' => $this->product->id, 'quantity' => 2, 'unit_price' => 50],
            ],
        ], $this->tenant->id);

        // Try selling 6 (only 5 left) -> must throw
        $inv2 = $this->createDraftSale('SAL-NONNEG-02', 6);
        try {
            $this->salesService->completeInvoice($inv2);
            $this->fail('Expected insufficient stock exception');
        } catch (\Throwable $e) {
            // expected
        }

        // Assert no inventory row is negative
        $negativeRows = Inventory::withoutGlobalScopes()->where('quantity', '<', 0)->count();
        $this->assertSame(0, $negativeRows);
        $this->assertEqualsWithDelta(5.0, $this->inventoryService->getStock($this->product->id, $this->warehouse->id), 0.001);
    }
}
