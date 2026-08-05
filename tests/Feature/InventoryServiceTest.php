<?php

namespace Tests\Feature;

use App\Services\InventoryService;
use App\Models\Product;
use App\Models\Warehouse;
use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class InventoryServiceTest extends TestCase
{
    use RefreshDatabase;

    protected $tenant;
    protected $user;
    protected $inventoryService;
    protected $warehouse;
    protected $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Test Tenant',
            'domain' => 'test.local',
            'status' => 'active',
            'plan' => 'premium',
        ]);

        $this->user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'tenant_id' => $this->tenant->id,
            'is_owner' => true,
        ]);

        Auth::login($this->user);

        $this->warehouse = Warehouse::create([
            'tenant_id' => $this->tenant->id,
            'name' => ['ar' => 'مستودع اختبار', 'en' => 'Test Warehouse'],
            'location' => ['ar' => 'موقع اختبار', 'en' => 'Test Location'],
            'status' => true,
        ]);

        $this->product = Product::create([
            'tenant_id' => $this->tenant->id,
            'name' => ['ar' => 'منتج اختبار', 'en' => 'Test Product'],
            'sku' => 'TEST-001',
            'cost_price' => 100.00,
            'selling_price' => 150.00,
            'status' => true,
        ]);

        $this->inventoryService = new InventoryService();
    }

    public function test_can_adjust_stock_increase(): void
    {
        $this->inventoryService->adjustStock(
            $this->product->id,
            $this->warehouse->id,
            50,
            'purchase',
            'Test purchase',
            null
        );

        $inventory = Inventory::where('product_id', $this->product->id)
            ->where('warehouse_id', $this->warehouse->id)
            ->first();

        $this->assertNotNull($inventory);
        $this->assertEquals(50, $inventory->quantity);

        $movement = InventoryMovement::where('product_id', $this->product->id)
            ->where('warehouse_id', $this->warehouse->id)
            ->first();

        $this->assertNotNull($movement);
        $this->assertEquals(50, $movement->quantity);
        $this->assertEquals('purchase', $movement->type);
    }

    public function test_can_adjust_stock_decrease(): void
    {
        // First add stock
        $this->inventoryService->adjustStock(
            $this->product->id,
            $this->warehouse->id,
            100,
            'purchase',
            'Initial stock',
            null
        );

        // Then decrease
        $this->inventoryService->adjustStock(
            $this->product->id,
            $this->warehouse->id,
            -30,
            'sale',
            'Test sale',
            null
        );

        $inventory = Inventory::where('product_id', $this->product->id)
            ->where('warehouse_id', $this->warehouse->id)
            ->first();

        $this->assertEquals(70, $inventory->quantity);
    }

    public function test_can_get_stock(): void
    {
        $this->inventoryService->adjustStock(
            $this->product->id,
            $this->warehouse->id,
            100,
            'purchase',
            'Test purchase',
            null
        );

        $stock = $this->inventoryService->getStock(
            $this->product->id,
            $this->warehouse->id
        );

        $this->assertEquals(100, $stock);
    }

    public function test_creates_inventory_movement_record(): void
    {
        $this->inventoryService->adjustStock(
            $this->product->id,
            $this->warehouse->id,
            25,
            'adjustment',
            'Stock adjustment',
            null
        );

        $movement = InventoryMovement::where('product_id', $this->product->id)
            ->where('warehouse_id', $this->warehouse->id)
            ->first();

        $this->assertNotNull($movement);
        $this->assertEquals(25, $movement->quantity);
        $this->assertEquals('adjustment', $movement->type);
        $this->assertEquals('Stock adjustment', $movement->notes);
    }
}
