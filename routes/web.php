<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Admin\DashboardController as AdminDashboard;
use App\Http\Controllers\Tenant\DashboardController as TenantDashboard;
use App\Modules\Security\Controllers\UserController as TenantUser;
use App\Modules\Security\Controllers\RoleController as TenantRole;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;
use Illuminate\Support\Facades\Artisan;

Route::get('/clear-cache', function () {
    if (!app()->environment('local')) {
        abort(404);
    }

    Artisan::call('optimize:clear');

    return 'Cache cleared';
})->middleware('auth:admin');

Route::get('/storage/{path}', function (string $path) {
    $cleanPath = ltrim(str_replace(['..', '\\'], ['', '/'], $path), '/');
    $disk = \Illuminate\Support\Facades\Storage::disk('public');

    if (!$disk->exists($cleanPath)) {
        abort(404);
    }

    return $disk->response($cleanPath);
})->where('path', '.*');

Route::group(
    [
        'prefix' => LaravelLocalization::setLocale(),
        'middleware' => ['localeSessionRedirect', 'localizationRedirect', 'localeViewPath']
    ],
    function () {

        // System Administrator Routes
        Route::group(['prefix' => 'admin', 'as' => 'admin.'], function () {
            Route::get('login', [App\Http\Controllers\Admin\AuthController::class, 'showLoginForm'])->name('login')->middleware('guest:admin');
            Route::post('login', [App\Http\Controllers\Admin\AuthController::class, 'login'])->name('login.submit')->middleware(['guest:admin', 'throttle:10,1']);

            Route::middleware(['auth:admin'])->group(function () {
                Route::get('/dashboard', [AdminDashboard::class, 'index'])->name('dashboard');
                Route::post('/logout', [App\Http\Controllers\Admin\AuthController::class, 'logout'])->name('logout');

                // Subscription Plans Management
                Route::resource('plans', \App\Http\Controllers\Admin\PlanController::class)->except(['create', 'edit', 'show']);
                Route::post('plans/{plan}/toggle-status', [\App\Http\Controllers\Admin\PlanController::class, 'toggleStatus'])->name('plans.toggle-status');

                // Tenants Management
                Route::resource('tenants', \App\Http\Controllers\Admin\TenantController::class)->only(['index', 'store', 'update', 'destroy']);
                Route::post('tenants/{tenant}/toggle-status', [\App\Http\Controllers\Admin\TenantController::class, 'toggleStatus'])->name('tenants.toggle-status');
                Route::post('tenants/{tenant}/renew', [\App\Http\Controllers\Admin\TenantController::class, 'renew'])->name('tenants.renew');
            });
        });

        // Tenant Routes
        Route::group(['prefix' => 'tenant', 'as' => 'tenant.'], function () {
            Route::get('login', [App\Http\Controllers\Tenant\AuthController::class, 'showLoginForm'])->name('login')->middleware('guest');
            Route::post('login', [App\Http\Controllers\Tenant\AuthController::class, 'login'])->name('login.submit')->middleware(['guest', 'throttle:10,1']);

            Route::middleware(['auth', 'tenant'])->group(function () {
                Route::get('/dashboard', [TenantDashboard::class, 'index'])->name('dashboard');
                Route::resource('users', TenantUser::class);
                Route::resource('roles', TenantRole::class);

                // Inventory Management
                Route::resource('units', \App\Http\Controllers\Tenant\UnitController::class);
                Route::post('units/{unit}/toggle-status', [\App\Http\Controllers\Tenant\UnitController::class, 'toggleStatus'])->name('units.toggle-status');

                Route::resource('categories', \App\Http\Controllers\Tenant\CategoryController::class)->except(['create']);
                Route::post('categories/{category}/toggle-status', [\App\Http\Controllers\Tenant\CategoryController::class, 'toggleStatus'])->name('categories.toggle-status');

                Route::resource('brands', \App\Http\Controllers\Tenant\BrandController::class)->except(['create']);
                Route::post('brands/{brand}/toggle-status', [\App\Http\Controllers\Tenant\BrandController::class, 'toggleStatus'])->name('brands.toggle-status');

                Route::resource('warehouses', \App\Http\Controllers\Tenant\WarehouseController::class)->except(['create']);
                Route::post('warehouses/{warehouse}/toggle-status', [\App\Http\Controllers\Tenant\WarehouseController::class, 'toggleStatus'])->name('warehouses.toggle-status');

                Route::get('products/export', [\App\Http\Controllers\Tenant\ProductController::class, 'export'])->name('products.export');
                Route::get('products/import/template', [\App\Http\Controllers\Tenant\ProductController::class, 'importTemplate'])->name('products.import.template');
                Route::post('products/import', [\App\Http\Controllers\Tenant\ProductController::class, 'import'])->name('products.import');
                Route::resource('products', \App\Http\Controllers\Tenant\ProductController::class)->except(['create']);
                Route::post('products/{product}/toggle-status', [\App\Http\Controllers\Tenant\ProductController::class, 'toggleStatus'])->name('products.toggle-status');
                Route::get('products/barcode/print', [\App\Http\Controllers\Tenant\ProductController::class, 'printBarcode'])->name('products.barcode.print');
                Route::post('products/barcode/generate', [\App\Http\Controllers\Tenant\ProductController::class, 'generateBarcode'])->name('products.generate-barcode');

                // Stock Tracking
                Route::get('inventory', [\App\Http\Controllers\Tenant\InventoryController::class, 'index'])->name('inventory.index');
                Route::get('inventory/{product}/ledger', [\App\Http\Controllers\Tenant\InventoryController::class, 'ledger'])->name('inventory.ledger');
                Route::post('inventory/adjust', [\App\Http\Controllers\Tenant\InventoryController::class, 'adjust'])->name('inventory.adjust');
                Route::get('inventory/audit', [\App\Http\Controllers\Tenant\InventoryController::class, 'auditIndex'])->name('inventory.audit');
                Route::post('inventory/audit', [\App\Http\Controllers\Tenant\InventoryController::class, 'auditStore'])->name('inventory.audit.store');

                // Stock Adjustments
                Route::get('adjustments', [\App\Http\Controllers\Tenant\StockAdjustmentController::class, 'index'])->name('adjustments.index');
                Route::get('adjustments/create', [\App\Http\Controllers\Tenant\StockAdjustmentController::class, 'create'])->name('adjustments.create');
                Route::post('adjustments', [\App\Http\Controllers\Tenant\StockAdjustmentController::class, 'store'])->name('adjustments.store');

                // Stock Transfers
                Route::resource('transfers', \App\Http\Controllers\Tenant\StockTransferController::class)->only(['index', 'store']);

                // Purchases & Suppliers
                Route::resource('suppliers', \App\Http\Controllers\Tenant\SupplierController::class)->except(['create', 'show']);
                Route::post('suppliers/{supplier}/toggle-status', [\App\Http\Controllers\Tenant\SupplierController::class, 'toggleStatus'])->name('suppliers.toggle-status');

                Route::resource('purchases', \App\Http\Controllers\Tenant\PurchaseController::class)->only(['index', 'create', 'store', 'show']);
                Route::post('purchases/{purchase}/complete', [\App\Http\Controllers\Tenant\PurchaseController::class, 'complete'])->name('purchases.complete');
                Route::post('purchases/{purchase}/void', [\App\Http\Controllers\Tenant\PurchaseController::class, 'void'])->name('purchases.void');
                Route::resource('purchase-orders', \App\Http\Controllers\Tenant\PurchaseOrderController::class)->only(['index', 'create', 'store', 'show', 'destroy']);

                Route::resource('purchase-returns', \App\Http\Controllers\Tenant\PurchaseReturnController::class)->only(['index', 'create', 'store', 'show']);

                // Sales & Customers
                Route::resource('delegates', \App\Http\Controllers\Tenant\DelegateController::class);
                Route::post('delegates/{delegate}/toggle-status', [\App\Http\Controllers\Tenant\DelegateController::class, 'toggleStatus'])->name('delegates.toggle-status');

                Route::get('customers/export', [\App\Http\Controllers\Tenant\CustomerController::class, 'export'])->name('customers.export');
                Route::get('customers/import/template', [\App\Http\Controllers\Tenant\CustomerController::class, 'importTemplate'])->name('customers.import.template');
                Route::post('customers/import', [\App\Http\Controllers\Tenant\CustomerController::class, 'import'])->name('customers.import');
                Route::resource('customers', \App\Http\Controllers\Tenant\CustomerController::class)->except(['create', 'show']);
                Route::post('customers/{customer}/toggle-status', [\App\Http\Controllers\Tenant\CustomerController::class, 'toggleStatus'])->name('customers.toggle-status');

                Route::resource('sales', \App\Http\Controllers\Tenant\SalesController::class)->only(['index', 'create', 'store', 'show']);
                Route::post('sales/{sale}/complete', [\App\Http\Controllers\Tenant\SalesController::class, 'complete'])->name('sales.complete');
                Route::post('sales/{sale}/void', [\App\Http\Controllers\Tenant\SalesController::class, 'void'])->name('sales.void');

                Route::resource('sales-returns', \App\Http\Controllers\Tenant\SalesReturnController::class)->only(['index', 'create', 'store', 'show']);

                // Quotations
                Route::resource('quotations', \App\Http\Controllers\Tenant\QuotationController::class);
                Route::post('quotations/{quotation}/convert', [\App\Http\Controllers\Tenant\QuotationController::class, 'convert'])->name('quotations.convert');

                // POS (Point of Sale)
                Route::get('pos', [\App\Http\Controllers\Tenant\POSController::class, 'index'])->name('pos.index');
                Route::get('pos/search', [\App\Http\Controllers\Tenant\POSController::class, 'searchProducts'])->name('pos.search');
                Route::post('pos/store', [\App\Http\Controllers\Tenant\POSController::class, 'store'])->name('pos.store');

                // Accounting
                Route::group(['prefix' => 'accounting', 'as' => 'accounting.'], function () {
                    Route::get('coa', [\App\Http\Controllers\Tenant\AccountingController::class, 'coa'])->name('coa');
                    Route::get('mappings', [\App\Http\Controllers\Tenant\AccountingController::class, 'mappingsIndex'])->name('mappings.index');
                    Route::post('mappings', [\App\Http\Controllers\Tenant\AccountingController::class, 'mappingsUpdate'])->name('mappings.update');
                    Route::post('mappings/install-defaults', [\App\Http\Controllers\Tenant\AccountingController::class, 'mappingsInstallDefaults'])->name('mappings.install-defaults');
                    Route::get('ledger', [\App\Http\Controllers\Tenant\AccountingController::class, 'ledger'])->name('ledger');
                    Route::get('trial-balance', [\App\Http\Controllers\Tenant\AccountingController::class, 'trialBalance'])->name('trial-balance');
                    Route::get('profit-loss', [\App\Http\Controllers\Tenant\AccountingController::class, 'profitAndLoss'])->name('profit-loss');
                    Route::get('balance-sheet', [\App\Http\Controllers\Tenant\AccountingController::class, 'balanceSheet'])->name('balance-sheet');
                    Route::get('cash-flow', [\App\Http\Controllers\Tenant\AccountingController::class, 'cashFlowStatement'])->name('cash-flow');
                });

                Route::resource('cost-centers', \App\Http\Controllers\Tenant\CostCenterController::class);
                Route::post('cost-centers/{cost_center}/toggle-status', [\App\Http\Controllers\Tenant\CostCenterController::class, 'toggleStatus'])->name('cost-centers.toggle-status');

                // Expenses
                Route::resource('expense-categories', \App\Http\Controllers\Tenant\ExpenseCategoryController::class)->only(['index', 'store', 'update', 'destroy']);
                Route::post('expense-categories/{expense_category}/toggle-status', [\App\Http\Controllers\Tenant\ExpenseCategoryController::class, 'toggleStatus'])->name('expense-categories.toggle-status');
                Route::resource('expenses', \App\Http\Controllers\Tenant\ExpenseController::class)->only(['index', 'create', 'store', 'show', 'destroy']);

                // Manual Journal Entries
                Route::resource('journal', \App\Http\Controllers\Tenant\ManualJournalController::class)->only(['index', 'create', 'store', 'show', 'destroy']);

                // Reports
                Route::group(['prefix' => 'reports', 'as' => 'reports.'], function () {
                    Route::get('delegates-commission', [\App\Http\Controllers\Tenant\DelegateReportController::class, 'index'])->name('delegates-commission');
                    Route::get('customer-statement', [\App\Http\Controllers\Tenant\StatementController::class, 'customerStatement'])->name('customer-statement');
                    Route::get('supplier-statement', [\App\Http\Controllers\Tenant\StatementController::class, 'supplierStatement'])->name('supplier-statement');
                    Route::get('aging-receivable', [\App\Http\Controllers\Tenant\AgingReportController::class, 'receivable'])->name('aging-receivable');
                    Route::get('aging-payable', [\App\Http\Controllers\Tenant\AgingReportController::class, 'payable'])->name('aging-payable');
                    Route::get('inventory-movement', [\App\Http\Controllers\Tenant\InventoryReportController::class, 'movement'])->name('inventory-movement');
                    Route::get('sales-analysis', [\App\Http\Controllers\Tenant\SalesReportController::class, 'index'])->name('sales-analysis');
                    Route::get('tax', [\App\Http\Controllers\Tenant\TaxReportController::class, 'index'])->name('tax');

                    // Export routes
                    Route::get('sales-analysis/export-pdf', [\App\Http\Controllers\Tenant\SalesReportController::class, 'exportPDF'])->name('sales-analysis.export-pdf');
                    Route::get('sales-analysis/export-excel', [\App\Http\Controllers\Tenant\SalesReportController::class, 'exportExcel'])->name('sales-analysis.export-excel');
                    Route::get('inventory-movement/export-pdf', [\App\Http\Controllers\Tenant\InventoryReportController::class, 'exportPDF'])->name('inventory-movement.export-pdf');
                    Route::get('inventory-movement/export-excel', [\App\Http\Controllers\Tenant\InventoryReportController::class, 'exportExcel'])->name('inventory-movement.export-excel');
                    Route::get('aging-receivable/export-excel', [\App\Http\Controllers\Tenant\AgingReportController::class, 'exportReceivable'])->name('aging-receivable.export-excel');
                    Route::get('aging-payable/export-excel', [\App\Http\Controllers\Tenant\AgingReportController::class, 'exportPayable'])->name('aging-payable.export-excel');
                });

                // Accounting COA Management
                Route::post('accounting/accounts', [\App\Http\Controllers\Tenant\AccountingController::class, 'storeAccount'])->name('accounting.accounts.store');
                Route::put('accounting/accounts/{account}', [\App\Http\Controllers\Tenant\AccountingController::class, 'updateAccount'])->name('accounting.accounts.update');
                Route::post('accounting/accounts/{account}/toggle-status', [\App\Http\Controllers\Tenant\AccountingController::class, 'toggleAccountStatus'])->name('accounting.accounts.toggle-status');

                // Vouchers
                Route::resource('vouchers', \App\Http\Controllers\Tenant\VoucherController::class)->only(['index', 'create', 'store', 'show']);
                Route::get('vouchers/{voucher}/print', [\App\Http\Controllers\Tenant\VoucherController::class, 'print'])->name('vouchers.print');

                // Money Transfers
                Route::resource('money-transfers', \App\Http\Controllers\Tenant\MoneyTransferController::class)->only(['index', 'create', 'store']);

                // CRM
                Route::group(['prefix' => 'crm', 'as' => 'crm.'], function () {
                    Route::get('leads', [\App\Http\Controllers\Tenant\CRMController::class, 'leadsIndex'])->name('leads.index');
                    Route::post('leads', [\App\Http\Controllers\Tenant\CRMController::class, 'leadsStore'])->name('leads.store');
                    Route::get('leads/{lead}/edit', [\App\Http\Controllers\Tenant\CRMController::class, 'leadsEdit'])->name('leads.edit');
                    Route::patch('leads/{lead}', [\App\Http\Controllers\Tenant\CRMController::class, 'leadsUpdate'])->name('leads.update');
                    Route::get('leads/{lead}/convert', [\App\Http\Controllers\Tenant\CRMController::class, 'convertLead'])->name('leads.convert');
                    Route::delete('leads/{lead}', [\App\Http\Controllers\Tenant\CRMController::class, 'leadsDestroy'])->name('leads.destroy');

                    Route::get('pipeline', [\App\Http\Controllers\Tenant\CRMController::class, 'pipeline'])->name('pipeline');
                    Route::post('deals', [\App\Http\Controllers\Tenant\CRMController::class, 'dealsStore'])->name('deals.store');
                    Route::patch('deals/{deal}/stage', [\App\Http\Controllers\Tenant\CRMController::class, 'updateDealStage'])->name('deals.update_stage');
                    Route::post('deals/{deal}/convert-quotation', [\App\Http\Controllers\Tenant\CRMController::class, 'convertDealToQuotation'])->name('deals.convert_quotation');
                });

                // HR
                Route::group(['prefix' => 'hr', 'as' => 'hr.'], function () {
                    Route::get('departments', [\App\Http\Controllers\Tenant\HRController::class, 'departmentsIndex'])->name('departments.index');
                    Route::post('departments', [\App\Http\Controllers\Tenant\HRController::class, 'departmentsStore'])->name('departments.store');
                    Route::get('departments/{department}/edit', [\App\Http\Controllers\Tenant\HRController::class, 'departmentsEdit'])->name('departments.edit');
                    Route::put('departments/{department}', [\App\Http\Controllers\Tenant\HRController::class, 'departmentsUpdate'])->name('departments.update');
                    Route::delete('departments/{department}', [\App\Http\Controllers\Tenant\HRController::class, 'departmentsDestroy'])->name('departments.destroy');

                    Route::get('employees', [\App\Http\Controllers\Tenant\HRController::class, 'employeesIndex'])->name('employees.index');
                    Route::post('employees', [\App\Http\Controllers\Tenant\HRController::class, 'employeesStore'])->name('employees.store');
                    Route::get('employees/{employee}/edit', [\App\Http\Controllers\Tenant\HRController::class, 'employeesEdit'])->name('employees.edit');
                    Route::put('employees/{employee}', [\App\Http\Controllers\Tenant\HRController::class, 'employeesUpdate'])->name('employees.update');
                    Route::delete('employees/{employee}', [\App\Http\Controllers\Tenant\HRController::class, 'employeesDestroy'])->name('employees.destroy');

                    Route::get('attendance', [\App\Http\Controllers\Tenant\HRController::class, 'attendanceIndex'])->name('attendance.index');
                    Route::post('attendance', [\App\Http\Controllers\Tenant\HRController::class, 'attendanceStore'])->name('attendance.store');

                    Route::get('payroll', [\App\Http\Controllers\Tenant\HRController::class, 'payrollIndex'])->name('payroll.index');
                    Route::post('payroll/process', [\App\Http\Controllers\Tenant\HRController::class, 'payrollProcess'])->name('payroll.process');
                    Route::post('payroll/{payroll}/pay', [\App\Http\Controllers\Tenant\HRController::class, 'payrollPay'])->name('payroll.pay');
                });

                // MRP (Manufacturing)
                Route::group(['prefix' => 'mrp', 'as' => 'mrp.'], function () {
                    Route::get('boms', [\App\Http\Controllers\Tenant\MRPController::class, 'bomsIndex'])->name('boms.index');
                    Route::get('boms/create', [\App\Http\Controllers\Tenant\MRPController::class, 'bomsCreate'])->name('boms.create');
                    Route::post('boms', [\App\Http\Controllers\Tenant\MRPController::class, 'bomsStore'])->name('boms.store');

                    Route::get('production', [\App\Http\Controllers\Tenant\MRPController::class, 'productionIndex'])->name('production.index');
                    Route::get('production/create', [\App\Http\Controllers\Tenant\MRPController::class, 'productionCreate'])->name('production.create');
                    Route::post('production', [\App\Http\Controllers\Tenant\MRPController::class, 'productionStore'])->name('production.store');
                    Route::post('production/{order}/complete', [\App\Http\Controllers\Tenant\MRPController::class, 'productionComplete'])->name('production.complete');
                });

                // Settings
                Route::group(['prefix' => 'settings', 'as' => 'settings.'], function () {
                    Route::get('/', [\App\Http\Controllers\Tenant\SettingsController::class, 'index'])->name('index');
                    Route::post('/', [\App\Http\Controllers\Tenant\SettingsController::class, 'update'])->name('update');
                });

                // Fixed Assets
                Route::resource('fixed-assets', \App\Http\Controllers\Tenant\FixedAssetController::class);
                Route::post('fixed-assets/{fixed_asset}/calculate-depreciation', [\App\Http\Controllers\Tenant\FixedAssetController::class, 'calculateDepreciation'])->name('fixed-assets.calculate-depreciation');
                Route::get('fixed-assets/{fixed_asset}/dispose', [\App\Http\Controllers\Tenant\FixedAssetController::class, 'dispose'])->name('fixed-assets.dispose');
                Route::post('fixed-assets/{fixed_asset}/process-disposal', [\App\Http\Controllers\Tenant\FixedAssetController::class, 'processDisposal'])->name('fixed-assets.process-disposal');

                // Recurring Invoices
                Route::resource('recurring-invoices', \App\Http\Controllers\Tenant\RecurringInvoiceController::class);
                Route::post('recurring-invoices/{recurring_invoice}/toggle-status', [\App\Http\Controllers\Tenant\RecurringInvoiceController::class, 'toggleStatus'])->name('recurring-invoices.toggle-status');
                Route::post('recurring-invoices/{recurring_invoice}/generate-now', [\App\Http\Controllers\Tenant\RecurringInvoiceController::class, 'generateNow'])->name('recurring-invoices.generate-now');

                // Profile
                Route::get('/profile', [\App\Http\Controllers\Tenant\ProfileController::class, 'index'])->name('profile.index');
                Route::post('/profile', [\App\Http\Controllers\Tenant\ProfileController::class, 'update'])->name('profile.update');

                // Notifications
                Route::group(['prefix' => 'notifications', 'as' => 'notifications.'], function () {
                    Route::post('/{id}/mark-as-read', [\App\Http\Controllers\Tenant\NotificationController::class, 'markAsRead'])->name('mark-as-read');
                    Route::post('/mark-all-as-read', [\App\Http\Controllers\Tenant\NotificationController::class, 'markAllAsRead'])->name('mark-all-as-read');
                    Route::delete('/{id}', [\App\Http\Controllers\Tenant\NotificationController::class, 'destroy'])->name('destroy');
                });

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
    }
);
