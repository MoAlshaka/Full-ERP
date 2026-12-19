<?php

namespace Tests\Feature;

use App\Services\ManufacturingService;
use App\Models\BOM;
use App\Models\BOMItem;
use App\Models\ProductionOrder;
use App\Models\Product;
use App\Models\Warehouse;
use App\Models\User;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class ManufacturingServiceTest extends TestCase
{
    use RefreshDatabase;

    protected ManufacturingService $manufacturingService;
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

        $this->manufacturingService = app(ManufacturingService::class);
    }

    /**
     * Test completing a production order.
     */
    public function test_complete_production_order()
    {
        // Create finished product
        $finishedProduct = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Finished Product',
            'cost_price' => 50,
        ]);

        // Create raw material
        $rawMaterial = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Raw Material',
            'cost_price' => 10,
        ]);

        // Create warehouse
        $warehouse = Warehouse::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        // Create BOM
        $bom = BOM::create([
            'tenant_id' => $this->tenant->id,
            'product_id' => $finishedProduct->id,
        ]);

        $bomItem = BOMItem::create([
            'bom_id' => $bom->id,
            'product_id' => $rawMaterial->id,
            'quantity' => 2,
            'waste_percentage' => 10,
        ]);

        // Seed raw material stock (negative stock is blocked by InventoryService::adjustStock)
        \App\Models\Inventory::create([
            'tenant_id' => $this->tenant->id,
            'product_id' => $rawMaterial->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 100,
            'avg_cost' => 10,
        ]);

        // Create production order
        $order = ProductionOrder::create([
            'tenant_id' => $this->tenant->id,
            'order_no' => 'PO-001',
            'product_id' => $finishedProduct->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 10,
            'labor_cost_per_unit' => 5,
            'status' => 'pending',
        ]);

        // Complete the order
        $result = $this->manufacturingService->completeOrder($order);

        // Assert the service returned the completed order object
        $this->assertInstanceOf(ProductionOrder::class, $result);
        $this->assertEquals('completed', $order->fresh()->status);

        // Assert total cost is calculated
        // Material cost: (2 * 10 / 0.9) * 10 = 222.22
        // Labor cost: 10 * 5 = 50
        // Total: ~272.22
        $this->assertGreaterThan(0, $order->fresh()->total_cost);
    }

    /**
     * Test completing an already completed order returns false.
     */
    public function test_complete_already_completed_order_returns_false()
    {
        $product = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        $warehouse = Warehouse::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        $order = ProductionOrder::create([
            'tenant_id' => $this->tenant->id,
            'order_no' => 'PO-002',
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 0,
            'labor_cost_per_unit' => 0,
            'status' => 'completed',
        ]);

        $result = $this->manufacturingService->completeOrder($order);

        $this->assertFalse($result);
    }

    /**
     * Test completing order without BOM throws exception.
     */
    public function test_complete_order_without_bom_throws_exception()
    {
        $product = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        $warehouse = Warehouse::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        $order = ProductionOrder::create([
            'tenant_id' => $this->tenant->id,
            'order_no' => 'PO-003',
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 0,
            'labor_cost_per_unit' => 0,
            'status' => 'pending',
        ]);

        $this->expectException(\Exception::class);

        $this->manufacturingService->completeOrder($order);
    }

    /**
     * Test waste percentage calculation in production order.
     */
    public function test_waste_percentage_calculation()
    {
        $finishedProduct = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
            'cost_price' => 50,
        ]);

        $rawMaterial = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
            'cost_price' => 10,
        ]);

        $warehouse = Warehouse::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        // Create BOM with 20% waste
        $bom = BOM::create([
            'tenant_id' => $this->tenant->id,
            'product_id' => $finishedProduct->id,
        ]);

        $bomItem = BOMItem::create([
            'bom_id' => $bom->id,
            'product_id' => $rawMaterial->id,
            'quantity' => 1,
            'waste_percentage' => 20,
        ]);

        \App\Models\Inventory::create([
            'tenant_id' => $this->tenant->id,
            'product_id' => $rawMaterial->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 100,
            'avg_cost' => 10,
        ]);

        $order = ProductionOrder::create([
            'tenant_id' => $this->tenant->id,
            'order_no' => 'PO-004',
            'product_id' => $finishedProduct->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 10,
            'labor_cost_per_unit' => 5,
            'status' => 'pending',
        ]);

        $this->manufacturingService->completeOrder($order);

        // With 20% waste, for 10 units we need: (1 * 10) / 0.8 = 12.5 units
        // Material cost: 12.5 * 10 = 125
        // Labor cost: 10 * 5 = 50
        // Total: 175
        $this->assertEquals(175, $order->fresh()->total_cost);
    }

    /**
     * Test production order with zero waste percentage.
     */
    public function test_production_order_with_zero_waste()
    {
        $finishedProduct = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
            'cost_price' => 50,
        ]);

        $rawMaterial = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
            'cost_price' => 10,
        ]);

        $warehouse = Warehouse::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        // Create BOM with 0% waste
        $bom = BOM::create([
            'tenant_id' => $this->tenant->id,
            'product_id' => $finishedProduct->id,
        ]);

        $bomItem = BOMItem::create([
            'bom_id' => $bom->id,
            'product_id' => $rawMaterial->id,
            'quantity' => 1,
            'waste_percentage' => 0,
        ]);

        \App\Models\Inventory::create([
            'tenant_id' => $this->tenant->id,
            'product_id' => $rawMaterial->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 100,
            'avg_cost' => 10,
        ]);

        $order = ProductionOrder::create([
            'tenant_id' => $this->tenant->id,
            'order_no' => 'PO-005',
            'product_id' => $finishedProduct->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 10,
            'labor_cost_per_unit' => 5,
            'status' => 'pending',
        ]);

        $this->manufacturingService->completeOrder($order);

        // With 0% waste, for 10 units we need: (1 * 10) / 1 = 10 units
        // Material cost: 10 * 10 = 100
        // Labor cost: 10 * 5 = 50
        // Total: 150
        $this->assertEquals(150, $order->fresh()->total_cost);
    }
}
