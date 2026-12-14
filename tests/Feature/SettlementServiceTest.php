<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\InvoiceAllocation;
use App\Models\JournalEntry;
use App\Models\Product;
use App\Models\SalesReturn;
use App\Models\SalesReturnItem;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\AccountResolver;
use App\Services\InventoryService;
use App\Services\SalesService;
use App\Services\SettlementService;
use App\Services\VoucherService;
use Database\Seeders\StandardCOASeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class SettlementServiceTest extends TestCase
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

        $this->tenant = Tenant::factory()->create(['name' => 'Settlement Co']);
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
            'name' => 'Open Item Customer',
            'current_balance' => 0,
            'status' => true,
        ]);
        $this->product = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
            'cost_price' => 40,
            'selling_price' => 100,
        ]);

        app(InventoryService::class)->adjustStock($this->product->id, $this->warehouse->id, 100, 'opening', 'Seed');
    }

    public function test_paid_amount_equals_sum_of_allocations(): void
    {
        $sales = app(SalesService::class);
        $vouchers = app(VoucherService::class);
        $resolver = app(AccountResolver::class);

        $invoice = $sales->createDraftInvoice([
            'customer_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'date' => '2026-12-10',
            'payment_method' => 'credit',
            'paid_amount' => 0,
            'items' => [['product_id' => $this->product->id, 'quantity' => 12, 'unit_price' => 100]],
        ], $this->tenant->id);
        $sales->completeInvoice($invoice);

        $vouchers->processVoucher([
            'date' => '2026-12-12',
            'type' => 'receipt',
            'amount' => 500,
            'safe_account_id' => $resolver->cash()->id,
            'customer_id' => $this->customer->id,
        ]);

        $invoice->refresh();
        $allocSum = (float) InvoiceAllocation::where('invoice_type', 'sales')
            ->where('invoice_id', $invoice->id)
            ->sum('amount');

        $this->assertEquals(500.0, (float) $invoice->paid_amount);
        $this->assertEquals(700.0, (float) $invoice->due_amount);
        $this->assertEquals('partial', $invoice->payment_status);
        $this->assertEquals(500.0, $allocSum);
    }

    public function test_voucher_reversal_restores_the_invoice(): void
    {
        $sales = app(SalesService::class);
        $vouchers = app(VoucherService::class);
        $settlement = app(SettlementService::class);
        $resolver = app(AccountResolver::class);

        $invoice = $sales->createDraftInvoice([
            'customer_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'date' => '2026-12-10',
            'payment_method' => 'credit',
            'paid_amount' => 0,
            'items' => [['product_id' => $this->product->id, 'quantity' => 10, 'unit_price' => 100]],
        ], $this->tenant->id);
        $sales->completeInvoice($invoice);

        $voucher = $vouchers->processVoucher([
            'date' => '2026-12-12',
            'type' => 'receipt',
            'amount' => 600,
            'safe_account_id' => $resolver->cash()->id,
            'customer_id' => $this->customer->id,
        ]);

        $this->assertEquals(600.0, (float) $invoice->fresh()->paid_amount);

        // Reverse / deallocate the receipt voucher
        $settlement->deallocate('receipt_voucher', $voucher->id, $this->tenant->id);

        $invoice->refresh();
        $this->assertEquals(0.0, (float) $invoice->paid_amount);
        $this->assertEquals(1000.0, (float) $invoice->due_amount);
        $this->assertEquals('unpaid', $invoice->payment_status);
    }

    public function test_ar_control_account_equals_open_invoices(): void
    {
        $sales = app(SalesService::class);
        $vouchers = app(VoucherService::class);
        $resolver = app(AccountResolver::class);

        $inv1 = $sales->createDraftInvoice([
            'customer_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'date' => '2026-12-01',
            'payment_method' => 'credit',
            'paid_amount' => 0,
            'items' => [['product_id' => $this->product->id, 'quantity' => 5, 'unit_price' => 100]],
        ], $this->tenant->id);
        $sales->completeInvoice($inv1);

        $inv2 = $sales->createDraftInvoice([
            'customer_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'date' => '2026-12-05',
            'payment_method' => 'credit',
            'paid_amount' => 0,
            'items' => [['product_id' => $this->product->id, 'quantity' => 7, 'unit_price' => 100]],
        ], $this->tenant->id);
        $sales->completeInvoice($inv2);

        $vouchers->processVoucher([
            'date' => '2026-12-08',
            'type' => 'receipt',
            'amount' => 400,
            'safe_account_id' => $resolver->cash()->id,
            'customer_id' => $this->customer->id,
        ]);

        // Open invoices = 500 + 700 - 400 = 800
        $this->assertEquals(800.0, (float) $this->customer->fresh()->current_balance);

        $exitCode = Artisan::call('ar:reconcile', ['--tenant' => $this->tenant->id]);
        $this->assertEquals(0, $exitCode, Artisan::output());
    }

    public function test_cash_sale_return_does_not_touch_ar(): void
    {
        $sales = app(SalesService::class);

        $invoice = $sales->createDraftInvoice([
            'customer_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'date' => '2026-12-10',
            'payment_method' => 'cash',
            'paid_amount' => 300,
            'items' => [['product_id' => $this->product->id, 'quantity' => 3, 'unit_price' => 100]],
        ], $this->tenant->id);
        $sales->completeInvoice($invoice);

        $return = SalesReturn::create([
            'tenant_id' => $this->tenant->id,
            'customer_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'original_invoice_id' => $invoice->id,
            'return_no' => 'RET-CASH-001',
            'date' => '2026-12-12',
            'total_amount' => 300,
            'tax_amount' => 0,
            'status' => 'draft',
        ]);

        SalesReturnItem::create([
            'sales_return_id' => $return->id,
            'product_id' => $this->product->id,
            'quantity' => 3,
            'unit_price' => 100,
            'subtotal' => 300,
        ]);

        $sales->processReturn($return);

        $return->refresh();
        $this->assertNotNull($return->credit_note_no);
        $this->assertStringStartsWith('CN-', $return->credit_note_no);

        $returnEntry = JournalEntry::with('items.account')
            ->where('reference_no', 'RET-CASH-001')
            ->firstOrFail();

        $arLine = $returnEntry->items->first(fn ($i) => $i->account->code === '1103');
        $cashCreditLine = $returnEntry->items->first(fn ($i) => $i->account->code === '1101' && (float) $i->credit > 0);

        $this->assertNull($arLine, 'A fully paid cash sale return must never touch AR (1103).');
        $this->assertNotNull($cashCreditLine, 'Cash account (1101) must be credited on cash sale return.');
        $this->assertEquals(300.0, (float) $cashCreditLine->credit);
    }

    public function test_over_allocation_is_rejected(): void
    {
        $sales = app(SalesService::class);
        $settlement = app(SettlementService::class);

        $invoice = $sales->createDraftInvoice([
            'customer_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'date' => '2026-12-10',
            'payment_method' => 'credit',
            'paid_amount' => 0,
            'items' => [['product_id' => $this->product->id, 'quantity' => 2, 'unit_price' => 100]],
        ], $this->tenant->id);
        $sales->completeInvoice($invoice);

        $countBefore = InvoiceAllocation::count();

        try {
            $settlement->allocate($invoice, 'receipt_voucher', 999, 250.0, '2026-12-12');
            $this->fail('Expected RuntimeException for over-allocation.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('Over-allocation', $e->getMessage());
        }

        $this->assertEquals($countBefore, InvoiceAllocation::count());
    }
}
