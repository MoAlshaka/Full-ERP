<?php

namespace Tests\Feature;

use App\Services\SalesService;
use App\Services\InventoryService;
use App\Services\AccountingService;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceItem;
use App\Models\Product;
use App\Models\Customer;
use App\Models\Warehouse;
use App\Models\Inventory;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Account;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class SalesServiceTest extends TestCase
{
    use RefreshDatabase;

    protected $tenant;
    protected $user;
    protected $salesService;
    protected $warehouse;
    protected $customer;
    protected $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Test Tenant',
            'domain' => 'test.local',
            'status' => 'active',
            'plan' => 'premium',
        ]);

        $this->user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'tenant_id' => $this->tenant->id,
            'is_owner' => true,
        ]);

        $this->warehouse = Warehouse::create([
            'tenant_id' => $this->tenant->id,
            'name' => ['ar' => 'مستودع اختبار', 'en' => 'Test Warehouse'],
            'location' => ['ar' => 'موقع اختبار', 'en' => 'Test Location'],
            'status' => true,
        ]);

        $this->customer = Customer::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Test Customer',
            'phone' => '01012345678',
            'email' => 'customer@example.com',
            'address' => 'Test Address',
            'opening_balance' => 0,
            'current_balance' => 0,
            'status' => true,
        ]);

        $this->product = Product::create([
            'tenant_id' => $this->tenant->id,
            'name' => ['ar' => 'منتج اختبار', 'en' => 'Test Product'],
            'sku' => 'TEST-001',
            'cost_price' => 100.00,
            'selling_price' => 150.00,
            'status' => true,
        ]);

        $this->salesService = app(SalesService::class);

        Auth::login($this->user);

        // Create required accounts for accounting
        Account::create([
            'tenant_id' => $this->tenant->id,
            'code' => '4100',
            'name' => 'Sales Revenue',
            'type' => 'revenue',
            'parent_id' => null,
        ]);

        Account::create([
            'tenant_id' => $this->tenant->id,
            'code' => '1101',
            'name' => 'Cash',
            'type' => 'asset',
            'parent_id' => null,
        ]);

        Account::create([
            'tenant_id' => $this->tenant->id,
            'code' => '1103',
            'name' => 'Accounts Receivable',
            'type' => 'asset',
            'parent_id' => null,
        ]);

        Account::create([
            'tenant_id' => $this->tenant->id,
            'code' => '5100',
            'name' => 'Cost of Goods Sold',
            'type' => 'expense',
            'parent_id' => null,
        ]);

        Account::create([
            'tenant_id' => $this->tenant->id,
            'code' => '1104',
            'name' => 'Inventory',
            'type' => 'asset',
            'parent_id' => null,
        ]);
    }

    public function test_can_complete_invoice(): void
    {
        // Add stock first
        Inventory::create([
            'tenant_id' => $this->tenant->id,
            'product_id' => $this->product->id,
            'warehouse_id' => $this->warehouse->id,
            'quantity' => 100,
        ]);

        $invoice = SalesInvoice::create([
            'tenant_id' => $this->tenant->id,
            'customer_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'date' => now()->format('Y-m-d'),
            'invoice_no' => 'INV-001',
            'status' => 'draft',
            'payment_status' => 'unpaid',
            'payment_method' => 'cash',
            'total_amount' => 300.00,
            'tax_amount' => 0,
            'discount_amount' => 0,
            'paid_amount' => 0,
            'due_amount' => 300.00,
        ]);

        SalesInvoiceItem::create([
            'sales_invoice_id' => $invoice->id,
            'product_id' => $this->product->id,
            'quantity' => 2,
            'unit_price' => 150.00,
            'cost_price' => 100.00,
            'subtotal' => 300.00,
        ]);

        $this->salesService->completeInvoice($invoice);

        $this->assertEquals('completed', $invoice->fresh()->status);

        // Check stock was reduced
        $inventory = Inventory::where('product_id', $this->product->id)
            ->where('warehouse_id', $this->warehouse->id)
            ->first();

        $this->assertEquals(98, $inventory->quantity);
    }

    public function test_throws_exception_for_insufficient_stock(): void
    {
        // Add limited stock
        Inventory::create([
            'tenant_id' => $this->tenant->id,
            'product_id' => $this->product->id,
            'warehouse_id' => $this->warehouse->id,
            'quantity' => 5,
        ]);

        $invoice = SalesInvoice::create([
            'tenant_id' => $this->tenant->id,
            'customer_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'date' => now()->format('Y-m-d'),
            'invoice_no' => 'INV-002',
            'status' => 'draft',
            'payment_status' => 'unpaid',
            'payment_method' => 'cash',
            'total_amount' => 1500.00,
            'tax_amount' => 0,
            'discount_amount' => 0,
            'paid_amount' => 0,
            'due_amount' => 1500.00,
        ]);

        SalesInvoiceItem::create([
            'sales_invoice_id' => $invoice->id,
            'product_id' => $this->product->id,
            'quantity' => 10, // More than available
            'unit_price' => 150.00,
            'cost_price' => 100.00,
            'subtotal' => 1500.00,
        ]);

        $this->expectException(\Exception::class);
        $this->salesService->completeInvoice($invoice);
    }
}
