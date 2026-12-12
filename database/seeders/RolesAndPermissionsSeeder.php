<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Create Global System Administrator in Admins table First
        $globalAdmin = \App\Models\Admin::firstOrCreate(
            ['email' => 'system@erp.com'],
            [
                'name' => 'Global System Admin',
                'password' => Hash::make('password'),
            ]
        );

        // 2. Create default plan, then Default Tenant (Created by Admins logically)
        $plan = \App\Models\Plan::firstOrCreate(
            ['name' => 'Enterprise'],
            [
                'price' => 0,
                'duration_in_months' => 12,
                'status' => true,
            ]
        );

        $tenant = \App\Models\Tenant::firstOrCreate(
            ['domain' => 'main'],
            [
                'name' => 'Main Company',
                'status' => 'active',
                'plan_id' => $plan->id,
            ]
        );

        // 3. Set the global Spatie Team ID to this Tenant
        setPermissionsTeamId($tenant->id);

        // 4. Define All Permissions (Action Module)
        $permissions = [
            // User & Role Management
            'view users',
            'create users',
            'edit users',
            'delete users',
            'view roles',
            'create roles',
            'edit roles',
            'delete roles',

            // Inventory
            'view inventory',
            'manage products',
            'manage categories',
            'manage brands',
            'manage warehouses',
            'manage units',
            'adjust stock',
            'edit stock adjustment',
            'delete stock adjustment',
            'transfer stock',
            'audit stock',

            // Sales & Purchases
            'view sales',
            'create sale',
            'edit sale',
            'delete sale',
            'void sale',
            'manage sales',
            'view sales returns',
            'create sales returns',
            'edit sales returns',
            'delete sales returns',
            'view purchases',
            'create purchase',
            'edit purchase',
            'delete purchase',
            'void purchase',
            'create purchase returns',
            'edit purchase returns',
            'delete purchase returns',
            'manage suppliers',
            'manage customers',
            'manage pos',
            'manage purchase orders',
            'view quotations',
            'create quotations',
            'edit quotations',
            'delete quotations',
            'view delegates',
            'create delegates',
            'edit delegates',
            'delete delegates',

            // CRM
            'view leads',
            'manage leads',
            'view pipeline',
            'manage deals',

            // Accounting
            'view coa',
            'view ledger',
            'view reports',
            'create voucher',
            'edit voucher',
            'delete voucher',
            'create transfer',
            'edit transfer',
            'delete transfer',
            'manage accounting',
            'view expenses',
            'create expenses',
            'edit expenses',
            'delete expenses',
            'view executive dashboard',

            // HR
            'view employees',
            'manage employees',
            'manage departments',
            'manage attendance',
            'manage payroll',

            // MRP
            'view boms',
            'manage boms',
            'view production',
            'manage production',

            // Fixed Assets
            'view fixed assets',
            'create fixed assets',
            'edit fixed assets',
            'delete fixed assets',

            // Recurring Invoices
            'view recurring invoices',
            'create recurring invoices',
            'edit recurring invoices',
            'delete recurring invoices',

            // Settings
            'manage settings'
        ];

        // Add missing permissions that are used in controllers but not in the main seeder
        $additionalPermissions = [
            'view profile', // For ProfileController
            'edit profile', // For ProfileController
            'view notifications', // For NotificationController
        ];

        $permissions = array_merge($permissions, $additionalPermissions);

        foreach ($permissions as $permission) {
            Permission::updateOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // 5. Create Tenant-Specific Roles and assign permissions
        $role1 = Role::firstOrCreate(['name' => 'super-admin', 'tenant_id' => $tenant->id, 'guard_name' => 'web']);
        $role1->syncPermissions(Permission::where('guard_name', 'web')->get()); // ALL permissions for super-admin

        $role2 = Role::firstOrCreate(['name' => 'accountant', 'tenant_id' => $tenant->id, 'guard_name' => 'web']);
        $role2->syncPermissions([
            'view coa',
            'view ledger',
            'view reports',
            'view expenses',
            'create voucher',
            'view sales',
            'view purchases'
        ]);

        $role3 = Role::firstOrCreate(['name' => 'salesman', 'tenant_id' => $tenant->id, 'guard_name' => 'web']);
        $role3->syncPermissions([
            'view sales',
            'create sale',
            'manage pos',
            'view inventory',
            'manage customers'
        ]);

        // 6. Create default Tenant users and assign their Tenant and Roles (At the end)
        $user = User::firstOrCreate(
            ['email' => 'admin@erp.com'],
            [
                'name' => 'Tenant Super Admin',
                'password' => Hash::make('password'),
                'tenant_id' => $tenant->id,
                'is_owner' => 1,
            ]
        );
        $user->assignRole($role1);

        $adminUser = User::firstOrCreate(
            ['email' => 'manager@erp.com'],
            [
                'name' => 'Admin User',
                'password' => Hash::make('password'),
                'tenant_id' => $tenant->id,
            ]
        );
        $adminUser->assignRole($role2);

        $employee = User::firstOrCreate(
            ['email' => 'employee@erp.com'],
            [
                'name' => 'Regular Employee',
                'password' => Hash::make('password'),
                'tenant_id' => $tenant->id,
            ]
        );
        $employee->assignRole($role3);

        // 7. Ensure Standard Chart of Accounts is seeded for the default tenant (idempotent)
        StandardCOASeeder::seedForTenant($tenant->id);
    }
}
