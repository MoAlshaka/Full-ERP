<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Category;
use App\Models\Brand;
use App\Models\Unit;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    protected $tenant;
    protected $user;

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
    }

    public function test_can_create_product(): void
    {
        $category = Category::create([
            'tenant_id' => $this->tenant->id,
            'name' => ['ar' => 'فئة اختبار', 'en' => 'Test Category'],
            'status' => true,
        ]);

        $brand = Brand::create([
            'tenant_id' => $this->tenant->id,
            'name' => ['ar' => 'علامة اختبار', 'en' => 'Test Brand'],
            'status' => true,
        ]);

        $unit = Unit::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Unit',
            'short_name' => 'U',
            'status' => true,
        ]);

        $product = Product::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Test Product',
            'sku' => 'TEST-001',
            'barcode' => '1234567890123',
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'unit_id' => $unit->id,
            'cost_price' => 100.00,
            'selling_price' => 150.00,
            'wholesale_price' => 140.00,
            'reorder_level' => 10,
            'description' => 'Test description',
            'status' => true,
        ]);

        $this->assertDatabaseHas('products', [
            'sku' => 'TEST-001',
            'tenant_id' => $this->tenant->id,
        ]);

        $this->assertEquals('Test Product', $product->name);
    }

    public function test_product_belongs_to_category(): void
    {
        $category = Category::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Category',
            'status' => true,
        ]);

        $product = Product::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Product',
            'sku' => 'TEST-002',
            'category_id' => $category->id,
            'status' => true,
        ]);

        $this->assertInstanceOf(Category::class, $product->category);
        $this->assertEquals($category->id, $product->category->id);
    }

    public function test_product_has_tenant_id(): void
    {
        $product = Product::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Product',
            'sku' => 'TEST-003',
            'status' => true,
        ]);

        $this->assertEquals($this->tenant->id, $product->tenant_id);
    }

    public function test_can_update_product(): void
    {
        $product = Product::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Product',
            'sku' => 'TEST-004',
            'cost_price' => 100.00,
            'status' => true,
        ]);

        $product->update([
            'cost_price' => 120.00,
            'selling_price' => 180.00,
        ]);

        $this->assertEquals(120.00, $product->fresh()->cost_price);
        $this->assertEquals(180.00, $product->fresh()->selling_price);
    }

    public function test_can_delete_product(): void
    {
        $product = Product::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Product',
            'sku' => 'TEST-005',
            'status' => true,
        ]);

        $product->delete();

        $this->assertDatabaseMissing('products', [
            'sku' => 'TEST-005',
        ]);
    }
}
