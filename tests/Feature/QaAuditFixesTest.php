<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\DatabaseNotification;
use App\Models\Product;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoiceItem;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceItem;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\TenantSetting;
use App\Models\User;
use App\Models\Warehouse;
use App\Notifications\SystemNotification;
use Database\Seeders\StandardCOASeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class QaAuditFixesTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;
    protected User $owner;
    protected Warehouse $warehouse;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create(['name' => 'QA Test Co']);
        $this->owner = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'is_owner' => true,
        ]);

        Auth::login($this->owner);
        setPermissionsTeamId($this->tenant->id);
        StandardCOASeeder::seedForTenant($this->tenant->id);

        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationViewPath::class,
        ]);

        $this->warehouse = Warehouse::factory()->create(['tenant_id' => $this->tenant->id]);
    }

    public function test_database_notification_saves_uuid_id_without_sql_1364(): void
    {
        $this->owner->notify(new SystemNotification(
            'Test Title',
            'Test Message',
            '/test',
            'info',
            $this->tenant->id
        ));

        $notification = DatabaseNotification::where('tenant_id', $this->tenant->id)->first();
        $this->assertNotNull($notification);
        $this->assertNotEmpty($notification->id);
        $this->assertEquals('Test Title', $notification->data['title']);
    }

    public function test_detail_pages_for_purchase_sale_and_quotation_return_200(): void
    {
        $supplier = Supplier::create(['tenant_id' => $this->tenant->id, 'name' => 'Sup 1', 'status' => true]);
        $customer = Customer::create(['tenant_id' => $this->tenant->id, 'name' => 'Cus 1', 'status' => true]);
        $product = Product::factory()->create(['tenant_id' => $this->tenant->id]);

        $purchase = PurchaseInvoice::create([
            'tenant_id' => $this->tenant->id,
            'supplier_id' => $supplier->id,
            'warehouse_id' => $this->warehouse->id,
            'date' => '2026-12-12',
            'reference_no' => 'PUR-QA-001',
            'status' => 'draft',
            'payment_status' => 'unpaid',
            'payment_method' => 'credit',
            'total_amount' => 100,
            'tax_amount' => 0,
            'discount_amount' => 0,
            'paid_amount' => 0,
            'due_amount' => 100,
        ]);
        PurchaseInvoiceItem::create([
            'purchase_invoice_id' => $purchase->id,
            'product_id' => $product->id,
            'quantity' => 10,
            'cost_price' => 10,
            'subtotal' => 100,
        ]);

        $sale = SalesInvoice::create([
            'tenant_id' => $this->tenant->id,
            'customer_id' => $customer->id,
            'warehouse_id' => $this->warehouse->id,
            'date' => '2026-12-12',
            'invoice_no' => 'SAL-QA-001',
            'status' => 'draft',
            'payment_status' => 'unpaid',
            'payment_method' => 'credit',
            'total_amount' => 40,
            'tax_amount' => 0,
            'discount_amount' => 0,
            'paid_amount' => 0,
            'due_amount' => 40,
        ]);
        SalesInvoiceItem::create([
            'sales_invoice_id' => $sale->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 20,
            'cost_price' => 10,
            'subtotal' => 40,
        ]);

        $quotation = Quotation::create([
            'tenant_id' => $this->tenant->id,
            'customer_id' => $customer->id,
            'reference_number' => 'QUO-QA-001',
            'date' => '2026-12-12',
            'status' => 'draft',
            'subtotal' => 40,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'total_amount' => 40,
            'user_id' => $this->owner->id,
        ]);
        QuotationItem::create([
            'quotation_id' => $quotation->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 20,
            'total' => 40,
        ]);

        $this->assertEquals('QA Test Co', tenant('name'));

        $this->actingAs($this->owner)->get(route('tenant.purchases.show', $purchase))->assertOk();
        $this->actingAs($this->owner)->get(route('tenant.sales.show', $sale))->assertOk();
        $this->actingAs($this->owner)->get(route('tenant.quotations.show', $quotation))->assertOk();
    }

    public function test_supplier_statement_excludes_draft_invoices_and_shows_reference_no(): void
    {
        $supplier = Supplier::create(['tenant_id' => $this->tenant->id, 'name' => 'Sup Statement', 'status' => true]);

        // Draft invoice MUST NOT appear in statement
        PurchaseInvoice::create([
            'tenant_id' => $this->tenant->id,
            'supplier_id' => $supplier->id,
            'warehouse_id' => $this->warehouse->id,
            'date' => '2026-12-12',
            'reference_no' => 'PUR-DRAFT-999',
            'status' => 'draft',
            'payment_status' => 'unpaid',
            'payment_method' => 'credit',
            'total_amount' => 100,
            'tax_amount' => 0,
            'discount_amount' => 0,
            'paid_amount' => 0,
            'due_amount' => 100,
        ]);

        // Completed invoice MUST appear with its reference_no
        PurchaseInvoice::create([
            'tenant_id' => $this->tenant->id,
            'supplier_id' => $supplier->id,
            'warehouse_id' => $this->warehouse->id,
            'date' => '2026-12-12',
            'reference_no' => 'PUR-COMP-100',
            'status' => 'completed',
            'payment_status' => 'unpaid',
            'payment_method' => 'credit',
            'total_amount' => 250,
            'tax_amount' => 0,
            'discount_amount' => 0,
            'paid_amount' => 0,
            'due_amount' => 250,
        ]);

        $response = $this->actingAs($this->owner)->get(route('tenant.reports.supplier-statement', [
            'supplier_id' => $supplier->id,
            'from' => '2026-12-01',
            'to' => '2026-12-31',
        ]));

        $response->assertOk();
        $response->assertSee('PUR-COMP-100');
        $response->assertDontSee('PUR-DRAFT-999');
    }

    public function test_restricted_user_cannot_see_executive_financial_kpis_on_dashboard(): void
    {
        Permission::firstOrCreate(['name' => 'view sales', 'guard_name' => 'web']);
        $salesUser = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'is_owner' => false,
        ]);
        $salesUser->givePermissionTo('view sales');

        $response = $this->actingAs($salesUser)->get(route('tenant.dashboard'));
        $response->assertOk();
        $response->assertDontSee('performanceChart');
        $response->assertDontSee(route('tenant.quotations.index'));
    }

    public function test_tenant_currency_helper_reads_configured_currency(): void
    {
        TenantSetting::set('currency', 'SAR');
        $this->assertNotEmpty(tenantCurrency());
        $this->assertStringNotContainsString('KWD', tenantCurrency());
    }

    public function test_external_reference_keeps_auto_generated_document_numbers(): void
    {
        $purchaseService = app(\App\Services\PurchaseService::class);
        $salesService = app(\App\Services\SalesService::class);

        $supplier = Supplier::create(['tenant_id' => $this->tenant->id, 'name' => 'Sup Ext', 'status' => true]);
        $customer = Customer::create(['tenant_id' => $this->tenant->id, 'name' => 'Cus Ext', 'status' => true]);
        $product = Product::factory()->create(['tenant_id' => $this->tenant->id, 'cost_price' => 10, 'selling_price' => 20]);

        $purchase = $purchaseService->createDraftInvoice([
            'supplier_id' => $supplier->id,
            'warehouse_id' => $this->warehouse->id,
            'date' => '2026-12-14',
            'external_reference' => 'SUP-PAPER-999',
            'payment_method' => 'credit',
            'items' => [['product_id' => $product->id, 'quantity' => 2, 'cost_price' => 10]],
        ], $this->tenant->id);

        $this->assertStringStartsWith('PUR-', $purchase->reference_no);
        $this->assertEquals('SUP-PAPER-999', $purchase->external_reference);

        $sale = $salesService->createDraftInvoice([
            'customer_id' => $customer->id,
            'warehouse_id' => $this->warehouse->id,
            'date' => '2026-12-14',
            'external_reference' => 'CUST-PO-777',
            'payment_method' => 'credit',
            'items' => [['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 20]],
        ], $this->tenant->id);

        $this->assertStringStartsWith('SAL-', $sale->invoice_no);
        $this->assertEquals('CUST-PO-777', $sale->external_reference);
    }
}
