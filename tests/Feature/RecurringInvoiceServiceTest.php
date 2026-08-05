<?php

namespace Tests\Feature;

use App\Services\RecurringInvoiceService;
use App\Models\RecurringInvoice;
use App\Models\RecurringInvoiceItem;
use App\Models\SalesInvoice;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Warehouse;
use App\Models\User;
use App\Models\Tenant;
use App\Models\Account;
use App\Models\Inventory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class RecurringInvoiceServiceTest extends TestCase
{
    use RefreshDatabase;

    protected RecurringInvoiceService $recurringInvoiceService;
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

        $this->recurringInvoiceService = app(RecurringInvoiceService::class);
    }

  /**
     * Seed accounts and stock required for completing generated sales invoices.
     */
    protected function seedSalesCompletionData(Product $product, Warehouse $warehouse): void
    {
        foreach (['1101', '1103', '1104', '4100', '5100'] as $code) {
            Account::factory()->create([
                'tenant_id' => $this->tenant->id,
                'code' => $code,
                'name' => ['ar' => $code, 'en' => $code],
                'type' => 'asset',
            ]);
        }

        Inventory::create([
            'tenant_id' => $this->tenant->id,
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 100,
        ]);
    }

    /**
     * Test creating a new recurring invoice.
     */
    public function test_create_recurring_invoice()
    {
        $customer = Customer::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        $product = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        $data = [
            'customer_id' => $customer->id,
            'title' => 'Monthly Subscription',
            'description' => 'Monthly service fee',
            'start_date' => '2026-01-15',
            'frequency' => 'monthly',
            'day_of_month' => 15,
            'items' => [
                [
                    'product_id' => $product->id,
                    'description' => 'Service Fee',
                    'quantity' => 1,
                    'unit_price' => 100,
                    'discount' => 0,
                ],
            ],
        ];

        $recurringInvoice = $this->recurringInvoiceService->createRecurringInvoice($data);

        $this->assertInstanceOf(RecurringInvoice::class, $recurringInvoice);
        $this->assertEquals($this->tenant->id, $recurringInvoice->tenant_id);
        $this->assertEquals($customer->id, $recurringInvoice->customer_id);
        $this->assertEquals('Monthly Subscription', $recurringInvoice->title);
        $this->assertEquals('2026-01-15', $recurringInvoice->start_date->toDateString());
        $this->assertEquals('monthly', $recurringInvoice->frequency);
        $this->assertEquals(100, $recurringInvoice->total_amount);
        $this->assertTrue($recurringInvoice->is_active);
        $this->assertEquals(1, $recurringInvoice->items->count());
    }

    /**
     * Test generating invoice from recurring template.
     */
    public function test_generate_invoice_from_recurring_template()
    {
        $customer = Customer::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        $product = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        $warehouse = Warehouse::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        $this->seedSalesCompletionData($product, $warehouse);

        // Create recurring invoice with next_invoice_date as today
        $recurringInvoice = RecurringInvoice::factory()->create([
            'tenant_id' => $this->tenant->id,
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'title' => 'Monthly Subscription',
            'start_date' => '2026-01-15',
            'next_invoice_date' => now()->format('Y-m-d'),
            'frequency' => 'monthly',
            'total_amount' => 100,
            'is_active' => true,
        ]);

        $item = RecurringInvoiceItem::factory()->create([
            'tenant_id' => $this->tenant->id,
            'recurring_invoice_id' => $recurringInvoice->id,
            'product_id' => $product->id,
            'description' => 'Service Fee',
            'quantity' => 1,
            'unit_price' => 100,
            'discount' => 0,
        ]);

        $this->assertTrue($recurringInvoice->shouldGenerateToday(), 'Recurring invoice should be due today before generation.');

        $salesInvoice = $this->recurringInvoiceService->generateInvoice($recurringInvoice);

        $this->assertInstanceOf(SalesInvoice::class, $salesInvoice);
        $this->assertEquals($this->tenant->id, $salesInvoice->tenant_id);
        $this->assertEquals($customer->id, $salesInvoice->customer_id);
        $this->assertEquals(100, $salesInvoice->total_amount);
        $this->assertEquals('completed', $salesInvoice->status);
        $this->assertEquals($recurringInvoice->id, $salesInvoice->recurring_invoice_id);
        $this->assertEquals(1, $salesInvoice->items->count());
    }

    /**
     * Test generating invoice when not due returns null.
     */
    public function test_generate_invoice_when_not_due_returns_null()
    {
        $customer = Customer::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        // Create recurring invoice with next_invoice_date in the future
        $recurringInvoice = RecurringInvoice::factory()->create([
            'tenant_id' => $this->tenant->id,
            'customer_id' => $customer->id,
            'start_date' => '2026-01-15',
            'next_invoice_date' => now()->addDays(10)->format('Y-m-d'),
            'frequency' => 'monthly',
            'total_amount' => 100,
            'is_active' => true,
        ]);

        $salesInvoice = $this->recurringInvoiceService->generateInvoice($recurringInvoice);

        $this->assertNull($salesInvoice);
    }

    /**
     * Test generating all due invoices.
     */
    public function test_generate_all_due_invoices()
    {
        $customer = Customer::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        $product = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        $warehouse = Warehouse::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        $this->seedSalesCompletionData($product, $warehouse);

        // Create multiple recurring invoices due today
        $recurringInvoice1 = RecurringInvoice::factory()->create([
            'tenant_id' => $this->tenant->id,
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'title' => 'Subscription 1',
            'start_date' => '2026-01-15',
            'next_invoice_date' => now()->format('Y-m-d'),
            'frequency' => 'monthly',
            'total_amount' => 100,
            'is_active' => true,
        ]);

        $recurringInvoice2 = RecurringInvoice::factory()->create([
            'tenant_id' => $this->tenant->id,
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'title' => 'Subscription 2',
            'start_date' => '2026-01-15',
            'next_invoice_date' => now()->format('Y-m-d'),
            'frequency' => 'monthly',
            'total_amount' => 200,
            'is_active' => true,
        ]);

        // Add items to both
        foreach ([$recurringInvoice1, $recurringInvoice2] as $ri) {
            RecurringInvoiceItem::factory()->create([
                'tenant_id' => $this->tenant->id,
                'recurring_invoice_id' => $ri->id,
                'product_id' => $product->id,
                'description' => 'Service Fee',
                'quantity' => 1,
                'unit_price' => $ri->total_amount,
                'discount' => 0,
            ]);
        }

        $generated = $this->recurringInvoiceService->generateAllDueInvoices();

        $this->assertCount(2, $generated);
        $this->assertInstanceOf(SalesInvoice::class, $generated[0]);
        $this->assertInstanceOf(SalesInvoice::class, $generated[1]);
    }

    /**
     * Test recurring invoice with end date deactivates after final invoice.
     */
    public function test_recurring_invoice_with_end_date_deactivates()
    {
        $customer = Customer::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        $product = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        $warehouse = Warehouse::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        $this->seedSalesCompletionData($product, $warehouse);

        // Create recurring invoice with end date today
        $recurringInvoice = RecurringInvoice::factory()->create([
            'tenant_id' => $this->tenant->id,
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'title' => 'Subscription',
            'start_date' => '2026-01-15',
            'next_invoice_date' => now()->format('Y-m-d'),
            'end_date' => now()->format('Y-m-d'),
            'frequency' => 'monthly',
            'total_amount' => 100,
            'is_active' => true,
        ]);

        $item = RecurringInvoiceItem::factory()->create([
            'tenant_id' => $this->tenant->id,
            'recurring_invoice_id' => $recurringInvoice->id,
            'product_id' => $product->id,
            'description' => 'Service Fee',
            'quantity' => 1,
            'unit_price' => 100,
            'discount' => 0,
        ]);

        $this->recurringInvoiceService->generateInvoice($recurringInvoice);

        $recurringInvoice->refresh();
        $this->assertFalse($recurringInvoice->is_active);
    }

    /**
     * Test recurring invoice number generation.
     */
    public function test_recurring_invoice_number_generation()
    {
        $customer = Customer::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        $product = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        $data = [
            'customer_id' => $customer->id,
            'title' => 'Subscription 1',
            'start_date' => '2026-01-15',
            'frequency' => 'monthly',
            'items' => [
                [
                    'product_id' => $product->id,
                    'description' => 'Service Fee',
                    'quantity' => 1,
                    'unit_price' => 100,
                    'discount' => 0,
                ],
            ],
        ];

        $invoice1 = $this->recurringInvoiceService->createRecurringInvoice($data);
        $this->assertEquals('RI-00001', $invoice1->invoice_no);

        $invoice2 = $this->recurringInvoiceService->createRecurringInvoice($data);
        $this->assertEquals('RI-00002', $invoice2->invoice_no);
    }

    /**
     * Test recurring invoice with custom invoice number.
     */
    public function test_recurring_invoice_with_custom_number()
    {
        $customer = Customer::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        $product = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        $data = [
            'invoice_no' => 'CUSTOM-001',
            'customer_id' => $customer->id,
            'title' => 'Subscription',
            'start_date' => '2026-01-15',
            'frequency' => 'monthly',
            'items' => [
                [
                    'product_id' => $product->id,
                    'description' => 'Service Fee',
                    'quantity' => 1,
                    'unit_price' => 100,
                    'discount' => 0,
                ],
            ],
        ];

        $invoice = $this->recurringInvoiceService->createRecurringInvoice($data);

        $this->assertEquals('CUSTOM-001', $invoice->invoice_no);
    }

    /**
     * Test calculating total with multiple items and discounts.
     */
    public function test_calculate_total_with_multiple_items_and_discounts()
    {
        $customer = Customer::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        $product = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        $data = [
            'customer_id' => $customer->id,
            'title' => 'Subscription',
            'start_date' => '2026-01-15',
            'frequency' => 'monthly',
            'items' => [
                [
                    'product_id' => $product->id,
                    'description' => 'Service 1',
                    'quantity' => 2,
                    'unit_price' => 100,
                    'discount' => 10,
                ],
                [
                    'product_id' => $product->id,
                    'description' => 'Service 2',
                    'quantity' => 1,
                    'unit_price' => 50,
                    'discount' => 5,
                ],
            ],
        ];

        $invoice = $this->recurringInvoiceService->createRecurringInvoice($data);

        // Total: (2*100 - 10) + (1*50 - 5) = 190 + 45 = 235
        $this->assertEquals(235, $invoice->total_amount);
    }
}
