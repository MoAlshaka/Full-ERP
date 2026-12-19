<?php

namespace Tests\Feature;

use App\Services\PurchaseService;
use App\Services\InventoryService;
use App\Services\AccountingService;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoiceItem;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnItem;
use App\Models\Supplier;
use App\Models\Product;
use App\Models\Warehouse;
use App\Models\Account;
use App\Models\User;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class PurchaseServiceTest extends TestCase
{
    use RefreshDatabase;

    protected PurchaseService $purchaseService;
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

        $this->purchaseService = app(PurchaseService::class);
    }

    /**
     * Test completing a purchase invoice.
     */
    public function test_complete_purchase_invoice()
    {
        // Create required data
        $supplier = Supplier::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        $warehouse = Warehouse::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        $product = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        \App\Models\Inventory::create([
            'tenant_id' => $this->tenant->id,
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 10,
            'avg_cost' => 100,
        ]);

        // Create accounting accounts
        Account::factory()->create([
            'tenant_id' => $this->tenant->id,
            'code' => '1104',
            'name' => 'Inventory',
            'type' => 'asset',
        ]);

        Account::factory()->create([
            'tenant_id' => $this->tenant->id,
            'code' => '1101',
            'name' => 'Cash',
            'type' => 'asset',
        ]);

        Account::factory()->create([
            'tenant_id' => $this->tenant->id,
            'code' => '2101',
            'name' => 'Accounts Payable',
            'type' => 'liability',
        ]);

        // Create purchase invoice
        $invoice = PurchaseInvoice::factory()->create([
            'tenant_id' => $this->tenant->id,
            'supplier_id' => $supplier->id,
            'warehouse_id' => $warehouse->id,
            'status' => 'pending',
            'total_amount' => 1000,
            'paid_amount' => 500,
            'due_amount' => 500,
        ]);

        $item = PurchaseInvoiceItem::create([
            'purchase_invoice_id' => $invoice->id,
            'product_id' => $product->id,
            'quantity' => 10,
            'cost_price' => 100,
            'subtotal' => 1000,
        ]);

        // Complete the invoice
        $this->purchaseService->completeInvoice($invoice);

        // Assert invoice is completed
        $this->assertEquals('completed', $invoice->fresh()->status);

        // Assert supplier balance increased
        $supplier->refresh();
        $this->assertEquals(500, $supplier->current_balance);
    }

    /**
     * Test completing an already completed invoice does nothing.
     */
    public function test_complete_already_completed_invoice_does_nothing()
    {
        $supplier = Supplier::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        $warehouse = Warehouse::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        $invoice = PurchaseInvoice::factory()->create([
            'tenant_id' => $this->tenant->id,
            'supplier_id' => $supplier->id,
            'warehouse_id' => $warehouse->id,
            'status' => 'completed',
        ]);

        $this->purchaseService->completeInvoice($invoice);

        $this->assertEquals('completed', $invoice->fresh()->status);
    }

    /**
     * Test calculating invoice totals.
     */
    public function test_calculate_invoice_totals()
    {
        $items = [
            ['quantity' => 10, 'cost_price' => 100],
            ['quantity' => 5, 'cost_price' => 50],
        ];

        $totals = $this->purchaseService->calculateTotals($items, 10, 50, 500);

        $this->assertEquals(1250, $totals['subtotal']); // 10*100 + 5*50
        $this->assertEquals(120, $totals['tax_amount']); // (1250 - 50) * 0.10
        $this->assertEquals(1320, $totals['total_amount']); // (1250 - 50) + 120
        $this->assertEquals(820, $totals['due_amount']); // 1320 - 500
    }

    /**
     * Test processing a purchase return.
     */
    public function test_process_purchase_return()
    {
        // Create required data
        $supplier = Supplier::factory()->create([
            'tenant_id' => $this->tenant->id,
            'current_balance' => 1000,
        ]);

        $warehouse = Warehouse::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        $product = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        \App\Models\Inventory::create([
            'tenant_id' => $this->tenant->id,
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 10,
            'avg_cost' => 100,
        ]);

        // Create accounting accounts
        Account::factory()->create([
            'tenant_id' => $this->tenant->id,
            'code' => '2101',
            'name' => 'Accounts Payable',
            'type' => 'liability',
        ]);

        Account::factory()->create([
            'tenant_id' => $this->tenant->id,
            'code' => '1104',
            'name' => 'Inventory',
            'type' => 'asset',
        ]);

        // Create purchase return
        $return = PurchaseReturn::factory()->create([
            'tenant_id' => $this->tenant->id,
            'supplier_id' => $supplier->id,
            'warehouse_id' => $warehouse->id,
            'status' => 'pending',
            'total_amount' => 500,
        ]);

        $item = PurchaseReturnItem::factory()->create([
            'purchase_return_id' => $return->id,
            'product_id' => $product->id,
            'quantity' => 5,
        ]);

        // Process the return
        $this->purchaseService->processReturn($return);

        // Assert return is completed
        $this->assertEquals('completed', $return->fresh()->status);

        // Assert supplier balance decreased
        $supplier->refresh();
        $this->assertEquals(500, $supplier->current_balance); // 1000 - 500
    }

    /**
     * Test processing an already completed return does nothing.
     */
    public function test_process_already_completed_return_does_nothing()
    {
        $supplier = Supplier::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        $warehouse = Warehouse::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        $return = PurchaseReturn::factory()->create([
            'tenant_id' => $this->tenant->id,
            'supplier_id' => $supplier->id,
            'warehouse_id' => $warehouse->id,
            'status' => 'completed',
        ]);

        $this->purchaseService->processReturn($return);

        $this->assertEquals('completed', $return->fresh()->status);
    }

    /**
     * Test calculating totals with zero discount and tax.
     */
    public function test_calculate_totals_with_zero_discount_and_tax()
    {
        $items = [
            ['quantity' => 10, 'cost_price' => 100],
        ];

        $totals = $this->purchaseService->calculateTotals($items, 0, 0, 0);

        $this->assertEquals(1000, $totals['subtotal']);
        $this->assertEquals(0, $totals['tax_amount']);
        $this->assertEquals(1000, $totals['total_amount']);
        $this->assertEquals(1000, $totals['due_amount']);
    }

    /**
     * Test calculating totals with full payment.
     */
    public function test_calculate_totals_with_full_payment()
    {
        $items = [
            ['quantity' => 10, 'cost_price' => 100],
        ];

        $totals = $this->purchaseService->calculateTotals($items, 10, 0, 1100);

        $this->assertEquals(1000, $totals['subtotal']);
        $this->assertEquals(100, $totals['tax_amount']);
        $this->assertEquals(1100, $totals['total_amount']);
        $this->assertEquals(0, $totals['due_amount']);
    }
}
