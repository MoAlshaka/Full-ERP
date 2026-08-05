<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\PurchaseService;
use App\Services\QuotationService;
use App\Services\SalesService;
use Database\Seeders\StandardCOASeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class ErpLogicGapsTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;
    protected User $user;
    protected Warehouse $warehouse;
    protected Customer $customer;
    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create([
            'status' => 'active',
        ]);

        $this->user = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'is_owner' => true,
        ]);

        Auth::login($this->user);
        StandardCOASeeder::seedForTenant($this->tenant->id);

        $this->warehouse = Warehouse::create([
            'tenant_id' => $this->tenant->id,
            'name' => ['ar' => 'مخزن', 'en' => 'WH'],
            'status' => true,
        ]);

        $this->customer = Customer::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Credit Customer',
            'opening_balance' => 0,
            'current_balance' => 0,
            'credit_limit' => 100,
            'status' => true,
        ]);

        $this->product = Product::create([
            'tenant_id' => $this->tenant->id,
            'name' => ['ar' => 'منتج', 'en' => 'Product'],
            'sku' => 'P-1',
            'cost_price' => 10,
            'selling_price' => 20,
            'status' => true,
        ]);
    }

    public function test_quotation_converts_to_draft_invoice(): void
    {
        $quotation = Quotation::create([
            'tenant_id' => $this->tenant->id,
            'reference_number' => 'Q-100',
            'customer_id' => $this->customer->id,
            'date' => now()->toDateString(),
            'subtotal' => 40,
            'discount' => 0,
            'tax_amount' => 0,
            'total_amount' => 40,
            'status' => 'accepted',
        ]);

        QuotationItem::create([
            'quotation_id' => $quotation->id,
            'product_id' => $this->product->id,
            'product_name' => 'Product',
            'quantity' => 2,
            'unit_price' => 20,
            'total' => 40,
        ]);

        $invoice = app(QuotationService::class)->convertToInvoice($quotation, [
            'warehouse_id' => $this->warehouse->id,
            'payment_method' => 'credit',
            'paid_amount' => 0,
        ]);

        $this->assertEquals('draft', $invoice->status);
        $this->assertEquals($quotation->id, $invoice->quotation_id);
        $this->assertEquals('converted', $quotation->fresh()->status);
        $this->assertCount(1, $invoice->items);
    }

    public function test_credit_limit_blocks_complete(): void
    {
        $sales = app(SalesService::class);
        $invoice = $sales->createDraftInvoice([
            'customer_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'payment_method' => 'credit',
            'paid_amount' => 0,
            'tax_amount' => 0,
            'discount_amount' => 0,
            'items' => [
                ['product_id' => $this->product->id, 'quantity' => 10, 'unit_price' => 20],
            ],
        ], $this->tenant->id);

        // Seed stock so credit limit is the failing rule
        \App\Models\Inventory::create([
            'tenant_id' => $this->tenant->id,
            'product_id' => $this->product->id,
            'warehouse_id' => $this->warehouse->id,
            'quantity' => 100,
        ]);

        $this->expectException(\RuntimeException::class);
        $sales->completeInvoice($invoice);
    }

    public function test_weighted_average_updates_product_cost(): void
    {
        \App\Models\Inventory::create([
            'tenant_id' => $this->tenant->id,
            'product_id' => $this->product->id,
            'warehouse_id' => $this->warehouse->id,
            'quantity' => 10,
        ]);
        $this->product->update(['cost_price' => 10]);

        $purchase = app(PurchaseService::class);
        $invoice = $purchase->createDraftInvoice([
            'supplier_id' => \App\Models\Supplier::create([
                'tenant_id' => $this->tenant->id,
                'name' => 'Sup',
                'status' => true,
                'opening_balance' => 0,
                'current_balance' => 0,
            ])->id,
            'warehouse_id' => $this->warehouse->id,
            'date' => now()->toDateString(),
            'payment_method' => 'cash',
            'paid_amount' => 200,
            'tax_amount' => 0,
            'discount_amount' => 0,
            'items' => [
                ['product_id' => $this->product->id, 'quantity' => 10, 'cost_price' => 20],
            ],
        ], $this->tenant->id);

        $purchase->completeInvoice($invoice);

        // (10*10 + 10*20) / 20 = 15
        $this->assertEquals(15.0, (float) $this->product->fresh()->cost_price);
    }

    public function test_vat_accounts_exist_after_seed(): void
    {
        $this->assertNotNull(Account::where('tenant_id', $this->tenant->id)->where('code', '2102')->first());
        $this->assertNotNull(Account::where('tenant_id', $this->tenant->id)->where('code', '1105')->first());
    }
}
