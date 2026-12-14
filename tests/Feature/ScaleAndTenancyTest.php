<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\RecurringInvoice;
use App\Models\RecurringInvoiceItem;
use App\Models\Tenant;
use App\Models\TenantSetting;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\DocumentNumberService;
use App\Services\InventoryService;
use App\Services\RecurringInvoiceService;
use App\Support\TenantContext;
use Database\Seeders\StandardCOASeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ScaleAndTenancyTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenantA;
    private Tenant $tenantB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenantA = Tenant::create([
            'name' => 'Tenant Alpha',
            'domain' => 'alpha.test',
            'status' => 'active',
        ]);

        $this->tenantB = Tenant::create([
            'name' => 'Tenant Beta',
            'domain' => 'beta.test',
            'status' => 'active',
        ]);
    }

    public function test_numbering_does_not_read_the_whole_table(): void
    {
        /** @var DocumentNumberService $svc */
        $svc = app(DocumentNumberService::class);

        // Warm up the single sequence row once
        $first = $svc->nextSalesInvoice($this->tenantA->id);
        $this->assertSame('SAL-00001', $first);

        $queryCount = 0;
        $tableScanDetected = false;
        DB::listen(function ($query) use (&$queryCount, &$tableScanDetected) {
            $queryCount++;
            if (str_contains(strtolower($query->sql), 'from "sales_invoices"')
                || str_contains(strtolower($query->sql), 'from `sales_invoices`')) {
                $tableScanDetected = true;
            }
        });

        $generated = [$first];
        $prevInt = 1;

        for ($i = 0; $i < 999; $i++) {
            $num = $svc->nextSalesInvoice($this->tenantA->id);
            $generated[] = $num;
            $intVal = (int) substr($num, 4);
            $this->assertGreaterThan($prevInt, $intVal);
            $prevInt = $intVal;
        }

        $this->assertCount(1000, array_unique($generated));
        $this->assertSame('SAL-01000', $generated[999]);
        $this->assertFalse($tableScanDetected, 'DocumentNumberService::next() must not scan sales_invoices table');
        // Constant 2 queries per number (SELECT FOR UPDATE + UPDATE)
        $this->assertLessThanOrEqual(2 * 999, $queryCount);
    }

    public function test_two_tenants_can_share_a_sku(): void
    {
        $p1 = Product::create([
            'tenant_id' => $this->tenantA->id,
            'name' => 'Shared SKU Item A',
            'sku' => 'SHARED-SKU-999',
            'cost_price' => 10,
            'sell_price' => 20,
            'reorder_level' => 1,
            'is_active' => true,
        ]);

        $p2 = Product::create([
            'tenant_id' => $this->tenantB->id,
            'name' => 'Shared SKU Item B',
            'sku' => 'SHARED-SKU-999',
            'cost_price' => 15,
            'sell_price' => 30,
            'reorder_level' => 1,
            'is_active' => true,
        ]);

        $this->assertNotNull($p1->id);
        $this->assertNotNull($p2->id);
        $this->assertSame('SHARED-SKU-999', $p1->sku);
        $this->assertSame('SHARED-SKU-999', $p2->sku);
    }

    public function test_setting_requires_a_tenant(): void
    {
        Auth::logout();

        $this->expectException(\RuntimeException::class);
        TenantSetting::set('currency', 'SAR');
    }

    public function test_run_for_restores_the_previous_tenant(): void
    {
        $userA = User::factory()->create([
            'tenant_id' => $this->tenantA->id,
            'is_owner' => false,
        ]);
        $this->actingAs($userA);

        $this->assertSame($this->tenantA->id, TenantContext::id());

        $insideTenantId = TenantContext::runFor($this->tenantB->id, function () {
            return TenantContext::id();
        });

        $this->assertSame($this->tenantB->id, $insideTenantId);
        $this->assertSame($this->tenantA->id, TenantContext::id());

        // Also restores even when callback throws
        try {
            TenantContext::runFor($this->tenantB->id, function () {
                throw new \RuntimeException('boom');
            });
        } catch (\RuntimeException $e) {
            // expected
        }

        $this->assertSame($this->tenantA->id, TenantContext::id());
    }

    public function test_background_generation_does_not_run_as_owner(): void
    {
        // Create an owner and a limited user in tenant A
        User::factory()->create([
            'tenant_id' => $this->tenantA->id,
            'is_owner' => true,
        ]);

        $limitedUser = User::factory()->create([
            'tenant_id' => $this->tenantA->id,
            'is_owner' => false,
        ]);

        Permission::firstOrCreate(['name' => 'manage accounting', 'guard_name' => 'web']);

        // Seed COA, mappings, warehouse, product, stock, customer, and due recurring invoice for tenant A
        TenantContext::runFor($this->tenantA->id, function () {
            (new StandardCOASeeder())->seedForTenant($this->tenantA->id);
            $this->artisan('accounts:install-mappings', ['--tenant' => $this->tenantA->id])->assertExitCode(0);

            $wh = Warehouse::create([
                'tenant_id' => $this->tenantA->id,
                'name' => 'Main WH',
                'location' => 'Riyadh',
                'is_active' => true,
            ]);

            $product = Product::create([
                'tenant_id' => $this->tenantA->id,
                'name' => 'Subscription Item',
                'sku' => 'REC-001',
                'cost_price' => 10,
                'sell_price' => 100,
                'reorder_level' => 1,
                'is_active' => true,
            ]);

            app(InventoryService::class)->adjustStock($product->id, $wh->id, 50, 'purchase', 'Init', null, null, 10.0);

            $customer = Customer::create([
                'tenant_id' => $this->tenantA->id,
                'name' => 'Recurring Customer',
                'email' => 'rec@alpha.test',
                'phone' => '0501234567',
            ]);

            $recurring = RecurringInvoice::create([
                'tenant_id' => $this->tenantA->id,
                'customer_id' => $customer->id,
                'warehouse_id' => $wh->id,
                'title' => 'Monthly Retainer',
                'invoice_no' => 'RI-00001',
                'frequency' => 'monthly',
                'start_date' => now()->subMonth()->format('Y-m-d'),
                'next_invoice_date' => now()->format('Y-m-d'),
                'is_active' => true,
                'total_amount' => 100,
                'description' => 'Monthly Retainer',
            ]);

            RecurringInvoiceItem::create([
                'recurring_invoice_id' => $recurring->id,
                'product_id' => $product->id,
                'description' => 'Monthly Subscription',
                'quantity' => 1,
                'unit_price' => 100,
                'discount' => 0,
                'subtotal' => 100,
            ]);
        });

        // Run background generation with NO authenticated user (as cron/queue does)
        Auth::logout();
        $generated = app(RecurringInvoiceService::class)->generateAllDueInvoices($this->tenantA->id);

        $this->assertCount(1, $generated);
        // Must NOT have logged in any owner user
        $this->assertFalse(Auth::check());
        $this->assertNull(Auth::user());

        // Inside runFor with a limited user authenticated, permission-gated checks still obey roles
        $this->actingAs($limitedUser);
        $canManage = TenantContext::runFor($this->tenantA->id, function () use ($limitedUser) {
            return $limitedUser->can('manage accounting');
        });
        $this->assertFalse($canManage);
    }
}
