<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Customer;
use App\Models\InvoiceAllocation;
use App\Models\JournalEntry;
use App\Models\JournalItem;
use App\Models\Product;
use App\Models\SalesInvoice;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Voucher;
use App\Models\Warehouse;
use App\Services\AccountingService;
use App\Services\ArSubledgerService;
use App\Services\InventoryService;
use App\Services\SalesService;
use App\Services\VoucherService;
use Database\Seeders\StandardCOASeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArSubledgerReconciliationTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $user;
    private Warehouse $warehouse;
    private Product $product;
    private Customer $customer;
    private SalesService $sales;
    private VoucherService $vouchers;
    private ArSubledgerService $arSubledger;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'AR Recon Tenant',
            'domain' => 'ar-recon.test',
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
            'name' => 'Main WH',
            'location' => 'Riyadh',
            'is_active' => true,
        ]);

        $this->product = Product::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Widget AR',
            'sku' => 'AR-001',
            'cost_price' => 50,
            'sell_price' => 100,
            'reorder_level' => 1,
            'is_active' => true,
        ]);

        app(InventoryService::class)->adjustStock($this->product->id, $this->warehouse->id, 100, 'purchase', 'Init', null, null, 50.0);

        $this->customer = Customer::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Dayne Hauck',
            'email' => 'dayne@ar-recon.test',
            'phone' => '0500000123',
        ]);

        $this->sales = app(SalesService::class);
        $this->vouchers = app(VoucherService::class);
        $this->arSubledger = app(ArSubledgerService::class);
    }

    public function test_invoice_partial_payment_and_return_agree_across_gl_aging_and_statement(): void
    {
        // 1. Pure credit invoice: 10 x 100 = 1,000
        $inv1 = $this->sales->createDraftInvoice([
            'customer_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'date' => '2026-06-01',
            'payment_method' => 'credit',
            'paid_amount' => 0,
            'items' => [['product_id' => $this->product->id, 'quantity' => 10, 'unit_price' => 100]],
        ], $this->tenant->id);
        $this->sales->completeInvoice($inv1);

        // 2. Partial cash-at-invoice sale: 15 x 100 = 1,500, paid 300 cash at sale -> 1,200 AR (Dayne Hauck SAL-00159 pattern)
        $inv2 = $this->sales->createDraftInvoice([
            'customer_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'date' => '2026-06-02',
            'payment_method' => 'cash',
            'paid_amount' => 300,
            'items' => [['product_id' => $this->product->id, 'quantity' => 15, 'unit_price' => 100]],
        ], $this->tenant->id);
        $this->sales->completeInvoice($inv2);

        // 3. Receipt voucher of 400 (allocated to open invoices)
        $cashAcc = Account::where('tenant_id', $this->tenant->id)->where('code', '1101')->firstOrFail();
        $this->vouchers->processVoucher([
            'type' => 'receipt',
            'date' => '2026-06-05',
            'amount' => 400,
            'safe_account_id' => $cashAcc->id,
            'customer_id' => $this->customer->id,
            'notes' => 'Partial payment',
        ]);

        // 4. Credit sales return of 2 x 100 = 200
        $this->sales->createAndProcessReturn([
            'customer_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'original_invoice_id' => $inv1->id,
            'date' => '2026-06-08',
            'items' => [['product_id' => $this->product->id, 'quantity' => 2, 'unit_price' => 100]],
        ], $this->tenant->id);

        // Expected: 1,000 + (1,500 - 300) - 400 - 200 = 1,600.00
        $recon = $this->arSubledger->reconcile($this->tenant->id, '2026-06-30');
        $stmt = $this->arSubledger->getCustomerStatement($this->tenant->id, $this->customer->id, '2026-06-01', '2026-06-30');

        $this->assertEqualsWithDelta(1600.0, $recon['gl_balance'], 0.001);
        $this->assertEqualsWithDelta(1600.0, $recon['aging_total'], 0.001);
        $this->assertEqualsWithDelta(1600.0, $recon['statement_total'], 0.001);
        $this->assertEqualsWithDelta(1600.0, $stmt['closing_balance'], 0.001);
        $this->assertEqualsWithDelta(0.0, $recon['gl_vs_aging_diff'], 0.001);
        $this->assertEqualsWithDelta(0.0, $recon['aging_vs_statement_diff'], 0.001);

        // Statement explicitly lists the 300 invoice-time cash payment row
        $cashRows = $stmt['transactions']->where('type', 'invoice_payment');
        $this->assertCount(1, $cashRows);
        $this->assertEqualsWithDelta(300.0, (float) $cashRows->first()['credit'], 0.001);

        $this->artisan('ar:reconcile', ['--tenant' => $this->tenant->id, '--as-of' => '2026-06-30'])
            ->assertExitCode(0);
    }

    public function test_unapplied_receipt_is_shown_explicitly_and_reconciles_all_three(): void
    {
        $cashAcc = Account::where('tenant_id', $this->tenant->id)->where('code', '1101')->firstOrFail();

        // Advance receipt of 450 BEFORE any invoice exists (100% unapplied)
        $this->vouchers->processVoucher([
            'type' => 'receipt',
            'date' => '2026-06-10',
            'amount' => 450,
            'safe_account_id' => $cashAcc->id,
            'customer_id' => $this->customer->id,
            'notes' => 'Advance deposit',
        ]);

        $recon = $this->arSubledger->reconcile($this->tenant->id, '2026-06-30');
        $stmt = $this->arSubledger->getCustomerStatement($this->tenant->id, $this->customer->id, '2026-06-01', '2026-06-30');

        // All three agree at -450.00 (customer credit balance), and unapplied credit is explicitly 450.00
        $this->assertEqualsWithDelta(-450.0, $recon['gl_balance'], 0.001);
        $this->assertEqualsWithDelta(-450.0, $recon['aging_total'], 0.001);
        $this->assertEqualsWithDelta(-450.0, $recon['statement_total'], 0.001);
        $this->assertEqualsWithDelta(-450.0, $stmt['closing_balance'], 0.001);
        $this->assertEqualsWithDelta(450.0, $stmt['unapplied_credit'], 0.001);
        $this->assertEqualsWithDelta(450.0, $recon['unapplied_credit_total'], 0.001);

        $receiptRow = $stmt['transactions']->firstWhere('type', 'receipt');
        $this->assertNotNull($receiptRow);
        $this->assertTrue($receiptRow['is_unapplied']);
        $this->assertEqualsWithDelta(450.0, $receiptRow['unapplied_amount'], 0.001);
    }

    public function test_legacy_unallocated_vouchers_and_invoice_cash_payments_reconcile_without_double_counting(): void
    {
        $arAcc = Account::where('tenant_id', $this->tenant->id)->where('code', '1103')->firstOrFail();
        $cashAcc = Account::where('tenant_id', $this->tenant->id)->where('code', '1101')->firstOrFail();
        $revAcc = Account::where('tenant_id', $this->tenant->id)->where('code', '4100')->firstOrFail();

        // Simulate legacy SAL-00159: total 11,523.66, cash at sale 1,077.85, AR debit 10,445.81, ZERO invoice_allocations
        SalesInvoice::create([
            'tenant_id' => $this->tenant->id,
            'customer_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'date' => '2026-12-03',
            'invoice_no' => 'SAL-00159',
            'subtotal' => 11523.66,
            'tax_amount' => 0,
            'discount_amount' => 0,
            'total_amount' => 11523.66,
            'paid_amount' => 1077.85,
            'due_amount' => 10445.81,
            'payment_method' => 'cash',
            'payment_status' => 'partial',
            'status' => 'completed',
        ]);

        app(AccountingService::class)->createEntry('2026-12-03', 'Legacy SAL-00159', [
            ['account_id' => $cashAcc->id, 'debit' => 1077.85, 'credit' => 0],
            ['account_id' => $arAcc->id, 'debit' => 10445.81, 'credit' => 0],
            ['account_id' => $revAcc->id, 'debit' => 0, 'credit' => 11523.66],
        ], 'SAL-00159');

        // Plus a legacy unallocated receipt voucher of 2,000.00 (no invoice_allocations row)
        Voucher::create([
            'tenant_id' => $this->tenant->id,
            'voucher_no' => 'RV-LEGACY-1',
            'type' => 'receipt',
            'date' => '2026-12-05',
            'amount' => 2000.00,
            'safe_account_id' => $cashAcc->id,
            'customer_id' => $this->customer->id,
        ]);

        app(AccountingService::class)->createEntry('2026-12-05', 'Legacy RV', [
            ['account_id' => $cashAcc->id, 'debit' => 2000.00, 'credit' => 0],
            ['account_id' => $arAcc->id, 'debit' => 0, 'credit' => 2000.00],
        ], 'RV-LEGACY-1');

        $this->assertSame(0, InvoiceAllocation::withoutGlobalScopes()->where('tenant_id', $this->tenant->id)->count());

        // Expected: 10,445.81 - 2,000.00 = 8,445.81 across GL, Aging, and Statement
        $recon = $this->arSubledger->reconcile($this->tenant->id, '2026-12-15');
        $stmt = $this->arSubledger->getCustomerStatement($this->tenant->id, $this->customer->id, '2026-12-01', '2026-12-15');

        $this->assertEqualsWithDelta(8445.81, $recon['gl_balance'], 0.001);
        $this->assertEqualsWithDelta(8445.81, $recon['aging_total'], 0.001);
        $this->assertEqualsWithDelta(8445.81, $recon['statement_total'], 0.001);
        $this->assertEqualsWithDelta(8445.81, $stmt['closing_balance'], 0.001);
        $this->assertEqualsWithDelta(0.0, $recon['gl_vs_aging_diff'], 0.001);
        $this->assertEqualsWithDelta(0.0, $recon['aging_vs_statement_diff'], 0.001);
    }

    public function test_ap_purchase_payment_and_unapplied_voucher_agree_across_gl_aging_and_statement(): void
    {
        $supplier = \App\Models\Supplier::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Supplier AP',
            'email' => 'sup@ar-recon.test',
            'phone' => '0500000999',
        ]);

        $purchaseService = app(\App\Services\PurchaseService::class);
        $inv = $purchaseService->createDraftInvoice([
            'supplier_id' => $supplier->id,
            'warehouse_id' => $this->warehouse->id,
            'date' => '2026-06-01',
            'payment_method' => 'cash',
            'paid_amount' => 250,
            'items' => [['product_id' => $this->product->id, 'quantity' => 10, 'cost_price' => 100]],
        ], $this->tenant->id);
        $purchaseService->completeInvoice($inv);

        $cashAcc = Account::where('tenant_id', $this->tenant->id)->where('code', '1101')->firstOrFail();
        $this->vouchers->processVoucher([
            'type' => 'payment',
            'date' => '2026-06-05',
            'amount' => 300,
            'safe_account_id' => $cashAcc->id,
            'supplier_id' => $supplier->id,
            'notes' => 'Supplier payment',
        ]);

        // Expected AP: 1,000 - 250 (initial cash) - 300 (payment voucher) = 450.00
        $apSubledger = app(\App\Services\ApSubledgerService::class);
        $recon = $apSubledger->reconcile($this->tenant->id, '2026-06-30');
        $stmt = $apSubledger->getSupplierStatement($this->tenant->id, $supplier->id, '2026-06-01', '2026-06-30');

        $this->assertEqualsWithDelta(450.0, $recon['gl_balance'], 0.001);
        $this->assertEqualsWithDelta(450.0, $recon['aging_total'], 0.001);
        $this->assertEqualsWithDelta(450.0, $recon['statement_total'], 0.001);
        $this->assertEqualsWithDelta(450.0, $stmt['closing_balance'], 0.001);
        $this->assertEqualsWithDelta(0.0, $recon['gl_vs_aging_diff'], 0.001);
        $this->assertEqualsWithDelta(0.0, $recon['aging_vs_statement_diff'], 0.001);

        $this->artisan('ar:reconcile', ['--tenant' => $this->tenant->id, '--as-of' => '2026-06-30'])
            ->assertExitCode(0);
    }

    public function test_manual_journal_blocks_direct_posting_to_ar_and_ap_control_accounts(): void
    {
        $accounting = app(AccountingService::class);
        $cashAcc = Account::where('tenant_id', $this->tenant->id)->where('code', '1101')->firstOrFail();
        $arAcc = Account::where('tenant_id', $this->tenant->id)->where('code', '1103')->firstOrFail();
        $apAcc = Account::where('tenant_id', $this->tenant->id)->where('code', '2101')->firstOrFail();
        $expAcc = Account::where('tenant_id', $this->tenant->id)->where('code', '6300')->firstOrFail();

        $arError = $accounting->validateManualJournalLines([
            ['account_id' => $arAcc->id, 'debit' => 100, 'credit' => 0],
            ['account_id' => $cashAcc->id, 'debit' => 0, 'credit' => 100],
        ]);
        $this->assertNotNull($arError);
        $this->assertStringContainsString('1103', $arError);

        $apError = $accounting->validateManualJournalLines([
            ['account_id' => $expAcc->id, 'debit' => 25, 'credit' => 0],
            ['account_id' => $apAcc->id, 'debit' => 0, 'credit' => 25],
        ]);
        $this->assertNotNull($apError);
        $this->assertStringContainsString('2101', $apError);

        // Normal non-control manual entry still passes validation
        $ok = $accounting->validateManualJournalLines([
            ['account_id' => $expAcc->id, 'debit' => 50, 'credit' => 0],
            ['account_id' => $cashAcc->id, 'debit' => 0, 'credit' => 50],
        ]);
        $this->assertNull($ok);
    }
}
