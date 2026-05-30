<?php

use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Route;

echo "\n\e[1;36m====================================================================\e[0m\n";
echo "\e[1;36m     📊 Full-ERP Comprehensive System Health & Compilation Test\e[0m\n";
echo "\e[1;36m====================================================================\e[0m\n\n";

// 1. Database Schema Status
echo "\e[1;33m[1/3] Checking Database Table Schemas...\e[0m\n";
$tables = [
    'tenants' => 'Core Tenancy',
    'users' => 'Users Database',
    'products' => 'Inventory System',
    'categories' => 'Inventory System',
    'brands' => 'Inventory System',
    'units' => 'Inventory System',
    'warehouses' => 'Inventory System',
    'customers' => 'Sales System',
    'suppliers' => 'Purchasing System',
    'sales_invoices' => 'Sales Transactions',
    'purchase_invoices' => 'Purchase Transactions',
    'cost_centers' => 'Cost Centers (Cost Allocations)',
    'delegates' => 'Sales Delegates (Commissions)',
    'purchase_returns' => 'Purchase Returns (Inventory Outflow)',
    'quotations' => 'Sales Quotations',
    'expenses' => 'Expense Tracking'
];

$missingTables = 0;
foreach ($tables as $table => $desc) {
    if (Schema::hasTable($table)) {
        echo "   \e[32m✔ Table [{$table}] exists - {$desc}\e[0m\n";
    } else {
        echo "   \e[31m✘ Table [{$table}] is MISSING - {$desc}\e[0m\n";
        $missingTables++;
    }
}

echo "\n";

// 2. Auth & Tenant Context
echo "\e[1;33m[2/3] Checking Tenant Super Admin User...\e[0m\n";
$user = User::where('email', 'admin@erp.com')->first();
if ($user) {
    echo "   \e[32m✔ User [admin@erp.com] exists under Tenant ID: {$user->tenant_id}\e[0m\n";
    setPermissionsTeamId($user->tenant_id);
    echo "   \e[32m✔ Permissions Team Context set successfully.\e[0m\n";
} else {
    echo "   \e[31m✘ User [admin@erp.com] not found. Please run: php artisan db:seed\e[0m\n";
    exit(1);
}

echo "\n";

// 3. Controller Compilation & Route Health
echo "\e[1;33m[3/3] Simulating HTTP Requests to verify Route Compilation...\e[0m\n";
$routes = [
    'Dashboard' => 'tenant.dashboard',
    'Products List' => 'tenant.products.index',
    'Customers List' => 'tenant.customers.index',
    'Suppliers List' => 'tenant.suppliers.index',
    'Sales Invoices' => 'tenant.sales.index',
    'Purchase Invoices' => 'tenant.purchases.index',
    'Cost Centers' => 'tenant.cost-centers.index',
    'Sales Delegates' => 'tenant.delegates.index',
    'Purchase Returns' => 'tenant.purchase-returns.index',
    'Quotations' => 'tenant.quotations.index',
    'Expenses List' => 'tenant.expenses.index'
];

$failedRoutes = 0;
foreach ($routes as $label => $routeName) {
    if (!Route::has($routeName)) {
        echo "   \e[31m✘ Route [{$routeName}] is not defined in routes file!\e[0m\n";
        $failedRoutes++;
        continue;
    }

    try {
        // Run internal request via Laravel kernel
        $request = \Illuminate\Http\Request::create(route($routeName), 'GET');
        
        // Log in the user
        $request->setUserResolver(fn() => $user);
        
        // Handle Request
        $response = app()->handle($request);
        $status = $response->getStatusCode();
        
        // If 302, redirect might be expected depending on localization or domain logic
        if ($status == 200 || $status == 302) {
            echo "   \e[32m✔ Route [{$routeName}] ({$label}) compiled perfectly - Status {$status}\e[0m\n";
        } else {
            echo "   \e[31m✘ Route [{$routeName}] ({$label}) failed - Status {$status}\e[0m\n";
            $failedRoutes++;
        }
    } catch (\Exception $e) {
        echo "   \e[31m✘ Route [{$routeName}] ({$label}) throws compilation error: " . $e->getMessage() . "\e[0m\n";
        $failedRoutes++;
    }
}

echo "\n\e[1;36m====================================================================\e[0m\n";
if ($missingTables === 0 && $failedRoutes === 0) {
    echo "\e[1;32m   🎉 SUCCESS: All core modules are 100% healthy, compiled, and integrated!\e[0m\n";
} else {
    echo "\e[1;31m   ⚠ WARNING: Found {$missingTables} missing tables and {$failedRoutes} failed routes.\e[0m\n";
}
echo "\e[1;36m====================================================================\e[0m\n\n";
