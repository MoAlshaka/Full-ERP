<?php

namespace Database\Seeders\Demo;

use App\Models\Account;
use App\Models\Attendance;
use App\Models\Brand;
use App\Models\BOM;
use App\Models\Category;
use App\Models\CostCenter;
use App\Models\Customer;
use App\Models\Deal;
use App\Models\Delegate;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FixedAsset;
use App\Models\FixedAssetCategory;
use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\Lead;
use App\Models\Payroll;
use App\Models\Product;
use App\Models\ProductionOrder;
use App\Models\PurchaseInvoice;
use App\Models\SalesInvoice;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\TenantSetting;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\AccountingService;
use App\Services\ExpenseService;
use App\Services\FixedAssetService;
use App\Services\InventoryService;
use App\Services\ManufacturingService;
use App\Services\MoneyTransferService;
use App\Services\PurchaseService;
use App\Services\QuotationService;
use App\Services\RecurringInvoiceService;
use App\Services\SalesService;
use App\Services\StockTransferService;
use App\Services\VoucherService;
use Carbon\Carbon;
use Database\Seeders\StandardCOASeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DemoDatasetBuilder
{
    protected ?Command $command;

    protected Tenant $tenant;

    protected User $owner;

    protected int $tenantId;

    /** @var Collection<int, Warehouse> */
    protected Collection $warehouses;

    /** @var Collection<int, Product> */
    protected Collection $products;

    /** @var Collection<int, Customer> */
    protected Collection $customers;

    /** @var Collection<int, Supplier> */
    protected Collection $suppliers;

    /** @var Collection<int, Delegate> */
    protected Collection $delegates;

    /** @var Collection<int, Employee> */
    protected Collection $employees;

    protected Warehouse $mainWarehouse;

    protected Account $cashAccount;

    protected Account $bankAccount;

    protected array $counts = [
        'users' => 15,
        'customers' => 200,
        'suppliers' => 75,
        'products' => 520,
        'purchase_invoices' => 160,
        'sales_invoices' => 260,
        'pos_sales' => 35,
        'purchase_orders' => 45,
        'quotations' => 40,
        'vouchers' => 50,
        'expenses' => 50,
        'leads' => 85,
        'deals' => 55,
        'employees' => 28,
        'fixed_assets' => 18,
        'boms' => 8,
        'production_orders' => 14,
        'recurring_invoices' => 6,
        'money_transfers' => 15,
        'stock_transfers' => 10,
        'sales_returns' => 25,
        'purchase_returns' => 20,
        'manual_journals' => 15,
    ];

    public function __construct(?Command $command = null)
    {
        $this->command = $command;
    }

    public function run(): void
    {
        $this->info('Starting demo dataset for Main Company tenant...');

        $this->resolveTenantContext();
        $this->seedChartOfAccounts();
        $this->seedTenantSettings();
        $this->seedRolesAndUsers();
        $this->seedWarehousesAndUnits();
        $this->seedCategoriesBrandsAndProducts();
        $this->seedCustomersAndSuppliers();
        $this->seedDelegatesAndCostCenters();
        $this->seedOpeningInventory();
        $this->seedPurchaseInvoices();
        $this->seedSalesInvoices();
        $this->seedPosSales();
        $this->seedSalesReturns();
        $this->seedPurchaseReturns();
        $this->seedPurchaseOrders();
        $this->seedQuotations();
        $this->seedVouchers();
        $this->seedManualJournalEntries();
        $this->seedExpenses();
        $this->seedCrm();
        $this->seedHr();
        $this->seedFixedAssets();
        $this->seedManufacturing();
        $this->seedRecurringInvoices();
        $this->seedMoneyTransfers();
        $this->seedStockTransfers();
        $this->seedStockAdjustments();

        $this->info('Demo dataset seeded successfully.');
        $this->info('Login: admin@erp.com / password (tenant owner, domain: main)');
    }

    protected function resolveTenantContext(): void
    {
        $this->tenant = Tenant::where('domain', 'main')->firstOrFail();
        $this->tenantId = (int) $this->tenant->id;

        $this->owner = User::where('email', 'admin@erp.com')->where('tenant_id', $this->tenantId)->firstOrFail();

        Auth::login($this->owner);
        setPermissionsTeamId($this->tenantId);
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    protected function seedChartOfAccounts(): void
    {
        $this->info('Seeding chart of accounts...');

        if (!Account::where('tenant_id', $this->tenantId)->exists()) {
            StandardCOASeeder::seedForTenant($this->tenantId);
        }

        $this->seedSupplementalAccounts();

        $this->cashAccount = Account::where('tenant_id', $this->tenantId)->where('code', '1101')->firstOrFail();
        $this->bankAccount = Account::where('tenant_id', $this->tenantId)->where('code', '1102')->firstOrFail();
    }

    protected function seedSupplementalAccounts(): void
    {
        $fixedAssetsGroup = Account::where('tenant_id', $this->tenantId)->where('code', '1200')->first();

        $accounts = [
            ['code' => '1201', 'name' => ['en' => 'Accumulated Depreciation', 'ar' => 'مجمع الإهلاك'], 'type' => 'asset', 'parent_id' => $fixedAssetsGroup?->id],
            ['code' => '1202', 'name' => ['en' => 'Fixed Assets (Detail)', 'ar' => 'أصول ثابتة - تفصيل'], 'type' => 'asset', 'parent_id' => $fixedAssetsGroup?->id],
            ['code' => '4200', 'name' => ['en' => 'Gain on Disposal', 'ar' => 'أرباح استبعاد الأصول'], 'type' => 'revenue', 'parent_id' => null],
            ['code' => '5200', 'name' => ['en' => 'Depreciation Expense', 'ar' => 'مصروف الإهلاك'], 'type' => 'expense', 'parent_id' => null],
            ['code' => '5300', 'name' => ['en' => 'Loss on Disposal', 'ar' => 'خسائر استبعاد الأصول'], 'type' => 'expense', 'parent_id' => null],
        ];

        foreach ($accounts as $account) {
            Account::firstOrCreate(
                ['tenant_id' => $this->tenantId, 'code' => $account['code']],
                [
                    'name' => $account['name'],
                    'type' => $account['type'],
                    'parent_id' => $account['parent_id'],
                    'is_group' => false,
                    'status' => true,
                ]
            );
        }
    }

    protected function seedTenantSettings(): void
    {
        $settings = [
            'company_name' => 'Al-Madinah Trading Co.',
            'company_email' => 'info@almadinah-demo.com',
            'company_phone' => '+966 11 234 5678',
            'company_address' => 'King Fahd Road, Riyadh, Saudi Arabia',
            'currency' => 'SAR',
            'tax_rate' => '15',
        ];

        foreach ($settings as $key => $value) {
            TenantSetting::set($key, $value);
        }
    }

    protected function seedRolesAndUsers(): void
    {
        $this->info('Seeding demo users and roles...');

        $roleDefinitions = [
            'inventory-manager' => [
                'view inventory', 'manage products', 'manage categories', 'manage brands',
                'manage warehouses', 'manage units', 'adjust stock', 'transfer stock', 'audit stock',
                'view purchases', 'view sales',
            ],
            'hr-manager' => [
                'view employees', 'manage employees', 'manage departments', 'manage attendance', 'manage payroll',
            ],
            'sales-manager' => [
                'view sales', 'create sale', 'edit sale', 'manage customers', 'manage pos',
                'view quotations', 'create quotations', 'view delegates', 'view reports', 'view pipeline', 'manage deals',
            ],
            'purchase-manager' => [
                'view purchases', 'create purchase', 'manage suppliers', 'manage purchase orders',
            ],
        ];

        foreach ($roleDefinitions as $roleName => $permissions) {
            $role = Role::firstOrCreate([
                'name' => $roleName,
                'tenant_id' => $this->tenantId,
                'guard_name' => 'web',
            ]);
            $role->syncPermissions($permissions);
        }

        $users = [
            ['name' => 'Sara Al-Otaibi', 'email' => 'sara.inventory@erp.com', 'role' => 'inventory-manager'],
            ['name' => 'Khalid Al-Harbi', 'email' => 'khalid.sales@erp.com', 'role' => 'sales-manager'],
            ['name' => 'Noura Al-Qahtani', 'email' => 'noura.purchase@erp.com', 'role' => 'purchase-manager'],
            ['name' => 'Faisal Al-Dosari', 'email' => 'faisal.hr@erp.com', 'role' => 'hr-manager'],
            ['name' => 'Lina Al-Mutairi', 'email' => 'lina.accounting@erp.com', 'role' => 'accountant'],
            ['name' => 'Omar Al-Shehri', 'email' => 'omar.sales@erp.com', 'role' => 'salesman'],
            ['name' => 'Huda Al-Zahrani', 'email' => 'huda.sales@erp.com', 'role' => 'salesman'],
            ['name' => 'Youssef Al-Ghamdi', 'email' => 'youssef.inventory@erp.com', 'role' => 'inventory-manager'],
            ['name' => 'Maha Al-Rashid', 'email' => 'maha.accounting@erp.com', 'role' => 'accountant'],
            ['name' => 'Tariq Al-Ansari', 'email' => 'tariq.purchase@erp.com', 'role' => 'purchase-manager'],
            ['name' => 'Rania Al-Fahad', 'email' => 'rania.hr@erp.com', 'role' => 'hr-manager'],
            ['name' => 'Bandar Al-Malki', 'email' => 'bandar.pos@erp.com', 'role' => 'salesman'],
        ];

        foreach ($users as $userData) {
            $user = User::firstOrCreate(
                ['email' => $userData['email']],
                [
                    'name' => $userData['name'],
                    'password' => Hash::make('password'),
                    'tenant_id' => $this->tenantId,
                ]
            );

            $role = Role::where('tenant_id', $this->tenantId)->where('name', $userData['role'])->first();
            if ($role && !$user->hasRole($role->name)) {
                $user->assignRole($role);
            }
        }
    }

    protected function seedWarehousesAndUnits(): void
    {
        $this->info('Seeding warehouses and units...');

        $warehouseData = [
            ['en' => 'Main Warehouse Riyadh', 'ar' => 'المستودع الرئيسي - الرياض', 'loc_en' => 'Industrial Area, Riyadh'],
            ['en' => 'Jeddah Distribution Center', 'ar' => 'مركز توزيع جدة', 'loc_en' => 'North Jeddah'],
            ['en' => 'Dammam Storage', 'ar' => 'مستودع الدمام', 'loc_en' => 'Dammam Port Zone'],
        ];

        $this->warehouses = collect();

        foreach ($warehouseData as $row) {
            $this->warehouses->push(Warehouse::create([
                'tenant_id' => $this->tenantId,
                'name' => ['en' => $row['en'], 'ar' => $row['ar']],
                'location' => ['en' => $row['loc_en'], 'ar' => $row['ar']],
                'status' => true,
            ]));
        }

        $this->mainWarehouse = $this->warehouses->first();

        $piece = Unit::create([
            'tenant_id' => $this->tenantId,
            'name' => 'Piece',
            'short_name' => 'PC',
            'base_unit_id' => null,
            'operator' => '*',
            'operator_value' => 1,
            'status' => true,
        ]);

        $carton = Unit::create([
            'tenant_id' => $this->tenantId,
            'name' => 'Carton',
            'short_name' => 'CTN',
            'base_unit_id' => $piece->id,
            'operator' => '*',
            'operator_value' => 12,
            'status' => true,
        ]);

        Unit::create([
            'tenant_id' => $this->tenantId,
            'name' => 'Box',
            'short_name' => 'BOX',
            'base_unit_id' => $piece->id,
            'operator' => '*',
            'operator_value' => 6,
            'status' => true,
        ]);

        $this->defaultUnitId = $piece->id;
        $this->cartonUnitId = $carton->id;
    }

    protected int $defaultUnitId;

    protected int $cartonUnitId;

    protected function seedCategoriesBrandsAndProducts(): void
    {
        $this->info('Seeding categories, brands, and products...');

        $categoryNames = [
            ['en' => 'Electronics', 'ar' => 'إلكترونيات'],
            ['en' => 'Office Supplies', 'ar' => 'مستلزمات مكتبية'],
            ['en' => 'Furniture', 'ar' => 'أثاث'],
            ['en' => 'Food & Beverages', 'ar' => 'أغذية ومشروبات'],
            ['en' => 'Cleaning Products', 'ar' => 'منتجات تنظيف'],
            ['en' => 'Hardware Tools', 'ar' => 'أدوات ومعدات'],
            ['en' => 'Packaging', 'ar' => 'مواد تغليف'],
            ['en' => 'Safety Equipment', 'ar' => 'معدات السلامة'],
            ['en' => 'IT Accessories', 'ar' => 'ملحقات تقنية'],
            ['en' => 'Raw Materials', 'ar' => 'مواد خام'],
            ['en' => 'Finished Goods', 'ar' => 'منتجات تامة'],
            ['en' => 'Spare Parts', 'ar' => 'قطع غيار'],
        ];

        $categories = collect();
        foreach ($categoryNames as $name) {
            $categories->push(Category::create([
                'tenant_id' => $this->tenantId,
                'name' => $name,
                'status' => true,
            ]));
        }

        $brands = collect();
        foreach (['NovaTech', 'GulfPro', 'AlNoor', 'SmartLine', 'PrimePack', 'SteelMax', 'FreshDay', 'OfficeOne'] as $brandName) {
            $brands->push(Brand::create([
                'tenant_id' => $this->tenantId,
                'name' => ['en' => $brandName, 'ar' => $brandName],
                'status' => true,
            ]));
        }

        $productTemplates = [
            'Wireless Mouse', 'USB-C Hub', 'A4 Copy Paper', 'Ballpoint Pen Pack', 'Office Chair',
            'Standing Desk', 'Mineral Water 500ml', 'Instant Coffee Jar', 'Floor Cleaner 5L', 'Hand Sanitizer',
            'Cordless Drill', 'Screwdriver Set', 'Carton Box Medium', 'Bubble Wrap Roll', 'Safety Helmet',
            'Reflective Vest', 'HDMI Cable 2m', 'Laptop Stand', 'Steel Bolt M8', 'Aluminum Sheet',
            'Finished Cabinet Unit', 'Packaged Gift Set', 'Printer Toner', 'Sticky Notes', 'Whiteboard Marker',
        ];

        $this->products = collect();

        for ($i = 1; $i <= $this->counts['products']; $i++) {
            $template = $productTemplates[($i - 1) % count($productTemplates)];
            $category = $categories->random();
            $brand = $brands->random();
            $cost = fake()->randomFloat(2, 8, 450);
            $margin = fake()->randomFloat(2, 1.15, 1.65);

            $this->products->push(Product::create([
                'tenant_id' => $this->tenantId,
                'name' => [
                    'en' => $template . ' ' . $i,
                    'ar' => 'منتج ' . $template . ' ' . $i,
                ],
                'sku' => sprintf('MAIN-%04d', $i),
                'barcode' => sprintf('628%08d', $i),
                'category_id' => $category->id,
                'brand_id' => $brand->id,
                'unit_id' => fake()->boolean(20) ? $this->cartonUnitId : $this->defaultUnitId,
                'cost_price' => $cost,
                'selling_price' => round($cost * $margin, 2),
                'wholesale_price' => round($cost * ($margin - 0.08), 2),
                'reorder_level' => fake()->numberBetween(5, 40),
                'status' => true,
            ]));
        }
    }

    protected function seedCustomersAndSuppliers(): void
    {
        $this->info('Seeding customers and suppliers...');

        $this->customers = Customer::factory()
            ->count($this->counts['customers'])
            ->forTenant($this->tenantId)
            ->create();

        $this->suppliers = Supplier::factory()
            ->count($this->counts['suppliers'])
            ->forTenant($this->tenantId)
            ->create();
    }

    protected function seedDelegatesAndCostCenters(): void
    {
        $delegateData = [
            ['name' => 'Ahmed Al-Saleh', 'type' => 'percentage', 'value' => 5],
            ['name' => 'Mohammed Al-Rashid', 'type' => 'percentage', 'value' => 7.5],
            ['name' => 'Fatima Al-Qasim', 'type' => 'fixed', 'value' => 250],
            ['name' => 'Hassan Al-Omari', 'type' => 'percentage', 'value' => 4],
            ['name' => 'Layla Al-Harbi', 'type' => 'fixed', 'value' => 180],
        ];

        $this->delegates = collect();
        foreach ($delegateData as $row) {
            $this->delegates->push(Delegate::create([
                'tenant_id' => $this->tenantId,
                'name' => $row['name'],
                'phone' => fake()->phoneNumber(),
                'commission_type' => $row['type'],
                'commission_value' => $row['value'],
                'status' => true,
            ]));
        }

        $centers = ['Sales', 'Operations', 'Administration', 'Logistics', 'Finance'];
        foreach ($centers as $index => $name) {
            CostCenter::create([
                'tenant_id' => $this->tenantId,
                'name' => $name,
                'code' => 'CC-' . str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT),
                'status' => true,
            ]);
        }
    }

    protected function seedOpeningInventory(): void
    {
        $this->info('Seeding opening inventory...');

        $now = now();
        $inventoryRows = [];
        $movementRows = [];

        foreach ($this->products as $product) {
            $qty = fake()->numberBetween(40, 180);

            $inventoryRows[] = [
                'tenant_id' => $this->tenantId,
                'product_id' => $product->id,
                'warehouse_id' => $this->mainWarehouse->id,
                'quantity' => $qty,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            $movementRows[] = [
                'tenant_id' => $this->tenantId,
                'product_id' => $product->id,
                'warehouse_id' => $this->mainWarehouse->id,
                'quantity' => $qty,
                'type' => 'opening',
                'reference_id' => null,
                'user_id' => $this->owner->id,
                'notes' => 'Demo opening stock',
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($inventoryRows, 200) as $chunk) {
            Inventory::insert($chunk);
        }

        foreach (array_chunk($movementRows, 200) as $chunk) {
            InventoryMovement::insert($chunk);
        }
    }

    protected function seedPurchaseInvoices(): void
    {
        $this->info('Seeding purchase invoices...');

        /** @var PurchaseService $service */
        $service = app(PurchaseService::class);

        for ($i = 0; $i < $this->counts['purchase_invoices']; $i++) {
            $items = $this->buildPurchaseItems(fake()->numberBetween(2, 5));
            $totals = $service->calculateTotals($items);
            $paid = fake()->boolean(55) ? $totals['total_amount'] : fake()->randomFloat(2, 0, $totals['total_amount'] * 0.5);
            $paid = min($paid, $totals['total_amount']);

            $invoice = $service->createDraftInvoice([
                'supplier_id' => $this->suppliers->random()->id,
                'warehouse_id' => $this->mainWarehouse->id,
                'date' => $this->randomBusinessDate('-14 months', '-3 days'),
                'payment_method' => $totals['due_amount'] > 0 ? 'credit' : 'cash',
                'paid_amount' => $paid,
                'discount_amount' => 0,
                'tax_amount' => 0,
                'items' => $items,
            ], $this->tenantId);

            $service->completeInvoice($invoice);
        }
    }

    protected function seedSalesInvoices(): void
    {
        $this->info('Seeding sales invoices...');

        /** @var SalesService $service */
        $service = app(SalesService::class);

        $success = 0;
        $attempts = 0;
        $maxAttempts = $this->counts['sales_invoices'] * 3;

        while ($success < $this->counts['sales_invoices'] && $attempts < $maxAttempts) {
            $attempts++;

            try {
                $items = $this->buildSalesItems(fake()->numberBetween(1, 4));
                $totals = $service->calculateInvoiceTotals($items);
                $paid = fake()->boolean(60) ? $totals['total_amount'] : fake()->randomFloat(2, 0, $totals['total_amount'] * 0.6);
                $paid = min($paid, $totals['total_amount']);

                $invoice = $service->createDraftInvoice([
                    'customer_id' => $this->customers->random()->id,
                    'warehouse_id' => $this->mainWarehouse->id,
                    'delegate_id' => fake()->boolean(25) ? $this->delegates->random()->id : null,
                    'date' => $this->randomBusinessDate('-12 months', '-1 day'),
                    'payment_method' => $totals['due_amount'] > 0 ? 'credit' : 'cash',
                    'paid_amount' => $paid,
                    'discount_amount' => fake()->boolean(15) ? fake()->randomFloat(2, 5, 50) : 0,
                    'tax_amount' => fake()->boolean(20) ? round($totals['subtotal'] * 0.15, 2) : 0,
                    'items' => $items,
                ], $this->tenantId);

                $service->completeInvoice($invoice);
                $success++;
            } catch (\Throwable) {
                continue;
            }
        }

        $this->info("Created {$success} completed sales invoices.");
    }

    protected function seedPosSales(): void
    {
        $this->info('Seeding POS sales...');

        /** @var SalesService $service */
        $service = app(SalesService::class);

        for ($i = 0; $i < $this->counts['pos_sales']; $i++) {
            try {
                $lines = $this->buildSalesItems(fake()->numberBetween(1, 3));
                $posItems = collect($lines)->map(fn ($line) => [
                    'id' => $line['product_id'],
                    'qty' => $line['quantity'],
                    'price' => $line['unit_price'],
                ])->all();

                $totals = $service->calculateInvoiceTotals($lines);

                $service->createPosSale([
                    'customer_id' => $this->customers->random()->id,
                    'warehouse_id' => $this->mainWarehouse->id,
                    'payment_method' => 'cash',
                    'paid_amount' => $totals['total_amount'],
                    'discount_amount' => 0,
                    'tax_amount' => 0,
                    'items' => $posItems,
                ], $this->tenantId);
            } catch (\Throwable) {
                continue;
            }
        }
    }

    protected function seedPurchaseOrders(): void
    {
        $this->info('Seeding purchase orders...');

        /** @var PurchaseService $service */
        $service = app(PurchaseService::class);

        for ($i = 0; $i < $this->counts['purchase_orders']; $i++) {
            $items = $this->buildPurchaseItems(fake()->numberBetween(2, 6));

            $service->createPurchaseOrder([
                'supplier_id' => $this->suppliers->random()->id,
                'warehouse_id' => $this->mainWarehouse->id,
                'date' => $this->randomBusinessDate('-8 months', '+14 days'),
                'delivery_date' => $this->randomBusinessDate('-7 months', '+30 days'),
                'items' => $items,
                'notes' => 'Demo purchase order',
            ], $this->tenantId, $this->owner->id);
        }
    }

    protected function seedQuotations(): void
    {
        $this->info('Seeding quotations...');

        /** @var QuotationService $service */
        $service = app(QuotationService::class);

        $statuses = ['draft', 'sent', 'accepted', 'rejected'];

        for ($i = 0; $i < $this->counts['quotations']; $i++) {
            $items = $this->buildSalesItems(fake()->numberBetween(2, 5));
            $subtotal = collect($items)->sum(fn ($item) => $item['quantity'] * $item['unit_price']);
            $discount = fake()->boolean(20) ? fake()->randomFloat(2, 10, 100) : 0;
            $tax = round(($subtotal - $discount) * 0.15, 2);

            $status = fake()->randomElement($statuses);

            $quotation = $service->createQuotation([
                'customer_id' => $this->customers->random()->id,
                'date' => $this->randomBusinessDate('-6 months', '+20 days'),
                'valid_until' => $this->randomBusinessDate('+5 days', '+45 days'),
                'discount' => $discount,
                'tax_amount' => $tax,
                'notes' => 'Demo quotation',
                'items' => collect($items)->map(fn ($item) => [
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                ])->all(),
            ], $this->tenantId);

            $quotation->update(['status' => $status]);
        }
    }

    protected function seedSalesReturns(): void
    {
        $this->info('Seeding sales returns...');

        /** @var SalesService $service */
        $service = app(SalesService::class);

        $invoices = SalesInvoice::with('items')
            ->where('tenant_id', $this->tenantId)
            ->where('status', 'completed')
            ->inRandomOrder()
            ->limit($this->counts['sales_returns'] * 2)
            ->get();

        $created = 0;
        foreach ($invoices as $invoice) {
            if ($created >= $this->counts['sales_returns']) {
                break;
            }

            $item = $invoice->items->random();
            $returnQty = min((float) $item->quantity, max(1, (int) floor($item->quantity / 2)));

            try {
                $service->createAndProcessReturn([
                    'customer_id' => $invoice->customer_id,
                    'warehouse_id' => $invoice->warehouse_id,
                    'original_invoice_id' => $invoice->id,
                    'date' => $this->randomBusinessDate('-6 months', '-1 day'),
                    'notes' => 'Demo sales return for invoice #' . $invoice->invoice_no,
                    'items' => [[
                        'product_id' => $item->product_id,
                        'quantity' => $returnQty,
                        'unit_price' => $item->unit_price,
                    ]],
                ], $this->tenantId);
                $created++;
            } catch (\Throwable) {
                continue;
            }
        }
    }

    protected function seedPurchaseReturns(): void
    {
        $this->info('Seeding purchase returns...');

        /** @var PurchaseService $service */
        $service = app(PurchaseService::class);

        $invoices = PurchaseInvoice::with('items')
            ->where('tenant_id', $this->tenantId)
            ->where('status', 'completed')
            ->inRandomOrder()
            ->limit($this->counts['purchase_returns'] * 2)
            ->get();

        $created = 0;
        foreach ($invoices as $invoice) {
            if ($created >= $this->counts['purchase_returns']) {
                break;
            }

            $item = $invoice->items->random();
            $returnQty = min((float) $item->quantity, max(1, (int) floor($item->quantity / 2)));

            try {
                $service->createAndProcessReturn([
                    'supplier_id' => $invoice->supplier_id,
                    'warehouse_id' => $invoice->warehouse_id,
                    'original_invoice_id' => $invoice->id,
                    'date' => $this->randomBusinessDate('-6 months', '-1 day'),
                    'notes' => 'Demo purchase return for invoice #' . $invoice->invoice_no,
                    'items' => [[
                        'product_id' => $item->product_id,
                        'quantity' => $returnQty,
                        'unit_price' => $item->cost_price,
                    ]],
                ], $this->tenantId);
                $created++;
            } catch (\Throwable) {
                continue;
            }
        }
    }

    protected function seedManualJournalEntries(): void
    {
        $this->info('Seeding manual journal entries...');

        /** @var AccountingService $service */
        $service = app(AccountingService::class);

        $expenseAccount = Account::where('tenant_id', $this->tenantId)->where('code', '5200')->first();
        $revenueAccount = Account::where('tenant_id', $this->tenantId)->where('code', '4200')->first();
        $costCenter = CostCenter::where('tenant_id', $this->tenantId)->inRandomOrder()->first();

        if (!$expenseAccount || !$revenueAccount) {
            return;
        }

        for ($i = 0; $i < $this->counts['manual_journals']; $i++) {
            $amount = fake()->randomFloat(2, 200, 5000);
            $isExpense = fake()->boolean();

            try {
                if ($isExpense) {
                    $service->createEntry(
                        $this->randomBusinessDate('-9 months', '-1 day'),
                        'Manual expense adjustment #' . ($i + 1),
                        [
                            ['account_id' => $expenseAccount->id, 'debit' => $amount, 'credit' => 0, 'cost_center_id' => $costCenter?->id],
                            ['account_id' => $this->bankAccount->id, 'debit' => 0, 'credit' => $amount],
                        ],
                        'MJE-' . str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                        'manual'
                    );
                } else {
                    $service->createEntry(
                        $this->randomBusinessDate('-9 months', '-1 day'),
                        'Manual revenue recognition #' . ($i + 1),
                        [
                            ['account_id' => $this->bankAccount->id, 'debit' => $amount, 'credit' => 0],
                            ['account_id' => $revenueAccount->id, 'debit' => 0, 'credit' => $amount, 'cost_center_id' => $costCenter?->id],
                        ],
                        'MJE-' . str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                        'manual'
                    );
                }
            } catch (\Throwable) {
                continue;
            }
        }
    }

    protected function seedVouchers(): void
    {
        $this->info('Seeding vouchers...');

        /** @var VoucherService $service */
        $service = app(VoucherService::class);

        for ($i = 0; $i < $this->counts['vouchers']; $i++) {
            $isReceipt = fake()->boolean();

            if ($isReceipt) {
                $service->processVoucher([
                    'type' => 'receipt',
                    'date' => $this->randomBusinessDate('-10 months', '-2 days'),
                    'amount' => fake()->randomFloat(2, 100, 8000),
                    'safe_account_id' => fake()->boolean(70) ? $this->cashAccount->id : $this->bankAccount->id,
                    'customer_id' => $this->customers->random()->id,
                    'notes' => 'Customer payment - demo',
                ]);
            } else {
                $service->processVoucher([
                    'type' => 'payment',
                    'date' => $this->randomBusinessDate('-10 months', '-2 days'),
                    'amount' => fake()->randomFloat(2, 100, 6000),
                    'safe_account_id' => fake()->boolean(70) ? $this->cashAccount->id : $this->bankAccount->id,
                    'supplier_id' => $this->suppliers->random()->id,
                    'notes' => 'Supplier payment - demo',
                ]);
            }
        }
    }

    protected function seedExpenses(): void
    {
        $this->info('Seeding expenses...');

        $categories = [
            ['name' => 'Rent & Utilities', 'desc' => 'Office rent and utilities'],
            ['name' => 'Travel', 'desc' => 'Business travel expenses'],
            ['name' => 'Marketing', 'desc' => 'Advertising and promotions'],
            ['name' => 'Maintenance', 'desc' => 'Equipment maintenance'],
            ['name' => 'Office Supplies', 'desc' => 'Consumables and supplies'],
        ];

        $expenseCategories = collect();
        foreach ($categories as $cat) {
            $expenseCategories->push(ExpenseCategory::create([
                'tenant_id' => $this->tenantId,
                'name' => $cat['name'],
                'description' => $cat['desc'],
                'status' => true,
            ]));
        }

        /** @var ExpenseService $service */
        $service = app(ExpenseService::class);

        for ($i = 0; $i < $this->counts['expenses']; $i++) {
            $service->createExpense([
                'expense_category_id' => $expenseCategories->random()->id,
                'date' => $this->randomBusinessDate('-11 months', '-1 day'),
                'amount' => fake()->randomFloat(2, 50, 3500),
                'payment_method' => fake()->randomElement(['cash', 'bank', 'card']),
                'notes' => 'Demo operating expense',
                'user_id' => $this->owner->id,
            ], null, $this->tenantId);
        }
    }

    protected function seedCrm(): void
    {
        $this->info('Seeding CRM leads and deals...');

        $sources = ['Website', 'Referral', 'Exhibition', 'Cold Call', 'Social Media'];
        $leadStatuses = ['new', 'contacted', 'interested', 'unqualified', 'converted'];

        $leads = collect();
        for ($i = 0; $i < $this->counts['leads']; $i++) {
            $leads->push(Lead::create([
                'tenant_id' => $this->tenantId,
                'name' => fake()->name(),
                'email' => fake()->unique()->safeEmail(),
                'phone' => fake()->phoneNumber(),
                'source' => fake()->randomElement($sources),
                'status' => fake()->randomElement($leadStatuses),
                'next_follow_up_date' => fake()->optional()->dateTimeBetween('-30 days', '+30 days')?->format('Y-m-d'),
                'notes' => 'Demo lead record',
            ]));
        }

        $stages = ['new', 'contacted', 'negotiation', 'won', 'lost'];

        for ($i = 0; $i < $this->counts['deals']; $i++) {
            $lead = fake()->boolean(60) ? $leads->random() : null;
            $customer = fake()->boolean(40) ? $this->customers->random() : null;

            Deal::create([
                'tenant_id' => $this->tenantId,
                'title' => 'Opportunity #' . ($i + 1) . ' - ' . fake()->company(),
                'value' => fake()->randomFloat(2, 2000, 85000),
                'stage' => fake()->randomElement($stages),
                'probability' => fake()->numberBetween(5, 95),
                'lead_id' => $lead?->id,
                'customer_id' => $customer?->id,
                'closing_date' => $this->randomBusinessDate('-4 months', '+60 days'),
                'notes' => 'Demo pipeline deal',
            ]);
        }

        // Convert a subset of leads to customers
        $convertedLeads = $leads->where('status', '!=', 'converted')->take(12);
        foreach ($convertedLeads as $lead) {
            $customer = Customer::create([
                'tenant_id' => $this->tenantId,
                'name' => $lead->name,
                'phone' => $lead->phone,
                'email' => $lead->email,
                'opening_balance' => 0,
                'current_balance' => fake()->randomFloat(2, 0, 5000),
                'status' => true,
                'lead_id' => $lead->id,
            ]);

            $lead->update(['status' => 'converted']);
        }
    }

    protected function seedHr(): void
    {
        $this->info('Seeding HR data...');

        $departments = collect();
        foreach (['Sales', 'Finance', 'Warehouse', 'Procurement', 'HR', 'IT Support'] as $deptName) {
            $departments->push(Department::create([
                'tenant_id' => $this->tenantId,
                'name' => ['en' => $deptName, 'ar' => $deptName],
            ]));
        }

        $this->employees = collect();
        for ($i = 0; $i < $this->counts['employees']; $i++) {
            $this->employees->push(Employee::create([
                'tenant_id' => $this->tenantId,
                'name' => fake()->name(),
                'job_title' => fake()->jobTitle(),
                'department_id' => $departments->random()->id,
                'basic_salary' => fake()->randomFloat(2, 3500, 12000),
                'joined_at' => fake()->dateTimeBetween('-4 years', '-2 months')->format('Y-m-d'),
                'status' => fake()->boolean(92) ? 'active' : 'inactive',
            ]));
        }

        $attendanceStatuses = ['present', 'present', 'present', 'late', 'absent', 'holiday'];

        foreach ($this->employees->where('status', 'active') as $employee) {
            for ($day = 0; $day < 30; $day++) {
                $date = now()->subDays($day)->format('Y-m-d');
                $status = fake()->randomElement($attendanceStatuses);

                Attendance::create([
                    'tenant_id' => $this->tenantId,
                    'employee_id' => $employee->id,
                    'date' => $date,
                    'status' => $status,
                    'check_in' => in_array($status, ['present', 'late']) ? '08:' . fake()->numberBetween(0, 59) . ':00' : null,
                    'check_out' => in_array($status, ['present', 'late']) ? '17:' . fake()->numberBetween(0, 59) . ':00' : null,
                ]);
            }
        }

        $month = (int) now()->format('n');
        $year = (int) now()->format('Y');

        foreach ($this->employees->where('status', 'active') as $employee) {
            for ($m = 0; $m < 6; $m++) {
                $payMonth = $month - $m;
                $payYear = $year;
                if ($payMonth <= 0) {
                    $payMonth += 12;
                    $payYear--;
                }

                $allowances = fake()->randomFloat(2, 100, 800);
                $deductions = fake()->randomFloat(2, 0, 300);
                $net = $employee->basic_salary + $allowances - $deductions;

                Payroll::create([
                    'tenant_id' => $this->tenantId,
                    'employee_id' => $employee->id,
                    'month' => $payMonth,
                    'year' => $payYear,
                    'basic_salary' => $employee->basic_salary,
                    'allowances' => $allowances,
                    'deductions' => $deductions,
                    'net_salary' => $net,
                    'status' => $m === 0 ? 'pending' : 'paid',
                ]);
            }
        }
    }

    protected function seedFixedAssets(): void
    {
        $this->info('Seeding fixed assets...');

        $categories = collect();
        foreach (['Vehicles', 'Machinery', 'Office Equipment', 'Computer Equipment'] as $index => $name) {
            $categories->push(FixedAssetCategory::create([
                'tenant_id' => $this->tenantId,
                'name' => $name,
                'code' => 'FAC-' . str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT),
                'description' => $name . ' category',
                'is_active' => true,
            ]));
        }

        /** @var FixedAssetService $service */
        $service = app(FixedAssetService::class);

        for ($i = 0; $i < $this->counts['fixed_assets']; $i++) {
            $service->createAsset([
                'name' => fake()->randomElement(['Delivery Van', 'Forklift', 'ERP Server', 'Conference Table', 'Laptop Batch', 'Warehouse Shelving']) . ' #' . ($i + 1),
                'category_id' => $categories->random()->id,
                'location_id' => $this->mainWarehouse->id,
                'purchase_date' => fake()->dateTimeBetween('-3 years', '-2 months')->format('Y-m-d'),
                'purchase_cost' => fake()->randomFloat(2, 5000, 120000),
                'salvage_value' => fake()->randomFloat(2, 500, 5000),
                'useful_life_years' => fake()->numberBetween(3, 10),
                'depreciation_method' => 'straight_line',
            ]);
        }
    }

    protected function seedManufacturing(): void
    {
        $this->info('Seeding BOMs and production orders...');

        /** @var ManufacturingService $service */
        $service = app(ManufacturingService::class);

        $finishedProducts = $this->products->shuffle()->take($this->counts['boms']);
        $rawMaterials = $this->products->shuffle()->take(40);

        foreach ($finishedProducts as $finished) {
            $components = $rawMaterials->random(fake()->numberBetween(3, 6))->map(fn ($product) => [
                'product_id' => $product->id,
                'quantity' => fake()->randomFloat(3, 0.5, 5),
                'waste_percentage' => fake()->randomFloat(2, 0, 8),
            ])->values()->all();

            try {
                $service->createBom([
                    'product_id' => $finished->id,
                    'items' => $components,
                    'notes' => 'Demo BOM for ' . $finished->getTranslation('name', 'en'),
                ], $this->tenantId);
            } catch (\Throwable) {
                continue;
            }
        }

        $boms = BOM::with('items.product')->get();

        for ($i = 0; $i < $this->counts['production_orders']; $i++) {
            $bom = $boms->random();
            $qty = fake()->numberBetween(5, 40);

            // Ensure raw materials are in stock
            foreach ($bom->items as $item) {
                $needed = ($item->quantity * $qty) * (1 + ($item->waste_percentage / 100));
                $stockQty = max(100, (int) ceil($needed * 2));

                $inventory = Inventory::firstOrCreate(
                    [
                        'tenant_id' => $this->tenantId,
                        'product_id' => $item->product_id,
                        'warehouse_id' => $this->mainWarehouse->id,
                    ],
                    ['quantity' => 0]
                );

                $inventory->increment('quantity', $stockQty);
            }

            try {
                $order = $service->createProductionOrder([
                    'product_id' => $bom->product_id,
                    'warehouse_id' => $this->mainWarehouse->id,
                    'quantity' => $qty,
                    'labor_cost_per_unit' => fake()->randomFloat(2, 2, 15),
                ], $this->tenantId);

                if (fake()->boolean(70)) {
                    $service->completeOrder($order);
                }
            } catch (\Throwable) {
                continue;
            }
        }
    }

    protected function seedRecurringInvoices(): void
    {
        $this->info('Seeding recurring invoices...');

        /** @var RecurringInvoiceService $service */
        $service = app(RecurringInvoiceService::class);

        $frequencies = ['monthly', 'quarterly', 'weekly', 'bi_weekly'];

        for ($i = 0; $i < $this->counts['recurring_invoices']; $i++) {
            $items = $this->buildSalesItems(fake()->numberBetween(1, 3));

            $service->createRecurringInvoice([
                'customer_id' => $this->customers->random()->id,
                'warehouse_id' => $this->mainWarehouse->id,
                'title' => 'Recurring Service Plan #' . ($i + 1),
                'description' => 'Monthly service subscription',
                'start_date' => now()->subMonths(fake()->numberBetween(1, 8))->format('Y-m-d'),
                'end_date' => fake()->boolean(30) ? now()->addMonths(6)->format('Y-m-d') : null,
                'frequency' => fake()->randomElement($frequencies),
                'day_of_month' => fake()->numberBetween(1, 28),
                'items' => collect($items)->map(fn ($item) => [
                    'product_id' => $item['product_id'],
                    'description' => 'Subscription item',
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'discount' => 0,
                ])->all(),
                'notes' => 'Demo recurring invoice',
            ]);
        }
    }

    protected function seedMoneyTransfers(): void
    {
        $this->info('Seeding money transfers...');

        /** @var MoneyTransferService $service */
        $service = app(MoneyTransferService::class);

        for ($i = 0; $i < $this->counts['money_transfers']; $i++) {
            $service->createTransfer([
                'date' => $this->randomBusinessDate('-8 months', '-1 day'),
                'from_account_id' => $this->cashAccount->id,
                'to_account_id' => $this->bankAccount->id,
                'amount' => fake()->randomFloat(2, 500, 25000),
                'notes' => 'Cash deposit to bank - demo',
            ], $this->tenantId);
        }
    }

    protected function seedStockTransfers(): void
    {
        $this->info('Seeding stock transfers...');

        if ($this->warehouses->count() < 2) {
            return;
        }

        /** @var StockTransferService $service */
        $service = app(StockTransferService::class);

        $secondary = $this->warehouses->skip(1)->first();

        for ($i = 0; $i < $this->counts['stock_transfers']; $i++) {
            $lines = $this->products->random(fake()->numberBetween(2, 5))->map(fn ($product) => [
                'product_id' => $product->id,
                'quantity' => fake()->numberBetween(2, 15),
            ])->values()->all();

            try {
                $service->createTransfer([
                    'from_warehouse_id' => $this->mainWarehouse->id,
                    'to_warehouse_id' => $secondary->id,
                    'date' => $this->randomBusinessDate('-5 months', '-1 day'),
                    'notes' => 'Inter-warehouse transfer - demo',
                    'items' => $lines,
                ], $this->tenantId);
            } catch (\Throwable) {
                continue;
            }
        }
    }

    protected function seedStockAdjustments(): void
    {
        $this->info('Seeding stock adjustments...');

        /** @var InventoryService $service */
        $service = app(InventoryService::class);

        for ($i = 0; $i < 25; $i++) {
            try {
                $service->createAdjustment([
                    'warehouse_id' => $this->mainWarehouse->id,
                    'product_id' => $this->products->random()->id,
                    'adjustment_type' => fake()->boolean() ? 'add' : 'subtract',
                    'quantity' => fake()->randomFloat(2, 1, 8),
                    'notes' => 'Cycle count adjustment - demo',
                ]);
            } catch (\Throwable) {
                continue;
            }
        }
    }

    protected function buildPurchaseItems(int $count): array
    {
        $items = [];

        foreach ($this->products->random($count) as $product) {
            $items[] = [
                'product_id' => $product->id,
                'quantity' => fake()->numberBetween(5, 40),
                'cost_price' => $product->cost_price,
                'unit_id' => null,
            ];
        }

        return $items;
    }

    protected function buildSalesItems(int $count): array
    {
        $stockedProductIds = Inventory::where('warehouse_id', $this->mainWarehouse->id)
            ->where('quantity', '>', 15)
            ->pluck('product_id');

        $pool = $this->products->whereIn('id', $stockedProductIds);
        if ($pool->isEmpty()) {
            $pool = $this->products;
        }

        $items = [];
        foreach ($pool->random(min($count, $pool->count())) as $product) {
            $items[] = [
                'product_id' => $product->id,
                'quantity' => fake()->numberBetween(1, 8),
                'unit_price' => $product->selling_price,
                'unit_id' => null,
            ];
        }

        return $items;
    }

    protected function randomBusinessDate(string $start, string $end): string
    {
        return Carbon::parse(fake()->dateTimeBetween($start, $end))->format('Y-m-d');
    }

    protected function info(string $message): void
    {
        if ($this->command) {
            $this->command->info($message);
        }
    }
}
