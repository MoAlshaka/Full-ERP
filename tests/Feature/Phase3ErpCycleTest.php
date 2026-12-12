<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Deal;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Lead;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\CrmService;
use App\Services\GoodsReceiptService;
use App\Services\HrService;
use App\Services\InventoryService;
use App\Services\QuotationService;
use App\Services\SalesOrderService;
use Database\Seeders\StandardCOASeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class Phase3ErpCycleTest extends TestCase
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

    public function test_full_o2c_cycle_lead_deal_quotation_sales_order_delivery_note_invoice(): void
    {
        $crm = app(CrmService::class);
        $soService = app(SalesOrderService::class);
        $inventory = app(InventoryService::class);

        $product = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
            'cost_price' => 40,
            'selling_price' => 100,
        ]);
        $inventory->adjustStock($product->id, $this->warehouse->id, 50, 'opening', 'Seed');

        // 1. Lead -> Deal -> Quotation (auto-converts Lead to Customer & preserves lead_id)
        $lead = $crm->createLead([
            'name' => 'Enterprise Prospect',
            'email' => 'prospect@example.com',
            'phone' => '01000000000',
            'notes' => 'VIP notes should not become address',
        ]);

        $deal = $crm->createDeal([
            'title' => 'Q3 Supply Deal',
            'value' => 1000,
            'stage' => 'won',
            'probability' => 100,
            'lead_id' => $lead->id,
        ]);

        $quotation = $crm->convertDealToQuotation($deal, [
            ['product_id' => $product->id, 'quantity' => 10, 'unit_price' => 100],
        ]);

        $this->assertEquals($deal->id, $quotation->deal_id);
        $this->assertEquals('converted', $lead->fresh()->status);
        $this->assertNull($quotation->customer->address);
        $this->assertEquals($lead->id, $deal->fresh()->lead_id);

        // 2. Quotation -> Sales Order
        $order = $soService->createFromQuotation($quotation, $this->warehouse->id);
        $this->assertEquals('converted', $quotation->fresh()->status);
        $this->assertEquals('confirmed', $order->status);

        // 3. Partial Delivery Note (4 of 10)
        $dn1 = $soService->dispatchDeliveryNote($order, [
            ['product_id' => $product->id, 'quantity' => 4],
        ]);
        $this->assertEquals('dispatched', $dn1->status);
        $this->assertEquals('partial_delivered', $order->fresh()->status);
        $this->assertEquals(46.0, (float) $inventory->getStock($product->id, $this->warehouse->id));

        // 4. Final Delivery Note (6 of 10)
        $soService->dispatchDeliveryNote($order->fresh(), [
            ['product_id' => $product->id, 'quantity' => 6],
        ]);
        $this->assertEquals('delivered', $order->fresh()->status);
        $this->assertEquals(40.0, (float) $inventory->getStock($product->id, $this->warehouse->id));

        // 5. Sales Order -> Sales Invoice
        $invoice = $soService->convertToInvoice($order->fresh(), 'credit', 0);
        $this->assertEquals($order->id, $invoice->sales_order_id);
        $this->assertEquals('invoiced', $order->fresh()->status);
    }

    public function test_full_p2p_cycle_po_grn_and_three_way_match(): void
    {
        $grnService = app(GoodsReceiptService::class);
        $inventory = app(InventoryService::class);

        $supplier = Supplier::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Global Vendor',
            'current_balance' => 0,
            'status' => true,
        ]);

        $product = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
            'cost_price' => 30,
            'selling_price' => 60,
        ]);

        $po = PurchaseOrder::create([
            'tenant_id' => $this->tenant->id,
            'reference_no' => 'PO-3WM-001',
            'supplier_id' => $supplier->id,
            'warehouse_id' => $this->warehouse->id,
            'date' => '2026-03-01',
            'status' => 'pending',
            'total_amount' => 300,
            'user_id' => $this->user->id,
        ]);

        PurchaseOrderItem::create([
            'purchase_order_id' => $po->id,
            'product_id' => $product->id,
            'quantity' => 10,
            'received_quantity' => 0,
            'cost_price' => 30,
            'subtotal' => 300,
        ]);

        // 1. Receive partial GRN (6 of 10)
        $grn = $grnService->receiveFromPurchaseOrder($po, [
            ['product_id' => $product->id, 'received_quantity' => 6, 'unit_cost' => 30],
        ]);
        $this->assertEquals('received', $grn->status);
        $this->assertEquals('partial', $po->fresh()->status);
        $this->assertEquals(6.0, (float) $inventory->getStock($product->id, $this->warehouse->id));

        // 2. 3-Way Match MUST block invoicing more than GRN received quantity (8 > 6)
        try {
            $grnService->createInvoiceFromGrn($grn, [
                'items' => [['product_id' => $product->id, 'quantity' => 8, 'cost_price' => 30]],
            ]);
            $this->fail('Expected 3-Way Match exception was not thrown.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('3-Way Match', $e->getMessage());
        }

        // 3. Valid 3-Way Matched Purchase Invoice from GRN (6 == 6)
        $invoice = $grnService->createInvoiceFromGrn($grn);
        $this->assertEquals($po->id, $invoice->purchase_order_id);
        $this->assertEquals($grn->id, $invoice->goods_receipt_note_id);
        $this->assertEquals('invoiced', $grn->fresh()->status);
    }

    public function test_hr_attendance_absences_automatically_deduct_from_payroll_and_pay_via_bank(): void
    {
        $hr = app(HrService::class);

        $dept = Department::create(['tenant_id' => $this->tenant->id, 'name' => 'Operations']);
        $emp = Employee::create([
            'tenant_id' => $this->tenant->id,
            'department_id' => $dept->id,
            'name' => 'Sara Hassan',
            'job_title' => 'Manager',
            'basic_salary' => 3000, // Daily rate = 100
            'joining_date' => '2026-01-01',
            'status' => 'active',
        ]);

        // Record 3 absent days in March 2026 -> 300 automatic deduction
        foreach (['2026-03-02', '2026-03-03', '2026-03-04'] as $date) {
            Attendance::create([
                'tenant_id' => $this->tenant->id,
                'employee_id' => $emp->id,
                'date' => $date,
                'status' => 'absent',
            ]);
        }

        $payroll = $hr->processPayroll([
            'employee_id' => $emp->id,
            'month' => 3,
            'year' => 2026,
            'allowances' => 200,
            'deductions' => 50,
        ]);

        // Expected: deductions = 50 manual + 300 absence = 350; net = 3000 + 200 - 350 = 2850
        $this->assertEquals(350.0, (float) $payroll->deductions);
        $this->assertEquals(2850.0, (float) $payroll->net_salary);

        // Pay via Bank (1102)
        $paid = $hr->payPayroll($payroll, 'bank');
        $this->assertEquals('paid', $paid->status);
    }

    public function test_two_tenants_can_share_same_product_sku(): void
    {
        $tenantB = Tenant::factory()->create();

        $p1 = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
            'sku' => 'SHARED-SKU-001',
        ]);

        $p2 = Product::factory()->create([
            'tenant_id' => $tenantB->id,
            'sku' => 'SHARED-SKU-001',
        ]);

        $this->assertEquals('SHARED-SKU-001', $p1->sku);
        $this->assertEquals('SHARED-SKU-001', $p2->sku);
        $this->assertNotEquals($p1->tenant_id, $p2->tenant_id);
    }
}
