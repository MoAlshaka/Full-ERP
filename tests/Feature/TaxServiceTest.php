<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\JournalEntry;
use App\Models\Product;
use App\Models\SalesReturn;
use App\Models\SalesReturnItem;
use App\Models\TaxRate;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\InventoryService;
use App\Services\RecurringInvoiceService;
use App\Services\SalesService;
use App\Services\TaxService;
use Database\Seeders\StandardCOASeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class TaxServiceTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;
    protected User $owner;
    protected Warehouse $warehouse;
    protected Customer $customer;
    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create(['name' => 'Tax Engine Co']);
        $this->owner = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'is_owner' => true,
        ]);

        Auth::login($this->owner);
        setPermissionsTeamId($this->tenant->id);
        StandardCOASeeder::seedForTenant($this->tenant->id);

        $this->warehouse = Warehouse::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->customer = Customer::create(['tenant_id' => $this->tenant->id, 'name' => 'Tax Customer', 'status' => true]);
        $this->product = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
            'cost_price' => 50,
            'selling_price' => 100,
        ]);
        app(InventoryService::class)->adjustStock($this->product->id, $this->warehouse->id, 100, 'opening', 'Seed');
    }

    public function test_two_rates_on_one_invoice(): void
    {
        $vat14 = TaxRate::create([
            'tenant_id' => $this->tenant->id,
            'name' => ['en' => 'VAT 14%', 'ar' => 'ضريبة 14%'],
            'rate' => 14,
            'is_inclusive' => false,
            'is_active' => true,
        ]);

        $vat5 = TaxRate::create([
            'tenant_id' => $this->tenant->id,
            'name' => ['en' => 'VAT 5%', 'ar' => 'ضريبة 5%'],
            'rate' => 5,
            'is_inclusive' => false,
            'is_active' => true,
        ]);

        $sales = app(SalesService::class);
        $invoice = $sales->createDraftInvoice([
            'customer_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'date' => '2026-12-10',
            'payment_method' => 'credit',
            'items' => [
                ['product_id' => $this->product->id, 'quantity' => 1, 'unit_price' => 100, 'tax_rate_id' => $vat14->id],
                ['product_id' => $this->product->id, 'quantity' => 1, 'unit_price' => 200, 'tax_rate_id' => $vat5->id],
            ],
        ], $this->tenant->id);

        // 14 + 10 = 24
        $this->assertEquals(24.0, (float) $invoice->tax_amount);
        $this->assertEquals(324.0, (float) $invoice->total_amount);

        $sales->completeInvoice($invoice);

        $entry = JournalEntry::with('items.account')
            ->where('reference_no', $invoice->invoice_no)
            ->firstOrFail();

        $vatCredit = (float) $entry->items->filter(fn ($i) => $i->account->code === '2102')->sum('credit');
        $this->assertEquals(24.0, $vatCredit);
    }

    public function test_inclusive_rate_extracts_the_base(): void
    {
        $vat14Inc = TaxRate::create([
            'tenant_id' => $this->tenant->id,
            'name' => ['en' => 'VAT 14% Inclusive', 'ar' => 'شامل 14%'],
            'rate' => 14,
            'is_inclusive' => true,
            'is_active' => true,
        ]);

        $calc = app(TaxService::class)->line(1, 114.0, 0, $vat14Inc);
        $this->assertEquals(100.0, $calc['base']);
        $this->assertEquals(14.0, $calc['tax']);
        $this->assertEquals(114.0, $calc['total']);
    }

    public function test_exclusive_rate_adds_to_the_total(): void
    {
        $vat14Exc = TaxRate::create([
            'tenant_id' => $this->tenant->id,
            'name' => ['en' => 'VAT 14% Exclusive', 'ar' => 'غير شامل 14%'],
            'rate' => 14,
            'is_inclusive' => false,
            'is_active' => true,
        ]);

        $calc = app(TaxService::class)->line(1, 100.0, 0, $vat14Exc);
        $this->assertEquals(100.0, $calc['base']);
        $this->assertEquals(14.0, $calc['tax']);
        $this->assertEquals(114.0, $calc['total']);
    }

    public function test_return_reverses_the_line_tax_exactly(): void
    {
        $vat14 = TaxRate::create([
            'tenant_id' => $this->tenant->id,
            'name' => ['en' => 'VAT 14%', 'ar' => 'ضريبة 14%'],
            'rate' => 14,
            'is_inclusive' => false,
            'is_active' => true,
        ]);

        $sales = app(SalesService::class);
        $invoice = $sales->createDraftInvoice([
            'customer_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'date' => '2026-12-10',
            'payment_method' => 'credit',
            'items' => [
                ['product_id' => $this->product->id, 'quantity' => 1, 'unit_price' => 100, 'tax_rate_id' => $vat14->id],
            ],
        ], $this->tenant->id);
        $sales->completeInvoice($invoice);

        $return = SalesReturn::create([
            'tenant_id' => $this->tenant->id,
            'customer_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'original_invoice_id' => $invoice->id,
            'return_no' => 'RET-TAX-001',
            'date' => '2026-12-11',
            'total_amount' => 114,
            'tax_amount' => 14,
            'status' => 'draft',
        ]);
        SalesReturnItem::create([
            'sales_return_id' => $return->id,
            'product_id' => $this->product->id,
            'quantity' => 1,
            'unit_price' => 100,
            'subtotal' => 100,
            'tax_rate_id' => $vat14->id,
            'tax_base' => 100,
            'tax_amount' => 14,
        ]);

        $sales->processReturn($return);

        $retEntry = JournalEntry::with('items.account')->where('reference_no', 'RET-TAX-001')->firstOrFail();
        $vatDebit = (float) $retEntry->items->filter(fn ($i) => $i->account->code === '2102')->sum('debit');
        $this->assertEquals(14.0, $vatDebit);
    }

    public function test_recurring_invoice_carries_tax(): void
    {
        $vat14 = TaxRate::create([
            'tenant_id' => $this->tenant->id,
            'name' => ['en' => 'VAT 14%', 'ar' => 'ضريبة 14%'],
            'rate' => 14,
            'is_inclusive' => false,
            'is_active' => true,
        ]);

        $recurringService = app(RecurringInvoiceService::class);
        $template = $recurringService->createRecurringInvoice([
            'customer_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'title' => 'Monthly Subscription',
            'start_date' => now()->format('Y-m-d'),
            'frequency' => 'monthly',
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'description' => 'Monthly Hosting',
                    'quantity' => 1,
                    'unit_price' => 100,
                    'discount' => 0,
                    'tax_rate_id' => $vat14->id,
                ],
            ],
        ]);

        $generated = $recurringService->generateInvoice($template);
        $this->assertNotNull($generated);
        $this->assertEquals(14.0, (float) $generated->tax_amount);
        $this->assertEquals(114.0, (float) $generated->total_amount);
    }
}
