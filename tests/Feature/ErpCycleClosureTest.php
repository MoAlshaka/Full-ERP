<?php

namespace Tests\Feature;

use App\Http\Controllers\Tenant\ManualJournalController;
use App\Models\Account;
use App\Models\BOM;
use App\Models\BOMItem;
use App\Models\Customer;
use App\Models\Department;
use App\Models\Employee;
use App\Models\ExpenseCategory;
use App\Models\JournalEntry;
use App\Models\Product;
use App\Models\ProductionOrder;
use App\Models\SalesInvoice;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\AccountingService;
use App\Services\DocumentNumberService;
use App\Services\ExpenseService;
use App\Services\FixedAssetService;
use App\Services\HrService;
use App\Services\InventoryService;
use App\Services\ManufacturingService;
use App\Services\SalesService;
use App\Services\VoucherService;
use Database\Seeders\StandardCOASeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class ErpCycleClosureTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;
    protected User $user;
    protected Warehouse $warehouse;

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

        StandardCOASeeder::seedForTenant($this->tenant->id);

        $this->warehouse = Warehouse::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);
    }

    public function test_manual_journal_controller_resolves_without_class_not_found(): void
    {
        $controller = app(ManualJournalController::class);
        $this->assertInstanceOf(ManualJournalController::class, $controller);
    }

    public function test_balance_sheet_stays_balanced_with_revenue_expenses_and_fixed_assets(): void
    {
        $accounting = app(AccountingService::class);
        $expenseService = app(ExpenseService::class);
        $fixedAssetService = app(FixedAssetService::class);

        $cash = $accounting->getAccountByCode('1101');
        $capital = $accounting->getAccountByCode('3100');

        // 1. Capital injection
        $accounting->createEntry('2026-01-01', 'Initial Capital', [
            ['account_id' => $cash->id, 'debit' => 50000, 'credit' => 0],
            ['account_id' => $capital->id, 'debit' => 0, 'credit' => 50000],
        ], 'CAP-001', 'manual');

        // 2. Record an Expense (now posts to GL!)
        $category = ExpenseCategory::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Electricity',
            'status' => true,
        ]);

        $expense = $expenseService->createExpense([
            'expense_category_id' => $category->id,
            'title' => 'Office Electricity',
            'amount' => 1200,
            'date' => '2026-01-10',
            'payment_method' => 'cash',
        ]);

        $this->assertTrue(
            JournalEntry::where('reference_no', $expense->reference_number)->exists(),
            'Expense must create a balanced GL entry'
        );

        // 3. Purchase & depreciate a Fixed Asset using StandardCOASeeder accounts (no null crash!)
        $asset = $fixedAssetService->createAsset([
            'name' => 'Delivery Van',
            'purchase_date' => '2026-01-15',
            'purchase_cost' => 10000,
            'salvage_value' => 1000,
            'useful_life_years' => 5,
            'depreciation_method' => 'straight_line',
        ]);

        $dep = $fixedAssetService->calculateDepreciation($asset, 2026);
        $this->assertNotNull($dep);

        // 4. Verify Balance Sheet is balanced including Current Period Net Income
        $bs = $accounting->getBalanceSheet('2026-12-31');
        $this->assertTrue($bs['is_balanced'], 'Balance Sheet must remain balanced after expenses and depreciation');
        $this->assertEquals(-3000.0, round($bs['net_income'], 2)); // -1200 expense - 1800 depreciation
    }

    public function test_receipt_voucher_allocates_fifo_to_open_sales_invoices(): void
    {
        $salesService = app(SalesService::class);
        $voucherService = app(VoucherService::class);
        $inventoryService = app(InventoryService::class);
        $accounting = app(AccountingService::class);

        $customer = Customer::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Acme Corp',
            'current_balance' => 0,
            'status' => true,
        ]);

        $product = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
            'cost_price' => 50,
            'selling_price' => 100,
        ]);

        $inventoryService->adjustStock($product->id, $this->warehouse->id, 20, 'opening', 'Seed');

        $invoice = $salesService->createDraftInvoice([
            'customer_id' => $customer->id,
            'warehouse_id' => $this->warehouse->id,
            'date' => '2026-02-01',
            'payment_method' => 'credit',
            'paid_amount' => 0,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 5, 'unit_price' => 100],
            ],
        ], $this->tenant->id);

        $salesService->completeInvoice($invoice);
        $this->assertEquals('unpaid', $invoice->fresh()->payment_status);
        $this->assertEquals(500.0, (float) $invoice->fresh()->due_amount);

        // Collect 500 via Receipt Voucher
        $cash = $accounting->getAccountByCode('1101');
        $voucherService->processVoucher([
            'date' => '2026-02-05',
            'type' => 'receipt',
            'amount' => 500,
            'safe_account_id' => $cash->id,
            'customer_id' => $customer->id,
        ]);

        $invoice->refresh();
        $this->assertEquals('paid', $invoice->payment_status);
        $this->assertEquals(0.0, (float) $invoice->due_amount);
        $this->assertEquals(500.0, (float) $invoice->paid_amount);
    }

    public function test_sales_overpayment_does_not_crash_with_unbalanced_gl(): void
    {
        $salesService = app(SalesService::class);
        $inventoryService = app(InventoryService::class);

        $customer = Customer::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Walk-in',
            'current_balance' => 0,
            'status' => true,
        ]);

        $product = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
            'cost_price' => 40,
            'selling_price' => 100,
        ]);

        $inventoryService->adjustStock($product->id, $this->warehouse->id, 10, 'opening', 'Seed');

        // Customer tenders 200 for a 100 invoice
        $invoice = $salesService->createDraftInvoice([
            'customer_id' => $customer->id,
            'warehouse_id' => $this->warehouse->id,
            'date' => '2026-02-10',
            'payment_method' => 'cash',
            'paid_amount' => 200,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 100],
            ],
        ], $this->tenant->id);

        $salesService->completeInvoice($invoice);
        $this->assertEquals('completed', $invoice->fresh()->status);
        $this->assertEquals(100.0, (float) $invoice->fresh()->paid_amount);
    }

    public function test_inventory_adjustment_posts_gl_and_transfer_blocks_negative_stock(): void
    {
        $inventoryService = app(InventoryService::class);
        $warehouse2 = Warehouse::factory()->create(['tenant_id' => $this->tenant->id]);
        $product = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
            'cost_price' => 25,
            'selling_price' => 40,
        ]);

        $inventoryService->createAdjustment([
            'product_id' => $product->id,
            'warehouse_id' => $this->warehouse->id,
            'adjustment_type' => 'add',
            'quantity' => 10,
            'date' => '2026-02-12',
            'notes' => 'Found extra stock',
        ]);

        $this->assertTrue(
            JournalEntry::where('reference_no', 'like', 'ADJ-' . $product->id . '-%')->exists(),
            'Inventory adjustment must post a GL entry'
        );

        $this->expectException(\Exception::class);
        $inventoryService->transferStock($product->id, $this->warehouse->id, $warehouse2->id, 50, 'Too much');
    }

    public function test_manufacturing_updates_finished_good_wac_and_posts_gl(): void
    {
        $mrp = app(ManufacturingService::class);

        $raw = Product::factory()->create(['tenant_id' => $this->tenant->id, 'cost_price' => 20]);
        $finished = Product::factory()->create(['tenant_id' => $this->tenant->id, 'cost_price' => 0]);

        app(InventoryService::class)->adjustStock($raw->id, $this->warehouse->id, 20, 'opening_balance', null, 'Seed raw stock', 20);

        $bom = BOM::create(['tenant_id' => $this->tenant->id, 'product_id' => $finished->id]);
        BOMItem::create(['bom_id' => $bom->id, 'product_id' => $raw->id, 'quantity' => 2, 'waste_percentage' => 0]);

        $order = ProductionOrder::create([
            'tenant_id' => $this->tenant->id,
            'order_no' => 'PROD-TEST-01',
            'product_id' => $finished->id,
            'warehouse_id' => $this->warehouse->id,
            'quantity' => 5,
            'labor_cost_per_unit' => 10,
            'status' => 'pending',
        ]);

        $mrp->completeOrder($order);

        // Unit cost = (2 * 20) + 10 = 50
        $this->assertEquals(50.0, (float) $finished->fresh()->cost_price);
        $this->assertTrue(JournalEntry::where('reference_no', 'PROD-TEST-01')->exists());
    }

    public function test_hr_payroll_cannot_overwrite_paid_payroll(): void
    {
        $hr = app(HrService::class);

        $dept = Department::create(['tenant_id' => $this->tenant->id, 'name' => 'Finance']);
        $emp = Employee::create([
            'tenant_id' => $this->tenant->id,
            'department_id' => $dept->id,
            'name' => 'Ahmed Ali',
            'job_title' => 'Accountant',
            'basic_salary' => 5000,
            'joining_date' => '2026-01-01',
            'status' => 'active',
        ]);

        $payroll = $hr->processPayroll([
            'employee_id' => $emp->id,
            'month' => 2,
            'year' => 2026,
            'allowances' => 500,
            'deductions' => 0,
        ]);

        $hr->payPayroll($payroll);
        $this->assertEquals('paid', $payroll->fresh()->status);

        $this->expectException(\RuntimeException::class);
        $hr->processPayroll([
            'employee_id' => $emp->id,
            'month' => 2,
            'year' => 2026,
            'allowances' => 500,
            'deductions' => 0,
        ]);
    }

    public function test_document_number_service_handles_above_99999_without_overflow(): void
    {
        $docService = app(DocumentNumberService::class);

        $customer = Customer::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Seq Test',
            'current_balance' => 0,
            'status' => true,
        ]);

        SalesInvoice::create([
            'tenant_id' => $this->tenant->id,
            'customer_id' => $customer->id,
            'warehouse_id' => $this->warehouse->id,
            'date' => '2026-01-01',
            'invoice_no' => 'SAL-99999',
            'status' => 'draft',
            'payment_status' => 'unpaid',
            'payment_method' => 'cash',
            'total_amount' => 10,
            'tax_amount' => 0,
            'discount_amount' => 0,
            'paid_amount' => 0,
            'due_amount' => 10,
        ]);

        SalesInvoice::create([
            'tenant_id' => $this->tenant->id,
            'customer_id' => $customer->id,
            'warehouse_id' => $this->warehouse->id,
            'date' => '2026-01-02',
            'invoice_no' => 'SAL-100000',
            'status' => 'draft',
            'payment_status' => 'unpaid',
            'payment_method' => 'cash',
            'total_amount' => 10,
            'tax_amount' => 0,
            'discount_amount' => 0,
            'paid_amount' => 0,
            'due_amount' => 10,
        ]);

        $next = $docService->nextSalesInvoice($this->tenant->id);
        $this->assertEquals('SAL-100001', $next);
    }
}
