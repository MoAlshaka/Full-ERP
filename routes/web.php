<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Admin\DashboardController as AdminDashboard;
use App\Http\Controllers\Tenant\DashboardController as TenantDashboard;
use App\Modules\Security\Controllers\UserController as TenantUser;
use App\Modules\Security\Controllers\RoleController as TenantRole;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;

Route::group(
    [
        'prefix' => LaravelLocalization::setLocale(),
        'middleware' => [ 'localeSessionRedirect', 'localizationRedirect', 'localeViewPath' ]
    ], function () {
    
    // System Administrator Routes
    Route::group(['prefix' => 'admin', 'as' => 'admin.'], function () {
        Route::get('login', [App\Http\Controllers\Admin\AuthController::class, 'showLoginForm'])->name('login')->middleware('guest');
        Route::post('login', [App\Http\Controllers\Admin\AuthController::class, 'login'])->name('login.submit')->middleware('guest');
        
        Route::middleware(['auth:admin'])->group(function() {
            Route::get('/dashboard', [AdminDashboard::class, 'index'])->name('dashboard');
            Route::post('/logout', [App\Http\Controllers\Admin\AuthController::class, 'logout'])->name('logout');

            // Tenants Management
            Route::resource('tenants', \App\Http\Controllers\Admin\TenantController::class);
            Route::post('tenants/{tenant}/toggle-status', [\App\Http\Controllers\Admin\TenantController::class, 'toggleStatus'])->name('tenants.toggle-status');
        });
    });

    // Tenant Routes
    Route::group(['prefix' => 'tenant', 'as' => 'tenant.'], function () {
        Route::get('login', [App\Http\Controllers\Tenant\AuthController::class, 'showLoginForm'])->name('login')->middleware('guest');
        Route::post('login', [App\Http\Controllers\Tenant\AuthController::class, 'login'])->name('login.submit')->middleware('guest');
        
        Route::middleware(['auth', 'tenant'])->group(function() {
            Route::get('/dashboard', [TenantDashboard::class, 'index'])->name('dashboard');
            Route::resource('users', TenantUser::class);
            Route::resource('roles', TenantRole::class);
            
            // Inventory Management
            Route::resource('categories', \App\Http\Controllers\Tenant\CategoryController::class);
            Route::post('categories/{category}/toggle-status', [\App\Http\Controllers\Tenant\CategoryController::class, 'toggleStatus'])->name('categories.toggle-status');
            
            Route::resource('brands', \App\Http\Controllers\Tenant\BrandController::class);
            Route::post('brands/{brand}/toggle-status', [\App\Http\Controllers\Tenant\BrandController::class, 'toggleStatus'])->name('brands.toggle-status');
            
            Route::resource('warehouses', \App\Http\Controllers\Tenant\WarehouseController::class);
            Route::post('warehouses/{warehouse}/toggle-status', [\App\Http\Controllers\Tenant\WarehouseController::class, 'toggleStatus'])->name('warehouses.toggle-status');
            
            Route::resource('products', \App\Http\Controllers\Tenant\ProductController::class);
            Route::post('products/{product}/toggle-status', [\App\Http\Controllers\Tenant\ProductController::class, 'toggleStatus'])->name('products.toggle-status');

            // Stock Tracking
            Route::get('inventory', [\App\Http\Controllers\Tenant\InventoryController::class, 'index'])->name('inventory.index');
            Route::get('inventory/{product}/ledger', [\App\Http\Controllers\Tenant\InventoryController::class, 'ledger'])->name('inventory.ledger');
            Route::post('inventory/adjust', [\App\Http\Controllers\Tenant\InventoryController::class, 'adjust'])->name('inventory.adjust');
            Route::get('inventory/audit', [\App\Http\Controllers\Tenant\InventoryController::class, 'auditIndex'])->name('inventory.audit');
            Route::post('inventory/audit', [\App\Http\Controllers\Tenant\InventoryController::class, 'auditStore'])->name('inventory.audit.store');

            // Stock Transfers
            Route::resource('transfers', \App\Http\Controllers\Tenant\StockTransferController::class);

            // Purchases & Suppliers
            Route::resource('suppliers', \App\Http\Controllers\Tenant\SupplierController::class);
            Route::post('suppliers/{supplier}/toggle-status', [\App\Http\Controllers\Tenant\SupplierController::class, 'toggleStatus'])->name('suppliers.toggle-status');
            
            Route::resource('purchases', \App\Http\Controllers\Tenant\PurchaseController::class);
            Route::post('purchases/{purchase}/complete', [\App\Http\Controllers\Tenant\PurchaseController::class, 'complete'])->name('purchases.complete');

            // Sales & Customers
            Route::resource('customers', \App\Http\Controllers\Tenant\CustomerController::class);
            Route::post('customers/{customer}/toggle-status', [\App\Http\Controllers\Tenant\CustomerController::class, 'toggleStatus'])->name('customers.toggle-status');

            Route::resource('sales', \App\Http\Controllers\Tenant\SalesController::class);
            Route::post('sales/{sale}/complete', [\App\Http\Controllers\Tenant\SalesController::class, 'complete'])->name('sales.complete');

            Route::resource('sales-returns', \App\Http\Controllers\Tenant\SalesReturnController::class);

            // POS (Point of Sale)
            Route::get('pos', [\App\Http\Controllers\Tenant\POSController::class, 'index'])->name('pos.index');
            Route::get('pos/search', [\App\Http\Controllers\Tenant\POSController::class, 'searchProducts'])->name('pos.search');
            Route::post('pos/store', [\App\Http\Controllers\Tenant\POSController::class, 'store'])->name('pos.store');

            // Accounting
            Route::group(['prefix' => 'accounting', 'as' => 'accounting.'], function() {
                Route::get('coa', [\App\Http\Controllers\Tenant\AccountingController::class, 'coa'])->name('coa');
                Route::get('ledger', [\App\Http\Controllers\Tenant\AccountingController::class, 'ledger'])->name('ledger');
                Route::get('trial-balance', [\App\Http\Controllers\Tenant\AccountingController::class, 'trialBalance'])->name('trial-balance');
                Route::get('profit-loss', [\App\Http\Controllers\Tenant\AccountingController::class, 'profitAndLoss'])->name('profit-loss');
            });

            // Vouchers
            Route::resource('vouchers', \App\Http\Controllers\Tenant\VoucherController::class);
            Route::get('vouchers/{voucher}/print', [\App\Http\Controllers\Tenant\VoucherController::class, 'print'])->name('vouchers.print');

            // Transfers
            Route::resource('transfers', \App\Http\Controllers\Tenant\MoneyTransferController::class);

            // CRM
            Route::group(['prefix' => 'crm', 'as' => 'crm.'], function() {
                Route::get('leads', [\App\Http\Controllers\Tenant\CRMController::class, 'leadsIndex'])->name('leads.index');
                Route::post('leads', [\App\Http\Controllers\Tenant\CRMController::class, 'leadsStore'])->name('leads.store');
                Route::get('leads/{lead}/edit', [\App\Http\Controllers\Tenant\CRMController::class, 'leadsEdit'])->name('leads.edit');
                Route::patch('leads/{lead}', [\App\Http\Controllers\Tenant\CRMController::class, 'leadsUpdate'])->name('leads.update');
                Route::get('leads/{lead}/convert', [\App\Http\Controllers\Tenant\CRMController::class, 'convertLead'])->name('leads.convert');
                Route::delete('leads/{lead}', [\App\Http\Controllers\Tenant\CRMController::class, 'leadsDestroy'])->name('leads.destroy');
                
                Route::get('pipeline', [\App\Http\Controllers\Tenant\CRMController::class, 'pipeline'])->name('pipeline');
                Route::post('deals', [\App\Http\Controllers\Tenant\CRMController::class, 'dealsStore'])->name('deals.store');
                Route::patch('deals/{deal}/stage', [\App\Http\Controllers\Tenant\CRMController::class, 'updateDealStage'])->name('deals.update_stage');
            });

            // HR
            Route::group(['prefix' => 'hr', 'as' => 'hr.'], function() {
                Route::get('departments', [\App\Http\Controllers\Tenant\HRController::class, 'departmentsIndex'])->name('departments.index');
                Route::post('departments', [\App\Http\Controllers\Tenant\HRController::class, 'departmentsStore'])->name('departments.store');
                Route::get('departments/{department}/edit', [\App\Http\Controllers\Tenant\HRController::class, 'departmentsEdit'])->name('departments.edit');
                Route::put('departments/{department}', [\App\Http\Controllers\Tenant\HRController::class, 'departmentsUpdate'])->name('departments.update');
                Route::delete('departments/{department}', [\App\Http\Controllers\Tenant\HRController::class, 'departmentsDestroy'])->name('departments.destroy');
                
                Route::get('employees', [\App\Http\Controllers\Tenant\HRController::class, 'employeesIndex'])->name('employees.index');
                Route::post('employees', [\App\Http\Controllers\Tenant\HRController::class, 'employeesStore'])->name('employees.store');
                
                Route::get('attendance', [\App\Http\Controllers\Tenant\HRController::class, 'attendanceIndex'])->name('attendance.index');
                Route::post('attendance', [\App\Http\Controllers\Tenant\HRController::class, 'attendanceStore'])->name('attendance.store');
                
                Route::get('payroll', [\App\Http\Controllers\Tenant\HRController::class, 'payrollIndex'])->name('payroll.index');
                Route::post('payroll/process', [\App\Http\Controllers\Tenant\HRController::class, 'payrollProcess'])->name('payroll.process');
                Route::post('payroll/{payroll}/pay', [\App\Http\Controllers\Tenant\HRController::class, 'payrollPay'])->name('payroll.pay');
            });

            // MRP (Manufacturing)
            Route::group(['prefix' => 'mrp', 'as' => 'mrp.'], function() {
                Route::get('boms', [\App\Http\Controllers\Tenant\MRPController::class, 'bomsIndex'])->name('boms.index');
                Route::get('boms/create', [\App\Http\Controllers\Tenant\MRPController::class, 'bomsCreate'])->name('boms.create');
                Route::post('boms', [\App\Http\Controllers\Tenant\MRPController::class, 'bomsStore'])->name('boms.store');
                
                Route::get('production', [\App\Http\Controllers\Tenant\MRPController::class, 'productionIndex'])->name('production.index');
                Route::get('production/create', [\App\Http\Controllers\Tenant\MRPController::class, 'productionCreate'])->name('production.create');
                Route::post('production', [\App\Http\Controllers\Tenant\MRPController::class, 'productionStore'])->name('production.store');
                Route::post('production/{order}/complete', [\App\Http\Controllers\Tenant\MRPController::class, 'productionComplete'])->name('production.complete');
            });

            // Settings
            Route::group(['prefix' => 'settings', 'as' => 'settings.'], function() {
                Route::get('/', [\App\Http\Controllers\Tenant\SettingsController::class, 'index'])->name('index');
                Route::post('/', [\App\Http\Controllers\Tenant\SettingsController::class, 'update'])->name('update');
            });

            // Profile
            Route::get('/profile', [\App\Http\Controllers\Tenant\ProfileController::class, 'index'])->name('profile.index');
            Route::post('/profile', [\App\Http\Controllers\Tenant\ProfileController::class, 'update'])->name('profile.update');

            Route::post('/logout', [App\Http\Controllers\Tenant\AuthController::class, 'logout'])->name('logout');
        });
    });

    Route::get('/', function () {
        if (auth('admin')->check()) {
            return redirect()->route('admin.dashboard');
        }
        if (auth()->check()) {
            return redirect()->route('tenant.dashboard');
        }
        return redirect()->route('tenant.login');
    });
});
