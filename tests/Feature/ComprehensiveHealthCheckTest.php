<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Tenant;
use Tests\TestCase;
use Illuminate\Support\Facades\Schema;

class ComprehensiveHealthCheckTest extends TestCase
{
    /**
     * Test 1: Verify Database Schema Compliance
     * Ensures all core and newly integrated tables exist and are properly migrated.
     */
    public function test_database_schema_compliance()
    {
        $requiredTables = [
            'tenants',
            'users',
            'products',
            'categories',
            'brands',
            'units',
            'warehouses',
            'customers',
            'suppliers',
            'sales_invoices',
            'purchase_invoices',
            'cost_centers',
            'delegates',
            'purchase_returns',
            'quotations',
            'expenses',
            'expense_categories',
            'journal_entries',
            'journal_items'
        ];

        foreach ($requiredTables as $table) {
            $this->assertTrue(
                Schema::hasTable($table),
                "Database table '{$table}' is missing. Please run migrations."
            );
        }
    }

    /**
     * Test 2: Verify Multi-Tenant Access & Core Route Health
     * Logs in the default tenant admin and hits all major system modules to verify they compile and load.
     */
    public function test_core_modules_compilation_and_accessibility()
    {
        // 1. Fetch default seeded tenant super-admin
        $user = User::where('email', 'admin@erp.com')->first();
        
        if (!$user) {
            $this->markTestSkipped('Default admin user admin@erp.com not found. Run artisan db:seed.');
            return;
        }

        // Set permission context
        setPermissionsTeamId($user->tenant_id);

        // Define main operational endpoints in the ERP
        $endpoints = [
            'Dashboard' => 'tenant.dashboard',
            'Products List' => 'tenant.products.index',
            'Customers List' => 'tenant.customers.index',
            'Suppliers List' => 'tenant.suppliers.index',
            'Sales Invoices' => 'tenant.sales.index',
            'Purchase Invoices' => 'tenant.purchases.index',
            
            // New / Untracked Modules
            'Cost Centers' => 'tenant.cost-centers.index',
            'Sales Delegates' => 'tenant.delegates.index',
            'Purchase Returns' => 'tenant.purchase-returns.index',
            'Quotations' => 'tenant.quotations.index',
            'Expenses List' => 'tenant.expenses.index'
        ];

        foreach ($endpoints as $label => $route) {
            $response = $this->actingAs($user)->get(route($route));
            
            $this->assertEquals(
                200,
                $response->status(),
                "Endpoint '{$label}' (route: {$route}) failed to load. Response code: " . $response->status()
            );
        }
    }
}
